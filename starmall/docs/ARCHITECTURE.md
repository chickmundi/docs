# Architecture

## Layout of the code

```
src/
  app/
    [lang]/                public site (root layout with <html lang>), French route names
    (platform)/            portal, admin, sign-in, invitations (second root layout, noindex)
    actions/               server actions: public.ts, auth.ts, portal.ts, admin.ts
    api/v1/                JSON API (public reads, portal, assistant, media, tracking)
    media/[id]/            uploaded media, served from disk
    sitemap.ts, robots.ts
  components/public/       site components (header, assistant, forms, cards…)
  components/platform/     portal/admin UI kit (forms, shell, tables, image upload)
  lib/
    db.ts, schema.ts       SQLite access and versioned migrations
    rbac.ts                roles, permission map, tenant guard
    auth.ts, api.ts        sessions, cookie/Bearer auth, CSRF origin check
    services/*.ts          ALL business rules and authorization
    i18n.ts, routes-map.ts dictionaries, localized URL segments
    seo.ts                 metadata, hreflang, JSON-LD
scripts/seed.ts            initial data (and optional demo data)
tests/unit, tests/e2e      service-level tests, browser journeys
```

## Request paths

The pages, server actions and API routes are thin. They read input, call one service function with the **actor** (the signed-in user), and render or redirect. Every rule lives in `lib/services`. That means the API used by future mobile apps and the web UI share the same checks.

- **English URLs** are rewrites (see `next.config.ts`), so `/en/stores/spar` is served by `app/[lang]/boutiques/[slug]` with `lang=en`. `routes-map.ts` holds the mapping, `href()` builds links, and `<link rel="alternate" hreflang>` is set on every public page.
- **Public pages** are rendered on demand from the database. Promotions disappear once `ends_at` has passed, and past events move to the archive automatically. Both rules are part of the query, so no cron job is needed.

## Security model

**Authentication.**
- Passwords are hashed with scrypt.
- Each session is a random token. Only its SHA-256 hash is stored, and sessions last 14 days. The browser holds the token in an `httpOnly`, `SameSite=Lax` cookie, set `Secure` in production behind HTTPS.
- Native clients use `POST /api/v1/auth/token` and send `Authorization: Bearer <token>`.
- Cookie-authenticated API writes must come from the site's own origin.
- Sign-in is throttled per email.

**Authorization lives in the service layer, not in the UI.**
- `rbac.ts` maps each permission to roles. A service function calls `assertCan(actor, perm)` before it does anything.
- Retailer functions call `retailerTenantId(actor, perm)`, which returns the tenant of the *session*. No portal action, form field or API body can choose a tenant. Hidden fields named `tenant_id` are ignored.
- Every retailer query filters on that tenant id. Loading a record that belongs to another tenant throws `ForbiddenError`: the API answers 403 and pages answer 404.
- Media uploaded by a retailer can only be attached by that retailer.
- Changes to a retailer's name or category go to a change request that the mall approves.
- The navigation hides links a role cannot use, but that is convenience only; the services still refuse the call.

**Roles.**

| Role | Can |
| --- | --- |
| super_admin | Everything, including users, roles, platform settings and feature flags |
| mall_admin | Tenants, categories, promotions, events, products, enquiries, content, audit log |
| marketing_manager | Promotion review and placements, campaigns, events, content, media, newsletter, statistics |
| content_editor | Site content and media; read-only access to tenants |
| retailer_owner | Their store's profile, promotions, products, events, announcements, enquiries and statistics, plus their team |
| retailer_staff | The same, except team management |

The tests in `tests/unit/platform.test.ts` and `tests/e2e/journeys.mjs` check cross-tenant denial directly against the services and the HTTP API.

**Other protections.**
- Zod validation on every input.
- File type checked from the file's bytes, with a 6 MB limit.
- CSV export escapes formula-like cells.
- A honeypot field and rate limits on public forms and the assistant.
- Security headers, set in `next.config.ts`.
- An audit log of every privileged action (`/admin/journal`).

**Moving to PostgreSQL** (see DEPLOYMENT.md): the SQL is deliberately portable. With Postgres, you can add row-level security policies keyed on `tenant_id`, as a second line of defence under the same service checks.

## Data model

Main tables (`lib/schema.ts`):
- `tenants`: store profile, status, featured order, `location_verified`.
- `categories`.
- `users`: role and `tenant_id` for retailer roles.
- `sessions`.
- `promotions`: status, placements, schedule, review notes.
- `events`.
- `products`.
- `announcements`.
- `enquiries`.
- `media`.
- `tenant_gallery`.
- `profile_change_requests`.
- `notifications`.
- `analytics_events`.
- `newsletter_subscribers`: consent timestamp, unsubscribe token.
- `social_posts`.
- `settings`: mall contact, hours, hero, about, SEO, legal, feature flags.
- `audit_log`.
- `outbox`.

Migrations are an ordered list in `schema.ts`. Each runs once inside a transaction and is recorded in `_migrations`.

## Workflows

**Promotions.**
- A retailer saves a draft and submits it, which sets the status to `pending`.
- Staff with `promotions.review` approve it, request changes (with a note), or reject it.
- Staff choose placements (hero, home, category, landing), featuring and order, and can archive.
- Mall-wide promotions are created by staff directly.
- Only approved promotions from active stores, within their dates, are public.
- Retailers are notified of each decision, and warned before an approved promotion expires.

**Events.** Retailers propose events and the mall approves them. Mall events are published directly. Past events are archived automatically.

**Store profiles.** Retailers edit their own copy, contacts, hours, socials, logo, cover, gallery and announcements. Name and category changes wait for approval.

**Tenants.** Staff add, edit, deactivate, reactivate or delete stores from `/admin/enseignes` without code changes:
- Deactivating hides the store and its promotions immediately.
- Deleting requires typing a confirmation word.
- Inviting a user sends a one-time activation link, valid for 7 days.

**Enquiries.** Visitors contact the mall or a store. The store sees only its own enquiries.

**Newsletter.**
- Sign-up requires an explicit consent checkbox and stores its timestamp.
- Every email carries a tokenized unsubscribe link (`/fr/newsletter/desabonnement`).
- Staff export subscribers as CSV.

## STAR Assistant

`POST /api/v1/assistant` → `lib/services/assistant.ts`.

1. The server builds a snapshot of *published* data: active stores and their categories, live promotions, upcoming events, mall hours, contact and services.
2. If `ANTHROPIC_API_KEY` and `STAR_ASSISTANT_MODEL` are set and the assistant is enabled in the configuration, the server sends the snapshot and the question to Claude through the official SDK. The reply is constrained to a JSON schema (answer text plus slugs of stores, promotions and events).
3. Slugs that are not in the snapshot are dropped, so the assistant cannot link to something that does not exist. The instructions forbid inventing locations, phone numbers, hours or stock, and direct visitors to the store's contacts instead.
4. Without a key, or if the call fails, a rule-based matcher answers from the same snapshot. Example: "Où trouver de l'électronique ?" → LG.

The key never reaches the browser.

## SEO

On the SEO side, each public page carries:
- Per-page title and description, with a canonical URL and `hreflang` (fr, en, x-default).
- Open Graph and Twitter tags. The default image is `public/og-default.png`; promotion and event images override it.
- JSON-LD: ShoppingCenter/LocalBusiness on the home page, Store or FoodEstablishment on store pages, Offer and Event, and BreadcrumbList.

Two routes serve search engines:
- `sitemap.xml` lists every live page in both languages.
- `robots.txt` closes the portal, admin and API.

Share buttons for WhatsApp and Facebook appear on promotions and events.

## Motion and accessibility

- Motion is CSS plus one IntersectionObserver for reveals, so no animation library is loaded. Everything is disabled under `prefers-reduced-motion`.
- Focus is visible, a skip link is present, form errors are announced, and the assistant panel has proper labelling.
