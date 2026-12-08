import { requireStaff } from "@/lib/auth";
import { can } from "@/lib/rbac";
import { listAllTenants } from "@/lib/services/tenants";
import { getSettings } from "@/lib/services/settings";
import { featuredBrandsAction, saveSettingsAction } from "@/app/actions/admin";
import { ActionForm, Submit, Field, TextArea, ImageField } from "@/components/platform/ui";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Page d'accueil" };

export default async function HomepageAdmin() {
  const actor = await requireStaff("campaigns.manage");
  const tenants = listAllTenants(actor)
    .filter((t) => t.status === "active")
    .sort((a, b) => b.featured - a.featured || a.featured_order - b.featured_order || a.name.localeCompare(b.name));
  const h = getSettings().hero;
  return (
    <>
      <MainHead title="Page d'accueil" lead="Bandeau principal et marques à la une. Les promotions mises en avant se gèrent depuis chaque promotion." />
      <div className="split">
        {can(actor, "content.manage") && (
          <section className="panel">
            <h2>Bandeau principal</h2>
            <ActionForm action={saveSettingsAction.bind(null, "hero")}>
              <Field name="title_fr" label="Titre (français)" defaultValue={h.title_fr} hint="Utilisez | pour forcer un retour à la ligne." />
              <Field name="title_en" label="Titre (anglais)" defaultValue={h.title_en} />
              <TextArea name="subtitle_fr" label="Sous-titre (français)" rows={2} defaultValue={h.subtitle_fr} />
              <TextArea name="subtitle_en" label="Sous-titre (anglais)" rows={2} defaultValue={h.subtitle_en} />
              <div className="form-row">
                <Field name="eyebrow_fr" label="Lieu (français)" defaultValue={h.eyebrow_fr} />
                <Field name="eyebrow_en" label="Lieu (anglais)" defaultValue={h.eyebrow_en} />
              </div>
              <div className="form-row">
                <Field name="cta_primary_fr" label="Bouton 1 (FR)" defaultValue={h.cta_primary_fr} />
                <Field name="cta_primary_en" label="Bouton 1 (EN)" defaultValue={h.cta_primary_en} />
              </div>
              <div className="form-row">
                <Field name="cta_secondary_fr" label="Bouton 2 (FR)" defaultValue={h.cta_secondary_fr} />
                <Field name="cta_secondary_en" label="Bouton 2 (EN)" defaultValue={h.cta_secondary_en} />
              </div>
              <ImageField name="media_id" label="Photo de fond" defaultValue={h.media_id} folder="accueil" />
              <Field name="video_url" label="Vidéo de fond (URL .mp4, facultatif)" type="url" defaultValue={h.video_url} hint="Muette, en boucle. Gardez-la légère (< 5 Mo)." />
              <div>
                <Submit>Publier</Submit>
              </div>
            </ActionForm>
          </section>
        )}
        <section className="panel">
          <h2>Marques à la une</h2>
          <p className="small muted">Cochez les enseignes à afficher et réglez leur ordre (1 = en premier).</p>
          <ActionForm action={featuredBrandsAction}>
            <ul className="list-plain sortable">
              {tenants.map((t) => (
                <li key={t.id}>
                  <input type="checkbox" name="featured" value={t.id} defaultChecked={!!t.featured} id={`fb-${t.id}`} />
                  <label htmlFor={`fb-${t.id}`} style={{ flex: 1 }}>
                    {t.name}
                  </label>
                  <input type="number" name={`order_${t.id}`} defaultValue={t.featured ? t.featured_order : 99} min={1} max={999} aria-label={`Ordre de ${t.name}`} />
                </li>
              ))}
            </ul>
            <div>
              <Submit>Enregistrer la sélection</Submit>
            </div>
          </ActionForm>
        </section>
      </div>
    </>
  );
}
