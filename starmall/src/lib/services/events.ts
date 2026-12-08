import { z } from "zod";
import { all, get, insert, run, updateById, uid, nowIso } from "../db.ts";
import { type Actor, assertCan, retailerTenantId, isRetailer, assertOwnsRow } from "../rbac.ts";
import { NotFoundError, ValidationError, ForbiddenError } from "../errors.ts";
import { parse, requiredText, optionalText, optionalUrl, isoDate, slugify, checkbox } from "../validation.ts";
import { audit } from "./audit.ts";
import { assertMediaUsable } from "./media.ts";
import { notifyStaff, notifyTenant } from "./notifications.ts";
import type { ReviewDecision } from "./promotions.ts";

export const EVENT_KINDS = ["mall", "retailer", "activation", "launch", "seasonal", "community", "family"] as const;
export type EventKind = (typeof EVENT_KINDS)[number];

export type MallEvent = {
  id: string;
  slug: string;
  tenant_id: string | null;
  tenant_name: string | null;
  tenant_slug: string | null;
  kind: EventKind;
  title_fr: string;
  title_en: string;
  description_fr: string;
  description_en: string;
  terms_fr: string;
  terms_en: string;
  cover_media_id: string | null;
  location_text: string;
  registration_url: string | null;
  starts_at: string;
  ends_at: string;
  status: "draft" | "pending" | "changes_requested" | "approved" | "rejected" | "archived";
  review_note: string | null;
  featured: number;
  created_at: string;
  updated_at: string;
};

const SELECT = `SELECT e.*, t.name tenant_name, t.slug tenant_slug FROM events e LEFT JOIN tenants t ON t.id = e.tenant_id`;
const PUBLISHED = `e.status = 'approved' AND (e.tenant_id IS NULL OR t.status = 'active')`;

/** Upcoming and ongoing events. Past events move to the archive automatically (by date). */
export function upcomingEvents(limit?: number): MallEvent[] {
  return all<MallEvent>(
    `${SELECT} WHERE ${PUBLISHED} AND e.ends_at >= ? ORDER BY e.featured DESC, e.starts_at ${limit ? "LIMIT " + Number(limit) : ""}`,
    [nowIso()],
  );
}

export function pastEvents(limit = 24): MallEvent[] {
  return all<MallEvent>(`${SELECT} WHERE ${PUBLISHED} AND e.ends_at < ? ORDER BY e.starts_at DESC LIMIT ?`, [nowIso(), limit]);
}

export function tenantUpcomingEvents(tenantId: string): MallEvent[] {
  return all<MallEvent>(`${SELECT} WHERE ${PUBLISHED} AND e.tenant_id = ? AND e.ends_at >= ? ORDER BY e.starts_at`, [tenantId, nowIso()]);
}

export function getPublicEvent(slug: string): MallEvent | undefined {
  return get<MallEvent>(`${SELECT} WHERE e.slug = ? AND ${PUBLISHED}`, [slug]);
}

const schema = z
  .object({
    kind: z.enum(EVENT_KINDS).default("retailer"),
    title_fr: requiredText(140),
    title_en: optionalText(140),
    description_fr: requiredText(4000),
    description_en: optionalText(4000),
    terms_fr: optionalText(2000),
    terms_en: optionalText(2000),
    location_text: optionalText(160),
    registration_url: optionalUrl,
    cover_media_id: z.string().trim().optional(),
    starts_at: isoDate,
    ends_at: isoDate,
    featured: checkbox.optional(),
  })
  .refine((d) => d.ends_at >= d.starts_at, { message: "La fin doit suivre le début", path: ["ends_at"] });

function validate(actor: Actor, input: unknown) {
  const d = parse(schema, input);
  assertMediaUsable(actor, d.cover_media_id || null);
  return { ...d, cover_media_id: d.cover_media_id || null };
}

export function listOwnEvents(actor: Actor): MallEvent[] {
  const tenantId = retailerTenantId(actor, "tenant.events");
  return all<MallEvent>(`${SELECT} WHERE e.tenant_id = ? ORDER BY e.starts_at DESC`, [tenantId]);
}

export function getEventForActor(actor: Actor, id: string): MallEvent {
  const e = get<MallEvent>(`${SELECT} WHERE e.id = ?`, [id]);
  if (!e) throw new NotFoundError();
  if (isRetailer(actor)) {
    retailerTenantId(actor, "tenant.events");
    assertOwnsRow(actor, e.tenant_id);
  } else assertCan(actor, "events.manage");
  return e;
}

export function proposeEvent(actor: Actor, input: unknown, id?: string): string {
  const tenantId = retailerTenantId(actor, "tenant.events");
  const d = validate(actor, input);
  const { featured: _f, ...data } = d;
  const now = nowIso();
  if (id) {
    const e = getEventForActor(actor, id);
    if (!["draft", "changes_requested", "rejected"].includes(e.status)) throw new ValidationError("Cet événement ne peut plus être modifié.");
    const r = updateById("events", id, { ...data, kind: data.kind === "mall" ? "retailer" : data.kind, status: "pending", updated_at: now }, { sql: "tenant_id = ?", params: [tenantId] });
    if (!r.changes) throw new ForbiddenError();
  } else {
    id = uid();
    insert("events", {
      id,
      slug: `${slugify(d.title_fr)}-${id.slice(0, 6)}`,
      tenant_id: tenantId,
      ...data,
      kind: data.kind === "mall" ? "retailer" : data.kind,
      status: "pending",
      created_by: actor.userId,
      created_at: now,
      updated_at: now,
    });
  }
  const t = get<{ name: string }>("SELECT name FROM tenants WHERE id = ?", [tenantId]);
  notifyStaff("event.submitted", { tenant: t?.name ?? "", title: d.title_fr }, `/admin/evenements/${id}`);
  audit(actor, "event.propose", "event", id, { title: d.title_fr }, tenantId);
  return id;
}

export function listEventsAdmin(actor: Actor, status?: string): MallEvent[] {
  assertCan(actor, "events.manage");
  return all<MallEvent>(
    `${SELECT} ${status ? "WHERE e.status = ?" : ""} ORDER BY CASE e.status WHEN 'pending' THEN 0 ELSE 1 END, e.starts_at DESC`,
    status ? [status] : [],
  );
}

/** Staff create/edit: published immediately (status approved) unless saved as draft. */
export function saveEventAdmin(actor: Actor, input: unknown, opts: { id?: string; publish: boolean; tenantId?: string | null }): string {
  assertCan(actor, "events.manage");
  const d = validate(actor, input);
  const now = nowIso();
  const status = opts.publish ? "approved" : "draft";
  const values = { ...d, featured: d.featured ? 1 : 0, status, reviewed_by: actor.userId, updated_at: now };
  if (opts.id) {
    getEventForActor(actor, opts.id);
    updateById("events", opts.id, values);
    audit(actor, opts.publish ? "event.publish" : "event.update", "event", opts.id, { title: d.title_fr });
    return opts.id;
  }
  const id = uid();
  insert("events", {
    id,
    slug: `${slugify(d.title_fr)}-${id.slice(0, 6)}`,
    tenant_id: opts.tenantId ?? null,
    ...values,
    created_by: actor.userId,
    created_at: now,
  });
  audit(actor, opts.publish ? "event.publish" : "event.create", "event", id, { title: d.title_fr });
  return id;
}

export function reviewEvent(actor: Actor, id: string, decision: ReviewDecision, note = "") {
  assertCan(actor, "events.manage");
  const e = getEventForActor(actor, id);
  if (e.status !== "pending") throw new ValidationError("Seuls les événements en attente peuvent être examinés.");
  if (decision !== "approve" && !note.trim()) throw new ValidationError("Merci d'indiquer un motif.", { note: "Obligatoire" });
  const status = decision === "approve" ? "approved" : decision === "reject" ? "rejected" : "changes_requested";
  run("UPDATE events SET status = ?, review_note = ?, reviewed_by = ?, updated_at = ? WHERE id = ?", [status, note || null, actor.userId, nowIso(), id]);
  if (e.tenant_id)
    notifyTenant(
      e.tenant_id,
      decision === "approve" ? "event.approved" : decision === "reject" ? "event.rejected" : "event.changes_requested",
      { title: e.title_fr, note },
      "/portail-commercant/evenements",
    );
  audit(actor, `event.${decision}`, "event", id, { note }, e.tenant_id);
}

export function archiveEvent(actor: Actor, id: string) {
  assertCan(actor, "events.manage");
  getEventForActor(actor, id);
  run("UPDATE events SET status = 'archived', updated_at = ? WHERE id = ?", [nowIso(), id]);
  audit(actor, "event.archive", "event", id);
}
