import { apiActor, errorResponse } from "@/lib/api";
import { listSubscribers } from "@/lib/services/newsletter";

const cell = (v: string) => `"${String(v ?? "").replace(/"/g, '""').replace(/^[=+\-@]/, "'$&")}"`;

/** CSV export of active subscribers (permission newsletter.manage enforced in the service). */
export async function GET(req: Request) {
  try {
    const actor = await apiActor(req);
    const rows = listSubscribers(actor).filter((s) => !s.unsubscribed_at);
    const csv = ["email,locale,topics,consent_at", ...rows.map((s) => [s.email, s.locale, s.topics, s.consent_at].map(cell).join(","))].join("\n");
    return new Response(csv, { headers: { "content-type": "text/csv; charset=utf-8", "content-disposition": 'attachment; filename="starmall-newsletter.csv"', "cache-control": "no-store" } });
  } catch (e) {
    return errorResponse(e);
  }
}
