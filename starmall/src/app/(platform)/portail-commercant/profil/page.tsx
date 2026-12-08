import { requireRetailer } from "@/lib/auth";
import { getOwnTenant, tenantGallery, ownChangeRequests } from "@/lib/services/tenants";
import { listCategories } from "@/lib/services/categories";
import { saveProfileAction, addGalleryAction, removeGalleryAction } from "@/app/actions/portal";
import { ActionForm, Field, TextArea, Select, Submit, ImageField, ActionButton } from "@/components/platform/ui";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Ma fiche" };

export default async function ProfilePage() {
  const actor = await requireRetailer("tenant.profile");
  const t = getOwnTenant(actor);
  const gallery = tenantGallery(t.id);
  const cats = listCategories({ activeOnly: true });
  const requests = ownChangeRequests(actor);
  return (
    <>
      <MainHead title="Ma fiche enseigne" lead="Ces informations apparaissent sur votre page publique et sont utilisées par STAR Assistant." />
      <section className="panel">
        <h2>Informations</h2>
        <ActionForm action={saveProfileAction}>
          <div className="form-row">
            <Field name="name" label="Nom de l'enseigne" defaultValue={t.name} hint="Un changement de nom est validé par STAR MALL avant publication." />
            <Select name="category_id" label="Catégorie" defaultValue={t.category_id} hint="Validé par STAR MALL." options={cats.map((c) => ({ value: c.id, label: c.name_fr }))} />
          </div>
          <Field name="tagline_fr" label="Accroche (français)" defaultValue={t.tagline_fr} maxLength={160} />
          <Field name="tagline_en" label="Accroche (anglais)" defaultValue={t.tagline_en} maxLength={160} />
          <TextArea name="description_fr" label="Présentation (français)" rows={6} defaultValue={t.description_fr} />
          <TextArea name="description_en" label="Présentation (anglais)" rows={6} defaultValue={t.description_en} />
          <div className="form-row">
            <ImageField name="logo_media_id" label="Logo" defaultValue={t.logo_media_id} folder="logos" />
            <ImageField name="cover_media_id" label="Photo de couverture" defaultValue={t.cover_media_id} folder="couvertures" />
          </div>
          <div className="form-row">
            <Field name="phone" label="Téléphone" type="tel" inputMode="tel" placeholder="+237 6XX XX XX XX" defaultValue={t.phone} />
            <Field name="whatsapp" label="WhatsApp" type="tel" inputMode="tel" placeholder="+237 6XX XX XX XX" defaultValue={t.whatsapp} />
          </div>
          <div className="form-row">
            <Field name="email" label="E-mail" type="email" defaultValue={t.email} />
            <Field name="website" label="Site web" type="url" placeholder="https://" defaultValue={t.website} />
          </div>
          <TextArea name="hours_fr" label="Horaires (français)" rows={3} defaultValue={t.hours.fr} hint="Ex. : Lundi–samedi 9h–21h. Laissez vide si non communiqués." />
          <TextArea name="hours_en" label="Horaires (anglais)" rows={3} defaultValue={t.hours.en} />
          <div className="form-row">
            <Field name="instagram" label="Instagram" type="url" placeholder="https://instagram.com/…" defaultValue={t.socials.instagram} />
            <Field name="facebook" label="Facebook" type="url" placeholder="https://facebook.com/…" defaultValue={t.socials.facebook} />
          </div>
          <Field name="tiktok" label="TikTok" type="url" placeholder="https://tiktok.com/@…" defaultValue={t.socials.tiktok} />
          <p className="muted small">L&apos;emplacement dans le mall est renseigné par STAR MALL : {t.location_verified && t.location_label ? t.location_label : "non encore communiqué"}.</p>
          <div>
            <Submit>Enregistrer</Submit>
          </div>
        </ActionForm>
      </section>

      {requests.length > 0 && (
        <section className="panel">
          <h2>Demandes de modification</h2>
          <ul className="list-plain">
            {requests.map((r) => (
              <li key={r.id} className="actions-row" style={{ justifyContent: "space-between" }}>
                <span>
                  {Object.entries(r.changes)
                    .map(([k, v]) => `${k === "name" ? "Nom" : "Catégorie"} → ${k === "category_id" ? (cats.find((c) => c.id === v)?.name_fr ?? v) : v}`)
                    .join(", ")}
                  {r.review_note && <span className="muted small"> — {r.review_note}</span>}
                </span>
                <span className="actions-row">
                  <span className="muted small">{fmt(r.created_at)}</span>
                  <Pill status={r.status} />
                </span>
              </li>
            ))}
          </ul>
        </section>
      )}

      <section className="panel">
        <h2>Galerie ({gallery.length}/12)</h2>
        {gallery.length > 0 && (
          <div className="gallery" style={{ marginBottom: "1.25rem" }}>
            {gallery.map((m) => (
              <div key={m} style={{ display: "grid", gap: "0.4rem" }}>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={`/media/${m}`} alt="" />
                <ActionButton action={removeGalleryAction} hidden={{ media_id: m }} label="Retirer" variant="danger" confirm="Retirer cette image de la galerie ?" />
              </div>
            ))}
          </div>
        )}
        {gallery.length < 12 && (
          <ActionForm action={addGalleryAction} resetOnSuccess>
            <ImageField name="media_id" label="Ajouter une photo" folder="galerie" />
            <div>
              <Submit variant="ghost">Ajouter à la galerie</Submit>
            </div>
          </ActionForm>
        )}
      </section>
    </>
  );
}
