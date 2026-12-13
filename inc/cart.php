<?php
/**
 * Cart: header bag icon, slide-out mini cart, live fragments, free-shipping progress.
 * Templates: woocommerce/cart/*.php. Styles: assets/css/cart.css. Script: assets/js/cart.js.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const THREAD_FREE_SHIP = 1999;

/** Amount counted towards free shipping (subtotal after coupons), as WooCommerce's free-shipping rule does. */
function thread_free_ship_total() {
	if ( ! WC()->cart ) { return 0; }
	$total = (float) WC()->cart->get_displayed_subtotal();
	$total -= (float) WC()->cart->get_discount_total();
	if ( WC()->cart->display_prices_including_tax() ) { $total -= (float) WC()->cart->get_discount_tax(); }
	return max( 0, $total );
}

/** Free-shipping progress bar. */
function thread_free_ship_html() {
	if ( ! WC()->cart || WC()->cart->is_empty() ) { return ''; }
	$total = thread_free_ship_total();
	$left  = THREAD_FREE_SHIP - $total;
	$pct   = min( 100, round( $total / THREAD_FREE_SHIP * 100 ) );
	$msg   = $left > 0
		? sprintf( 'You are <strong>%s</strong> away from free delivery', wc_price( $left ) )
		: '<strong>You have unlocked free delivery</strong>';
	return sprintf(
		'<div class="thread-freeship%s"><p>%s</p><div class="thread-freeship-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%d"><span style="width:%d%%"></span></div></div>',
		$left > 0 ? '' : ' is-done',
		wp_kses_post( $msg ),
		$pct,
		$pct
	);
}

/** Item details used by the bag page and the mini cart. */
function thread_cart_item_info( $cart_item ) {
	$product = $cart_item['data'];
	$parent  = wc_get_product( $cart_item['product_id'] );
	$size    = '';
	if ( ! empty( $cart_item['variation']['attribute_pa_size'] ) ) {
		$term = get_term_by( 'slug', $cart_item['variation']['attribute_pa_size'], 'pa_size' );
		$size = $term ? $term->name : strtoupper( $cart_item['variation']['attribute_pa_size'] );
	}
	$colours = wc_get_product_terms( $cart_item['product_id'], 'pa_color', [ 'fields' => 'all' ] );
	$cats    = get_the_terms( $cart_item['product_id'], 'product_cat' );
	return [
		'name'    => $parent ? $parent->get_name() : $product->get_name(),
		'link'    => $product->is_visible() ? $product->get_permalink( $cart_item ) : '',
		'size'    => $size,
		'colour'  => ( $colours && ! is_wp_error( $colours ) ) ? $colours[0] : null,
		'cat'     => ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '',
		'image'   => $product->get_image( 'woocommerce_single', [ 'loading' => 'lazy' ] ),
		'regular' => $product->is_on_sale() ? (float) $product->get_regular_price() : 0,
	];
}

function thread_bag_svg( $size = 22 ) {
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 8h13l-.9 11.2a2 2 0 0 1-2 1.8H8.4a2 2 0 0 1-2-1.8L5.5 8Z"/><path d="M9 10.5V7a3 3 0 0 1 6 0v3.5"/></svg>';
}

function thread_bag_count_html() {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="thread-bag-count' . ( $n ? '' : ' is-empty' ) . '" aria-hidden="true">' . esc_html( $n ) . '</span>';
}

/** Header bag icon: [thread_cart_icon] (placed in the Elementor header). */
add_shortcode( 'thread_cart_icon', function () {
	if ( ! function_exists( 'WC' ) ) { return ''; }
	return sprintf(
		'<a href="%s" class="thread-bag" data-minicart-open aria-label="%s">%s%s</a>',
		esc_url( wc_get_cart_url() ),
		esc_attr__( 'Open your bag', 'thread-elementor' ),
		thread_bag_svg(),
		thread_bag_count_html()
	);
} );

/** Inner HTML of the slide-out mini cart (refreshed as a fragment). */
function thread_minicart_inner() {
	$cart  = WC()->cart;
	$count = $cart ? $cart->get_cart_contents_count() : 0;
	ob_start();
	?>
	<div class="thread-minicart-inner">
		<div class="thread-minicart-head">
			<h2>Your bag<?php if ( $count ) : ?> <span><?php echo esc_html( $count ); ?></span><?php endif; ?></h2>
			<button type="button" class="thread-minicart-close" data-minicart-close aria-label="<?php esc_attr_e( 'Close bag', 'thread-elementor' ); ?>">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>
			</button>
		</div>

		<?php if ( ! $cart || $cart->is_empty() ) : ?>
			<div class="thread-minicart-empty">
				<span class="thread-minicart-empty-icon"><?php echo thread_bag_svg( 34 ); // phpcs:ignore ?></span>
				<h3>Your bag is empty</h3>
				<p>Find something you will wear again and again.</p>
				<a class="thread-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Start shopping</a>
				<?php
				$cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
				if ( $cats && ! is_wp_error( $cats ) ) :
					?>
					<div class="thread-minicart-cats">
						<?php foreach ( $cats as $c ) : ?><a href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<?php echo thread_free_ship_html(); // phpcs:ignore ?>
			<ul class="thread-minicart-items">
				<?php
				foreach ( $cart->get_cart() as $key => $item ) :
					$product = $item['data'];
					if ( ! $product || ! $product->exists() || $item['quantity'] < 1 ) { continue; }
					$info = thread_cart_item_info( $item );
					$max  = $product->get_max_purchase_quantity();
					?>
					<li class="thread-minicart-item" data-key="<?php echo esc_attr( $key ); ?>">
						<a class="thread-minicart-thumb" href="<?php echo esc_url( $info['link'] ); ?>"><?php echo $info['image']; // phpcs:ignore ?></a>
						<div class="thread-minicart-info">
							<div class="thread-minicart-row">
								<a class="thread-minicart-name" href="<?php echo esc_url( $info['link'] ); ?>"><?php echo esc_html( $info['name'] ); ?></a>
								<span class="thread-minicart-price"><?php echo $cart->get_product_subtotal( $product, $item['quantity'] ); // phpcs:ignore ?></span>
							</div>
							<p class="thread-minicart-attrs">
								<?php if ( $info['size'] ) : ?><span>Size <?php echo esc_html( $info['size'] ); ?></span><?php endif; ?>
								<?php if ( $info['colour'] ) : ?><span><i class="thread-swatch" style="--swatch:<?php echo esc_attr( thread_colour_hex( $info['colour']->slug ) ); ?>"></i><?php echo esc_html( $info['colour']->name ); ?></span><?php endif; ?>
							</p>
							<div class="thread-minicart-row">
								<div class="thread-stepper" data-key="<?php echo esc_attr( $key ); ?>" data-qty="<?php echo esc_attr( $item['quantity'] ); ?>" data-max="<?php echo esc_attr( $max > 0 ? $max : 99 ); ?>">
									<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'thread-elementor' ); ?>">−</button>
									<span aria-live="polite"><?php echo esc_html( $item['quantity'] ); ?></span>
									<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'thread-elementor' ); ?>" <?php disabled( $max > 0 && $item['quantity'] >= $max ); ?>>+</button>
								</div>
								<button type="button" class="thread-minicart-remove" data-remove="<?php echo esc_attr( $key ); ?>">Remove</button>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="thread-minicart-foot">
				<div class="thread-minicart-total"><span>Subtotal</span><strong><?php echo $cart->get_cart_subtotal(); // phpcs:ignore ?></strong></div>
				<p class="thread-minicart-note">Delivery and any promo codes are applied in your bag and at checkout.</p>
				<div class="thread-minicart-actions">
					<a class="thread-btn is-outline" href="<?php echo esc_url( wc_get_cart_url() ); ?>">View bag</a>
					<a class="thread-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">Checkout</a>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

// Drawer shell, printed once per page (not on checkout, where it would distract).
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'WC' ) || is_checkout() ) { return; }
	?>
	<div class="thread-minicart-backdrop" data-minicart-close></div>
	<aside class="thread-minicart" id="thread-minicart" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Your bag', 'thread-elementor' ); ?>" tabindex="-1">
		<?php echo thread_minicart_inner(); // phpcs:ignore ?>
	</aside>
	<?php
} );

// Keep the icon count and drawer in sync after AJAX cart changes.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['span.thread-bag-count']       = thread_bag_count_html();
	$fragments['div.thread-minicart-inner']   = thread_minicart_inner();
	return $fragments;
} );

// Quantity change / remove from the drawer: ?wc-ajax=thread_cart_qty.
add_action( 'wc_ajax_thread_cart_qty', function () {
	$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$qty = isset( $_POST['qty'] ) ? max( 0, (int) $_POST['qty'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $key && WC()->cart->get_cart_item( $key ) ) {
		if ( 0 === $qty ) {
			WC()->cart->remove_cart_item( $key );
		} else {
			WC()->cart->set_quantity( $key, $qty, true );
		}
	}
	WC_AJAX::get_refreshed_fragments();
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'WC' ) ) { return; }
	$v   = THREAD_ASSET_VERSION;
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_script( 'wc-cart-fragments' );
	wp_enqueue_script( 'wc-add-to-cart' );
	wp_enqueue_style( 'thread-cart', $uri . '/assets/css/cart.css', [ 'thread' ], $v );
	if ( is_checkout() ) { wp_enqueue_style( 'thread-checkout', $uri . '/assets/css/checkout.css', [ 'thread' ], $v ); }
	wp_enqueue_script( 'thread-cart', $uri . '/assets/js/cart.js', [ 'jquery', 'wc-cart-fragments', 'wc-add-to-cart' ], $v, true );
	wp_localize_script( 'thread-cart', 'threadCart', [
		'ajax'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
		'isCart'   => is_cart(),
		'checkout' => is_checkout(),
	] );
}, 25 );

/* ------------------------------------------------------------------------
 * Bag page
 * ---------------------------------------------------------------------- */

// The bag page lays out cross-sells itself, below the bag.
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );

/** Products to suggest under the bag: cross-sells first, then featured pieces not already in the bag. */
function thread_cart_suggestions( $limit = 4 ) {
	$in_cart = [];
	$ids     = [];
	if ( WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) { $in_cart[] = (int) $item['product_id']; }
		$ids = array_diff( WC()->cart->get_cross_sells(), $in_cart );
	}
	if ( count( $ids ) < $limit ) {
		$more = wc_get_products( [
			'status'   => 'publish',
			'limit'    => $limit * 2,
			'featured' => true,
			'exclude'  => array_merge( $in_cart, $ids ),
			'orderby'  => 'rand',
			'return'   => 'ids',
		] );
		$ids = array_merge( $ids, $more );
	}
	return array_slice( array_values( array_unique( $ids ) ), 0, $limit );
}

function thread_cart_suggestions_html( $title ) {
	$ids = thread_cart_suggestions( 4 );
	if ( ! $ids ) { return; }
	echo '<section class="thread-cart-suggest"><h2>' . esc_html( $title ) . '</h2>';
	wc_set_loop_prop( 'name', 'thread-cart-suggest' );
	wc_set_loop_prop( 'columns', 4 );
	woocommerce_product_loop_start();
	foreach ( $ids as $id ) {
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $GLOBALS['post'] );
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	wp_reset_postdata();
	echo '</section>';
}


/* ------------------------------------------------------------------------
 * Shipping
 * ---------------------------------------------------------------------- */

add_filter( 'woocommerce_shipping_package_name', function () { return 'Delivery'; } );

// "Express delivery (1–2 days)  ₹199" instead of "Express delivery (1–2 days): ₹199".
add_filter( 'woocommerce_cart_shipping_method_full_label', function ( $label, $method ) {
	$cost = (float) $method->cost;
	if ( WC()->cart && WC()->cart->display_prices_including_tax() ) { $cost += (float) $method->get_shipping_tax(); }
	$price = $cost > 0 ? wc_price( $cost ) : 'Free';
	return esc_html( $method->get_label() ) . ' <span class="thread-rate' . ( $cost > 0 ? '' : ' is-free' ) . '">' . $price . '</span>';
}, 10, 2 );

/* ------------------------------------------------------------------------
 * When free delivery applies, hide the paid standard rate.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$has_free = false;
	foreach ( $rates as $rate ) { if ( 'free_shipping' === $rate->get_method_id() ) { $has_free = true; break; } }
	if ( ! $has_free ) { return $rates; }
	$standard = (int) get_option( 'thread_standard_rate_instance' );
	foreach ( $rates as $id => $rate ) {
		if ( 'flat_rate' === $rate->get_method_id() && (int) $rate->get_instance_id() === $standard ) { unset( $rates[ $id ] ); }
	}
	return $rates;
}, 100 );

/** Checkout: a small photo beside each piece in the order summary. */
add_filter( 'woocommerce_cart_item_name', function ( $name, $item ) {
	if ( ! is_checkout() || empty( $item['data'] ) ) { return $name; }
	return '<span class="co-i">' . $item['data']->get_image( 'woocommerce_thumbnail', [ 'alt' => '' ] ) . '<span>' . $name . '</span></span>';
}, 20, 2 );
