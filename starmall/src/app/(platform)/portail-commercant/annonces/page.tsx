import { requireRetailer } from "@/lib/auth";
import { ownAnnouncements } from "@/lib/services/tenants";
import { createAnnouncementAction, deleteAnnouncementAction } from "@/app/actions/portal";
import { ActionForm, Field, TextArea, DateTimeField, Submit, ActionButton } from "@/components/platform/ui";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Annonces" };

export default async function Announcements() {
  const actor = await requireRetailer("tenant.profile");
  const list = ownAnnouncements(actor);
  return (
    <>
      <MainHead title="Annonces" lead="Messages courts publiés immédiatement sur votre fiche : arrivage, horaires exceptionnels, recrutement…" />
      <div className="split">
        <section className="panel">
          <h2>Nouvelle annonce</h2>
          <ActionForm action={createAnnouncementAction} resetOnSuccess>
            <Field name="title_fr" label="Titre" required maxLength={140} />
            <TextArea name="body_fr" label="Message" rows={4} />
            <Field name="title_en" label="Titre (anglais)" />
            <TextArea name="body_en" label="Message (anglais)" rows={3} />
            <DateTimeField name="expires_at" label="Retirer automatiquement le" hint="Facultatif." />
            <div>
              <Submit>Publier</Submit>
            </div>
          </ActionForm>
        </section>
        <section className="panel">
          <h2>Publiées</h2>
          {list.length ? (
            <ul className="list-plain">
              {list.map((a) => (
                <li key={a.id}>
                  <strong>{a.title_fr}</strong>
                  <p className="small" style={{ margin: "0.25rem 0" }}>
                    {a.body_fr}
                  </p>
                  <div className="actions-row" style={{ justifyContent: "space-between" }}>
                    <span className="muted small">
                      {fmt(a.created_at)}
                      {a.expires_at ? ` · expire le ${fmt(a.expires_at)}` : ""}
                    </span>
                    <ActionButton action={deleteAnnouncementAction.bind(null, a.id)} label="Supprimer" variant="danger" confirm="Supprimer cette annonce ?" />
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <p className="muted">Aucune annonce.</p>
          )}
        </section>
      </div>
    </>
  );
}
