import { all, insert, nowIso } from "../db.ts";
import type { Actor } from "../rbac.ts";
import { assertCan } from "../rbac.ts";

/** Append-only audit trail for sensitive operations. */
export function audit(
  actor: Actor | null,
  action: string,
  entityType: string,
  entityId?: string | null,
  data: Record<string, unknown> = {},
  tenantId?: string | null,
) {
  insert("audit_log", {
    actor_id: actor?.userId ?? null,
    actor_role: actor?.role ?? null,
    action,
    entity_type: entityType,
    entity_id: entityId ?? null,
    tenant_id: tenantId ?? actor?.tenantId ?? null,
    data: JSON.stringify(data),
    created_at: nowIso(),
  });
}

export type AuditRow = {
  id: number;
  actor_id: string | null;
  actor_role: string | null;
  actor_name: string | null;
  action: string;
  entity_type: string;
  entity_id: string | null;
  tenant_id: string | null;
  data: string;
  created_at: string;
};

export function listAudit(actor: Actor, limit = 200): AuditRow[] {
  assertCan(actor, "audit.view");
  return all<AuditRow>(
    `SELECT a.*, u.name AS actor_name FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
     ORDER BY a.id DESC LIMIT ?`,
    [limit],
  );
}
