import { json } from "@/lib/api";
import { getPublicTenant } from "@/lib/services/tenants";
import { activePromotions } from "@/lib/services/promotions";
import { publicProducts } from "@/lib/services/products";
import { publicStore, publicPromotion } from "@/lib/public-api";

export async function GET(_: Request, { params }: { params: Promise<{ slug: string }> }) {
  const t = getPublicTenant((await params).slug);
  if (!t) return json({ error: { code: "not_found", message: "Introuvable" } }, 404);
  return json({
    data: {
      ...publicStore(t),
      promotions: activePromotions({ tenantId: t.id }).map(publicPromotion),
      products: publicProducts(t.id).map((p) => ({ id: p.id, name_fr: p.name_fr, name_en: p.name_en, price_xaf: p.price_xaf, promo_price_xaf: p.promo_price_xaf, availability: p.availability, image: p.image_media_id ? `/media/${p.image_media_id}` : null })),
    },
  });
}
