<?php
/**
 * Thread theme. The pages are built in Elementor with the "Thread" widgets (inc/widgets.php);
 * the theme supplies the design, the widgets and the WooCommerce wiring. See README.md.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'THREAD_ASSET_VERSION', '5.3.1' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'script', 'style' ] );
	add_theme_support( 'woocommerce' );
	register_nav_menus( [ 'primary' => 'Header links', 'footer' => 'Extra links (phone menu)' ] );
	// Let the free "Ultimate Addons – Header & Footer Builder" plugin supply the Elementor header and footer.
	add_theme_support( 'header-footer-elementor' );
} );

/** True when the current (or given) post is built with Elementor. */
function thread_is_elementor_page( $post_id = null ) {
	if ( ! did_action( 'elementor/loaded' ) ) { return false; }
	$post_id = $post_id ? $post_id : get_queried_object_id();
	if ( ! $post_id ) { return false; }
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/** True when an Elementor header/footer from the Header & Footer Builder is active. */
function thread_hfe_active( $type ) {
	if ( 'header' === $type ) { return function_exists( 'hfe_header_enabled' ) && hfe_header_enabled(); }
	if ( 'footer' === $type ) { return function_exists( 'hfe_footer_enabled' ) && hfe_footer_enabled(); }
	return false;
}

/** True inside the Elementor editor's preview (no scroll animations there, so everything stays visible). */
function thread_in_preview() {
	return isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

require_once __DIR__ . '/inc/brand.php';
require_once __DIR__ . '/inc/contact.php';
require_once __DIR__ . '/inc/speed.php';
if ( class_exists( 'WooCommerce' ) ) {
	require_once __DIR__ . '/inc/catalogue.php';
	require_once __DIR__ . '/inc/parts.php';
	require_once __DIR__ . '/inc/cart.php';
	require_once __DIR__ . '/inc/shop.php';
	require_once __DIR__ . '/inc/account.php';
	require_once __DIR__ . '/inc/add-product.php';
	add_action( 'elementor/init', function () { require_once __DIR__ . '/inc/widgets.php'; } );
}

/* ------------------------------------------------------------------------
 * Styles, scripts, fonts
 * ---------------------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
	$v   = THREAD_ASSET_VERSION;
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'thread', $uri . '/assets/css/thread.css', [], $v );
	wp_enqueue_script( 'thread', $uri . '/assets/js/thread.js', [], $v, true );
	wp_enqueue_script( 'thread-shop', $uri . '/assets/js/shop.js', [ 'jquery' ], $v, true );
	wp_localize_script( 'thread', 'threadStore', [ 'ajax' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '', 'edit' => thread_in_preview() ] );
}, 20 );

// The design's font (Jost) comes from assets/fonts, so Elementor does not have to load it from Google.
add_filter( 'elementor/fonts/groups', function ( $g ) { return [ 'thread' => 'Thread' ] + $g; } );
add_filter( 'elementor/fonts/additional_fonts', function ( $f ) { $f['Jost'] = 'thread'; return $f; } );

// Hide-then-reveal only when the script can run and the visitor is fine with motion. If the script fails, everything shows after 3 s.
add_action( 'wp_head', function () {
	if ( thread_in_preview() ) { return; }
	echo "<script>(function(d){if(!matchMedia('(prefers-reduced-motion: reduce)').matches){d.classList.add('mo');setTimeout(function(){d.classList.contains('mo-ok')||d.classList.remove('mo')},3000)}})(document.documentElement)</script>\n";
}, 1 );

add_filter( 'elementor/theme/register_locations', function ( $manager ) { $manager->register_all_core_location(); return $manager; } );
add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'th';
	if ( is_singular() && thread_is_elementor_page() ) { $classes[] = 'th-el'; }
	return $classes;
} );

// Search covers products and journal stories, never whole pages.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) { $q->set( 'post_type', 'post' ); $q->set( 'posts_per_page', 6 ); }
}, 99 );
add_filter( 'excerpt_length', function () { return 24; } );
add_filter( 'excerpt_more', function () { return '…'; } );
