import type { Metadata, Viewport } from "next";
import { notFound } from "next/navigation";
import "../globals.css";
import { archivo } from "@/lib/fonts";
import { isLocale, t, href, LOCALES, type Locale } from "@/lib/i18n";
import { getSettings } from "@/lib/services/settings";
import { Header } from "@/components/public/Header";
import { Footer } from "@/components/public/Footer";
import { Assistant } from "@/components/public/Assistant";
import { RevealObserver } from "@/components/public/Interactive";
import { siteUrl, mallJsonLd, JsonLdScript } from "@/lib/seo";

export const dynamic = "force-dynamic";

export function generateStaticParams() {
  return LOCALES.map((lang) => ({ lang }));
}

export const viewport: Viewport = { themeColor: "#0F1B2D", width: "device-width", initialScale: 1 };

export async function generateMetadata({ params }: { params: Promise<{ lang: string }> }): Promise<Metadata> {
  const { lang } = await params;
  const locale: Locale = isLocale(lang) ? lang : "fr";
  const s = getSettings();
  return {
    metadataBase: new URL(siteUrl()),
    title: { default: locale === "fr" ? "STAR MALL Yaoundé — Centre commercial, boutiques & restaurants à Bastos" : "STAR MALL Yaoundé — Shopping centre, stores & dining in Bastos", template: "%s | STAR MALL Yaoundé" },
    description: locale === "fr" ? s.seo.description_fr : s.seo.description_en,
    icons: { icon: "/icon.svg" },
    formatDetection: { telephone: true },
  };
}

export default async function PublicLayout({ children, params }: { children: React.ReactNode; params: Promise<{ lang: string }> }) {
  const { lang } = await params;
  if (!isLocale(lang)) notFound();
  const d = t(lang);
  const s = getSettings();
  const links = [
    { href: href(lang, "boutiques"), label: d.nav.stores },
    { href: href(lang, "restaurants"), label: d.nav.dining },
    { href: href(lang, "promotions"), label: d.nav.promotions },
    { href: href(lang, "evenements"), label: d.nav.events },
    { href: href(lang, "visite"), label: d.nav.visit },
  ];
  return (
    <html lang={lang} className={archivo.variable}>
      <body>
        <script type="application/ld+json" dangerouslySetInnerHTML={JsonLdScript(mallJsonLd(s, lang))} />
        <Header locale={lang} nav={d.nav} links={links} siteName={s.name} />
        <main id="main">{children}</main>
        <Footer locale={lang} d={d} s={s} />
        {s.features.assistant_enabled && <Assistant locale={lang} d={d.assistant} />}
        <RevealObserver />
      </body>
    </html>
  );
}
