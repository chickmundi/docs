import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { href, loc, formatDate, waLink, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type SlugParams } from "@/lib/page";
import { pageMeta, siteUrl, JsonLdScript } from "@/lib/seo";
import { getPublicPromotion, activePromotions } from "@/lib/services/promotions";
import { Picture } from "@/components/Picture";
import { WhatsappIcon } from "@/components/icons";
import { PromoCard, daysLeft } from "@/components/public/Cards";
import { TrackView, TrackedLink, ShareButtons } from "@/components/public/Interactive";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: SlugParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const { slug } = await params;
  const p = getPublicPromotion(slug);
  if (!p) return { title: "STAR MALL", robots: { index: false } };
  return pageMeta({
    locale,
    section: "promotions",
    rest: [slug],
    title: `${loc(p, "title", locale)} — ${p.tenant_name ?? "STAR MALL"} | STAR MALL Yaoundé`,
    description: loc(p, "description", locale).slice(0, 160),
    image: p.image_media_id ? `/media/${p.image_media_id}` : null,
  });
}

export default async function PromotionPage({ params }: SlugParams) {
  const locale: Locale = await pageLocale(params);
  const { slug } = await params;
  const d = dict(locale);
  const p = getPublicPromotion(slug);
  if (!p) notFound();
  const title = loc(p, "title", locale);
  const description = loc(p, "description", locale);
  const terms = loc(p, "terms", locale);
  const cta = loc(p, "cta_label", locale);
  const url = siteUrl() + href(locale, "promotions", p.slug);
  const more = activePromotions({ limit: 5 }).filter((x) => x.id !== p.id).slice(0, 4);

  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "Offer",
    name: title,
    description,
    url,
    validFrom: p.starts_at,
    validThrough: p.ends_at,
    image: p.image_media_id ? `${siteUrl()}/media/${p.image_media_id}` : undefined,
    offeredBy: { "@type": p.tenant_id ? "Store" : "ShoppingCenter", name: p.tenant_name ?? "STAR MALL" },
  };

  return (
    <>
      <TrackView type="promotion_click" entityType="promotion" entityId={p.id} locale={locale} />
      <script type="application/ld+json" dangerouslySetInnerHTML={JsonLdScript(jsonLd)} />
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.promo.title, url: href(locale, "promotions") },
          { name: title, url: href(locale, "promotions", p.slug) },
        ]}
        title={title}
      />
      <section className="section-tight">
        <div className="wrap detail">
          <div className="frame reveal">
            <Picture mediaId={p.image_media_id} alt={title} seed={p.slug} eager />
          </div>
          <div>
            <p>
              <span className="badge badge-amber">{d.promo.types[p.type] ?? p.type}</span>
            </p>
            <div className="prose">
              {description.split(/\n{2,}/).map((para, i) => (
                <p key={i}>{para}</p>
              ))}
            </div>
            <dl>
              <dt>{locale === "fr" ? "Enseigne" : "Store"}</dt>
              <dd>{p.tenant_slug ? <Link className="link" href={href(locale, "boutiques", p.tenant_slug)}>{p.tenant_name}</Link> : d.promo.mall}</dd>
              <dt>{d.events.when}</dt>
              <dd>
                {d.promo.from} {formatDate(p.starts_at, locale)} {d.promo.to} {formatDate(p.ends_at, locale)}
                <br />
                <span className="muted small">{d.promo.endsIn(daysLeft(p.ends_at))}</span>
              </dd>
              {terms && (
                <>
                  <dt>{d.promo.terms}</dt>
                  <dd className="small" style={{ whiteSpace: "pre-line" }}>
                    {terms}
                  </dd>
                </>
              )}
            </dl>
            <div className="hero-ctas" style={{ marginTop: "1.5rem" }}>
              {p.cta_url ? (
                <TrackedLink className="btn btn-amber" href={p.cta_url} external={/^https?:/.test(p.cta_url)} type="cta_click" entityType="promotion" entityId={p.id} locale={locale}>
                  {cta || d.common.learnMore}
                </TrackedLink>
              ) : p.tenant_whatsapp ? (
                <TrackedLink
                  className="btn btn-amber"
                  href={waLink(p.tenant_whatsapp, `${d.store.waHello(p.tenant_name ?? "")} ${title}`)}
                  external
                  type="whatsapp_click"
                  entityType="promotion"
                  entityId={p.id}
                  locale={locale}
                >
                  <WhatsappIcon /> {cta || d.store.whatsapp}
                </TrackedLink>
              ) : null}
              {p.tenant_slug && (
                <Link className="btn btn-ghost" href={href(locale, "boutiques", p.tenant_slug)}>
                  {d.promo.viewStore}
                </Link>
              )}
            </div>
            <ShareButtons url={url} title={title} labels={{ share: d.promo.share, copy: d.promo.copy, copied: d.promo.copied }} />
          </div>
        </div>
      </section>
      {more.length > 0 && (
        <section className="section section-paper" aria-labelledby="more-h">
          <div className="wrap">
            <div className="section-head">
              <h2 id="more-h">{d.home.promosTitle}</h2>
              <Link className="btn btn-ghost" href={href(locale, "promotions")}>
                {d.home.allPromos}
              </Link>
            </div>
            <div className="promo-grid">
              {more.map((x) => (
                <PromoCard key={x.id} p={x} locale={locale} d={d} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
