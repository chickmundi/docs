import { requireStaff } from "@/lib/auth";
import { listCategories } from "@/lib/services/categories";
import { saveCategoryAction, deleteCategoryAction } from "@/app/actions/admin";
import { ActionForm, Field, Check, Submit, ActionButton } from "@/components/platform/ui";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Catégories" };

export default async function Categories() {
  await requireStaff("categories.manage");
  const cats = listCategories();
  return (
    <>
      <MainHead title="Catégories" lead="Les univers utilisés pour filtrer l'annuaire et guider STAR Assistant." />
      <div className="split">
        <div>
          {cats.map((c) => (
            <details className="panel" key={c.id}>
              <summary style={{ cursor: "pointer" }}>
                <strong>{c.name_fr}</strong> <span className="muted small">/ {c.name_en} · {c.store_count} enseigne(s) active(s){c.active ? "" : " · masquée"}</span>
              </summary>
              <ActionForm action={saveCategoryAction.bind(null, c.id)}>
                <div className="form-row">
                  <Field name="name_fr" label="Nom (français)" required defaultValue={c.name_fr} />
                  <Field name="name_en" label="Nom (anglais)" required defaultValue={c.name_en} />
                </div>
                <div className="form-row">
                  <Field name="slug" label="Slug" defaultValue={c.slug} />
                  <Field name="sort" label="Ordre" inputMode="numeric" defaultValue={c.sort} />
                </div>
                <Check name="active" label="Visible" defaultChecked={!!c.active} />
                <div className="actions-row">
                  <Submit>Enregistrer</Submit>
                </div>
              </ActionForm>
              <div style={{ marginTop: "0.75rem" }}>
                <ActionButton action={deleteCategoryAction.bind(null, c.id)} label="Supprimer" variant="danger" confirm="Supprimer cette catégorie ? (refusé si des enseignes l'utilisent)" />
              </div>
            </details>
          ))}
        </div>
        <section className="panel">
          <h2>Nouvelle catégorie</h2>
          <ActionForm action={saveCategoryAction.bind(null, null)} resetOnSuccess>
            <Field name="name_fr" label="Nom (français)" required />
            <Field name="name_en" label="Nom (anglais)" required />
            <Field name="sort" label="Ordre" inputMode="numeric" defaultValue={100} />
            <Check name="active" label="Visible" defaultChecked />
            <div>
              <Submit>Ajouter</Submit>
            </div>
          </ActionForm>
        </section>
      </div>
    </>
  );
}
