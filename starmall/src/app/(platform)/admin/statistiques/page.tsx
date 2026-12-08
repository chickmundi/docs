import { requireStaff } from "@/lib/auth";
import { mallStats, topTenants, promotionPerformance } from "@/lib/services/analytics";
import { get } from "@/lib/db";
import { MainHead, Bars } from "@/components/platform/Shell";

export const metadata = { title: "Statistiques" };

export default async function AdminStats({ searchParams }: { searchParams: Promise<{ j?: string }> }) {
  const actor = await requireStaff("analytics.mall");
  const j = Number((await searchParams).j);
  const days = [7, 30, 90].includes(j) ? j : 30;
  const s = mallStats(actor, days);
  const top = topTenants(actor, days);
  const promos = promotionPerformance(actor).slice(0, 15);
  const subs = Number(get<{ n: number }>("SELECT COUNT(*) n FROM newsletter_subscribers WHERE unsubscribed_at IS NULL")?.n ?? 0);
  const tiles: [string, number][] = [
    ["Vues de fiches enseignes", s.totals.profile_view],
    ["Affichages de promotions", s.totals.promotion_impression],
    ["Ouvertures de promotions", s.totals.promotion_click],
    ["Clics WhatsApp", s.totals.whatsapp_click],
    ["Clics téléphone", s.totals.phone_click],
    ["Clics sites web", s.totals.website_click],
    ["Vues d'événements", s.totals.event_view],
    ["Abonnés newsletter", subs],
  ];
  return (
    <>
      <MainHead title="Statistiques" lead="Mesure d'audience anonyme, sans cookie publicitaire.">
        {[7, 30, 90].map((d) => (
          <a key={d} className="chip" aria-pressed={d === days} href={`?j=${d}`}>
            {d} jours
          </a>
        ))}
      </MainHead>
      <div className="stats">
        {tiles.map(([l, v]) => (
          <div className="stat" key={l}>
            <span className="n">{v}</span>
            <span className="l">{l}</span>
          </div>
        ))}
      </div>
      <section className="panel">
        <h2>Par jour</h2>
        <Bars daily={s.daily} />
      </section>
      <div className="split">
        <section className="panel">
          <h2>Enseignes</h2>
          <table className="table">
            <thead>
              <tr>
                <th>Enseigne</th>
                <th>Vues</th>
                <th>Clics</th>
              </tr>
            </thead>
            <tbody>
              {top.map((t) => (
                <tr key={t.slug}>
                  <td>{t.name}</td>
                  <td>{t.views}</td>
                  <td>{t.clicks}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
        <section className="panel">
          <h2>Promotions</h2>
          <table className="table">
            <thead>
              <tr>
                <th>Promotion</th>
                <th>Affichages</th>
                <th>Clics</th>
              </tr>
            </thead>
            <tbody>
              {promos.map((p) => (
                <tr key={p.id}>
                  <td>{p.title_fr}</td>
                  <td>{p.impressions}</td>
                  <td>{p.clicks}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      </div>
    </>
  );
}
