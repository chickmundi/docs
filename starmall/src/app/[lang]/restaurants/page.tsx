import Link from "next/link";
import type { Metadata } from "next";
import { href, loc, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { listPublicTenants } from "@/lib/services/tenants";
import { activePromotions } from "@/lib/services/promotions";
import { Picture } from "@/components/Picture";
import { PromoCard } from "@/components/public/Cards";
import { PageHead } from "@/components/public/PageHead";

const FOOD = ["restaurants-cafes", "desserts-gourmandises"];

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "restaurants", title: `${d.dining.title} — STAR MALL Yaoundé`, description: d.dining.lead });
}

export default async function DiningPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const places = listPublicTenants().filter((t) => t.category_slug && FOOD.includes(t.category_slug));
  const offers = activePromotions({}).filter((p) => p.category_slug && FOOD.includes(p.category_slug));
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.dining.title, url: href(locale, "restaurants") },
        ]}
        title={d.dining.title}
        lead={d.dining.lead}
      />
      <section className="section-tight">
        <div className="wrap">
          {places.length ? (
            <div className="dining dining-page">
              {places.map((x) => (
                <Link key={x.id} href={href(locale, "boutiques", x.slug)} className="dining-item">
                  <div className="frame reveal">
                    <Picture mediaId={x.cover_media_id} alt="" seed={x.slug} variant="table" />
                  </div>
                  <div>
                    <h2 className="h3">{x.name}</h2>
                    <p className="muted small" style={{ margin: 0 }}>
                      {loc(x, "tagline", locale)}
                    </p>
                  </div>
                </Link>
              ))}
            </div>
          ) : (
            <p className="empty">{d.stores.empty}</p>
          )}
        </div>
      </section>
      {offers.length > 0 && (
        <section className="section section-paper" aria-labelledby="dp-h">
          <div className="wrap">
            <h2 id="dp-h" style={{ marginBottom: "2rem" }}>
              {d.home.promosTitle}
            </h2>
            <div className="promo-grid">
              {offers.map((p) => (
                <PromoCard key={p.id} p={p} locale={locale} d={d} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
