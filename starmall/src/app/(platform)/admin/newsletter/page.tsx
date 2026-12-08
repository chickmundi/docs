import { requireStaff } from "@/lib/auth";
import { listSubscribers } from "@/lib/services/newsletter";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Newsletter" };

export default async function NewsletterAdmin() {
  const actor = await requireStaff("newsletter.manage");
  const list = listSubscribers(actor);
  const active = list.filter((s) => !s.unsubscribed_at);
  return (
    <>
      <MainHead title="Newsletter" lead={`${active.length} abonné(s) actif(s) · consentement et date enregistrés pour chacun.`}>
        <a className="btn btn-ghost" href="/api/v1/admin/newsletter.csv">
          Exporter (CSV)
        </a>
      </MainHead>
      <p className="notice">L&apos;envoi des campagnes se fait depuis votre outil d&apos;e-mailing (export CSV ci-dessus). Chaque abonné dispose d&apos;un lien de désabonnement personnel.</p>
      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>E-mail</th>
              <th>Langue</th>
              <th>Thèmes</th>
              <th>Inscrit le</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            {list.map((s) => (
              <tr key={s.email}>
                <td>{s.email}</td>
                <td>{s.locale.toUpperCase()}</td>
                <td className="small">{(JSON.parse(s.topics || "[]") as string[]).join(", ")}</td>
                <td>{fmt(s.consent_at)}</td>
                <td>{s.unsubscribed_at ? `Désabonné le ${fmt(s.unsubscribed_at)}` : "Actif"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
