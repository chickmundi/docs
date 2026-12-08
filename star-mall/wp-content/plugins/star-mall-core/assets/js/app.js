/* STAR Mall apps: mobile navigation and confirmation of destructive actions. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var toggle = e.target.closest( '[data-sm-nav-toggle]' );
		if ( toggle ) {
			var nav = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
			var open = nav.classList.toggle( 'is-open' );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			return;
		}
		var btn = e.target.closest( '[data-confirm]' );
		if ( btn && ! window.confirm( btn.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
		}
	} );
	// Prevent double submission (e.g. two identical promotions).
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( form.dataset.submitted ) {
			e.preventDefault();
			return;
		}
		form.dataset.submitted = '1';
		setTimeout( function () { delete form.dataset.submitted; }, 4000 );
	} );
} )();
