import { json } from "@/lib/api";
import { activePromotions, PLACEMENTS, type Placement } from "@/lib/services/promotions";
import { publicPromotion } from "@/lib/public-api";

/** Live promotions only (approved, started, not expired, active store). ?placement=home */
export function GET(req: Request) {
  const pl = new URL(req.url).searchParams.get("placement");
  const placement = PLACEMENTS.includes(pl as Placement) ? (pl as Placement) : undefined;
  return json({ data: activePromotions({ placement }).map(publicPromotion) }, 200, { "cache-control": "public, max-age=60" });
}
