import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { listEventsAdmin } from "@/lib/services/events";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Événements" };

export default async function AdminEvents() {
  const actor = await requireStaff("events.manage");
  const list = listEventsAdmin(actor);
  const now = new Date().toISOString();
  return (
    <>
      <MainHead title="Événements" lead="Événements du mall et propositions des enseignes. Les événements passés sont archivés automatiquement sur le site.">
        <Link className="btn btn-amber" href="/admin/evenements/nouveau">
          Créer un événement
        </Link>
      </MainHead>
      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Événement</th>
              <th>Organisateur</th>
              <th>Date</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            {list.map((e) => (
              <tr key={e.id}>
                <td>
                  <Link href={`/admin/evenements/${e.id}`}>{e.title_fr}</Link>
                </td>
                <td>{e.tenant_name ?? "STAR MALL"}</td>
                <td>
                  {fmt(e.starts_at, true)}
                  {e.ends_at < now && <div className="muted small">passé</div>}
                </td>
                <td>
                  <Pill status={e.status} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
