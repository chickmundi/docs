import { requireRetailer } from "@/lib/auth";
import { listUsers } from "@/lib/services/users";
import { ROLE_LABELS } from "@/lib/rbac";
import { inviteTeamAction, setTeamStatusAction } from "@/app/actions/portal";
import { ActionForm, Field, Submit, ActionButton } from "@/components/platform/ui";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Équipe" };

export default async function Team() {
  const actor = await requireRetailer("tenant.team");
  const users = listUsers(actor, { tenantId: actor.tenantId! });
  return (
    <>
      <MainHead title="Équipe" lead="Donnez accès au portail à vos collaborateurs. Ils peuvent gérer la fiche, les promotions et les demandes, mais pas l'équipe." />
      <div className="split">
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Nom</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Dernière connexion</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {users.map((u) => (
                <tr key={u.id}>
                  <td>
                    {u.name}
                    <div className="muted small">{u.email}</div>
                  </td>
                  <td>{ROLE_LABELS[u.role]}</td>
                  <td>
                    <Pill status={u.status} />
                  </td>
                  <td>{fmt(u.last_login_at)}</td>
                  <td>
                    {u.role === "retailer_staff" && u.status === "active" && (
                      <ActionButton action={setTeamStatusAction.bind(null, u.id, "suspended")} label="Suspendre" variant="danger" confirm={`Suspendre l'accès de ${u.name} ?`} />
                    )}
                    {u.role === "retailer_staff" && u.status === "suspended" && <ActionButton action={setTeamStatusAction.bind(null, u.id, "active")} label="Réactiver" />}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <section className="panel">
          <h2>Inviter un collaborateur</h2>
          <ActionForm action={inviteTeamAction} resetOnSuccess>
            <Field name="name" label="Nom complet" required />
            <Field name="email" label="E-mail" type="email" required />
            <p className="muted small">Un lien d&apos;activation valable 7 jours est créé. Tant qu&apos;aucun service e-mail n&apos;est configuré, copiez-le et envoyez-le vous-même.</p>
            <div>
              <Submit>Créer l&apos;invitation</Submit>
            </div>
          </ActionForm>
        </section>
      </div>
    </>
  );
}
