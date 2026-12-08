import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listOwnProducts } from "@/lib/services/products";
import { saveProductAction } from "@/app/actions/portal";
import { ActionForm, Submit } from "@/components/platform/ui";
import { ProductFields } from "@/components/platform/fields";
import { MainHead } from "@/components/platform/Shell";
import { redirect } from "next/navigation";

export const metadata = { title: "Nouveau produit" };

export default async function NewProduct() {
  const actor = await requireRetailer("tenant.products");
  if (!listOwnProducts(actor).enabled) redirect("/portail-commercant/produits");
  return (
    <>
      <MainHead title="Nouveau produit">
        <Link className="btn btn-ghost" href="/portail-commercant/produits">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={saveProductAction.bind(null, null)}>
          <ProductFields />
          <div>
            <Submit>Enregistrer</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
