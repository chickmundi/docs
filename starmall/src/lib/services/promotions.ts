import { z } from "zod";
import { all, get, insert, run, updateById, uid, nowIso, json } from "../db.ts";
import { type Actor, assertCan, retailerTenantId, isRetailer, assertOwnsRow } from "../rbac.ts";
import { NotFoundError, ValidationError, ForbiddenError } from "../errors.ts";
import { parse, requiredText, optionalText, optionalUrl, isoDate, slugify } from "../validation.ts";
import { audit } from "./audit.ts";
import { assertMediaUsable } from "./media.ts";
import { notifyStaff, notifyTenant } from "./notifications.ts";

export const PROMOTION_TYPES = [
  "discount",
  "special_offer",
  "seasonal_sale",
  "new_arrivals",
  "bogo",
  "product_launch",
  "restaurant_special",
  "limited_time",
  "mall_wide",
] as const;
export type PromotionType = (typeof PROMOTION_TYPES)[number];

export const PLACEMENTS = ["hero", "home", "category", "landing"] as const;
export type Placement = (typeof PLACEMENTS)[number];

export type PromotionStatus = "draft" | "pending" | "changes_requested" | "approved" | "rejected" | "archived";

export type Promotion = {
  id: string;
  slug: string;
  tenant_id: string | null;
  tenant_name: string | null;
  tenant_slug: string | null;
  tenant_whatsapp: string | null;
  category_slug: string | null;
  type: PromotionType;
  title_fr: string;
  title_en: string;
  description_fr: string;
  description_en: string;
  terms_fr: string;
  terms_en: string;
  image_media_id: string | null;
  cta_label_fr: string;
  cta_label_en: string;
  cta_url: string | null;
  starts_at: string;
  ends_at: string;
  status: PromotionStatus;
  review_note: string | null;
  featured: number;
  placements: Placement[];
  placement_order: number;
  submitted_at: string | null;
  created_at: string;
  updated_at: string;
};

const SELECT = `SELECT p.*, t.name tenant_name, t.slug tenant_slug, t.whatsapp tenant_whatsapp, c.slug category_slug
  FROM promotions p LEFT JOIN tenants t ON t.id = p.tenant_id LEFT JOIN categories c ON c.id = t.category_id`;

const hydrate = (r: Record<string, unknown>): Promotion => ({
  ...(r as unknown as Promotion),
  placements: json<Placement[]>(r.placements, []),
});

/** Visibility rule used everywhere on the public site: approved, started, not expired, tenant active. */
const LIVE = `p.status = 'approved' AND p.starts_at <= :now AND p.ends_at >= :now AND (p.tenant_id IS NULL OR t.status = 'active')`;

export function activePromotions(
  opts: { placement?: Placement; tenantId?: string; categorySlug?: string; featuredFirst?: boolean; limit?: number; type?: string } = {},
): Promotion[] {
  const where = [LIVE];
  const params: Record<string, string | number> = { now: nowIso() };
  if (opts.tenantId) {
    where.push("p.tenant_id = :tenant");
    params.tenant = opts.tenantId;
  }
  if (opts.categorySlug) {
    where.push("c.slug = :cat");
    params.cat = opts.categorySlug;
  }
  if (opts.type) {
    where.push("p.type = :type");
    params.type = opts.type;
  }
  let rows = all<Record<string, unknown>>(
    `${SELECT} WHERE ${where.join(" AND ")} ORDER BY p.featured DESC, p.placement_order, p.ends_at`,
    params,
  ).map(hydrate);
  if (opts.placement) rows = rows.filter((p) => p.placements.includes(opts.placement!));
  return opts.limit ? rows.slice(0, opts.limit) : rows;
}

export function getPublicPromotion(slug: string): Promotion | undefined {
  const r = get<Record<string, unknown>>(`${SELECT} WHERE p.slug = :slug AND ${LIVE}`, { slug, now: nowIso() });
  return r ? hydrate(r) : undefined;
}

// ---------- Validation ----------

const baseSchema = z
  .object({
    type: z.enum(PROMOTION_TYPES, { message: "Type invalide" }),
    title_fr: requiredText(140),
    title_en: optionalText(140),
    description_fr: requiredText(3000),
    description_en: optionalText(3000),
    terms_fr: optionalText(3000),
    terms_en: optionalText(3000),
    cta_label_fr: optionalText(40),
    cta_label_en: optionalText(40),
    cta_url: optionalUrl,
    image_media_id: z.string().trim().optional(),
    starts_at: isoDate,
    ends_at: isoDate,
  })
  .refine((d) => d.ends_at > d.starts_at, { message: "La date de fin doit suivre la date de début", path: ["ends_at"] });

function validate(actor: Actor, input: unknown) {
  const d = parse(baseSchema, input);
  if (d.ends_at < nowIso()) throw new ValidationError("La promotion est déjà terminée.", { ends_at: "Date passée" });
  assertMediaUsable(actor, d.image_media_id || null);
  if (isRetailer(actor) && d.type === "mall_wide") throw new ValidationError("Type réservé à la direction du mall.", { type: "Réservé" });
  return { ...d, image_media_id: d.image_media_id || null };
}

// ---------- Retailer workflow ----------

export function listOwnPromotions(actor: Actor): Promotion[] {
  const tenantId = retailerTenantId(actor, "tenant.promotions");
  return all<Record<string, unknown>>(`${SELECT} WHERE p.tenant_id = :t ORDER BY p.updated_at DESC`, { t: tenantId }).map(hydrate);
}

export function getPromotionForActor(actor: Actor, id: string): Promotion {
  const r = get<Record<string, unknown>>(`${SELECT} WHERE p.id = :id`, { id });
  if (!r) throw new NotFoundError();
  const p = hydrate(r);
  if (isRetailer(actor)) {
    retailerTenantId(actor, "tenant.promotions");
    assertOwnsRow(actor, p.tenant_id);
  } else assertCan(actor, "promotions.review");
  return p;
}

export function createOwnPromotion(actor: Actor, input: unknown, submit: boolean): string {
  const tenantId = retailerTenantId(actor, "tenant.promotions");
  const d = validate(actor, input);
  const id = uid();
  const now = nowIso();
  insert("promotions", {
    id,
    slug: `${slugify(d.title_fr)}-${id.slice(0, 6)}`,
    tenant_id: tenantId,
    ...d,
    status: submit ? "pending" : "draft",
    submitted_at: submit ? now : null,
    created_by: actor.userId,
    created_at: now,
    updated_at: now,
  });
  audit(actor, submit ? "promotion.submit" : "promotion.draft", "promotion", id, { title: d.title_fr }, tenantId);
  if (submit) announceSubmission(tenantId, d.title_fr, id);
  return id;
}

const EDITABLE: PromotionStatus[] = ["draft", "changes_requested", "rejected"];

export function updateOwnPromotion(actor: Actor, id: string, input: unknown, submit: boolean) {
  const tenantId = retailerTenantId(actor, "tenant.promotions");
  const p = getPromotionForActor(actor, id);
  if (!EDITABLE.includes(p.status)) throw new ValidationError("Cette promotion ne peut plus être modifiée.");
  const d = validate(actor, input);
  const now = nowIso();
  const r = updateById(
    "promotions",
    id,
    { ...d, status: submit ? "pending" : "draft", submitted_at: submit ? now : p.submitted_at, updated_at: now },
    { sql: "tenant_id = ?", params: [tenantId] },
  );
  if (!r.changes) throw new ForbiddenError();
  audit(actor, submit ? "promotion.submit" : "promotion.update", "promotion", id, { title: d.title_fr }, tenantId);
  if (submit) announceSubmission(tenantId, d.title_fr, id);
}

export function withdrawOwnPromotion(actor: Actor, id: string) {
  const tenantId = retailerTenantId(actor, "tenant.promotions");
  const r = run("UPDATE promotions SET status = 'archived', updated_at = ? WHERE id = ? AND tenant_id = ?", [nowIso(), id, tenantId]);
  if (!r.changes) throw new ForbiddenError();
  audit(actor, "promotion.withdraw", "promotion", id, {}, tenantId);
}

function announceSubmission(tenantId: string, title: string, id: string) {
  const t = get<{ name: string }>("SELECT name FROM tenants WHERE id = ?", [tenantId]);
  notifyStaff("promotion.submitted", { tenant: t?.name ?? "", title }, `/admin/promotions/${id}`);
}

// ---------- Mall administration ----------

export function listPromotionsAdmin(actor: Actor, opts: { status?: string; tenantId?: string } = {}): Promotion[] {
  assertCan(actor, "promotions.review");
  const where: string[] = [];
  const params: Record<string, string> = {};
  if (opts.status) {
    where.push("p.status = :status");
    params.status = opts.status;
  }
  if (opts.tenantId) {
    where.push("p.tenant_id = :tenant");
    params.tenant = opts.tenantId;
  }
  return all<Record<string, unknown>>(
    `${SELECT} ${where.length ? "WHERE " + where.join(" AND ") : ""}
     ORDER BY CASE p.status WHEN 'pending' THEN 0 ELSE 1 END, p.updated_at DESC`,
    params,
  ).map(hydrate);
}

export function createMallPromotion(actor: Actor, input: unknown & { tenant_id?: string }): string {
  assertCan(actor, "campaigns.manage");
  const d = validate(actor, input);
  const tenantId = (input as { tenant_id?: string }).tenant_id || null;
  if (tenantId && !get("SELECT 1 FROM tenants WHERE id = ?", [tenantId])) throw new ValidationError("Enseigne inconnue.");
  const id = uid();
  const now = nowIso();
  insert("promotions", {
    id,
    slug: `${slugify(d.title_fr)}-${id.slice(0, 6)}`,
    tenant_id: tenantId,
    ...d,
    status: "approved",
    reviewed_by: actor.userId,
    reviewed_at: now,
    created_by: actor.userId,
    created_at: now,
    updated_at: now,
  });
  audit(actor, "promotion.create_mall", "promotion", id, { title: d.title_fr }, tenantId);
  return id;
}

export function updatePromotionAdmin(actor: Actor, id: string, input: unknown) {
  assertCan(actor, "campaigns.manage");
  const p = getPromotionForActor(actor, id);
  const d = validate(actor, { ...input as object, type: (input as { type?: string }).type ?? p.type });
  updateById("promotions", id, { ...d, updated_at: nowIso() });
  audit(actor, "promotion.update_admin", "promotion", id, { title: d.title_fr }, p.tenant_id);
}

export type ReviewDecision = "approve" | "reject" | "changes";

export function reviewPromotion(actor: Actor, id: string, decision: ReviewDecision, note = "") {
  assertCan(actor, "promotions.review");
  const p = getPromotionForActor(actor, id);
  if (p.status !== "pending") throw new ValidationError("Seules les promotions en attente peuvent être examinées.");
  if (decision !== "approve" && !note.trim())
    throw new ValidationError("Merci d'indiquer un motif pour le commerçant.", { note: "Obligatoire" });
  const status: PromotionStatus = decision === "approve" ? "approved" : decision === "reject" ? "rejected" : "changes_requested";
  run("UPDATE promotions SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ?, updated_at = ? WHERE id = ?", [
    status,
    note.slice(0, 1000) || null,
    actor.userId,
    nowIso(),
    nowIso(),
    id,
  ]);
  if (p.tenant_id)
    notifyTenant(
      p.tenant_id,
      decision === "approve" ? "promotion.approved" : decision === "reject" ? "promotion.rejected" : "promotion.changes_requested",
      { title: p.title_fr, note },
      `/portail-commercant/promotions/${id}`,
    );
  audit(actor, `promotion.${decision}`, "promotion", id, { note }, p.tenant_id);
}

const placementSchema = z.object({
  featured: z.boolean(),
  placements: z.array(z.enum(PLACEMENTS)).max(PLACEMENTS.length),
  placement_order: z.coerce.number().int().min(0).max(999).default(0),
});

/** Campaign placement: which approved promotions appear on the hero, homepage, category pages and landing page. */
export function setPromotionPlacement(actor: Actor, id: string, input: unknown) {
  assertCan(actor, "campaigns.manage");
  const d = parse(placementSchema, input);
  const p = getPromotionForActor(actor, id);
  if (p.status !== "approved" && d.placements.length) throw new ValidationError("Seule une promotion approuvée peut être mise en avant.");
  run("UPDATE promotions SET featured = ?, placements = ?, placement_order = ?, updated_at = ? WHERE id = ?", [
    d.featured ? 1 : 0,
    JSON.stringify(d.placements),
    d.placement_order,
    nowIso(),
    id,
  ]);
  audit(actor, "promotion.placement", "promotion", id, d, p.tenant_id);
}

export function archivePromotion(actor: Actor, id: string) {
  assertCan(actor, "campaigns.manage");
  const p = getPromotionForActor(actor, id);
  run("UPDATE promotions SET status = 'archived', placements = '[]', featured = 0, updated_at = ? WHERE id = ?", [nowIso(), id]);
  audit(actor, "promotion.archive", "promotion", id, {}, p.tenant_id);
}

/**
 * Housekeeping (idempotent): archive expired promotions and warn retailers whose
 * campaigns end within 3 days. Public listings already exclude expired promotions
 * by date, so this only tidies the back office.
 */
export function runPromotionHousekeeping(): { archived: number; warned: number } {
  const now = nowIso();
  const archived = run(
    "UPDATE promotions SET status = 'archived', placements = '[]', featured = 0, updated_at = ? WHERE status = 'approved' AND ends_at < ?",
    [now, now],
  ).changes;
  const soon = new Date(Date.now() + 3 * 86400_000).toISOString();
  const expiring = all<{ id: string; tenant_id: string; title_fr: string; ends_at: string }>(
    `SELECT id, tenant_id, title_fr, ends_at FROM promotions
     WHERE status = 'approved' AND tenant_id IS NOT NULL AND expiry_notified = 0 AND ends_at >= ? AND ends_at <= ?`,
    [now, soon],
  );
  for (const p of expiring) {
    notifyTenant(
      p.tenant_id,
      "promotion.expiring",
      { title: p.title_fr, date: new Date(p.ends_at).toLocaleDateString("fr-FR", { timeZone: "Africa/Douala" }) },
      `/portail-commercant/promotions/${p.id}`,
      `expiring:${p.id}`,
    );
    run("UPDATE promotions SET expiry_notified = 1 WHERE id = ?", [p.id]);
  }
  return { archived: Number(archived), warned: expiring.length };
}

export function promotionCounts(tenantId?: string) {
  const now = nowIso();
  const scope = tenantId ? "AND tenant_id = ?" : "";
  const params = tenantId ? [tenantId] : [];
  const q = (cond: string, extra: string[] = []) =>
    Number(get<{ n: number }>(`SELECT COUNT(*) n FROM promotions WHERE ${cond} ${scope}`, [...extra, ...params])?.n ?? 0);
  return {
    active: q("status = 'approved' AND starts_at <= ? AND ends_at >= ?", [now, now]),
    scheduled: q("status = 'approved' AND starts_at > ?", [now]),
    pending: q("status = 'pending'"),
    changes: q("status IN ('changes_requested','rejected')"),
    drafts: q("status = 'draft'"),
  };
}
