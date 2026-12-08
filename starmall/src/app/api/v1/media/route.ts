import { apiActor, json, errorResponse } from "@/lib/api";
import { saveUpload, listMedia } from "@/lib/services/media";
import { ValidationError } from "@/lib/errors";

/** Authenticated image upload. Retailer uploads are always attached to the retailer's own tenant (enforced in the service). */
export async function POST(req: Request) {
  try {
    const actor = await apiActor(req);
    const fd = await req.formData();
    const file = fd.get("file");
    if (!(file instanceof File)) throw new ValidationError("Aucun fichier reçu.");
    const m = await saveUpload(actor, file, {
      folder: String(fd.get("folder") ?? "") || undefined,
      alt_fr: String(fd.get("alt_fr") ?? ""),
      alt_en: String(fd.get("alt_en") ?? ""),
      tenantId: (fd.get("tenant_id") as string) || null,
    });
    return json({ id: m.id, url: `/media/${m.id}` }, 201);
  } catch (e) {
    return errorResponse(e);
  }
}

export async function GET(req: Request) {
  try {
    const actor = await apiActor(req);
    return json({ data: listMedia(actor).map((m) => ({ id: m.id, url: `/media/${m.id}`, alt_fr: m.alt_fr, folder: m.folder })) });
  } catch (e) {
    return errorResponse(e);
  }
}
