/* LLPS admin: media pickers for project photos. */
( function ( $ ) {
	$( document ).on( 'click', '.llps-media-pick', function ( e ) {
		e.preventDefault();
		var btn = $( this );
		var target = $( '#' + btn.data( 'target' ) );
		var multiple = String( btn.data( 'multiple' ) ) === '1';
		var frame = wp.media( { title: 'Choose photo', multiple: multiple, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var sel = frame.state().get( 'selection' ).toJSON();
			target.val( sel.map( function ( a ) { return a.id; } ).join( ',' ) );
			var preview = $( '.llps-media-preview[data-for="' + btn.data( 'target' ) + '"]' ).empty();
			sel.forEach( function ( a ) {
				var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				$( '<img>' ).attr( { src: src, alt: '' } ).css( { margin: '6px 6px 0 0', maxWidth: '80px' } ).appendTo( preview );
			} );
		} );
		frame.open();
	} );
} )( jQuery );
