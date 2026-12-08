/**
 * Service-level tests. They run against a throwaway SQLite database seeded with
 * demo data, and exercise the rules the UI relies on: tenant isolation, RBAC,
 * the promotion approval workflow, automatic expiry and assistant grounding.
 */
import { test, before } from "node:test";
import assert from "node:assert/strict";
import { mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import path from "node:path";
import { execFileSync } from "node:child_process";

const dir = mkdtempSync(path.join(tmpdir(), "starmall-test-"));
process.env.DATABASE_PATH = path.join(dir, "test.db");
process.env.UPLOAD_DIR = path.join(dir, "uploads");
(process.env as Record<string, string>).NODE_ENV = "test";

const { get } = await import("../../src/lib/db.ts");
type Actor = import("../../src/lib/rbac.ts").Actor;
const promotions = await import("../../src/lib/services/promotions.ts");
const tenants = await import("../../src/lib/services/tenants.ts");
const enquiries = await import("../../src/lib/services/enquiries.ts");
const analytics = await import("../../src/lib/services/analytics.ts");
const products = await import("../../src/lib/services/products.ts");
const users = await import("../../src/lib/services/users.ts");
const media = await import("../../src/lib/services/media.ts");
const notifications = await import("../../src/lib/services/notifications.ts");
const assistant = await import("../../src/lib/services/assistant.ts");
const { ForbiddenError, ValidationError } = await import("../../src/lib/errors.ts");

function actor(email: string): Actor {
  const u = get<{ id: string; role: Actor["role"]; tenant_id: string | null; name: string; email: string }>("SELECT * FROM users WHERE email = ?", [email])!;
  return { userId: u.id, role: u.role, tenantId: u.tenant_id, name: u.name, email: u.email };
}
const tenantId = (slug: string) => get<{ id: string }>("SELECT id FROM tenants WHERE slug = ?", [slug])!.id;

let spar: Actor, defacto: Actor, lg: Actor, mall: Actor, marketing: Actor, editor: Actor;
const future = (d: number) => new Date(Date.now() + d * 86400_000).toISOString();

before(() => {
  execFileSync(process.execPath, ["--experimental-strip-types", "--no-warnings", "scripts/seed.ts", "--demo"], { env: process.env });
  spar = actor("spar@starmall.test");
  defacto = actor("defacto@starmall.test");
  lg = actor("lg@starmall.test");
  mall = actor("mall@starmall.test");
  marketing = actor("marketing@starmall.test");
  editor = actor("editor@starmall.test");
});

const promoInput = (title: string) => ({
  type: "discount",
  title_fr: title,
  description_fr: "Description de test",
  starts_at: future(-1),
  ends_at: future(5),
});

test("retailer journey: draft -> submit -> approve -> published", () => {
  const id = promotions.createOwnPromotion(spar, promoInput("Test SPAR -20 %"), true);
  assert.equal(promotions.getPromotionForActor(spar, id).status, "pending");
  assert.ok(!promotions.activePromotions().some((p) => p.id === id), "pending promotion must not be public");
  promotions.reviewPromotion(mall, id, "approve");
  assert.ok(promotions.activePromotions().some((p) => p.id === id), "approved promotion is public");
  const n = notifications.listNotifications(spar);
  assert.ok(n.some((x) => x.type === "promotion.approved"), "retailer is notified");
});

test("security: a retailer cannot read, edit or withdraw another retailer's promotion", () => {
  const id = promotions.createOwnPromotion(spar, promoInput("Privée SPAR"), false);
  assert.throws(() => promotions.getPromotionForActor(defacto, id), ForbiddenError);
  assert.throws(() => promotions.updateOwnPromotion(defacto, id, promoInput("Piratée"), true), ForbiddenError);
  assert.throws(() => promotions.withdrawOwnPromotion(defacto, id), ForbiddenError);
  assert.equal(promotions.getPromotionForActor(spar, id).title_fr, "Privée SPAR");
  assert.ok(!promotions.listOwnPromotions(defacto).some((p) => p.id === id));
});

test("security: retailer data reads are scoped to the session tenant", () => {
  enquiries.submitEnquiry({ tenant_slug: "spar", name: "Client", email: "c@example.com", subject: "Question SPAR", message: "Bonjour", consent: "on" });
  assert.ok(enquiries.listEnquiries(spar).some((e) => e.subject === "Question SPAR"));
  assert.ok(!enquiries.listEnquiries(defacto).some((e) => e.subject === "Question SPAR"));
  const sparEnquiry = enquiries.listEnquiries(spar)[0];
  assert.throws(() => enquiries.updateEnquiry(defacto, sparEnquiry.id, { status: "closed" }), ForbiddenError);
  assert.throws(() => tenants.getTenantById(defacto, tenantId("spar")), ForbiddenError);
  // Analytics are computed for the actor's own tenant only
  analytics.track("profile_view", "tenant", tenantId("spar"));
  assert.equal(analytics.tenantStats(defacto).totals.profile_view, 0);
  assert.ok(analytics.tenantStats(spar).totals.profile_view >= 1);
  // Retailers cannot use staff operations
  assert.throws(() => promotions.listPromotionsAdmin(spar), ForbiddenError);
  assert.throws(() => tenants.listAllTenants(spar), ForbiddenError);
});

test("security: retailers cannot attach another tenant's media", async () => {
  const png = Uint8Array.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0, 0, 0, 0]);
  const m = await media.saveUpload(spar, new File([png], "logo.png", { type: "image/png" }));
  assert.equal(m.tenant_id, tenantId("spar"));
  assert.throws(() => tenants.updateOwnProfile(defacto, { logo_media_id: m.id }), ForbiddenError);
  await assert.rejects(media.saveUpload(spar, new File([new TextEncoder().encode("<svg onload=alert(1)>")], "x.svg")), ValidationError);
});

test("security: retailer owner can only invite staff into its own tenant", () => {
  const r = users.inviteUser(defacto, { email: "vendeur@defacto.test", name: "Vendeur", role: "retailer_staff", tenant_id: tenantId("spar") });
  const u = get<{ tenant_id: string }>("SELECT tenant_id FROM users WHERE id = ?", [r.userId])!;
  assert.equal(u.tenant_id, tenantId("defacto"), "tenant comes from the session, not the form");
  assert.throws(() => users.inviteUser(defacto, { email: "x@x.test", name: "X", role: "mall_admin" }), ForbiddenError);
  assert.throws(() => users.inviteUser(mall, { email: "y@x.test", name: "Y", role: "super_admin" }), ForbiddenError);
});

test("RBAC: content editors cannot review promotions; marketing can", () => {
  const id = promotions.createOwnPromotion(defacto, promoInput("À valider"), true);
  assert.throws(() => promotions.reviewPromotion(editor, id, "approve"), ForbiddenError);
  assert.throws(() => promotions.reviewPromotion(marketing, id, "reject", ""), ValidationError, "a reason is required");
  promotions.reviewPromotion(marketing, id, "changes", "Merci d'ajouter les conditions");
  assert.equal(promotions.getPromotionForActor(defacto, id).status, "changes_requested");
  promotions.updateOwnPromotion(defacto, id, { ...promoInput("À valider v2"), terms_fr: "Dans la limite des stocks" }, true);
  assert.equal(promotions.getPromotionForActor(defacto, id).status, "pending");
});

test("expired promotions disappear automatically and are archived by housekeeping", () => {
  const titles = promotions.activePromotions().map((p) => p.title_fr);
  assert.ok(!titles.includes("Offre expirée (démo)"));
  assert.ok(!titles.includes("Semaine de l'électroménager"), "scheduled promotion is not live before its start date");
  const r = promotions.runPromotionHousekeeping();
  assert.ok(r.archived >= 1);
});

test("placements: only approved promotions can be featured", () => {
  const id = promotions.createOwnPromotion(lg, promoInput("Brouillon LG"), false);
  assert.throws(() => promotions.setPromotionPlacement(marketing, id, { featured: true, placements: ["hero"] }), ValidationError);
  const hero = promotions.activePromotions({ placement: "hero" });
  assert.ok(hero.length >= 1);
});

test("catalogue module can be disabled per tenant", () => {
  assert.throws(() => products.saveOwnProduct(spar, { name_fr: "Produit" }), ForbiddenError);
  const id = products.saveOwnProduct(lg, { name_fr: "Téléviseur OLED (test)", tags: "tv, télévision", published: "on" });
  assert.ok(products.publicProducts(tenantId("lg")).some((p) => p.id === id));
  assert.throws(() => products.deleteOwnProduct(defacto, id), ForbiddenError);
});

test("assistant (rules): electronics question returns real electronics retailers", () => {
  const fr = assistant.ruleBasedAnswer("Où puis-je acheter de l'électronique ?", "fr");
  const slugs = fr.cards.filter((c) => c.kind === "store").map((c) => (c as { slug: string }).slug);
  assert.ok(slugs.includes("lg"));
  for (const s of slugs) assert.ok(get("SELECT 1 FROM tenants WHERE slug = ? AND status = 'active'", [s]), `${s} is a real store`);
  const en = assistant.ruleBasedAnswer("Where can I eat?", "en");
  const enSlugs = en.cards.map((c) => ("slug" in c ? c.slug : ""));
  assert.ok(enSlugs.includes("maison-kayser") && enSlugs.includes("cold-stone"));
  assert.match(en.answer, /You'll find/);
});

test("assistant (rules): never invents locations and only shows live promotions", () => {
  const r = assistant.ruleBasedAnswer("Quelles sont les promotions ?", "fr");
  const titles = r.cards.filter((c) => c.kind === "promotion").map((c) => (c as { title: string }).title);
  assert.ok(titles.length > 0);
  assert.ok(!titles.includes("Offre expirée (démo)"));
  assert.ok(!titles.includes("Paniers de fin d'année"), "pending promotion is not shown");
  const where = assistant.ruleBasedAnswer("Où se trouve SPAR ?", "fr");
  assert.ok(!/niveau|étage|floor/i.test(where.answer));
});

test("deactivated tenants vanish from the public directory and assistant", () => {
  tenants.setTenantStatus(mall, tenantId("waccao"), "inactive");
  assert.ok(!tenants.listPublicTenants().some((t) => t.slug === "waccao"));
  assert.equal(tenants.getPublicTenant("waccao"), undefined);
  tenants.setTenantStatus(mall, tenantId("waccao"), "active");
});

test("sensitive profile fields go through approval", () => {
  const r = tenants.updateOwnProfile(defacto, { name: "DEFACTO Yaoundé", description_fr: "Nouvelle description" });
  assert.deepEqual(r.pendingApproval, ["name"]);
  assert.equal(tenants.getOwnTenant(defacto).name, "DEFACTO");
  assert.equal(tenants.getOwnTenant(defacto).description_fr, "Nouvelle description");
  const req = tenants.listChangeRequests(mall)[0];
  tenants.reviewChangeRequest(mall, req.id, true);
  assert.equal(tenants.getOwnTenant(defacto).name, "DEFACTO Yaoundé");
});
