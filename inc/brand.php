<?php
/**
 * Brand: the logo options, the browser/phone icon and the Thread → Logo screen.
 * Logo files: assets/logos/{key}-word.svg, {key}-mark.svg, {key}-180.png. The chosen key is stored in the option "thread_logo".
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** All logo options: key => [ name, idea ]. */
function thread_logo_options() {
	static $options = null;
	if ( null === $options ) {
		$file    = get_stylesheet_directory() . '/assets/logos/options.json';
		$options = is_readable( $file ) ? (array) json_decode( file_get_contents( $file ), true ) : []; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $options;
}

/** The chosen logo. Adding ?try-logo=needle to any address shows another one on that page only; nothing is saved. */
function thread_logo_key() {
	$try = isset( $_GET['try-logo'] ) ? sanitize_key( wp_unslash( $_GET['try-logo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $try && ! is_admin() && isset( thread_logo_options()[ $try ] ) ) { return $try; }
	$key = (string) get_option( 'thread_logo', 'loose' );
	return isset( thread_logo_options()[ $key ] ) ? $key : 'loose';
}

/**
 * The logo as inline SVG.
 *
 * @param string $part 'word' or 'mark'.
 * @param string $key  Logo option (default: the chosen one).
 * @param bool   $hide Hide from screen readers (when the link around it already has a label).
 */
function thread_logo_svg( $part = 'word', $key = '', $hide = false ) {
	static $cache = [];
	$key  = $key && isset( thread_logo_options()[ $key ] ) ? $key : thread_logo_key();
	$part = 'mark' === $part ? 'mark' : 'word';
	$id   = $key . '-' . $part;
	if ( ! isset( $cache[ $id ] ) ) {
		$file         = get_stylesheet_directory() . '/assets/logos/' . $id . '.svg';
		$cache[ $id ] = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $hide ? str_replace( 'role="img" aria-label="Thread"', 'aria-hidden="true" focusable="false"', $cache[ $id ] ) : $cache[ $id ];
}

/* Browser tab and phone home-screen icon follow the chosen logo (unless a Site Icon is set in the Customizer). */
function thread_icon_links() {
	if ( has_site_icon() ) { return; }
	$base = get_stylesheet_directory_uri() . '/assets/logos/' . thread_logo_key();
	printf( "<link rel=\"icon\" type=\"image/svg+xml\" href=\"%s\">\n<link rel=\"apple-touch-icon\" href=\"%s\">\n", esc_url( $base . '-mark.svg' ), esc_url( $base . '-180.png' ) );
}
add_action( 'wp_head', 'thread_icon_links', 2 );
add_action( 'admin_head', 'thread_icon_links' );
add_action( 'login_head', 'thread_icon_links' );

/* ------------------------------------------------------------------------
 * Admin: the "Thread" menu and its Logo screen
 * ---------------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M2 3h16v5h-5.500v10h-5V8H2z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	add_menu_page( 'Thread', 'Thread', 'edit_products', 'thread', 'thread_add_product_screen', $icon, 3 );
	add_submenu_page( 'thread', 'Add a product', 'Add a product', 'edit_products', 'thread', 'thread_add_product_screen' );
	add_submenu_page( 'thread', 'All products', 'All products', 'edit_products', 'edit.php?post_type=product' );
	add_submenu_page( 'thread', 'Logo', 'Logo', 'manage_options', 'thread-logo', 'thread_logo_screen' );
}, 9 );

add_action( 'admin_post_thread_logo', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Sorry, you cannot change the logo.' ); }
	check_admin_referer( 'thread_logo' );
	$key = isset( $_POST['logo'] ) ? sanitize_key( $_POST['logo'] ) : '';
	if ( isset( thread_logo_options()[ $key ] ) ) { update_option( 'thread_logo', $key ); }
	wp_safe_redirect( admin_url( 'admin.php?page=thread-logo&saved=1' ) );
	exit;
} );

function thread_logo_screen() {
	$now = thread_logo_key();
	?>
	<div class="wrap tha">
		<h1>Choose your logo</h1>
		<p class="tha-lead">Pick one and it changes everywhere at once: the header, the menu, the footer, and the browser and phone icon.</p>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( thread_logo_options()[ $now ]['name'] ); ?> is now your logo. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">See it on the site</a></p></div>
		<?php endif; ?>
		<form class="tha-logos" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="thread_logo"><?php wp_nonce_field( 'thread_logo' ); ?>
			<?php foreach ( thread_logo_options() as $key => $o ) : ?>
				<article class="<?php echo $key === $now ? 'on' : ''; ?>">
					<div class="tha-l"><?php echo thread_logo_svg( 'word', $key, true ); // phpcs:ignore ?></div>
					<div class="tha-d"><span><?php echo thread_logo_svg( 'mark', $key, true ); // phpcs:ignore ?></span><span class="y"><?php echo thread_logo_svg( 'word', $key, true ); // phpcs:ignore ?></span></div>
					<h2><?php echo esc_html( $o['name'] ); ?></h2>
					<p><?php echo esc_html( $o['idea'] ); ?></p>
					<?php if ( $key === $now ) : ?><strong class="tha-now">In use now</strong><?php else : ?><button class="button button-primary" name="logo" value="<?php echo esc_attr( $key ); ?>">Use <?php echo esc_html( $o['name'] ); ?></button> <a class="button" href="<?php echo esc_url( add_query_arg( 'try-logo', $key, home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Try it first</a><?php endif; ?>
				</article>
			<?php endforeach; ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$ours = [ 'toplevel_page_thread', 'thread_page_thread-logo' ];
	if ( in_array( $hook, $ours, true ) || ( function_exists( 'get_current_screen' ) && get_current_screen() && 'product' === get_current_screen()->post_type ) || ( isset( $_GET['taxonomy'] ) && 'pa_color' === $_GET['taxonomy'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_enqueue_media();
		wp_enqueue_style( 'thread-admin', get_stylesheet_directory_uri() . '/assets/css/admin.css', [], THREAD_ASSET_VERSION );
		wp_enqueue_script( 'thread-admin', get_stylesheet_directory_uri() . '/assets/js/admin.js', [], THREAD_ASSET_VERSION, true );
	}
} );

/** The design's font from assets/fonts: Latin letters first, other accents and the ₹ sign only when a page has them. */
function thread_fonts() {
	$dir  = get_stylesheet_directory_uri() . '/assets/fonts/';
	$face = function ( $file, $range ) use ( $dir ) { return "@font-face{font-family:Jost;font-weight:300 600;font-display:swap;src:url({$dir}{$file}) format('woff2');unicode-range:{$range}}"; };
	echo '<link rel="preload" href="' . esc_url( $dir ) . 'jost-latin.woff2" as="font" type="font/woff2" crossorigin>' . "\n\t<style>"
		. $face( 'jost-latin.woff2', 'U+0000-00FF,U+0131,U+0152-0153,U+02C6,U+02DA,U+02DC,U+2013-2014,U+2018-201A,U+201C-201E,U+2022,U+2026,U+2039-203A,U+20AC,U+2122,U+2190-2193,U+2212,U+2215' ) // phpcs:ignore
		. $face( 'jost-latin-ext.woff2', 'U+0100-0130,U+0132-0151,U+0154-024F,U+1E00-1EFF' ) // phpcs:ignore
		. $face( 'rupee.woff2', 'U+20B9' ) // phpcs:ignore
		// Stand-in while Jost loads: Arial, scaled so that lines break in the same places.
		. "@font-face{font-family:'Jost Stand-in';src:local(Arial);size-adjust:95.5%;ascent-override:112%;descent-override:39.3%;line-gap-override:0%}</style>\n";
}
