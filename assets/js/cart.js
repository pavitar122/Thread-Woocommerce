/* Thread — bag: slide-out mini cart, quantity steppers, live bag page, AJAX add to cart on product pages. */
(function ($) {
	'use strict';

	var cfg = window.threadCart || {};
	var $body = $(document.body);
	var lastFocus = null;

	function endpoint(name) { return (cfg.ajax || '/?wc-ajax=%%endpoint%%').replace('%%endpoint%%', name); }
	function hasDrawer() { return $('#thread-minicart').length > 0; }

	/* ---------- Drawer ---------- */
	function openDrawer() {
		if (!hasDrawer()) { return false; }
		lastFocus = document.activeElement;
		$body.addClass('thread-minicart-open');
		setTimeout(function () { $('#thread-minicart').trigger('focus'); }, 50);
		return true;
	}
	function closeDrawer() {
		if (!$body.hasClass('thread-minicart-open')) { return; }
		$body.removeClass('thread-minicart-open');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	$(document).on('click', '[data-minicart-open]', function (e) {
		// On the bag page the icon simply links to the bag.
		if (cfg.isCart || cfg.checkout) { return; }
		if (openDrawer()) { e.preventDefault(); }
	});
	$(document).on('click', '[data-minicart-close]', closeDrawer);
	$(document).on('keydown', function (e) { if (e.key === 'Escape') { closeDrawer(); } });

	function bump() {
		var $c = $('.thread-bag-count');
		$c.removeClass('is-bump');
		setTimeout(function () { $c.addClass('is-bump'); }, 20);
	}

	// Products added from a grid or a product page (WooCommerce swaps in the new fragments).
	$body.on('added_to_cart', function () {
		bump();
		if (!cfg.isCart && !cfg.checkout) { openDrawer(); }
	});

	// WooCommerce asks for the current bag when a page opens. If something is added before that answer arrives, the answer is out of date:
	// show what was just added again and ask once more.
	var asked = 0, changed = 0, latest = null;
	$(document).on('ajaxSend', function (e, xhr, o) { if (/get_refreshed_fragments/.test(o.url)) { asked = Date.now(); } });
	$body.on('added_to_cart removed_from_cart', function (e, fragments) { changed = Date.now(); latest = fragments; });
	$body.on('wc_fragments_refreshed', function () {
		if (!latest || !asked || asked > changed) { return; }
		$.each(latest, function (key, html) { $(key).replaceWith(html); });
		asked = 0; latest = null;
		$body.trigger('wc_fragment_refresh');
	});

	/* ---------- Drawer quantity / remove ---------- */
	function setQty(key, qty, $scope) {
		$scope.addClass('is-busy');
		$.post(endpoint('thread_cart_qty'), { key: key, qty: qty })
			.done(function (res) {
				if (!res || !res.fragments) { window.location.reload(); return; }
				// WooCommerce swaps in the new fragments and stores them for other pages.
				$body.trigger('removed_from_cart', [res.fragments, res.cart_hash, $scope]);
				bump();
				if (cfg.isCart) { $body.trigger('wc_update_cart'); }
			})
			.fail(function () { window.location.reload(); });
	}

	$(document).on('click', '.thread-stepper button', function () {
		var $s = $(this).closest('.thread-stepper');
		var qty = parseInt($s.data('qty'), 10) + parseInt($(this).data('step'), 10);
		var max = parseInt($s.data('max'), 10) || 99;
		if (qty > max) { return; }
		setQty($s.data('key'), Math.max(0, qty), $(this).closest('.thread-minicart-item'));
	});
	$(document).on('click', '.thread-minicart-remove', function () {
		setQty($(this).data('remove'), 0, $(this).closest('.thread-minicart-item'));
	});

	/* ---------- Bag page: steppers update the bag automatically ---------- */
	var timer = null;
	function queueUpdate() {
		clearTimeout(timer);
		timer = setTimeout(function () {
			var $btn = $('.woocommerce-cart-form :input[name="update_cart"]');
			$btn.prop('disabled', false).attr('aria-disabled', 'false').trigger('click');
		}, 550);
	}
	$(document).on('click', '.thread-qty-btn', function () {
		var $input = $(this).closest('.thread-qty').find('input.qty');
		if (!$input.length) { return; }
		var step = parseInt($(this).data('step'), 10);
		var min = parseFloat($input.attr('min')) || 0;
		var max = parseFloat($input.attr('max')) || 99;
		var val = Math.min(max, Math.max(min, (parseFloat($input.val()) || 0) + step));
		if (val === parseFloat($input.val())) { return; }
		$input.val(val).trigger('change');
		$(this).closest('.thread-cart-item').addClass('is-busy');
		queueUpdate();
	});
	$(document).on('change', '.woocommerce-cart-form input.qty', function (e) {
		if (e.originalEvent) { queueUpdate(); } // typed by the shopper
	});

	// WooCommerce re-renders the form after a promo code attempt: keep the promo panel open to show the result.
	$body.on('updated_wc_div applied_coupon_in_cart', function () {
		var $c = $('.thread-coupon');
		if ($c.find('.coupon-error-notice').text().trim() || $('#coupon_code').val()) { $c.prop('open', true); }
	});

	/* ---------- Product page: add to bag without leaving the page ---------- */
	$(document).on('submit', '.thread-pdp form.cart', function (e) {
		var $form = $(this);
		if ($form.hasClass('grouped_form') || $form.closest('.product-type-external').length || !hasDrawer()) { return; }
		var $btn = $form.find('.single_add_to_cart_button');
		var id = parseInt($form.find('input[name="variation_id"]').val(), 10) || parseInt($btn.val() || $form.find('input[name="add-to-cart"]').val(), 10);
		if (!id || $btn.hasClass('disabled') || $btn.hasClass('loading')) { return; }

		e.preventDefault();
		$btn.addClass('loading').prop('disabled', true);
		$.post(endpoint('add_to_cart'), {
			product_id: id,
			quantity: $form.find('input.qty').val() || 1
		}).done(function (res) {
			if (!res || res.error) {
				// Let WooCommerce show its message (e.g. not enough stock).
				var to = (res && res.product_url) || window.location.href.split('#')[0];
				window.location = to + (to.indexOf('?') < 0 ? '?' : '&') + 'note=' + Date.now(); // not from the page cache, so the message shows
				return;
			}
			$body.trigger('added_to_cart', [res.fragments, res.cart_hash, $btn]);
			$btn.addClass('is-added');
			setTimeout(function () { $btn.removeClass('is-added'); }, 1800);
		}).fail(function () {
			// Fall back to a normal form post.
			if (!$form.find('input[name="add-to-cart"]').length) { $form.append($('<input type="hidden" name="add-to-cart">').val(id)); }
			$form[0].submit();
		}).always(function () {
			$btn.removeClass('loading').prop('disabled', false);
		});
	});
})(jQuery);
