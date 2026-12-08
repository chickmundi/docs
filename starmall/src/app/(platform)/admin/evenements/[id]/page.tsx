import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { getEventForActor } from "@/lib/services/events";
import { saveEventAction, reviewEventAction, archiveEventAction } from "@/app/actions/admin";
import { ActionForm, Submit, ActionButton, TextArea } from "@/components/platform/ui";
import { EventFields } from "@/components/platform/fields";
import { orNotFound } from "@/lib/platform";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Événement" };

export default async function AdminEvent({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<{ ok?: string }> }) {
  const actor = await requireStaff("events.manage");
  const { id } = await params;
  const { ok } = await searchParams;
  const e = orNotFound(() => getEventForActor(actor, id));
  return (
    <>
      <MainHead title={e.title_fr} lead={`${e.tenant_name ?? "STAR MALL"} · ${fmt(e.starts_at, true)}`}>
        <Pill status={e.status} />
        {e.status === "approved" && (
          <Link className="btn btn-ghost" href={`/fr/evenements/${e.slug}`} target="_blank">
            Voir sur le site
          </Link>
        )}
        {e.status !== "archived" && <ActionButton action={archiveEventAction.bind(null, e.id)} label="Archiver" variant="danger" confirm="Archiver cet événement ?" />}
        <Link className="btn btn-ghost" href="/admin/evenements">
          Retour
        </Link>
      </MainHead>
      {ok && <p className="notice">Enregistré.</p>}
      {e.status === "pending" && (
        <section className="panel">
          <h2>Proposition de {e.tenant_name}</h2>
          <ActionForm action={reviewEventAction.bind(null, e.id)}>
            <TextArea name="note" label="Message à l'enseigne" rows={2} hint="Obligatoire pour un refus ou une demande de modification." />
            <div className="actions-row">
              <Submit name="decision" value="approve" variant="amber">
                Approuver et publier
              </Submit>
              <Submit name="decision" value="changes" variant="ghost">
                Demander des modifications
              </Submit>
              <Submit name="decision" value="reject" variant="danger">
                Refuser
              </Submit>
            </div>
          </ActionForm>
        </section>
      )}
      <section className="panel">
        <h2>Contenu</h2>
        <ActionForm action={saveEventAction.bind(null, e.id)}>
          <input type="hidden" name="tenant_id" value={e.tenant_id ?? ""} />
          <EventFields e={e} mall />
          <div className="actions-row">
            <Submit name="intent" value="publish" variant="amber">
              Enregistrer et publier
            </Submit>
            <Submit name="intent" value="draft" variant="ghost">
              Enregistrer en brouillon
            </Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
