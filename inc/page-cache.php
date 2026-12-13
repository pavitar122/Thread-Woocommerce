<?php
/**
 * Page cache: keeps finished pages as files and sends them to visitors before WordPress starts.
 *
 * Loaded by wp-content/advanced-cache.php (copy it from the theme's "server" folder) when wp-config.php has
 * define( 'WP_CACHE', true ). No WordPress functions are available here. inc/speed.php clears the files when the site changes.
 *
 * Never used for: signed-in people, cart, checkout, account, forms, searches, and addresses with unknown parameters.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const THREAD_CACHE_HOURS = 6;    // pages are made again after this time, whatever happens (form checks stay valid for 12 hours)
const THREAD_CACHE_FILES = 2000; // no more files than this, however many filter combinations people try

/** File for this request, or '' when it must come from WordPress. */
function thread_cache_file() {
	if ( 'cli' === PHP_SAPI || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', [ 'GET', 'HEAD' ], true ) ) { return ''; }
	if ( '/index.php' !== substr( (string) ( $_SERVER['SCRIPT_NAME'] ?? '' ), -10 ) || ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) { return ''; }
	foreach ( array_keys( $_COOKIE ) as $c ) { if ( preg_match( '/^(wordpress_logged_in|wordpress_sec|wp-postpass|comment_author)/', (string) $c ) ) { return ''; } }

	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '/' );
	$path = (string) strtok( $uri, '?' );
	if ( strlen( $uri ) > 600 || preg_match( '#/(wp-|xmlrpc|feed|cart|checkout|my-account)|\.\w+$#i', $path ) ) { return ''; }

	// Shop filters make pages of their own; advert tags do not change the page; anything else goes to WordPress.
	$keep = [];
	foreach ( $_GET as $k => $v ) {
		if ( preg_match( '/^(utm_\w+|gclid|fbclid|msclkid|gad_source)$/', (string) $k ) ) { $GLOBALS['thread_cache_read_only'] = true; continue; } // gets the finished page, but its own page is not kept
		if ( ! is_string( $v ) || ! in_array( $k, [ 'orderby', 'filter_color', 'query_type_color', 'filter_size', 'query_type_size', 'min_price', 'max_price', 'on_sale', 'in_stock' ], true ) ) { return ''; }
		$keep[ $k ] = $v;
	}
	ksort( $keep );
	$host  = strtolower( preg_replace( '/[^a-z0-9.:-]/i', '', (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) );
	$https = ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] || 'https' === ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' );
	return dirname( __DIR__, 3 ) . '/cache/thread/' . md5( ( $https ? 's' : '' ) . $host . $path . '?' . http_build_query( $keep ) ) . '.html';
}

/** Newest change to the theme files that shape a page, so edits to the code show at once. */
function thread_cache_code_time() {
	$t = 0;
	foreach ( [ 'functions.php', 'header.php', 'footer.php', 'assets/css/thread.css', 'assets/css/cart.css', 'assets/js/thread.js', 'assets/js/cart.js', 'assets/js/shop.js', 'inc/speed.php', 'inc/shop.php', 'inc/parts.php', 'inc/widgets.php', 'inc/catalogue.php', 'inc/cart.php', 'woocommerce/content-product.php' ] as $f ) { $t = max( $t, (int) @filemtime( dirname( __DIR__ ) . '/' . $f ) ); }
	return $t;
}

/** Keeps the finished page, if it is a normal public page. */
function thread_cache_save( $html ) {
	$file = $GLOBALS['thread_cache_file'] ?? '';
	if ( ! $file || http_response_code() !== 200 || defined( 'DONOTCACHEPAGE' ) || strlen( $html ) < 2000 || false === stripos( substr( $html, -200 ), '</html>' ) ) { return $html; }
	if ( ! function_exists( 'thread_speed_on' ) || ! thread_speed_on() || is_user_logged_in() || ( function_exists( 'wc_notice_count' ) && did_action( 'woocommerce_init' ) && WC()->session && wc_notice_count() ) ) { return $html; }
	foreach ( headers_list() as $h ) { if ( preg_match( '/^(set-cookie:|location:|content-type:(?!\s*text\/html))/i', $h ) ) { return $html; } }
	$dir = dirname( $file );
	if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755, true ) ) { return $html; }
	if ( false !== strpos( (string) $_SERVER['REQUEST_URI'], '?' ) && count( (array) glob( $dir . '/*.html' ) ) >= THREAD_CACHE_FILES ) { return $html; }
	$tmp = $file . '.' . mt_rand() . '.tmp';
	if ( false !== @file_put_contents( $tmp, $html ) && ! @rename( $tmp, $file ) ) { @unlink( $tmp ); }
	return $html;
}

$GLOBALS['thread_cache_file'] = thread_cache_file();
if ( $GLOBALS['thread_cache_file'] ) {
	$thread_time = (int) @filemtime( $GLOBALS['thread_cache_file'] );
	if ( $thread_time > time() - THREAD_CACHE_HOURS * 3600 && $thread_time > thread_cache_code_time() ) {
		$thread_tag = '"' . substr( md5( $GLOBALS['thread_cache_file'] . $thread_time ), 0, 20 ) . '"';
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'Cache-Control: no-cache, must-revalidate' ); // browsers may keep the page, but ask first whether it changed
		header( 'ETag: ' . $thread_tag );
		header( 'X-Thread-Cache: hit' );
		if ( false !== strpos( (string) ( $_SERVER['HTTP_IF_NONE_MATCH'] ?? '' ), trim( $thread_tag, '"' ) ) ) { http_response_code( 304 ); exit; }
		if ( 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) { readfile( $GLOBALS['thread_cache_file'] ); }
		exit;
	}
	// A page made for someone with a bag shows their bag, so it is not kept.
	$thread_own = false;
	foreach ( array_keys( $_COOKIE ) as $thread_c ) { if ( preg_match( '/^(woocommerce_|wp_woocommerce_session)/', (string) $thread_c ) ) { $thread_own = true; } }
	if ( $thread_own || ! empty( $GLOBALS['thread_cache_read_only'] ) ) { $GLOBALS['thread_cache_file'] = ''; } else { ob_start( 'thread_cache_save' ); header( 'X-Thread-Cache: miss' ); }
}
