import { json } from "@/lib/api";
import { listCategories } from "@/lib/services/categories";

export function GET() {
  return json({ data: listCategories({ activeOnly: true }).map((c) => ({ slug: c.slug, name_fr: c.name_fr, name_en: c.name_en, stores: Number(c.store_count) })) }, 200, { "cache-control": "public, max-age=300" });
}
