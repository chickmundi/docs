import { getMedia, readMediaFile } from "@/lib/services/media";

/** Serves uploaded images. Images are public once referenced on the site; ids are unguessable UUIDs. */
export async function GET(_req: Request, { params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[0-9a-f-]{36}$/.test(id)) return new Response("Not found", { status: 404 });
  const m = getMedia(id);
  const buf = m && readMediaFile(m);
  if (!m || !buf) return new Response("Not found", { status: 404 });
  return new Response(new Uint8Array(buf), {
    headers: {
      "content-type": m.mime,
      "content-length": String(buf.byteLength),
      "cache-control": "public, max-age=31536000, immutable",
      "x-content-type-options": "nosniff",
      "content-security-policy": "default-src 'none'; style-src 'unsafe-inline'; sandbox",
    },
  });
}
