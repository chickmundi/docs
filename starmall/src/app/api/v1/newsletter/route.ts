import { json, errorResponse } from "@/lib/api";
import { subscribe } from "@/lib/services/newsletter";
import { rateLimit } from "@/lib/rate-limit";

export async function POST(req: Request) {
  try {
    const ip = (req.headers.get("x-forwarded-for") ?? "local").split(",")[0].trim();
    if (!rateLimit(`newsletter:${ip}`, 10, 3600_000)) return json({ error: { code: "rate_limited", message: "Trop de demandes" } }, 429);
    subscribe(await req.json());
    return json({ ok: true }, 201);
  } catch (e) {
    return errorResponse(e);
  }
}
