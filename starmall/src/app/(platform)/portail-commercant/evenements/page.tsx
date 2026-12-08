import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listOwnEvents } from "@/lib/services/events";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Événements" };

export default async function PortalEvents({ searchParams }: { searchParams: Promise<{ soumis?: string }> }) {
  const actor = await requireRetailer("tenant.events");
  const events = listOwnEvents(actor);
  const { soumis } = await searchParams;
  return (
    <>
      <MainHead title="Événements" lead="Proposez un lancement, une animation ou un atelier. STAR MALL valide chaque événement avant publication.">
        <Link className="btn btn-amber" href="/portail-commercant/evenements/nouveau">
          Proposer un événement
        </Link>
      </MainHead>
      {soumis && <p className="notice" role="status">Événement transmis à STAR MALL pour validation.</p>}
      {events.length ? (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Événement</th>
                <th>Date</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody>
              {events.map((e) => (
                <tr key={e.id}>
                  <td>
                    <Link href={`/portail-commercant/evenements/${e.id}`}>{e.title_fr}</Link>
                    {e.review_note && <div className="muted small">{e.review_note}</div>}
                  </td>
                  <td>{fmt(e.starts_at, true)}</td>
                  <td>
                    <Pill status={e.status} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <section className="panel">
          <p className="muted">Aucun événement proposé.</p>
        </section>
      )}
    </>
  );
}
