import { requireStaff } from "@/lib/auth";
import { can, ROLE_LABELS, STAFF_ROLES, ROLES } from "@/lib/rbac";
import { listUsers } from "@/lib/services/users";
import { listAllTenants } from "@/lib/services/tenants";
import { inviteUserAction, userStatusAction, resetAccessAction, changeRoleAction } from "@/app/actions/admin";
import { ActionForm, Field, Select, Submit, ActionButton } from "@/components/platform/ui";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Utilisateurs" };

export default async function Users({ searchParams }: { searchParams: Promise<{ type?: string }> }) {
  const actor = await requireStaff("tenants.view");
  const { type } = await searchParams;
  const all = listUsers(actor);
  const list = type === "staff" ? all.filter((u) => !u.tenant_id) : type === "retail" ? all.filter((u) => u.tenant_id) : all;
  const superAdmin = can(actor, "users.manage");
  const manageRetail = can(actor, "tenants.manage");
  const invitable = ROLES.filter((r) => (STAFF_ROLES.includes(r) ? superAdmin : manageRetail));
  return (
    <>
      <MainHead title="Utilisateurs" lead="Comptes de l'équipe du mall et des commerçants.">
        {[
          ["", "Tous"],
          ["staff", "Équipe mall"],
          ["retail", "Commerçants"],
        ].map(([v, l]) => (
          <a key={v} className="chip" aria-pressed={(type ?? "") === v} href={`?type=${v}`}>
            {l}
          </a>
        ))}
      </MainHead>
      <div className="split">
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Nom</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Connexion</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {list.map((u) => {
                const staff = STAFF_ROLES.includes(u.role);
                const mayManage = u.id !== actor.userId && (staff ? superAdmin : manageRetail);
                return (
                  <tr key={u.id}>
                    <td>
                      {u.name}
                      <div className="muted small">
                        {u.email}
                        {u.tenant_name ? ` · ${u.tenant_name}` : ""}
                      </div>
                    </td>
                    <td>
                      {superAdmin && staff && u.id !== actor.userId ? (
                        <ActionForm action={changeRoleAction.bind(null, u.id)} className="inline-action">
                          <Select name="role" label="Rôle" defaultValue={u.role} options={STAFF_ROLES.map((r) => ({ value: r, label: ROLE_LABELS[r] }))} />
                          <Submit variant="ghost">Changer</Submit>
                        </ActionForm>
                      ) : (
                        ROLE_LABELS[u.role]
                      )}
                    </td>
                    <td>
                      <Pill status={u.status} />
                    </td>
                    <td>{fmt(u.last_login_at)}</td>
                    <td>
                      {mayManage && (
                        <div className="actions-row">
                          <ActionButton action={resetAccessAction.bind(null, u.id)} label="Nouveau lien" confirm="Désactiver le mot de passe actuel et créer un nouveau lien d'accès ?" />
                          {u.status === "active" && <ActionButton action={userStatusAction.bind(null, u.id, "suspended")} label="Suspendre" variant="danger" />}
                          {u.status === "suspended" && <ActionButton action={userStatusAction.bind(null, u.id, "active")} label="Réactiver" />}
                        </div>
                      )}
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
        {invitable.length > 0 && (
          <section className="panel">
            <h2>Inviter un utilisateur</h2>
            <ActionForm action={inviteUserAction} resetOnSuccess>
              <Field name="name" label="Nom" required />
              <Field name="email" label="E-mail" type="email" required />
              <Select name="role" label="Rôle" defaultValue={invitable[0]} options={invitable.map((r) => ({ value: r, label: ROLE_LABELS[r] }))} />
              <Select name="tenant_id" label="Enseigne (comptes commerçants)" defaultValue="" options={[{ value: "", label: "—" }, ...listAllTenants(actor).map((t) => ({ value: t.id, label: t.name }))]} />
              <div>
                <Submit>Créer l&apos;invitation</Submit>
              </div>
            </ActionForm>
          </section>
        )}
      </div>
    </>
  );
}
