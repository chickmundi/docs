import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listNotifications, renderNotification } from "@/lib/services/notifications";
import { markReadAction } from "@/app/actions/portal";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Notifications" };

export default async function PortalNotifications() {
  const actor = await requireRetailer();
  const list = listNotifications(actor, 100);
  return (
    <>
      <MainHead title="Notifications">
        {list.some((n) => !n.read_at) && (
          <form action={markReadAction}>
            <button type="submit" className="btn btn-ghost btn-sm">Tout marquer comme lu</button>
          </form>
        )}
      </MainHead>
      <section className="panel">
        {list.length ? (
          <ul className="list-plain">
            {list.map((n) => (
              <li key={n.id} style={{ fontWeight: n.read_at ? 400 : 600 }}>
                {n.link ? <Link href={n.link}>{renderNotification(n)}</Link> : renderNotification(n)}
                <div className="muted small">{fmt(n.created_at, true)}</div>
              </li>
            ))}
          </ul>
        ) : (
          <p className="muted">Aucune notification.</p>
        )}
      </section>
    </>
  );
}
