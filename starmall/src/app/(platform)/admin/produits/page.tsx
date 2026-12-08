import { requireStaff } from "@/lib/auth";
import { listProductsAdmin, formatXaf } from "@/lib/services/products";
import { productPublishAction } from "@/app/actions/admin";
import { ActionButton } from "@/components/platform/ui";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Produits" };

export default async function AdminProducts() {
  const actor = await requireStaff("products.moderate");
  const list = listProductsAdmin(actor);
  return (
    <>
      <MainHead title="Produits" lead="Catalogues des enseignes dont le module est activé. Masquez un produit inapproprié ; activez le module depuis la fiche enseigne." />
      {list.length ? (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Produit</th>
                <th>Enseigne</th>
                <th>Prix</th>
                <th>Visible</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {list.map((p) => (
                <tr key={p.id}>
                  <td>{p.name_fr}</td>
                  <td>{p.tenant_name}</td>
                  <td>{p.price_xaf != null ? formatXaf(p.promo_price_xaf ?? p.price_xaf) : "—"}</td>
                  <td>{p.published ? "Oui" : "Non"}</td>
                  <td>
                    {p.published ? (
                      <ActionButton action={productPublishAction.bind(null, p.id, false)} label="Masquer" variant="danger" />
                    ) : (
                      <ActionButton action={productPublishAction.bind(null, p.id, true)} label="Publier" />
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <section className="panel">
          <p className="muted">Aucun produit.</p>
        </section>
      )}
    </>
  );
}
