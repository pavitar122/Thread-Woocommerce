<?php
/**
 * Home page: layout styles and scroll animations for the Elementor home page.
 * The page's sections carry th-* CSS classes (Elementor → Advanced → CSS Classes):
 *   th-reveal (fade up), th-stagger (children one after another), th-split (headline word reveal),
 *   th-hero*, th-bento, th-rail*, th-story*, th-band*, th-review*, th-gallery, th-giant.
 * Styles: assets/css/home.css. Behaviour: assets/js/home.js.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** True inside the Elementor editor's preview frame (no scripted motion there). */
function thread_home_is_editor_preview() {
	return isset( $_GET['elementor-preview'] ) // phpcs:ignore WordPress.Security.NonceVerification
		|| ( did_action( 'elementor/loaded' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) { return; }
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'thread-home', $uri . '/assets/css/home.css', [ 'thread-shop' ], THREAD_ASSET_VERSION );
	if ( ! thread_home_is_editor_preview() ) {
		wp_enqueue_script( 'thread-home', $uri . '/assets/js/home.js', [], THREAD_ASSET_VERSION, true );
	}
}, 25 );

// Opt in to motion before first paint (so content is never shown and then hidden), unless the visitor
// prefers reduced motion. If the script fails to start, everything is shown after 3.5 s.
add_action( 'wp_head', function () {
	if ( ! is_front_page() || thread_home_is_editor_preview() ) { return; }
	echo "<script>(function(d){if(window.matchMedia&&!matchMedia('(prefers-reduced-motion: reduce)').matches){d.classList.add('th-motion');setTimeout(function(){if(!d.classList.contains('th-ready')){d.classList.remove('th-motion');}},3500);}})(document.documentElement);</script>\n";
}, 1 );

// Load the hero photo early.
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
	if ( is_front_page() && false !== strpos( (string) get_post_meta( $attachment->ID, '_thread_source', true ), 's-hero-wide' ) ) {
		$attr['loading']       = 'eager';
		$attr['fetchpriority'] = 'high';
	}
	return $attr;
}, 10, 2 );
