import { mkdirSync, writeFileSync, readFileSync, existsSync, unlinkSync } from "node:fs";
import path from "node:path";
import { all, get, insert, run, uid, nowIso } from "../db.ts";
import { type Actor, assertCan, isStaff, isRetailer } from "../rbac.ts";
import { ForbiddenError, NotFoundError, ValidationError } from "../errors.ts";
import { audit } from "./audit.ts";

export type Media = {
  id: string;
  tenant_id: string | null;
  filename: string;
  stored_name: string;
  mime: string;
  size: number;
  alt_fr: string;
  alt_en: string;
  folder: string;
  created_at: string;
};

export const MAX_UPLOAD_BYTES = 6 * 1024 * 1024;

export function uploadDir() {
  return path.resolve(process.env.UPLOAD_DIR ?? "./data/uploads");
}

/** Detect the real image type from magic bytes (SVG is refused: it can carry scripts). */
export function sniffImage(buf: Uint8Array): { mime: string; ext: string } | null {
  const b = buf;
  if (b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff) return { mime: "image/jpeg", ext: "jpg" };
  if (b[0] === 0x89 && b[1] === 0x50 && b[2] === 0x4e && b[3] === 0x47) return { mime: "image/png", ext: "png" };
  if (b[0] === 0x47 && b[1] === 0x49 && b[2] === 0x46) return { mime: "image/gif", ext: "gif" };
  const ascii = (s: number, e: number) => String.fromCharCode(...b.slice(s, e));
  if (ascii(0, 4) === "RIFF" && ascii(8, 12) === "WEBP") return { mime: "image/webp", ext: "webp" };
  if (ascii(4, 8) === "ftyp" && /avif|avis/.test(ascii(8, 12))) return { mime: "image/avif", ext: "avif" };
  return null;
}

/**
 * Store an uploaded image. Retailer uploads are always attached to the retailer's
 * own tenant; staff uploads belong to the mall library unless a tenant is given.
 */
export async function saveUpload(
  actor: Actor,
  file: File,
  opts: { folder?: string; alt_fr?: string; alt_en?: string; tenantId?: string | null } = {},
): Promise<Media> {
  let tenantId: string | null;
  if (isRetailer(actor)) {
    if (!actor.tenantId) throw new ForbiddenError();
    tenantId = actor.tenantId;
  } else {
    assertCan(actor, "media.manage");
    tenantId = opts.tenantId ?? null;
  }
  if (!file || typeof file.arrayBuffer !== "function" || file.size === 0) throw new ValidationError("Aucun fichier reçu.");
  if (file.size > MAX_UPLOAD_BYTES) throw new ValidationError("Image trop lourde (6 Mo maximum).");
  const buf = new Uint8Array(await file.arrayBuffer());
  const kind = sniffImage(buf);
  if (!kind) throw new ValidationError("Format non pris en charge. Utilisez JPEG, PNG, WebP, AVIF ou GIF.");
  const id = uid();
  const stored = `${id}.${kind.ext}`;
  mkdirSync(uploadDir(), { recursive: true });
  writeFileSync(path.join(uploadDir(), stored), buf);
  const row: Media = {
    id,
    tenant_id: tenantId,
    filename: (file.name || "image").slice(0, 200),
    stored_name: stored,
    mime: kind.mime,
    size: buf.byteLength,
    alt_fr: (opts.alt_fr ?? "").slice(0, 200),
    alt_en: (opts.alt_en ?? "").slice(0, 200),
    folder: (opts.folder ?? (tenantId ? "retailer" : "general")).slice(0, 40),
    created_at: nowIso(),
  };
  insert("media", { ...row, uploaded_by: actor.userId });
  audit(actor, "media.upload", "media", id, { filename: row.filename, size: row.size }, tenantId);
  return row;
}

/** Register a file already on disk (seed / import scripts). */
export function registerMediaFile(
  absPath: string,
  meta: { tenantId?: string | null; folder?: string; alt_fr?: string; alt_en?: string },
): string {
  const buf = readFileSync(absPath);
  const kind = sniffImage(buf);
  if (!kind) throw new Error(`Not an image: ${absPath}`);
  const id = uid();
  mkdirSync(uploadDir(), { recursive: true });
  writeFileSync(path.join(uploadDir(), `${id}.${kind.ext}`), buf);
  insert("media", {
    id,
    tenant_id: meta.tenantId ?? null,
    filename: path.basename(absPath),
    stored_name: `${id}.${kind.ext}`,
    mime: kind.mime,
    size: buf.byteLength,
    alt_fr: meta.alt_fr ?? "",
    alt_en: meta.alt_en ?? "",
    folder: meta.folder ?? "general",
    created_at: nowIso(),
  });
  return id;
}

export function getMedia(id: string): Media | undefined {
  return get<Media>("SELECT * FROM media WHERE id = ?", [id]);
}

export function readMediaFile(m: Media): Buffer | null {
  const p = path.join(uploadDir(), path.basename(m.stored_name));
  return existsSync(p) ? readFileSync(p) : null;
}

/** A retailer may only reference its own media; staff may reference anything. */
export function assertMediaUsable(actor: Actor, mediaId: string | null | undefined) {
  if (!mediaId) return;
  const m = getMedia(mediaId);
  if (!m) throw new ValidationError("Image introuvable.");
  if (isStaff(actor)) return;
  if (m.tenant_id !== actor.tenantId) throw new ForbiddenError("Cette image n'appartient pas à votre enseigne.");
}

export function listMedia(actor: Actor, opts: { folder?: string; tenantId?: string | null } = {}): (Media & { tenant_name: string | null })[] {
  const where: string[] = [];
  const params: string[] = [];
  if (isRetailer(actor)) {
    if (!actor.tenantId) throw new ForbiddenError();
    where.push("m.tenant_id = ?");
    params.push(actor.tenantId);
  } else {
    assertCan(actor, "media.manage");
    if (opts.tenantId === null) where.push("m.tenant_id IS NULL");
    else if (opts.tenantId) {
      where.push("m.tenant_id = ?");
      params.push(opts.tenantId);
    }
  }
  if (opts.folder) {
    where.push("m.folder = ?");
    params.push(opts.folder);
  }
  return all(
    `SELECT m.*, t.name tenant_name FROM media m LEFT JOIN tenants t ON t.id = m.tenant_id
     ${where.length ? "WHERE " + where.join(" AND ") : ""} ORDER BY m.created_at DESC LIMIT 300`,
    params,
  );
}

export function updateMediaMeta(actor: Actor, id: string, meta: { alt_fr?: string; alt_en?: string; folder?: string }) {
  const m = getMedia(id);
  if (!m) throw new NotFoundError();
  if (isRetailer(actor)) {
    if (m.tenant_id !== actor.tenantId) throw new ForbiddenError();
  } else assertCan(actor, "media.manage");
  run("UPDATE media SET alt_fr = ?, alt_en = ?, folder = ? WHERE id = ?", [
    (meta.alt_fr ?? m.alt_fr).slice(0, 200),
    (meta.alt_en ?? m.alt_en).slice(0, 200),
    (meta.folder ?? m.folder).slice(0, 40),
    id,
  ]);
}

export function deleteMedia(actor: Actor, id: string) {
  const m = getMedia(id);
  if (!m) throw new NotFoundError();
  if (isRetailer(actor)) {
    if (m.tenant_id !== actor.tenantId) throw new ForbiddenError();
  } else assertCan(actor, "media.manage");
  run("DELETE FROM media WHERE id = ?", [id]);
  const p = path.join(uploadDir(), path.basename(m.stored_name));
  if (existsSync(p)) unlinkSync(p);
  audit(actor, "media.delete", "media", id, { filename: m.filename }, m.tenant_id);
}

export const mediaUrl = (id: string | null | undefined) => (id ? `/media/${id}` : null);
