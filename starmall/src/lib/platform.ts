import "server-only";
import { getActor } from "./auth.ts";
import { notFound } from "next/navigation";
import { AppError, UnauthorizedError } from "./errors.ts";
import { formToObject } from "./action-result.ts";
import type { Actor } from "./rbac.ts";

/** Server actions re-resolve the actor on every call; services then enforce role and tenant scope. */
export async function currentActor(): Promise<Actor> {
  const a = await getActor();
  if (!a) throw new UnauthorizedError();
  return a;
}

/**
 * Read a form into a plain object. `datetime-local` values carry no zone: they are
 * interpreted as Yaoundé time (WAT, UTC+1, no daylight saving).
 */
export function readForm(fd: FormData, dateKeys: string[] = []): Record<string, string> {
  const o = formToObject(fd);
  for (const k of dateKeys) {
    const v = o[k];
    if (v && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(v)) o[k] = `${v}:00+01:00`;
  }
  return o;
}

/**
 * Load a record through a service that enforces ownership. A record that does not exist
 * or belongs to another tenant renders the same 404, so existence is not revealed.
 */
export function orNotFound<T>(load: () => T): T {
  try {
    return load();
  } catch (e) {
    if (e instanceof AppError && (e.status === 403 || e.status === 404)) notFound();
    throw e;
  }
}
