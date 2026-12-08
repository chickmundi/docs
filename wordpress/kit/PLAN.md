# Chick Commerce kit: plan

Goal: build a complete client website (store, restaurant, retail, B2B or showcase) from one
filled-in form, with no step-by-step prompting. The only stop is the owner's approval before go-live.

Choices made with the owner:
- For the agency's own clients (built by us, not self-serve).
- WordPress + WooCommerce on the agency's Hostinger account (premium plan; client sites start as
  `<client>.chickservice.com` staging, then move to the client's own domain).
- Store types: grocery / market, restaurant / takeout, other retail, corporate (showcase site
  without a shop, and B2B ordering).
- Client information comes from an online intake form.
- First delivery: the kit, proven by building a complete demo store, fully tested.

## 1. The pieces

| Piece | Made from | What it does |
|---|---|---|
| `chick-commerce` plugin | `mcr-gestion` (17 000 lines, 40 modules) | Same features, nothing tied to MCR: every module switches on or off per site, store details come from settings. |
| `chick-storefront` theme | `mcr-theme` | Same design system, but logo, colours, fonts, photos, homepage sections and wording come from a "brand" file. Layout presets per store type. |
| Intake form | new | French/English web form for the client: business, hours, address, delivery zones or shipping, pickup, payments, logo, photos, products (spreadsheet upload), pages. Produces `site.json` plus an assets folder. |
| Builder `kit/build.mjs site.json` | `deploy.sh` and the MCR import scripts | Runs every step below on its own and writes a report. |
| Test suite | the Playwright scripts used for MCR | Browses, searches, adds to cart, checks delivery prices and taxes, completes checkout (test payment), checks emails, mobile view, speed and Law 25 banner. |

## 2. Modules and store types

| Module | Grocery | Restaurant | Retail | B2B | Showcase |
|---|---|---|---|---|---|
| FR/EN, SEO, Law 25 banner, speed | yes | yes | yes | yes | yes |
| Delivery by distance, pickup | yes | yes | option | option | – |
| Canada Post / flat shipping | – | – | yes | yes | – |
| Pickup time slots, opening hours, prep delay | yes | yes | option | – | – |
| Menu: meal options, spice level, sides (product add-ons) | – | yes | – | – | – |
| Catering / quote request with deposit | – | yes | – | yes | option |
| Departments, lots, expiry, stock badges | yes | – | option | – | – |
| Flash sales, promotions page, flyer | yes | yes | yes | – | – |
| Welcome wheel, referral, gift check | yes | yes | yes | – | – |
| WhatsApp order + broadcast list sign-up | yes | yes | yes | option | option |
| Cart and restock reminders, "bought together" | yes | yes | yes | – | – |
| Team phone app with push notifications | yes | yes | yes | yes | – |
| B2B: company accounts, approval, price lists, net 30 invoice, quantity tiers | – | – | – | yes | – |
| Services, team, quote / contact form, testimonials | – | – | – | option | yes |
| AI product titles and descriptions (FR/EN) | yes | yes | yes | yes | – |

## 3. What the builder does, in order (no questions)

1. Read `site.json`, check that nothing is missing (stops with a clear list if it is).
2. Create the staging site on Hostinger (`<client>.chickservice.com`), install WordPress, WooCommerce, the plugin and the theme; hide it from search engines.
3. Apply settings: store details, hours, French/English, Quebec taxes (GST 5 %, QST 9.975 %), delivery zones or shipping, pickup, payment method (WooPayments test mode), emails, Law 25 banner, legal pages (privacy policy, terms, returns) from templates filled with the client's details.
4. Brand: logo, favicon, colours, fonts, photos, homepage sections for the store type.
5. Products: import the spreadsheet, resize and compress photos, write missing FR/EN titles and descriptions with AI, categories and departments.
6. Pages: home, shop, about, contact, delivery, promotions (or services / team / quote for showcase sites).
7. Run the test suite, fix what can be fixed automatically, write the report (screenshots, speed, what was checked, anything a person must look at).
8. **Stop and ask the owner** (only question): "Ready for go-live?" with the report link.
9. On approval: connect the client's domain, SSL, switch payments live, allow search engines, backup, cache, final checks.

## 4. Build order

| Step | Work | Proof it works |
|---|---|---|
| A | `chick-commerce`: copy `mcr-gestion`, remove every MCR value (names, phone, address, colours, texts), add the module switches and store-type presets. MCR itself stays on `mcr-gestion` untouched. | Plugin runs on an empty site with each preset, no MCR text visible. |
| B | `chick-storefront`: brand file (logo, palette, fonts), layout presets. | Same demo products shown with three different brands. |
| C | New modules: restaurant menu options and order times, Canada Post / flat shipping, legal page templates. | Restaurant demo order with options and pickup time. |
| D | Builder script + test suite. | `build.mjs demo.json` produces a working store on `kit.chickservice.com` with a passing report, untouched by hand. |
| E | Intake form (on chickservice.com) that writes `site.json`. | Fill the form, run the builder, get a store. |
| F | B2B and showcase presets. | One B2B demo and one showcase demo built from the form. |

Each step is built and tested on staging subdomains of chickservice.com. Nothing on
marchecheminduroy.com, cuisinedecarole.ca or other live client sites changes.

## 5. Limits to know

- Hostinger plan slots: each client site uses one website slot of the premium plan; when full, a
  bigger plan (or a second one) is needed.
- Payments: each client must open their own WooPayments (or Stripe/Square) account with their own
  bank details; that step needs the client and cannot be automated.
- Domains and email: the client's domain must point to Hostinger (or be bought there).
- WhatsApp broadcast lists are on the client's phone; the kit only collects sign-ups.
