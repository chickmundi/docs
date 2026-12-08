import { AppError } from "./errors.ts";

export type ActionState = { ok: boolean; message?: string; fields?: Record<string, string>; data?: Record<string, unknown> } | null;

/** Convert thrown service errors into a serialisable form state; unexpected errors are logged, not leaked. */
export function toState(e: unknown): ActionState {
  if (e instanceof AppError) return { ok: false, message: e.message, fields: e.fields };
  if (e && typeof e === "object" && "digest" in e && String((e as { digest: string }).digest).startsWith("NEXT_")) throw e;
  console.error(e);
  return { ok: false, message: "Une erreur inattendue est survenue. Réessayez." };
}

export function formToObject(fd: FormData): Record<string, string> {
  const o: Record<string, string> = {};
  for (const [k, v] of fd.entries()) if (typeof v === "string" && !k.startsWith("$ACTION")) o[k] = v;
  return o;
}
