<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'script', 'style' ) );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus( array( 'primary' => 'Primary Menu', 'footer' => 'Footer Menu' ) );
	// Let the free "Ultimate Addons – Header & Footer Builder" plugin supply an Elementor header/footer.
	add_theme_support( 'header-footer-elementor' );
} );

/**
 * True when the current (or given) post is built with Elementor.
 */
function thread_is_elementor_page( $post_id = null ) {
	if ( ! did_action( 'elementor/loaded' ) ) { return false; }
	$post_id = $post_id ? $post_id : get_queried_object_id();
	if ( ! $post_id ) { return false; }
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/**
 * True when an Elementor header/footer template from the Header & Footer Builder plugin is active.
 */
function thread_hfe_active( $type ) {
	if ( 'header' === $type ) { return function_exists( 'hfe_header_enabled' ) && hfe_header_enabled(); }
	if ( 'footer' === $type ) { return function_exists( 'hfe_footer_enabled' ) && hfe_footer_enabled(); }
	return false;
}

define( 'THREAD_ASSET_VERSION', '3.6.5' );
if ( class_exists( 'WooCommerce' ) ) {
	require_once __DIR__ . '/inc/cart.php';
	require_once __DIR__ . '/inc/account.php';
}
require_once __DIR__ . '/inc/home.php';

add_action( 'wp_enqueue_scripts', function () {
	$v = THREAD_ASSET_VERSION;
	wp_enqueue_style( 'thread-elementor', get_stylesheet_uri(), array(), $v );
	wp_enqueue_style( 'thread-shop', get_stylesheet_directory_uri() . '/assets/css/shop.css', array( 'thread-elementor' ), $v );
	wp_enqueue_script( 'thread-interactions', get_stylesheet_directory_uri() . '/assets/js/thread-interactions.js', array(), $v, true );
	wp_enqueue_script( 'thread-shop', get_stylesheet_directory_uri() . '/assets/js/shop.js', array( 'jquery' ), $v, true );
	wp_localize_script( 'thread-interactions', 'threadStore', array( 'shopUrl' => wc_get_page_permalink( 'shop' ) ) );
}, 20 );

add_filter( 'elementor/theme/register_locations', function ( $manager ) { $manager->register_all_core_location(); return $manager; } );
add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'thread-standalone';
	if ( is_singular() && thread_is_elementor_page() ) { $classes[] = 'thread-is-elementor'; }
	return $classes;
} );

/* ------------------------------------------------------------------------
 * Shop & product pages (templates: archive-product.php, single-product.php,
 * woocommerce/content-product.php; styles: assets/css/shop.css)
 * ---------------------------------------------------------------------- */

// Templates print their own headings.
add_filter( 'woocommerce_show_page_title', '__return_false' );

// Grid: 3 columns, 12 per page on shop pages; 4 related products.
add_filter( 'loop_shop_columns', function () { return 3; } );
add_filter( 'loop_shop_per_page', function () { return 12; } );
add_filter( 'woocommerce_output_related_products_args', function ( $args ) { $args['posts_per_page'] = 4; $args['columns'] = 4; return $args; } );
add_filter( 'woocommerce_product_related_products_heading', function () { return 'You may also like'; } );

// Card button label.
add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) {
	return $product->is_type( 'variable' ) && $product->is_purchasable() ? 'Choose size' : $text;
}, 10, 2 );

/** Biggest discount on a product, as a whole percentage (0 when not on sale). */
function thread_discount_percent( $product ) {
	if ( ! $product->is_on_sale() ) { return 0; }
	$best = 0;
	$items = $product->is_type( 'variable' ) ? array_map( 'wc_get_product', $product->get_visible_children() ) : [ $product ];
	foreach ( $items as $p ) {
		if ( ! $p ) { continue; }
		$r = (float) $p->get_regular_price(); $s = (float) $p->get_sale_price();
		if ( $r > 0 && $s > 0 && $s < $r ) { $best = max( $best, round( ( $r - $s ) / $r * 100 ) ); }
	}
	return (int) $best;
}

/** Swatch colour for a pa_color term slug. */
function thread_colour_hex( $slug ) {
	$map = [ 'black' => '#141414', 'white' => '#FFFFFF', 'cream' => '#F1E9DA', 'beige' => '#D8C3A5', 'brown' => '#7A5236', 'rust' => '#B5562F', 'yellow' => '#E7B53C', 'green' => '#6F8A5E', 'blue' => '#3D5A80', 'grey' => '#9A9A9A' ];
	return $map[ $slug ] ?? '#CCCCCC';
}

// Colour swatches inside the colour filter.
add_filter( 'woocommerce_layered_nav_term_html', function ( $html, $term ) {
	if ( 'pa_color' !== $term->taxonomy ) { return $html; }
	$dot = '<span class="thread-swatch" style="--swatch:' . esc_attr( thread_colour_hex( $term->slug ) ) . '"></span>';
	return preg_replace( '/(<a[^>]*>)/', '$1' . $dot, $html, 1 );
}, 10, 2 );

// "On sale" and "In stock only" filters (?on_sale=1, ?in_stock=1).
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( isset( $_GET['on_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$ids = array_merge( [ 0 ], wc_get_product_ids_on_sale() );
		$q->set( 'post__in', $ids );
	}
	if ( isset( $_GET['in_stock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = [ 'key' => '_stock_status', 'value' => 'instock' ];
		$q->set( 'meta_query', $meta );
	}
} );

// Keep the WooCommerce breadcrumb's home label short.
add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) { $d['home'] = 'Home'; return $d; } );

add_action( 'woocommerce_before_cart', function () {
	if ( thread_is_elementor_page() ) { return; }
	echo '<div class="thread-page-heading"><div class="thread-kicker">Your selection</div><h1>Your bag.</h1><p>Almost ready for its next chapter.</p></div>';
} );

add_action( 'woocommerce_before_checkout_form', function () {
	if ( thread_is_elementor_page() ) { return; }
	echo '<div class="thread-page-heading"><div class="thread-kicker">Secure checkout</div><h1>One last step.</h1><p>Complete your order and we will take care of the rest.</p></div>';
} );
