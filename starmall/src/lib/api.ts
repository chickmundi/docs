import "server-only";
import { cookies } from "next/headers";
import { AppError, UnauthorizedError, ForbiddenError } from "./errors.ts";
import { actorFromToken, SESSION_COOKIE } from "./auth.ts";
import type { Actor } from "./rbac.ts";

export function json(data: unknown, status = 200, extra: Record<string, string> = {}) {
  return Response.json(data, { status, headers: { "cache-control": "no-store", ...extra } });
}

export function errorResponse(e: unknown) {
  if (e instanceof AppError) return json({ error: { code: e.code, message: e.message, fields: e.fields } }, e.status);
  console.error(e);
  return json({ error: { code: "internal", message: "Erreur interne" } }, 500);
}

/**
 * Authenticated API access: session cookie (same-origin browser) or `Authorization: Bearer <session token>`
 * (future mobile apps). Cookie-authenticated mutations must come from the same origin (CSRF protection).
 */
export async function apiActor(req: Request): Promise<Actor> {
  const auth = req.headers.get("authorization");
  if (auth?.startsWith("Bearer ")) {
    const a = actorFromToken(auth.slice(7).trim());
    if (!a) throw new UnauthorizedError();
    return a;
  }
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const a = actorFromToken(token);
  if (!a) throw new UnauthorizedError();
  if (req.method !== "GET" && req.method !== "HEAD") {
    const origin = req.headers.get("origin");
    const host = req.headers.get("x-forwarded-host") ?? req.headers.get("host");
    if (!origin || new URL(origin).host !== host) throw new ForbiddenError("Origine non autorisée");
  }
  return a;
}
