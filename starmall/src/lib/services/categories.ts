import { z } from "zod";
import { all, get, insert, run, updateById, uid, nowIso } from "../db.ts";
import { assertCan, type Actor } from "../rbac.ts";
import { parse, requiredText, slugify, checkbox } from "../validation.ts";
import { NotFoundError, ValidationError } from "../errors.ts";
import { audit } from "./audit.ts";

export type Category = {
  id: string;
  slug: string;
  name_fr: string;
  name_en: string;
  sort: number;
  active: number;
  store_count?: number;
};

export function listCategories(opts: { activeOnly?: boolean } = {}): Category[] {
  return all<Category>(
    `SELECT c.*, (SELECT COUNT(*) FROM tenants t WHERE t.category_id = c.id AND t.status = 'active') store_count
     FROM categories c ${opts.activeOnly ? "WHERE c.active = 1" : ""} ORDER BY c.sort, c.name_fr`,
  );
}

export function getCategoryBySlug(slug: string) {
  return get<Category>("SELECT * FROM categories WHERE slug = ? AND active = 1", [slug]);
}

const schema = z.object({
  name_fr: requiredText(80),
  name_en: requiredText(80),
  slug: z.string().trim().max(80).optional(),
  sort: z.coerce.number().int().min(0).max(999).default(0),
  active: checkbox,
});

export function saveCategory(actor: Actor, input: unknown, id?: string) {
  assertCan(actor, "categories.manage");
  const data = parse(schema, input);
  const slug = slugify(data.slug || data.name_fr);
  const clash = get<{ id: string }>("SELECT id FROM categories WHERE slug = ?", [slug]);
  if (clash && clash.id !== id) throw new ValidationError("Ce slug est déjà utilisé.", { slug: "Déjà utilisé" });
  if (id) {
    if (!get("SELECT 1 FROM categories WHERE id = ?", [id])) throw new NotFoundError();
    updateById("categories", id, { ...data, slug, active: data.active ? 1 : 0 });
    audit(actor, "category.update", "category", id, data);
    return id;
  }
  const newId = uid();
  insert("categories", { id: newId, ...data, slug, active: data.active ? 1 : 0, created_at: nowIso() });
  audit(actor, "category.create", "category", newId, data);
  return newId;
}

export function deleteCategory(actor: Actor, id: string) {
  assertCan(actor, "categories.manage");
  const used = get<{ n: number }>("SELECT COUNT(*) n FROM tenants WHERE category_id = ?", [id]);
  if (used && Number(used.n) > 0)
    throw new ValidationError("Cette catégorie contient encore des enseignes. Désactivez-la ou réaffectez les enseignes.");
  run("DELETE FROM categories WHERE id = ?", [id]);
  audit(actor, "category.delete", "category", id);
}
