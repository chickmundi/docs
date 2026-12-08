import { z } from "zod";
import { all, get, insert, run, uid, nowIso } from "../db.ts";
import { type Actor, type Role, ROLES, RETAILER_ROLES, STAFF_ROLES, can, assertCan } from "../rbac.ts";
import { ForbiddenError, NotFoundError, ValidationError } from "../errors.ts";
import { parse, requiredText } from "../validation.ts";
import { hashPassword, newToken, sha256 } from "../passwords.ts";
import { audit } from "./audit.ts";
import { queueEmail } from "./mailer.ts";

export type User = {
  id: string;
  email: string;
  name: string;
  role: Role;
  tenant_id: string | null;
  tenant_name?: string | null;
  status: "invited" | "active" | "suspended";
  last_login_at: string | null;
  created_at: string;
};

const INVITE_DAYS = 7;

/** Who may create / manage a given user. */
function assertMayManage(actor: Actor, target: { role: Role; tenant_id: string | null }) {
  if (STAFF_ROLES.includes(target.role)) return assertCan(actor, "users.manage");
  // Retailer accounts: mall admins for any tenant; retailer owners for their own tenant's staff only.
  if (can(actor, "tenants.manage")) return;
  if (can(actor, "tenant.team") && actor.tenantId && target.tenant_id === actor.tenantId && target.role === "retailer_staff") return;
  throw new ForbiddenError();
}

const inviteSchema = z.object({
  email: z.string().trim().toLowerCase().pipe(z.email({ message: "Adresse e-mail invalide" })),
  name: requiredText(120),
  role: z.enum(ROLES),
  tenant_id: z.string().trim().optional(),
});

export function inviteUser(actor: Actor, input: unknown, siteUrl = process.env.SITE_URL ?? "http://localhost:3000"): { userId: string; inviteUrl: string } {
  const d = parse(inviteSchema, input);
  // A retailer owner can only ever invite into its own tenant, whatever the form says.
  const tenantId = RETAILER_ROLES.includes(d.role) ? (actor.tenantId ?? d.tenant_id ?? null) : null;
  if (RETAILER_ROLES.includes(d.role) && !tenantId) throw new ValidationError("Choisissez une enseigne.", { tenant_id: "Obligatoire" });
  if (tenantId && !get("SELECT 1 FROM tenants WHERE id = ?", [tenantId])) throw new ValidationError("Enseigne inconnue.");
  assertMayManage(actor, { role: d.role, tenant_id: tenantId });
  if (get("SELECT 1 FROM users WHERE email = ?", [d.email])) throw new ValidationError("Un compte existe déjà avec cet e-mail.", { email: "Déjà utilisé" });
  const token = newToken();
  const id = uid();
  insert("users", {
    id,
    email: d.email,
    name: d.name,
    role: d.role,
    tenant_id: tenantId,
    status: "invited",
    invite_token_hash: sha256(token),
    invite_expires_at: new Date(Date.now() + INVITE_DAYS * 86400_000).toISOString(),
    created_at: nowIso(),
  });
  const inviteUrl = `${siteUrl.replace(/\/$/, "")}/invitation/${token}`;
  queueEmail(
    d.email,
    "Votre accès à la plateforme STAR MALL",
    `Bonjour ${d.name},\n\nVous êtes invité(e) à rejoindre la plateforme STAR MALL.\nActivez votre compte (lien valable ${INVITE_DAYS} jours) :\n${inviteUrl}\n\n— L'équipe STAR MALL`,
  );
  audit(actor, "user.invite", "user", id, { email: d.email, role: d.role }, tenantId);
  return { userId: id, inviteUrl };
}

export function findInvite(token: string): User | undefined {
  return get<User>(
    "SELECT * FROM users WHERE invite_token_hash = ? AND invite_expires_at >= ? AND status IN ('invited','active')",
    [sha256(token), nowIso()],
  );
}

const passwordSchema = z
  .string()
  .min(10, "10 caractères minimum")
  .max(200)
  .refine((p) => /[A-Za-z]/.test(p) && /\d/.test(p), { message: "Mélangez lettres et chiffres" });

export function acceptInvite(token: string, password: string): User {
  const u = findInvite(token);
  if (!u) throw new ValidationError("Lien d'invitation invalide ou expiré.");
  const pw = parse(passwordSchema, password);
  run("UPDATE users SET password_hash = ?, status = 'active', invite_token_hash = NULL, invite_expires_at = NULL WHERE id = ?", [hashPassword(pw), u.id]);
  audit({ userId: u.id, role: u.role, tenantId: u.tenant_id, name: u.name, email: u.email }, "user.activate", "user", u.id, {}, u.tenant_id);
  return { ...u, status: "active" };
}

export function listUsers(actor: Actor, opts: { tenantId?: string; staffOnly?: boolean } = {}): User[] {
  const where: string[] = [];
  const params: string[] = [];
  if (actor.tenantId) {
    assertCan(actor, "tenant.profile");
    where.push("u.tenant_id = ?");
    params.push(actor.tenantId);
  } else {
    assertCan(actor, "tenants.view");
    if (opts.tenantId) {
      where.push("u.tenant_id = ?");
      params.push(opts.tenantId);
    }
    if (opts.staffOnly) where.push("u.tenant_id IS NULL");
  }
  return all<User>(
    `SELECT u.id, u.email, u.name, u.role, u.tenant_id, u.status, u.last_login_at, u.created_at, t.name tenant_name
     FROM users u LEFT JOIN tenants t ON t.id = u.tenant_id ${where.length ? "WHERE " + where.join(" AND ") : ""}
     ORDER BY u.created_at DESC`,
    params,
  );
}

function loadTarget(id: string) {
  const u = get<User>("SELECT * FROM users WHERE id = ?", [id]);
  if (!u) throw new NotFoundError();
  return u;
}

export function setUserStatus(actor: Actor, id: string, status: "active" | "suspended") {
  const u = loadTarget(id);
  if (u.id === actor.userId) throw new ValidationError("Vous ne pouvez pas modifier votre propre statut.");
  assertMayManage(actor, u);
  if (status === "active" && u.status === "invited") throw new ValidationError("Le compte n'a pas encore été activé par son titulaire.");
  run("UPDATE users SET status = ? WHERE id = ?", [status, id]);
  if (status === "suspended") run("DELETE FROM sessions WHERE user_id = ?", [id]);
  audit(actor, status === "suspended" ? "user.suspend" : "user.reactivate", "user", id, {}, u.tenant_id);
}

/** Revoke sessions and password, and issue a fresh invitation link. */
export function resetAccess(actor: Actor, id: string, siteUrl = process.env.SITE_URL ?? "http://localhost:3000"): string {
  const u = loadTarget(id);
  assertMayManage(actor, u);
  const token = newToken();
  run(
    "UPDATE users SET password_hash = NULL, status = 'invited', invite_token_hash = ?, invite_expires_at = ? WHERE id = ?",
    [sha256(token), new Date(Date.now() + INVITE_DAYS * 86400_000).toISOString(), id],
  );
  run("DELETE FROM sessions WHERE user_id = ?", [id]);
  const url = `${siteUrl.replace(/\/$/, "")}/invitation/${token}`;
  queueEmail(u.email, "Réinitialisation de votre accès STAR MALL", `Bonjour ${u.name},\n\nDéfinissez un nouveau mot de passe :\n${url}`);
  audit(actor, "user.reset_access", "user", id, {}, u.tenant_id);
  return url;
}

export function changeRole(actor: Actor, id: string, role: Role) {
  assertCan(actor, "users.manage");
  const u = loadTarget(id);
  const sameFamily = STAFF_ROLES.includes(u.role) === STAFF_ROLES.includes(role);
  if (!sameFamily) throw new ValidationError("Un compte commerçant ne peut pas devenir administrateur (et inversement).");
  if (u.id === actor.userId) throw new ValidationError("Vous ne pouvez pas modifier votre propre rôle.");
  run("UPDATE users SET role = ? WHERE id = ?", [role, id]);
  audit(actor, "user.role_change", "user", id, { from: u.role, to: role }, u.tenant_id);
}

/** Seed / CLI helper: create an active account directly. */
export function createActiveUser(input: { email: string; name: string; role: Role; tenantId?: string | null; password: string }) {
  const id = uid();
  insert("users", {
    id,
    email: input.email.toLowerCase(),
    name: input.name,
    role: input.role,
    tenant_id: input.tenantId ?? null,
    status: "active",
    password_hash: hashPassword(input.password),
    created_at: nowIso(),
  });
  return id;
}
