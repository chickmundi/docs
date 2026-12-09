# Phase 1 — Environment audit (9 December 2026)

Read-only inspection of the real environment through the Hostinger API and a one-shot,
token-protected probe that deleted itself after running. Nothing was modified except the
creation of the backup below.

## 1. Hosting

| Item | Finding | Note |
|---|---|---|
| Plan | **Hostinger Premium** (`hostinger_premium_v3`), order 1008431005, account `u765655986` | The brief assumes **Business**. Premium has no manual backups through the API, no staging tool, fewer databases. |
| Databases | **10 / 10 used** (plan limit reached) | A new database needs a free slot: the current STAR Mall database will be removed after backup, or the plan upgraded. |
| Websites on the account | chickservice.com (main), subdomains spar, fidelo, licences, demo, carole, starmall; marchecheminduroy.com (+ staging, backup) | None of them is touched by this project. |
| Document root | `/home/u765655986/domains/chickservice.com/public_html/starmall/` | **Inside the main site's public_html**: the STAR Mall files are also served at `chickservice.com/starmall/` (wp-login.php answers 200). Must be blocked. |
| Server | LiteSpeed, PHP **8.5.13**, MariaDB **12.3.4** | Very recent versions: fine for our code; check any third-party plugin for PHP 8.5 support. |
| PHP limits | memory 512M, upload 256M, post 256M, max_execution 600 s, max_input_vars 5000 | Comfortable. |
| PHP extensions | curl, gd, imagick, intl, mbstring, zip, openssl, exif, fileinfo, bcmath, redis, OPcache | Imagick + GD for images, zip for backups, redis available (object cache possible). |
| Disk (site) | 262 MB files (WordPress core + Hostinger plugins), 8.8 MB uploads | |
| SSL | Active, lifetime Hostinger certificate, HTTPS redirect on, expires 2027-03-08 (auto-renewed) | OK. |
| CDN / cache | Hostinger CDN **on**; server page cache **off** | Enable cache with exclusions for portal, forms, accounts. |
| DNS | `starmall` ALIAS → Hostinger CDN; MX Hostinger; SPF include Hostinger; DKIM a/b/c; DMARC `p=none` | No DNS change needed. |
| Cron | **No server cron**; WP-Cron runs on visits (13 scheduled events) | Add a real cron job (promotion expiry, event archiving, emails). |
| Backups (Hostinger) | No manual backup possible on Premium; automatic weekly backups only (per plan) | Project keeps its own verified backups (below). |
| Staging | No Hostinger staging on Premium | See workflow options. |

## 2. Current WordPress (to be replaced)

| Item | Finding |
|---|---|
| Version | WordPress 7.2, no core update pending, installation valid |
| Locale / timezone | fr_FR, Africa/Douala |
| URL | https://starmall.chickservice.com (home = siteurl) |
| Permalinks | `/%postname%/` |
| Search engines | discouraged (`blog_public = 0`) |
| Theme | `star-mall-theme` 1.4.0 (custom, ours); inactive: ipsum, twentytwentythree/four/five |
| Plugins | `star-mall-core` 1.0.0 (custom, ours); Hostinger AI, Hostinger Hub, Hostinger Reach, Hostinger Tools |
| Users | 1 administrator, no other accounts |
| Database | prefix `wp_`, utf8mb4_unicode_520_ci, 27 tables (16 core/Hostinger + 9 `wp_sm_*`), 1 211 rows |
| Config | WP_DEBUG off, DISALLOW_FILE_EDIT **off**, WP_MEMORY_LIMIT **40M**, no SMTP (PHP `mail()`), environment `production` |

## 3. Backup taken before any change

Location (outside the web root, not reachable over HTTP):
`/home/u765655986/starmall-backups/20261209-180221/`

| File | Size | SHA-256 | Verification |
|---|---|---|---|
| `files.zip` (whole subdomain folder, incl. wp-config.php) | 98.3 MB | `2035f9bb7158e80be35aab67aa9dffcfff250ef03f15523c8b7b208cd6c31d90` | re-opened with integrity check: 9 959 / 9 959 entries |
| `database.sql.gz` (all `wp_` tables of the STAR Mall database) | 42.6 KB | `0cedffc841952c85915d241a7c8e36d698e0b0e68f89174c45cdd3f201eed4fe` | fully decompressed: 1 211 / 1 211 INSERT rows |
| `README.txt` | | | restore instructions |

The custom theme and plugin also live in Git (branch `claude/dazzling-mendel-6la3dz`).
Download a copy from hPanel → File Manager → `starmall-backups` to keep one off-server.

## 4. Existing custom code vs. the brief (gap analysis)

`star-mall-core` (≈ 6 600 lines) and `star-mall-theme` were written for this project and are
version-controlled. Coverage of the brief:

| Brief module | Existing | Missing |
|---|---|---|
| Stores / tenants | CPT, categories, brands, products, logo, cover, gallery, hours, contacts, socials, location, featured | floor taxonomy, unit / map reference |
| Promotions | CPT, tenant link, prices, dates, T&C, automatic expiry (scheduler), archive, placements (sponsored) | campaign CPT / landing pages |
| Events | CPT, dates, organiser, categories, archiving | **registration, capacity, QR references, attendee export** |
| Tenant portal | own-store scoping, submissions with review, activity log, uploads validation | full state machine (under review / changes requested), news & event submissions |
| Roles | super admin, mall manager, marketing manager, tenant owner, tenant staff | customer service, leasing, HR, marketing editor |
| Enquiries | contact, product, order, table booking, leasing wizard, store inbox | team assignment, partnership / advertising / tenant-support categories |
| Newsletter | subscribe with consent, topics, unsubscribe token, export | **double opt-in** |
| Bilingual | FR/EN fields, `/en/` URLs, hreflang, switcher | missing-translation flags in admin |
| SEO / consent | meta, Open Graph, schema, robots, GA4/Pixel after consent | XML sitemap check, GTM |
| Analytics | first-party counters per store / promotion | admin report screens |
| Other | chatbot (built-in + optional Claude), leasing wizard | **news, careers + protected CVs, gallery, FAQ, facilities, visitor accounts & favourites, reviews, interactive map** |
| Tests | Playwright acceptance script | PHP unit / permission tests |

## 5. Risks

1. **Plan mismatch** (Premium vs Business): no staging, no on-demand backups, database quota full.
2. **Exposure via `chickservice.com/starmall/`** (duplicate site, login page reachable on another host).
3. Subdomain folder nested inside the main site: never run recursive operations on `public_html`.
4. No SMTP: transactional emails (registrations, approvals) risk landing in spam.
5. No real cron: expiry and emails depend on traffic.
6. Interactive map cannot be built until the architectural drawings are supplied.
7. PHP 8.5: some third-party plugins may not be compatible yet (we rely on very few).
