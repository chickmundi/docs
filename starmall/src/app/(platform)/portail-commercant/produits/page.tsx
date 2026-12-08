import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listOwnProducts, formatXaf } from "@/lib/services/products";
import { MainHead } from "@/components/platform/Shell";

export const metadata = { title: "Produits" };

export default async function Products({ searchParams }: { searchParams: Promise<{ ok?: string }> }) {
  const actor = await requireRetailer("tenant.products");
  const { enabled, products } = listOwnProducts(actor);
  const { ok } = await searchParams;
  if (!enabled)
    return (
      <>
        <MainHead title="Produits" />
        <section className="panel">
          <p>Le catalogue produits n&apos;est pas activé pour votre enseigne. Contactez STAR MALL pour l&apos;activer.</p>
        </section>
      </>
    );
  return (
    <>
      <MainHead title="Produits" lead="Une sélection de produits mise en avant sur votre fiche. Les prix sont en FCFA.">
        <Link className="btn btn-amber" href="/portail-commercant/produits/nouveau">
          Ajouter un produit
        </Link>
      </MainHead>
      {ok && <p className="notice" role="status">Produit enregistré.</p>}
      {products.length ? (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Produit</th>
                <th>Prix</th>
                <th>Publié</th>
              </tr>
            </thead>
            <tbody>
              {products.map((p) => (
                <tr key={p.id}>
                  <td>
                    <Link href={`/portail-commercant/produits/${p.id}`}>{p.name_fr}</Link>
                  </td>
                  <td>{p.price_xaf != null ? formatXaf(p.promo_price_xaf ?? p.price_xaf) : "—"}</td>
                  <td>{p.published ? "Oui" : "Non"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <section className="panel">
          <p className="muted">Aucun produit pour le moment.</p>
        </section>
      )}
    </>
  );
}
