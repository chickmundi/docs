---
name: chick-proposal
description: Chick's website-redesign proposal generator. Give it a client's website URL, the type of site (boutique en ligne / e-commerce, or site vitrine / d'entreprise) and the outputs wanted (PDF proposal, prospecting email, WhatsApp message); it audits the real site (screenshots, catalogue, Google Lighthouse speed), writes a tailored French proposal with a mockup in the client's colours, and delivers the files. Use whenever the user asks for a proposal, "proposition", audit + pitch, prospecting email or WhatsApp intro for a prospect's website.
---

# Chick proposal

Turns a prospect's website into a French sales kit for Chick (chickservice.com):

- a 13-page PDF proposal (cover, who we are, audit, 12 pluses, mockup of their future site, speed, online ordering, WhatsApp ordering, loyalty tools, management app, before/after, how it works, call to action);
- a first-contact email (`email.txt`) signed with Chick's details;
- a short WhatsApp intro message (`whatsapp.txt`).

Everything Chick-specific (agency name, email, website, signer, phone, reference client and its measured speed) lives in `chick.json`. If `signer_name` or `phone` still hold `[...]` placeholders, ask the user once for the values and save them there.

## Inputs to get from the user

Ask only for what's missing, with one AskUserQuestion when possible:

1. **URL** of the client's site (required).
2. **Type**: `ecommerce` (boutique en ligne: épicerie, magasin) or `vitrine` (site d'entreprise: restaurant, salon, service, organisme). Guess from the site if the user doesn't say.
3. **Outputs**: any of `pdf`, `email`, `whatsapp` (default: all three).

## Workflow

Paths: `SKILL=/home/user/docs/.claude/skills/chick-proposal`, output folder `OUT=/home/user/docs/propositions/<client-slug>` (git-ignored; the user's app can open files there).

1. **First run in a session**: `cd $SKILL && [ -d node_modules ] || npm install --no-audit --no-fund`.
2. **Network**: the session's proxy may block the client's host. If collection fails with a proxy refusal, call `get_environment`, then `update_environment` adding the exact hosts (the domain, its `www.` form, and any CDN the errors name, e.g. `cdn.shopify.com`). `collect.cjs` prints the blocked hosts; trackers (google, tiktok, shop.app…) don't need allowing.
3. **Collect**: `node $SKILL/scripts/collect.cjs <url> $OUT` (≈3–5 min with Lighthouse; add `--no-lighthouse` only if Lighthouse can't run). Then `python3 -I $SKILL/scripts/sheet.py $OUT` for a contact sheet of downloaded photos.
4. **Review the evidence** before writing anything:
   - read `$OUT/facts.json` (platform, catalogue stats, zero prices, missing descriptions, text_flags, lang/hreflang, title/meta, Lighthouse, server time, errors);
   - look at `img/old-desktop.jpg`, `old-mobile.jpg`, `old-product.jpg`, `old-shop.jpg`, `src-sheet.jpg`;
   - skim `raw/home.txt` and the page excerpts for: address, hours, phone, services (delivery, money transfer…), spelling errors, leftover demo text, empty pages, English-only strings.
   - Pick 2–3 colours from their logo/site for `brand` (dark, accent, accent2, sun, cream). Keep `dark` dark enough for white text and `cream` very light.
5. **Write `$OUT/content.json`** following `examples/content.example.json` (a full real example). Rules:
   - **French only**, short sentences, Québec usage (courriel, magasin, témoins), « guillemets », espace insécable before : ; ? ! is not needed.
   - **Real data only.** Every number in the audit, speed and table comes from `facts.json` or something you saw on their site. Mockup prices: use the real price from `sample_products` when there is one, otherwise `"price": null` (shows « Votre prix »). Never invent prices, reviews, customer counts or awards.
   - Audit: 8 issues, most damaging first, each with a concrete proof (number, quoted text). 5 « Ce que nous gardons » items: genuine strengths.
   - `audit.shot`: the screenshot that best shows the main problem, with `crop` `[x1,y1,x2,y2]` in the screenshot's pixels (screenshots are 2880×1800 at 2×). No customer names or phone numbers of private people in any image.
   - Mockup images: product photos with `"fit":"product"` (white background trimmed and squared), shop/shelf photos with `"fit":"photo"` (square crop; this is the default for tiles). Use their own photos only.
   - `plus.items`: exactly 12, stages 1–4 (Être trouvé, Choisir, Payer/Contacter, Revenir) and 5 (Votre équipe).
   - For `vitrine`: pages are `cover, about, audit, plus, mockup, speed, cards…, how, cta`. Write 1–3 `cards_pages` (each `{kick, h2_html, lead, cards:[{tag,title,text}] (4 or 6), optional table, optional image:{file|ref, caption}, cream:true|false}`) about what matters for that business: réservations, prise de rendez-vous, menu en ligne, formulaire de soumission, avis Google, fiche Google Business… In the mockup leave `products` with `price:null` or use services/plats as cards, set `cta_button` (e.g. « Réserver »), and adapt `about` (Chick's reference is a grocery store: say so honestly).
   - The speed page is dropped automatically if their site isn't slower than the reference (`speed.force: true` overrides). Pages can be reordered or removed with `"pages": [...]`.
   - `email.body`: 120–180 words, one compliment + 1–2 concrete findings + offer of a free demo, reply code = `cta.code`. The signature is added from `chick.json`. `whatsapp_msg`: 2–4 sentences, ends with a question.
6. **Build**: `node $SKILL/scripts/build.cjs $OUT`. It renders the mockup, the PDF through `presentation/tools/topdf.cjs` (must print **PDF safe**), `preview/sheet.png`, `email.txt` and `whatsapp.txt`.
7. **Check**: view `$OUT/preview/sheet.png`, then render any doubtful page bigger (`pdftoppm -r 80 -f N -l N`). Fix overflow (« pages running into the footer ») by shortening text, wrong crops, logo problems, then rebuild.
8. **Deliver**: SendUserFile the PDF; paste the email and WhatsApp texts in the reply (they're also in `$OUT`). Don't commit or push the client files.

## Design rules (from CLAUDE.md)

- PDFs only through `topdf.cjs`; it must print "PDF safe". No shadows, filters or see-through gradients in the templates (the iPhone viewer shows grey boxes).
- Reference screenshots in `assets/ref/` come from marchecheminduroy.com with names hidden; don't add images that show customer names, phone numbers or real sales figures.

## Files

- `scripts/collect.cjs` — Playwright + Lighthouse audit → `facts.json`, screenshots, photos.
- `scripts/sheet.py` — contact sheet of downloaded photos.
- `scripts/images.py` — image preparation (product trim/square, photo crop, logo, icon, screenshot crop).
- `scripts/build.cjs` — content.json + facts.json → mockup, PDF, preview, email, WhatsApp.
- `templates/proposal.css`, `templates/mock.css` — designs with `{{colour}}` tokens derived from `brand`.
- `assets/ref/` — reference screenshots (Chick features in service), `assets/fonts.css`.
- `chick.json` — Chick's details, `references` (shown on the « Qui sommes-nous » page: Marché Chemin-du-Roy and La Cuisine de Carole, screenshots in `assets/ref/`) and the speed metrics of the main reference (update when re-measured).
