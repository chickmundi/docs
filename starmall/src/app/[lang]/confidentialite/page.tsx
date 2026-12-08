import type { Metadata } from "next";
import { type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { getSettings } from "@/lib/services/settings";
import { LegalPage } from "@/components/public/LegalPage";

const FALLBACK = {
  fr: [
    "## Données collectées",
    "Ce site collecte uniquement les informations que vous nous transmettez volontairement : votre adresse e-mail et vos centres d'intérêt lorsque vous vous inscrivez à la newsletter, et vos coordonnées et votre message lorsque vous envoyez une demande à STAR MALL ou à une enseigne.",
    "## Utilisation",
    "Ces informations servent uniquement à vous répondre et, si vous y avez consenti, à vous envoyer la newsletter. Une demande adressée à une enseigne est transmise à cette seule enseigne.",
    "## Mesure d'audience",
    "Nous comptons de façon anonyme les consultations de fiches, de promotions et les clics de contact afin d'améliorer le site et d'informer les enseignes. Aucun profil individuel n'est constitué et aucun cookie publicitaire n'est utilisé.",
    "## Vos droits",
    "Chaque e-mail contient un lien de désabonnement. Pour toute demande d'accès, de rectification ou de suppression, contactez STAR MALL via la page Contact.",
  ],
  en: [
    "## What we collect",
    "This site only collects information you choose to send us: your email address and interests when you subscribe to the newsletter, and your contact details and message when you send an enquiry to STAR MALL or a store.",
    "## How we use it",
    "We use it only to reply to you and, if you agreed, to send the newsletter. An enquiry addressed to a store is shared with that store only.",
    "## Audience measurement",
    "We count profile views, promotion views and contact clicks anonymously to improve the site and inform our retailers. No individual profile is built and no advertising cookies are used.",
    "## Your rights",
    "Every email includes an unsubscribe link. For access, correction or deletion requests, contact STAR MALL through the Contact page.",
  ],
};

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "confidentialite", title: `${d.legal.privacyTitle} — STAR MALL`, description: d.legal.privacyTitle });
}

export default async function PrivacyPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const s = getSettings();
  const body = locale === "en" ? s.legal.privacy_en || s.legal.privacy_fr : s.legal.privacy_fr;
  return <LegalPage locale={locale} d={d} section="confidentialite" title={d.legal.privacyTitle} body={body} fallback={FALLBACK[locale]} />;
}
