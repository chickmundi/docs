import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listOwnPromotions } from "@/lib/services/promotions";
import { can } from "@/lib/rbac";
import { promotionPerformance as perf } from "@/lib/services/analytics";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";
import { t } from "@/lib/i18n";

export const metadata = { title: "Promotions" };

export default async function PortalPromotions() {
  const actor = await requireRetailer("tenant.promotions");
  const promos = listOwnPromotions(actor);
  const stats = new Map((can(actor, "tenant.analytics") ? perf(actor) : []).map((r) => [r.id, r]));
  const types = t("fr").promo.types;
  const now = new Date().toISOString();
  const state = (p: (typeof promos)[number]) =>
    p.status === "approved" ? (p.ends_at < now ? "Terminée" : p.starts_at > now ? "Programmée" : "En ligne") : undefined;
  return (
    <>
      <MainHead title="Promotions" lead="Chaque promotion est vérifiée par STAR MALL avant publication. Les offres expirées sont retirées automatiquement.">
        <Link className="btn btn-amber" href="/portail-commercant/promotions/nouvelle">
          Nouvelle promotion
        </Link>
      </MainHead>
      {promos.length === 0 ? (
        <section className="panel">
          <p>Vous n&apos;avez pas encore de promotion.</p>
          <Link className="btn btn-primary" href="/portail-commercant/promotions/nouvelle">
            Créer une promotion
          </Link>
        </section>
      ) : (
        <>
          <div className="table-wrap responsive">
            <table className="table">
              <thead>
                <tr>
                  <th>Titre</th>
                  <th>Type</th>
                  <th>Période</th>
                  <th>Statut</th>
                  <th>Vues</th>
                  <th>Clics</th>
                </tr>
              </thead>
              <tbody>
                {promos.map((p) => (
                  <tr key={p.id}>
                    <td>
                      <Link href={`/portail-commercant/promotions/${p.id}`}>{p.title_fr}</Link>
                    </td>
                    <td>{types[p.type]}</td>
                    <td>
                      {fmt(p.starts_at)} → {fmt(p.ends_at)}
                    </td>
                    <td>
                      <Pill status={p.status} label={state(p)} />
                    </td>
                    <td>{stats.get(p.id)?.impressions ?? 0}</td>
                    <td>{stats.get(p.id)?.clicks ?? 0}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="cards-m">
            {promos.map((p) => (
              <Link key={p.id} href={`/portail-commercant/promotions/${p.id}`}>
                <strong>{p.title_fr}</strong>
                <span className="muted small">
                  {fmt(p.starts_at)} → {fmt(p.ends_at)}
                </span>
                <span>
                  <Pill status={p.status} label={state(p)} />
                </span>
              </Link>
            ))}
          </div>
        </>
      )}
    </>
  );
}
