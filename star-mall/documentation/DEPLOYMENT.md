# Deployment

## Status

**Preview deployed on 2026-12-08** at https://starmall.chickservice.com/
(Hostinger account u765655986, subdomain folder `public_html/starmall`, its own
database `u765655986_KLQbB`, WordPress in French). SSL is active (Let's Encrypt,
HTTPS redirect on), `star-mall-core` and `star-mall-theme` are active, permalinks
are `/%postname%/` and search engines are discouraged (`noindex`, robots.txt
`Disallow: /`). No demo content was seeded. Steps 8 (cron) and 9 (SMTP) below
are still to do.

The existing `chickservice.com` website must not be touched: everything below
happens in a separate subdomain with its own folder and its own database.

## Preview on a subdomain (Hostinger hPanel)

1. **Subdomain.** hPanel → Domaines → Sous-domaines → create `starmall` for
   `chickservice.com`, with its **own folder** (e.g. `public_html/starmall`),
   not the main site's folder.
2. **DNS.** If chickservice.com uses Hostinger's nameservers the record is
   created automatically. Otherwise add at the DNS provider:
   `starmall  A  <the hosting IP shown in hPanel>`.
   Check: `dig +short starmall.chickservice.com` must return that IP.
3. **SSL.** hPanel → Sécurité → SSL → install the free certificate on the
   subdomain. Check: `curl -I https://starmall.chickservice.com` returns a
   valid certificate.
4. **Database.** hPanel → Bases de données → create a new database and user
   for this site only, with a generated password. Do not reuse the main
   site's database.
5. **WordPress.** Install WordPress in the subdomain folder (hPanel
   auto-installer, choosing the subdomain and the new database, or upload
   WordPress manually and run the installer).
6. **Plugin and theme.** Upload `dist/star-mall-core.zip` then
   `dist/star-mall-theme.zip` and activate them (INSTALLATION.md, steps 2–3).
   Then: Réglages → Permaliens → "Titre de la publication" → Enregistrer.
7. **Keep the preview private.** Until the mall approves the content:
   Réglages → Lecture → "Demander aux moteurs de recherche de ne pas indexer
   ce site". The plugin then sends `noindex` and `robots.txt` blocks all.
8. **Cron.** hPanel → Avancé → Tâches Cron:
   `*/15 * * * * cd ~/public_html/starmall && php wp-cli.phar cron event run --due-now --quiet`
   (or `wget -q -O - https://starmall.chickservice.com/wp-cron.php` if WP-CLI
   is unavailable, without `DISABLE_WP_CRON`).
9. **E-mail.** Configure SMTP with an address on the mall's domain.

### Demo content on the preview

A preview may show example promotions and events so the mall can review the
design, but only in demo mode:

```bash
wp starmall demo seed --yes        # prints a random password once
```

Demo mode shows a banner on every page, prefixes every example with
**[DÉMO] / [DEMO]**, and sets `noindex`. Demo accounts use `@example.test`
addresses. Pass `--password` only on a private local copy; never use a known
or documented password on a reachable site.

Remove everything before launch:

```bash
wp starmall demo clean --yes
```

## Production launch checklist

- [ ] Final domain chosen and pointed; HTTPS valid; `siteurl` and `home` updated (`wp search-replace` from the preview URL).
- [ ] `wp starmall demo clean --yes` run; no `[DÉMO]` content left (`wp post list --meta_key=_sm_demo`).
- [ ] Homepage sample offer ("Exemple d’offre" in the new-store spotlight) turned off: `add_filter( 'smt_spotlight_sample', '__return_false' );` or a real offer published for the store.
- [ ] "Discourage search engines" unticked; `/robots.txt` lists the sitemap.
- [ ] Opening hours, address, phone confirmed by the mall; hours marked confirmed.
- [ ] Legal notice and privacy policy written and approved by the operator.
- [ ] Hero image: a real, authorised photograph, or the "illustration" label kept.
- [ ] Each store's logo uploaded only with the brand's authorisation.
- [ ] Mall staff accounts are named individuals with strong passwords; default `admin` user renamed or removed.
- [ ] SMTP tested: a test application reaches the notification address.
- [ ] Real cron configured; `wp cron event list` shows `sm_hourly` and `sm_daily`.
- [ ] Backups (files + database) scheduled and a restore tested.
- [ ] GA4 / Pixel IDs entered only if the mall wants them; consent banner tested.
- [ ] Google Search Console verified (meta tag field in settings) and sitemap submitted.
- [ ] Acceptance tests run against a staging copy (not production) and passing.
