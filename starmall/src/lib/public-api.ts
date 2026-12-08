import type { Tenant } from "./services/tenants.ts";
import type { Promotion } from "./services/promotions.ts";

/** Public JSON shapes: only published, non-sensitive fields. */
export const publicStore = (t: Tenant) => ({
  slug: t.slug,
  name: t.name,
  category: t.category_slug,
  tagline_fr: t.tagline_fr,
  tagline_en: t.tagline_en || t.tagline_fr,
  location: t.location_verified ? t.location_label : null,
  phone: t.phone,
  whatsapp: t.whatsapp,
  website: t.website,
  logo: t.logo_media_id ? `/media/${t.logo_media_id}` : null,
  active_promotions: t.active_promotions ?? 0,
});

export const publicPromotion = (p: Promotion) => ({
  slug: p.slug,
  type: p.type,
  title_fr: p.title_fr,
  title_en: p.title_en || p.title_fr,
  starts_at: p.starts_at,
  ends_at: p.ends_at,
  store: p.tenant_slug ? { slug: p.tenant_slug, name: p.tenant_name } : null,
  image: p.image_media_id ? `/media/${p.image_media_id}` : null,
});
