# Admin guide for LLPS staff

Log in at `/wp-admin/`. Everything LLPS-specific is under the **LLPS** menu.

## Daily: leads
**LLPS › Leads** lists every quote and contact request. The red badge counts new ones.
- Open a lead to see the details and photos. Set the status (New, Contacted, Quoted, Won, Lost, Spam), a follow-up date and internal notes.
- Filter by status and **Export CSV** for spreadsheets.
- Each lead is also emailed: property services go to office@, construction and landscaping go to sales@. Change these addresses in **Business Info**.

## Business info
Phone numbers, emails, service areas, hours, address, socials, the "Free quote" wording, map embed and redirects. Changes apply across the whole site, the schema and the chatbot.

## Content
- **Services:** text, hero, "what's included", benefits, process steps, property types, related services and FAQ topic.
- **Projects:** add photos to show them in the gallery. Set before and after images for the slider. Only add real LLPS work.
- **Testimonials:** only shown once **Approved** is ticked. Add only real reviews with the customer's permission.
- **FAQs** and **Service areas:** edit freely. The chatbot learns from them after a knowledge rebuild, which runs automatically on save.
- Homepage hero text and images: **Appearance › Customize › LLPS Homepage**.

## AI assistant
**LLPS › AI Assistant**: on/off switch, provider and model, monthly token cap, greeting, retention, knowledge uploads (.txt or .md), the built-in test suite, conversations and usage.

## Seasonal homepage
The homepage hero (headline, text, photo, buttons), the featured services, the top-bar link and the popup change with the season:
winter (Nov 1 to Apr 15, snow removal), spring (to May 31, spring clean-ups), summer (June to August, lawn care) and fall (September and October, fall clean-ups and snow plans).
- Change the season rules in LLPS › Business Info › Season (Automatic or always one season).
- Edit each season's headline, text and photo in Appearance › Customize › LLPS Homepage. Summer uses the regular hero fields.
- On the demo (or when logged in) preview a season with `?llps_season=spring` (winter, spring, summer, fall) at the end of the homepage address.

## Snow estimate
LLPS › Business Info › Snow estimate. Hidden, Demo prices (red tag, preview only) or Live. One option per line: `group | label | low | high`.
- `driveway` lines are the base price, `walk` lines are added, `plan` lines multiply (1.3 = 30% more).
- It appears on the snow removal page, and on the homepage in fall and winter. Anywhere else, add the shortcode `[llps_snow_estimate]`.
- "Book snow removal" opens the quote form with the visitor's choices already written in the description.

## Before/after sliders
Edit a project (LLPS › Projects) and add both a **Before photo** and an **After photo** of the same spot, taken from the same angle. Projects with both appear as drag sliders on the homepage, the gallery and the project page. Only use real LLPS photos.

## Seasonal promotion (popup)
**LLPS › Business Info › Seasonal promotion**
- **Season:** Automatic switches to winter from November to April. Winter mode puts Snow Removal first in the Services menu and the quote form, adds a "Snow season" link to the top bar, and features snow removal in the mega menu.
- **Snow removal popup:** shown once per visitor after the delay (or when they scroll 45% down a page), then again after 7 days. It never appears on the Contact page or the snow removal pages. After it is closed, a small "Snow removal quote" button stays in the corner.
- Turn the popup off with "Show the snow removal popup in winter?" = No.

## Google rating badge (homepage hero)
LLPS › Business Info › Google rating badge has three modes:
- **Hidden**: no badge (the default).
- **Demo placeholder**: shows the stars with a red "Demo" tag. Only for the preview site.
- **Live**: shows the real rating and review count, linked to the Google Business Profile URL.

Only use Live with the figures shown on LLPS's own Google Business Profile, and update them every month or so. The badge is never added to search-engine schema, so Google won't treat it as a review claim.

## Unofficial concept notice (demo only)
LLPS › Business Info › Unofficial concept notice. While it is on, every page shows a dark notice bar ("Unofficial redesign concept by Chick Service…") linking to the Disclaimer page, the footer copyright line is replaced by the disclaimer, and the site outputs no business or FAQ schema, so search engines never read the concept as LLPS's own site. The Disclaimer page (slug `disclaimer`) holds the full text. Switch the notice off only when LLPS approves the site for launch.

## After deploying changes
Hostinger caches pages. After uploading new theme or plugin files, clear the cache (hPanel › Websites › demo.chickservice.com › Cache Manager, or the Hostinger plugin's "Clear cache" button in the WP admin bar).
