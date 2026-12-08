import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { ROLE_LABELS } from "@/lib/rbac";
import { getTenantById } from "@/lib/services/tenants";
import { listCategories } from "@/lib/services/categories";
import { listUsers } from "@/lib/services/users";
import { saveTenantAction, tenantStatusAction, deleteTenantAction, inviteUserAction, userStatusAction, resetAccessAction } from "@/app/actions/admin";
import { ActionForm, Submit, ActionButton, Field, Select } from "@/components/platform/ui";
import { TenantFields } from "@/components/platform/TenantFields";
import { orNotFound } from "@/lib/platform";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Enseigne" };

export default async function EditTenant({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<{ cree?: string }> }) {
  const actor = await requireStaff("tenants.manage");
  const { id } = await params;
  const { cree } = await searchParams;
  const t = orNotFound(() => getTenantById(actor, id));
  const users = listUsers(actor, { tenantId: t.id });
  return (
    <>
      <MainHead title={t.name} lead={t.category_name_fr ?? undefined}>
        <Pill status={t.status} />
        <Link className="btn btn-ghost" href={`/fr/boutiques/${t.slug}`} target="_blank">
          Voir la fiche
        </Link>
        {t.status === "active" ? (
          <ActionButton action={tenantStatusAction.bind(null, t.id, "inactive")} label="Désactiver" variant="danger" confirm="La fiche, ses promotions et ses produits seront masqués du site. Continuer ?" />
        ) : (
          <ActionButton action={tenantStatusAction.bind(null, t.id, "active")} label="Réactiver" variant="amber" />
        )}
      </MainHead>
      {cree && <p className="notice">Enseigne créée. Invitez maintenant son responsable ci-dessous.</p>}
      <div className="split">
        <section className="panel">
          <h2>Fiche</h2>
          <ActionForm action={saveTenantAction.bind(null, t.id)}>
            <TenantFields t={t} categories={listCategories()} />
            <div>
              <Submit>Enregistrer</Submit>
            </div>
          </ActionForm>
        </section>
        <div>
          <section className="panel">
            <h2>Accès commerçant</h2>
            {users.length ? (
              <ul className="list-plain">
                {users.map((u) => (
                  <li key={u.id}>
                    <div className="actions-row" style={{ justifyContent: "space-between" }}>
                      <span>
                        <strong>{u.name}</strong> <span className="muted small">{ROLE_LABELS[u.role]}</span>
                        <div className="muted small">
                          {u.email} · dernière connexion {fmt(u.last_login_at)}
                        </div>
                      </span>
                      <Pill status={u.status} />
                    </div>
                    <div className="actions-row" style={{ marginTop: "0.5rem" }}>
                      <ActionButton action={resetAccessAction.bind(null, u.id)} label="Nouveau lien d'accès" confirm="Le mot de passe actuel sera désactivé. Continuer ?" />
                      {u.status === "active" && <ActionButton action={userStatusAction.bind(null, u.id, "suspended")} label="Suspendre" variant="danger" />}
                      {u.status === "suspended" && <ActionButton action={userStatusAction.bind(null, u.id, "active")} label="Réactiver" />}
                    </div>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="muted">Aucun compte pour cette enseigne.</p>
            )}
            <h2 style={{ marginTop: "1.5rem" }}>Inviter</h2>
            <ActionForm action={inviteUserAction} resetOnSuccess>
              <input type="hidden" name="tenant_id" value={t.id} />
              <Field name="name" label="Nom" required />
              <Field name="email" label="E-mail" type="email" required />
              <Select
                name="role"
                label="Rôle"
                defaultValue="retailer_owner"
                options={[
                  { value: "retailer_owner", label: ROLE_LABELS.retailer_owner },
                  { value: "retailer_staff", label: ROLE_LABELS.retailer_staff },
                ]}
              />
              <div>
                <Submit>Créer l&apos;invitation</Submit>
              </div>
            </ActionForm>
          </section>
          <section className="panel">
            <h2>Supprimer l&apos;enseigne</h2>
            <p className="small muted">Suppression définitive de la fiche, de ses promotions, produits, événements et comptes. Préférez la désactivation si l&apos;enseigne peut revenir.</p>
            <ActionForm action={deleteTenantAction.bind(null, t.id)}>
              <Field name="confirm" label="Tapez SUPPRIMER pour confirmer" />
              <div>
                <Submit variant="danger">Supprimer définitivement</Submit>
              </div>
            </ActionForm>
          </section>
        </div>
      </div>
    </>
  );
}
