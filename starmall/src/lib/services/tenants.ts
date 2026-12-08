import { z } from "zod";
import { all, get, insert, run, updateById, uid, nowIso, json, tx } from "../db.ts";
import { type Actor, assertCan, retailerTenantId } from "../rbac.ts";
import { NotFoundError, ValidationError, ForbiddenError } from "../errors.ts";
import {
  parse,
  requiredText,
  optionalText,
  optionalUrl,
  optionalCmPhone,
  optionalEmail,
  slugify,
  checkbox,
} from "../validation.ts";
import { audit } from "./audit.ts";
import { assertMediaUsable } from "./media.ts";
import { notifyStaff, notifyTenant } from "./notifications.ts";

export type Socials = { instagram?: string; facebook?: string; tiktok?: string; linkedin?: string; youtube?: string };
export type Hours = { fr: string; en: string };

export type Tenant = {
  id: string;
  slug: string;
  name: string;
  category_id: string | null;
  category_slug: string | null;
  category_name_fr: string | null;
  category_name_en: string | null;
  status: "active" | "inactive";
  featured: number;
  featured_order: number;
  is_new: number;
  tagline_fr: string;
  tagline_en: string;
  description_fr: string;
  description_en: string;
  logo_media_id: string | null;
  cover_media_id: string | null;
  location_label: string | null;
  location_verified: number;
  phone: string | null;
  whatsapp: string | null;
  email: string | null;
  website: string | null;
  socials: Socials;
  hours: Hours;
  catalogue_enabled: number;
  active_promotions?: number;
  created_at: string;
  updated_at: string;
};

const SELECT = `SELECT t.*, c.slug category_slug, c.name_fr category_name_fr, c.name_en category_name_en,
  (SELECT COUNT(*) FROM promotions p WHERE p.tenant_id = t.id AND p.status = 'approved'
     AND p.starts_at <= :now AND p.ends_at >= :now) active_promotions
  FROM tenants t LEFT JOIN categories c ON c.id = t.category_id`;

function hydrate(r: Record<string, unknown>): Tenant {
  return {
    ...(r as unknown as Tenant),
    socials: json<Socials>(r.socials, {}),
    hours: json<Hours>(r.hours, { fr: "", en: "" }),
    active_promotions: Number(r.active_promotions ?? 0),
  };
}

// ---------- Public reads (only active tenants) ----------

export function listPublicTenants(opts: { q?: string; category?: string; featured?: boolean; withPromotions?: boolean; isNew?: boolean } = {}): Tenant[] {
  const where = ["t.status = 'active'"];
  const params: Record<string, string> = { now: nowIso() };
  if (opts.q) {
    where.push("(t.name LIKE :q OR t.tagline_fr LIKE :q OR t.tagline_en LIKE :q OR c.name_fr LIKE :q OR c.name_en LIKE :q)");
    params.q = `%${opts.q.replace(/[%_]/g, "")}%`;
  }
  if (opts.category) {
    where.push("c.slug = :cat");
    params.cat = opts.category;
  }
  if (opts.featured) where.push("t.featured = 1");
  if (opts.isNew) where.push("t.is_new = 1");
  let rows = all<Record<string, unknown>>(
    `${SELECT} WHERE ${where.join(" AND ")} ORDER BY ${opts.featured ? "t.featured_order, " : ""}t.name COLLATE NOCASE`,
    params,
  ).map(hydrate);
  if (opts.withPromotions) rows = rows.filter((t) => (t.active_promotions ?? 0) > 0);
  return rows;
}

export function getPublicTenant(slug: string): Tenant | undefined {
  const r = get<Record<string, unknown>>(`${SELECT} WHERE t.slug = :slug AND t.status = 'active'`, { now: nowIso(), slug });
  return r ? hydrate(r) : undefined;
}

export function tenantGallery(tenantId: string): string[] {
  return all<{ media_id: string }>("SELECT media_id FROM tenant_gallery WHERE tenant_id = ? ORDER BY sort", [tenantId]).map(
    (r) => r.media_id,
  );
}

// ---------- Staff administration ----------

export function listAllTenants(actor: Actor): Tenant[] {
  assertCan(actor, "tenants.view");
  return all<Record<string, unknown>>(`${SELECT} ORDER BY t.name COLLATE NOCASE`, { now: nowIso() }).map(hydrate);
}

export function getTenantById(actor: Actor, id: string): Tenant {
  if (actor.tenantId) {
    if (actor.tenantId !== id) throw new ForbiddenError();
  } else assertCan(actor, "tenants.view");
  const r = get<Record<string, unknown>>(`${SELECT} WHERE t.id = :id`, { now: nowIso(), id });
  if (!r) throw new NotFoundError();
  return hydrate(r);
}

const adminSchema = z.object({
  name: requiredText(120),
  slug: z.string().trim().max(80).optional(),
  category_id: z.string().trim().min(1, "Catégorie obligatoire"),
  status: z.enum(["active", "inactive"]).default("active"),
  featured: checkbox,
  is_new: checkbox,
  catalogue_enabled: checkbox,
  tagline_fr: optionalText(160),
  tagline_en: optionalText(160),
  description_fr: optionalText(4000),
  description_en: optionalText(4000),
  location_label: optionalText(120),
  location_verified: checkbox,
  phone: optionalCmPhone,
  whatsapp: optionalCmPhone,
  email: optionalEmail,
  website: optionalUrl,
  logo_media_id: z.string().trim().optional(),
  cover_media_id: z.string().trim().optional(),
});

export function saveTenantAdmin(actor: Actor, input: unknown, id?: string): string {
  assertCan(actor, "tenants.manage");
  const d = parse(adminSchema, input);
  if (!get("SELECT 1 FROM categories WHERE id = ?", [d.category_id])) throw new ValidationError("Catégorie inconnue.", { category_id: "Inconnue" });
  const slug = slugify(d.slug || d.name);
  const clash = get<{ id: string }>("SELECT id FROM tenants WHERE slug = ?", [slug]);
  if (clash && clash.id !== id) throw new ValidationError("Ce slug est déjà utilisé.", { slug: "Déjà utilisé" });
  const values = {
    name: d.name,
    slug,
    category_id: d.category_id,
    status: d.status,
    featured: d.featured ? 1 : 0,
    is_new: d.is_new ? 1 : 0,
    catalogue_enabled: d.catalogue_enabled ? 1 : 0,
    tagline_fr: d.tagline_fr,
    tagline_en: d.tagline_en,
    description_fr: d.description_fr,
    description_en: d.description_en,
    location_label: d.location_label || null,
    location_verified: d.location_label && d.location_verified ? 1 : 0,
    phone: d.phone,
    whatsapp: d.whatsapp,
    email: d.email,
    website: d.website,
    logo_media_id: d.logo_media_id || undefined,
    cover_media_id: d.cover_media_id || undefined,
    updated_at: nowIso(),
  };
  if (id) {
    if (!get("SELECT 1 FROM tenants WHERE id = ?", [id])) throw new NotFoundError();
    updateById("tenants", id, values);
    audit(actor, "tenant.update", "tenant", id, { name: d.name, status: d.status }, id);
    return id;
  }
  const newId = uid();
  const maxOrder = get<{ m: number }>("SELECT COALESCE(MAX(featured_order), 0) m FROM tenants")?.m ?? 0;
  insert("tenants", { id: newId, ...values, featured_order: Number(maxOrder) + 1, created_at: nowIso() });
  audit(actor, "tenant.create", "tenant", newId, { name: d.name }, newId);
  return newId;
}

export function setTenantStatus(actor: Actor, id: string, status: "active" | "inactive") {
  assertCan(actor, "tenants.manage");
  const r = run("UPDATE tenants SET status = ?, updated_at = ? WHERE id = ?", [status, nowIso(), id]);
  if (!r.changes) throw new NotFoundError();
  audit(actor, `tenant.${status === "active" ? "activate" : "deactivate"}`, "tenant", id, {}, id);
}

export function deleteTenant(actor: Actor, id: string) {
  assertCan(actor, "tenants.manage");
  const t = get<{ name: string }>("SELECT name FROM tenants WHERE id = ?", [id]);
  if (!t) throw new NotFoundError();
  tx(() => {
    run("DELETE FROM sessions WHERE user_id IN (SELECT id FROM users WHERE tenant_id = ?)", [id]);
    run("DELETE FROM tenants WHERE id = ?", [id]);
  });
  audit(actor, "tenant.delete", "tenant", id, { name: t.name }, null);
}

/** Homepage "featured brands": the given ids become featured, in this order; others are un-featured. */
export function setFeaturedTenants(actor: Actor, orderedIds: string[]) {
  assertCan(actor, "campaigns.manage");
  tx(() => {
    run("UPDATE tenants SET featured = 0");
    orderedIds.forEach((id, i) => run("UPDATE tenants SET featured = 1, featured_order = ? WHERE id = ?", [i + 1, id]));
  });
  audit(actor, "homepage.featured_brands", "tenant", null, { orderedIds });
}

// ---------- Retailer self-service (tenant derived from session) ----------

export function getOwnTenant(actor: Actor): Tenant {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  return getTenantById(actor, tenantId);
}

const profileSchema = z.object({
  tagline_fr: optionalText(160),
  tagline_en: optionalText(160),
  description_fr: optionalText(4000),
  description_en: optionalText(4000),
  phone: optionalCmPhone,
  whatsapp: optionalCmPhone,
  email: optionalEmail,
  website: optionalUrl,
  hours_fr: optionalText(600),
  hours_en: optionalText(600),
  instagram: optionalUrl,
  facebook: optionalUrl,
  tiktok: optionalUrl,
  logo_media_id: z.string().trim().optional(),
  cover_media_id: z.string().trim().optional(),
  // Sensitive fields: changes go through mall approval.
  name: z.string().trim().max(120).optional(),
  category_id: z.string().trim().optional(),
});

export function updateOwnProfile(actor: Actor, input: unknown): { pendingApproval: string[] } {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  const d = parse(profileSchema, input);
  assertMediaUsable(actor, d.logo_media_id || null);
  assertMediaUsable(actor, d.cover_media_id || null);
  const current = getTenantById(actor, tenantId);
  const socials: Socials = { ...current.socials };
  for (const k of ["instagram", "facebook", "tiktok"] as const) {
    if (d[k]) socials[k] = d[k]!;
    else delete socials[k];
  }
  updateById(
    "tenants",
    tenantId,
    {
      tagline_fr: d.tagline_fr,
      tagline_en: d.tagline_en,
      description_fr: d.description_fr,
      description_en: d.description_en,
      phone: d.phone,
      whatsapp: d.whatsapp,
      email: d.email,
      website: d.website,
      hours: JSON.stringify({ fr: d.hours_fr, en: d.hours_en }),
      socials: JSON.stringify(socials),
      logo_media_id: d.logo_media_id || undefined,
      cover_media_id: d.cover_media_id || undefined,
      updated_at: nowIso(),
    },
    { sql: "id = ?", params: [tenantId] },
  );
  audit(actor, "tenant.profile_update", "tenant", tenantId, {}, tenantId);

  const sensitive: Record<string, string> = {};
  if (d.name && d.name !== current.name) sensitive.name = d.name;
  if (d.category_id && d.category_id !== current.category_id) {
    if (!get("SELECT 1 FROM categories WHERE id = ? AND active = 1", [d.category_id])) throw new ValidationError("Catégorie inconnue.");
    sensitive.category_id = d.category_id;
  }
  const pending = Object.keys(sensitive);
  if (pending.length) {
    const reqId = uid();
    insert("profile_change_requests", {
      id: reqId,
      tenant_id: tenantId,
      changes: JSON.stringify(sensitive),
      requested_by: actor.userId,
      created_at: nowIso(),
    });
    notifyStaff("profile.change_requested", { tenant: current.name, fields: pending.join(", ") }, "/admin/enseignes/modifications");
    audit(actor, "tenant.change_request", "tenant", tenantId, sensitive, tenantId);
  }
  return { pendingApproval: pending };
}

export function addGalleryImage(actor: Actor, mediaId: string) {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  assertMediaUsable(actor, mediaId);
  const n = get<{ n: number }>("SELECT COUNT(*) n FROM tenant_gallery WHERE tenant_id = ?", [tenantId])?.n ?? 0;
  if (Number(n) >= 12) throw new ValidationError("La galerie est limitée à 12 images.");
  run("INSERT OR IGNORE INTO tenant_gallery (tenant_id, media_id, sort) VALUES (?, ?, ?)", [tenantId, mediaId, Number(n)]);
}

export function removeGalleryImage(actor: Actor, mediaId: string) {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  run("DELETE FROM tenant_gallery WHERE tenant_id = ? AND media_id = ?", [tenantId, mediaId]);
}

export type ChangeRequest = {
  id: string;
  tenant_id: string;
  tenant_name: string;
  changes: Record<string, string>;
  status: string;
  review_note: string | null;
  created_at: string;
};

export function listChangeRequests(actor: Actor, status = "pending"): ChangeRequest[] {
  assertCan(actor, "tenants.manage");
  return all<Record<string, unknown>>(
    `SELECT r.*, t.name tenant_name FROM profile_change_requests r JOIN tenants t ON t.id = r.tenant_id
     WHERE r.status = ? ORDER BY r.created_at DESC`,
    [status],
  ).map((r) => ({ ...(r as unknown as ChangeRequest), changes: json(r.changes, {}) }));
}

export function ownChangeRequests(actor: Actor): ChangeRequest[] {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  return all<Record<string, unknown>>(
    `SELECT r.*, '' tenant_name FROM profile_change_requests r WHERE r.tenant_id = ? ORDER BY r.created_at DESC LIMIT 10`,
    [tenantId],
  ).map((r) => ({ ...(r as unknown as ChangeRequest), changes: json(r.changes, {}) }));
}

export function reviewChangeRequest(actor: Actor, id: string, approve: boolean, note = "") {
  assertCan(actor, "tenants.manage");
  const r = get<{ tenant_id: string; changes: string; status: string }>("SELECT * FROM profile_change_requests WHERE id = ?", [id]);
  if (!r || r.status !== "pending") throw new NotFoundError();
  tx(() => {
    if (approve) {
      const changes = json<Record<string, string>>(r.changes, {});
      updateById("tenants", r.tenant_id, { name: changes.name, category_id: changes.category_id, updated_at: nowIso() });
    }
    run("UPDATE profile_change_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?", [
      approve ? "approved" : "rejected",
      note.slice(0, 500),
      actor.userId,
      nowIso(),
      id,
    ]);
  });
  notifyTenant(r.tenant_id, approve ? "profile.change_approved" : "profile.change_rejected", { note }, "/portail-commercant/profil");
  audit(actor, approve ? "tenant.change_approve" : "tenant.change_reject", "tenant", r.tenant_id, { requestId: id }, r.tenant_id);
}

// ---------- Announcements ----------

export type Announcement = {
  id: string;
  tenant_id: string;
  title_fr: string;
  title_en: string;
  body_fr: string;
  body_en: string;
  published: number;
  expires_at: string | null;
  created_at: string;
};

export function publicAnnouncements(tenantId: string): Announcement[] {
  return all<Announcement>(
    `SELECT * FROM announcements WHERE tenant_id = ? AND published = 1 AND (expires_at IS NULL OR expires_at >= ?)
     ORDER BY created_at DESC LIMIT 5`,
    [tenantId, nowIso()],
  );
}

export function ownAnnouncements(actor: Actor): Announcement[] {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  return all<Announcement>("SELECT * FROM announcements WHERE tenant_id = ? ORDER BY created_at DESC", [tenantId]);
}

const annSchema = z.object({
  title_fr: requiredText(140),
  title_en: optionalText(140),
  body_fr: optionalText(1500),
  body_en: optionalText(1500),
  expires_at: z
    .string()
    .optional()
    .transform((v) => (v && !Number.isNaN(Date.parse(v)) ? new Date(v).toISOString() : null)),
});

export function createAnnouncement(actor: Actor, input: unknown) {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  const d = parse(annSchema, input);
  const id = uid();
  insert("announcements", { id, tenant_id: tenantId, ...d, published: 1, created_by: actor.userId, created_at: nowIso() });
  audit(actor, "announcement.create", "announcement", id, { title: d.title_fr }, tenantId);
  return id;
}

export function deleteAnnouncement(actor: Actor, id: string) {
  const tenantId = retailerTenantId(actor, "tenant.profile");
  const r = run("DELETE FROM announcements WHERE id = ? AND tenant_id = ?", [id, tenantId]);
  if (!r.changes) throw new ForbiddenError();
}
