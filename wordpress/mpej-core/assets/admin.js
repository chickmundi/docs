/* MPEJ Core: media picker for URL, ID and gallery fields. */
jQuery(function ($) {
	$(document).on('click', '.mpej-pick', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var $input = $('#' + $btn.data('target'));
		var mode = $btn.data('mode');
		var frame = wp.media({ multiple: !!$btn.data('multiple') });
		frame.on('select', function () {
			var items = frame.state().get('selection').toJSON();
			if (mode === 'url') {
				$input.val(items[0].url);
			} else {
				$input.val(items.map(function (i) { return i.id; }).join(','));
			}
			$input.trigger('change');
		});
		frame.open();
	});
});
