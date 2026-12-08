import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { savePromotionAction } from "@/app/actions/portal";
import { ActionForm, Submit } from "@/components/platform/ui";
import { PromotionFields } from "@/components/platform/fields";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Nouvelle promotion" };

export default async function NewPromotion() {
  await requireRetailer("tenant.promotions");
  return (
    <>
      <MainHead title="Nouvelle promotion" lead="Enregistrez un brouillon ou soumettez directement l'offre à STAR MALL pour validation.">
        <Link className="btn btn-ghost" href="/portail-commercant/promotions">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={savePromotionAction.bind(null, null)}>
          <PromotionFields />
          <div className="actions-row">
            <Submit name="intent" value="submit" variant="amber">
              Soumettre pour validation
            </Submit>
            <Submit name="intent" value="draft" variant="ghost">
              Enregistrer le brouillon
            </Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
