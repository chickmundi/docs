import { z } from "zod";
import { all, get, insert, run, uid, nowIso } from "../db.ts";
import { type Actor, assertCan, isRetailer, retailerTenantId } from "../rbac.ts";
import { ForbiddenError, NotFoundError, ValidationError } from "../errors.ts";
import { parse, requiredText, optionalText, optionalEmail, optionalCmPhone, checkbox } from "../validation.ts";
import { audit } from "./audit.ts";
import { notifyStaff, notifyTenant } from "./notifications.ts";

export type Enquiry = {
  id: string;
  tenant_id: string | null;
  tenant_name?: string | null;
  name: string;
  email: string | null;
  phone: string | null;
  subject: string;
  message: string;
  locale: string;
  consent_contact: number;
  status: "new" | "in_progress" | "closed";
  notes: string;
  follow_up_at: string | null;
  created_at: string;
};

const publicSchema = z
  .object({
    tenant_slug: z.string().trim().max(80).optional(),
    name: requiredText(120),
    email: optionalEmail,
    phone: optionalCmPhone,
    subject: requiredText(160),
    message: requiredText(3000),
    locale: z.enum(["fr", "en"]).default("fr"),
    consent: checkbox,
    website: z.string().max(0, "spam").optional(), // honeypot
  })
  .refine((d) => d.email || d.phone, { message: "Indiquez un e-mail ou un téléphone", path: ["email"] })
  .refine((d) => d.consent, { message: "Votre accord est nécessaire pour être recontacté", path: ["consent"] });

/** Public contact form (mall or a specific retailer). */
export function submitEnquiry(input: unknown): string {
  const d = parse(publicSchema, input);
  let tenantId: string | null = null;
  if (d.tenant_slug) {
    const t = get<{ id: string }>("SELECT id FROM tenants WHERE slug = ? AND status = 'active'", [d.tenant_slug]);
    if (!t) throw new ValidationError("Enseigne inconnue.");
    tenantId = t.id;
  }
  const id = uid();
  insert("enquiries", {
    id,
    tenant_id: tenantId,
    name: d.name,
    email: d.email,
    phone: d.phone,
    subject: d.subject,
    message: d.message,
    locale: d.locale,
    consent_contact: d.consent ? 1 : 0,
    created_at: nowIso(),
    updated_at: nowIso(),
  });
  if (tenantId) notifyTenant(tenantId, "enquiry.new", { subject: d.subject }, `/portail-commercant/demandes`);
  else notifyStaff("enquiry.new", { subject: d.subject }, "/admin/demandes");
  return id;
}

export function listEnquiries(actor: Actor, status?: string): Enquiry[] {
  const where: string[] = [];
  const params: string[] = [];
  if (isRetailer(actor)) {
    where.push("e.tenant_id = ?");
    params.push(retailerTenantId(actor, "tenant.enquiries"));
  } else assertCan(actor, "enquiries.manage");
  if (status) {
    where.push("e.status = ?");
    params.push(status);
  }
  return all<Enquiry>(
    `SELECT e.*, t.name tenant_name FROM enquiries e LEFT JOIN tenants t ON t.id = e.tenant_id
     ${where.length ? "WHERE " + where.join(" AND ") : ""} ORDER BY e.created_at DESC LIMIT 300`,
    params,
  );
}

const updateSchema = z.object({
  status: z.enum(["new", "in_progress", "closed"]),
  notes: optionalText(4000),
  follow_up_at: z
    .string()
    .optional()
    .transform((v) => (v && !Number.isNaN(Date.parse(v)) ? new Date(v).toISOString() : null)),
});

export function updateEnquiry(actor: Actor, id: string, input: unknown) {
  const e = get<Enquiry>("SELECT * FROM enquiries WHERE id = ?", [id]);
  if (!e) throw new NotFoundError();
  if (isRetailer(actor)) {
    if (e.tenant_id !== retailerTenantId(actor, "tenant.enquiries")) throw new ForbiddenError();
  } else assertCan(actor, "enquiries.manage");
  const d = parse(updateSchema, input);
  run("UPDATE enquiries SET status = ?, notes = ?, follow_up_at = ?, updated_at = ? WHERE id = ?", [d.status, d.notes, d.follow_up_at, nowIso(), id]);
  audit(actor, "enquiry.update", "enquiry", id, { status: d.status }, e.tenant_id);
}

export function enquiryCounts(tenantId?: string) {
  const r = get<{ n: number }>(
    `SELECT COUNT(*) n FROM enquiries WHERE status = 'new' AND ${tenantId ? "tenant_id = ?" : "tenant_id IS NULL"}`,
    tenantId ? [tenantId] : [],
  );
  return Number(r?.n ?? 0);
}
