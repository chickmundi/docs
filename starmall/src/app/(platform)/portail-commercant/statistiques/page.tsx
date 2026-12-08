import { requireRetailer } from "@/lib/auth";
import { tenantStats, promotionPerformance } from "@/lib/services/analytics";
import { MainHead, Bars } from "@/components/platform/Shell";

export const metadata = { title: "Statistiques" };

const LABELS: Record<string, string> = {
  profile_view: "Vues de la fiche",
  promotion_impression: "Affichages de vos promotions",
  promotion_click: "Ouvertures de vos promotions",
  product_view: "Vues produits",
  whatsapp_click: "Clics WhatsApp",
  phone_click: "Clics téléphone",
  website_click: "Clics site web",
  contact_click: "Clics réseaux sociaux / e-mail",
  cta_click: "Clics sur vos boutons",
  event_view: "Vues de vos événements",
};

export default async function PortalStats({ searchParams }: { searchParams: Promise<{ j?: string }> }) {
  const actor = await requireRetailer("tenant.analytics");
  const days = [7, 30, 90].includes(Number((await searchParams).j)) ? Number((await searchParams).j) : 30;
  const s = tenantStats(actor, days);
  const promos = promotionPerformance(actor);
  return (
    <>
      <MainHead title="Statistiques" lead="Mesure anonyme de l'audience de votre fiche sur le site STAR MALL.">
        {[7, 30, 90].map((d) => (
          <a key={d} className="chip" aria-pressed={d === days} href={`?j=${d}`}>
            {d} jours
          </a>
        ))}
      </MainHead>
      <div className="stats">
        {Object.entries(LABELS).map(([k, l]) => (
          <div className="stat" key={k}>
            <span className="n">{s.totals[k as keyof typeof s.totals]}</span>
            <span className="l">{l}</span>
          </div>
        ))}
      </div>
      <section className="panel">
        <h2>Par jour</h2>
        <Bars daily={s.daily} />
      </section>
      <section className="panel">
        <h2>Performance des promotions (depuis leur création)</h2>
        {promos.length ? (
          <table className="table">
            <thead>
              <tr>
                <th>Promotion</th>
                <th>Affichages</th>
                <th>Clics</th>
                <th>Taux</th>
              </tr>
            </thead>
            <tbody>
              {promos.map((p) => (
                <tr key={p.id}>
                  <td>{p.title_fr}</td>
                  <td>{p.impressions}</td>
                  <td>{p.clicks}</td>
                  <td>{p.impressions ? `${Math.round((p.clicks / p.impressions) * 100)} %` : "—"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <p className="muted">Aucune promotion.</p>
        )}
      </section>
    </>
  );
}
