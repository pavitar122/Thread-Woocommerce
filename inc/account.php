<?php
/**
 * My account: menu, icons, helpers.
 * Templates: woocommerce/myaccount/*.php. Styles: assets/css/account.css.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Menu: friendlier labels; no Downloads (the store sells no digital products). */
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	unset( $items['downloads'] );
	$labels = [
		'dashboard'       => 'Overview',
		'orders'          => 'Orders',
		'edit-address'    => 'Addresses',
		'payment-methods' => 'Payment methods',
		'edit-account'    => 'Account details',
		'customer-logout' => 'Sign out',
	];
	foreach ( $labels as $key => $label ) {
		if ( isset( $items[ $key ] ) ) { $items[ $key ] = $label; }
	}
	return $items;
}, 20 );

/** Line icons for the account menu and tiles. */
function thread_account_icon( $key, $size = 20 ) {
	$paths = [
		'dashboard'       => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
		'orders'          => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
		'edit-address'    => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'payment-methods' => '<rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20M6 15h4"/>',
		'edit-account'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'customer-logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
		'help'            => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14"/><circle cx="12" cy="17.5" r=".6" fill="currentColor"/>',
		'returns'         => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>',
		'arrow'           => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'check'           => '<path d="M20 6 9 17l-5-5"/>',
	];
	$p = $paths[ $key ] ?? $paths['dashboard'];
	return '<svg class="thread-ico" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Initials for the account avatar. */
function thread_account_initials( WP_User $user ) {
	$name = trim( $user->first_name . ' ' . $user->last_name );
	if ( '' === $name ) { $name = $user->display_name ?: $user->user_email; }
	$parts = preg_split( '/[\s@._-]+/', $name, -1, PREG_SPLIT_NO_EMPTY );
	$out   = '';
	foreach ( array_slice( $parts, 0, 2 ) as $p ) { $out .= mb_strtoupper( mb_substr( $p, 0, 1 ) ); }
	return $out ?: 'T';
}

/** First name, or a sensible fallback. */
function thread_account_first_name( WP_User $user ) {
	return $user->first_name ?: ( $user->display_name ?: 'there' );
}

/** Status pill for an order. */
function thread_order_status_pill( WC_Order $order ) {
	$status = $order->get_status();
	return '<span class="thread-status is-' . esc_attr( $status ) . '">' . esc_html( wc_get_order_status_name( $status ) ) . '</span>';
}

/** Small product images for an order (max $max, plus a "+n" counter). */
function thread_order_thumbs( WC_Order $order, $max = 4 ) {
	$items = array_values( $order->get_items() );
	$html  = '<div class="thread-order-thumbs">';
	foreach ( array_slice( $items, 0, $max ) as $item ) {
		$product = $item->get_product();
		$img     = $product ? $product->get_image( 'woocommerce_thumbnail', [ 'alt' => $item->get_name(), 'loading' => 'lazy' ] ) : wc_placeholder_img( 'woocommerce_thumbnail' );
		$html   .= '<span class="thread-order-thumb" title="' . esc_attr( $item->get_name() ) . '">' . $img . '</span>';
	}
	if ( count( $items ) > $max ) {
		$html .= '<span class="thread-order-thumb is-more">+' . ( count( $items ) - $max ) . '</span>';
	}
	return $html . '</div>';
}

/** Photo for the sign-in screen (one of the site's lifestyle photos). */
function thread_account_photo_html() {
	$id = (int) get_transient( 'thread_account_photo' );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		$found = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => [ [ 'key' => '_wp_attached_file', 'value' => 'thread-s-lookbook-coat', 'compare' => 'LIKE' ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
		] );
		$id = $found ? (int) $found[0] : 0;
		set_transient( 'thread_account_photo', $id, DAY_IN_SECONDS );
	}
	return $id ? wp_get_attachment_image( $id, 'large', false, [ 'class' => 'thread-auth-img', 'loading' => 'eager' ] ) : '';
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_account_page() ) { return; }
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'thread-account', $uri . '/assets/css/account.css', [ 'thread-shop' ], THREAD_ASSET_VERSION );
	wp_enqueue_script( 'thread-account', $uri . '/assets/js/account.js', [], THREAD_ASSET_VERSION, true );
}, 25 );

// The account templates print their own greeting and order header.
add_filter( 'body_class', function ( $classes ) {
	if ( is_account_page() ) { $classes[] = is_user_logged_in() ? 'thread-account-in' : 'thread-account-out'; }
	return $classes;
} );

// Page titles for the address and account-details screens (their templates stay WooCommerce's own).
add_action( 'woocommerce_account_edit-address_endpoint', function ( $type ) {
	if ( ! $type ) { echo '<h1 class="thread-account-title">Addresses</h1>'; }
}, 5 );
add_action( 'woocommerce_account_edit-account_endpoint', function () {
	echo '<h1 class="thread-account-title">Account details</h1>';
}, 5 );
add_filter( 'woocommerce_my_account_my_address_description', function () {
	return 'Saved addresses are filled in for you at checkout.';
} );
add_filter( 'woocommerce_my_account_get_addresses', function ( $addresses ) {
	if ( isset( $addresses['shipping'] ) ) { $addresses['shipping'] = 'Delivery address'; }
	return $addresses;
} );

// Forgot-password screen: heading, friendlier copy and a way back.
add_filter( 'woocommerce_lost_password_message', function () {
	return '<span class="thread-reset-title">Forgot your password?</span>Enter the email address you use for Thread and we will send you a link to set a new one.';
} );
add_action( 'woocommerce_after_lost_password_form', function () {
	echo '<p class="thread-reset-back"><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">← Back to sign in</a></p>';
} );
add_filter( 'woocommerce_my_account_edit_address_title', function ( $title, $type ) {
	return 'shipping' === $type ? 'Delivery address' : $title;
}, 10, 2 );
