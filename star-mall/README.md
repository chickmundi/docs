# STAR Mall Yaoundé: website and tenant platform

WordPress site for STAR Mall (Nouvelle Route Bastos, Yaoundé): a public
shopping-destination site in French and English, a store directory, and
two front-end workspaces: one for tenants, one for the mall team.

| | |
|---|---|
| `wp-content/plugins/star-mall-core/` | All business logic: data model, roles, tenant portal, mall management, workflows, forms, REST API, SEO, WP-CLI |
| `wp-content/themes/star-mall-theme/` | Presentation only: homepage, directory, store / offer / event pages, practical pages |
| `documentation/` | INSTALLATION, DEPLOYMENT, ADMIN_GUIDE (FR), TENANT_GUIDE (FR), SECURITY, DATA_MODEL |
| `tests/acceptance.js` | Browser acceptance and security tests (Playwright) |
| `dist/` | Installable ZIPs of the plugin and the theme |

## What it does

**Visitors**: cinematic homepage; directory with live search, categories,
brands and A–Z (`/stores/`); store pages with WhatsApp, call, directions and
enquiry form (`/stores/{slug}/`); live offers that disappear at their end date
(`/offers/`); events (upcoming / now / past, mall / stores) with registration
(`/events/`); dining, visit, contact, about and legal pages; newsletter with
explicit consent and one-click unsubscribe. English at `/en/…`.

**Tenants** (`/tenant-portal/`): request access (approval required), edit the
store page (name and in-mall location changes need approval), products and
services, promotions and events sent for review, enquiries, team accounts,
statistics.

**Mall team** (`/mall-management/`): applications, stores and their accounts,
change requests, review of promotions / events / products, scheduled
placements (no charging), enquiries, newsletter export, statistics, users
and roles, activity log, site content and settings.

## Quick start

```bash
cp -r wp-content/plugins/star-mall-core  /path/to/site/wp-content/plugins/
cp -r wp-content/themes/star-mall-theme  /path/to/site/wp-content/themes/
wp plugin activate star-mall-core && wp theme activate star-mall-theme
wp rewrite structure '/%postname%/' && wp rewrite flush --hard
```

Details in `documentation/INSTALLATION.md`.

## Content rules built in

- Only facts given in the project brief are seeded: the 11 store names and their
  categories, the address, phone and WhatsApp. Store descriptions, hours,
  phone numbers, prices and in-mall locations are left empty for tenants or
  the mall to fill in; pages say "not provided yet" rather than guess.
- Mall opening hours are displayed, and added to structured data, only once
  marked as confirmed.
- No store logos are bundled; stores show their name until they upload their
  own official logo.
- The hero image is an AI-generated illustration of the building and is
  labelled "Illustration" on the page until it is replaced by a real
  photograph.
- Example promotions and events exist only in demo mode
  (`wp starmall demo seed`): banner on every page, `[DÉMO]` prefix, `noindex`.
  `wp starmall demo clean` removes them.

## Status

- Built and tested locally on WordPress 6.9.12, PHP 8.3, MariaDB:
  27/27 acceptance tests pass (`tests/acceptance.js`).
- **Not deployed.** The preview subdomain `starmall.chickservice.com` has not
  been created; see `documentation/DEPLOYMENT.md`.

## Licences

Fonts: Bricolage Grotesque and Instrument Sans, SIL Open Font License
(`star-mall-theme/assets/fonts/LICENSE-OFL.txt`).
