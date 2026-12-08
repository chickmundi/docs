import { requireRetailer } from "@/lib/auth";
import { can, ROLE_LABELS } from "@/lib/rbac";
import { getOwnTenant } from "@/lib/services/tenants";
import { unreadCount } from "@/lib/services/notifications";
import { enquiryCounts } from "@/lib/services/enquiries";
import { promotionCounts } from "@/lib/services/promotions";
import { Shell } from "@/components/platform/Shell";

export const metadata = { title: { default: "Espace commerçant", template: "%s · Espace commerçant STAR MALL" } };

export default async function PortalLayout({ children }: { children: React.ReactNode }) {
  const actor = await requireRetailer();
  const t = getOwnTenant(actor);
  const P = "/portail-commercant";
  const pc = promotionCounts(t.id);
  const items = [
    { href: P, label: "Tableau de bord" },
    { href: `${P}/profil`, label: "Ma fiche" },
    { href: `${P}/promotions`, label: "Promotions", count: pc.changes },
    ...(t.catalogue_enabled ? [{ href: `${P}/produits`, label: "Produits" }] : []),
    { href: `${P}/evenements`, label: "Événements" },
    { href: `${P}/annonces`, label: "Annonces" },
    { href: `${P}/demandes`, label: "Demandes clients", count: enquiryCounts(t.id) },
    { href: `${P}/statistiques`, label: "Statistiques" },
    { href: `${P}/notifications`, label: "Notifications", count: unreadCount(actor) },
    ...(can(actor, "tenant.team") ? [{ href: `${P}/equipe`, label: "Équipe" }] : []),
  ];
  return (
    <Shell items={items} root={P} context={t.name} sub={`${actor.name} · ${ROLE_LABELS[actor.role]}`}>
      {children}
    </Shell>
  );
}
