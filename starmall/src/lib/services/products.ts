import { z } from "zod";
import { all, get, insert, run, updateById, uid, nowIso } from "../db.ts";
import { type Actor, assertCan, retailerTenantId } from "../rbac.ts";
import { ForbiddenError, ValidationError } from "../errors.ts";
import { parse, requiredText, optionalText, optionalUrl, optionalXaf, checkbox } from "../validation.ts";
import { audit } from "./audit.ts";
import { assertMediaUsable } from "./media.ts";

export const AVAILABILITY = ["in_stock", "limited", "out_of_stock", "on_order"] as const;

export type Product = {
  id: string;
  tenant_id: string;
  tenant_name?: string;
  tenant_slug?: string;
  name_fr: string;
  name_en: string;
  description_fr: string;
  description_en: string;
  category: string;
  image_media_id: string | null;
  price_xaf: number | null;
  promo_price_xaf: number | null;
  availability: (typeof AVAILABILITY)[number];
  tags: string;
  is_new: number;
  cta_label: string;
  cta_url: string | null;
  published: number;
  created_at: string;
};

/** Public catalogue: only published products of active tenants that have the catalogue module enabled. */
const VISIBLE = `p.published = 1 AND t.status = 'active' AND t.catalogue_enabled = 1`;
const SELECT = `SELECT p.*, t.name tenant_name, t.slug tenant_slug FROM products p JOIN tenants t ON t.id = p.tenant_id`;

export function publicProducts(tenantId: string): Product[] {
  return all<Product>(`${SELECT} WHERE ${VISIBLE} AND p.tenant_id = ? ORDER BY p.is_new DESC, p.created_at DESC`, [tenantId]);
}

export function newArrivals(limit = 8): Product[] {
  return all<Product>(`${SELECT} WHERE ${VISIBLE} AND p.is_new = 1 ORDER BY p.created_at DESC LIMIT ?`, [limit]);
}

export function searchProducts(q: string, limit = 20): Product[] {
  const terms = q
    .toLowerCase()
    .split(/\s+/)
    .map((s) => s.replace(/[%_]/g, ""))
    .filter((s) => s.length >= 3);
  if (!terms.length) return [];
  const conds = terms.map(() => "(lower(p.name_fr) LIKE ? OR lower(p.name_en) LIKE ? OR lower(p.tags) LIKE ? OR lower(p.category) LIKE ?)");
  const params = terms.flatMap((t) => Array(4).fill(`%${t}%`));
  return all<Product>(`${SELECT} WHERE ${VISIBLE} AND (${conds.join(" OR ")}) LIMIT ?`, [...params, limit]);
}

export function allPublicProducts(): Product[] {
  return all<Product>(`${SELECT} WHERE ${VISIBLE} ORDER BY t.name, p.name_fr`);
}

function catalogueEnabled(tenantId: string) {
  return !!get<{ c: number }>("SELECT catalogue_enabled c FROM tenants WHERE id = ? AND catalogue_enabled = 1", [tenantId]);
}

export function listOwnProducts(actor: Actor): { enabled: boolean; products: Product[] } {
  const tenantId = retailerTenantId(actor, "tenant.products");
  return {
    enabled: catalogueEnabled(tenantId),
    products: all<Product>("SELECT * FROM products WHERE tenant_id = ? ORDER BY created_at DESC", [tenantId]),
  };
}

const schema = z.object({
  name_fr: requiredText(140),
  name_en: optionalText(140),
  description_fr: optionalText(2000),
  description_en: optionalText(2000),
  category: optionalText(80),
  image_media_id: z.string().trim().optional(),
  price_xaf: optionalXaf,
  promo_price_xaf: optionalXaf,
  availability: z.enum(AVAILABILITY).default("in_stock"),
  tags: optionalText(300),
  is_new: checkbox,
  cta_label: optionalText(40),
  cta_url: optionalUrl,
  published: checkbox,
});

export function saveOwnProduct(actor: Actor, input: unknown, id?: string): string {
  const tenantId = retailerTenantId(actor, "tenant.products");
  if (!catalogueEnabled(tenantId)) throw new ForbiddenError("Le catalogue n'est pas activé pour votre enseigne.");
  const d = parse(schema, input);
  if (d.promo_price_xaf !== null && d.price_xaf !== null && d.promo_price_xaf >= d.price_xaf)
    throw new ValidationError("Le prix promotionnel doit être inférieur au prix.", { promo_price_xaf: "Trop élevé" });
  assertMediaUsable(actor, d.image_media_id || null);
  const values = { ...d, image_media_id: d.image_media_id || null, is_new: d.is_new ? 1 : 0, published: d.published ? 1 : 0, updated_at: nowIso() };
  if (id) {
    const r = updateById("products", id, values, { sql: "tenant_id = ?", params: [tenantId] });
    if (!r.changes) throw new ForbiddenError();
    audit(actor, "product.update", "product", id, { name: d.name_fr }, tenantId);
    return id;
  }
  const newId = uid();
  insert("products", { id: newId, tenant_id: tenantId, ...values, created_at: nowIso() });
  audit(actor, "product.create", "product", newId, { name: d.name_fr }, tenantId);
  return newId;
}

export function deleteOwnProduct(actor: Actor, id: string) {
  const tenantId = retailerTenantId(actor, "tenant.products");
  const r = run("DELETE FROM products WHERE id = ? AND tenant_id = ?", [id, tenantId]);
  if (!r.changes) throw new ForbiddenError();
  audit(actor, "product.delete", "product", id, {}, tenantId);
}

export function getOwnProduct(actor: Actor, id: string): Product {
  const tenantId = retailerTenantId(actor, "tenant.products");
  const p = get<Product>("SELECT * FROM products WHERE id = ? AND tenant_id = ?", [id, tenantId]);
  if (!p) throw new ForbiddenError();
  return p;
}

export function listProductsAdmin(actor: Actor): Product[] {
  assertCan(actor, "products.moderate");
  return all<Product>(`${SELECT} ORDER BY p.created_at DESC LIMIT 500`);
}

export function setProductPublished(actor: Actor, id: string, published: boolean) {
  assertCan(actor, "products.moderate");
  run("UPDATE products SET published = ?, updated_at = ? WHERE id = ?", [published ? 1 : 0, nowIso(), id]);
  audit(actor, published ? "product.publish" : "product.unpublish", "product", id);
}

export const formatXaf = (n: number | null | undefined, locale: "fr" | "en" = "fr") =>
  n == null ? "" : `${new Intl.NumberFormat(locale === "fr" ? "fr-FR" : "en-US").format(n)} FCFA`;
