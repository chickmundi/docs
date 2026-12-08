import { DatabaseSync, type SQLInputValue } from "node:sqlite";
import { mkdirSync } from "node:fs";
import path from "node:path";
import { randomUUID } from "node:crypto";
import { MIGRATIONS } from "./schema.ts";

export type Row = Record<string, unknown>;
type Params = SQLInputValue[] | Record<string, SQLInputValue>;

const globalForDb = globalThis as unknown as { __starmallDb?: DatabaseSync; __starmallDbPath?: string };

export function databasePath(): string {
  return path.resolve(process.env.DATABASE_PATH ?? "./data/starmall.db");
}

function open(): DatabaseSync {
  const file = databasePath();
  if (file !== ":memory:") mkdirSync(path.dirname(file), { recursive: true });
  const db = new DatabaseSync(file);
  db.exec("PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;");
  migrate(db);
  return db;
}

function migrate(db: DatabaseSync) {
  db.exec("CREATE TABLE IF NOT EXISTS _migrations (id TEXT PRIMARY KEY, applied_at TEXT NOT NULL)");
  const done = new Set(
    (db.prepare("SELECT id FROM _migrations").all() as { id: string }[]).map((r) => r.id),
  );
  for (const m of MIGRATIONS) {
    if (done.has(m.id)) continue;
    db.exec("BEGIN");
    try {
      db.exec(m.sql);
      db.prepare("INSERT INTO _migrations (id, applied_at) VALUES (?, ?)").run(m.id, nowIso());
      db.exec("COMMIT");
    } catch (e) {
      db.exec("ROLLBACK");
      throw e;
    }
  }
}

export function db(): DatabaseSync {
  const file = databasePath();
  if (!globalForDb.__starmallDb || globalForDb.__starmallDbPath !== file) {
    globalForDb.__starmallDb = open();
    globalForDb.__starmallDbPath = file;
  }
  return globalForDb.__starmallDb;
}

function bind(params?: Params): SQLInputValue[] | [Record<string, SQLInputValue>] {
  if (!params) return [];
  return Array.isArray(params) ? params : [params];
}

export function all<T = Row>(sql: string, params?: Params): T[] {
  // node:sqlite returns null-prototype rows; copy them into plain objects (safe to serialise to the client).
  return db()
    .prepare(sql)
    .all(...(bind(params) as SQLInputValue[]))
    .map((r) => ({ ...r })) as T[];
}
export function get<T = Row>(sql: string, params?: Params): T | undefined {
  const r = db().prepare(sql).get(...(bind(params) as SQLInputValue[]));
  return (r ? { ...r } : undefined) as T | undefined;
}
export function run(sql: string, params?: Params) {
  return db().prepare(sql).run(...(bind(params) as SQLInputValue[]));
}

export function tx<T>(fn: () => T): T {
  const d = db();
  d.exec("BEGIN IMMEDIATE");
  try {
    const out = fn();
    d.exec("COMMIT");
    return out;
  } catch (e) {
    d.exec("ROLLBACK");
    throw e;
  }
}

/** Insert a row from a plain object. Column names come from code, never from user input. */
export function insert(table: string, values: Record<string, SQLInputValue | undefined>) {
  const entries = Object.entries(values).filter(([, v]) => v !== undefined) as [string, SQLInputValue][];
  const cols = entries.map(([k]) => k).join(", ");
  const marks = entries.map(() => "?").join(", ");
  return run(`INSERT INTO ${table} (${cols}) VALUES (${marks})`, entries.map(([, v]) => v));
}

/** Update a row by id. `where` adds extra mandatory conditions (e.g. tenant scoping). */
export function updateById(
  table: string,
  id: string,
  values: Record<string, SQLInputValue | undefined>,
  where?: { sql: string; params: SQLInputValue[] },
) {
  const entries = Object.entries(values).filter(([, v]) => v !== undefined) as [string, SQLInputValue][];
  if (entries.length === 0) return { changes: 0 };
  const set = entries.map(([k]) => `${k} = ?`).join(", ");
  const extra = where ? ` AND ${where.sql}` : "";
  return run(`UPDATE ${table} SET ${set} WHERE id = ?${extra}`, [
    ...entries.map(([, v]) => v),
    id,
    ...(where?.params ?? []),
  ]);
}

export const uid = () => randomUUID();
export const nowIso = () => new Date().toISOString();
export const bool = (v: unknown) => v === 1 || v === true || v === "1";
export function json<T>(v: unknown, fallback: T): T {
  if (typeof v !== "string" || v === "") return fallback;
  try {
    return JSON.parse(v) as T;
  } catch {
    return fallback;
  }
}
