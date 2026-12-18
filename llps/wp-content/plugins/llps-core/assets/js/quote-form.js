/* LLPS quote form: animated multi-step flow, conditional fields, photo dropzone, review, async submit. No dependencies. */
( function () {
	'use strict';
	var cfg = window.LLPSQuote || {};
	var t = cfg.i18n || {};
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function init( form ) {
		var steps = Array.prototype.slice.call( form.querySelectorAll( '.llps-step' ) );
		var dots = Array.prototype.slice.call( form.querySelectorAll( '.llps-steps li' ) );
		var prev = form.querySelector( '[data-prev]' );
		var next = form.querySelector( '[data-next]' );
		var submit = form.querySelector( '[data-submit]' );
		var status = form.querySelector( '.llps-form-status' );
		var meter = form.querySelector( '.lq-meter__bar' );
		var stage = form.querySelector( '.lq-stage' );
		var summary = form.querySelector( '[data-summary]' );
		var fileInput = form.querySelector( 'input[type="file"]' );
		var thumbs = form.querySelector( '[data-thumbs]' );
		var drop = form.querySelector( '[data-drop]' );
		var current = 0;
		var multi = steps.length > 1;

		form.classList.add( 'is-enhanced' );

		function group() {
			var g = form.querySelector( 'input[name="group"]:checked' );
			return g ? g.value : '';
		}

		function syncGroup() {
			var g = group();
			form.querySelectorAll( '.llps-conditional' ).forEach( function ( el ) {
				var on = el.getAttribute( 'data-for-group' ) === g;
				el.hidden = ! on;
				el.querySelectorAll( 'input,select,textarea' ).forEach( function ( i ) { i.disabled = ! on; } );
			} );
			form.querySelectorAll( '.lq-svc-group' ).forEach( function ( el ) {
				var on = el.getAttribute( 'data-group' ) === g;
				el.hidden = ! on;
				el.querySelectorAll( 'input' ).forEach( function ( i ) {
					i.disabled = ! on;
					if ( ! on ) { i.checked = false; }
				} );
			} );
		}

		function show( i, dir ) {
			var old = current;
			current = i;
			steps.forEach( function ( s, n ) {
				var on = n === i;
				s.classList.toggle( 'is-active', on );
				s.hidden = multi && ! on;
				s.classList.remove( 'lq-in-fwd', 'lq-in-back' );
				if ( on && multi && ! reduce && old !== i ) {
					void s.offsetWidth; // restart animation
					s.classList.add( dir === -1 ? 'lq-in-back' : 'lq-in-fwd' );
				}
			} );
			dots.forEach( function ( d, n ) {
				d.classList.toggle( 'is-active', n === i );
				d.classList.toggle( 'is-done', n < i );
				if ( n === i ) { d.setAttribute( 'aria-current', 'step' ); } else { d.removeAttribute( 'aria-current' ); }
			} );
			if ( meter ) { meter.style.width = ( steps.length > 1 ? ( i / ( steps.length - 1 ) ) * 100 : 100 ) + '%'; }
			if ( multi ) {
				prev.hidden = i === 0;
				next.hidden = i === steps.length - 1;
				submit.hidden = i !== steps.length - 1;
			}
			if ( summary && i === steps.length - 1 ) { buildSummary(); }
		}

		function focusLegend() {
			var legend = steps[ current ].querySelector( 'legend' );
			if ( legend ) { legend.setAttribute( 'tabindex', '-1' ); legend.focus( { preventScroll: true } ); }
			var top = form.getBoundingClientRect().top;
			if ( top < 0 || top > window.innerHeight * 0.6 ) {
				window.scrollTo( { top: window.scrollY + top - 120, behavior: reduce ? 'auto' : 'smooth' } );
			}
		}

		function validate( scope ) {
			var ok = true;
			var first = null;
			scope.querySelectorAll( '[required]' ).forEach( function ( el ) {
				if ( el.disabled ) { return; }
				var valid;
				if ( el.type === 'radio' ) {
					valid = !! form.querySelector( 'input[name="' + el.name + '"]:checked' );
				} else if ( el.type === 'checkbox' ) {
					valid = el.checked;
				} else {
					valid = el.value.trim() !== '' && ( ! el.checkValidity || el.checkValidity() );
				}
				var field = el.closest( '.llps-field' ) || el.closest( 'fieldset' );
				if ( field ) { field.classList.toggle( 'has-error', ! valid ); }
				el.setAttribute( 'aria-invalid', valid ? 'false' : 'true' );
				if ( ! valid ) {
					ok = false;
					if ( ! first ) { first = el; }
				}
			} );
			status.textContent = ok ? '' : ( t.required || '' );
			if ( ! ok && first ) {
				first.focus();
				var f = first.closest( '.llps-field' ) || first.closest( 'fieldset' );
				if ( f && ! reduce ) { f.classList.remove( 'lq-shake' ); void f.offsetWidth; f.classList.add( 'lq-shake' ); }
			}
			return ok;
		}

		/* ---------- Photos ---------- */
		var files = [];
		function syncFiles() {
			if ( ! fileInput ) { return; }
			try {
				var dt = new DataTransfer();
				files.forEach( function ( f ) { dt.items.add( f ); } );
				fileInput.files = dt.files;
			} catch ( e ) { /* older browsers keep the native list */ }
			renderThumbs();
		}
		function renderThumbs() {
			if ( ! thumbs ) { return; }
			thumbs.innerHTML = '';
			files.forEach( function ( f, i ) {
				var li = document.createElement( 'li' );
				var img = document.createElement( 'img' );
				img.alt = '';
				if ( /^image\/(jpeg|png|webp)$/.test( f.type ) ) { img.src = URL.createObjectURL( f ); } else { li.classList.add( 'is-file' ); }
				var name = document.createElement( 'span' );
				name.textContent = f.name;
				var rm = document.createElement( 'button' );
				rm.type = 'button';
				rm.className = 'lq-thumb-rm';
				rm.setAttribute( 'aria-label', ( t.remove || 'Remove' ) + ': ' + f.name );
				rm.innerHTML = '&times;';
				rm.addEventListener( 'click', function () { files.splice( i, 1 ); syncFiles(); } );
				li.appendChild( img );
				li.appendChild( name );
				li.appendChild( rm );
				thumbs.appendChild( li );
			} );
			if ( drop ) { drop.classList.toggle( 'has-files', files.length > 0 ); }
		}
		function addFiles( list ) {
			status.textContent = '';
			Array.prototype.forEach.call( list, function ( f ) {
				if ( files.length >= cfg.maxFiles ) { status.textContent = t.tooMany; return; }
				if ( f.size > cfg.maxBytes ) { status.textContent = t.tooBig; return; }
				files.push( f );
			} );
			syncFiles();
		}
		if ( fileInput ) {
			fileInput.addEventListener( 'change', function () {
				var picked = Array.prototype.slice.call( fileInput.files || [] );
				addFiles( picked );
			} );
		}
		if ( drop ) {
			[ 'dragenter', 'dragover' ].forEach( function ( ev ) {
				drop.addEventListener( ev, function ( e ) { e.preventDefault(); drop.classList.add( 'is-over' ); } );
			} );
			[ 'dragleave', 'drop' ].forEach( function ( ev ) {
				drop.addEventListener( ev, function ( e ) { e.preventDefault(); drop.classList.remove( 'is-over' ); } );
			} );
			drop.addEventListener( 'drop', function ( e ) { if ( e.dataTransfer ) { addFiles( e.dataTransfer.files ); } } );
		}
		function validateFiles() {
			if ( ! fileInput || ! fileInput.files ) { return true; }
			if ( fileInput.files.length > cfg.maxFiles ) { status.textContent = t.tooMany; return false; }
			for ( var i = 0; i < fileInput.files.length; i++ ) {
				if ( fileInput.files[ i ].size > cfg.maxBytes ) { status.textContent = t.tooBig; return false; }
			}
			return true;
		}

		/* ---------- Review ---------- */
		function val( name ) {
			var el = form.querySelector( '[name="' + name + '"]:not([type=radio]):not([type=checkbox])' );
			if ( el ) { return el.disabled ? '' : el.value.trim(); }
			var checked = form.querySelectorAll( '[name="' + name + '"]:checked' );
			return Array.prototype.map.call( checked, function ( c ) { return c.disabled ? '' : c.value; } ).filter( Boolean ).join( ', ' );
		}
		function stepFields( n ) {
			var out = [];
			steps[ n ].querySelectorAll( '.llps-conditional:not([hidden]) .llps-field' ).forEach( function ( f ) {
				var lab = f.querySelector( 'label, .llps-label' );
				var input = f.querySelector( 'input,select,textarea' );
				if ( ! lab || ! input ) { return; }
				var v = val( input.name );
				if ( v ) { out.push( [ lab.textContent.replace( '*', '' ).trim(), v ] ); }
			} );
			return out;
		}
		function buildSummary() {
			var sec = t.sections || [ 'Service', 'Property', 'Details', 'Contact' ];
			var g = form.querySelector( 'input[name="group"]:checked' );
			var desc = val( 'description' );
			var blocks = [
				{ step: 0, title: sec[ 0 ], rows: [ [ '', g ? g.getAttribute( 'data-label' ) : '' ] ] },
				{ step: 1, title: sec[ 1 ], rows: [ [ '', val( 'property_type' ) ], [ '', val( 'service' ) ] ] },
				{ step: 2, title: sec[ 2 ], rows: stepFields( 2 ).concat( [ [ '', desc.length > 180 ? desc.slice( 0, 180 ) + '…' : desc ], [ '', val( 'timeframe' ) ], [ '', files.length ? files.length + ' ' + ( t.photos || 'photos' ) : '' ] ] ) },
				{ step: 3, title: sec[ 3 ], rows: [ [ '', val( 'name' ) ], [ '', [ val( 'phone' ), val( 'email' ) ].filter( Boolean ).join( ' · ' ) ], [ '', val( 'address' ) ], [ '', val( 'contact_method' ) ] ] },
			];
			summary.innerHTML = blocks.map( function ( b ) {
				var rows = b.rows.filter( function ( r ) { return r[ 1 ]; } ).map( function ( r ) {
					return '<li>' + ( r[ 0 ] ? '<span>' + esc( r[ 0 ] ) + '</span> ' : '' ) + esc( r[ 1 ] ) + '</li>';
				} ).join( '' );
				return '<div class="lq-sum"><div class="lq-sum__head"><h4>' + esc( b.title ) + '</h4><button type="button" class="lq-edit" data-goto="' + b.step + '">' + esc( t.edit || 'Edit' ) + '<span class="screen-reader-text"> ' + esc( b.title ) + '</span></button></div><ul>' + ( rows || '<li>' + esc( t.none || '' ) + '</li>' ) + '</ul></div>';
			} ).join( '' );
		}
		if ( summary ) {
			summary.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( '[data-goto]' );
				if ( b ) { show( +b.getAttribute( 'data-goto' ), -1 ); focusLegend(); }
			} );
		}

		/* ---------- Events ---------- */
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.name === 'group' ) { syncGroup(); }
			var f = e.target.closest( '.llps-field' ) || e.target.closest( 'fieldset' );
			if ( f ) { f.classList.remove( 'has-error' ); }
		} );

		// Pointer click on a service tile moves on automatically (keyboard users keep control).
		form.addEventListener( 'click', function ( e ) {
			var tile = e.target.closest( '.lq-tile' );
			if ( ! tile || e.detail === 0 || current !== 0 ) { return; }
			if ( ! tile.querySelector( 'input[name="group"]' ) ) { return; }
			setTimeout( function () { if ( current === 0 && group() ) { show( 1, 1 ); focusLegend(); } }, reduce ? 0 : 380 );
		} );

		var desc = form.querySelector( 'textarea[name="description"]' );
		var count = form.querySelector( '[data-count]' );
		if ( desc && count ) { desc.addEventListener( 'input', function () { count.textContent = desc.value.length; } ); }

		if ( next ) {
			next.addEventListener( 'click', function () {
				if ( validate( steps[ current ] ) && ( current !== 2 || validateFiles() ) ) {
					show( current + 1, 1 );
					focusLegend();
				}
			} );
		}
		if ( prev ) {
			prev.addEventListener( 'click', function () { show( current - 1, -1 ); focusLegend(); } );
		}
		dots.forEach( function ( d, n ) {
			d.addEventListener( 'click', function () { if ( n < current ) { show( n, -1 ); focusLegend(); } } );
		} );

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! validate( form ) || ! validateFiles() ) {
				for ( var i = 0; i < steps.length; i++ ) {
					if ( steps[ i ].querySelector( '.has-error' ) ) { show( i, -1 ); break; }
				}
				return;
			}
			submit.disabled = true;
			form.classList.add( 'is-sending' );
			var labelEl = submit.querySelector( 'span' ) || submit;
			var label = labelEl.textContent;
			labelEl.textContent = t.sending || '…';
			fetch( cfg.endpoint, { method: 'POST', body: new FormData( form ), credentials: 'same-origin' } )
				.then( function ( r ) { return r.json().then( function ( j ) { return { ok: r.ok, body: j }; } ); } )
				.then( function ( res ) {
					if ( res.ok && res.body.ok ) {
						var wrap = document.createElement( 'div' );
						wrap.innerHTML = res.body.html;
						var node = wrap.firstChild;
						form.replaceWith( node );
						node.focus();
						if ( window.dataLayer ) { window.dataLayer.push( { event: 'llps_lead', form: form.querySelector( '[name="form_type"]' ).value } ); }
						return;
					}
					( res.body.fields || [] ).forEach( function ( name ) {
						var el = form.querySelector( '[name="' + name + '"]' );
						var f = el && ( el.closest( '.llps-field' ) || el.closest( 'fieldset' ) );
						if ( f ) { f.classList.add( 'has-error' ); }
					} );
					for ( var k = 0; k < steps.length; k++ ) {
						if ( steps[ k ].querySelector( '.has-error' ) ) { show( k, -1 ); break; }
					}
					status.textContent = res.body.message || t.error;
					throw null;
				} )
				.catch( function ( err ) {
					if ( err !== null ) { status.textContent = t.error; }
					submit.disabled = false;
					form.classList.remove( 'is-sending' );
					labelEl.textContent = label;
				} );
		} );

		syncGroup();
		var start = multi && form.getAttribute( 'data-start' ) === '1' && group() ? 1 : 0;
		current = start;
		show( start, 1 );
		if ( stage ) { stage.classList.add( 'is-ready' ); }
	}

	document.querySelectorAll( '[data-llps-quote]' ).forEach( init );
} )();
