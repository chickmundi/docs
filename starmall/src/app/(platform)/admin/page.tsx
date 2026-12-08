import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { can } from "@/lib/rbac";
import { get } from "@/lib/db";
import { promotionCounts, listPromotionsAdmin, runPromotionHousekeeping } from "@/lib/services/promotions";
import { enquiryCounts } from "@/lib/services/enquiries";
import { mallStats, topTenants } from "@/lib/services/analytics";
import { listNotifications, renderNotification } from "@/lib/services/notifications";
import { MainHead, fmt, Bars } from "@/components/platform/Shell";

export const metadata = { title: "Tableau de bord" };

export default async function AdminHome({ searchParams }: { searchParams: Promise<{ denied?: string }> }) {
  const actor = await requireStaff();
  const { denied } = await searchParams;
  runPromotionHousekeeping();
  const n = (sql: string) => Number(get<{ n: number }>(sql)?.n ?? 0);
  const pc = promotionCounts();
  const stats = can(actor, "analytics.mall") ? mallStats(actor, 30) : null;
  const top = can(actor, "analytics.mall") ? topTenants(actor, 30).slice(0, 5) : [];
  const queue = can(actor, "promotions.review") ? listPromotionsAdmin(actor, { status: "pending" }).slice(0, 6) : [];
  const notes = listNotifications(actor, 6);
  const tiles: [string, number, string, boolean][] = [
    ["Promotions à valider", pc.pending, "/admin/promotions?statut=pending", can(actor, "promotions.review")],
    ["Promotions en ligne", pc.active, "/admin/promotions?statut=approved", can(actor, "promotions.review")],
    ["Événements à valider", n("SELECT COUNT(*) n FROM events WHERE status = 'pending'"), "/admin/evenements", can(actor, "events.manage")],
    ["Modifications d'enseigne", n("SELECT COUNT(*) n FROM profile_change_requests WHERE status = 'pending'"), "/admin/enseignes/modifications", can(actor, "tenants.manage")],
    ["Demandes au mall", enquiryCounts(), "/admin/demandes", can(actor, "enquiries.manage")],
    ["Enseignes actives", n("SELECT COUNT(*) n FROM tenants WHERE status = 'active'"), "/admin/enseignes", can(actor, "tenants.view")],
  ];
  return (
    <>
      <MainHead title="Tableau de bord" lead={`Bonjour ${actor.name.split(" ")[0]}. Voici ce qui demande votre attention.`} />
      {denied && <p className="notice notice-warn">Votre rôle ne donne pas accès à cette section.</p>}
      <div className="stats">
        {tiles
          .filter((t) => t[3])
          .map(([l, v, href]) => (
            <Link className="stat" href={href} key={l}>
              <span className="n">{v}</span>
              <span className="l">{l}</span>
            </Link>
          ))}
      </div>
      <div className="split">
        <section className="panel">
          <h2>File de validation</h2>
          {queue.length ? (
            <ul className="list-plain">
              {queue.map((p) => (
                <li key={p.id} className="actions-row" style={{ justifyContent: "space-between" }}>
                  <span>
                    <Link href={`/admin/promotions/${p.id}`}>{p.title_fr}</Link>
                    <span className="muted"> · {p.tenant_name}</span>
                  </span>
                  <span className="muted small">soumise le {fmt(p.submitted_at)}</span>
                </li>
              ))}
            </ul>
          ) : (
            <p className="muted">Aucune promotion en attente.</p>
          )}
        </section>
        <section className="panel">
          <h2>Notifications</h2>
          {notes.length ? (
            <ul className="list-plain">
              {notes.map((x) => (
                <li key={x.id}>
                  {x.link ? <Link href={x.link}>{renderNotification(x)}</Link> : renderNotification(x)}
                  <div className="muted small">{fmt(x.created_at, true)}</div>
                </li>
              ))}
            </ul>
          ) : (
            <p className="muted">Rien de nouveau.</p>
          )}
        </section>
      </div>
      {stats && (
        <div className="split">
          <section className="panel">
            <h2>Audience du site (30 jours)</h2>
            <Bars daily={stats.daily} />
          </section>
          <section className="panel">
            <h2>Enseignes les plus consultées</h2>
            {top.length ? (
              <ol style={{ margin: 0, paddingLeft: "1.2rem" }}>
                {top.map((t) => (
                  <li key={t.slug}>
                    {t.name} <span className="muted small">— {t.views} vues, {t.clicks} clics</span>
                  </li>
                ))}
              </ol>
            ) : (
              <p className="muted">Pas encore de données.</p>
            )}
          </section>
        </div>
      )}
    </>
  );
}
