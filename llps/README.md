# LLPS website (WordPress)

A custom WordPress build for **Labrecque Landscaping & Property Services** (Sherwood Park, AB), replacing the Wix site at llps.ca.

- Demo: https://demo.chickservice.com/ (search engines blocked while it is a demo)
- Theme: `wp-content/themes/llps` (classic PHP theme with `theme.json`, no page builder)
- Plugin: `wp-content/plugins/llps-core` (content types, quote form and leads, AI assistant, SEO/schema, redirects, WP-CLI)

Everything that matters for the business lives in the plugin. Switching themes later keeps the services, leads, FAQs, chatbot and redirects.

## Install on a fresh WordPress

```bash
# from the WordPress root
cp -r llps/wp-content/themes/llps wp-content/themes/
cp -r llps/wp-content/plugins/llps-core wp-content/plugins/
wp plugin activate llps-core
wp theme activate llps
wp llps seed            # services, FAQs, areas, pages, menus, reading + permalink settings
wp llps import-media    # downloads LLPS-owned photos from the old Wix site into the Media Library
wp llps kb-rebuild      # builds the AI assistant's knowledge index
wp rewrite flush
```

`wp llps seed` is safe to re-run. It updates by slug and does not duplicate content.
`wp llps import-media --include-unverified` also imports the two photos whose ownership is not yet confirmed (see open questions).

## Requirements
PHP 8.1+ (tested on 8.3), WordPress 6.5+ (tested on 6.9 locally and 7.2 on Hostinger). No other plugins needed. An SMTP plugin is recommended so lead emails are delivered reliably.

## AI assistant key
Put the key in `wp-config.php`, never in the theme or JS:

```php
define( 'LLPS_AI_API_KEY', 'sk-...' );
```

Then pick the provider and model in **LLPS › AI Assistant › Settings**. Without a key the assistant still works in "fallback" mode: it answers from the knowledge base and takes quote requests, but does not generate free-form replies.

## Docs
- [docs/audit.md](docs/audit.md): audit of llps.ca and the competitor scan
- [docs/architecture.md](docs/architecture.md): plan, structure and decisions
- [docs/content-and-redirects.md](docs/content-and-redirects.md): sitemap, content sources and the 301 map
- [docs/admin-guide.md](docs/admin-guide.md): how LLPS staff edit the site and handle leads
- [docs/chatbot.md](docs/chatbot.md): AI assistant guardrails and test suite
- [docs/launch-checklist.md](docs/launch-checklist.md): QA results, launch steps and open questions
