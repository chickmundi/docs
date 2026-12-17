/* Chick Theme Shop: plan buttons preselect the plan, and the trial form is sent without reloading. */
(function () {
	// Catalog filters (Themes, Plugins…).
	var filters = document.querySelectorAll('.cts-filter');
	filters.forEach(function (b) {
		b.addEventListener('click', function () {
			var k = b.getAttribute('data-filter');
			filters.forEach(function (o) { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
			document.querySelectorAll('.cts-grid .cts-card[data-kind]').forEach(function (c) { c.hidden = k !== '' && c.getAttribute('data-kind') !== k; });
		});
	});

	var form = document.getElementById('cts-form');
	if (!form || !window.CTS) return;
	var msg = form.querySelector('.cts-form__msg');
	var btn = form.querySelector('button[type=submit]');

	document.querySelectorAll('[data-plan]').forEach(function (a) {
		a.addEventListener('click', function () {
			var r = form.querySelector('input[name=plan][value="' + a.getAttribute('data-plan') + '"]');
			if (r) r.checked = true;
		});
	});

	function mark(fields) {
		form.querySelectorAll('.is-bad').forEach(function (el) { el.classList.remove('is-bad'); });
		fields.forEach(function (f) {
			var el = form.querySelector('[data-field="' + f + '"]') || (form.elements[f] && form.elements[f].closest('label'));
			if (el) el.classList.add('is-bad');
		});
		var first = form.querySelector('.is-bad input, .is-bad textarea, fieldset.is-bad input');
		if (first) first.focus();
	}

	function check() {
		var bad = [];
		var v = function (n) { return form.elements[n] ? (form.elements[n].value || '').trim() : null; };
		if (!v('name')) bad.push('name');
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v('email'))) bad.push('email');
		if (v('business') === '') bad.push('business');
		if (form.querySelector('input[name=type][data-required]') && !form.querySelector('input[name=type]:checked')) bad.push('type');
		if (!form.elements.consent.checked) bad.push('consent');
		return bad;
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var bad = check();
		if (bad.length) { mark(bad); msg.textContent = CTS.err; return; }
		mark([]);
		msg.textContent = '';
		btn.disabled = true;
		var data = {};
		new FormData(form).forEach(function (val, key) { data[key] = val; });
		data.consent = form.elements.consent.checked ? '1' : '';
		data.lang = CTS.lang;
		fetch(CTS.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
			.then(function (res) {
				btn.disabled = false;
				if (res.status === 200 && res.body && res.body.ok) {
					form.classList.add('is-sent');
					var ok = form.querySelector('.cts-form__ok');
					ok.hidden = false;
					ok.setAttribute('tabindex', '-1');
					ok.focus();
					return;
				}
				if (res.status === 429) { msg.textContent = CTS.busy; return; }
				if (res.body && res.body.fields) { mark(res.body.fields); msg.textContent = CTS.err; return; }
				msg.textContent = CTS.fail;
			})
			.catch(function () { btn.disabled = false; msg.textContent = CTS.fail; });
	});
})();
