# Data model

All names use the `sm_` prefix. Table names below assume the default
`wp_` prefix. Dates in custom tables are UTC; `_sm_start` / `_sm_end` are Unix
timestamps. Displayed times are converted to Yaoundé time (Africa/Douala).

## Bilingual content

One record per item. French is stored in the native WordPress fields; English
in meta with an `_en` suffix (`_sm_title_en`, `_sm_excerpt_en`,
`_sm_content_en`, `_sm_highlight_en`, …). The English site (`/en/…`) falls
back to French when the English value is empty. Taxonomy terms store their
English name in term meta `name_en`. No multilingual plugin is needed.

## Post types

| Type | URL | Owner link | Meta |
|---|---|---|---|
| `sm_store` | `/stores/{slug}/` | — | `_sm_logo_id`, `_sm_gallery` (attachment IDs), `_sm_phone`, `_sm_whatsapp`, `_sm_email`, `_sm_website`, `_sm_instagram`, `_sm_facebook`, `_sm_tiktok`, `_sm_hours_fr/_en`, `_sm_services_fr/_en`, `_sm_payment_fr/_en`, `_sm_payment_verified`, `_sm_location`, `_sm_location_verified`, `_sm_catalogue`, `_sm_featured`, `_sm_featured_order`; cover = featured image |
| `sm_product` | (redirects to `store#products`) | `_sm_store_id` | `_sm_kind` (product/service), `_sm_price`, `_sm_promo_price` (FCFA), `_sm_availability` (in_stock, limited, on_order, out) |
| `sm_promotion` | `/offers/{slug}/` | `_sm_store_id` (0 = mall) | `_sm_start`, `_sm_end`, `_sm_highlight`, `_sm_terms`, `_sm_cta_label`, `_sm_cta_url`, `_sm_featured`, `_sm_product_ids`, `_sm_expiry_warned` |
| `sm_event` | `/events/{slug}/` | `_sm_store_id` (0 = mall) | `_sm_start`, `_sm_end`, `_sm_location`, `_sm_registration` (form), `_sm_registration_url`, `_sm_featured` |

Review meta on promotions, events and products: `_sm_review_note`,
`_sm_reviewed_by`, `_sm_reviewed_at`. Demo records carry `_sm_demo = 1`.

### Statuses

Native `draft`, `pending`, `publish`, plus:

| Status | Meaning |
|---|---|
| `sm_changes` | The mall requested changes |
| `sm_rejected` | Rejected by the mall |
| `sm_approved` | Approved, start date in the future; published by the hourly task |
| `sm_expired` | End date passed (promotions) |
| `sm_archived` | Archived by the mall, or an event that ended before review |
| `sm_suspended` | Store suspended |

Promotion lifecycle:
`draft → pending → (sm_changes | sm_rejected | sm_approved → publish) → sm_expired`.
Only `publish` with `_sm_start ≤ now ≤ _sm_end` and an active store is shown.

## Taxonomies

| Taxonomy | On | URL |
|---|---|---|
| `sm_store_cat` | stores | `/stores/category/{slug}/` |
| `sm_brand` | stores | `/stores/?brand={slug}` |
| `sm_product_cat` | products | — |
| `sm_promo_type` | promotions | `/offers/type/{slug}/` |
| `sm_event_cat` | events | — |

## Users

| Role | Key capabilities |
|---|---|
| `sm_super_admin` | all `sm_*` mall capabilities |
| `sm_mall_manager` | all except `sm_manage_platform` |
| `sm_marketing_manager` | `sm_access_management`, `sm_review_content`, `sm_manage_campaigns`, `sm_manage_content`, `sm_manage_newsletter`, `sm_view_reports` |
| `sm_tenant_owner` | `sm_tenant_access`, `_profile`, `_products`, `_promotions`, `_events`, `_enquiries`, `_team` |
| `sm_tenant_staff` | same as owner without `sm_tenant_team` |

User meta: `sm_store_id` (tenant's store), `sm_status` (`active`/`suspended`),
`sm_demo` (demo accounts).

## Custom tables

### `wp_sm_applications`: tenant access requests
`id`, `business_name`, `contact_name`, `email`, `phone`, `category_id`,
`description`, `logo_id`, `info`, `locale`, `status` (pending, approved,
rejected), `note`, `store_id`, `user_id` (set on approval), `created_at`,
`reviewed_at`, `reviewed_by`.

### `wp_sm_enquiries`: visitor messages
`id`, `store_id` (0 = mall), `type` (contact, product, service, event, promotion),
`subject`, `name`, `email`, `phone`, `message`, `ref_type`, `ref_id`,
`status` (new, in_progress, closed), `internal_note`, `locale`, `created_at`,
`updated_at`.

### `wp_sm_changes`: store changes awaiting approval
`id`, `store_id`, `user_id`, `field` (name, location), `old_value`,
`new_value`, `status`, `note`, `created_at`, `reviewed_by`, `reviewed_at`.

### `wp_sm_activity`: audit log (kept 2 years)
`id`, `user_id`, `user_label`, `action` (e.g. `promotion.approved`,
`security.denied`), `object_type`, `object_id`, `store_id`, `details` (JSON),
`created_at`.

### `wp_sm_notifications`: in-app notifications
`id`, `audience` (store, mall), `store_id`, `type`, `title`, `body`, `link`,
`read_by` (user IDs), `created_at`.

### `wp_sm_placements`: scheduled highlights
`id`, `slot` (home_hero, home_stores, home_promotions, home_events, category,
offers_top), `object_type`, `object_id`, `term_id` (for `category`),
`starts_at`, `ends_at`, `priority`, `sponsored`, `package`, `notes`,
`created_by`, `created_at`. `sponsored` and `package` record commercial
agreements; nothing is charged.

### `wp_sm_stats`: daily counters (kept 400 days)
Primary key (`day`, `event`, `object_type`, `object_id`); `store_id`, `hits`.
Events: view, promo_click, whatsapp_click, phone_click, website_click,
directions_click, enquiry, registration. No personal data, no cookies.

### `wp_sm_subscribers`: newsletter
`id`, `email`, `locale`, `topics`, `consent_text`, `consent_at`, `token`
(unsubscribe), `status` (active, unsubscribed), `created_at`,
`unsubscribed_at`.

## Options

- `sm_settings`: mall settings (contact, hours and `hours_confirmed`, social,
  homepage texts and sections, hero image and `hero_image_is_render`,
  notification e-mails, GA4 / Pixel / Search Console, consent, workflow,
  `demo_mode`, legal texts).
- `sm_db_version`, `sm_initial_stores_seeded`.

## Scheduled tasks

- `sm_hourly`: publish approved promotions that have started, expire ended
  ones, archive stale pending events.
- `sm_daily`: expiry warnings to stores, prune statistics and activity log.

## Uninstalling

Deactivating the plugin keeps all data. The tables, options, roles and posts
are not removed automatically; remove them deliberately after a backup.
