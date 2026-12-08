# Installation

STAR Mall runs on a standard WordPress site. All business logic is in the
`star-mall-core` plugin; `star-mall-theme` only displays it.

## Requirements

| | Minimum | Tested |
|---|---|---|
| WordPress | 6.4 | 6.9.12 |
| PHP | 8.1 (extensions: mysqli, gd or imagick, fileinfo, mbstring, intl recommended) | 8.3.6 |
| Database | MySQL 5.7 / MariaDB 10.4 | MariaDB |
| HTTPS | required in production (login cookies, tenant portal) | |
| Outgoing e-mail | SMTP recommended (see below) | |

## 1. Install the files

Either upload the two ZIPs in WordPress (Extensions → Ajouter → Téléverser, then
Apparence → Thèmes → Ajouter → Téléverser):

- `dist/star-mall-core.zip`
- `dist/star-mall-theme.zip`

or copy the folders:

```
wp-content/plugins/star-mall-core/
wp-content/themes/star-mall-theme/
```

## 2. Activate, plugin first

```bash
wp plugin activate star-mall-core
wp theme activate star-mall-theme
```

The theme refuses to render (HTTP 503 with a notice) when the plugin is not active.

Activation creates:

- the database tables `wp_sm_*` (see DATA_MODEL.md);
- the roles (Mall Super Administrator, Mall Manager, Marketing Manager, Tenant Owner, Tenant Staff);
- store categories, offer types and event categories (French and English names);
- the 11 confirmed stores (SPAR, DeFacto, D'S Damat, DELSEY PARIS, 361°, LG, SPAR Électroménager, Censa Coffee, Waccao, Cold Stone, Maison Kayser), **with no description, hours, phone or in-mall location**: tenants or the mall fill these in;
- the pages Accueil, À propos, Restaurants & cafés, Préparer votre visite, Contact, Politique de confidentialité, Mentions légales;
- the scheduled tasks `sm_hourly` and `sm_daily`.

The same can be re-run safely at any time:

```bash
wp starmall install
```

## 3. Permalinks (required)

The store, offer and event URLs (`/stores/{slug}/`, `/offers/`, `/events/`,
`/tenant-portal/`, `/mall-management/`) need pretty permalinks:

```bash
wp rewrite structure '/%postname%/'
wp rewrite flush --hard
```

On Apache, `--hard` writes the `.htaccess` rules; on Nginx use the standard
WordPress `try_files $uri $uri/ /index.php?$args;` location.

## 4. Scheduled tasks

Promotions are published and expired, and events archived, by `sm_hourly`.
WP-Cron only runs when someone visits the site, so on production use a real
cron job and disable WP-Cron in `wp-config.php`:

```php
define( 'DISABLE_WP_CRON', true );
```

```
*/15 * * * * cd /path/to/site && wp cron event run --due-now --quiet
```

`wp starmall schedule` runs the hourly task immediately.

## 5. E-mail

Notifications (new application, promotion to review, approval, password
links, enquiries) use `wp_mail()`. Shared hosting often drops PHP mail; install
an SMTP plugin and send from an address on the mall's own domain. In
**Gestion du centre → Réglages**, set the addresses that receive mall
notifications.

## 6. First configuration

1. Log in as a WordPress administrator and open `/mall-management/`
   (administrators hold every mall capability).
2. **Utilisateurs**: create named accounts for the mall team with the right
   roles. Do not share the administrator account.
3. **Contenu & réglages**: confirm the address, phone and WhatsApp; enter the
   opening hours and tick "confirmed" only once the mall has confirmed them
   (until then the site shows "coming soon" and the schema omits hours);
   social links; legal notice and privacy text (to be written and approved by
   the operator); GA4 / Meta Pixel IDs if wanted.
4. Replace the hero image if a real, authorised photograph is available, and
   untick "image is an illustration" only for a real photograph.
5. **Boutiques**: create tenant owner accounts for each store (or approve
   their applications), then verify each store's in-mall location.

## Local development

The acceptance tests in `tests/acceptance.js` were run against WordPress 6.9.12
on PHP 8.3 with MariaDB:

```bash
wp starmall demo seed --password='a-local-only-password' --yes
SM_BASE_URL=http://localhost:8080 SM_TEST_PASSWORD='a-local-only-password' \
SM_WP_CLI="wp --path=/path/to/site" node tests/acceptance.js
```

They need Node.js and the `playwright` package with Chromium. Never seed demo
data on the production site; see DEPLOYMENT.md.
