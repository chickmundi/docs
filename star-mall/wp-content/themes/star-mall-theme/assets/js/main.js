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

/* ------------------------------------------------ Store order / booking form */
(function () {
	'use strict';
	var form = document.querySelector('[data-request-form]');
	if (!form) { return; }
	var product = form.querySelector('[data-request-product]');
	var subject = form.querySelector('[data-request-subject]');

	function current() {
		var r = form.querySelector('input[name="type"]:checked') || form.querySelector('input[name="type"]');
		return r ? r.value : 'contact';
	}
	function sync() {
		var t = current();
		form.setAttribute('data-mode', t);
		form.querySelectorAll('[data-for]').forEach(function (el) {
			var on = el.getAttribute('data-for').split(' ').indexOf(t) !== -1;
			el.hidden = !on;
			el.querySelectorAll('input, select, textarea').forEach(function (i) { i.disabled = !on; });
		});
		var msg = form.querySelector('#rq-message');
		if (msg) { msg.required = t === 'contact'; }
		if (subject && product) {
			subject.value = t === 'order' && product.selectedIndex > 0 ? product.options[product.selectedIndex].text : '';
		}
	}
	form.addEventListener('change', sync);
	sync();

	function setType(t) {
		var r = form.querySelector('input[name="type"][value="' + t + '"]');
		if (r) { r.checked = true; }
		sync();
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-request]');
		if (!a) { return; }
		e.preventDefault();
		setType(a.getAttribute('data-request'));
		if (product && a.getAttribute('data-product')) {
			product.value = a.getAttribute('data-product');
			sync();
		}
		var target = document.getElementById('reserve');
		if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		var first = form.querySelector(a.getAttribute('data-product') ? '#rq-qty' : 'select:not([disabled]), input:not([type=hidden]):not([type=radio]):not([disabled])');
		if (first) { setTimeout(function () { first.focus({ preventScroll: true }); }, 450); }
	});
})();

/* --------------------------------------------------------------- Assistant */
(function () {
	'use strict';
	var root = document.querySelector('[data-chat]');
	if (!root) { return; }
	var panel = root.querySelector('.chat__panel');
	var log = root.querySelector('[data-chat-log]');
	var form = root.querySelector('[data-chat-form]');
	var input = form.querySelector('input');
	var suggest = root.querySelector('[data-chat-suggest]');
	var fab = root.querySelector('.chat__fab');
	var endpoint = root.getAttribute('data-endpoint');
	var store = root.getAttribute('data-store') || '';
	var lang = root.getAttribute('data-lang') || 'fr';
	var KEY = 'smt_chat_' + (store || 'mall');
	var history = [];
	var busy = false;

	try { history = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { history = []; }
	function save() { try { sessionStorage.setItem(KEY, JSON.stringify(history.slice(-20))); } catch (e) { /* private mode */ } }

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}
	function format(text) {
		var html = esc(text)
			.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
			.replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g, function (u) {
				var same = u.indexOf(location.origin) === 0;
				return '<a href="' + u + '"' + (same ? '' : ' target="_blank" rel="noopener"') + '>' + (same ? u.replace(location.origin, '') || '/' : u) + '</a>';
			});
		return html.split(/\n{2,}/).map(function (p) { return '<p>' + p.replace(/\n/g, '<br>') + '</p>'; }).join('');
	}
	function add(role, text, links) {
		var div = document.createElement('div');
		div.className = 'chat__msg chat__msg--' + (role === 'user' ? 'user' : 'bot');
		div.innerHTML = format(text);
		if (links && links.length) {
			var row = document.createElement('div');
			row.className = 'chat__links';
			links.forEach(function (l) {
				var a = document.createElement('a');
				a.href = l.url;
				a.textContent = l.label;
				if (l.url.indexOf(location.origin) !== 0) { a.target = '_blank'; a.rel = 'noopener'; }
				row.appendChild(a);
			});
			div.appendChild(row);
		}
		log.appendChild(div);
		log.scrollTop = log.scrollHeight;
		return div;
	}
	function setSuggestions(list) {
		if (!list || !list.length) { return; }
		suggest.innerHTML = '';
		list.slice(0, 4).forEach(function (q) {
			var b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('data-chat-q', q);
			b.textContent = q;
			suggest.appendChild(b);
		});
	}
	history.forEach(function (m) { add(m.role, m.content, m.links); });

	function open(state) {
		var show = typeof state === 'boolean' ? state : panel.hidden;
		panel.hidden = !show;
		root.classList.toggle('is-open', show);
		fab.setAttribute('aria-expanded', show ? 'true' : 'false');
		if (show) { setTimeout(function () { input.focus(); }, 60); log.scrollTop = log.scrollHeight; }
	}

	function send(text) {
		text = (text || '').trim();
		if (!text || busy) { return; }
		busy = true;
		add('user', text);
		history.push({ role: 'user', content: text });
		save();
		input.value = '';
		var typing = add('bot', '…');
		typing.classList.add('is-typing');
		typing.innerHTML = '<span class="chat__typing"><i></i><i></i><i></i></span>';
		fetch(endpoint, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'omit',
			body: JSON.stringify({
				store: store,
				lang: lang,
				messages: history.slice(-12).map(function (m) { return { role: m.role, content: m.content }; })
			})
		}).then(function (r) { return r.json(); }).then(function (d) {
			typing.remove();
			var reply = d && d.reply ? d.reply : (lang === 'en' ? 'Sorry, I could not answer. Please try again.' : 'Désolé, je n’ai pas pu répondre. Réessayez.');
			add('bot', reply, d && d.links);
			history.push({ role: 'assistant', content: reply, links: d && d.links });
			save();
			setSuggestions(d && d.suggestions);
		}).catch(function () {
			typing.remove();
			add('bot', lang === 'en' ? 'Connection problem. Please try again.' : 'Problème de connexion. Réessayez.');
		}).then(function () { busy = false; });
	}

	root.addEventListener('click', function (e) {
		if (e.target.closest('[data-chat-toggle]')) { open(); }
	});
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-chat-q], [data-chat-open]');
		if (!b || (root.contains(b) && !b.hasAttribute('data-chat-q'))) { return; }
		e.preventDefault();
		open(true);
		if (b.getAttribute('data-chat-q')) { send(b.getAttribute('data-chat-q')); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !panel.hidden) { open(false); fab.focus(); }
	});
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		send(input.value);
	});
})();

/* ------------------------------------------------------------ Leasing wizard */
(function () {
	'use strict';
	var form = document.querySelector('[data-wizard]');
	if (!form) { return; }
	var en = (document.documentElement.lang || '').indexOf('en') === 0;
	var steps = [].slice.call(form.querySelectorAll('.wizard__step'));
	var navBtns = [].slice.call(form.querySelectorAll('[data-goto]'));
	var bar = form.querySelector('.wizard__bar span');
	var prev = form.querySelector('[data-prev]');
	var next = form.querySelector('[data-next]');
	var submit = form.querySelector('[data-submit]');
	var count = form.querySelector('[data-count]');
	var current = 1;
	var reached = 1;
	form.classList.add('is-enhanced');

	function stepValid(n, report) {
		var step = steps[n - 1];
		var ok = true;
		var seen = {};
		step.querySelectorAll('input[required], textarea[required], select[required]').forEach(function (el) {
			if (el.type === 'radio') {
				if (seen[el.name]) { return; }
				seen[el.name] = true;
				if (!step.querySelector('input[name="' + el.name + '"]:checked')) {
					ok = false;
					if (report) { flag(el.closest('.tiles, .segmented, .budget, .field') || el, en ? 'Please choose an option.' : 'Choisissez une option.'); }
				}
				return;
			}
			if (el.type === 'checkbox') {
				if (!el.checked) { ok = false; if (report) { flag(el.closest('label'), en ? 'Required.' : 'Obligatoire.'); } }
				return;
			}
			if (!el.value.trim() || (el.minLength > 0 && el.value.trim().length < el.minLength)) {
				ok = false;
				if (report) { flag(el, en ? 'Required.' : 'Champ à compléter.'); }
			}
		});
		if (n === 1) {
			var act = form.querySelector('#ls-activity');
			if (act && act.value.trim().length < 10) { ok = false; if (report) { flag(act, en ? 'A few more words, please.' : 'Quelques mots de plus, s’il vous plaît.'); } }
		}
		if (n === 4) {
			var em = form.querySelector('#ls-email'), ph = form.querySelector('#ls-phone');
			if (!em.value.trim() && !ph.value.trim()) { ok = false; if (report) { flag(ph, en ? 'Leave a phone number or an email.' : 'Laissez un téléphone ou un e-mail.'); } }
		}
		return ok;
	}
	function flag(el, msg) {
		var group = el.classList && (el.classList.contains('tiles') || el.classList.contains('segmented') || el.classList.contains('budget'));
		var host = group ? el.parentElement : (el.closest('.field') || el.closest('label') || el.parentElement);
		if (!host || host.querySelector(':scope > .wizard__err') || (group && el.nextElementSibling && el.nextElementSibling.classList.contains('wizard__err'))) { return; }
		var p = document.createElement('p');
		p.className = 'field__error wizard__err';
		p.textContent = msg;
		if (group) { el.insertAdjacentElement('afterend', p); } else if (host.tagName === 'LABEL') { host.insertAdjacentElement('afterend', p); } else { host.appendChild(p); }
	}
	function clearFlags() { form.querySelectorAll('.wizard__err').forEach(function (e) { e.remove(); }); }

	function show(n, focus) {
		current = Math.max(1, Math.min(steps.length, n));
		reached = Math.max(reached, current);
		steps.forEach(function (s, i) { s.classList.toggle('is-current', i + 1 === current); });
		navBtns.forEach(function (b, i) {
			var li = b.parentElement;
			li.classList.toggle('is-current', i + 1 === current);
			li.classList.toggle('is-done', i + 1 < current || (i + 1 <= reached && stepValid(i + 1, false) && i + 1 !== current));
			b.setAttribute('aria-current', i + 1 === current ? 'step' : 'false');
		});
		bar.style.width = ((current - 1) / (steps.length - 1) * 100) + '%';
		prev.hidden = current === 1;
		next.hidden = current === steps.length;
		submit.hidden = current !== steps.length;
		count.textContent = (en ? 'Step ' : 'Étape ') + current + ' / ' + steps.length;
		if (focus) {
			form.scrollIntoView({ behavior: 'smooth', block: 'start' });
			var f = steps[current - 1].querySelector('input:not([type=hidden]), textarea');
			if (f) { setTimeout(function () { f.focus({ preventScroll: true }); }, 350); }
		}
	}
	next.addEventListener('click', function () {
		clearFlags();
		if (stepValid(current, true)) { show(current + 1, true); }
	});
	prev.addEventListener('click', function () { clearFlags(); show(current - 1, true); });
	navBtns.forEach(function (b, i) {
		b.addEventListener('click', function () {
			clearFlags();
			var target = i + 1;
			for (var s = 1; s < target; s++) { if (!stepValid(s, false)) { target = s; stepValid(s, true); break; } }
			show(target, true);
		});
	});
	form.addEventListener('submit', function (e) {
		clearFlags();
		for (var s = 1; s <= steps.length; s++) {
			if (!stepValid(s, true)) { e.preventDefault(); show(s, true); return; }
		}
	});

	/* Live summary + visibility meter */
	var $ = function (sel) { return document.querySelector(sel); };
	var levels = en ? ['Discreet', 'Good', 'Strong', 'Very strong', 'Maximum'] : ['Discrète', 'Bonne', 'Forte', 'Très forte', 'Maximale'];
	function labelOf(name) {
		var el = form.querySelector('input[name="' + name + '"]:checked');
		if (!el) { return ''; }
		var l = el.closest('label');
		var s = l.querySelector('strong') || l.querySelector('span');
		return s ? s.textContent.trim() : '';
	}
	function sync() {
		var brand = form.querySelector('[name=brand]').value.trim();
		$('[data-sum-brand]').textContent = brand || (en ? 'Your brand' : 'Votre enseigne');
		$('[data-sum-business]').textContent = labelOf('business') || '—';
		var unit = form.querySelector('input[name=unit]:checked');
		$('[data-sum-unit]').textContent = unit ? labelOf('unit') + ' · ' + unit.getAttribute('data-m2') + ' m²' : '—';
		$('[data-sum-level]').textContent = labelOf('level') || '—';
		var op = form.querySelector('[name=opening]').value;
		var m = /^(\d{4})-(\d{2})$/.exec(op);
		$('[data-sum-opening]').textContent = m ? new Date(+m[1], +m[2] - 1, 1).toLocaleDateString(en ? 'en-GB' : 'fr-FR', { month: 'long', year: 'numeric' }) : '—';
		$('[data-sum-duration]').textContent = labelOf('duration') || '—';
		$('[data-sum-budget]').textContent = labelOf('budget') || '—';
		var plan = $('[data-sum-plan]');
		if (unit) {
			var m2 = +unit.getAttribute('data-m2');
			var side = Math.sqrt(m2 / 250) * 100;
			plan.style.width = Math.max(14, side) + '%';
			plan.style.height = Math.max(14, side) + '%';
			$('[data-sum-m2]').textContent = m2 + ' m²';
		}
		var b = form.querySelector('input[name=budget]:checked');
		var reach = form.querySelector('[data-reach]');
		if (b) {
			var idx = [].indexOf.call(form.querySelectorAll('input[name=budget]'), b);
			var chans = form.querySelectorAll('input[name="marketing[]"]:checked').length;
			var score = Math.min(100, 12 + idx * 16 + chans * 4);
			reach.style.setProperty('--reach', score + '%');
			reach.querySelector('[data-reach-value]').textContent = levels[Math.min(4, Math.floor(score / 21))];
			reach.classList.add('is-on');
		}
	}
	form.addEventListener('input', sync);
	form.addEventListener('change', sync);
	sync();

	// After a server-side error, open the first step that has one.
	var firstErr = form.querySelector('.field__error');
	var start = 1;
	if (firstErr) {
		var st = firstErr.closest('.wizard__step');
		if (st) { start = +st.getAttribute('data-step'); reached = 4; }
	}
	show(start, !!firstErr);
})();
