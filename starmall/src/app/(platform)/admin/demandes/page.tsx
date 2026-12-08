import { requireStaff } from "@/lib/auth";
import { listEnquiries } from "@/lib/services/enquiries";
import { MainHead } from "@/components/platform/Shell";
import { EnquiryList } from "@/components/platform/EnquiryList";

export const metadata = { title: "Demandes" };

export default async function AdminEnquiries({ searchParams }: { searchParams: Promise<{ tout?: string }> }) {
  const actor = await requireStaff("enquiries.manage");
  const { tout } = await searchParams;
  const all = listEnquiries(actor);
  const items = tout ? all : all.filter((e) => !e.tenant_id);
  return (
    <>
      <MainHead title="Demandes" lead={tout ? "Toutes les demandes, y compris celles adressées aux enseignes." : "Messages adressés à STAR MALL depuis le formulaire de contact."}>
        <a className="chip" aria-pressed={!tout} href="?">
          Adressées au mall
        </a>
        <a className="chip" aria-pressed={!!tout} href="?tout=1">
          Toutes
        </a>
      </MainHead>
      <EnquiryList items={items} showTenant={!!tout} />
    </>
  );
}
