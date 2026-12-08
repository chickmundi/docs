import "server-only";
import { cookies, headers } from "next/headers";
import { redirect } from "next/navigation";
import { get, run, insert, nowIso } from "./db.ts";
import { newToken, sha256, verifyPassword } from "./passwords.ts";
import { type Actor, type Role, type Permission, can, isStaff, isRetailer } from "./rbac.ts";
import { audit } from "./services/audit.ts";

const COOKIE = "sm_session";
const SESSION_DAYS = 14;

type UserRow = {
  id: string;
  email: string;
  name: string;
  role: Role;
  tenant_id: string | null;
  status: string;
  password_hash: string | null;
};

// Basic brute-force protection: 8 failures per email per 15 minutes.
const failures = new Map<string, { count: number; until: number }>();

export async function login(
  email: string,
  password: string,
  opts: { cookie?: boolean } = {},
): Promise<{ ok: true; actor: Actor; token?: string } | { ok: false; error: string }> {
  const key = email.trim().toLowerCase();
  const f = failures.get(key);
  if (f && f.count >= 8 && f.until > Date.now()) {
    return { ok: false, error: "Trop de tentatives. Réessayez dans quelques minutes." };
  }
  const user = get<UserRow>("SELECT * FROM users WHERE email = ?", [key]);
  if (!user || user.status !== "active" || !verifyPassword(password, user.password_hash)) {
    failures.set(key, { count: (f?.count ?? 0) + 1, until: Date.now() + 15 * 60_000 });
    return { ok: false, error: "Identifiants invalides ou compte inactif." };
  }
  failures.delete(key);
  let token: string | undefined;
  if (opts.cookie === false) token = issueSessionToken(user.id).token;
  else await createSession(user.id);
  run("UPDATE users SET last_login_at = ? WHERE id = ?", [nowIso(), user.id]);
  const actor = toActor(user);
  audit(actor, "auth.login", "user", user.id);
  return { ok: true, actor, token };
}

async function secureCookies() {
  if (process.env.COOKIE_SECURE === "false") return false;
  if (process.env.NODE_ENV !== "production") return false;
  const proto = (await headers()).get("x-forwarded-proto");
  return proto ? proto === "https" : (process.env.SITE_URL ?? "").startsWith("https");
}

/** Creates a session row and returns the raw token (stored only as a hash). */
export function issueSessionToken(userId: string) {
  const token = newToken();
  const expires = new Date(Date.now() + SESSION_DAYS * 86400_000);
  insert("sessions", {
    id_hash: sha256(token),
    user_id: userId,
    expires_at: expires.toISOString(),
    created_at: nowIso(),
  });
  return { token, expires };
}

export async function createSession(userId: string) {
  const { token, expires } = issueSessionToken(userId);
  (await cookies()).set(COOKIE, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: await secureCookies(),
    path: "/",
    expires,
  });
}

export async function logout() {
  const jar = await cookies();
  const token = jar.get(COOKIE)?.value;
  if (token) run("DELETE FROM sessions WHERE id_hash = ?", [sha256(token)]);
  jar.set(COOKIE, "", { path: "/", maxAge: 0 });
}

function toActor(u: UserRow): Actor {
  return { userId: u.id, role: u.role, tenantId: u.tenant_id, name: u.name, email: u.email };
}

/** Resolve the current actor from a raw session token (used by cookie and Bearer auth). */
export function actorFromToken(token: string | undefined | null): Actor | null {
  if (!token) return null;
  const row = get<UserRow & { expires_at: string }>(
    `SELECT u.*, s.expires_at FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.id_hash = ?`,
    [sha256(token)],
  );
  if (!row || row.expires_at < nowIso() || row.status !== "active") return null;
  return toActor(row);
}

export async function getActor(): Promise<Actor | null> {
  return actorFromToken((await cookies()).get(COOKIE)?.value);
}

export async function requireStaff(perm?: Permission): Promise<Actor> {
  const a = await getActor();
  if (!a) redirect("/connexion?next=/admin");
  if (!isStaff(a)) redirect("/portail-commercant");
  if (perm && !can(a, perm)) redirect("/admin?denied=1");
  return a;
}

export async function requireRetailer(perm?: Permission): Promise<Actor> {
  const a = await getActor();
  if (!a) redirect("/connexion?next=/portail-commercant");
  if (!isRetailer(a)) redirect("/admin");
  if (perm && !can(a, perm)) redirect("/portail-commercant?denied=1");
  return a;
}

export const SESSION_COOKIE = COOKIE;
