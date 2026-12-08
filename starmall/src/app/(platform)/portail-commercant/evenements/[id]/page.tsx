import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { getEventForActor } from "@/lib/services/events";
import { proposeEventAction } from "@/app/actions/portal";
import { ActionForm, Submit } from "@/components/platform/ui";
import { EventFields } from "@/components/platform/fields";
import { orNotFound } from "@/lib/platform";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Événement" };

export default async function EditEvent({ params }: { params: Promise<{ id: string }> }) {
  const actor = await requireRetailer("tenant.events");
  const { id } = await params;
  const e = orNotFound(() => getEventForActor(actor, id));
  const editable = ["draft", "changes_requested", "rejected"].includes(e.status);
  return (
    <>
      <MainHead title={e.title_fr} lead={fmt(e.starts_at, true)}>
        <Pill status={e.status} />
        <Link className="btn btn-ghost" href="/portail-commercant/evenements">
          Retour
        </Link>
      </MainHead>
      {e.review_note && <div className="review-note">{e.review_note}</div>}
      <section className="panel">
        {editable ? (
          <ActionForm action={proposeEventAction.bind(null, e.id)}>
            <EventFields e={e} />
            <div>
              <Submit variant="amber">Soumettre à nouveau</Submit>
            </div>
          </ActionForm>
        ) : (
          <>
            <p style={{ whiteSpace: "pre-line" }}>{e.description_fr}</p>
            {e.status === "approved" && (
              <Link className="btn btn-ghost" href={`/fr/evenements/${e.slug}`} target="_blank">
                Voir sur le site
              </Link>
            )}
          </>
        )}
      </section>
    </>
  );
}
