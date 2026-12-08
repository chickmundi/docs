import { requireStaff } from "@/lib/auth";
import { listChangeRequests } from "@/lib/services/tenants";
import { listCategories } from "@/lib/services/categories";
import { reviewChangeAction } from "@/app/actions/admin";
import { ActionForm, Field, Submit } from "@/components/platform/ui";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Modifications à valider" };

export default async function ChangeRequests() {
  const actor = await requireStaff("tenants.manage");
  const list = listChangeRequests(actor);
  const cats = listCategories();
  const label = (k: string, v: string) => (k === "name" ? `Nom → ${v}` : `Catégorie → ${cats.find((c) => c.id === v)?.name_fr ?? v}`);
  return (
    <>
      <MainHead title="Modifications à valider" lead="Les changements de nom et de catégorie demandés par les commerçants." />
      {list.length ? (
        list.map((r) => (
          <section className="panel" key={r.id}>
            <h2>{r.tenant_name}</h2>
            <p>{Object.entries(r.changes).map(([k, v]) => label(k, v)).join(" · ")}</p>
            <p className="muted small">Demandé le {fmt(r.created_at, true)}</p>
            <div className="actions-row" style={{ alignItems: "start" }}>
              <ActionForm action={reviewChangeAction.bind(null, r.id, true)} className="inline-action">
                <Submit variant="amber">Approuver</Submit>
              </ActionForm>
              <ActionForm action={reviewChangeAction.bind(null, r.id, false)} className="form" >
                <Field name="note" label="Motif du refus (transmis au commerçant)" />
                <div>
                  <Submit variant="danger">Refuser</Submit>
                </div>
              </ActionForm>
            </div>
          </section>
        ))
      ) : (
        <section className="panel">
          <p className="muted">Aucune demande en attente.</p>
        </section>
      )}
    </>
  );
}
