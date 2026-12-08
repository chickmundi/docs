import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { listCategories } from "@/lib/services/categories";
import { saveTenantAction } from "@/app/actions/admin";
import { ActionForm, Submit } from "@/components/platform/ui";
import { TenantFields } from "@/components/platform/TenantFields";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Nouvelle enseigne" };

export default async function NewTenant() {
  await requireStaff("tenants.manage");
  return (
    <>
      <MainHead title="Nouvelle enseigne" lead="Après création, invitez le responsable de l'enseigne pour qu'il gère sa fiche.">
        <Link className="btn btn-ghost" href="/admin/enseignes">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={saveTenantAction.bind(null, null)}>
          <TenantFields categories={listCategories()} />
          <div>
            <Submit>Créer l&apos;enseigne</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
