/**
 * STAR Mall acceptance tests: real workflows through the browser, plus direct
 * POSTs that try to get around the interface (security must hold server-side).
 *
 * Run against a NON-PRODUCTION site with demo data seeded:
 *   wp starmall demo seed --password="$SM_TEST_PASSWORD" --yes
 *   SM_BASE_URL=http://localhost:8080 SM_TEST_PASSWORD=... node tests/acceptance.js
 * Optional: SM_WP_CLI="wp --path=/path/to/site" enables checks made directly
 * in the database (post statuses, roles, files on disk) and the expiry test.
 */
'use strict';

const { chromium } = require('playwright');
const { execSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const BASE = (process.env.SM_BASE_URL || 'http://localhost:8080').replace(/\/$/, '');
const PASS = process.env.SM_TEST_PASSWORD;
const WP = process.env.SM_WP_CLI || '';
if (!PASS) {
	console.error('Set SM_TEST_PASSWORD to the password used for `wp starmall demo seed`.');
	process.exit(2);
}
const STAMP = Date.now().toString(36);

const results = [];
async function test(name, fn) {
	try {
		await fn();
		results.push([true, name]);
		console.log('  ok    ' + name);
	} catch (e) {
		results.push([false, name, e.message]);
		console.log('  FAIL  ' + name + '\n        ' + e.message.split('\n')[0]);
	}
}
function assert(cond, msg) { if (!cond) { throw new Error(msg); } }
function wp(cmd) { return execSync(`${WP} ${cmd}`, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim(); }

async function login(browser, user) {
	const ctx = await browser.newContext();
	const page = await ctx.newPage();
	await page.goto(BASE + '/tenant-portal/');
	await page.fill('#user_login', user);
	await page.fill('#user_pass', PASS);
	await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
	return { ctx, page };
}
/** Nonce + action URL of the first app form on a page. */
async function formToken(page) {
	return page.evaluate(() => {
		const f = document.querySelector('form input[name="_sm_nonce"]').form;
		return { nonce: f.querySelector('[name="_sm_nonce"]').value, action: f.action };
	});
}
function local(offsetMin) {
	const d = new Date(Date.now() + offsetMin * 60000 + 60 * 60000); // Yaoundé = UTC+1
	return d.toISOString().slice(0, 16);
}
async function createPromotion(page, title, submit) {
	await page.goto(BASE + '/tenant-portal/promotion/');
	await page.selectOption('select[name="type_id"]', { index: 1 });
	await page.fill('input[name="title"]', title);
	await page.fill('textarea[name="excerpt"]', 'Test ' + title);
	await page.fill('input[name="start"]', local(-60));
	await page.fill('input[name="end"]', local(60 * 24 * 7));
	await Promise.all([page.waitForNavigation(), page.click(submit ? 'button[name="submit_review"]' : 'form.sm-form button[type="submit"]:not([name])')]);
	await page.goto(BASE + '/tenant-portal/promotions/');
	const href = await page.locator('a', { hasText: title }).first().getAttribute('href');
	const m = href && href.match(/promotion\/(\d+)/);
	assert(m, 'created promotion not found in the tenant list');
	return parseInt(m[1], 10);
}

(async () => {
	const browser = await chromium.launch();
	console.log('STAR Mall acceptance tests against ' + BASE + '\n');

	/* ------------------------------------------------------------- Visitor */
	console.log('Visitor');
	const vctx = await browser.newContext();
	const v = await vctx.newPage();

	await test('homepage shows the hero headline and both CTAs', async () => {
		await v.goto(BASE + '/');
		const h1 = (await v.textContent('h1')).toUpperCase();
		assert(h1.includes('BIEN PLUS QUE') && h1.includes('EXPÉRIENCE'), 'hero headline missing: ' + h1);
		assert(await v.locator('a.btn[href$="/stores/"]').count() >= 1, 'stores CTA missing');
		assert(await v.locator('a.btn[href*="/events/"]').count() >= 1, 'events CTA missing');
	});

	await test('English version at /en/ is served in English', async () => {
		await v.goto(BASE + '/en/');
		assert((await v.getAttribute('html', 'lang')).startsWith('en'), 'html lang is not en');
		assert((await v.textContent('h1')).toUpperCase().includes('MORE THAN SHOPPING'), 'English headline missing');
	});

	await test('directory: live search narrows the list', async () => {
		await v.goto(BASE + '/stores/');
		const all = await v.locator('[data-directory] [data-name]:visible').count();
		assert(all >= 11, 'expected the 11 stores, got ' + all);
		await v.fill('#directory-search', 'kayser');
		const shown = await v.locator('[data-directory] [data-name]:visible').count();
		assert(shown === 1, 'expected 1 match for "kayser", got ' + shown);
	});

	await test('directory: server-side search, category and A–Z filters', async () => {
		await v.goto(BASE + '/stores/?q=coffee');
		assert(await v.locator('[data-directory] [data-name="Censa Coffee"]').count() === 1, 'search by name failed');
		await v.goto(BASE + '/stores/category/electronics/');
		const names = await v.locator('[data-directory] [data-name]').evaluateAll(els => els.map(e => e.dataset.name));
		assert(names.includes('LG') && !names.includes('SPAR'), 'category filter wrong: ' + names.join(', '));
		await v.goto(BASE + '/stores/?letter=W');
		const w = await v.locator('[data-directory] [data-name]').evaluateAll(els => els.map(e => e.dataset.name));
		assert(w.length === 1 && w[0] === 'Waccao', 'letter filter wrong: ' + w.join(', '));
	});

	await test('store page: does not show an unverified in-mall location', async () => {
		await v.goto(BASE + '/stores/spar/');
		assert((await v.textContent('h1')).trim() === 'SPAR', 'store title wrong');
		assert((await v.textContent('.store-info')).includes('Demandez à l’accueil'), 'fallback location text missing');
	});

	await test('store enquiry: refused without consent, accepted with it', async () => {
		await v.goto(BASE + '/stores/spar/#contact');
		await v.fill('#eq-name', 'Test Visiteur');
		await v.fill('#eq-email', `visitor-${STAMP}@example.test`);
		await v.fill('#eq-message', 'Bonjour, test d’acceptation ' + STAMP);
		await v.evaluate(() => document.querySelector('.enquiry-form').setAttribute('novalidate', ''));
		await v.$eval('.enquiry-form input[name=consent]', el => { el.required = false; });
		await Promise.all([v.waitForNavigation(), v.click('.enquiry-form button[type=submit]')]);
		assert(await v.locator('#contact .field__error, #contact .notice--error').count() > 0, 'missing-consent error not shown');
		await v.check('.enquiry-form input[name=consent]');
		await v.fill('#eq-message', 'Bonjour, test d’acceptation ' + STAMP);
		await Promise.all([v.waitForNavigation(), v.click('.enquiry-form button[type=submit]')]);
		assert(await v.locator('#contact .notice--ok').count() === 1, 'enquiry confirmation not shown');
	});

	await test('newsletter: needs consent, then subscribes', async () => {
		await v.goto(BASE + '/#newsletter');
		await v.fill('#newsletter input[type=email]', `nl-${STAMP}@example.test`);
		await v.$eval('#newsletter input[name=consent]', el => { el.required = false; });
		await Promise.all([v.waitForNavigation(), v.click('#newsletter button[type=submit]')]);
		assert(await v.locator('#newsletter .field__error, #newsletter .notice--error').count() > 0, 'missing-consent error not shown');
		await v.fill('#newsletter input[type=email]', `nl-${STAMP}@example.test`);
		await v.check('#newsletter input[name=consent]');
		await Promise.all([v.waitForNavigation(), v.click('#newsletter button[type=submit]')]);
		assert(await v.locator('#newsletter .notice--ok').count() === 1, 'subscription confirmation not shown');
	});

	await test('demo mode: banner shown and pages are noindex', async () => {
		await v.goto(BASE + '/offers/');
		assert(await v.locator('.demo-bar').count() === 1, 'demo banner missing');
		assert((await v.getAttribute('meta[name=robots]', 'content') || '').includes('noindex'), 'demo pages must be noindex');
	});

	await test('SEO: robots.txt, sitemap, canonical, hreflang and Store schema', async () => {
		const robots = await (await v.request.get(BASE + '/robots.txt')).text();
		const demo = await v.locator('.demo-bar').count();
		if (demo) {
			assert(/Disallow: \/\s*$/m.test(robots), 'a demo site must disallow everything');
		} else {
			assert(/Disallow: \/tenant-portal\//.test(robots) && /Disallow: \/mall-management\//.test(robots), 'apps not disallowed');
			assert(/Sitemap:/.test(robots), 'sitemap not referenced');
		}
		assert((await v.request.get(BASE + '/wp-sitemap.xml')).ok(), 'sitemap missing');
		await v.goto(BASE + '/stores/maison-kayser/');
		assert(await v.locator('link[rel=canonical]').count() === 1, 'canonical missing');
		assert(await v.locator('link[rel=alternate][hreflang=en]').count() === 1, 'hreflang missing');
		const ld = await v.locator('script[type="application/ld+json"]').allTextContents();
		assert(ld.some(t => /"Restaurant"|"Store"|"CafeOrCoffeeShop"/.test(t)), 'store schema missing');
		assert(!ld.some(t => /openingHours/.test(t)), 'unconfirmed opening hours must not be in schema');
	});

	await test('analytics: nothing third-party loads before consent', async () => {
		const ctx = await browser.newContext();
		const p = await ctx.newPage();
		const third = [];
		p.on('request', r => { if (/googletagmanager|facebook\.net|google-analytics/.test(r.url())) { third.push(r.url()); } });
		await p.goto(BASE + '/');
		await p.waitForTimeout(500);
		assert(third.length === 0, 'tracker loaded before consent: ' + third[0]);
		if (await p.locator('[data-consent-bar]').count()) {
			assert(await p.locator('[data-consent-bar]').isVisible(), 'consent bar not shown');
			await p.click('[data-consent="denied"]');
			await p.reload();
			assert(!(await p.locator('[data-consent-bar]').isVisible()), 'refusal not remembered');
			assert(third.length === 0, 'tracker loaded after refusal');
		}
		await ctx.close();
	});

	await test('apps require login', async () => {
		const ctx = await browser.newContext();
		const p = await ctx.newPage();
		await p.goto(BASE + '/mall-management/tenants/');
		assert(await p.locator('#user_login').count() === 1, 'management reachable without login');
		await ctx.close();
	});

	/* ------------------------------------------------------- Registration */
	console.log('\nPublic registration');
	const appEmail = `applicant-${STAMP}@example.test`;
	await test('tenant application is recorded without creating an account', async () => {
		await v.goto(BASE + '/tenant-portal/#apply');
		await v.fill('#ap-business_name', 'Boutique Test ' + STAMP);
		await v.fill('#ap-contact_name', 'Demandeur Test');
		await v.fill('#ap-email', appEmail);
		await v.fill('#ap-phone', '+237 6 90 00 00 00');
		await v.selectOption('#ap-category', { index: 1 });
		await v.fill('#ap-description', 'Boutique de test créée par les tests d’acceptation.');
		await v.check('#apply input[name=consent]');
		await Promise.all([v.waitForNavigation(), v.click('#apply button[type=submit]')]);
		assert(await v.locator('#apply .notice--ok').count() === 1, 'application confirmation not shown');
		if (WP) {
			assert(wp(`user list --search=${appEmail} --field=ID`) === '', 'an account was created by public registration');
		}
	});

	await test('a forged role field in the application is ignored', async () => {
		const tok = await (async () => {
			await v.goto(BASE + '/tenant-portal/');
			return v.evaluate(() => Object.fromEntries(new FormData(document.querySelector('#apply form'))));
		})();
		const email = `forged-${STAMP}@example.test`;
		const res = await v.request.post(BASE + '/wp-admin/admin-post.php', {
			form: Object.assign({}, tok, { business_name: 'Forge ' + STAMP, contact_name: 'X', email, phone: '+237690000001', category_id: '0', description: 'Demande falsifiée envoyée par les tests.', consent: '1', role: 'administrator', user_role: 'sm_super_admin' }),
			maxRedirects: 0,
		});
		assert(res.status() < 400, 'application POST failed: ' + res.status());
		if (WP) {
			assert(wp(`user list --search=${email} --field=ID`) === '', 'forged application created an account');
		}
	});

	/* -------------------------------------------------------------- Tenant */
	console.log('\nTenant');
	const spar = await login(browser, 'demo-owner-spar');
	const kayser = await login(browser, 'demo-owner-kayser');
	let sparPromo = 0;
	let kayserPromo = 0;

	await test('tenant owner lands on the portal dashboard', async () => {
		assert(spar.page.url().includes('/tenant-portal/'), 'not redirected to the portal: ' + spar.page.url());
		assert((await spar.page.textContent('body')).includes('SPAR'), 'store name not on dashboard');
	});

	await test('tenant submits a promotion: pending, not public', async () => {
		sparPromo = await createPromotion(spar.page, 'Test SPAR ' + STAMP, true);
		await v.goto(BASE + '/offers/');
		assert(!(await v.textContent('main')).includes('Test SPAR ' + STAMP), 'pending promotion is public');
		const r = await v.request.get(BASE + '/?p=' + sparPromo);
		assert(r.status() === 404 || !(await r.text()).includes('Test SPAR ' + STAMP), 'pending promotion reachable by id');
		if (WP) { assert(wp(`post get ${sparPromo} --field=post_status`) === 'pending', 'status is not pending'); }
	});

	await test('cross-tenant: cannot open another store’s promotion', async () => {
		kayserPromo = await createPromotion(kayser.page, 'Test Kayser ' + STAMP, false);
		const r = await spar.page.goto(BASE + '/tenant-portal/promotion/' + kayserPromo + '/');
		const body = await spar.page.textContent('body');
		assert(r.status() === 403 || r.status() === 404 || !body.includes('Test Kayser ' + STAMP), 'other tenant’s promotion is readable');
	});

	await test('cross-tenant: forged POST cannot edit another store’s promotion', async () => {
		await spar.page.goto(BASE + '/tenant-portal/promotion/');
		const t = await formToken(spar.page);
		await spar.page.request.post(t.action, {
			form: { _sm_nonce: t.nonce, sm_do: 'promotion_save', id: String(kayserPromo), title: 'HACKED ' + STAMP, excerpt: 'x', type_id: '1', start: local(-10), end: local(100), submit_review: '1' },
		});
		await kayser.page.goto(BASE + '/tenant-portal/promotion/' + kayserPromo + '/');
		assert(!(await kayser.page.content()).includes('HACKED ' + STAMP), 'promotion of another store was modified');
		if (WP) { assert(!wp(`post get ${kayserPromo} --field=post_title`).includes('HACKED'), 'title changed in database'); }
	});

	await test('self-approval: tenant cannot use mall management actions', async () => {
		const r = await spar.page.goto(BASE + '/mall-management/promotion/' + sparPromo + '/');
		assert(!spar.page.url().includes('/mall-management/') || r.status() === 403, 'tenant reached management');
		await spar.page.goto(BASE + '/tenant-portal/');
		const t = await formToken(spar.page).catch(() => null);
		await spar.page.request.post(BASE + '/mall-management/promotion/' + sparPromo + '/', {
			form: { _sm_nonce: t ? t.nonce : '', sm_do: 'promotion_review', id: String(sparPromo), decision: 'approve' },
		});
		await v.goto(BASE + '/offers/');
		assert(!(await v.textContent('main')).includes('Test SPAR ' + STAMP), 'tenant approved its own promotion');
		if (WP) { assert(wp(`post get ${sparPromo} --field=post_status`) === 'pending', 'status changed'); }
	});

	await test('portal: unknown action is refused', async () => {
		await spar.page.goto(BASE + '/tenant-portal/promotion/');
		const t = await formToken(spar.page);
		await spar.page.request.post(t.action, { form: { _sm_nonce: t.nonce, sm_do: 'promotion_review', id: String(sparPromo), decision: 'approve' } });
		if (WP) { assert(wp(`post get ${sparPromo} --field=post_status`) === 'pending', 'management action ran from the portal'); }
	});

	await test('tenant is kept out of wp-admin', async () => {
		await spar.page.goto(BASE + '/wp-admin/');
		assert(!spar.page.url().includes('/wp-admin/') || !(await spar.page.locator('#wpadminbar, #adminmenu').count()), 'tenant reached wp-admin');
		const users = await spar.page.request.get(BASE + '/wp-json/wp/v2/users');
		assert(users.status() >= 400 || (await users.json()).length === 0, 'user list exposed');
	});

	await test('malicious upload: PHP disguised as an image is rejected', async () => {
		const f = path.join(os.tmpdir(), `shell-${STAMP}.jpg`);
		fs.writeFileSync(f, '<?php echo "pwned"; system($_GET["c"]); ?>');
		await spar.page.goto(BASE + '/tenant-portal/profile/');
		await spar.page.setInputFiles('input[name=logo]', f);
		await Promise.all([spar.page.waitForNavigation(), spar.page.locator('input[name=logo]').evaluate(el => el.form.requestSubmit())]);
		assert(await spar.page.locator('.sm-notice--error').count() === 1, 'upload not rejected');
		if (WP) {
			const found = wp(`eval 'echo count(glob(wp_upload_dir()["basedir"]."/*/*/shell-${STAMP}*")) + count(glob(wp_upload_dir()["basedir"]."/shell-${STAMP}*"));'`);
			assert(found === '0', 'file stored on disk');
		}
		fs.unlinkSync(f);
	});

	/* ---------------------------------------------------- Mall management */
	console.log('\nMall management');
	const mgr = await login(browser, 'demo-manager');

	await test('manager lands on mall management', async () => {
		assert(mgr.page.url().includes('/mall-management/'), 'not redirected to management: ' + mgr.page.url());
	});

	await test('manager approves the promotion; it goes live', async () => {
		await mgr.page.goto(BASE + '/mall-management/promotion/' + sparPromo + '/');
		await Promise.all([mgr.page.waitForNavigation(), mgr.page.click('button[name=decision][value=approve]')]);
		await v.goto(BASE + '/offers/');
		assert((await v.textContent('main')).includes('Test SPAR ' + STAMP), 'approved promotion not public');
	});

	await test('manager sees the application and can reject it with a reason', async () => {
		await mgr.page.goto(BASE + '/mall-management/applications/');
		assert((await mgr.page.textContent('main')).includes(appEmail), 'application not listed');
		const form = mgr.page.locator('form', { has: mgr.page.locator('input[name=sm_do][value=application_reject]') })
			.filter({ has: mgr.page.locator('input[name=id]') });
		const rows = await mgr.page.locator('input[name=sm_do][value=application_reject]').count();
		assert(rows > 0, 'no reject action');
		// Reject the application created above (find the card that holds its e-mail).
		const card = mgr.page.locator(':is(article,li,tr,div)', { hasText: appEmail }).filter({ has: mgr.page.locator('input[value=application_reject]') }).last();
		await card.locator('textarea[name=note]').fill('Test : demande refusée.');
		await Promise.all([mgr.page.waitForNavigation(), card.locator('form:has(input[value=application_reject]) button[type=submit]').click()]);
		assert(await mgr.page.locator('.sm-notice--error').count() === 0, 'rejection failed');
		assert(!(await mgr.page.textContent('main')).includes(appEmail) || /refus|reject/i.test(await mgr.page.textContent('main')), 'application still pending');
		void form;
	});

	await test('activity log records the approval', async () => {
		await mgr.page.goto(BASE + '/mall-management/activity/');
		assert(/promotion/i.test(await mgr.page.textContent('main')), 'no promotion entry in activity log');
	});

	await test('marketing manager cannot manage users or tenants', async () => {
		const mk = await login(browser, 'demo-marketing');
		const r = await mk.page.goto(BASE + '/mall-management/users/');
		const body = await mk.page.textContent('body');
		assert(r.status() === 403 || /accès|access/i.test(body) && !(await mk.page.locator('input[name=sm_do][value=staff_create]').count()), 'marketing reached user management');
		await mk.ctx.close();
	});

	if (WP) {
		await test('expiry: an ended promotion leaves the site automatically', async () => {
			wp(`post meta update ${sparPromo} _sm_end ${Math.floor(Date.now() / 1000) - 60}`);
			wp('starmall schedule');
			assert(wp(`post get ${sparPromo} --field=post_status`) === 'sm_expired', 'status not expired');
			await v.goto(BASE + '/offers/');
			assert(!(await v.textContent('main')).includes('Test SPAR ' + STAMP), 'expired promotion still listed');
		});
	}

	await browser.close();
	const failed = results.filter(r => !r[0]);
	console.log(`\n${results.length - failed.length}/${results.length} passed`);
	process.exit(failed.length ? 1 : 0);
})();
