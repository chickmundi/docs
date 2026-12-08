import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { listAllTenants } from "@/lib/services/tenants";
import { mallPromotionAction } from "@/app/actions/admin";
import { ActionForm, Submit } from "@/components/platform/ui";
import { PromotionFields } from "@/components/platform/fields";
import { TenantSelect } from "@/components/platform/TenantSelect";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Créer une promotion" };

export default async function NewMallPromotion() {
  const actor = await requireStaff("campaigns.manage");
  return (
    <>
      <MainHead title="Créer une promotion" lead="Opération du mall ou offre saisie pour le compte d'une enseigne. Publiée directement (approuvée).">
        <Link className="btn btn-ghost" href="/admin/promotions">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={mallPromotionAction.bind(null, null)}>
          <TenantSelect tenants={listAllTenants(actor).map((t) => ({ id: t.id, name: t.name }))} />
          <PromotionFields mall />
          <div>
            <Submit variant="amber">Publier</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
