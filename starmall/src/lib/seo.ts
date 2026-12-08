import type { Metadata } from "next";
import { href, type Locale } from "./i18n.ts";
import type { MallSettings } from "./services/settings.ts";

export const siteUrl = () => (process.env.SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

/** Canonical + hreflang alternates for a localized page. */
export function pageMeta(opts: {
  locale: Locale;
  section?: string;
  rest?: string[];
  title: string;
  description: string;
  image?: string | null;
  noindex?: boolean;
  absolute?: boolean;
}): Metadata {
  // The root layout's title template appends " | STAR MALL Yaoundé"; avoid repeating it.
  const short = opts.title.replace(/\s*[—|]\s*STAR MALL( Yaoundé)?$/, "");
  const path = (l: Locale) => href(l, opts.section, ...(opts.rest ?? []));
  const url = siteUrl() + path(opts.locale);
  const images = opts.image ? [{ url: siteUrl() + opts.image }] : [{ url: `${siteUrl()}/og-default.png`, width: 1200, height: 630 }];
  return {
    title: opts.absolute ? { absolute: opts.title } : short,
    description: opts.description,
    alternates: { canonical: url, languages: { fr: siteUrl() + path("fr"), en: siteUrl() + path("en"), "x-default": siteUrl() + path("fr") } },
    openGraph: {
      type: "website",
      url,
      title: opts.title,
      description: opts.description,
      siteName: "STAR MALL",
      locale: opts.locale === "fr" ? "fr_CM" : "en_CM",
      images,
    },
    twitter: { card: "summary_large_image", title: opts.title, description: opts.description },
    robots: opts.noindex ? { index: false, follow: true } : undefined,
  };
}

export function mallJsonLd(s: MallSettings, locale: Locale) {
  const sameAs = Object.values(s.socials).filter(Boolean);
  return {
    "@context": "https://schema.org",
    "@type": "ShoppingCenter",
    "@id": `${siteUrl()}/#mall`,
    name: s.name,
    url: `${siteUrl()}/${locale}`,
    telephone: s.phone,
    description: locale === "fr" ? s.seo.description_fr : s.seo.description_en,
    address: {
      "@type": "PostalAddress",
      streetAddress: s.address,
      addressLocality: s.city,
      addressCountry: "CM",
    },
    ...(s.latitude && s.longitude ? { geo: { "@type": "GeoCoordinates", latitude: s.latitude, longitude: s.longitude } } : {}),
    ...(s.hours_confirmed && s.hours.length
      ? {
          openingHours: s.hours.filter((h) => !h.closed).map((h) => `${h.days_en} ${h.open}-${h.close}`),
        }
      : {}),
    ...(sameAs.length ? { sameAs } : {}),
  };
}

export function breadcrumbJsonLd(items: { name: string; url: string }[]) {
  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map((it, i) => ({ "@type": "ListItem", position: i + 1, name: it.name, item: siteUrl() + it.url })),
  };
}

export function JsonLdScript(data: unknown) {
  return { __html: JSON.stringify(data).replace(/</g, "\\u003c") };
}
