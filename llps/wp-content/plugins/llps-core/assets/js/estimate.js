/* LLPS instant snow estimate. Prices come from data attributes set by the admin. */
( function () {
	'use strict';
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var money = function ( n ) { return '$' + Math.round( n ).toLocaleString( 'en-CA' ); };

	document.querySelectorAll( '[data-llps-est]' ).forEach( function ( box ) {
		var minEl = box.querySelector( '[data-est-min]' );
		var maxEl = box.querySelector( '[data-est-max]' );
		var sumEl = box.querySelector( '[data-est-summary]' );
		var cta = box.querySelector( '[data-est-cta]' );
		var shown = { min: 0, max: 0 };
		var raf;

		function pick( g ) {
			return box.querySelector( 'input[data-group="' + g + '"]:checked' ) || box.querySelector( 'input[data-group="' + g + '"]' );
		}
		function tween( to ) {
			cancelAnimationFrame( raf );
			if ( reduce ) { shown = to; paint(); return; }
			var from = { min: shown.min, max: shown.max };
			var t0 = performance.now();
			var step = function ( now ) {
				var k = Math.min( 1, ( now - t0 ) / 450 );
				var e = 1 - Math.pow( 1 - k, 3 );
				shown = { min: from.min + ( to.min - from.min ) * e, max: from.max + ( to.max - from.max ) * e };
				paint();
				if ( k < 1 ) { raf = requestAnimationFrame( step ); }
			};
			raf = requestAnimationFrame( step );
		}
		function paint() {
			minEl.textContent = money( shown.min );
			maxEl.textContent = money( shown.max );
		}
		function update() {
			var d = pick( 'driveway' ), w = pick( 'walk' ), p = pick( 'plan' );
			if ( ! d ) { return; }
			var min = ( +d.dataset.min + ( w ? +w.dataset.min : 0 ) ) * ( p ? +p.dataset.min || 1 : 1 );
			var max = ( +d.dataset.max + ( w ? +w.dataset.max : 0 ) ) * ( p ? +p.dataset.max || 1 : 1 );
			min = Math.round( min / 5 ) * 5;
			max = Math.round( max / 5 ) * 5;
			tween( { min: min, max: max } );
			var parts = [ d.dataset.label, w ? w.dataset.label : '', p ? p.dataset.label + ' plan' : '' ].filter( Boolean );
			sumEl.textContent = parts.join( ' · ' );
			var note = 'Online estimate: ' + parts.join( ', ' ) + ' (' + money( min ) + '–' + money( max ) + ' ' + box.dataset.unit + ')';
			var url = new URL( box.dataset.quote, location.href );
			url.searchParams.set( 'estimate', note );
			url.hash = 'quote';
			cta.href = url.toString();
			box.classList.remove( 'is-bump' );
			void box.offsetWidth;
			box.classList.add( 'is-bump' );
		}
		box.addEventListener( 'change', update );
		update();
	} );
} )();
