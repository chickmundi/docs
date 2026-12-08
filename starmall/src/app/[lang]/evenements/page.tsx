import type { Metadata } from "next";
import { href, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { upcomingEvents, pastEvents } from "@/lib/services/events";
import { EventRow } from "@/components/public/Cards";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "evenements", title: `${d.events.title} — STAR MALL Yaoundé`, description: d.events.lead });
}

export default async function EventsPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const upcoming = upcomingEvents();
  const past = pastEvents(12);
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.nav.events, url: href(locale, "evenements") },
        ]}
        title={d.events.title}
        lead={d.events.lead}
      />
      <section className="section-tight" aria-labelledby="up-h">
        <div className="wrap">
          <h2 id="up-h" className="sr-only">
            {d.events.upcoming}
          </h2>
          {upcoming.length ? (
            <div className="event-list event-list-light">
              {upcoming.map((e) => (
                <EventRow key={e.id} e={e} locale={locale} d={d} />
              ))}
            </div>
          ) : (
            <p className="empty">{d.home.noEvents}</p>
          )}
        </div>
      </section>
      {past.length > 0 && (
        <section className="section section-paper past" aria-labelledby="past-h">
          <div className="wrap">
            <h2 id="past-h" style={{ marginBottom: "2rem" }}>
              {d.events.past}
            </h2>
            <div className="event-list event-list-light">
              {past.map((e) => (
                <EventRow key={e.id} e={e} locale={locale} d={d} />
              ))}
            </div>
          </div>
        </section>
      )}
    </>
  );
}
