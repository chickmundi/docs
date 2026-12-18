# Sitemap, content sources and redirects

## Sitemap
- `/` Home (hero, trust bar, intro, service categories, featured services, why LLPS, residential and commercial, projects, before/after, testimonials (hidden until real ones exist), areas, FAQ, AI assistant, CTA)
- `/services/` overview, plus 11 service pages: lawn-care, seasonal-clean-ups, weed-control-fertilizer, snow-removal, commercial-snow-removal, landscaping, hardscaping, concrete, decks-fences-carpentry, skid-steer, contractor-consulting
- `/gallery/` filterable projects with a lightbox; `/projects/<slug>/` single projects with before/after
- `/about/`, `/service-areas/`, `/contact/` (quote form at `#quote`), `/blog/`, `/privacy-policy/`
- `/wp-sitemap.xml`, `/llms.txt`

## Content rules applied
- All copy is rewritten from llps.ca facts. Nothing is invented: no years, testimonials, awards, prices or response times.
- Photos: only LLPS-owned uploads (`9f9ecc_`) are imported, into the Media Library rather than hotlinked. Wix stock images are not used. Two images of unclear ownership are skipped unless run with `--include-unverified`.
- Where no photo exists, a branded placeholder is shown instead of stock.

## 301 redirects (editable in LLPS › Business Info)
| Old Wix URL | New URL |
|---|---|
| `/lawn-care` | `/services/lawn-care/` |
| `/snow-removal` | `/services/snow-removal/` |
| `/landscaping-hardscaping-skid-steer` | `/services/landscaping/` |
| `/services-3` | `/services/contractor-consulting/` |
| `/post/*` | `/blog/*` |

Redirects only fire on a 404, so they never override a real page.
