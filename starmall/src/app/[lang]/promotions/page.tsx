import Link from "next/link";
import type { Metadata } from "next";
import { href, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { activePromotions, PROMOTION_TYPES } from "@/lib/services/promotions";
import { PromoCard } from "@/components/public/Cards";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "promotions", title: `${d.promo.title} — STAR MALL Yaoundé`, description: d.promo.lead });
}

export default async function PromotionsPage({ params, searchParams }: LangParams & { searchParams: Promise<Record<string, string | undefined>> }) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const sp = await searchParams;
  // Landing-placed offers first, then every other live offer (expired ones are never returned).
  const landing = activePromotions({ placement: "landing" });
  const live = [...landing, ...activePromotions({}).filter((p) => !landing.some((l) => l.id === p.id))];
  const type = PROMOTION_TYPES.includes(sp.type as never) ? sp.type : "";
  const shown = type ? live.filter((p) => p.type === type) : live;
  const types = PROMOTION_TYPES.filter((ty) => live.some((p) => p.type === ty));
  const base = href(locale, "promotions");

  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.promo.title, url: base },
        ]}
        title={d.promo.title}
        lead={d.promo.lead}
      />
      <section className="section-tight">
        <div className="wrap">
          {types.length > 1 && (
            <nav className="tabs chips" aria-label={d.promo.title}>
              <Link className="chip" href={base} aria-current={!type ? "page" : undefined} aria-pressed={!type}>
                {d.promo.all}
              </Link>
              {types.map((ty) => (
                <Link key={ty} className="chip" href={`${base}?type=${ty}`} aria-current={type === ty ? "page" : undefined} aria-pressed={type === ty}>
                  {d.promo.types[ty] ?? ty}
                </Link>
              ))}
            </nav>
          )}
          {shown.length ? (
            <div className="promo-grid">
              {shown.map((p, i) => (
                <PromoCard key={p.id} p={p} locale={locale} d={d} eager={i < 3} />
              ))}
            </div>
          ) : (
            <p className="empty">{d.home.noPromos}</p>
          )}
        </div>
      </section>
    </>
  );
}
