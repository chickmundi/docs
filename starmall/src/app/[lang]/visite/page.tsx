import type { Metadata } from "next";
import { href, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { getSettings } from "@/lib/services/settings";
import { VisitBlock } from "@/components/public/VisitBlock";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({
    locale,
    section: "visite",
    title: `${d.visit.title} — STAR MALL Yaoundé`,
    description: locale === "fr" ? "Adresse, téléphone, horaires et itinéraire pour venir à STAR MALL, Nouvelle Route Bastos, Yaoundé." : "Address, phone, opening hours and directions to STAR MALL, Nouvelle Route Bastos, Yaoundé.",
  });
}

export default async function VisitPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const s = getSettings();
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.visit.title, url: href(locale, "visite") },
        ]}
        title={d.visit.title}
      />
      <section className="section-tight">
        <div className="wrap">
          <VisitBlock locale={locale} d={d} s={s} />
          <h2 style={{ margin: "clamp(3rem, 6vw, 5rem) 0 1.25rem" }}>{d.visit.services}</h2>
          {s.services.length ? (
            <ul className="services">
              {s.services.map((x, i) => (
                <li key={i}>{locale === "en" ? x.en || x.fr : x.fr}</li>
              ))}
            </ul>
          ) : (
            <p className="note">{d.visit.servicesEmpty}</p>
          )}
        </div>
      </section>
    </>
  );
}
