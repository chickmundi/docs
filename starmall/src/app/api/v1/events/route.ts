import { json } from "@/lib/api";
import { upcomingEvents } from "@/lib/services/events";

export function GET() {
  return json(
    {
      data: upcomingEvents().map((e) => ({
        slug: e.slug,
        kind: e.kind,
        title_fr: e.title_fr,
        title_en: e.title_en || e.title_fr,
        starts_at: e.starts_at,
        ends_at: e.ends_at,
        store: e.tenant_slug ? { slug: e.tenant_slug, name: e.tenant_name } : null,
        image: e.cover_media_id ? `/media/${e.cover_media_id}` : null,
      })),
    },
    200,
    { "cache-control": "public, max-age=60" },
  );
}
