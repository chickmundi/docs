import { z } from "zod";
import { answer } from "@/lib/services/assistant";
import { rateLimit } from "@/lib/rate-limit";
import { json } from "@/lib/api";

const schema = z.object({
  message: z.string().trim().min(1).max(500),
  locale: z.enum(["fr", "en"]).default("fr"),
  history: z
    .array(z.object({ role: z.enum(["user", "assistant"]), content: z.string().max(2000) }))
    .max(20)
    .default([]),
});

/** STAR Assistant endpoint. The AI provider key stays on the server. */
export async function POST(req: Request) {
  const ip = (req.headers.get("x-forwarded-for") ?? "local").split(",")[0].trim();
  if (!rateLimit(`assistant:${ip}`, 30, 10 * 60_000)) return json({ error: "rate_limited" }, 429);
  const parsed = schema.safeParse(await req.json().catch(() => null));
  if (!parsed.success) return json({ error: "invalid_request" }, 400);
  const { message, locale, history } = parsed.data;
  return json(await answer(message, locale, history));
}
