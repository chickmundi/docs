# Deployment and operations

## Environment variables

| Variable | Required | Purpose |
| --- | --- | --- |
| `SITE_URL` | yes | Public base URL, e.g. `https://www.starmall.cm`. Used for canonical URLs, the sitemap, Open Graph tags, invitation and unsubscribe links, and secure cookies. |
| `DATABASE_PATH` | no | SQLite file. Default `./data/starmall.db`. Created automatically. |
| `UPLOAD_DIR` | no | Directory for uploaded images. Default `./data/uploads`. |
| `ANTHROPIC_API_KEY` | no | Enables the AI layer of STAR Assistant. Server-side only: never prefix it with `NEXT_PUBLIC_`. |
| `STAR_ASSISTANT_MODEL` | with the key | The Claude model ID the assistant uses. Pick a current one from Anthropic's model overview at docs.claude.com. If either AI variable is empty, the assistant runs in rule-based mode. |
| `SEED_ADMIN_EMAIL` | for `npm run seed` | Email of the first super administrator. |
| `SEED_ADMIN_PASSWORD` | for `npm run seed` | Its initial password. If empty, a random one is generated and printed once. |
| `AUTO_SEED` | no | `base` or `demo`: seed on first start when the database has no users (hosts without a shell). `demo` loads demo accounts and content: previews only. |
| `DEMO_PASSWORD` | with `AUTO_SEED=demo` | Password of the demo accounts. Required for `AUTO_SEED=demo`; use a private value on any public preview. |
| `COOKIE_SECURE` | no | Set to `false` only to test a production build over plain HTTP. |

Copy `.env.example` to `.env.local` (development) or set these variables in the host's environment (production). Never commit real values.

## First deployment

```bash
npm ci
npm run build
SEED_ADMIN_EMAIL=you@yourdomain SEED_ADMIN_PASSWORD='a long passphrase' npm run seed   # without --demo
npm start                                    # listens on PORT, default 3000
```

1. Put the app behind an HTTPS reverse proxy (nginx, Caddy or the platform's own). The proxy must forward `Host` and `X-Forwarded-Proto`, and `SITE_URL` must match the public address.
2. Sign in at `/connexion` with the seeded administrator and replace the seeded password: in **Utilisateurs**, use **Nouveau lien** on your own account, open the link it shows and choose a new password.
3. In **Admin → Contenu**, check the mall details: address, phone, hours (tick "confirmed" once the official hours are known), hero text, about page, SEO, and the legal texts. The legal pages show a draft notice until their text is saved.
4. In **Admin → Configuration**, check the feature flags and the system status.

Never run `npm run seed -- --demo` on production: it creates accounts with a published password.

## Migrations

Migrations live in `src/lib/schema.ts`. They are applied automatically, in order, the first time the app (or the seed script) opens the database. To change the schema:
1. Append a new entry with a new `id`. Never edit an entry that has already shipped.
2. Deploy. Each migration runs once inside a transaction and is recorded in `_migrations`.

## Storage and backups

Everything durable lives in two places: the database file and the uploads directory. Both must be on persistent storage, not in the container's writable layer. Back them up together.

```bash
sqlite3 "$DATABASE_PATH" ".backup '/backups/starmall-$(date +%F).db'"
tar czf "/backups/uploads-$(date +%F).tgz" -C "$UPLOAD_DIR" .
```

The app runs as a single instance. SQLite runs in WAL mode, which comfortably serves one mall's traffic. Before running several instances, move to PostgreSQL and object storage, as described below.

## Authentication

- Staff and retailers sign in at `/connexion`. `/business/login`, `/admin/login` and `/portail-commercant/connexion` redirect there.
- Sessions last 14 days and are kept in an httpOnly cookie. Native apps get a bearer token from `POST /api/v1/auth/token`.
- Accounts are created only by invitation. The invited person sets their own password through a link valid for 7 days. **Nouveau lien** / **Nouveau lien d'accès** disables the current password and issues a new link.
- Suspending a user ends their access at the next request.

## Email

No email provider is connected in this release. Invitations, access resets, retailer notifications and newsletter welcome messages are written to the **outbox**, which super admins can see in **Admin → Configuration**. Until a provider is added, staff copy invitation links from there or from the confirmation shown after inviting someone.

To connect a provider (SMTP or a transactional API), implement delivery in `src/lib/services/mailer.ts`, the single place where emails are queued.

## STAR Assistant

1. Create an API key in the Anthropic Console.
2. Set `ANTHROPIC_API_KEY` and `STAR_ASSISTANT_MODEL` on the server.
3. Restart.

**Admin → Configuration** shows which mode is active, and the feature flag there switches the assistant off entirely.

Answers are grounded in published data only, and any link the model returns is checked against the database. If the AI call fails, the rule-based mode answers instead.

## Onboarding a retailer

1. **Admin → Enseignes → Ajouter une enseigne**: enter the name, category and short description. Tick "Emplacement confirmé" only after the mall has confirmed the location text.
2. On the store's page, under **Accès commerçant**, use **Créer l'invitation** with the role *Propriétaire / gérant*. Send them the activation link shown on screen (see Email above).
3. The owner signs in and completes the profile: logo, cover, gallery, description, contacts, WhatsApp, hours. They can then invite their own staff from **Équipe**.
4. Their promotions and events arrive in **Admin → Promotions / Événements** for approval. Name and category changes arrive in **Enseignes → Modifications**.

To remove a store from the site temporarily, use **Désactiver**; **Réactiver** brings it back. Delete it only if it has left the mall: deletion removes its content.

## Moving to PostgreSQL and object storage

The data layer is the four helpers in `src/lib/db.ts` (`all`, `get`, `run`, `insert`/`updateById`), with portable SQL and named parameters. To migrate:
1. Reimplement these helpers on a Postgres driver.
2. Port `schema.ts`: `TEXT` timestamps become `timestamptz`, and JSON columns become `jsonb`.
3. Copy the data.

Then add row-level security as a second barrier. Enable RLS on tenant-owned tables, add a policy `tenant_id = current_setting('app.tenant_id')::uuid`, and set that setting per transaction from the actor. The service-level checks stay as they are.

Media can move to S3-compatible storage by replacing the file read and write in `src/lib/services/media.ts` and `src/app/media/[id]/route.ts`.

## Testing a deployment

```bash
npm run typecheck && npm test
BASE_URL=https://staging.example npm run test:e2e   # staging seeded with --demo only
```

The e2e journeys cover the customer path, mobile promotion submission, admin approval and placement, the assistant, cross-tenant denial over HTTP, and role limits. Run them against a disposable database: they create content.
