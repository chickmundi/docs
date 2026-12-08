import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { href, loc, formatDate, formatPhone, waLink, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type SlugParams } from "@/lib/page";
import { pageMeta, siteUrl, JsonLdScript } from "@/lib/seo";
import { getPublicTenant, tenantGallery, publicAnnouncements, listPublicTenants } from "@/lib/services/tenants";
import { activePromotions } from "@/lib/services/promotions";
import { tenantUpcomingEvents } from "@/lib/services/events";
import { publicProducts, formatXaf } from "@/lib/services/products";
import { getSettings } from "@/lib/services/settings";
import { Picture } from "@/components/Picture";
import { PhoneIcon, WhatsappIcon, GlobeIcon, MailIcon, PinIcon } from "@/components/icons";
import { PromoCard, EventRow, StoreCard } from "@/components/public/Cards";
import { TrackView, TrackedLink } from "@/components/public/Interactive";
import { EnquiryForm } from "@/components/public/Forms";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: SlugParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const { slug } = await params;
  const t = getPublicTenant(slug);
  if (!t) return { title: "STAR MALL" };
  const cat = locale === "fr" ? t.category_name_fr : t.category_name_en;
  return pageMeta({
    locale,
    section: "boutiques",
    rest: [slug],
    title: `${t.name}${cat ? ` — ${cat}` : ""} | STAR MALL Yaoundé`,
    description: loc(t, "description", locale).slice(0, 160) || loc(t, "tagline", locale),
    image: t.cover_media_id ? `/media/${t.cover_media_id}` : t.logo_media_id ? `/media/${t.logo_media_id}` : null,
  });
}

export default async function StorePage({ params }: SlugParams) {
  const locale: Locale = await pageLocale(params);
  const { slug } = await params;
  const d = dict(locale);
  const t = getPublicTenant(slug);
  if (!t) notFound();
  const s = getSettings();
  const promos = activePromotions({ tenantId: t.id });
  const events = tenantUpcomingEvents(t.id);
  const products = publicProducts(t.id);
  const announcements = publicAnnouncements(t.id);
  const gallery = tenantGallery(t.id);
  const similar = t.category_slug ? listPublicTenants({ category: t.category_slug }).filter((x) => x.id !== t.id).slice(0, 4) : [];
  const cat = locale === "fr" ? t.category_name_fr : t.category_name_en;
  const hours = locale === "en" ? t.hours.en || t.hours.fr : t.hours.fr;
  const description = loc(t, "description", locale);
  const url = siteUrl() + href(locale, "boutiques", t.slug);

  // Store structured data: only facts the retailer or mall actually published.
  const jsonLd = {
    "@context": "https://schema.org",
    "@type": t.category_slug === "restaurants-cafes" || t.category_slug === "desserts-gourmandises" ? "FoodEstablishment" : "Store",
    name: t.name,
    url,
    description: description || undefined,
    image: t.cover_media_id ? `${siteUrl()}/media/${t.cover_media_id}` : undefined,
    logo: t.logo_media_id ? `${siteUrl()}/media/${t.logo_media_id}` : undefined,
    telephone: t.phone ?? undefined,
    containedInPlace: { "@id": `${siteUrl()}/#mall`, "@type": "ShoppingCenter", name: s.name },
    address: { "@type": "PostalAddress", streetAddress: s.address, addressLocality: s.city, addressCountry: "CM" },
    sameAs: [t.website, ...Object.values(t.socials)].filter(Boolean),
  };

  return (
    <>
      <TrackView type="profile_view" entityType="tenant" entityId={t.id} locale={locale} />
      <script type="application/ld+json" dangerouslySetInnerHTML={JsonLdScript(jsonLd)} />
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.nav.stores, url: href(locale, "boutiques") },
          { name: t.name, url: href(locale, "boutiques", t.slug) },
        ]}
        title={t.name}
        lead={loc(t, "tagline", locale) || cat || undefined}
      >
        {cat && t.category_slug ? (
          <p style={{ marginTop: "1rem" }}>
            <Link className="chip" href={`${href(locale, "boutiques")}?categorie=${t.category_slug}`}>
              {cat}
            </Link>
          </p>
        ) : null}
      </PageHead>

      <div className="wrap">
        <div className="profile-cover reveal">
          <Picture mediaId={t.cover_media_id} alt="" seed={t.slug} variant="colonnade" eager />
        </div>
        <div className="profile-id">
          <div className="profile-logo">
            {t.logo_media_id ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={`/media/${t.logo_media_id}`} alt={`${t.name} logo`} />
            ) : (
              <span className="wordmark">{t.name}</span>
            )}
          </div>
          <div className="profile-actions">
            {t.whatsapp && (
              <TrackedLink className="btn btn-amber" href={waLink(t.whatsapp, d.store.waHello(t.name))} external type="whatsapp_click" entityType="tenant" entityId={t.id} locale={locale}>
                <WhatsappIcon /> {d.store.whatsapp}
              </TrackedLink>
            )}
            {t.phone && (
              <TrackedLink className="btn btn-ghost" href={`tel:${t.phone}`} type="phone_click" entityType="tenant" entityId={t.id} locale={locale}>
                <PhoneIcon /> {formatPhone(t.phone)}
              </TrackedLink>
            )}
            {t.website && (
              <TrackedLink className="btn btn-ghost" href={t.website} external type="website_click" entityType="tenant" entityId={t.id} locale={locale}>
                <GlobeIcon /> {d.store.website}
              </TrackedLink>
            )}
            <a className="btn btn-ghost" href="#demande">
              <MailIcon /> {d.store.contact}
            </a>
          </div>
        </div>

        <div className="profile-body">
          <div>
            {description && (
              <section className="profile-block" aria-labelledby="about-h">
                <h2 id="about-h">{d.store.about}</h2>
                <div className="prose">
                  {description.split(/\n{2,}/).map((para, i) => (
                    <p key={i}>{para}</p>
                  ))}
                </div>
              </section>
            )}

            {announcements.length > 0 && (
              <section className="profile-block" aria-labelledby="ann-h">
                <h2 id="ann-h">{d.store.announcements}</h2>
                <ul className="announcements">
                  {announcements.map((a) => (
                    <li key={a.id}>
                      <time dateTime={a.created_at} className="muted small">
                        {formatDate(a.created_at, locale)}
                      </time>
                      <h3>{loc(a, "title", locale)}</h3>
                      <p>{loc(a, "body", locale)}</p>
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {promos.length > 0 && (
              <section className="profile-block" aria-labelledby="promo-h">
                <h2 id="promo-h">{d.store.promotions}</h2>
                <div className="promo-grid">
                  {promos.map((p) => (
                    <PromoCard key={p.id} p={p} locale={locale} d={d} />
                  ))}
                </div>
              </section>
            )}

            {products.length > 0 && (
              <section className="profile-block" aria-labelledby="prod-h">
                <h2 id="prod-h">{d.store.products}</h2>
                <div className="product-grid">
                  {products.map((p) => (
                    <article className="product" key={p.id}>
                      <div className="frame">
                        <Picture mediaId={p.image_media_id} alt={loc(p, "name", locale)} seed={p.id} variant="arches" />
                        {p.is_new ? <span className="badge badge-amber">{d.stores.newBadge}</span> : null}
                      </div>
                      <h3>{loc(p, "name", locale)}</h3>
                      {p.price_xaf != null && (
                        <p className="price">
                          {p.promo_price_xaf != null ? (
                            <>
                              <s>{formatXaf(p.price_xaf, locale)}</s> {formatXaf(p.promo_price_xaf, locale)}
                            </>
                          ) : (
                            formatXaf(p.price_xaf, locale)
                          )}
                        </p>
                      )}
                      {loc(p, "description", locale) && <p className="muted small">{loc(p, "description", locale)}</p>}
                      {p.cta_url ? (
                        <TrackedLink className="link small" href={p.cta_url} external type="cta_click" entityType="product" entityId={p.id} locale={locale}>
                          {p.cta_label || d.common.learnMore}
                        </TrackedLink>
                      ) : t.whatsapp ? (
                        <TrackedLink
                          className="link small"
                          href={waLink(t.whatsapp, `${d.store.waHello(t.name)} ${loc(p, "name", locale)}`)}
                          external
                          type="whatsapp_click"
                          entityType="product"
                          entityId={p.id}
                          locale={locale}
                        >
                          {p.cta_label || d.store.whatsapp}
                        </TrackedLink>
                      ) : null}
                    </article>
                  ))}
                </div>
              </section>
            )}

            {gallery.length > 0 && (
              <section className="profile-block" aria-labelledby="gal-h">
                <h2 id="gal-h">{d.store.gallery}</h2>
                <div className="gallery">
                  {gallery.map((m) => (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img key={m} src={`/media/${m}`} alt={`${t.name}, ${d.store.gallery.toLowerCase()}`} loading="lazy" />
                  ))}
                </div>
              </section>
            )}

            {events.length > 0 && (
              <section className="profile-block" aria-labelledby="ev-h">
                <h2 id="ev-h">{d.store.events}</h2>
                <div className="event-list event-list-light">
                  {events.map((e) => (
                    <EventRow key={e.id} e={e} locale={locale} d={d} />
                  ))}
                </div>
              </section>
            )}

            <section className="profile-block" id="demande" aria-labelledby="enq-h">
              <h2 id="enq-h">{d.store.enquiryTitle}</h2>
              <EnquiryForm locale={locale} d={d.contact} tenantSlug={t.slug} defaultSubject={t.name} />
            </section>
          </div>

          <aside className="profile-aside" aria-label={d.store.contact}>
            <h2>{d.store.location}</h2>
            <p>
              <PinIcon /> {t.location_verified && t.location_label ? t.location_label : d.store.locationUnknown}
            </p>
            <p className="muted small">
              {s.name}, {s.address}, {s.city}
            </p>
            <h2>{d.store.hours}</h2>
            <p style={{ whiteSpace: "pre-line" }}>{hours || d.store.hoursUnknown}</p>
            {(t.email || Object.values(t.socials).some(Boolean)) && (
              <>
                <h2>{d.store.contact}</h2>
                <ul className="plain">
                  {t.email && (
                    <li>
                      <a className="link" href={`mailto:${t.email}`}>
                        {t.email}
                      </a>
                    </li>
                  )}
                  {Object.entries(t.socials)
                    .filter(([, v]) => v)
                    .map(([k, v]) => (
                      <li key={k}>
                        <TrackedLink className="link" href={v as string} external type="contact_click" entityType="tenant" entityId={t.id} locale={locale}>
                          {k.charAt(0).toUpperCase() + k.slice(1)}
                        </TrackedLink>
                      </li>
                    ))}
                </ul>
              </>
            )}
          </aside>
        </div>
      </div>

      {similar.length > 0 && (
        <section className="section section-paper" aria-labelledby="sim-h">
          <div className="wrap">
            <div className="section-head">
              <h2 id="sim-h">{d.store.similar}</h2>
              <Link className="btn btn-ghost" href={href(locale, "boutiques")}>
                {d.store.back}
              </Link>
            </div>
            <div className="store-grid">
              {similar.map((x) => (
                <StoreCard key={x.id} t={x} locale={locale} d={d} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
