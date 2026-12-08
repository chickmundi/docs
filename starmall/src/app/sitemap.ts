import type { MetadataRoute } from "next";
import { siteUrl } from "@/lib/seo";
import { href, LOCALES, type Locale } from "@/lib/i18n";
import { listPublicTenants } from "@/lib/services/tenants";
import { activePromotions } from "@/lib/services/promotions";
import { upcomingEvents } from "@/lib/services/events";

export const dynamic = "force-dynamic";

const SECTIONS = ["", "boutiques", "promotions", "evenements", "restaurants", "visite", "a-propos", "contact", "confidentialite", "conditions"];

/** Every public page in both languages, with hreflang alternates. Only live content is listed. */
export default function sitemap(): MetadataRoute.Sitemap {
  const base = siteUrl();
  const entry = (build: (l: Locale) => string, lastModified?: string, priority = 0.6): MetadataRoute.Sitemap =>
    LOCALES.map((l) => ({
      url: base + build(l),
      lastModified: lastModified ? new Date(lastModified) : undefined,
      priority,
      alternates: { languages: Object.fromEntries(LOCALES.map((x) => [x, base + build(x)])) },
    }));

  return [
    ...SECTIONS.flatMap((s) => entry((l) => (s ? href(l, s) : href(l)), undefined, s ? 0.7 : 1)),
    ...listPublicTenants().flatMap((t) => entry((l) => href(l, "boutiques", t.slug), t.updated_at, 0.8)),
    ...activePromotions({}).flatMap((p) => entry((l) => href(l, "promotions", p.slug), p.updated_at, 0.6)),
    ...upcomingEvents().flatMap((e) => entry((l) => href(l, "evenements", e.slug), e.updated_at, 0.6)),
  ];
}
