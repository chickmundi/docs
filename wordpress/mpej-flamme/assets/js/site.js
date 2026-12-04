/* MPEJ Flamme — front-end behaviour (no dependencies). */
(function () {
	'use strict';
	var doc = document.documentElement;
	doc.classList.remove('no-js');
	doc.classList.add('js');

	/* Sticky header shadow */
	var header = document.querySelector('[data-header]');
	if (header) {
		var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 12); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* Mobile menu */
	var toggle = document.querySelector('[data-menu-toggle]');
	var nav = document.querySelector('[data-nav]');
	function setMenu(open) {
		if (!toggle || !nav) { return; }
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		nav.classList.toggle('is-open', open);
		document.body.classList.toggle('menu-open', open);
		document.body.style.overflow = open ? 'hidden' : '';
		if (open) {
			var first = nav.querySelector('a, button');
			if (first) { first.focus({ preventScroll: true }); }
		}
	}
	if (toggle && nav) {
		toggle.addEventListener('click', function () { setMenu(toggle.getAttribute('aria-expanded') !== 'true'); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { setMenu(false); toggle.focus(); }
		});
		document.addEventListener('click', function (e) {
			if (nav.classList.contains('is-open') && !nav.contains(e.target) && !toggle.contains(e.target)) { setMenu(false); }
		});
		window.matchMedia('(min-width: 1025px)').addEventListener('change', function (m) { if (m.matches) { setMenu(false); } });
	}

	/* Dropdown toggles */
	document.querySelectorAll('.nav-toggle').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var open = btn.getAttribute('aria-expanded') === 'true';
			document.querySelectorAll('.nav-toggle[aria-expanded="true"]').forEach(function (o) { if (o !== btn) { o.setAttribute('aria-expanded', 'false'); } });
			btn.setAttribute('aria-expanded', open ? 'false' : 'true');
		});
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.has-sub')) {
			document.querySelectorAll('.nav-toggle[aria-expanded="true"]').forEach(function (o) { o.setAttribute('aria-expanded', 'false'); });
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			var open = document.querySelector('.nav-toggle[aria-expanded="true"]');
			if (open) { open.setAttribute('aria-expanded', 'false'); open.focus(); }
		}
	});

	/* Countdown to next service */
	var cd = document.querySelector('[data-countdown]');
	if (cd) {
		var target = parseInt(cd.getAttribute('data-countdown'), 10);
		var grid = cd.querySelector('[data-countdown-grid]');
		var live = cd.querySelector('[data-countdown-live]');
		var units = {};
		cd.querySelectorAll('[data-unit]').forEach(function (el) { units[el.getAttribute('data-unit')] = el; });
		var pad = function (n) { return n < 10 ? '0' + n : String(n); };
		var tick = function () {
			var diff = target - Date.now();
			if (diff <= 0) {
				if (grid) { grid.hidden = true; }
				if (live && diff > -90 * 60 * 1000) { live.hidden = false; }
				return false;
			}
			var s = Math.floor(diff / 1000);
			if (units.d) { units.d.textContent = Math.floor(s / 86400); }
			if (units.h) { units.h.textContent = pad(Math.floor(s % 86400 / 3600)); }
			if (units.m) { units.m.textContent = pad(Math.floor(s % 3600 / 60)); }
			if (units.s) { units.s.textContent = pad(s % 60); }
			return true;
		};
		if (cd.getAttribute('data-live') !== '1' && tick()) {
			var timer = setInterval(function () { if (!tick()) { clearInterval(timer); } }, 1000);
		}
	}

	/* Reveal on scroll */
	var reveals = document.querySelectorAll('.reveal');
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (!('IntersectionObserver' in window) || reduce) {
		reveals.forEach(function (el) { el.classList.add('is-visible'); });
	} else {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		reveals.forEach(function (el) { io.observe(el); });
	}

	/* Carousel buttons */
	document.querySelectorAll('[data-scroll]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var track = document.getElementById(btn.getAttribute('data-target'));
			if (!track) { return; }
			var card = track.firstElementChild;
			var step = card ? card.getBoundingClientRect().width + 20 : 320;
			track.scrollBy({ left: step * parseInt(btn.getAttribute('data-scroll'), 10), behavior: reduce ? 'auto' : 'smooth' });
		});
	});

	/* Copy buttons (Interac e-mail, share link) */
	document.querySelectorAll('.mpej-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var text = btn.getAttribute('data-copy') || '';
			var done = function () {
				btn.classList.add('is-copied');
				var label = btn.querySelector('span');
				var old = label ? label.textContent : null;
				if (label && btn.getAttribute('data-copied')) { label.textContent = btn.getAttribute('data-copied'); }
				btn.setAttribute('aria-label', btn.getAttribute('data-copied') || '');
				setTimeout(function () { btn.classList.remove('is-copied'); if (label && old !== null) { label.textContent = old; } }, 1800);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(done, function () {});
			} else {
				var ta = document.createElement('textarea');
				ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'absolute'; ta.style.left = '-9999px';
				document.body.appendChild(ta); ta.select();
				try { document.execCommand('copy'); done(); } catch (err) { /* ignore */ }
				document.body.removeChild(ta);
			}
		});
	});
})();
