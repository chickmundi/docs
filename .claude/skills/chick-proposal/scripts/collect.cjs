#!/usr/bin/env node
// Collects real, measured facts about a client's website for a Chick proposal.
// Usage: node collect.cjs <url> <outdir> [--no-lighthouse]
// Writes <outdir>/facts.json, <outdir>/raw/*, <outdir>/img/old-*.jpg, <outdir>/src/* (logo + product photos).
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium, devices } = require('playwright');

const [, , rawUrl, outArg, ...flags] = process.argv;
if (!rawUrl || !outArg) { console.error('Usage: node collect.cjs <url> <outdir> [--no-lighthouse]'); process.exit(1); }
const START = new URL(/^https?:/.test(rawUrl) ? rawUrl : 'https://' + rawUrl);
const OUT = path.resolve(outArg);
for (const d of ['raw', 'img', 'src']) fs.mkdirSync(path.join(OUT, d), { recursive: true });
const PROXY = process.env.HTTPS_PROXY || process.env.https_proxy;
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const facts = { url: START.href, host: START.hostname.replace(/^www\./, ''), collected_at: new Date().toISOString().slice(0, 10), errors: [], blocked_hosts: [] };
const log = (...a) => console.log('[collect]', ...a);
const step = async (name, fn) => { try { await fn(); } catch (e) { facts.errors.push(`${name}: ${String(e.message || e).split('\n')[0]}`); log('FAILED', name, e.message); } };

const textOf = (html) => html
  .replace(/<(script|style|svg|noscript)[^>]*>[\s\S]*?<\/\1>/gi, ' ')
  .replace(/<[^>]+>/g, '\n').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&#0?39;|&rsquo;/g, '’').replace(/&quot;/g, '"')
  .split('\n').map(s => s.trim()).filter(Boolean).join('\n');

(async () => {
  const browser = await chromium.launch(PROXY ? { proxy: { server: PROXY } } : {});
  const ctxOpts = { ignoreHTTPSErrors: true, locale: 'fr-CA', userAgent: UA };
  const desk = await browser.newContext({ ...ctxOpts, viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
  const page = await desk.newPage();
  page.on('requestfailed', r => { const h = new URL(r.url()).hostname; if (!facts.blocked_hosts.includes(h) && /ERR_TUNNEL|ERR_PROXY|403/.test(r.failure()?.errorText || '')) facts.blocked_hosts.push(h); });
  let homeHtml = '';

  await step('home', async () => {
    const r = await page.goto(START.href, { waitUntil: 'load', timeout: 90000 });
    facts.home_status = r && r.status();
    facts.final_url = page.url();
    if (facts.home_status >= 400) throw new Error(`HTTP ${facts.home_status} (site may block robots: try again, or tell the user)`);
    await page.waitForTimeout(3000);
    homeHtml = await page.content();
    fs.writeFileSync(path.join(OUT, 'raw/home.html'), homeHtml);
    fs.writeFileSync(path.join(OUT, 'raw/home.txt'), textOf(homeHtml));
    await page.screenshot({ path: path.join(OUT, 'img/old-desktop.jpg'), quality: 82 });
    await page.screenshot({ path: path.join(OUT, 'img/old-desktop-full.jpg'), quality: 70, fullPage: true }).catch(() => {});
    facts.links = await page.evaluate(() => [...new Set([...document.querySelectorAll('a[href]')].map(a => a.href.split('#')[0]))]);
    facts.logo = await page.evaluate(() => {
      const c = [...document.querySelectorAll('img')].filter(i => /logo/i.test(i.className + ' ' + i.alt + ' ' + i.src + ' ' + (i.closest('[class*=logo]') ? 'logo' : '')));
      const i = c.find(x => x.closest('header')) || c[0];
      return i ? (i.currentSrc || i.src) : null;
    });
    facts.visible_cookie_banner = await page.evaluate(() => {
      const el = [...document.querySelectorAll('body *')].find(e => { const s = getComputedStyle(e); return (s.position === 'fixed' || s.position === 'sticky') && /cookie|témoin|privacy|confidentialit|consent/i.test(e.innerText || '') && e.offsetHeight > 40; });
      return el ? (el.innerText || '').slice(0, 300) : null;
    });
  });

  await step('home-mobile', async () => {
    const mob = await browser.newContext({ ...devices['iPhone 13'], ignoreHTTPSErrors: true, locale: 'fr-CA' });
    const m = await mob.newPage();
    await m.goto(START.href, { waitUntil: 'load', timeout: 90000 }); await m.waitForTimeout(2500);
    await m.screenshot({ path: path.join(OUT, 'img/old-mobile.jpg'), quality: 82 });
    await mob.close();
  });

  // ---- page facts from HTML
  const h = homeHtml;
  const meta = (n) => (h.match(new RegExp(`<meta[^>]+name=["']${n}["'][^>]*content=["']([^"']*)`, 'i')) || [])[1] || null;
  facts.title = ((h.match(/<title[^>]*>([\s\S]*?)<\/title>/i) || [])[1] || '').trim().replace(/\s+/g, ' ');
  facts.meta_description = meta('description');
  facts.robots = meta('robots');
  facts.html_lang = (h.match(/<html[^>]*\blang=["']([^"']+)/i) || [])[1] || null;
  facts.hreflang = [...new Set([...h.matchAll(/hreflang=["']([^"']+)/gi)].map(m => m[1]))];
  const gen = [...h.matchAll(/name=["']generator["'][^>]*content=["']([^"']+)/gi)].map(m => m[1]);
  facts.platform = /cdn\.shopify|Shopify\.theme|myshopify/i.test(h) ? 'Shopify'
    : /wp-content|wp-includes/i.test(h) ? (/woocommerce/i.test(h) ? 'WordPress + WooCommerce' : 'WordPress')
    : /wix\.com|_wixCIDX/i.test(h) ? 'Wix' : /squarespace/i.test(h) ? 'Squarespace' : /webflow/i.test(h) ? 'Webflow' : (gen[0] || 'inconnue');
  facts.generator = gen;
  facts.wp_plugins = [...new Set([...h.matchAll(/wp-content\/(?:plugins|themes)\/([a-z0-9_-]+)/gi)].map(m => m[1]))];
  facts.trackers = [...new Set((h.match(/\bG-[A-Z0-9]{8,}|GTM-[A-Z0-9]+|UA-\d{4,}-\d+|fbq\(|adsbygoogle|tiktok|hotjar|clarity\.ms/g) || []))];
  facts.consent_tools = [...new Set((h.match(/complianz|cookieyes|cookie-law-info|borlabs|cmplz|onetrust|cookiebot|axeptio|termly|iubenda/gi) || []).map(s => s.toLowerCase()))];
  const ht = textOf(h);
  const flagsFound = [];
  for (const [re, label] of [[/lorem ipsum/i, 'Texte « Lorem ipsum » visible'], [/Translation missing/i, 'Texte « Translation missing » visible'], [/friendly-url-autogeneration-failed/i, 'Adresses « friendly-url-autogeneration-failed »'],
    [/\b(Shop Now|Read More|Add to cart|Log In|Showing \d|Customer Reviews|Know More|Quick Links|Sale!|Out of stock)\b/, 'Textes en anglais sur un site en français'], [/websitedemos\.net|demo\.(?:astra|kadence)/i, 'Lien vers un site de démonstration du thème'],
    [/Connexion requise pour voir le prix|Login to see price|log in to see prices/i, 'Prix cachés aux visiteurs (connexion requise)'], [/contactez[- ]nous pour (?:avoir )?(?:les )?(?:infos? )?(?:des )?prix/i, 'Prix sur demande seulement']]) {
    const m = (h + ' ' + JSON.stringify(facts.links)).match(re); if (m) flagsFound.push({ label, sample: m[0] });
  }
  facts.text_flags = flagsFound;
  facts.home_text_excerpt = ht.slice(0, 6000);

  // ---- catalogue
  const req = desk.request;
  const getJson = async (u) => { const r = await req.get(u, { timeout: 45000, headers: { 'User-Agent': UA } }); if (!r.ok()) throw new Error(`${r.status()} ${u}`); return { json: await r.json(), headers: r.headers() }; };
  const products = [];
  await step('catalogue', async () => {
    const base = new URL(facts.final_url || START.href).origin;
    if (/WooCommerce/.test(facts.platform) || facts.wp_plugins.includes('woocommerce')) {
      let pg = 1, total = null;
      while (pg <= 30) {
        const { json, headers } = await getJson(`${base}/wp-json/wc/store/v1/products?per_page=100&page=${pg}`);
        total = +headers['x-wp-total'] || total; products.push(...json.map(p => ({
          name: p.name, url: p.permalink, price: p.prices && p.prices.price ? +p.prices.price / 10 ** (p.prices.currency_minor_unit || 2) : 0,
          image: p.images && p.images[0] ? p.images[0].src : null, desc: (p.short_description || p.description || '').replace(/<[^>]+>/g, '').trim(),
          categories: (p.categories || []).map(c => c.name), in_stock: p.is_in_stock })));
        if (json.length < 100) break; pg++;
      }
      facts.catalogue_source = 'WooCommerce Store API'; facts.catalogue_total_header = total;
      await step('categories', async () => { const { json } = await getJson(`${base}/wp-json/wc/store/v1/products/categories?per_page=100`); facts.categories = json.map(c => ({ name: c.name, count: c.count })); });
    } else if (facts.platform === 'Shopify') {
      for (let pg = 1; pg <= 20; pg++) {
        const { json } = await getJson(`${base}/products.json?limit=250&page=${pg}`);
        products.push(...json.products.map(p => ({ name: p.title, url: `${base}/products/${p.handle}`, price: +(p.variants[0] || {}).price || 0,
          image: p.images[0] ? p.images[0].src : null, desc: (p.body_html || '').replace(/<[^>]+>/g, '').trim(), categories: [p.product_type].filter(Boolean),
          in_stock: p.variants.some(v => v.available) })));
        if (json.products.length < 250) break;
      }
      facts.catalogue_source = 'Shopify products.json';
      await step('collections', async () => { const { json } = await getJson(`${base}/collections.json?limit=250`); facts.categories = json.collections.map(c => ({ name: c.title, count: c.products_count })); });
    }
  });
  if (products.length) {
    facts.catalogue = {
      count: products.length,
      zero_price: products.filter(p => !p.price).length,
      no_image: products.filter(p => !p.image).length,
      no_description: products.filter(p => p.desc.length < 20).length,
      in_stock: products.filter(p => p.in_stock).length,
      bad_urls: products.filter(p => /friendly-url|autogeneration|-copy\b/i.test(p.url)).length,
    };
    const withImg = products.filter(p => p.image);
    facts.sample_products = [...withImg.filter(p => p.price > 0), ...withImg.filter(p => !p.price)].slice(0, 40)
      .map((p, i) => ({ id: `p${String(i + 1).padStart(2, '0')}`, name: p.name.replace(/&#8211;/g, '–').replace(/&#8217;/g, '’').replace(/&amp;/g, '&'), price: p.price || null, categories: p.categories, image: p.image, url: p.url }));
    fs.writeFileSync(path.join(OUT, 'raw/products.json'), JSON.stringify(products, null, 1));
  }

  // ---- shop, product, contact, about pages
  const links = facts.links || [];
  const pick = (res) => links.find(u => res.some(re => re.test(u)) && u.startsWith(new URL(facts.final_url || START.href).origin));
  const pages = {
    shop: pick([/\/(boutique|shop|magasin|produits)\/?$/i, /\/collections\/all\/?$/i, /\/collections\/[^/]+\/?$/i]) || (facts.platform === 'Shopify' ? new URL('/collections/all', START).href : null),
    product: (products[0] && products[0].url) || pick([/\/(produit|product|products)\/[^/]+/i]),
    contact: pick([/contact/i, /nous-joindre|joindre/i]),
    about: pick([/a-propos|about|qui-sommes|notre-histoire|propos/i]),
    cart: /WooCommerce/.test(facts.platform) ? pick([/\/(panier|cart)\/?$/i]) || new URL('/cart/', START).href : facts.platform === 'Shopify' ? new URL('/cart', START).href : null,
  };
  facts.pages = {};
  for (const [name, u] of Object.entries(pages)) {
    if (!u) continue;
    await step(`page:${name}`, async () => {
      const t0 = Date.now(); const r = await page.goto(u, { waitUntil: 'load', timeout: 90000 }); const ms = Date.now() - t0;
      await page.waitForTimeout(1500); const html = await page.content();
      fs.writeFileSync(path.join(OUT, `raw/${name}.html`), html);
      await page.screenshot({ path: path.join(OUT, `img/old-${name}.jpg`), quality: 82 });
      const info = { url: u, status: r && r.status(), load_ms: ms, text_excerpt: textOf(html).slice(0, name === 'about' || name === 'contact' ? 5000 : 1500) };
      if (name === 'product') {
        info.visible_add_to_cart = await page.locator('button.single_add_to_cart_button, form[action*="/cart/add"] button[type=submit], button[name=add], .add_to_cart_button').filter({ visible: true }).count();
        info.visible_price = await page.locator('.price, .product__price, [class*=price]').filter({ visible: true }).first().innerText().catch(() => null);
      }
      if (name === 'shop') { const mob = await browser.newContext({ ...devices['iPhone 13'], ignoreHTTPSErrors: true, locale: 'fr-CA' }); const m = await mob.newPage(); await m.goto(u, { waitUntil: 'load', timeout: 90000 }); await m.waitForTimeout(2000); await m.screenshot({ path: path.join(OUT, 'img/old-mobile-shop.jpg'), quality: 82 }); await mob.close(); }
      facts.pages[name] = info;
    });
  }

  // ---- downloads (logo + product photos) for the mockup
  await step('downloads', async () => {
    // ask for a good size: Shopify (width param) and WordPress (-300x300 thumbnails) serve smaller copies by default
    const big = (u) => { try { const x = new URL(u.startsWith('//') ? 'https:' + u : u, START);
      if (/\/cdn\/shop\/|cdn\.shopify\.com/.test(x.href)) { x.searchParams.delete('height'); x.searchParams.delete('crop'); x.searchParams.set('width', '1600'); }
      x.pathname = x.pathname.replace(/-\d{2,4}x\d{2,4}(\.\w+)$/, '$1'); return x.href; } catch { return u; } };
    const dl0 = async (u, file) => { const r = await req.get(u.startsWith('//') ? 'https:' + u : u, { timeout: 45000, headers: { 'User-Agent': UA } }); if (!r.ok()) throw new Error(`${r.status()} ${u}`); fs.writeFileSync(path.join(OUT, 'src', file), await r.body()); return file; };
    const dl = (u, file) => dl0(big(u), file).catch(() => dl0(u, file));
    if (facts.logo) facts.logo_file = await dl(facts.logo, 'logo' + (path.extname(new URL(facts.logo, START).pathname) || '.img')).catch(e => { facts.errors.push('logo: ' + e.message); return null; });
    for (const p of (facts.sample_products || []).slice(0, 24)) {
      p.file = await dl(p.image, p.id + (path.extname(new URL(p.image, START).pathname) || '.jpg')).catch(() => null);
    }
    const imgs = await (async () => { await page.goto(facts.final_url || START.href, { waitUntil: 'load', timeout: 90000 }); await page.waitForTimeout(1500);
      return page.evaluate(() => [...document.querySelectorAll('img')].filter(i => i.naturalWidth >= 600).map(i => ({ src: i.currentSrc || i.src, w: i.naturalWidth, h: i.naturalHeight, alt: i.alt })).slice(0, 12)); })();
    facts.site_photos = [];
    const seenP = new Set();
    for (const [i, im] of imgs.filter(m => { const k = new URL(m.src).pathname; if (seenP.has(k) || /icon/i.test(m.alt)) return false; seenP.add(k); return true; }).entries()) { const f = await dl(im.src, `site${i + 1}${path.extname(new URL(im.src).pathname) || '.jpg'}`).catch(() => null); if (f) facts.site_photos.push({ file: f, w: im.w, h: im.h, alt: im.alt }); }
  });
  await browser.close();

  // ---- server response time
  await step('server-time', async () => {
    const target = (facts.pages.cart || facts.pages.shop || {}).url || START.href; const times = [];
    for (let i = 0; i < 3; i++) times.push(+execFileSync('curl', ['-s', '-o', '/dev/null', '-A', UA, '-H', 'Accept: text/html', '--max-time', '60', '-w', '%{time_starttransfer}', target]).toString());
    facts.server_time = { url: target, seconds: times, avg: +(times.reduce((a, b) => a + b, 0) / times.length).toFixed(2) };
  });

  // ---- Lighthouse
  if (!flags.includes('--no-lighthouse')) {
    const lh = path.join(__dirname, '..', 'node_modules', '.bin', 'lighthouse');
    const run = (u, file, desktop) => {
      const args = [u, '--quiet', '--output=json', `--output-path=${path.join(OUT, 'raw', file)}`, '--only-categories=performance,seo,accessibility,best-practices',
        '--chrome-flags=--headless=new --no-sandbox --ignore-certificate-errors' + (PROXY ? ` --proxy-server=${PROXY}` : '')];
      if (desktop) args.push('--preset=desktop');
      execFileSync(lh, args, { stdio: 'ignore', timeout: 240000 });
      const d = JSON.parse(fs.readFileSync(path.join(OUT, 'raw', file))); const a = d.audits; const items = a['network-requests'].details.items;
      return { url: u, scores: Object.fromEntries(Object.entries(d.categories).map(([k, v]) => [k, Math.round((v.score || 0) * 100)])),
        lcp_s: +(a['largest-contentful-paint'].numericValue / 1000).toFixed(1), total_kb: Math.round(a['total-byte-weight'].numericValue / 1024), requests: items.length,
        heaviest: items.sort((x, y) => (y.transferSize || 0) - (x.transferSize || 0)).slice(0, 6).map(r => ({ kb: Math.round((r.transferSize || 0) / 1024), url: r.url.slice(0, 140) })) };
    };
    facts.lighthouse = {};
    if (!fs.existsSync(lh)) facts.errors.push('lighthouse: not installed (run npm install in the skill folder)');
    else {
      await step('lh-home-mobile', async () => { facts.lighthouse.home_mobile = run(START.href, 'lh-home-m.json', false); });
      await step('lh-home-desktop', async () => { facts.lighthouse.home_desktop = run(START.href, 'lh-home-d.json', true); });
      if (facts.pages.shop) await step('lh-shop-mobile', async () => { facts.lighthouse.shop_mobile = run(facts.pages.shop.url, 'lh-shop-m.json', false); });
    }
  }

  fs.writeFileSync(path.join(OUT, 'facts.json'), JSON.stringify(facts, null, 1));
  log('done →', path.join(OUT, 'facts.json'));
  log('platform:', facts.platform, '| products:', facts.catalogue ? facts.catalogue.count : 'n/a', '| errors:', facts.errors.length, '| blocked hosts:', facts.blocked_hosts.join(', ') || 'none');
})().catch(e => { console.error(e); fs.writeFileSync(path.join(OUT, 'facts.json'), JSON.stringify(facts, null, 1)); process.exit(1); });
