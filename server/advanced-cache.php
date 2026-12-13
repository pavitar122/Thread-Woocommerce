<?php
/**
 * Switches on the Thread page cache. Copy this file to wp-content/advanced-cache.php and put
 *     define( 'WP_CACHE', true );
 * in wp-config.php. WordPress then runs it before everything else. The work is done in the theme's inc/page-cache.php.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$thread_page_cache = WP_CONTENT_DIR . '/themes/thread-elementor/inc/page-cache.php';
if ( is_file( $thread_page_cache ) ) { require $thread_page_cache; }
unset( $thread_page_cache );
