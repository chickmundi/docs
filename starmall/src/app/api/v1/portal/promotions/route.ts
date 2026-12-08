import { apiActor, json, errorResponse } from "@/lib/api";
import { listOwnPromotions, createOwnPromotion } from "@/lib/services/promotions";

/** Retailer promotions. The tenant is taken from the session, never from the request body. */
export async function GET(req: Request) {
  try {
    return json({ data: listOwnPromotions(await apiActor(req)) });
  } catch (e) {
    return errorResponse(e);
  }
}

export async function POST(req: Request) {
  try {
    const actor = await apiActor(req);
    const body = await req.json();
    const id = createOwnPromotion(actor, body, body?.submit === true);
    return json({ id }, 201);
  } catch (e) {
    return errorResponse(e);
  }
}
