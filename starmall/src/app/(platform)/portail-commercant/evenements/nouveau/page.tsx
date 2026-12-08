import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { proposeEventAction } from "@/app/actions/portal";
import { ActionForm, Submit } from "@/components/platform/ui";
import { EventFields } from "@/components/platform/fields";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Proposer un événement" };

export default async function NewEvent() {
  await requireRetailer("tenant.events");
  return (
    <>
      <MainHead title="Proposer un événement">
        <Link className="btn btn-ghost" href="/portail-commercant/evenements">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={proposeEventAction.bind(null, null)}>
          <EventFields />
          <div>
            <Submit variant="amber">Soumettre à STAR MALL</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
