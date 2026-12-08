/**
 * Acceptance journeys, run in a real browser against a running server
 * whose database was seeded with `npm run seed` (demo accounts).
 *
 *   BASE_URL=http://localhost:3000 npm run test:e2e
 *
 * Playwright is deliberately not a project dependency: install it where you
 * run this (`npm i -D playwright && npx playwright install chromium`) or use
 * an environment that already provides it.
 *
 * The journeys create data (a promotion, a newsletter subscription), so run
 * them against a disposable or demo database, never production.
 */
import { createRequire } from "node:module";
import assert from "node:assert/strict";

const require = createRequire(import.meta.url);
let chromium, devices;
try {
  ({ chromium, devices } = require("playwright"));
} catch {
  console.error("Playwright is not installed. See the header of tests/e2e/journeys.mjs.");
  process.exit(2);
}

const BASE = (process.env.BASE_URL ?? "http://localhost:3000").replace(/\/$/, "");
const PASSWORD = process.env.DEMO_PASSWORD ?? "StarMall-Demo-2026";
const stamp = Date.now().toString(36);
const results = [];

/** datetime-local value in Yaoundé time (UTC+1), offset by `hours` from now. */
function localInput(hours) {
  const d = new Date(Date.now() + hours * 3600_000 + 3600_000);
  return d.toISOString().slice(0, 16);
}

async function journey(name, fn) {
  const t = Date.now();
  try {
    await fn();
    results.push({ name, ok: true, ms: Date.now() - t });
    console.log(`  ✓ ${name} (${Date.now() - t} ms)`);
  } catch (e) {
    results.push({ name, ok: false, error: e });
    console.log(`  ✗ ${name}\n    ${String(e?.message ?? e).split("\n").join("\n    ")}`);
  }
}

/** A fresh context that fails the journey on any uncaught page error. */
async function context(browser, opts = {}) {
  const ctx = await browser.newContext({ baseURL: BASE, ...opts });
  const errors = [];
  ctx.on("page", (p) => p.on("pageerror", (e) => errors.push(e.message)));
  const page = await ctx.newPage();
  page.on("pageerror", (e) => errors.push(e.message));
  return { ctx, page, errors };
}

async function login(page, email, expectPath) {
  await page.goto("/connexion");
  await page.fill("#email", email);
  await page.fill("#password", PASSWORD);
  await Promise.all([page.waitForURL((u) => u.pathname.startsWith(expectPath)), page.click("button[type=submit]")]);
}

async function apiToken(email) {
  const r = await fetch(`${BASE}/api/v1/auth/token`, {
    method: "POST",
    headers: { "content-type": "application/json" },
    body: JSON.stringify({ email, password: PASSWORD }),
  });
  assert.equal(r.status, 200, `token login for ${email}`);
  return (await r.json()).token;
}

const browser = await chromium.launch();
const promoTitle = `Offre e2e ${stamp}`;
let promoId;

console.log(`STAR MALL acceptance journeys against ${BASE}\n`);

await journey("Customer: browse, switch language, open a store, subscribe", async () => {
  const { ctx, page, errors } = await context(browser);
  await page.goto("/");
  assert.match(page.url(), /\/fr$/);
  assert.match(await page.locator("h1").first().innerText(), /BIEN PLUS\s+QU.UN LIEU\s+DE SHOPPING/i);

  await page.goto("/fr/boutiques?q=LG");
  await page.locator('a[href="/fr/boutiques/lg"]').first().click();
  await page.waitForURL("**/fr/boutiques/lg");
  assert.equal(await page.locator("h1").first().innerText(), "LG");

  await page.goto("/en/stores/lg");
  assert.equal(await page.locator("html").getAttribute("lang"), "en");
  const canonical = await page.locator('link[rel="canonical"]').getAttribute("href");
  assert.match(canonical, /\/en\/stores\/lg$/);

  await page.goto("/en/events");
  await page.goto("/fr/promotions");
  await page.goto("/fr/visite");
  assert.match(await page.content(), /\+237 6 50 46 36 36/);

  await page.goto("/fr");
  await page.fill("#nl-email", `e2e-${stamp}@example.com`);
  await page.check('.newsletter-form input[name="consent"]');
  await page.click('.newsletter-form button[type="submit"]');
  await page.getByText("Vous êtes inscrit(e)").waitFor();
  assert.deepEqual(errors, []);
  await ctx.close();
});

await journey("Retailer on a phone: submit a promotion for approval", async () => {
  const { ctx, page, errors } = await context(browser, { ...devices["iPhone 13"] });
  await login(page, "spar@starmall.test", "/portail-commercant");
  await page.goto("/portail-commercant/promotions/nouvelle");
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  assert.ok(overflow <= 1, `form overflows the phone viewport by ${overflow}px`);
  await page.fill('[name="title_fr"]', promoTitle);
  await page.fill('[name="description_fr"]', "Promotion créée par le test de bout en bout.");
  await page.fill('[name="starts_at"]', localInput(-1));
  await page.fill('[name="ends_at"]', localInput(24 * 7));
  await Promise.all([page.waitForURL(/soumise=1/), page.getByRole("button", { name: "Soumettre pour validation" }).click()]);
  promoId = new URL(page.url()).pathname.split("/").pop();
  assert.ok(promoId, "promotion id in the redirect URL");

  // Not public before approval.
  const pub = await ctx.request.get("/api/v1/promotions");
  assert.ok(!(await pub.text()).includes(promoTitle), "pending promotion must not be public");
  assert.deepEqual(errors, []);
  await ctx.close();
});

await journey("Admin: approve the promotion, place it on the homepage, see it live", async () => {
  assert.ok(promoId, "needs the retailer journey");
  const { ctx, page, errors } = await context(browser, { viewport: { width: 1440, height: 900 } });
  await login(page, "mall@starmall.test", "/admin");
  await page.goto(`/admin/promotions/${promoId}`);
  await page.getByRole("button", { name: "Approuver" }).click();
  await page.waitForLoadState("networkidle");

  await page.locator('input[name="placements"][value="home"]').check();
  await page.getByRole("button", { name: /Enregistrer/ }).first().click();
  await page.waitForLoadState("networkidle");

  const pub = await (await ctx.request.get("/api/v1/promotions?placement=home")).json();
  assert.ok(pub.data.some((p) => p.title_fr === promoTitle), "approved promotion is live on the homepage placement");
  await page.goto("/fr/promotions");
  await page.getByText(promoTitle).first().waitFor();
  assert.deepEqual(errors, []);
  await ctx.close();
});

await journey("STAR Assistant: where to find electronics (FR and EN)", async () => {
  const { ctx, page, errors } = await context(browser);
  await page.goto("/fr");
  await page.getByTestId("assistant-open").click();
  await page.fill("#assistant-input", "Où trouver de l'électronique ?");
  await page.press("#assistant-input", "Enter");
  const card = page.getByTestId("assistant-store").first();
  await card.waitFor({ timeout: 30_000 });
  assert.equal(await card.getAttribute("href"), "/fr/boutiques/lg");

  const r = await ctx.request.post("/api/v1/assistant", { data: { message: "Where can I find electronics?", locale: "en" } });
  const body = await r.json();
  assert.ok(body.cards.some((c) => c.url === "/en/stores/lg"), "EN answer links to a real store");
  assert.deepEqual(errors, []);
  await ctx.close();
});

await journey("Security: one retailer cannot read or change another retailer's data", async () => {
  assert.ok(promoId, "needs the retailer journey");
  const other = await apiToken("defacto@starmall.test");
  const h = { authorization: `Bearer ${other}`, "content-type": "application/json" };

  const read = await fetch(`${BASE}/api/v1/portal/promotions/${promoId}`, { headers: h });
  assert.equal(read.status, 403, "cross-tenant read");
  const write = await fetch(`${BASE}/api/v1/portal/promotions/${promoId}`, { method: "PATCH", headers: h, body: JSON.stringify({ title_fr: "x" }) });
  assert.equal(write.status, 403, "cross-tenant write");
  const del = await fetch(`${BASE}/api/v1/portal/promotions/${promoId}`, { method: "DELETE", headers: h });
  assert.equal(del.status, 403, "cross-tenant withdraw");
  const own = await (await fetch(`${BASE}/api/v1/portal/promotions`, { headers: h })).json();
  assert.ok(!own.data.some((p) => p.id === promoId), "list only shows own promotions");
  const anon = await fetch(`${BASE}/api/v1/portal/promotions`);
  assert.equal(anon.status, 401, "anonymous access");

  // Same rules through the pages: a foreign record is a 404, the admin area is closed to retailers.
  const { ctx, page } = await context(browser);
  await login(page, "defacto@starmall.test", "/portail-commercant");
  const res = await page.goto(`/portail-commercant/promotions/${promoId}`);
  assert.equal(res.status(), 404, "foreign promotion page");
  await page.goto("/admin");
  assert.ok(!new URL(page.url()).pathname.startsWith("/admin"), "retailer kept out of /admin");
  await ctx.close();

  const anonPage = await context(browser);
  await anonPage.page.goto("/admin/enseignes");
  assert.match(anonPage.page.url(), /\/connexion/);
  await anonPage.ctx.close();
});

await journey("Roles: a content editor cannot manage promotions", async () => {
  const { ctx, page } = await context(browser);
  await login(page, "editor@starmall.test", "/admin");
  await page.goto("/admin/promotions");
  assert.match(page.url(), /denied=1/);
  await ctx.close();
});

await browser.close();
const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} journeys passed`);
process.exit(failed.length ? 1 : 0);
