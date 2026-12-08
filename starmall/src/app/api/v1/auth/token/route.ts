import { json } from "@/lib/api";
import { login } from "@/lib/auth";

/**
 * Token login for native/mobile clients: returns a bearer session token
 * (send it as `Authorization: Bearer <token>`). No cookie is set.
 */
export async function POST(req: Request) {
  const body = await req.json().catch(() => ({}));
  const r = await login(String(body?.email ?? ""), String(body?.password ?? ""), { cookie: false });
  if (!r.ok) return json({ error: { code: "invalid_credentials", message: r.error } }, 401);
  return json({ token: r.token, user: { name: r.actor.name, role: r.actor.role } });
}
