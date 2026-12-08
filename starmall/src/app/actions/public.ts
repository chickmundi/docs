"use server";

import { subscribe } from "@/lib/services/newsletter";
import { submitEnquiry } from "@/lib/services/enquiries";
import { toState, formToObject, type ActionState } from "@/lib/action-result";
import { rateLimit } from "@/lib/rate-limit";
import { headers } from "next/headers";

async function clientKey(scope: string) {
  const h = await headers();
  return `${scope}:${(h.get("x-forwarded-for") ?? "local").split(",")[0].trim()}`;
}

export async function subscribeAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    if (!rateLimit(await clientKey("newsletter"), 10, 3600_000)) return { ok: false, message: "Trop de demandes. Réessayez plus tard." };
    const topics = fd.getAll("topics").map(String);
    subscribe({ ...formToObject(fd), topics: topics.length ? topics : undefined });
    return { ok: true };
  } catch (e) {
    return toState(e);
  }
}

export async function enquiryAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    if (!rateLimit(await clientKey("enquiry"), 8, 3600_000)) return { ok: false, message: "Trop de demandes. Réessayez plus tard." };
    submitEnquiry(formToObject(fd));
    return { ok: true };
  } catch (e) {
    return toState(e);
  }
}

export async function unsubscribeAction(fd: FormData): Promise<void> {
  const { unsubscribe } = await import("@/lib/services/newsletter");
  const { redirect } = await import("next/navigation");
  const lang = fd.get("lang") === "en" ? "en" : "fr";
  const ok = unsubscribe(String(fd.get("token") ?? ""));
  redirect(`/${lang}/newsletter/desabonnement?statut=${ok ? "ok" : "invalide"}`);
}
