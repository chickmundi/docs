# QA results, launch steps and open questions

## QA done (18 Dec 2026)
| Check | Result |
|---|---|
| PHP lint (all files) and JS parse | Pass |
| Seed, media import, knowledge rebuild on Hostinger (WP 7.2, PHP 8.3) | Pass: 11 services, 21 FAQs, 5 areas, 18 LLPS photos, 67 passages |
| Pages: home, services, a service page, gallery, about, areas, contact, blog, privacy | 200 on the demo |
| Redirects `/lawn-care`, `/services-3`, `/post/*` | 301 to new URLs |
| 404 page, `/llms.txt` | Pass |
| Chat endpoint (fallback mode) | Correct sourced answer for "snow removal in Beaumont" |
| axe-core WCAG 2.2 A/AA on 8 page types | 0 violations, after darkening the small green labels |
| Keyboard: skip link, visible focus, one h1 per page | Pass |
| Mobile 390 px: no horizontal scroll, sticky call and quote bar | Pass |
| Demo is noindex | `blog_public = 0`; the WP sitemap is off while noindex is set |

Not run: Lighthouse on the demo (this build container cannot reach demo.chickservice.com). Run PageSpeed Insights on the demo URL before launch.

## Demo-only settings to undo at launch
- **LLPS › Business Info › "Testing: send ALL lead emails to"** is set to David's address so test leads do not reach LLPS. Clear it at launch.
- **Settings › Reading › Discourage search engines** is on. Turn it off at launch.
- **Unofficial concept notice is on** (LLPS › Business Info › Unofficial concept notice): a notice bar on every page, a disclaimer line in the footer, and business/FAQ schema switched off. Only switch it off once LLPS has approved the site and it goes live on their domain. Then also unpublish or delete the Disclaimer page.

- **Google rating badge is a demo placeholder (4.9 stars, red "Demo" tag).** We found no Google reviews for LLPS online. Before launch, in LLPS › Business Info › Google rating badge: set it to **Hidden**, or to **Live** with LLPS's real rating, review count and Google Business Profile URL. Never launch with "Demo".

- **Snow estimate uses demo prices (red "Demo prices" tag).** LLPS has not provided price ranges. Before launch, in LLPS › Business Info › Snow estimate: set it to **Hidden**, or enter LLPS-approved ranges and set it to **Live**. Never launch with "Demo prices".

## Launch steps (need David's go-ahead; llps.ca is live on Wix)
1. LLPS answers the open questions below. Update Business Info and content.
2. Add the AI key to `wp-config.php` and run the test suite in LLPS › AI Assistant › Test.
3. Install an SMTP plugin and send a test lead to office@ and sales@.
4. Point llps.ca to the new hosting (domain, SSL), set Home and Site URL to https://www.llps.ca and run `wp search-replace` from the demo URL.
5. Clear the email override, switch the Google rating badge and the snow estimate off or to Live with real figures, and turn indexing on. Submit the sitemap in Google Search Console and update the Google Business Profile website link.
6. Make sure HTML is not cached by browsers. Hostinger's default WordPress `.htaccess` sets `ExpiresDefault "access plus 1 weeks"`, which makes browsers keep pages for 7 days. Add this above `# BEGIN WordPress`:
   ```
   <IfModule mod_expires.c>
   	ExpiresActive On
   	ExpiresByType text/html "access plus 0 seconds"
   </IfModule>
   ```
7. Check the old Wix URLs redirect (`/lawn-care`, `/snow-removal`, `/services-3`, `/post/...`).

## Open questions for LLPS
1. Founding year: 2014 or 2015? (Both appear on llps.ca.) The site shows no year until confirmed.
2. Business hours and a street address (optional) for the contact page and Google schema.
3. Snow guarantee wording: which snowfall amount triggers clearing? The site says "within 24 hours of a completed snowfall", as published.
4. Do LLPS own the two photos marked "needs ownership confirmation" (stone patio, plow truck)?
5. Real testimonials with permission, the Google Business Profile URL, and the real Google star rating and review count (for the hero badge).
6. Photos of landscaping, hardscaping and concrete work (none on llps.ca today), and before/after photo pairs of the same spot for the sliders.
7. Privacy policy review (PIPEDA/PIPA draft included).
8. Which AI provider and key to use, and a monthly budget.
9. Snow estimate price ranges per driveway size, sidewalk option and plan (Essential, Premium), and whether prices are per month or per season.
10. Seasonal hero photos for winter, spring, summer and fall (real LLPS work).
