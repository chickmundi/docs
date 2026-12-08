import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { can } from "@/lib/rbac";
import { listPromotionsAdmin, runPromotionHousekeeping } from "@/lib/services/promotions";
import { promotionPerformance } from "@/lib/services/analytics";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Promotions" };

const TABS: [string, string][] = [
  ["pending", "À valider"],
  ["approved", "Approuvées"],
  ["changes_requested", "Modifs demandées"],
  ["rejected", "Refusées"],
  ["archived", "Archivées"],
  ["", "Toutes"],
];

export default async function AdminPromotions({ searchParams }: { searchParams: Promise<{ statut?: string }> }) {
  const actor = await requireStaff("promotions.review");
  runPromotionHousekeeping();
  const sp = await searchParams;
  const statut = sp.statut ?? "pending";
  const list = listPromotionsAdmin(actor, { status: statut || undefined });
  const perf = new Map((can(actor, "analytics.mall") ? promotionPerformance(actor) : []).map((r) => [r.id, r]));
  const now = new Date().toISOString();
  return (
    <>
      <MainHead title="Promotions" lead="Validez les offres des commerçants et choisissez où elles apparaissent.">
        {can(actor, "campaigns.manage") && (
          <Link className="btn btn-amber" href="/admin/promotions/nouvelle">
            Créer une promotion
          </Link>
        )}
      </MainHead>
      <div className="chips tabs">
        {TABS.map(([v, l]) => (
          <Link key={v} className="chip" aria-pressed={statut === v} href={`?statut=${v}`}>
            {l}
          </Link>
        ))}
      </div>
      {list.length ? (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Promotion</th>
                <th>Enseigne</th>
                <th>Période</th>
                <th>Statut</th>
                <th>Emplacements</th>
                <th>Affichages / clics</th>
              </tr>
            </thead>
            <tbody>
              {list.map((p) => (
                <tr key={p.id}>
                  <td>
                    <Link href={`/admin/promotions/${p.id}`}>{p.title_fr}</Link>
                  </td>
                  <td>{p.tenant_name ?? "STAR MALL"}</td>
                  <td>
                    {fmt(p.starts_at)} → {fmt(p.ends_at)}
                    {p.status === "approved" && p.starts_at > now && <div className="muted small">programmée</div>}
                  </td>
                  <td>
                    <Pill status={p.status} />
                  </td>
                  <td className="small">{[p.featured && "à la une", ...p.placements].filter(Boolean).join(", ") || "—"}</td>
                  <td>
                    {perf.get(p.id)?.impressions ?? 0} / {perf.get(p.id)?.clicks ?? 0}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <section className="panel">
          <p className="muted">Aucune promotion dans cette liste.</p>
        </section>
      )}
    </>
  );
}
