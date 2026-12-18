/* LLPS quote form: multi-step, conditional fields, async submit. No dependencies. */
( function () {
	'use strict';
	var cfg = window.LLPSQuote || {};
	var t = cfg.i18n || {};

	function init( form ) {
		var steps = Array.prototype.slice.call( form.querySelectorAll( '.llps-step' ) );
		var dots = Array.prototype.slice.call( form.querySelectorAll( '.llps-steps li' ) );
		var prev = form.querySelector( '[data-prev]' );
		var next = form.querySelector( '[data-next]' );
		var submit = form.querySelector( '[data-submit]' );
		var status = form.querySelector( '.llps-form-status' );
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
			var sel = form.querySelector( 'select[name="service"]' );
			if ( sel ) {
				sel.querySelectorAll( 'optgroup' ).forEach( function ( og ) {
					var on = ! g || og.getAttribute( 'data-group' ) === g;
					og.hidden = ! on;
					og.disabled = ! on;
				} );
				var opt = sel.options[ sel.selectedIndex ];
				if ( opt && opt.parentNode.disabled ) { sel.value = ''; }
			}
		}

		function show( i ) {
			current = i;
			steps.forEach( function ( s, n ) {
				var on = n === i;
				s.classList.toggle( 'is-active', on );
				s.hidden = multi && ! on;
			} );
			dots.forEach( function ( d, n ) {
				d.classList.toggle( 'is-active', n === i );
				d.classList.toggle( 'is-done', n < i );
				if ( n === i ) { d.setAttribute( 'aria-current', 'step' ); } else { d.removeAttribute( 'aria-current' ); }
			} );
			if ( multi ) {
				prev.hidden = i === 0;
				next.hidden = i === steps.length - 1;
				submit.hidden = i !== steps.length - 1;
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
			if ( ! ok ) {
				status.textContent = t.required || '';
				if ( first ) { first.focus(); }
			} else {
				status.textContent = '';
			}
			return ok;
		}

		function validateFiles() {
			var input = form.querySelector( 'input[type="file"]' );
			if ( ! input || ! input.files ) { return true; }
			if ( input.files.length > cfg.maxFiles ) { status.textContent = t.tooMany; return false; }
			for ( var i = 0; i < input.files.length; i++ ) {
				if ( input.files[ i ].size > cfg.maxBytes ) { status.textContent = t.tooBig; return false; }
			}
			return true;
		}

		form.addEventListener( 'change', function ( e ) {
			if ( e.target.name === 'group' ) { syncGroup(); }
			var f = e.target.closest( '.llps-field' );
			if ( f ) { f.classList.remove( 'has-error' ); }
		} );

		if ( next ) {
			next.addEventListener( 'click', function () {
				if ( validate( steps[ current ] ) && ( current !== 1 || validateFiles() ) ) {
					show( current + 1 );
					var legend = steps[ current ].querySelector( 'legend' );
					if ( legend ) { legend.setAttribute( 'tabindex', '-1' ); legend.focus(); }
				}
			} );
		}
		if ( prev ) {
			prev.addEventListener( 'click', function () { show( current - 1 ); } );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! validate( form ) || ! validateFiles() ) {
				// Jump to the first step with an error.
				for ( var i = 0; i < steps.length; i++ ) {
					if ( steps[ i ].querySelector( '.has-error' ) ) { show( i ); break; }
				}
				return;
			}
			submit.disabled = true;
			var label = submit.textContent;
			submit.textContent = t.sending || '…';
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
					status.textContent = res.body.message || t.error;
					submit.disabled = false;
					submit.textContent = label;
				} )
				.catch( function () {
					status.textContent = t.error;
					submit.disabled = false;
					submit.textContent = label;
				} );
		} );

		syncGroup();
		show( group() && multi ? 0 : 0 );
	}

	document.querySelectorAll( '[data-llps-quote]' ).forEach( init );
} )();
