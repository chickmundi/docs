import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { getOwnProduct } from "@/lib/services/products";
import { saveProductAction, deleteProductAction } from "@/app/actions/portal";
import { ActionForm, Submit, ActionButton } from "@/components/platform/ui";
import { ProductFields } from "@/components/platform/fields";
import { orNotFound } from "@/lib/platform";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Produit" };

export default async function EditProduct({ params }: { params: Promise<{ id: string }> }) {
  const actor = await requireRetailer("tenant.products");
  const { id } = await params;
  const p = orNotFound(() => getOwnProduct(actor, id));
  return (
    <>
      <MainHead title={p.name_fr}>
        <ActionButton action={deleteProductAction.bind(null, p.id)} label="Supprimer" variant="danger" confirm="Supprimer ce produit ?" />
        <Link className="btn btn-ghost" href="/portail-commercant/produits">
          Retour
        </Link>
      </MainHead>
      <section className="panel">
        <ActionForm action={saveProductAction.bind(null, p.id)}>
          <ProductFields p={p} />
          <div>
            <Submit>Enregistrer</Submit>
          </div>
        </ActionForm>
      </section>
    </>
  );
}
