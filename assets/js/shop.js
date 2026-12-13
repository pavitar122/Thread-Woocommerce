/* Thread: size buttons on the product page (they drive WooCommerce's own size field). */
(function ($) {
	'use strict';

	// Size chips replace the size <select> on the product page.
	function buildChips($form) {
		var $select = $form.find('.variations select');
		if ($select.length !== 1 || $form.find('.thread-size-chips').length) { return; }
		var variations = $form.data('product_variations') || [];
		var inStock = {};
		$.each(variations, function (_, v) { inStock[v.attributes[$select.attr('name')]] = v.is_in_stock; });

		var $chips = $('<div class="thread-size-chips" role="radiogroup" aria-label="Size"></div>');
		$select.find('option').each(function () {
			var val = $(this).val();
			if (!val) { return; }
			var out = inStock[val] === false;
			$('<button type="button" role="radio" aria-checked="false"></button>')
				.text($(this).text())
				.attr('data-value', val)
				.toggleClass('is-out', out)
				.attr('aria-disabled', out ? 'true' : 'false')
				.attr('title', out ? 'Sold out' : '')
				.appendTo($chips);
		});
		$select.addClass('thread-sr').attr('tabindex', '-1').after($chips);

		$chips.on('click', 'button', function () {
			if ($(this).hasClass('is-out')) { return; }
			var val = $(this).attr('data-value');
			var picked = !$(this).hasClass('is-selected');
			$select.val(picked ? val : '').trigger('change');
		});
		$select.on('change', function () {
			var v = $(this).val();
			$chips.find('button').each(function () {
				var on = $(this).attr('data-value') === v;
				$(this).toggleClass('is-selected', on).attr('aria-checked', on ? 'true' : 'false');
			});
		});
	}
	$(function () { $('form.variations_form').each(function () { buildChips($(this)); }); });
	$(document).on('wc_variation_form', 'form.variations_form', function () { buildChips($(this)); });
})(jQuery);
