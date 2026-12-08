import { all, get, insert, nowIso } from "../db.ts";
import { type Actor, assertCan, retailerTenantId } from "../rbac.ts";

export const TRACKABLE = [
  "profile_view",
  "promotion_impression",
  "promotion_click",
  "product_view",
  "contact_click",
  "whatsapp_click",
  "website_click",
  "phone_click",
  "cta_click",
  "event_view",
] as const;
export type TrackType = (typeof TRACKABLE)[number];

/**
 * Record an anonymous interaction. The tenant is resolved server-side from the
 * entity, so a client cannot attribute events to an arbitrary tenant.
 */
export function track(type: TrackType, entityType: string, entityId: string, locale = "fr") {
  let tenantId: string | null = null;
  if (entityType === "tenant") tenantId = get<{ id: string }>("SELECT id FROM tenants WHERE id = ?", [entityId])?.id ?? null;
  else if (entityType === "promotion")
    tenantId = get<{ tenant_id: string | null }>("SELECT tenant_id FROM promotions WHERE id = ?", [entityId])?.tenant_id ?? null;
  else if (entityType === "product")
    tenantId = get<{ tenant_id: string }>("SELECT tenant_id FROM products WHERE id = ?", [entityId])?.tenant_id ?? null;
  else if (entityType === "event")
    tenantId = get<{ tenant_id: string | null }>("SELECT tenant_id FROM events WHERE id = ?", [entityId])?.tenant_id ?? null;
  else return false;
  insert("analytics_events", {
    type,
    tenant_id: tenantId,
    entity_type: entityType,
    entity_id: entityId,
    locale: locale === "en" ? "en" : "fr",
    created_at: nowIso(),
  });
  return true;
}

export type Stats = { totals: Record<TrackType, number>; daily: { day: string; views: number; clicks: number }[] };

function compute(where: string, params: (string | number)[], days: number): Stats {
  const since = new Date(Date.now() - days * 86400_000).toISOString();
  const totals = Object.fromEntries(TRACKABLE.map((t) => [t, 0])) as Record<TrackType, number>;
  for (const r of all<{ type: TrackType; n: number }>(
    `SELECT type, COUNT(*) n FROM analytics_events WHERE ${where} AND created_at >= ? GROUP BY type`,
    [...params, since],
  ))
    totals[r.type] = Number(r.n);
  const rows = all<{ day: string; views: number; clicks: number }>(
    `SELECT substr(created_at, 1, 10) day,
            SUM(CASE WHEN type IN ('profile_view','promotion_impression','product_view','event_view') THEN 1 ELSE 0 END) views,
            SUM(CASE WHEN type IN ('promotion_click','contact_click','whatsapp_click','website_click','phone_click','cta_click') THEN 1 ELSE 0 END) clicks
     FROM analytics_events WHERE ${where} AND created_at >= ? GROUP BY day ORDER BY day`,
    [...params, since],
  );
  const map = new Map(rows.map((r) => [r.day, r]));
  const daily = [];
  for (let i = days - 1; i >= 0; i--) {
    const day = new Date(Date.now() - i * 86400_000).toISOString().slice(0, 10);
    const r = map.get(day);
    daily.push({ day, views: Number(r?.views ?? 0), clicks: Number(r?.clicks ?? 0) });
  }
  return { totals, daily };
}

/** Retailer analytics: strictly limited to the actor's own tenant. */
export function tenantStats(actor: Actor, days = 30): Stats {
  const tenantId = retailerTenantId(actor, "tenant.analytics");
  return compute("tenant_id = ?", [tenantId], days);
}

export function mallStats(actor: Actor, days = 30): Stats {
  assertCan(actor, "analytics.mall");
  return compute("1 = 1", [], days);
}

export function topTenants(actor: Actor, days = 30) {
  assertCan(actor, "analytics.mall");
  const since = new Date(Date.now() - days * 86400_000).toISOString();
  return all<{ name: string; slug: string; views: number; clicks: number }>(
    `SELECT t.name, t.slug,
       SUM(CASE WHEN a.type = 'profile_view' THEN 1 ELSE 0 END) views,
       SUM(CASE WHEN a.type IN ('promotion_click','contact_click','whatsapp_click','website_click','phone_click','cta_click') THEN 1 ELSE 0 END) clicks
     FROM analytics_events a JOIN tenants t ON t.id = a.tenant_id
     WHERE a.created_at >= ? GROUP BY t.id ORDER BY views DESC LIMIT 10`,
    [since],
  );
}

export function promotionPerformance(actor: Actor, opts: { tenantId?: string } = {}) {
  let where = "1 = 1";
  const params: string[] = [];
  if (opts.tenantId !== undefined || actor.tenantId) {
    const tenantId = actor.tenantId ? retailerTenantId(actor, "tenant.analytics") : opts.tenantId!;
    if (!actor.tenantId) assertCan(actor, "analytics.mall");
    where = "p.tenant_id = ?";
    params.push(tenantId);
  } else assertCan(actor, "analytics.mall");
  return all<{ id: string; title_fr: string; status: string; impressions: number; clicks: number }>(
    `SELECT p.id, p.title_fr, p.status,
       (SELECT COUNT(*) FROM analytics_events a WHERE a.entity_type = 'promotion' AND a.entity_id = p.id AND a.type = 'promotion_impression') impressions,
       (SELECT COUNT(*) FROM analytics_events a WHERE a.entity_type = 'promotion' AND a.entity_id = p.id AND a.type IN ('promotion_click','cta_click')) clicks
     FROM promotions p WHERE ${where} ORDER BY p.created_at DESC LIMIT 50`,
    params,
  );
}
