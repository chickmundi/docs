import { all, get, insert, run, uid, nowIso, json } from "../db.ts";
import { type Actor, isStaff, assertCan } from "../rbac.ts";
import { ForbiddenError } from "../errors.ts";

export type NotificationType =
  | "promotion.approved"
  | "promotion.rejected"
  | "promotion.changes_requested"
  | "promotion.expiring"
  | "promotion.submitted"
  | "event.approved"
  | "event.rejected"
  | "event.changes_requested"
  | "event.submitted"
  | "enquiry.new"
  | "profile.change_requested"
  | "profile.change_approved"
  | "profile.change_rejected";

export type Notification = {
  id: string;
  audience: "tenant" | "staff";
  tenant_id: string | null;
  type: NotificationType;
  params: Record<string, string>;
  link: string | null;
  read_at: string | null;
  created_at: string;
};

const TEMPLATES: Record<NotificationType, { fr: string; en: string }> = {
  "promotion.approved": { fr: "Votre promotion « {title} » a été approuvée.", en: "Your promotion “{title}” was approved." },
  "promotion.rejected": { fr: "Votre promotion « {title} » a été refusée. {note}", en: "Your promotion “{title}” was rejected. {note}" },
  "promotion.changes_requested": {
    fr: "Des modifications sont demandées pour « {title} » : {note}",
    en: "Changes were requested for “{title}”: {note}",
  },
  "promotion.expiring": { fr: "La promotion « {title} » se termine le {date}.", en: "The promotion “{title}” ends on {date}." },
  "promotion.submitted": { fr: "{tenant} a soumis la promotion « {title} ».", en: "{tenant} submitted the promotion “{title}”." },
  "event.approved": { fr: "Votre événement « {title} » a été approuvé.", en: "Your event “{title}” was approved." },
  "event.rejected": { fr: "Votre événement « {title} » a été refusé. {note}", en: "Your event “{title}” was rejected. {note}" },
  "event.changes_requested": {
    fr: "Des modifications sont demandées pour l'événement « {title} » : {note}",
    en: "Changes were requested for the event “{title}”: {note}",
  },
  "event.submitted": { fr: "{tenant} propose l'événement « {title} ».", en: "{tenant} proposed the event “{title}”." },
  "enquiry.new": { fr: "Nouvelle demande client : {subject}", en: "New customer enquiry: {subject}" },
  "profile.change_requested": {
    fr: "{tenant} demande une modification de profil ({fields}).",
    en: "{tenant} requested a profile change ({fields}).",
  },
  "profile.change_approved": { fr: "Votre modification de profil a été approuvée.", en: "Your profile change was approved." },
  "profile.change_rejected": { fr: "Votre modification de profil a été refusée. {note}", en: "Your profile change was rejected. {note}" },
};

export function renderNotification(n: Pick<Notification, "type" | "params">, locale: "fr" | "en" = "fr"): string {
  const tpl = TEMPLATES[n.type]?.[locale] ?? n.type;
  return tpl.replace(/\{(\w+)\}/g, (_, k) => n.params[k] ?? "").replace(/\s+$/, "");
}

export function notifyTenant(
  tenantId: string,
  type: NotificationType,
  params: Record<string, string>,
  link?: string,
  dedupeKey?: string,
) {
  if (dedupeKey && get("SELECT 1 FROM notifications WHERE dedupe_key = ?", [dedupeKey])) return;
  insert("notifications", {
    id: uid(),
    audience: "tenant",
    tenant_id: tenantId,
    type,
    params: JSON.stringify(params),
    link: link ?? null,
    dedupe_key: dedupeKey ?? null,
    created_at: nowIso(),
  });
}

export function notifyStaff(type: NotificationType, params: Record<string, string>, link?: string) {
  insert("notifications", {
    id: uid(),
    audience: "staff",
    tenant_id: null,
    type,
    params: JSON.stringify(params),
    link: link ?? null,
    created_at: nowIso(),
  });
}

function scope(actor: Actor): { sql: string; params: string[] } {
  if (isStaff(actor)) return { sql: "audience = 'staff'", params: [] };
  if (!actor.tenantId) throw new ForbiddenError();
  return { sql: "audience = 'tenant' AND tenant_id = ?", params: [actor.tenantId] };
}

export function listNotifications(actor: Actor, limit = 50): Notification[] {
  const s = scope(actor);
  return all<Record<string, unknown>>(
    `SELECT * FROM notifications WHERE ${s.sql} ORDER BY created_at DESC LIMIT ?`,
    [...s.params, limit],
  ).map((r) => ({ ...(r as unknown as Notification), params: json(r.params, {}) }));
}

export function unreadCount(actor: Actor): number {
  const s = scope(actor);
  return (get<{ n: number }>(`SELECT COUNT(*) n FROM notifications WHERE ${s.sql} AND read_at IS NULL`, s.params)?.n ?? 0) as number;
}

export function markAllRead(actor: Actor) {
  const s = scope(actor);
  run(`UPDATE notifications SET read_at = ? WHERE ${s.sql} AND read_at IS NULL`, [nowIso(), ...s.params]);
}

export function assertStaffNotifications(actor: Actor) {
  assertCan(actor, "tenants.view");
}
