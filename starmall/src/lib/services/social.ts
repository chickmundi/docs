import { z } from "zod";
import { all, insert, run, uid, nowIso } from "../db.ts";
import { type Actor, assertCan } from "../rbac.ts";
import { parse, optionalText } from "../validation.ts";
import { audit } from "./audit.ts";
import { assertMediaUsable } from "./media.ts";

export type SocialPost = {
  id: string;
  platform: "instagram" | "facebook" | "tiktok";
  url: string;
  caption_fr: string;
  caption_en: string;
  media_id: string | null;
  tenant_id: string | null;
  sort: number;
  active: number;
};

export function activeSocialPosts(limit = 8): SocialPost[] {
  return all<SocialPost>("SELECT * FROM social_posts WHERE active = 1 ORDER BY sort, created_at DESC LIMIT ?", [limit]);
}

export function listSocialPosts(actor: Actor): SocialPost[] {
  assertCan(actor, "content.manage");
  return all<SocialPost>("SELECT * FROM social_posts ORDER BY sort, created_at DESC");
}

const schema = z.object({
  platform: z.enum(["instagram", "facebook", "tiktok"]),
  url: z
    .string()
    .trim()
    .max(500)
    .refine((v) => /^https:\/\/(www\.)?(instagram\.com|facebook\.com|fb\.watch|tiktok\.com)\//i.test(v), {
      message: "Lien Instagram, Facebook ou TikTok attendu",
    }),
  caption_fr: optionalText(300),
  caption_en: optionalText(300),
  media_id: z.string().trim().optional(),
  sort: z.coerce.number().int().min(0).max(999).default(0),
});

export function addSocialPost(actor: Actor, input: unknown) {
  assertCan(actor, "content.manage");
  const d = parse(schema, input);
  assertMediaUsable(actor, d.media_id || null);
  const id = uid();
  insert("social_posts", { id, ...d, media_id: d.media_id || null, active: 1, created_at: nowIso() });
  audit(actor, "social.add", "social_post", id, { url: d.url });
}

export function removeSocialPost(actor: Actor, id: string) {
  assertCan(actor, "content.manage");
  run("DELETE FROM social_posts WHERE id = ?", [id]);
  audit(actor, "social.remove", "social_post", id);
}
