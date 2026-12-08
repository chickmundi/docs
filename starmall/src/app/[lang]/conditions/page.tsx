import type { Metadata } from "next";
import { type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { getSettings } from "@/lib/services/settings";
import { LegalPage } from "@/components/public/LegalPage";

const FALLBACK = {
  fr: [
    "## Objet",
    "Ce site présente STAR MALL, ses enseignes, leurs promotions et les événements du centre commercial.",
    "## Informations publiées",
    "Les promotions, produits et prix sont publiés par chaque enseigne, sous sa responsabilité, après validation par STAR MALL. Ils sont valables dans la limite des dates et conditions indiquées et des stocks disponibles en magasin.",
    "## Assistant",
    "STAR Assistant répond à partir des informations publiées sur ce site. En cas de doute, contactez directement l'enseigne ou l'accueil de STAR MALL.",
  ],
  en: [
    "## Purpose",
    "This site presents STAR MALL, its stores, their promotions and the mall's events.",
    "## Published information",
    "Promotions, products and prices are published by each store, under its own responsibility, after approval by STAR MALL. They are valid within the stated dates and conditions and while stocks last in store.",
    "## Assistant",
    "STAR Assistant answers from the information published on this site. If in doubt, contact the store or STAR MALL directly.",
  ],
};

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "conditions", title: `${d.legal.termsTitle} — STAR MALL`, description: d.legal.termsTitle });
}

export default async function TermsPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const s = getSettings();
  const body = locale === "en" ? s.legal.terms_en || s.legal.terms_fr : s.legal.terms_fr;
  return <LegalPage locale={locale} d={d} section="conditions" title={d.legal.termsTitle} body={body} fallback={FALLBACK[locale]} />;
}
