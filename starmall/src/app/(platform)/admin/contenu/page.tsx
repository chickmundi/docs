import { requireStaff } from "@/lib/auth";
import { getSettings } from "@/lib/services/settings";
import { listSocialPosts } from "@/lib/services/social";
import { saveSettingsAction, addSocialAction, removeSocialAction } from "@/app/actions/admin";
import { ActionForm, Field, TextArea, Check, Select, Submit, ImageField, ActionButton } from "@/components/platform/ui";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Contenus & infos" };

export default async function ContentAdmin() {
  const actor = await requireStaff("content.manage");
  const s = getSettings();
  const posts = listSocialPosts(actor);
  const hoursText = s.hours.map((h) => [h.days_fr, h.days_en, h.closed ? "fermé" : h.open, h.closed ? "" : h.close].join(" | ")).join("\n");
  return (
    <>
      <MainHead title="Contenus & informations pratiques" lead="Tout ce qui est publié ici apparaît immédiatement sur le site et est utilisé par STAR Assistant." />

      <section className="panel" id="contact">
        <h2>Coordonnées & réseaux</h2>
        <ActionForm action={saveSettingsAction.bind(null, "contact")}>
          <div className="form-row">
            <Field name="name" label="Nom" defaultValue={s.name} required />
            <Field name="address" label="Adresse" defaultValue={s.address} required />
          </div>
          <div className="form-row">
            <Field name="city" label="Ville" defaultValue={s.city} required />
            <Field name="country" label="Pays" defaultValue={s.country} required />
          </div>
          <div className="form-row">
            <Field name="phone" label="Téléphone" type="tel" defaultValue={s.phone} />
            <Field name="whatsapp" label="WhatsApp" type="tel" defaultValue={s.whatsapp} />
          </div>
          <div className="form-row">
            <Field name="email" label="E-mail" type="email" defaultValue={s.email} />
            <Field name="map_query" label="Recherche carte" defaultValue={s.map_query} hint="Texte utilisé pour la carte et l'itinéraire." required />
          </div>
          <div className="form-row">
            <Field name="instagram" label="Instagram" type="url" defaultValue={s.socials.instagram} />
            <Field name="facebook" label="Facebook" type="url" defaultValue={s.socials.facebook} />
          </div>
          <div className="form-row">
            <Field name="tiktok" label="TikTok" type="url" defaultValue={s.socials.tiktok} />
            <Field name="linkedin" label="LinkedIn" type="url" defaultValue={s.socials.linkedin} />
          </div>
          <Field name="youtube" label="YouTube" type="url" defaultValue={s.socials.youtube} />
          <div>
            <Submit>Publier</Submit>
          </div>
        </ActionForm>
      </section>

      <section className="panel" id="horaires">
        <h2>Horaires, accès & services</h2>
        <ActionForm action={saveSettingsAction.bind(null, "hours")}>
          <TextArea
            name="hours"
            label="Horaires d'ouverture"
            rows={4}
            defaultValue={hoursText}
            hint="Une ligne par période : Jours FR | Jours EN | ouverture | fermeture. Ex. : Lundi – samedi | Monday – Saturday | 09:00 | 21:00 — ou « Dimanche | Sunday | fermé »."
          />
          <Check name="hours_confirmed" label="Horaires confirmés : les afficher sur le site, dans les données structurées et dans l'assistant" defaultChecked={s.hours_confirmed} />
          <TextArea name="hours_note_fr" label="Message si horaires non confirmés (FR)" rows={2} defaultValue={s.hours_note_fr} />
          <TextArea name="hours_note_en" label="Message si horaires non confirmés (EN)" rows={2} defaultValue={s.hours_note_en} />
          <TextArea name="directions_fr" label="Venir au mall (FR)" rows={3} defaultValue={s.directions_fr} />
          <TextArea name="directions_en" label="Venir au mall (EN)" rows={3} defaultValue={s.directions_en} />
          <TextArea name="services" label="Services aux visiteurs" rows={4} defaultValue={s.services.map((x) => `${x.fr} | ${x.en}`).join("\n")} hint="Une ligne par service : français | anglais. Ex. : Parking | Parking. N'indiquez que les services réellement disponibles." />
          <div>
            <Submit>Publier</Submit>
          </div>
        </ActionForm>
      </section>

      <section className="panel" id="apropos">
        <h2>Présentation du mall</h2>
        <ActionForm action={saveSettingsAction.bind(null, "about")}>
          <Field name="title_fr" label="Titre (FR)" defaultValue={s.about.title_fr} />
          <Field name="title_en" label="Titre (EN)" defaultValue={s.about.title_en} />
          <TextArea name="body_fr" label="Texte (FR)" rows={5} defaultValue={s.about.body_fr} />
          <TextArea name="body_en" label="Texte (EN)" rows={5} defaultValue={s.about.body_en} />
          <ImageField name="media_id" label="Photo" defaultValue={s.about.media_id} folder="accueil" />
          {s.experiences.map((x) => (
            <fieldset key={x.key} style={{ border: "1px solid var(--line)", padding: "1rem", display: "grid", gap: "0.75rem" }}>
              <legend className="small">Univers « {x.title_fr} »</legend>
              <div className="form-row">
                <Field name={`${x.key}_title_fr`} label="Titre FR" defaultValue={x.title_fr} />
                <Field name={`${x.key}_title_en`} label="Titre EN" defaultValue={x.title_en} />
              </div>
              <TextArea name={`${x.key}_body_fr`} label="Texte FR" rows={2} defaultValue={x.body_fr} />
              <TextArea name={`${x.key}_body_en`} label="Texte EN" rows={2} defaultValue={x.body_en} />
              <ImageField name={`${x.key}_media_id`} label="Photo" defaultValue={x.media_id} folder="accueil" />
            </fieldset>
          ))}
          <div>
            <Submit>Publier</Submit>
          </div>
        </ActionForm>
      </section>

      <section className="panel" id="social">
        <h2>Galerie sociale (accueil)</h2>
        {posts.length > 0 && (
          <ul className="list-plain" style={{ marginBottom: "1rem" }}>
            {posts.map((p) => (
              <li key={p.id} className="actions-row" style={{ justifyContent: "space-between" }}>
                <a className="link" href={p.url} target="_blank" rel="noopener noreferrer">
                  {p.platform} — {p.caption_fr || p.url}
                </a>
                <ActionButton action={removeSocialAction.bind(null, p.id)} label="Retirer" variant="danger" />
              </li>
            ))}
          </ul>
        )}
        <ActionForm action={addSocialAction} resetOnSuccess>
          <div className="form-row">
            <Select
              name="platform"
              label="Réseau"
              options={[
                { value: "instagram", label: "Instagram" },
                { value: "facebook", label: "Facebook" },
                { value: "tiktok", label: "TikTok" },
              ]}
            />
            <Field name="url" label="Lien de la publication" type="url" required />
          </div>
          <Field name="caption_fr" label="Légende (FR)" />
          <ImageField name="media_id" label="Image (capture de la publication)" folder="social" />
          <div>
            <Submit variant="ghost">Ajouter</Submit>
          </div>
        </ActionForm>
      </section>

      <section className="panel" id="seo">
        <h2>Référencement</h2>
        <ActionForm action={saveSettingsAction.bind(null, "seo")}>
          <TextArea name="description_fr" label="Description du site (FR)" rows={2} defaultValue={s.seo.description_fr} hint="150 à 160 caractères conseillés." />
          <TextArea name="description_en" label="Description du site (EN)" rows={2} defaultValue={s.seo.description_en} />
          <div>
            <Submit>Publier</Submit>
          </div>
        </ActionForm>
      </section>

      <section className="panel" id="legal">
        <h2>Pages légales</h2>
        <p className="small muted">Laissez vide pour afficher la version provisoire (signalée comme telle). Séparez les paragraphes par une ligne vide ; « ## » en début de paragraphe crée un intertitre.</p>
        <ActionForm action={saveSettingsAction.bind(null, "legal")}>
          <TextArea name="privacy_fr" label="Confidentialité (FR)" rows={6} defaultValue={s.legal.privacy_fr} />
          <TextArea name="privacy_en" label="Confidentialité (EN)" rows={6} defaultValue={s.legal.privacy_en} />
          <TextArea name="terms_fr" label="Conditions d'utilisation (FR)" rows={6} defaultValue={s.legal.terms_fr} />
          <TextArea name="terms_en" label="Conditions d'utilisation (EN)" rows={6} defaultValue={s.legal.terms_en} />
          <div>
            <Submit>Publier</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
