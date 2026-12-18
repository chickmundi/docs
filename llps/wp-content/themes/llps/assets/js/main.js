/* LLPS theme interactions: header, nav, reveal, gallery filter, lightbox, before/after. ~3 KB, no dependencies. */
( function () {
	'use strict';
	var d = document;
	d.documentElement.classList.add( 'js' );
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// Sticky header shadow.
	var header = d.querySelector( '[data-header]' );
	if ( header ) {
		var onScroll = function () { header.classList.toggle( 'is-scrolled', window.scrollY > 8 ); };
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}

	// Mobile navigation.
	var toggle = d.querySelector( '[data-nav-toggle]' );
	var nav = d.querySelector( '[data-nav]' );
	if ( toggle && nav ) {
		var setOpen = function ( open ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			nav.classList.toggle( 'is-open', open );
			d.body.classList.toggle( 'nav-open', open );
		};
		toggle.addEventListener( 'click', function () { setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true' ); } );
		d.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && nav.classList.contains( 'is-open' ) ) { setOpen( false ); toggle.focus(); }
		} );
		// Submenu toggles (touch + keyboard).
		nav.querySelectorAll( '.menu-item-has-children' ).forEach( function ( li ) {
			var link = li.querySelector( 'a' );
			var btn = d.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'submenu-toggle screen-reader-text';
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.textContent = 'Show ' + link.textContent.trim() + ' menu';
			link.after( btn );
			btn.addEventListener( 'click', function () {
				var open = li.classList.toggle( 'is-open' );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			link.addEventListener( 'click', function ( e ) {
				if ( window.matchMedia( '(max-width: 1040px)' ).matches && ! li.classList.contains( 'is-open' ) ) {
					e.preventDefault();
					li.classList.add( 'is-open' );
					btn.setAttribute( 'aria-expanded', 'true' );
				}
			} );
		} );
	}

	// Scroll reveal.
	var items = d.querySelectorAll( '.reveal' );
	if ( 'IntersectionObserver' in window && ! reduce ) {
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( en.isIntersecting ) { en.target.classList.add( 'is-visible' ); io.unobserve( en.target ); }
			} );
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 } );
		items.forEach( function ( el, i ) {
			el.style.transitionDelay = ( i % 4 ) * 70 + 'ms';
			io.observe( el );
		} );
	} else {
		items.forEach( function ( el ) { el.classList.add( 'is-visible' ); } );
	}

	// Gallery filter (supports #category deep links).
	var bar = d.querySelector( '[data-filter]' );
	var target = d.querySelector( '[data-filter-target]' );
	if ( bar && target ) {
		var apply = function ( val ) {
			bar.querySelectorAll( 'button' ).forEach( function ( b ) {
				var on = b.getAttribute( 'data-filter-value' ) === val;
				b.classList.toggle( 'is-active', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			target.querySelectorAll( '.gallery-item' ).forEach( function ( it ) {
				var cats = ( it.getAttribute( 'data-cats' ) || '' ).split( ' ' );
				it.classList.toggle( 'is-hidden', val !== '*' && cats.indexOf( val ) === -1 );
			} );
		};
		bar.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( b ) { apply( b.getAttribute( 'data-filter-value' ) ); }
		} );
		var hash = location.hash.slice( 1 );
		if ( hash && bar.querySelector( '[data-filter-value="' + hash + '"]' ) ) { apply( hash ); }
	}

	// Lightbox.
	var links = [];
	var box, img, cap, idx = 0, opener = null;
	function buildBox() {
		box = d.createElement( 'div' );
		box.className = 'lightbox';
		box.hidden = true;
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.setAttribute( 'aria-label', 'Photo viewer' );
		box.innerHTML = '<img alt=""><p class="lightbox__cap"></p>' +
			'<button type="button" class="lightbox__close" aria-label="Close">✕</button>' +
			'<button type="button" class="lightbox__prev" aria-label="Previous photo">➜</button>' +
			'<button type="button" class="lightbox__next" aria-label="Next photo">➜</button>';
		d.body.appendChild( box );
		img = box.querySelector( 'img' );
		cap = box.querySelector( '.lightbox__cap' );
		box.querySelector( '.lightbox__close' ).addEventListener( 'click', close );
		box.querySelector( '.lightbox__prev' ).addEventListener( 'click', function () { show( idx - 1 ); } );
		box.querySelector( '.lightbox__next' ).addEventListener( 'click', function () { show( idx + 1 ); } );
		box.addEventListener( 'click', function ( e ) { if ( e.target === box ) { close(); } } );
		d.addEventListener( 'keydown', function ( e ) {
			if ( box.hidden ) { return; }
			if ( e.key === 'Escape' ) { close(); }
			if ( e.key === 'ArrowLeft' ) { show( idx - 1 ); }
			if ( e.key === 'ArrowRight' ) { show( idx + 1 ); }
			if ( e.key === 'Tab' ) {
				var f = box.querySelectorAll( 'button' );
				if ( e.shiftKey && d.activeElement === f[ 0 ] ) { e.preventDefault(); f[ f.length - 1 ].focus(); }
				else if ( ! e.shiftKey && d.activeElement === f[ f.length - 1 ] ) { e.preventDefault(); f[ 0 ].focus(); }
			}
		} );
	}
	function visible() { return links.filter( function ( a ) { return ! a.classList.contains( 'is-hidden' ); } ); }
	function show( i ) {
		var v = visible();
		if ( ! v.length ) { return; }
		idx = ( i + v.length ) % v.length;
		var a = v[ idx ];
		img.src = a.href;
		var thumb = a.querySelector( 'img' );
		img.alt = thumb ? thumb.alt : '';
		cap.textContent = a.getAttribute( 'data-caption' ) || '';
	}
	function close() {
		box.hidden = true;
		d.body.style.overflow = '';
		if ( opener ) { opener.focus(); }
	}
	d.querySelectorAll( '[data-lightbox]' ).forEach( function ( a ) { links.push( a ); } );
	if ( links.length ) {
		buildBox();
		d.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '[data-lightbox]' );
			if ( ! a ) { return; }
			e.preventDefault();
			opener = a;
			show( visible().indexOf( a ) );
			box.hidden = false;
			d.body.style.overflow = 'hidden';
			box.querySelector( '.lightbox__close' ).focus();
		} );
	}

	// Before / after sliders.
	d.querySelectorAll( '[data-ba]' ).forEach( function ( el ) {
		var frame = el.querySelector( '.ba__frame' );
		var range = el.querySelector( '.ba__range' );
		var set = function () { frame.style.setProperty( '--pos', range.value + '%' ); };
		range.addEventListener( 'input', set );
		set();
	} );
} )();
