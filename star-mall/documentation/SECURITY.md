# Security

Every rule below is enforced on the server. Hiding a menu item or a button is
only a convenience; the action behind it is checked again when it runs.

## Accounts and roles

- **Public registration never creates an account.** The application form
  stores a row in `wp_sm_applications`; extra fields (e.g. a forged `role`)
  are ignored. Only a user with `sm_manage_tenants` can approve it, and approval
  always creates a *Tenant Owner*, bound to one store.
- WordPress's own "Anyone can register" setting is not used and should stay
  off.
- Tenant users carry user meta `sm_store_id` (their store) and `sm_status`
  (`active` / `suspended`). Suspended users are refused at login
  (`authenticate` filter) and their sessions are destroyed.
- A user cannot change their own role or suspend themselves; administrators
  (`manage_options`) cannot be changed from the mall area.
- Tenant owners can add staff only to their own store, and staff cannot
  manage the team (`sm_tenant_team`).

## Tenant isolation

All tenant actions go through `Tenancy`:

- `Tenancy::current_store_id()` reads the store from the logged-in user, never
  from the request.
- `Tenancy::owned_post( $id, $type )` loads a record only if its
  `_sm_store_id` equals the user's store, otherwise throws `Access_Denied`
  (HTTP 403, logged as `security.denied`).
- Sensitive store fields (name, in-mall location) become change requests that
  the mall approves.

## Request handling

- Front-end apps (`/tenant-portal/`, `/mall-management/`) dispatch each POST
  through an explicit list of actions per area (`Portal_Actions`,
  `Management_Actions`); anything else is refused.
- Each POST needs a nonce tied to its area (`sm_portal` / `sm_management`),
  a logged-in user with the capability of the view, and passes a rate limit
  (120 per hour per user).
- Each service method re-checks its own capability (`require_cap`), so a
  page that forgets a check still cannot run the action.
- A user who opens the wrong area is redirected to their own; a missing
  capability gives 403.
- App pages send WordPress no-cache headers, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: same-origin`, and are `noindex`.
- Public forms (enquiry, newsletter, application, unsubscribe) use nonces, a
  honeypot field, and rate limits per IP: enquiries 8/h, newsletter 10/h,
  applications 3/day, unsubscribe 20/h.
- Output is escaped at render time (`esc_html`, `esc_attr`, `esc_url`,
  `wp_kses_post` for rich text); input is sanitised by type; SQL uses
  `$wpdb->prepare()`.

## Login and WordPress hardening

- 10 failed logins per IP in 15 minutes block further attempts.
- Tenants and non-platform staff cannot open wp-admin (only `admin-post.php`
  and `async-upload.php`); the admin bar is hidden for them.
- XML-RPC is disabled; `/wp/v2/users` is hidden from users without
  `list_users`.
- Native editor screens for stores, products, promotions and events require
  `sm_manage_platform`.
- Passwords set from the portal need at least 12 characters, the current
  password, and a confirmation. New accounts receive a password-setting link,
  never a password by e-mail.

## Uploads

- Only JPEG, PNG and WebP, 5 MB maximum.
- The extension, the detected MIME type (`wp_check_filetype_and_ext`) and the
  real image header (`getimagesize`) must all agree; a PHP file renamed
  `.jpg` is rejected before it is stored.
- Every user except administrators can upload only these three types.

## Privacy

- Visitor enquiries are sent only to the store concerned, after explicit
  consent; tenants see only their own.
- Newsletter: explicit consent (text and date stored), topics, a personal
  unsubscribe link (`/newsletter/unsubscribe/?token=…` with a confirmation
  step). Exports are logged.
- First-party statistics count events per day without cookies or personal
  data. Google Analytics 4 and the Meta Pixel load only after the visitor
  accepts in the consent banner (when the banner is enabled); refusing is
  remembered and reloads the page without them.
- Activity log kept 2 years, statistics 400 days.

## Tested

`tests/acceptance.js` runs, among others: cross-tenant read and forged
cross-tenant edit, a tenant approving its own promotion, a portal POST naming a
management action, a tenant opening wp-admin and the users API, a PHP file
uploaded as a logo, a forged application with a `role` field, the marketing
role opening user management, and trackers before consent. All passed on the
local build (27/27).

## Reporting and operations

- Keep WordPress, PHP and plugins updated; run backups with tested restores.
- Use HTTPS everywhere; set `FORCE_SSL_ADMIN`.
- Give each staff member a named account; remove accounts of people who leave.
- Review **Journal d'activité** for `security.denied` entries.
