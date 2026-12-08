import { all, insert, uid, nowIso } from "../db.ts";

/**
 * Outgoing e-mail. No provider is configured in this release: messages are stored
 * in the `outbox` table (visible to super admins) and logged, so invitations and
 * password resets can be delivered manually until SMTP / a transactional provider
 * is connected (see docs/DEPLOYMENT.md).
 */
export function queueEmail(to: string, subject: string, body: string) {
  insert("outbox", { id: uid(), to_address: to, subject, body, created_at: nowIso() });
  if (process.env.NODE_ENV !== "test") console.info(`[mail] queued "${subject}" for ${to}`);
}

export function listOutbox(limit = 50) {
  return all<{ id: string; to_address: string; subject: string; body: string; created_at: string }>(
    "SELECT * FROM outbox ORDER BY created_at DESC LIMIT ?",
    [limit],
  );
}
