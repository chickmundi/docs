/**
 * Optional first-start seeding for hosts without shell access (e.g. a preview deployment).
 * AUTO_SEED=base seeds categories, tenants, settings and a super admin; AUTO_SEED=demo also
 * loads demo accounts and content, using DEMO_PASSWORD for the demo accounts (set it!).
 * Runs only when the database has no users yet.
 */
export async function register() {
  if (process.env.NEXT_RUNTIME !== "nodejs") return;
  const mode = process.env.AUTO_SEED;
  if (mode !== "base" && mode !== "demo") return;
  const { get } = await import("./lib/db.ts");
  if (get("SELECT 1 FROM users LIMIT 1")) return;
  if (mode === "demo" && !process.env.DEMO_PASSWORD) {
    console.error("AUTO_SEED=demo requires DEMO_PASSWORD; skipping demo seed.");
    return;
  }
  const { seed } = await import("./lib/seed.ts");
  seed({ demo: mode === "demo", demoPassword: process.env.DEMO_PASSWORD });
}
