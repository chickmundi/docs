/* LLPS AI assistant widget. Vanilla JS, ~5 KB, builds its UI on first open. */
( function () {
	'use strict';
	var cfg = window.LLPSChat;
	var root = document.getElementById( 'llps-chat' );
	if ( ! cfg || ! root ) { return; }

	var KEY = 'llps_chat_v1';
	var state = load();
	var built = false;
	var els = {};
	var busy = false;

	function load() {
		try {
			var s = JSON.parse( sessionStorage.getItem( KEY ) );
			if ( s && s.session ) { return s; }
		} catch ( e ) {}
		return { session: uid(), messages: [] };
	}
	function save() {
		try { sessionStorage.setItem( KEY, JSON.stringify( state ) ); } catch ( e ) {}
	}
	function uid() {
		if ( window.crypto && crypto.randomUUID ) { return crypto.randomUUID(); }
		return 'x' + Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2 ) + Math.random().toString( 36 ).slice( 2 );
	}
	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text ) { n.textContent = text; }
		return n;
	}

	/* Safe mini-markdown: escape first, then allow **bold**, [text](https://…), bullets, line breaks. */
	function md( text ) {
		var d = document.createElement( 'div' );
		d.textContent = text;
		var h = d.innerHTML;
		h = h.replace( /\*\*([^*]+)\*\*/g, '<strong>$1</strong>' );
		h = h.replace( /\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]*)\)/g, function ( m, t, u ) {
			return '<a href="' + u.replace( /"/g, '&quot;' ) + '">' + t + '</a>';
		} );
		var lines = h.split( /\n/ );
		var out = '';
		var inList = false;
		lines.forEach( function ( l ) {
			var m = l.match( /^\s*[-•*]\s+(.*)/ );
			if ( m ) {
				if ( ! inList ) { out += '<ul>'; inList = true; }
				out += '<li>' + m[ 1 ] + '</li>';
			} else {
				if ( inList ) { out += '</ul>'; inList = false; }
				out += l.trim() ? '<p>' + l + '</p>' : '';
			}
		} );
		if ( inList ) { out += '</ul>'; }
		return out;
	}

	function build() {
		built = true;
		var launcher = el( 'button', 'llps-chat__launcher' );
		launcher.type = 'button';
		launcher.setAttribute( 'aria-expanded', 'false' );
		launcher.setAttribute( 'aria-controls', 'llps-chat-panel' );
		launcher.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24"><path fill="currentColor" d="M12 3C6.5 3 2 6.9 2 11.7c0 2.5 1.2 4.7 3.2 6.3L4.5 21l3.6-1.8c1.2.4 2.5.6 3.9.6 5.5 0 10-3.9 10-8.7S17.5 3 12 3Z"/></svg><span class="llps-chat__launcher-label">Ask ' + escAttr( cfg.name ) + '</span>';

		var panel = el( 'section', 'llps-chat__panel' );
		panel.id = 'llps-chat-panel';
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-label', cfg.name + ' assistant' );
		panel.hidden = true;

		var head = el( 'header', 'llps-chat__head' );
		var title = el( 'div', 'llps-chat__title' );
		title.innerHTML = '<span class="llps-chat__avatar" aria-hidden="true">' + escAttr( cfg.name.slice( 0, 1 ) ) + '</span><span><strong>' + escAttr( cfg.name ) + ' Assistant</strong><small>Answers from LLPS\u2019s own information</small></span>';
		var restart = el( 'button', 'llps-chat__icon', '' );
		restart.type = 'button';
		restart.title = 'Restart conversation';
		restart.setAttribute( 'aria-label', 'Restart conversation' );
		restart.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 5V2L7 6l5 4V7a5 5 0 1 1-5 5H5a7 7 0 1 0 7-7Z"/></svg>';
		var close = el( 'button', 'llps-chat__icon' );
		close.type = 'button';
		close.setAttribute( 'aria-label', 'Close chat' );
		close.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M18.3 5.7 12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7 4.3 4.3l6.3 6.3 6.3-6.3z"/></svg>';
		head.append( title, restart, close );

		var log = el( 'div', 'llps-chat__log' );
		log.setAttribute( 'role', 'log' );
		log.setAttribute( 'aria-live', 'polite' );

		var chips = el( 'div', 'llps-chat__chips' );
		( cfg.suggestions || [] ).forEach( function ( s ) {
			var b = el( 'button', 'llps-chat__chip', s );
			b.type = 'button';
			b.addEventListener( 'click', function () { send( s ); } );
			chips.appendChild( b );
		} );

		var form = el( 'form', 'llps-chat__form' );
		var input = el( 'textarea', 'llps-chat__input' );
		input.rows = 1;
		input.maxLength = cfg.maxChars || 800;
		input.placeholder = 'Ask a question or type "book"…';
		input.setAttribute( 'aria-label', 'Your message' );
		var btn = el( 'button', 'llps-chat__send' );
		btn.type = 'submit';
		btn.setAttribute( 'aria-label', 'Send' );
		btn.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M3 20.5 21 12 3 3.5 3 10l12 2-12 2z"/></svg>';
		form.append( input, btn );

		var foot = el( 'p', 'llps-chat__foot' );
		foot.innerHTML = 'AI assistant \u00b7 may make mistakes. Prefer a person? <a href="' + escAttr( cfg.tel ) + '">' + escAttr( cfg.phone ) + '</a>' +
			( cfg.privacyUrl ? ' \u00b7 <a href="' + escAttr( cfg.privacyUrl ) + '">Privacy</a>' : '' );

		panel.append( head, log, chips, form, foot );
		root.append( panel, launcher );
		els = { launcher: launcher, panel: panel, log: log, chips: chips, input: input, form: form, btn: btn };

		launcher.addEventListener( 'click', function () { toggle( panel.hidden ); } );
		close.addEventListener( 'click', function () { toggle( false ); } );
		restart.addEventListener( 'click', reset );
		form.addEventListener( 'submit', function ( e ) { e.preventDefault(); send( input.value ); } );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && ! e.shiftKey ) { e.preventDefault(); send( input.value ); }
		} );
		input.addEventListener( 'input', function () {
			input.style.height = 'auto';
			input.style.height = Math.min( input.scrollHeight, 120 ) + 'px';
		} );
		panel.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { toggle( false ); } } );
		render();
	}

	function escAttr( s ) {
		var d = document.createElement( 'div' );
		d.textContent = String( s || '' );
		return d.innerHTML.replace( /"/g, '&quot;' );
	}

	function toggle( open ) {
		els.panel.hidden = ! open;
		root.setAttribute( 'data-state', open ? 'open' : 'closed' );
		els.launcher.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) { els.input.focus(); scroll(); } else { els.launcher.focus(); }
	}

	function bubble( role, text, sources ) {
		var b = el( 'div', 'llps-chat__msg llps-chat__msg--' + role );
		if ( role === 'bot' ) { b.innerHTML = md( text ); } else { b.textContent = text; }
		if ( sources && sources.length ) {
			var s = el( 'div', 'llps-chat__sources' );
			sources.forEach( function ( src ) {
				var a = el( 'a', '', src.title );
				a.href = src.url;
				s.appendChild( a );
			} );
			b.appendChild( s );
		}
		els.log.appendChild( b );
	}

	/* Quick replies under the latest bot message. */
	function quick( list ) {
		var old = els.log.querySelector( '.llps-chat__quick' );
		if ( old ) { old.remove(); }
		if ( ! list || ! list.length ) { return; }
		var wrap = el( 'div', 'llps-chat__quick' );
		wrap.setAttribute( 'role', 'group' );
		wrap.setAttribute( 'aria-label', 'Quick replies' );
		list.forEach( function ( t ) {
			var b = el( 'button', 'llps-chat__chip', t );
			b.type = 'button';
			b.addEventListener( 'click', function () { send( t ); } );
			wrap.appendChild( b );
		} );
		els.log.appendChild( wrap );
	}

	function render() {
		els.log.innerHTML = '';
		bubble( 'bot', cfg.welcome );
		state.messages.forEach( function ( m ) { bubble( m.role, m.text, m.sources ); } );
		els.chips.hidden = state.messages.length > 0;
		var last = state.messages[ state.messages.length - 1 ];
		if ( last && last.role === 'bot' ) { quick( last.chips ); }
		scroll();
	}

	function scroll() { els.log.scrollTop = els.log.scrollHeight; }

	function reset() {
		state = { session: uid(), messages: [] };
		save();
		render();
		els.input.focus();
	}

	function send( text ) {
		text = ( text || '' ).trim();
		if ( ! text || busy ) { return; }
		busy = true;
		els.input.value = '';
		els.input.style.height = 'auto';
		els.chips.hidden = true;
		quick( [] );
		state.messages.push( { role: 'user', text: text } );
		save();
		bubble( 'user', text );
		var typing = el( 'div', 'llps-chat__msg llps-chat__msg--bot llps-chat__typing' );
		typing.setAttribute( 'aria-label', 'Assistant is typing' );
		typing.innerHTML = '<span></span><span></span><span></span>';
		els.log.appendChild( typing );
		scroll();
		els.btn.disabled = true;

		fetch( cfg.endpoint, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { session: state.session, message: text, page: location.pathname } )
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				var reply = j && j.reply ? j.reply : 'Sorry, something went wrong. Please call us at ' + cfg.phone + '.';
				state.messages.push( { role: 'bot', text: reply, sources: j.sources || [], chips: j.chips || [] } );
				if ( j.lead && window.dataLayer ) { window.dataLayer.push( { event: 'llps_lead', form: 'chatbot' } ); }
			} )
			.catch( function () {
				state.messages.push( { role: 'bot', text: 'I\u2019m having trouble connecting. Please call us at ' + cfg.phone + ' or [send a quote request](' + cfg.quoteUrl + ').' } );
			} )
			.then( function () {
				typing.remove();
				var last = state.messages[ state.messages.length - 1 ];
				bubble( 'bot', last.text, last.sources );
				quick( last.chips );
				save();
				scroll();
				busy = false;
				els.btn.disabled = false;
				els.input.focus();
			} );
	}

	// Build lazily on first interaction to keep initial page load light.
	var stub = el( 'button', 'llps-chat__launcher' );
	stub.type = 'button';
	stub.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24"><path fill="currentColor" d="M12 3C6.5 3 2 6.9 2 11.7c0 2.5 1.2 4.7 3.2 6.3L4.5 21l3.6-1.8c1.2.4 2.5.6 3.9.6 5.5 0 10-3.9 10-8.7S17.5 3 12 3Z"/></svg><span class="llps-chat__launcher-label">Ask ' + escAttr( cfg.name ) + '</span>';
	stub.setAttribute( 'aria-label', 'Open the ' + cfg.name + ' assistant' );
	root.appendChild( stub );
	function openFromStub() {
		stub.remove();
		build();
		toggle( true );
	}
	stub.addEventListener( 'click', openFromStub );
	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest && e.target.closest( '[data-llps-open-chat]' );
		if ( ! t ) { return; }
		e.preventDefault();
		if ( ! built ) { openFromStub(); } else { toggle( true ); }
		var q = t.getAttribute( 'data-llps-open-chat' );
		if ( q ) { send( q ); }
	} );
} )();
