import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { listEnquiries } from "@/lib/services/enquiries";
import { MainHead } from "@/components/platform/Shell";
import { EnquiryList } from "@/components/platform/EnquiryList";

export const metadata = { title: "Demandes clients" };

export default async function PortalEnquiries({ searchParams }: { searchParams: Promise<{ statut?: string }> }) {
  const actor = await requireRetailer("tenant.enquiries");
  const { statut } = await searchParams;
  const items = listEnquiries(actor, ["new", "in_progress", "closed"].includes(statut ?? "") ? statut : undefined);
  const tab = (v: string, l: string) => (
    <Link className="chip" aria-pressed={(statut ?? "") === v} href={v ? `?statut=${v}` : "?"}>
      {l}
    </Link>
  );
  return (
    <>
      <MainHead title="Demandes clients" lead="Messages envoyés depuis votre fiche sur le site STAR MALL." />
      <div className="chips tabs">
        {tab("", "Toutes")}
        {tab("new", "Nouvelles")}
        {tab("in_progress", "En cours")}
        {tab("closed", "Traitées")}
      </div>
      <EnquiryList items={items} />
    </>
  );
}
