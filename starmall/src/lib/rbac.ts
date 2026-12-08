import { ForbiddenError } from "./errors.ts";

export const ROLES = [
  "super_admin",
  "mall_admin",
  "marketing_manager",
  "content_editor",
  "retailer_owner",
  "retailer_staff",
] as const;
export type Role = (typeof ROLES)[number];

export const STAFF_ROLES: Role[] = ["super_admin", "mall_admin", "marketing_manager", "content_editor"];
export const RETAILER_ROLES: Role[] = ["retailer_owner", "retailer_staff"];

export const ROLE_LABELS: Record<Role, string> = {
  super_admin: "Super administrateur",
  mall_admin: "Administrateur du mall",
  marketing_manager: "Responsable marketing",
  content_editor: "Éditeur de contenu",
  retailer_owner: "Propriétaire / gérant",
  retailer_staff: "Employé enseigne",
};

/** Single source of truth for what each role may do. Checked server-side on every mutation. */
export const PERMISSIONS = {
  "platform.settings": ["super_admin"],
  "users.manage": ["super_admin"],
  "audit.view": ["super_admin", "mall_admin"],
  "categories.manage": ["super_admin", "mall_admin"],
  "tenants.manage": ["super_admin", "mall_admin"],
  "tenants.view": ["super_admin", "mall_admin", "marketing_manager", "content_editor"],
  "promotions.review": ["super_admin", "mall_admin", "marketing_manager"],
  "campaigns.manage": ["super_admin", "mall_admin", "marketing_manager"],
  "events.manage": ["super_admin", "mall_admin", "marketing_manager"],
  "content.manage": ["super_admin", "mall_admin", "marketing_manager", "content_editor"],
  "media.manage": ["super_admin", "mall_admin", "marketing_manager", "content_editor"],
  "products.moderate": ["super_admin", "mall_admin"],
  "enquiries.manage": ["super_admin", "mall_admin"],
  "analytics.mall": ["super_admin", "mall_admin", "marketing_manager"],
  "newsletter.manage": ["super_admin", "mall_admin", "marketing_manager"],
  // Retailer-scoped permissions (always combined with tenant isolation)
  "tenant.profile": ["retailer_owner", "retailer_staff"],
  "tenant.promotions": ["retailer_owner", "retailer_staff"],
  "tenant.products": ["retailer_owner", "retailer_staff"],
  "tenant.events": ["retailer_owner", "retailer_staff"],
  "tenant.enquiries": ["retailer_owner", "retailer_staff"],
  "tenant.analytics": ["retailer_owner", "retailer_staff"],
  "tenant.team": ["retailer_owner"],
} as const satisfies Record<string, readonly Role[]>;
export type Permission = keyof typeof PERMISSIONS;

export type Actor = {
  userId: string;
  role: Role;
  tenantId: string | null;
  name: string;
  email: string;
};

export function can(actor: Actor | null | undefined, perm: Permission): boolean {
  return !!actor && (PERMISSIONS[perm] as readonly Role[]).includes(actor.role);
}

export function assertCan(actor: Actor | null | undefined, perm: Permission): asserts actor is Actor {
  if (!can(actor, perm)) throw new ForbiddenError();
}

export const isStaff = (a: Actor | null | undefined) => !!a && STAFF_ROLES.includes(a.role);
export const isRetailer = (a: Actor | null | undefined) => !!a && RETAILER_ROLES.includes(a.role);

/**
 * Tenant isolation guard. Retailer actors only ever operate on their own tenant;
 * the tenant id is taken from the authenticated session, never from the request.
 */
export function retailerTenantId(actor: Actor | null | undefined, perm: Permission): string {
  assertCan(actor, perm);
  if (!actor.tenantId) throw new ForbiddenError();
  return actor.tenantId;
}

/** For records loaded by id: a retailer may only touch rows belonging to its tenant. */
export function assertOwnsRow(actor: Actor, rowTenantId: string | null | undefined) {
  if (isStaff(actor)) return;
  if (!actor.tenantId || rowTenantId !== actor.tenantId) throw new ForbiddenError();
}
