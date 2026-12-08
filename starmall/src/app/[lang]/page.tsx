import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { isLocale, t, href, loc, formatPhone, type Locale } from "@/lib/i18n";
import { getSettings } from "@/lib/services/settings";
import { listPublicTenants } from "@/lib/services/tenants";
import { listCategories } from "@/lib/services/categories";
import { activePromotions } from "@/lib/services/promotions";
import { upcomingEvents } from "@/lib/services/events";
import { activeSocialPosts } from "@/lib/services/social";
import { CONSENT_TEXT } from "@/lib/services/newsletter";
import { Picture } from "@/components/Picture";
import { StarMark, PinIcon, SearchIcon } from "@/components/icons";
import { BrandTile, PromoCard, EventRow, StoreCard } from "@/components/public/Cards";
import { Rail } from "@/components/public/Interactive";
import { NewsletterForm } from "@/components/public/Forms";
import { pageMeta } from "@/lib/seo";
import { VisitBlock } from "@/components/public/VisitBlock";

export async function generateMetadata({ params }: { params: Promise<{ lang: string }> }): Promise<Metadata> {
  const { lang } = await params;
  const locale = (isLocale(lang) ? lang : "fr") as Locale;
  const s = getSettings();
  return pageMeta({
    locale,
    title: locale === "fr" ? "STAR MALL Yaoundé — Centre commercial, boutiques & restaurants à Bastos" : "STAR MALL Yaoundé — Shopping centre, stores & dining in Bastos",
    description: locale === "fr" ? s.seo.description_fr : s.seo.description_en,
    absolute: true,
  });
}

export default async function Home({ params }: { params: Promise<{ lang: string }> }) {
  const { lang } = await params;
  if (!isLocale(lang)) notFound();
  const locale = lang;
  const d = t(locale);
  const s = getSettings();
  const featured = listPublicTenants({ featured: true });
  const allStores = listPublicTenants();
  const categories = listCategories({ activeOnly: true }).filter((c) => Number(c.store_count) > 0);
  const heroPromo = activePromotions({ placement: "hero", limit: 1 })[0];
  const homePromos = activePromotions({ placement: "home" });
  const promos = homePromos.length ? homePromos : activePromotions({ limit: 8 });
  const dining = listPublicTenants().filter((x) => x.category_slug === "restaurants-cafes" || x.category_slug === "desserts-gourmandises");
  const events = upcomingEvents(4);
  const social = activeSocialPosts(7);
  const hero = s.hero;
  const titleLines = loc(hero, "title", locale).split("|");

  return (
    <>
      {/* 1. Hero */}
      <section className="hero" aria-labelledby="hero-title">
        <div className="hero-media">
          {hero.video_url ? (
            <video src={hero.video_url} autoPlay muted loop playsInline aria-hidden="true" />
          ) : (
            <Picture mediaId={hero.media_id} alt="" seed="hero" variant="night" eager />
          )}
        </div>
        <svg className="hero-star" viewBox="0 0 200 200" aria-hidden="true">
          <path d="M100 6c4.7 49.6 44.4 89.3 94 94-49.6 4.7-89.3 44.4-94 94-4.7-49.6-44.4-89.3-94-94 49.6-4.7 89.3-44.4 94-94Z" fill="none" stroke="currentColor" strokeWidth="0.6" />
        </svg>
        <div className="wrap hero-inner">
          <h1 id="hero-title" className="hero-title">
            {titleLines.map((l, i) => (
              <span className="line" key={i}>
                <span>{l}</span>
              </span>
            ))}
          </h1>
          <div className="hero-side">
            <p className="hero-place">
              <PinIcon /> {loc(hero, "eyebrow", locale)}
            </p>
            <p>{loc(hero, "subtitle", locale)}</p>
            <div className="hero-ctas">
              <Link className="btn btn-amber" href={href(locale, "a-propos")}>
                {loc(hero, "cta_primary", locale)}
              </Link>
              <Link className="btn btn-ghost-light" href={href(locale, "boutiques")}>
                {loc(hero, "cta_secondary", locale)}
              </Link>
            </div>
            {heroPromo && (
              <Link className="hero-campaign" href={href(locale, "promotions", heroPromo.slug)}>
                <StarMark width={18} style={{ color: "var(--amber)", flex: "none" }} />
                <span>
                  <strong>{loc(heroPromo, "title", locale)}</strong>
                  <span>{heroPromo.tenant_name ?? d.promo.mall}</span>
                </span>
              </Link>
            )}
          </div>
        </div>
      </section>

      {/* 2. Discover */}
      <section className="section" aria-labelledby="discover-title">
        <div className="wrap discover">
          <div className="discover-intro">
            <h2 id="discover-title">{loc(s.about, "title", locale)}</h2>
            <p className="lead" style={{ marginTop: "1.5rem" }}>
              {loc(s.about, "body", locale)}
            </p>
            <Link className="btn btn-ghost" href={href(locale, "a-propos")}>
              {d.common.learnMore}
            </Link>
          </div>
          <div className="discover-list">
            {s.experiences.map((x, i) => (
              <article className="experience" key={x.key}>
                <figure className="reveal">
                  <Picture mediaId={x.media_id} alt="" seed={x.key} variant={(["colonnade", "table", "atrium"] as const)[i % 3]} />
                </figure>
                <h3>{loc(x, "title", locale)}</h3>
                <p className="muted">{loc(x, "body", locale)}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      {/* 3. Featured brands */}
      <section className="section section-night" aria-labelledby="brands-title">
        <div className="wrap">
          <div className="section-head">
            <div>
              <h2 id="brands-title">{d.home.featuredTitle}</h2>
              <p className="lead">{d.home.featuredLead}</p>
            </div>
            <Link className="btn btn-ghost-light" href={href(locale, "boutiques")}>
              {d.home.allStores}
            </Link>
          </div>
          <div className="brand-wall">
            {featured.map((x) => (
              <BrandTile key={x.id} t={x} locale={locale} />
            ))}
          </div>
        </div>
      </section>

      {/* 4. Explore stores */}
      <section className="section" aria-labelledby="explore-title">
        <div className="wrap">
          <div className="section-head">
            <div>
              <h2 id="explore-title">{d.home.exploreTitle}</h2>
              <p className="lead">{d.home.exploreLead}</p>
            </div>
          </div>
          <form className="search" action={href(locale, "boutiques")} role="search" style={{ marginBottom: "1.25rem" }}>
            <label htmlFor="home-q" className="sr-only">
              {d.stores.search}
            </label>
            <SearchIcon />
            <input id="home-q" name="q" type="search" placeholder={d.stores.searchPlaceholder} />
          </form>
          <div className="chips" style={{ marginBottom: "2.5rem" }}>
            {categories.map((c) => (
              <Link key={c.id} className="chip" href={`${href(locale, "boutiques")}?categorie=${c.slug}`}>
                {locale === "fr" ? c.name_fr : c.name_en} <span className="count">{c.store_count}</span>
              </Link>
            ))}
            <Link className="chip" href={`${href(locale, "boutiques")}?filtre=promo`}>
              {d.stores.withPromo}
            </Link>
          </div>
          <div className="store-grid">
            {allStores.slice(0, 4).map((x) => (
              <StoreCard key={x.id} t={x} locale={locale} d={d} />
            ))}
          </div>
        </div>
      </section>

      {/* 5. Promotions */}
      <section className="section section-paper" aria-labelledby="promos-title">
        <div className="wrap">
          <div className="section-head">
            <div>
              <h2 id="promos-title">{d.home.promosTitle}</h2>
              <p className="lead">{d.home.promosLead}</p>
            </div>
            <Link className="btn btn-ghost" href={href(locale, "promotions")}>
              {d.home.allPromos}
            </Link>
          </div>
          {promos.length ? (
            <Rail labelPrev={locale === "fr" ? "Promotions précédentes" : "Previous promotions"} labelNext={locale === "fr" ? "Promotions suivantes" : "Next promotions"}>
              {promos.map((p) => (
                <PromoCard key={p.id} p={p} locale={locale} d={d} />
              ))}
            </Rail>
          ) : (
            <p className="empty">{d.home.noPromos}</p>
          )}
        </div>
      </section>

      {/* 6. Dining */}
      {dining.length > 0 && (
        <section className="section" aria-labelledby="dining-title">
          <div className="wrap">
            <div className="section-head">
              <div>
                <h2 id="dining-title">{d.home.diningTitle}</h2>
                <p className="lead">{d.home.diningLead}</p>
              </div>
              <Link className="btn btn-ghost" href={href(locale, "restaurants")}>
                {d.dining.title}
              </Link>
            </div>
            <div className="dining">
              {dining.map((x) => (
                <Link key={x.id} href={href(locale, "boutiques", x.slug)} className="dining-item">
                  <div className="frame reveal">
                    <Picture mediaId={x.cover_media_id} alt="" seed={x.slug} variant="table" />
                  </div>
                  <div>
                    <h3>{x.name}</h3>
                    <p className="muted small" style={{ margin: 0 }}>
                      {loc(x, "tagline", locale)}
                    </p>
                  </div>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* 7. Events */}
      <section className="section section-night" aria-labelledby="events-title">
        <div className="wrap">
          <div className="section-head">
            <div>
              <h2 id="events-title">{d.home.eventsTitle}</h2>
              <p className="lead">{d.home.eventsLead}</p>
            </div>
            <Link className="btn btn-ghost-light" href={href(locale, "evenements")}>
              {d.home.allEvents}
            </Link>
          </div>
          {events.length ? (
            <div className="event-list">
              {events.map((e) => (
                <EventRow key={e.id} e={e} locale={locale} d={d} />
              ))}
            </div>
          ) : (
            <p className="muted">{d.home.noEvents}</p>
          )}
        </div>
      </section>

      {/* 8. Visit */}
      <section className="section" aria-labelledby="visit-title">
        <div className="wrap">
          <h2 id="visit-title" style={{ marginBottom: "2.5rem" }}>
            {d.home.visitTitle}
          </h2>
          <VisitBlock locale={locale} d={d} s={s} compact />
        </div>
      </section>

      {/* 9. Social */}
      <section className="section section-paper" aria-labelledby="social-title">
        <div className="wrap">
          <div className="section-head">
            <div>
              <h2 id="social-title">{d.home.socialTitle}</h2>
              <p className="lead">{d.home.socialLead}</p>
            </div>
            <div className="social-links">
              {Object.entries(s.socials)
                .filter(([, v]) => v)
                .map(([k, v]) => (
                  <a key={k} className="btn btn-ghost btn-sm" href={v} target="_blank" rel="noopener noreferrer">
                    {k.charAt(0).toUpperCase() + k.slice(1)}
                  </a>
                ))}
              <a className="btn btn-ghost btn-sm" href={`https://wa.me/${s.whatsapp.replace(/\D/g, "")}`} target="_blank" rel="noopener noreferrer">
                WhatsApp {formatPhone(s.whatsapp)}
              </a>
            </div>
          </div>
          {social.length ? (
            <div className="social-grid">
              {social.map((p) => (
                <a key={p.id} href={p.url} target="_blank" rel="noopener noreferrer">
                  <Picture mediaId={p.media_id} alt={loc(p, "caption", locale)} seed={p.id} />
                  <span className="cap">{loc(p, "caption", locale) || p.platform}</span>
                </a>
              ))}
            </div>
          ) : (
            <div className="social-grid" aria-hidden="true">
              {["arches", "atrium", "colonnade", "night", "table"].map((v) => (
                <div key={v} style={{ aspectRatio: "1", overflow: "hidden" }}>
                  <Picture mediaId={null} alt="" seed={v} variant={v as "arches"} />
                </div>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* 10. Newsletter */}
      <section className="section section-night" aria-labelledby="nl-title">
        <div className="wrap newsletter">
          <div>
            <h2 id="nl-title">{d.home.newsletterTitle}</h2>
            <p className="lead" style={{ marginTop: "1rem" }}>
              {d.home.newsletterLead}
            </p>
          </div>
          <NewsletterForm locale={locale} d={d.newsletter} consentText={CONSENT_TEXT[locale]} />
        </div>
      </section>
    </>
  );
}
