/**
 * Seed the STAR MALL platform.
 *
 *   npm run seed                 -> categories, the 11 initial tenants, default settings, a super admin
 *   npm run seed -- --demo       -> + demo accounts, demo promotions/events/products (local & staging only)
 *   npm run seed -- --reset      -> delete the database file first
 *
 * Demo accounts use DEMO_PASSWORD when set, otherwise the documented local password.
 */
import { existsSync, rmSync } from "node:fs";
import { databasePath } from "../src/lib/db.ts";

const args = new Set(process.argv.slice(2));
if (args.has("--reset")) {
  const file = databasePath();
  for (const f of [file, `${file}-wal`, `${file}-shm`]) if (existsSync(f)) rmSync(f);
  console.log("Database reset.");
}
const { seed } = await import("../src/lib/seed.ts");
seed({ demo: args.has("--demo"), demoPassword: process.env.DEMO_PASSWORD });
