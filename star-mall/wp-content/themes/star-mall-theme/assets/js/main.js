/* STAR Mall — public behaviour. No dependencies. */
(function () {
	'use strict';

	var cfg = window.SMT || {};
	var doc = document;
	doc.documentElement.classList.add('js');

	/* ------------------------------------------------------ Reveal on scroll */
	var reveals = doc.querySelectorAll('[data-reveal]');
	if (reveals.length) {
		if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
				});
			}, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 });
			reveals.forEach(function (el) { io.observe(el); });
		} else {
			reveals.forEach(function (el) { el.classList.add('is-in'); });
		}
	}

	/* ---------------------------------------------------------------- Header */
	var header = doc.querySelector('[data-header]');
	var demoBar = doc.querySelector('.demo-bar');
	if (demoBar) {
		doc.documentElement.style.setProperty('--demo-h', demoBar.offsetHeight + 'px');
	}
	if (header) {
		doc.documentElement.style.setProperty('--header-h', header.offsetHeight + 'px');
		if (doc.body.classList.contains('has-hero')) {
			var onScroll = function () {
				header.classList.toggle('is-solid', window.scrollY > 40);
			};
			onScroll();
			window.addEventListener('scroll', onScroll, { passive: true });
		}
	}

	/* ------------------------------------------------------------ Mobile nav */
	var toggle = doc.querySelector('[data-nav-toggle]');
	var nav = doc.getElementById('site-nav');
	function setNav(open) {
		if (!toggle || !nav) { return; }
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		nav.classList.toggle('is-open', open);
		if (header) {
			header.classList.toggle('menu-open', open);
			doc.documentElement.style.setProperty('--header-h', header.getBoundingClientRect().bottom + 'px');
		}
		doc.body.style.overflow = open ? 'hidden' : '';
	}
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			setNav(toggle.getAttribute('aria-expanded') !== 'true');
		});
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
				setNav(false);
				toggle.focus();
			}
		});
		window.matchMedia('(min-width: 961px)').addEventListener('change', function (m) {
			if (m.matches) { setNav(false); }
		});
	}

	/* -------------------------------------------- First-party counters (no cookie) */
	function track(event, type, id) {
		if (!cfg.track || !event) { return; }
		var body = JSON.stringify({ event: event, type: type || '', id: parseInt(id, 10) || 0 });
		try {
			if (navigator.sendBeacon) {
				navigator.sendBeacon(cfg.track, new Blob([body], { type: 'application/json' }));
				return;
			}
		} catch (e) { /* fall through */ }
		fetch(cfg.track, { method: 'POST', body: body, headers: { 'Content-Type': 'application/json' }, keepalive: true, credentials: 'omit' }).catch(function () {});
	}
	doc.addEventListener('click', function (e) {
		var el = e.target.closest ? e.target.closest('[data-track]') : null;
		if (el) {
			track(el.getAttribute('data-track'), el.getAttribute('data-type'), el.getAttribute('data-id'));
			gtagEvent(el.getAttribute('data-track'));
		}
	});
	var view = doc.querySelector('[data-view]');
	if (view) {
		track('view', view.getAttribute('data-type'), view.getAttribute('data-id'));
	}

	/* ------------------------------------------------- Consent + GA4 / Pixel */
	var KEY = 'smt_consent';
	var trackingEl = doc.getElementById('smt-tracking');
	var tcfg = null;
	try { tcfg = trackingEl ? JSON.parse(trackingEl.textContent) : null; } catch (e) { tcfg = null; }
	var bar = doc.querySelector('[data-consent-bar]');
	var loaded = false;

	function readConsent() {
		try { return localStorage.getItem(KEY); } catch (e) { return null; }
	}
	function writeConsent(v) {
		try { localStorage.setItem(KEY, v); } catch (e) { /* private mode */ }
	}
	function gtagEvent(name) {
		if (loaded && typeof window.gtag === 'function' && name) {
			window.gtag('event', name);
		}
	}
	function loadVendors() {
		if (loaded || !tcfg) { return; }
		loaded = true;
		if (/^G-[A-Z0-9]+$/.test(tcfg.ga4 || '')) {
			var s = doc.createElement('script');
			s.async = true;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(tcfg.ga4);
			doc.head.appendChild(s);
			window.dataLayer = window.dataLayer || [];
			window.gtag = function () { window.dataLayer.push(arguments); };
			window.gtag('js', new Date());
			window.gtag('config', tcfg.ga4, { anonymize_ip: true });
		}
		if (/^\d+$/.test(tcfg.pixel || '')) {
			/* Standard Meta Pixel bootstrap, written out without the minified snippet. */
			var fbq = window.fbq = function () {
				fbq.callMethod ? fbq.callMethod.apply(fbq, arguments) : fbq.queue.push(arguments);
			};
			if (!window._fbq) { window._fbq = fbq; }
			fbq.push = fbq; fbq.loaded = true; fbq.version = '2.0'; fbq.queue = [];
			var p = doc.createElement('script');
			p.async = true;
			p.src = 'https://connect.facebook.net/en_US/fbevents.js';
			doc.head.appendChild(p);
			fbq('init', tcfg.pixel);
			fbq('track', 'PageView');
		}
	}
	function showBar(show) {
		if (bar) { bar.hidden = !show; }
	}
	if (tcfg) {
		var state = readConsent();
		if (!tcfg.required || state === 'granted') {
			loadVendors();
		} else if (state !== 'denied') {
			showBar(true);
		}
	}
	doc.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-consent]') : null;
		if (btn) {
			var v = btn.getAttribute('data-consent') === 'granted' ? 'granted' : 'denied';
			var was = readConsent();
			writeConsent(v);
			showBar(false);
			if (v === 'granted') {
				loadVendors();
			} else if (was === 'granted' && loaded) {
				/* Scripts already running cannot be unloaded: reload without them. */
				window.location.reload();
			}
			return;
		}
		if (e.target.closest && e.target.closest('[data-consent-open]')) {
			if (bar) {
				showBar(true);
				var first = bar.querySelector('button');
				if (first) { first.focus(); }
			}
		}
	});

	/* ------------------------------------------------- Directory live filter */
	var search = doc.getElementById('directory-search');
	var grid = doc.querySelector('[data-directory]');
	if (search && grid) {
		var tiles = Array.prototype.slice.call(grid.querySelectorAll('[data-name]'));
		var count = doc.querySelector('[data-results-count]');
		var empty = doc.querySelector('[data-directory-empty]');
		var norm = function (s) {
			return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
		};
		var apply = function () {
			var q = norm(search.value.trim());
			var shown = 0;
			tiles.forEach(function (t) {
				var hit = !q || norm(t.getAttribute('data-name') + ' ' + t.getAttribute('data-keywords')).indexOf(q) !== -1;
				t.hidden = !hit;
				if (hit) { shown++; }
			});
			if (count) {
				count.textContent = (count.getAttribute(shown === 1 ? 'data-one' : 'data-many') || '%d').replace('%d', shown);
			}
			if (empty) { empty.hidden = shown !== 0; }
		};
		search.addEventListener('input', apply);
		if (search.value) { apply(); }
	}
})();
