import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { listAllTenants } from "@/lib/services/tenants";
import { saveEventAction } from "@/app/actions/admin";
import { ActionForm, Submit } from "@/components/platform/ui";
import { EventFields } from "@/components/platform/fields";
import { TenantSelect } from "@/components/platform/TenantSelect";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Créer un événement" };

export default async function NewAdminEvent() {
  const actor = await requireStaff("events.manage");
  return (
    <>
      <MainHead title="Créer un événement">
        <Link className="btn btn-ghost" href="/admin/evenements">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={saveEventAction.bind(null, null)}>
          <TenantSelect tenants={listAllTenants(actor).map((t) => ({ id: t.id, name: t.name }))} label="Organisateur" />
          <EventFields mall />
          <div className="actions-row">
            <Submit name="intent" value="publish" variant="amber">
              Publier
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
