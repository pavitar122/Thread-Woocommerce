<?php
/**
 * Speed. Everything here works by itself and leaves pages alone when it is not sure:
 *
 * - Styles:  leaves out plugin styles the page does not use and joins the rest into one or two small files.
 * - Scripts: the bag and shop scripts load after the page is visible; Elementor's own script only when a widget needs it.
 * - Photos:  every upload gets a lighter WebP copy ("photo.jpg.webp") that pages use instead of the JPG or PNG.
 * - Pages:   inc/page-cache.php keeps finished pages for visitors; this file clears them when something changes.
 *
 * Joined files are kept in uploads/thread-cache, finished pages in wp-content/cache/thread. Both can be deleted at any time.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** True on normal pages for visitors; false in the dashboard, the Elementor editor, feeds and previews. */
function thread_speed_on() {
	static $on = null;
	if ( null === $on ) {
		$on = ! is_admin() && ! wp_doing_ajax() && ! wp_is_json_request() && ! is_feed() && ! is_preview() && ! is_customize_preview() && ! thread_in_preview() && ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );
	}
	return $on;
}

/** Cart, checkout and account keep WooCommerce's scripts exactly as they are, so payment methods added later always work. */
function thread_speed_shop_desk() { return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ); }

/* ------------------------------------------------------------------------
 * What is on this page?
 * ---------------------------------------------------------------------- */

/** Elementor content of this page, its header, footer and template, as stored (JSON text). */
function thread_page_elementor_data() {
	static $data = null;
	if ( null !== $data ) { return $data; }
	$ids = [];
	foreach ( [ 'header' => 'get_hfe_header_id', 'footer' => 'get_hfe_footer_id' ] as $type => $get ) { if ( thread_hfe_active( $type ) && function_exists( $get ) ) { $ids[] = (int) $get(); } }
	if ( function_exists( 'hfe_get_before_footer_id' ) ) { $ids[] = (int) hfe_get_before_footer_id(); }
	if ( function_exists( 'is_product' ) && is_product() ) { $ids[] = (int) get_option( 'thread_product_template' ); }
	elseif ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) { $ids[] = wc_get_page_id( 'shop' ); }
	if ( is_singular() ) { $ids[] = get_queried_object_id(); }
	$data = '';
	foreach ( array_unique( array_filter( $ids ) ) as $id ) { if ( $id > 0 ) { $data .= (string) get_post_meta( $id, '_elementor_data', true ); } }
	return $data;
}

/** Widget types on this page. */
function thread_page_widgets() {
	static $list = null;
	if ( null === $list ) { preg_match_all( '/"widgetType":"([^"]+)"/', thread_page_elementor_data(), $m ); $list = array_values( array_unique( $m[1] ) ); }
	return $list;
}

/** True when nothing on the page needs Elementor's front-end script (sliders, videos, entrance effects… do). */
function thread_page_is_light() {
	static $light = null;
	if ( null !== $light ) { return $light; }
	$plain = [ 'heading', 'text-editor', 'image', 'button', 'icon', 'icon-list', 'icon-box', 'image-box', 'divider', 'spacer', 'shortcode', 'accordion', 'toggle' ];
	$light = true;
	foreach ( thread_page_widgets() as $w ) { if ( 0 !== strpos( $w, 'thread-' ) && ! in_array( $w, $plain, true ) ) { $light = false; } }
	$needs = '/"(?:_?animation(?:_(?:tablet|mobile))?|sticky|background_video_link|background_slideshow_gallery|motion_fx_[a-z_]+|_position_sticky)":"(?!none")[^"]+"|"drop_cap":"yes"|"link_to":"file"|"elType":"e-|"interactions":\s*[\[{]"/';
	if ( preg_match( $needs, thread_page_elementor_data() ) ) { $light = false; }
	return $light = (bool) apply_filters( 'thread_page_is_light', $light );
}

/* ------------------------------------------------------------------------
 * Joined files
 * ---------------------------------------------------------------------- */

/** Local file behind an address, or ''. */
function thread_speed_file( $src ) {
	if ( ! is_string( $src ) || '' === $src ) { return ''; }
	$src = strtok( $src, '?#' );
	if ( 0 === strpos( $src, '//' ) ) { $src = ( is_ssl() ? 'https:' : 'http:' ) . $src; }
	foreach ( [ content_url() => WP_CONTENT_DIR, includes_url() => ABSPATH . WPINC . '/', site_url() => untrailingslashit( ABSPATH ), home_url() => untrailingslashit( ABSPATH ) ] as $url => $dir ) {
		if ( 0 === strpos( $src, $url ) ) { $src = $dir . substr( $src, strlen( $url ) ); break; }
	}
	if ( '/' === $src[0] && ! is_file( $src ) ) { $src = untrailingslashit( ABSPATH ) . $src; }
	return false === strpos( $src, '..' ) && preg_match( '/\.(css|js)$/', $src ) && is_readable( $src ) ? $src : '';
}

/** Writes text into uploads/thread-cache once and returns its address ('' when that is not possible). */
function thread_speed_store( $key, $ext, $make ) {
	$up   = wp_upload_dir( null, false );
	$name = '/thread-cache/' . md5( $key . THREAD_ASSET_VERSION ) . '.' . $ext;
	$file = $up['basedir'] . $name;
	if ( ! is_file( $file ) ) {
		if ( ! wp_mkdir_p( dirname( $file ) ) ) { return ''; }
		$text = $make();
		$tmp  = $file . '.' . wp_rand() . '.tmp';
		if ( '' === $text || false === file_put_contents( $tmp, $text ) ) { return ''; } // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! @rename( $tmp, $file ) ) { @unlink( $tmp ); if ( ! is_file( $file ) ) { return ''; } } // phpcs:ignore
	} elseif ( filemtime( $file ) < time() - WEEK_IN_SECONDS ) { touch( $file ); } // phpcs:ignore
	return $up['baseurl'] . $name;
}

/** One stylesheet's text: full addresses inside url(), no comments, no extra spaces. */
function thread_speed_css( $file, $src ) {
	$css  = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$base = wp_parse_url( strtok( $src, '?' ), PHP_URL_PATH );
	$base = substr( $base, 0, strrpos( $base, '/' ) + 1 );
	$css  = preg_replace_callback( '/url\(\s*(["\']?)(?!data:|https?:|\/|#)([^"\')]+)\1\s*\)/i', function ( $m ) use ( $base ) {
		$path = $base . trim( $m[2] );
		while ( preg_match( '#[^/]+/\.\./#', $path ) ) { $path = preg_replace( '#[^/]+/\.\./#', '', $path, 1 ); }
		return 'url(' . $m[1] . str_replace( './', '', $path ) . $m[1] . ')';
	}, $css );
	return thread_speed_min_css( $css );
}
function thread_speed_min_css( $css ) {
	$css = preg_replace( [ '/@charset[^;]+;/i', '#/\*.*?\*/#s', '/\s+/', '/\s*([{};])\s*/', '/([,>])\s+/', '/;}/' ], [ '', '', ' ', '$1', '$1', '}' ], $css );
	return trim( $css );
}

/* ------------------------------------------------------------------------
 * Styles
 * ---------------------------------------------------------------------- */
// Styles of the widgets on this page belong in the head, before the theme's own, not halfway down the page.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! thread_speed_on() ) { return; }
	foreach ( array_diff( thread_page_widgets(), [ 'text-editor' ] ) as $w ) { if ( wp_style_is( 'widget-' . $w, 'registered' ) ) { wp_enqueue_style( 'widget-' . $w ); } }
}, 15 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! thread_speed_on() ) { return; }
	$widgets = thread_page_widgets();

	// Header & Footer Builder loads the styles and icon fonts of all its widgets on every page.
	$hfe = array_filter( $widgets, function ( $w ) { return 0 !== strpos( $w, 'thread-' ) && ! in_array( $w, [ 'heading', 'text-editor', 'image', 'button', 'icon', 'icon-list', 'icon-box', 'image-box', 'divider', 'spacer', 'shortcode', 'accordion', 'toggle', 'social-icons' ], true ); } );
	if ( ! $hfe ) {
		foreach ( [ 'hfe-widgets-style', 'hfe-woo-product-grid', 'hfe-elementor-icons', 'hfe-icons-list', 'hfe-social-icons', 'hfe-social-share-icons-brands', 'hfe-social-share-icons-fontawesome', 'hfe-nav-menu-icons' ] as $h ) { wp_dequeue_style( $h ); }
		if ( ! is_user_logged_in() ) { wp_dequeue_style( 'elementor-icons' ); }
	}
	// Block editor styles, only where blocks are used.
	$post = is_singular() ? get_post() : null;
	if ( ! $post || ! has_blocks( $post ) ) { foreach ( [ 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'wc-blocks-style' ] as $h ) { wp_dequeue_style( $h ); } }
}, 9990 );

// Emoji: every phone and computer draws them itself.
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
} );

/** Joins the stylesheets of the head. Small files that belong to one page are printed in the page; the rest are shared between pages. */
add_action( 'wp_print_styles', function () {
	if ( ! thread_speed_on() || did_action( 'wp_print_styles' ) > 1 ) { return; }
	$wp = wp_styles();
	$wp->all_deps( $wp->queue );
	$list = $wp->to_do;
	$wp->to_do = [];
	$shared = [ 'elementor-post-' . (int) get_option( 'elementor_active_kit' ) ];
	foreach ( [ 'get_hfe_header_id', 'get_hfe_footer_id' ] as $get ) { if ( function_exists( $get ) ) { $shared[] = 'elementor-post-' . (int) $get(); } }

	// Widget styles straight after the plugin's own file, as Elementor has them on its pages.
	$w = preg_grep( '/^widget-/', $list );
	$k = array_search( $shared[0], $list, true );
	if ( $w && false !== $k ) { $list = array_merge( array_diff( array_slice( $list, 0, $k + 1 ), $w ), $w, array_diff( array_slice( $list, $k + 1 ), $w ) ); }

	$runs = []; $run = [];
	foreach ( $list as $h ) {
		$s     = $wp->registered[ $h ];
		// Block styles: WordPress fills these in itself, sometimes only at the end of the page.
		if ( preg_match( '/^(wp-block-|wp-global-|wp-.*placeholder$|global-styles|classic-theme-styles|core-block)/', $h ) ) { if ( $run ) { $runs[] = $run; $run = []; } $runs[] = $h; continue; }
		$media = is_string( $s->args ) && '' !== $s->args ? $s->args : 'all';
		$after = implode( "\n", array_filter( (array) ( $s->extra['after'] ?? [] ), 'is_string' ) );
		$file  = $s->src && is_string( $s->src ) ? thread_speed_file( $s->src ) : '';
		// Something this code does not know how to join: leave this page's styles to WordPress.
		if ( ! empty( $s->extra['conditional'] ) || ! empty( $s->extra['alt'] ) || ( is_rtl() && ! empty( $s->extra['rtl'] ) ) || ( is_string( $s->src ) && '' !== $s->src && ! $file ) ) { return; }
		$item = [ $h, $file, $s->src, $media, $after, $file ? filemtime( $file ) : 0 ];
		$own  = $file ? ( 0 === strpos( $h, 'widget-' ) || 0 === strpos( $h, 'elementor-post-' ) ) && ! in_array( $h, $shared, true ) && filesize( $file ) < 12000 : ! $run;
		if ( $own ) { if ( $run ) { $runs[] = $run; $run = []; } $runs[] = $item; } else { $run[] = $item; }
		if ( $run && $h === $shared[0] ) { $runs[] = $run; $run = []; } // plugins and theme apart, so every page can share both files
	}
	if ( $run ) { $runs[] = $run; }

	$css = function ( $i ) {
		$t = $i[1] ? thread_speed_css( $i[1], $i[2] ) : '';
		if ( $i[4] ) { $t .= thread_speed_min_css( $i[4] ); }
		return 'all' === $i[3] || '' === $t ? $t : '@media ' . $i[3] . '{' . $t . '}';
	};
	$out = '';
	foreach ( $runs as $r ) {
		if ( is_string( $r ) ) { ob_start(); $wp->do_item( $r ); $out .= ob_get_clean(); continue; }
		if ( ! is_array( $r[0] ) ) { $out .= '<style id="' . esc_attr( $r[0] ) . '-css">' . thread_speed_webp( $css( $r ) ) . "</style>\n"; continue; }
		$url = thread_speed_store( wp_json_encode( $r ), 'css', function () use ( $r, $css ) { return thread_speed_webp( implode( "\n", array_filter( array_map( $css, $r ) ) ) ); } );
		if ( ! $url ) { return; }
		$out .= '<link rel="stylesheet" href="' . esc_url( $url ) . "\">\n";
	}
	$wp->done = array_merge( $wp->done, $list );
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput
}, 9999 );

/* ------------------------------------------------------------------------
 * Scripts
 * ---------------------------------------------------------------------- */

/** Scripts this code may join and postpone. Anything else on the page switches that off. */
const THREAD_LATER = [ 'jquery', 'jquery-core', 'jquery-migrate', 'wc-jquery-blockui', 'wc-js-cookie', 'woocommerce', 'wc-add-to-cart', 'wc-single-product', 'sourcebuster-js', 'wc-order-attribution', 'wc-cart-fragments', 'thread-shop', 'thread-cart', 'underscore', 'wp-util', 'wc-add-to-cart-variation' ];

add_action( 'wp_enqueue_scripts', function () {
	if ( ! thread_speed_on() ) { return; }
	wp_script_add_data( 'thread', 'group', 0 ); // in the head, but it waits for the page (defer)
	wp_script_add_data( 'thread', 'strategy', 'defer' );
	if ( function_exists( 'is_product' ) && ! is_product() ) { wp_dequeue_script( 'thread-shop' ); }
	if ( thread_speed_shop_desk() ) { return; }
	foreach ( THREAD_LATER as $h ) { if ( wp_script_is( $h, 'registered' ) ) { wp_script_add_data( $h, 'group', 1 ); } }
}, 9990 );

add_action( 'wp_print_footer_scripts', function () {
	global $wc_queued_js;
	if ( ! thread_speed_on() || is_user_logged_in() || ! empty( $wc_queued_js ) ) { return; }
	if ( thread_page_is_light() ) { foreach ( [ 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime' ] as $h ) { wp_dequeue_script( $h ); } }
	if ( thread_speed_shop_desk() ) { return; }
	$wp = wp_scripts();
	$wp->all_deps( $wp->queue );
	$list = array_values( array_diff( $wp->to_do, $wp->done ) );
	$wp->to_do = [];
	if ( ! $list || array_diff( $list, THREAD_LATER ) ) { return; } // something unknown: WordPress prints everything as usual

	$parts = []; $vars = '';
	foreach ( $list as $h ) {
		$s    = $wp->registered[ $h ];
		$file = is_string( $s->src ) && '' !== $s->src ? thread_speed_file( $s->src ) : '';
		if ( is_string( $s->src ) && '' !== $s->src && ! $file ) { return; }
		if ( ! empty( $s->extra['data'] ) ) { $vars .= $s->extra['data'] . "\n"; }
		if ( 'jquery-migrate' === $h ) { $file = ''; } // only needed by scripts from before 2016
		$parts[] = [ $h, $file, $file ? filemtime( $file ) : 0, $wp->get_inline_script_data( $h, 'before' ), $wp->get_inline_script_data( $h, 'after' ) ];
	}
	$url = thread_speed_store( wp_json_encode( $parts ), 'js', function () use ( $parts ) {
		$js = '';
		foreach ( $parts as $p ) {
			$js .= ";\n" . $p[3] . ";\n" . ( $p[1] ? preg_replace( '/^\/\/# sourceMappingURL=.*$/m', '', (string) file_get_contents( $p[1] ) ) : '' ) . "\n;" . $p[4]; // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $js;
	} );
	if ( ! $url ) { return; }
	$wp->done = array_merge( $wp->done, $list );
	if ( $vars ) { wp_print_inline_script_tag( $vars ); }
	if ( function_exists( 'is_product' ) && is_product() ) { echo '<script src="' . esc_url( $url ) . '" defer></script>' . "\n"; } // phpcs:ignore WordPress.WP.EnqueuedResources
	else { echo '<script type="text/plain" id="thread-later" data-src="' . esc_url( $url ) . '"></script>' . "\n"; } // thread.js loads it once the page is ready
}, 5 );

/** Accordions without Elementor's script: the first answer is open from the start, so the page does not jump; thread.js does the rest. */
function thread_speed_folds( $html ) {
	return preg_replace_callback( '/(<div class="elementor-accordion".*?)class="elementor-tab-title"(.*?)aria-expanded="false"(.*?)class="elementor-tab-content ([^"]*)"/s', function ( $m ) {
		return $m[1] . 'class="elementor-tab-title elementor-active"' . $m[2] . 'aria-expanded="true"' . $m[3] . 'class="elementor-tab-content elementor-active ' . $m[4] . '" style="display:block"';
	}, $html ) ?? $html;
}

// Point at a link and its page is fetched already, so it opens almost at once.
add_filter( 'wp_speculation_rules_configuration', function ( $c ) { return is_array( $c ) ? [ 'mode' => 'prefetch', 'eagerness' => 'moderate' ] : $c; } );

/* ------------------------------------------------------------------------
 * Photos
 * ---------------------------------------------------------------------- */

/** Makes "photo.jpg.webp" next to a JPG or PNG when that saves at least 10%. */
function thread_make_webp( $file ) {
	if ( ! preg_match( '/\.(jpe?g|png)$/i', $file ) || ! is_file( $file ) || is_file( $file . '.webp' ) || ! function_exists( 'imagewebp' ) ) { return false; }
	$size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $size || $size[0] * $size[1] > 30000000 ) { return false; }
	wp_raise_memory_limit( 'image' );
	$im = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore
	if ( ! $im ) { return false; }
	imagepalettetotruecolor( $im ); imagealphablending( $im, false ); imagesavealpha( $im, true );
	$ok = imagewebp( $im, $file . '.webp', 79 );
	imagedestroy( $im );
	if ( ! $ok || filesize( $file . '.webp' ) > filesize( $file ) * .9 ) { wp_delete_file( $file . '.webp' ); return false; }
	return true;
}

/** All files of one photo: the original and its smaller sizes. */
function thread_photo_files( $id, $meta = null ) {
	$main = get_attached_file( $id );
	$meta = $meta ?: wp_get_attachment_metadata( $id );
	if ( ! $main || ! is_array( $meta ) ) { return []; }
	$files = [ $main ];
	foreach ( (array) ( $meta['sizes'] ?? [] ) as $s ) { $files[] = dirname( $main ) . '/' . $s['file']; }
	return array_unique( $files );
}
add_filter( 'wp_generate_attachment_metadata', function ( $meta, $id ) { foreach ( thread_photo_files( $id, $meta ) as $f ) { thread_make_webp( $f ); } return $meta; }, 99, 2 );
add_action( 'delete_attachment', function ( $id ) { foreach ( thread_photo_files( $id ) as $f ) { if ( is_file( $f . '.webp' ) ) { wp_delete_file( $f . '.webp' ); } } } );

/** Swaps photo addresses in any text (HTML, CSS, JSON) for their WebP copies, where those exist. */
function thread_speed_webp( $text ) {
	static $known = [], $up = null;
	if ( null === $up ) { $up = wp_upload_dir( null, false ); }
	if ( ! is_string( $text ) || false === stripos( $text, 'uploads' ) ) { return $text; }
	$base = str_replace( '/', '\\\\?/', preg_quote( preg_replace( '#^https?:#', '', $up['baseurl'] ), '~' ) );
	return preg_replace_callback( '~(?<!content="http:)(?<!content="https:)(' . $base . ')([^"\'\s<>()&,?]+\.(?:jpe?g|png))(?![\w.])~i', function ( $m ) use ( &$known, $up ) {
		$path = str_replace( '\\', '', $m[2] );
		if ( ! isset( $known[ $path ] ) ) { $known[ $path ] = false === strpos( $path, '..' ) && is_file( $up['basedir'] . rawurldecode( $path ) . '.webp' ); }
		return $known[ $path ] ? $m[0] . '.webp' : $m[0];
	}, $text ) ?? $text;
}
/** Last step before a page is sent. */
function thread_speed_page( $html ) {
	if ( false === stripos( $html, '</html>' ) ) { return $html; }
	// Photos from the editor or Elementor's Image widget wait until they are needed, except the main one of the page.
	$html = preg_replace( '/<img(?=[^>]*\bwp-image-\d)(?![^>]*\sloading=)(?![^>]*fetchpriority="high")/', '<img loading="lazy"', $html ) ?? $html;
	if ( false === strpos( $html, 'elementor/assets/js/frontend' ) ) { $html = thread_speed_folds( $html ); }
	return thread_speed_webp( $html );
}
add_action( 'template_redirect', function () { if ( thread_speed_on() ) { ob_start( 'thread_speed_page' ); } }, 0 );
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) { return array_map( 'thread_speed_webp', $f ); }, 999 );

/* ------------------------------------------------------------------------
 * Finished pages (see inc/page-cache.php)
 * ---------------------------------------------------------------------- */

/** Forgets all finished pages. */
function thread_cache_clear() {
	foreach ( (array) glob( WP_CONTENT_DIR . '/cache/thread/*.html' ) as $f ) { @unlink( $f ); } // phpcs:ignore
	foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/thread-cache/*.{css,js}', GLOB_BRACE ) as $f ) { if ( filemtime( $f ) < time() - MONTH_IN_SECONDS ) { @unlink( $f ); } } // phpcs:ignore
}
/** Clears once, at the end of the request, however many things changed. */
function thread_cache_stale() {
	static $set = false;
	if ( ! $set ) { $set = true; add_action( 'shutdown', 'thread_cache_clear', 1 ); }
}
foreach ( [
	'deleted_post', 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status',
	'wc_after_products_starting_sales', 'wc_after_products_ending_sales', 'created_term', 'edited_term', 'delete_term', 'updated_term_meta', 'added_term_meta', 'wp_update_nav_menu', 'switch_theme', 'customize_save_after', 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete',
	'elementor/core/files/clear_cache', 'elementor/document/after_save', 'comment_post', 'transition_comment_status', 'wp_update_attachment_metadata', 'permalink_structure_changed',
] as $hook ) { add_action( $hook, function ( $v = null ) { thread_cache_stale(); return $v; } ); }
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ( 'publish' === $new || 'publish' === $old ) && ( is_post_type_viewable( $post->post_type ) || in_array( $post->post_type, [ 'product_variation', 'nav_menu_item', 'elementor-hf', 'elementor_library', 'wp_global_styles' ], true ) ) ) { thread_cache_stale(); }
}, 10, 3 );
add_action( 'updated_option', function ( $name ) {
	if ( preg_match( '/^(blog|site_icon|thread_|theme_mods_|page_|show_on_front|posts_per_page|date_format|time_format|permalink|sidebars_widgets|widget_|stylesheet|template|elementor_(active_kit|css|experiment|font|disable)|hfe_|woocommerce_(currency|price|tax|calc|stock|hide|notify|enable|default|shop|cart|checkout|myaccount|terms|free|manage))/', $name ) ) { thread_cache_stale(); }
} );

// "Refresh site" in the admin bar, for the rare case a page still looks old.
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( current_user_can( 'manage_options' ) ) { $bar->add_node( [ 'id' => 'thread-cache', 'title' => 'Refresh site', 'href' => wp_nonce_url( admin_url( 'admin-post.php?action=thread_cache' ), 'thread_cache' ), 'meta' => [ 'title' => 'Shows visitors the newest version of every page' ] ] ); }
}, 90 );
add_action( 'admin_post_thread_cache', function () {
	check_admin_referer( 'thread_cache' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'You are not allowed to do this.' ); }
	thread_cache_clear();
	wp_safe_redirect( wp_get_referer() ?: admin_url() ); exit;
} );
