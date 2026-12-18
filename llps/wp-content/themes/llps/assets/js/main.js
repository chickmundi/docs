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
	var baReduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	d.querySelectorAll( '[data-ba]' ).forEach( function ( el ) {
		var frame = el.querySelector( '.ba__frame' );
		var range = el.querySelector( '.ba__range' );
		var touched = false;
		var set = function () {
			var v = +range.value;
			frame.style.setProperty( '--pos', v + '%' );
			frame.style.setProperty( '--before-o', v < 14 ? 0 : 1 );
			frame.style.setProperty( '--after-o', v > 86 ? 0 : 1 );
		};
		range.addEventListener( 'input', function () { touched = true; el.classList.add( 'is-touched' ); set(); } );
		set();
		// A one-time sweep shows visitors the photo can be dragged.
		if ( baReduce || ! ( 'IntersectionObserver' in window ) ) { return; }
		var io = new IntersectionObserver( function ( entries ) {
			if ( ! entries[ 0 ].isIntersecting ) { return; }
			io.disconnect();
			var keys = [ 50, 28, 72, 50 ], t0 = null, dur = 1800;
			var step = function ( now ) {
				if ( touched ) { return; }
				t0 = t0 || now;
				var k = Math.min( 1, ( now - t0 ) / dur ) * ( keys.length - 1 );
				var i = Math.min( keys.length - 2, Math.floor( k ) ), f = k - i;
				f = f < 0.5 ? 2 * f * f : 1 - Math.pow( -2 * f + 2, 2 ) / 2;
				range.value = keys[ i ] + ( keys[ i + 1 ] - keys[ i ] ) * f;
				set();
				if ( k < keys.length - 1 ) { requestAnimationFrame( step ); }
			};
			setTimeout( function () { requestAnimationFrame( step ); }, 400 );
		}, { threshold: 0.6 } );
		io.observe( frame );
	} );
	/* ================= Premium layer ================= */
	var fine = window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches;

	// Scroll progress + hide header on scroll down, show on scroll up.
	var progress = d.querySelector( '[data-progress]' );
	if ( header ) {
		var lastY = window.scrollY;
		var ticking = false;
		window.addEventListener( 'scroll', function () {
			if ( ticking ) { return; }
			ticking = true;
			requestAnimationFrame( function () {
				var y = window.scrollY;
				var max = d.documentElement.scrollHeight - window.innerHeight;
				if ( progress ) { progress.style.setProperty( '--p', max > 0 ? Math.min( 1, y / max ) : 0 ); }
				var busy = d.body.classList.contains( 'nav-open' ) || header.querySelector( '.has-mega:hover, .has-mega:focus-within' );
				if ( ! reduce && ! busy ) { header.classList.toggle( 'is-hidden', y > 420 && y > lastY + 4 ); }
				if ( y < lastY - 4 || y < 420 ) { header.classList.remove( 'is-hidden' ); }
				lastY = y;
				ticking = false;
			} );
		}, { passive: true } );
	}

	// Mega menu: Escape closes it, leaving focus on the Services link.
	d.querySelectorAll( '.has-mega' ).forEach( function ( li ) {
		var link = li.querySelector( 'a' );
		li.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! d.body.classList.contains( 'nav-open' ) ) {
				li.classList.add( 'is-dismissed' );
				li.classList.remove( 'is-open' );
				link.focus();
			}
		} );
		li.addEventListener( 'mouseleave', function () { li.classList.remove( 'is-dismissed' ); } );
		li.addEventListener( 'focusout', function ( e ) { if ( ! li.contains( e.relatedTarget ) ) { li.classList.remove( 'is-dismissed', 'is-open' ); } } );
		link.addEventListener( 'focus', function () { li.classList.remove( 'is-dismissed' ); } );
	} );

	// Hero title: reveal word by word.
	var title = d.querySelector( '.hero__title' );
	if ( title && ! reduce && ! title.children.length ) {
		var words = title.textContent.trim().split( /\s+/ );
		title.setAttribute( 'aria-label', title.textContent.trim() );
		title.innerHTML = words.map( function ( w, i ) {
			return '<span class="w" aria-hidden="true"><span style="--wi:' + i + '">' + w.replace( /[&<>]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[ c ]; } ) + '</span></span>';
		} ).join( ' ' );
		title.classList.add( 'is-split' );
	}

	// Image curtain reveals.
	var curtains = d.querySelectorAll( '.img-reveal' );
	if ( 'IntersectionObserver' in window && ! reduce ) {
		var cio = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( en.isIntersecting ) { en.target.querySelectorAll( ':scope > .img-reveal' ).forEach( function ( c ) { c.classList.add( 'is-visible' ); } ); cio.unobserve( en.target ); }
			} );
		}, { threshold: 0.15 } );
		// Observe the parent: a fully clipped element never reports as intersecting.
		curtains.forEach( function ( el ) { cio.observe( el.parentElement ); } );
	} else {
		curtains.forEach( function ( el ) { el.classList.add( 'is-visible' ); } );
	}

	if ( fine && ! reduce ) {
		// Magnetic primary buttons.
		d.querySelectorAll( '.btn--lg, .header-cta, .cta-band .btn' ).forEach( function ( b ) {
			b.setAttribute( 'data-magnetic', '' );
			b.addEventListener( 'mousemove', function ( e ) {
				var r = b.getBoundingClientRect();
				var x = ( e.clientX - r.left - r.width / 2 ) * 0.18;
				var y = ( e.clientY - r.top - r.height / 2 ) * 0.28;
				b.style.transform = 'translate(' + x + 'px,' + y + 'px)';
			} );
			b.addEventListener( 'mouseleave', function () { b.style.transform = ''; } );
		} );

		// 3D tilt + cursor glow on cards.
		d.querySelectorAll( '.service-card, .cat-card' ).forEach( function ( c ) {
			c.setAttribute( 'data-tilt', '' );
			c.addEventListener( 'mousemove', function ( e ) {
				var r = c.getBoundingClientRect();
				var px = ( e.clientX - r.left ) / r.width;
				var py = ( e.clientY - r.top ) / r.height;
				c.classList.add( 'is-tilting' );
				c.style.transform = 'perspective(900px) rotateX(' + ( ( 0.5 - py ) * 5 ) + 'deg) rotateY(' + ( ( px - 0.5 ) * 6 ) + 'deg) translateY(-4px)';
				c.style.setProperty( '--mx', ( px * 100 ) + '%' );
				c.style.setProperty( '--my', ( py * 100 ) + '%' );
			} );
			c.addEventListener( 'mouseleave', function () { c.classList.remove( 'is-tilting' ); c.style.transform = ''; } );
		} );

		// Spotlight that follows the cursor on dark sections.
		d.querySelectorAll( '.section--forest' ).forEach( function ( s ) {
			s.addEventListener( 'mousemove', function ( e ) {
				var r = s.getBoundingClientRect();
				s.style.setProperty( '--sx', ( e.clientX - r.left ) + 'px' );
				s.style.setProperty( '--sy', ( e.clientY - r.top ) + 'px' );
			} );
		} );
	}

	// Seasonal popup (snow in winter, clean-ups in spring and fall, lawn care in summer).
	var pop = d.querySelector( '[data-snow-pop]' );
	var chip = d.querySelector( '[data-snow-chip]' );
	if ( pop && typeof pop.showModal === 'function' ) {
		var KEY = pop.getAttribute( 'data-season' ) === 'winter' ? 'llps_snow_pop' : 'llps_pop_' + pop.getAttribute( 'data-season' );
		var WEEK = 7 * 24 * 3600 * 1000;
		var store = function ( k, v ) { try { if ( v === undefined ) { return localStorage.getItem( k ); } localStorage.setItem( k, v ); } catch ( e ) { return null; } };
		var seen = +( store( KEY ) || 0 );
		var showChip = function () {
			if ( ! chip ) { return; }
			chip.hidden = false;
			requestAnimationFrame( function () { requestAnimationFrame( function () { chip.classList.add( 'is-on' ); } ); } );
		};
		var lastFocus = null;
		var close = function () {
			store( KEY, String( Date.now() ) );
			if ( ! pop.open ) { return; }
			if ( reduce ) { pop.close(); showChip(); return; }
			pop.classList.add( 'is-closing' );
			setTimeout( function () { pop.classList.remove( 'is-closing' ); pop.close(); showChip(); if ( lastFocus ) { lastFocus.focus( { preventScroll: true } ); } }, 280 );
		};
		var open = function () {
			if ( pop.open || d.body.classList.contains( 'nav-open' ) || d.querySelector( 'dialog[open], .lightbox:not([hidden]), .llps-chat.is-open' ) ) { return; }
			lastFocus = d.activeElement;
			pop.showModal();
			var cta = pop.querySelector( '[data-snow-cta]' );
			if ( cta ) { cta.focus( { preventScroll: true } ); }
		};
		pop.querySelectorAll( '[data-snow-close]' ).forEach( function ( b ) { b.addEventListener( 'click', close ); } );
		pop.addEventListener( 'cancel', function ( e ) { e.preventDefault(); close(); } );
		pop.addEventListener( 'click', function ( e ) { if ( e.target === pop ) { close(); } } );
		var cta = pop.querySelector( '[data-snow-cta]' );
		if ( cta ) { cta.addEventListener( 'click', function () { store( KEY, String( Date.now() ) ); } ); }
		if ( Date.now() - seen < WEEK ) {
			showChip();
		} else {
			var fired = false;
			var trigger = function () {
				if ( fired ) { return; }
				fired = true;
				window.removeEventListener( 'scroll', onDepth );
				open();
			};
			var onDepth = function () {
				var max = d.documentElement.scrollHeight - window.innerHeight;
				if ( max > 0 && window.scrollY / max > 0.45 ) { trigger(); }
			};
			window.addEventListener( 'scroll', onDepth, { passive: true } );
			setTimeout( trigger, ( +pop.getAttribute( 'data-delay' ) || 8 ) * 1000 );
		}
	}
} )();
