import { json } from "@/lib/api";
import { listPublicTenants } from "@/lib/services/tenants";
import { publicStore } from "@/lib/public-api";

/** Public directory (active stores only). ?q=&category=&promo=1 */
export function GET(req: Request) {
  const u = new URL(req.url).searchParams;
  const list = listPublicTenants({ q: u.get("q") ?? undefined, category: u.get("category") ?? undefined, withPromotions: u.get("promo") === "1" });
  return json({ data: list.map(publicStore) }, 200, { "cache-control": "public, max-age=60" });
}
