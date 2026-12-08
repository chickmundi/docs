import { queueEmail } from "./mailer.ts";
import { z } from "zod";
import { all, get, insert, run, uid, nowIso } from "../db.ts";
import { type Actor, assertCan } from "../rbac.ts";
import { parse, checkbox } from "../validation.ts";
import { newToken } from "../passwords.ts";

export const TOPICS = ["promotions", "events", "retailers", "news"] as const;

export const CONSENT_TEXT = {
  fr: "J'accepte de recevoir les actualités de STAR MALL par e-mail. Je peux me désabonner à tout moment via le lien présent dans chaque message.",
  en: "I agree to receive STAR MALL news by e-mail. I can unsubscribe at any time using the link in every message.",
};

const schema = z
  .object({
    email: z.string().trim().toLowerCase().pipe(z.email({ message: "Adresse e-mail invalide" })),
    locale: z.enum(["fr", "en"]).default("fr"),
    topics: z.array(z.enum(TOPICS)).default([...TOPICS]),
    consent: checkbox,
    website: z.string().max(0).optional(), // honeypot
  })
  .refine((d) => d.consent, { message: "Le consentement est requis", path: ["consent"] });

/** Double-opt-in is recommended once an e-mail provider is configured; consent text and time are recorded. */
export function subscribe(input: unknown): { token: string; already: boolean } {
  const d = parse(schema, input);
  const existing = get<{ id: string; unsubscribe_token: string; unsubscribed_at: string | null }>(
    "SELECT id, unsubscribe_token, unsubscribed_at FROM newsletter_subscribers WHERE email = ?",
    [d.email],
  );
  const consentText = CONSENT_TEXT[d.locale];
  if (existing) {
    run(
      "UPDATE newsletter_subscribers SET locale = ?, topics = ?, consent_text = ?, consent_at = ?, unsubscribed_at = NULL WHERE id = ?",
      [d.locale, JSON.stringify(d.topics), consentText, nowIso(), existing.id],
    );
    return { token: existing.unsubscribe_token, already: !existing.unsubscribed_at };
  }
  const token = newToken();
  insert("newsletter_subscribers", {
    id: uid(),
    email: d.email,
    locale: d.locale,
    topics: JSON.stringify(d.topics),
    consent_text: consentText,
    consent_at: nowIso(),
    unsubscribe_token: token,
    created_at: nowIso(),
  });
  welcomeEmail(d.email, d.locale, token);
  return { token, already: false };
}

function welcomeEmail(email: string, locale: "fr" | "en", token: string) {
  const base = (process.env.SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");
  const link = `${base}/${locale}/newsletter/desabonnement?token=${token}`;
  if (locale === "en")
    queueEmail(email, "Welcome to the STAR MALL newsletter", `Thank you for subscribing to STAR MALL news.\n\nTo unsubscribe at any time: ${link}`);
  else queueEmail(email, "Bienvenue dans la newsletter STAR MALL", `Merci pour votre inscription aux actualités de STAR MALL.\n\nPour vous désabonner à tout moment : ${link}`);
}

export function unsubscribe(token: string): boolean {
  if (!token || token.length < 20) return false;
  return run("UPDATE newsletter_subscribers SET unsubscribed_at = ? WHERE unsubscribe_token = ? AND unsubscribed_at IS NULL", [nowIso(), token]).changes > 0;
}

export function listSubscribers(actor: Actor) {
  assertCan(actor, "newsletter.manage");
  return all<{ email: string; locale: string; topics: string; consent_at: string; unsubscribed_at: string | null }>(
    "SELECT email, locale, topics, consent_at, unsubscribed_at FROM newsletter_subscribers ORDER BY created_at DESC",
  );
}
