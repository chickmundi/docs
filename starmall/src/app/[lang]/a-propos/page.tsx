import Link from "next/link";
import type { Metadata } from "next";
import { href, loc, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { getSettings } from "@/lib/services/settings";
import { listCategories } from "@/lib/services/categories";
import { Picture } from "@/components/Picture";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const s = getSettings();
  return pageMeta({ locale, section: "a-propos", title: locale === "fr" ? "Le mall — STAR MALL Yaoundé" : "The mall — STAR MALL Yaoundé", description: locale === "fr" ? s.seo.description_fr : s.seo.description_en });
}

export default async function AboutPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const s = getSettings();
  const cats = listCategories({ activeOnly: true }).filter((c) => Number(c.store_count) > 0);
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.nav.about, url: href(locale, "a-propos") },
        ]}
        title={loc(s.about, "title", locale)}
      />
      <div className="wrap">
        <div className="profile-cover reveal">
          <Picture mediaId={s.about.media_id} alt="" seed="about" variant="atrium" eager />
        </div>
      </div>
      <section className="section">
        <div className="wrap discover">
          <div className="discover-intro">
            <div className="prose lead">
              {loc(s.about, "body", locale)
                .split(/\n{2,}/)
                .map((p, i) => (
                  <p key={i}>{p}</p>
                ))}
            </div>
            <div className="chips" style={{ marginTop: "2rem" }}>
              {cats.map((c) => (
                <Link key={c.id} className="chip" href={`${href(locale, "boutiques")}?categorie=${c.slug}`}>
                  {locale === "fr" ? c.name_fr : c.name_en} <span className="count">{c.store_count}</span>
                </Link>
              ))}
            </div>
          </div>
          <div className="discover-list">
            {s.experiences.map((x, i) => (
              <article className="experience" key={x.key}>
                <figure className="reveal">
                  <Picture mediaId={x.media_id} alt="" seed={x.key} variant={(["colonnade", "table", "atrium"] as const)[i % 3]} />
                </figure>
                <h2 className="h3">{loc(x, "title", locale)}</h2>
                <p className="muted">{loc(x, "body", locale)}</p>
              </article>
            ))}
          </div>
        </div>
      </section>
      <section className="section section-night">
        <div className="wrap section-head" style={{ marginBottom: 0 }}>
          <h2>{d.home.visitTitle}</h2>
          <div className="hero-ctas">
            <Link className="btn btn-amber" href={href(locale, "visite")}>
              {d.nav.visit}
            </Link>
            <Link className="btn btn-ghost-light" href={href(locale, "boutiques")}>
              {d.home.allStores}
            </Link>
          </div>
        </div>
      </section>
    </>
  );
}
