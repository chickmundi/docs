# Plan and architecture

## Goals
Turn visitors into qualified quote requests, make LLPS look as established as it is, and keep the site easy for non-technical staff to run.

## Decisions
| Decision | Why |
|---|---|
| Custom classic theme plus a functionality plugin | Full design control, fast output, no page-builder lock-in. Business data survives a theme change. |
| No ACF or page builder | Fewer dependencies and updates. Plain meta boxes cover every field LLPS needs. |
| Custom post types for services, projects, testimonials, FAQs, areas, knowledge and leads | Staff edit structured content, and templates, schema and the chatbot all read the same data. |
| Leads stored in WordPress and emailed | Nothing is lost if email fails. Routed to office@ (property services) or sales@ (construction and landscaping). |
| Lexical BM25 retrieval in PHP for the chatbot | Works on shared hosting with no vector database or extra service, and is fully inspectable. |
| Configurable AI provider (Anthropic or OpenAI) | The key lives in `wp-config.php` and calls are server-side only. A monthly token cap limits cost. |
| Fonts self-hosted (Fraunces and Manrope, OFL) | No third-party requests, better privacy and speed. |

## Structure
```
llps-core/
  llps-core.php                 bootstrap
  data/content.php              seed content, every claim taken from llps.ca
  includes/
    helpers.php                 settings access, routing, rate limits
    class-settings.php          LLPS › Business Info (phone, emails, areas, hours, redirects, toggles)
    class-content-types.php     CPTs and taxonomies
    class-meta-boxes.php        structured fields and the SEO box
    class-leads.php             lead storage, statuses, notes, CSV export, secure file access
    class-quote-form.php        [llps_quote_form] and [llps_contact_form]
    class-knowledge-base.php    chunking and BM25 index
    class-ai-providers.php      Anthropic and OpenAI adapters, usage tracking
    class-chatbot.php           REST endpoint, guardrails, tool call to submit quotes, fallback mode
    class-chat-admin.php        settings, knowledge base, test suite, conversations, usage
    class-seo.php               titles, meta, Open Graph, JSON-LD graph, breadcrumbs, sitemap, llms.txt
    class-redirects.php         301s from old Wix URLs
    class-cli.php               wp llps seed | import-media | kb-rebuild | ask
llps/ (theme)
  front-page.php, single-llps_service.php, archive-*.php, page-*.php, template-parts/
  assets/css/main.css           design system (forest, sand, bone palette)
  assets/css/premium.css        mega menu, motion layer, marquee, snow popup (reduced-motion safe)
  assets/js/main.js             nav, reveal, gallery filter, lightbox, before/after, mega menu, tilt/magnetic, snow popup
  inc/mega-menu.php             Services mega panel built from service categories
  template-parts/snow-popup.php seasonal popup (native <dialog>)
```

## Security
- Forms: nonce, honeypot, signed time token (3 s minimum), 5 per hour per IP, and the `llps_quote_spam_check` filter for Akismet or Turnstile.
- Uploads: at most 5 images of 8 MB each, checked by MIME type and content, saved under random names in a folder that denies direct access, and served only to logged-in staff.
- Chat: rate limited, input capped, no secrets in the browser, and conversations kept for a set retention period then deleted.
- CSV export is protected against spreadsheet formula injection.
