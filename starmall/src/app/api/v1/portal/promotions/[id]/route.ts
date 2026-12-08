import { apiActor, json, errorResponse } from "@/lib/api";
import { getPromotionForActor, updateOwnPromotion, withdrawOwnPromotion } from "@/lib/services/promotions";

type Ctx = { params: Promise<{ id: string }> };

/** Another tenant's promotion answers 403 (enforced in the service layer). */
export async function GET(req: Request, { params }: Ctx) {
  try {
    return json({ data: getPromotionForActor(await apiActor(req), (await params).id) });
  } catch (e) {
    return errorResponse(e);
  }
}

export async function PATCH(req: Request, { params }: Ctx) {
  try {
    const body = await req.json();
    updateOwnPromotion(await apiActor(req), (await params).id, body, body?.submit === true);
    return json({ ok: true });
  } catch (e) {
    return errorResponse(e);
  }
}

export async function DELETE(req: Request, { params }: Ctx) {
  try {
    withdrawOwnPromotion(await apiActor(req), (await params).id);
    return json({ ok: true });
  } catch (e) {
    return errorResponse(e);
  }
}
