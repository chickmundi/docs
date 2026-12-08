import Link from "next/link";
import type { ReactNode } from "react";
import { StarMark } from "@/components/icons";
import { logoutAction } from "@/app/actions/auth";
import { NavLinks, type NavItem } from "./NavLinks";

export function Shell({ items, root, context, sub, children }: { items: NavItem[]; root: string; context: string; sub: string; children: ReactNode }) {
  return (
    <div className="shell">
      <aside className="side">
        <div className="side-top">
          <Link href={root} className="brand">
            <StarMark /> STAR MALL
          </Link>
          <form action={logoutAction}>
            <button type="submit">Déconnexion</button>
          </form>
        </div>
        <Link href={root} className="brand side-brand">
          <StarMark /> STAR MALL
        </Link>
        <div className="side-context">
          <strong>{context}</strong>
          {sub}
        </div>
        <NavLinks items={items} root={root} />
        <div className="side-foot">
          <Link href="/fr" target="_blank">
            Voir le site public
          </Link>
          <form action={logoutAction}>
            <button type="submit">Déconnexion</button>
          </form>
        </div>
      </aside>
      <main className="main" id="contenu">
        {children}
      </main>
    </div>
  );
}

export function MainHead({ title, lead, children }: { title: string; lead?: string; children?: ReactNode }) {
  return (
    <div className="main-head">
      <div>
        <h1>{title}</h1>
        {lead && <p>{lead}</p>}
      </div>
      {children && <div className="actions-row">{children}</div>}
    </div>
  );
}

export function Pill({ status, label }: { status: string; label?: string }) {
  return <span className={`pill pill-${status}`}>{label ?? STATUS[status] ?? status}</span>;
}

export const STATUS: Record<string, string> = {
  draft: "Brouillon",
  pending: "En attente",
  changes_requested: "Modifications demandées",
  approved: "Approuvée",
  rejected: "Refusée",
  archived: "Archivée",
  new: "Nouvelle",
  in_progress: "En cours",
  closed: "Traitée",
  active: "Active",
  inactive: "Inactive",
  invited: "Invité",
  suspended: "Suspendu",
};

export const fmt = (iso: string | null | undefined, withTime = false) =>
  iso
    ? new Date(iso).toLocaleString("fr-FR", {
        timeZone: "Africa/Douala",
        day: "2-digit",
        month: "short",
        year: "numeric",
        ...(withTime ? { hour: "2-digit", minute: "2-digit" } : {}),
      })
    : "—";

export function Bars({ daily }: { daily: { day: string; views: number; clicks: number }[] }) {
  const max = Math.max(1, ...daily.map((d) => d.views + d.clicks));
  return (
    <figure style={{ margin: 0 }}>
      <div className="bars" role="img" aria-label={`Vues et clics par jour, ${daily.length} jours`}>
        {daily.map((d) => (
          <div key={d.day} style={{ display: "flex", flexDirection: "column", justifyContent: "end", height: "100%" }} title={`${d.day} : ${d.views} vues, ${d.clicks} clics`}>
            <span className="c" style={{ height: `${(d.clicks / max) * 100}%` }} />
            <span style={{ height: `${(d.views / max) * 100}%` }} />
          </div>
        ))}
      </div>
      <figcaption className="legend">
        <span>
          <i style={{ background: "var(--night)" }} />
          Vues
        </span>
        <span>
          <i style={{ background: "var(--amber)" }} />
          Clics (contact, WhatsApp, site, CTA)
        </span>
      </figcaption>
    </figure>
  );
}
