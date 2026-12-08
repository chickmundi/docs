import { requireStaff } from "@/lib/auth";
import { can, ROLE_LABELS, type Permission } from "@/lib/rbac";
import { unreadCount } from "@/lib/services/notifications";
import { promotionCounts } from "@/lib/services/promotions";
import { enquiryCounts } from "@/lib/services/enquiries";
import { get } from "@/lib/db";
import { Shell } from "@/components/platform/Shell";
import type { NavItem } from "@/components/platform/NavLinks";

export const metadata = { title: { default: "Administration", template: "%s · Admin STAR MALL" } };

export default async function AdminLayout({ children }: { children: React.ReactNode }) {
  const actor = await requireStaff();
  const n = (sql: string) => Number(get<{ n: number }>(sql)?.n ?? 0);
  const pendingEvents = n("SELECT COUNT(*) n FROM events WHERE status = 'pending'");
  const pendingChanges = n("SELECT COUNT(*) n FROM profile_change_requests WHERE status = 'pending'");
  const A = "/admin";
  const all: (NavItem & { perm?: Permission })[] = [
    { href: A, label: "Tableau de bord" },
    { href: `${A}/enseignes`, label: "Enseignes", perm: "tenants.view", count: pendingChanges, group: "Mall" },
    { href: `${A}/categories`, label: "Catégories", perm: "categories.manage" },
    { href: `${A}/promotions`, label: "Promotions", perm: "promotions.review", count: promotionCounts().pending },
    { href: `${A}/evenements`, label: "Événements", perm: "events.manage", count: pendingEvents },
    { href: `${A}/produits`, label: "Produits", perm: "products.moderate" },
    { href: `${A}/demandes`, label: "Demandes", perm: "enquiries.manage", count: enquiryCounts() },
    { href: `${A}/accueil`, label: "Page d'accueil", perm: "campaigns.manage", group: "Site" },
    { href: `${A}/contenu`, label: "Contenus & infos", perm: "content.manage" },
    { href: `${A}/medias`, label: "Médiathèque", perm: "media.manage" },
    { href: `${A}/newsletter`, label: "Newsletter", perm: "newsletter.manage" },
    { href: `${A}/statistiques`, label: "Statistiques", perm: "analytics.mall", group: "Pilotage" },
    { href: `${A}/notifications`, label: "Notifications", count: unreadCount(actor) },
    { href: `${A}/utilisateurs`, label: "Utilisateurs", perm: "tenants.view" },
    { href: `${A}/journal`, label: "Journal d'audit", perm: "audit.view" },
    { href: `${A}/configuration`, label: "Configuration", perm: "platform.settings" },
  ];
  const items = all.filter((i) => !i.perm || can(actor, i.perm)).map(({ perm: _p, ...i }) => i);
  return (
    <Shell items={items} root={A} context="Administration" sub={`${actor.name} · ${ROLE_LABELS[actor.role]}`}>
      {children}
    </Shell>
  );
}
