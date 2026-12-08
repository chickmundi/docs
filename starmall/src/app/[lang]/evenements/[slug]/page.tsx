import Link from "next/link";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { href, loc, formatDate, formatTime, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type SlugParams } from "@/lib/page";
import { pageMeta, siteUrl, JsonLdScript } from "@/lib/seo";
import { getPublicEvent } from "@/lib/services/events";
import { getSettings } from "@/lib/services/settings";
import { Picture } from "@/components/Picture";
import { TrackView, TrackedLink, ShareButtons } from "@/components/public/Interactive";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: SlugParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const { slug } = await params;
  const e = getPublicEvent(slug);
  if (!e) return { title: "STAR MALL", robots: { index: false } };
  return pageMeta({
    locale,
    section: "evenements",
    rest: [slug],
    title: `${loc(e, "title", locale)} | STAR MALL Yaoundé`,
    description: loc(e, "description", locale).slice(0, 160),
    image: e.cover_media_id ? `/media/${e.cover_media_id}` : null,
  });
}

const gcal = (s: string) => s.replace(/[-:]/g, "").replace(/\.\d{3}/, "");

export default async function EventPage({ params }: SlugParams) {
  const locale: Locale = await pageLocale(params);
  const { slug } = await params;
  const d = dict(locale);
  const e = getPublicEvent(slug);
  if (!e) notFound();
  const s = getSettings();
  const title = loc(e, "title", locale);
  const description = loc(e, "description", locale);
  const terms = loc(e, "terms", locale);
  const url = siteUrl() + href(locale, "evenements", e.slug);
  const isPast = new Date(e.ends_at).getTime() < Date.now();
  const where = e.location_text || `${s.name}, ${s.address}, ${s.city}`;
  const calUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${gcal(e.starts_at)}/${gcal(e.ends_at)}&location=${encodeURIComponent(where)}&details=${encodeURIComponent(url)}`;

  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "Event",
    name: title,
    description,
    startDate: e.starts_at,
    endDate: e.ends_at,
    eventStatus: "https://schema.org/EventScheduled",
    eventAttendanceMode: "https://schema.org/OfflineEventAttendanceMode",
    image: e.cover_media_id ? `${siteUrl()}/media/${e.cover_media_id}` : undefined,
    location: { "@type": "Place", name: s.name, address: { "@type": "PostalAddress", streetAddress: s.address, addressLocality: s.city, addressCountry: "CM" } },
    organizer: { "@type": "Organization", name: e.tenant_name ?? s.name },
    url,
  };

  return (
    <>
      <TrackView type="event_view" entityType="event" entityId={e.id} locale={locale} />
      <script type="application/ld+json" dangerouslySetInnerHTML={JsonLdScript(jsonLd)} />
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.nav.events, url: href(locale, "evenements") },
          { name: title, url: href(locale, "evenements", e.slug) },
        ]}
        title={title}
      />
      <section className="section-tight">
        <div className="wrap detail">
          <div className="frame reveal">
            <Picture mediaId={e.cover_media_id} alt={title} seed={e.slug} variant="atrium" eager />
          </div>
          <div>
            <p>
              <span className="badge badge-amber">{d.events.kinds[e.kind] ?? e.kind}</span> {isPast && <span className="badge">{d.events.past}</span>}
            </p>
            <div className="prose">
              {description.split(/\n{2,}/).map((para, i) => (
                <p key={i}>{para}</p>
              ))}
            </div>
            <dl>
              <dt>{d.events.when}</dt>
              <dd>
                {formatDate(e.starts_at, locale, { weekday: "long", day: "numeric", month: "long", year: "numeric" })}, {formatTime(e.starts_at, locale)} – {formatDate(e.ends_at, locale, { day: "numeric", month: "long" })}, {formatTime(e.ends_at, locale)}
              </dd>
              <dt>{d.events.where}</dt>
              <dd>{where}</dd>
              <dt>{d.events.organizer}</dt>
              <dd>{e.tenant_slug ? <Link className="link" href={href(locale, "boutiques", e.tenant_slug)}>{e.tenant_name}</Link> : s.name}</dd>
              {terms && (
                <>
                  <dt>{d.promo.terms}</dt>
                  <dd className="small" style={{ whiteSpace: "pre-line" }}>
                    {terms}
                  </dd>
                </>
              )}
            </dl>
            {!isPast && (
              <div className="hero-ctas" style={{ marginTop: "1.5rem" }}>
                {e.registration_url && (
                  <TrackedLink className="btn btn-amber" href={e.registration_url} external type="cta_click" entityType="event" entityId={e.id} locale={locale}>
                    {d.events.register}
                  </TrackedLink>
                )}
                <a className="btn btn-ghost" href={calUrl} target="_blank" rel="noopener noreferrer">
                  {d.events.addToCalendar}
                </a>
              </div>
            )}
            <ShareButtons url={url} title={title} labels={{ share: d.promo.share, copy: d.promo.copy, copied: d.promo.copied }} />
          </div>
        </div>
      </section>
    </>
  );
}
