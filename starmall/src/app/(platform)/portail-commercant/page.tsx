import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { getOwnTenant, ownChangeRequests } from "@/lib/services/tenants";
import { promotionCounts, listOwnPromotions, runPromotionHousekeeping } from "@/lib/services/promotions";
import { enquiryCounts } from "@/lib/services/enquiries";
import { tenantStats } from "@/lib/services/analytics";
import { listNotifications, renderNotification } from "@/lib/services/notifications";
import { MainHead, Pill, fmt, Bars } from "@/components/platform/Shell";

export const metadata = { title: "Tableau de bord" };

export default async function PortalHome({ searchParams }: { searchParams: Promise<{ denied?: string }> }) {
  const actor = await requireRetailer();
  runPromotionHousekeeping();
  const t = getOwnTenant(actor);
  const pc = promotionCounts(t.id);
  const stats = tenantStats(actor, 30);
  const notes = listNotifications(actor, 5);
  const promos = listOwnPromotions(actor).slice(0, 5);
  const requests = ownChangeRequests(actor).filter((r) => r.status === "pending");
  const { denied } = await searchParams;
  const clicks = stats.totals.whatsapp_click + stats.totals.phone_click + stats.totals.website_click + stats.totals.contact_click + stats.totals.cta_click + stats.totals.promotion_click;
  return (
    <>
      <MainHead title={`Bonjour ${actor.name.split(" ")[0]}`} lead={`Votre espace ${t.name} sur STAR MALL.`}>
        <Link className="btn btn-amber" href="/portail-commercant/promotions/nouvelle">
          Nouvelle promotion
        </Link>
        <Link className="btn btn-ghost" href={`/fr/boutiques/${t.slug}`} target="_blank">
          Voir ma fiche
        </Link>
      </MainHead>
      {denied && <p className="notice notice-warn">Cette section est réservée au responsable de l&apos;enseigne.</p>}
      {t.status !== "active" && <p className="notice notice-warn">Votre fiche est actuellement désactivée par STAR MALL et n&apos;apparaît pas sur le site.</p>}
      <div className="stats">
        <Link className="stat" href="/portail-commercant/promotions">
          <span className="n">{pc.active}</span>
          <span className="l">Promotions en ligne</span>
        </Link>
        <Link className="stat" href="/portail-commercant/promotions">
          <span className="n">{pc.pending}</span>
          <span className="l">En attente de validation</span>
        </Link>
        <Link className="stat" href="/portail-commercant/promotions">
          <span className="n">{pc.changes}</span>
          <span className="l">À corriger</span>
        </Link>
        <Link className="stat" href="/portail-commercant/demandes">
          <span className="n">{enquiryCounts(t.id)}</span>
          <span className="l">Nouvelles demandes</span>
        </Link>
        <Link className="stat" href="/portail-commercant/statistiques">
          <span className="n">{stats.totals.profile_view}</span>
          <span className="l">Vues de la fiche (30 j)</span>
        </Link>
        <Link className="stat" href="/portail-commercant/statistiques">
          <span className="n">{clicks}</span>
          <span className="l">Clics de contact (30 j)</span>
        </Link>
      </div>
      <div className="split">
        <section className="panel">
          <h2>Activité des 30 derniers jours</h2>
          <Bars daily={stats.daily} />
        </section>
        <section className="panel">
          <h2>Notifications</h2>
          {notes.length ? (
            <ul className="list-plain">
              {notes.map((n) => (
                <li key={n.id}>
                  {n.link ? <Link href={n.link}>{renderNotification(n)}</Link> : renderNotification(n)}
                  <div className="muted small">{fmt(n.created_at, true)}</div>
                </li>
              ))}
            </ul>
          ) : (
            <p className="muted">Aucune notification pour le moment.</p>
          )}
        </section>
      </div>
      {requests.length > 0 && (
        <p className="notice">
          {requests.length} demande(s) de modification (nom ou catégorie) en attente de validation par STAR MALL.
        </p>
      )}
      <section className="panel">
        <h2>Dernières promotions</h2>
        {promos.length ? (
          <ul className="list-plain">
            {promos.map((p) => (
              <li key={p.id} className="actions-row" style={{ justifyContent: "space-between" }}>
                <Link href={`/portail-commercant/promotions/${p.id}`}>{p.title_fr}</Link>
                <span className="actions-row">
                  <span className="muted small">jusqu&apos;au {fmt(p.ends_at)}</span>
                  <Pill status={p.status} />
                </span>
              </li>
            ))}
          </ul>
        ) : (
          <p className="muted">
            Aucune promotion. <Link href="/portail-commercant/promotions/nouvelle">Créez votre première offre</Link> : elle sera publiée après validation par STAR MALL.
          </p>
        )}
      </section>
    </>
  );
}
