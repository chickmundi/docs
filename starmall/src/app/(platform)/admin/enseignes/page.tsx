import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { can } from "@/lib/rbac";
import { listAllTenants } from "@/lib/services/tenants";
import { MainHead, Pill } from "@/components/platform/Shell";

export const metadata = { title: "Enseignes" };

export default async function Tenants({ searchParams }: { searchParams: Promise<{ q?: string; supprimee?: string }> }) {
  const actor = await requireStaff("tenants.view");
  const { q, supprimee } = await searchParams;
  const all = listAllTenants(actor);
  const list = q ? all.filter((t) => t.name.toLowerCase().includes(q.toLowerCase())) : all;
  const manage = can(actor, "tenants.manage");
  return (
    <>
      <MainHead title="Enseignes" lead={`${all.length} enseignes · ajoutez, modifiez ou désactivez sans intervention technique.`}>
        {manage && (
          <>
            <Link className="btn btn-ghost" href="/admin/enseignes/modifications">
              Modifications à valider
            </Link>
            <Link className="btn btn-amber" href="/admin/enseignes/nouvelle">
              Ajouter une enseigne
            </Link>
          </>
        )}
      </MainHead>
      {supprimee && <p className="notice">Enseigne supprimée.</p>}
      <form className="search" style={{ marginBottom: "1rem", maxWidth: 420 }}>
        <input name="q" type="search" placeholder="Rechercher…" defaultValue={q} aria-label="Rechercher une enseigne" />
      </form>
      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Enseigne</th>
              <th>Catégorie</th>
              <th>Statut</th>
              <th>Options</th>
              <th>Promos en ligne</th>
            </tr>
          </thead>
          <tbody>
            {list.map((t) => (
              <tr key={t.id}>
                <td>{manage ? <Link href={`/admin/enseignes/${t.id}`}>{t.name}</Link> : t.name}</td>
                <td>{t.category_name_fr ?? "—"}</td>
                <td>
                  <Pill status={t.status} />
                </td>
                <td className="small">{[t.featured && "À la une", t.is_new && "Nouveau", t.catalogue_enabled && "Catalogue", t.location_verified && "Emplacement confirmé"].filter(Boolean).join(" · ") || "—"}</td>
                <td>{t.active_promotions}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
