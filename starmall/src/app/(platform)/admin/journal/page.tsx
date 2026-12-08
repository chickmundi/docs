import { requireStaff } from "@/lib/auth";
import { listAudit } from "@/lib/services/audit";
import { ROLE_LABELS, type Role } from "@/lib/rbac";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Journal d'audit" };

export default async function AuditLog() {
  const actor = await requireStaff("audit.view");
  const rows = listAudit(actor, 300);
  return (
    <>
      <MainHead title="Journal d'audit" lead="Les 300 dernières actions : connexions, validations, modifications, suppressions." />
      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Utilisateur</th>
              <th>Action</th>
              <th>Objet</th>
              <th>Détails</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id}>
                <td style={{ whiteSpace: "nowrap" }}>{fmt(r.created_at, true)}</td>
                <td>
                  {r.actor_name ?? "Système"}
                  {r.actor_role && <div className="muted small">{ROLE_LABELS[r.actor_role as Role] ?? r.actor_role}</div>}
                </td>
                <td>
                  <code>{r.action}</code>
                </td>
                <td className="small">
                  {r.entity_type}
                  {r.entity_id ? ` · ${r.entity_id.slice(0, 8)}` : ""}
                </td>
                <td className="small muted" style={{ maxWidth: 360, overflowWrap: "anywhere" }}>
                  {r.data && r.data !== "{}" ? r.data.slice(0, 200) : ""}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
