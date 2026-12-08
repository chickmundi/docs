import { track, TRACKABLE, type TrackType } from "@/lib/services/analytics";
import { rateLimit } from "@/lib/rate-limit";

const ENTITY = new Set(["tenant", "promotion", "product", "event"]);

export async function POST(req: Request) {
  const ip = (req.headers.get("x-forwarded-for") ?? "local").split(",")[0].trim();
  if (!rateLimit(`track:${ip}`, 300, 3600_000)) return new Response(null, { status: 429 });
  let body: { type?: string; entityType?: string; entityId?: string; locale?: string };
  try {
    body = await req.json();
  } catch {
    return new Response(null, { status: 400 });
  }
  if (!TRACKABLE.includes(body.type as TrackType) || !ENTITY.has(String(body.entityType)) || !/^[0-9a-f-]{36}$/.test(String(body.entityId)))
    return new Response(null, { status: 400 });
  track(body.type as TrackType, body.entityType!, body.entityId!, body.locale);
  return new Response(null, { status: 204 });
}
