import { json, errorResponse } from "@/lib/api";
import { submitEnquiry } from "@/lib/services/enquiries";
import { rateLimit } from "@/lib/rate-limit";

export async function POST(req: Request) {
  try {
    const ip = (req.headers.get("x-forwarded-for") ?? "local").split(",")[0].trim();
    if (!rateLimit(`enquiry:${ip}`, 8, 3600_000)) return json({ error: { code: "rate_limited", message: "Trop de demandes" } }, 429);
    const id = submitEnquiry(await req.json());
    return json({ id }, 201);
  } catch (e) {
    return errorResponse(e);
  }
}
