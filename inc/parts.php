<?php
/**
 * Page parts used by the Elementor widgets (inc/widgets.php) and by the theme's own templates:
 * icons, buttons, header, search, page banner.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Line icons. */
function thread_icon( $name, $size = 22 ) {
	$i = [
		'bag'      => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.500 10V7a3.500 3.500 0 0 1 7 0v3"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4.500 21c.6-4.500 3.600-6.500 7.500-6.500s6.900 2 7.500 6.500"/>',
		'search'   => '<circle cx="10.500" cy="10.500" r="6.500"/><path d="m15.500 15.500 5 5"/>',
		'menu'     => '<path d="M3 8h18M3 16h18"/>',
		'close'    => '<path d="M5 5l14 14M19 5 5 19"/>',
		'arrow'    => '<path d="M4 12h16M14 6l6 6-6 6"/>',
		'prev'     => '<path d="M20 12H4M10 6l-6 6 6 6"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'truck'    => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8z"/><circle cx="6.500" cy="18.500" r="2"/><circle cx="17.500" cy="18.500" r="2"/>',
		'back'     => '<path d="M4 9h11a5 5 0 0 1 0 10H8"/><path d="M8 5 4 9l4 4"/>',
		'scissors' => '<circle cx="6" cy="6" r="2.500"/><circle cx="6" cy="18" r="2.500"/><path d="M8 7.500 20 18M8 16.500 20 6"/>',
		'pause'    => '<path d="M8 5v14M16 5v14"/>',
		'play'     => '<path d="M7 5l12 7-12 7z"/>',
		'filter'   => '<path d="M3 7h18M6 12h12M10 17h4"/>',
		'tape'     => '<path d="M2 8h20v8H2zM6 8v4M10 8v3M14 8v4M18 8v3"/>',
		'mail'     => '<path d="M3 5h18v14H3zM3 7l9 7 9-7"/>',
		'box'      => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
		'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.6.300-1 .9-1 1.700"/><path d="M12 17h.01"/>',
		'swap'     => '<path d="M4 8h14M14 4l4 4-4 4M20 16H6M10 12l-4 4 4 4"/>',
		'leaf'     => '<path d="M5 19C4 9 10 4 20 4c0 10-5 16-15 15ZM5 19l7-8"/>',
		'heart'    => '<path d="M12 20.500S3.500 15.600 3.500 9.500A4.500 4.500 0 0 1 12 7.400a4.500 4.500 0 0 1 8.500 2.100c0 6.100-8.500 11-8.500 11Z"/>',
		'zoom'     => '<circle cx="10.500" cy="10.500" r="6.500"/><path d="m15.500 15.500 5 5M10.500 8v5M8 10.500h5"/>',
	];
	return '<svg class="i" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.600" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $i[ $name ] ?? '' ) . '</svg>';
}
/** Icon choices for widget controls. */
function thread_icon_choices() { return [ 'truck' => 'Delivery van', 'back' => 'Return arrow', 'scissors' => 'Scissors', 'tape' => 'Measuring tape', 'swap' => 'Exchange', 'mail' => 'Letter', 'box' => 'Parcel', 'user' => 'Person', 'help' => 'Question', 'leaf' => 'Leaf', 'heart' => 'Heart', 'bag' => 'Bag', 'search' => 'Search' ]; }

/** Red thread that weaves under the big titles. */
function thread_weave() {
	return '<svg class="weave" viewBox="0 0 1400 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 30C180 100 320 88 470 40S760-6 900 44S1180 96 1400 20"/></svg>';
}

/** Heading whose words rise into place on scroll (the script splits it; plain text without the script). */
function thread_split( $text, $tag = 'h2', $class = '' ) {
	return sprintf( '<%1$s class="%2$s" data-split>%3$s</%1$s>', tag_escape( $tag ), esc_attr( trim( 'th-h ' . $class ) ), esc_html( $text ) );
}

function thread_btn( $text, $url, $class = 'btn' ) {
	return sprintf( '<a class="%s" href="%s"><span>%s</span></a>', esc_attr( $class ), esc_url( $url ), esc_html( $text ) );
}

/* ------------------------------------------------------------------------
 * Header
 * ---------------------------------------------------------------------- */

/** Links of a WordPress menu (without links to product categories when those are added automatically). */
function thread_menu_links( $menu, $skip_categories = true ) {
	$items = $menu ? wp_get_nav_menu_items( $menu ) : [];
	$out   = [];
	foreach ( (array) $items as $it ) {
		if ( ! $it || $it->menu_item_parent ) { continue; }
		if ( $skip_categories && 'product_cat' === $it->object ) { continue; }
		$out[] = [ $it->title, $it->url, untrailingslashit( strtok( $it->url, '?#' ) ) === untrailingslashit( home_url( strtok( $_SERVER['REQUEST_URI'] ?? '/', '?#' ) ) ) ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	return $out;
}

/**
 * The header, the slide-in menu and the search panel.
 *
 * @param array $o menu, menu_more (menu IDs), cats (how many categories to show automatically), search, account.
 */
function thread_header( $o = [] ) {
	$o       = wp_parse_args( $o, [ 'menu' => get_nav_menu_locations()['primary'] ?? 0, 'menu_more' => get_nav_menu_locations()['footer'] ?? 0, 'cats' => 5, 'search' => true, 'account' => true ] );
	$cats    = thread_categories();
	$shop    = wc_get_page_permalink( 'shop' );
	$account = wc_get_page_permalink( 'myaccount' );
	$links   = thread_menu_links( $o['menu'] );
	$more    = $o['menu_more'] ? thread_menu_links( $o['menu_more'] ) : [];
	$bag     = function_exists( 'WC' );
	$current = is_product_category() ? get_queried_object_id() : 0;
	?>
	<header class="hd wrap" data-hd>
		<button type="button" class="ib menu-b" data-open="th-menu" aria-label="Open menu"><?php echo thread_icon( 'menu', 24 ); // phpcs:ignore ?></button>
		<nav aria-label="Main">
			<div class="nav-s">
				<a href="<?php echo esc_url( $shop ); ?>" <?php echo is_shop() || is_product_taxonomy() ? 'aria-current="page"' : ''; ?>>Shop</a>
				<?php if ( $o['cats'] && $cats ) : ?><div class="nav-d"><ul>
					<?php foreach ( array_slice( $cats, 0, (int) $o['cats'] ) as $c ) : ?><li><a href="<?php echo esc_url( get_term_link( $c ) ); ?>" <?php echo $current === $c->term_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $c->name ); ?><small><?php echo (int) $c->count; ?></small></a></li><?php endforeach; ?>
					<li><a href="<?php echo esc_url( $shop ); ?>">Everything<small><?php echo (int) thread_product_count(); ?></small></a></li>
				</ul></div><?php endif; ?>
			</div>
			<?php foreach ( $links as $l ) : if ( untrailingslashit( $l[1] ) === untrailingslashit( $shop ) ) { continue; } ?>
				<a href="<?php echo esc_url( $l[1] ); ?>" <?php echo $l[2] ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $l[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<a class="brand" data-end="<?php echo esc_attr( implode( ',', (array) ( thread_logo_options()[ thread_logo_key() ]['end'] ?? [ 0, 1 ] ) ) ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Thread, home"><?php echo thread_logo_svg( 'word', '', true ); // phpcs:ignore ?></a>
		<div class="acts">
			<?php if ( $o['search'] ) : ?><button type="button" class="ib not-m" data-open="th-search" aria-label="Search"><?php echo thread_icon( 'search' ); // phpcs:ignore ?></button><?php endif; ?>
			<?php if ( $o['account'] ) : ?><a class="ib not-m" href="<?php echo esc_url( $account ); ?>" aria-label="My account"><?php echo thread_icon( 'user' ); // phpcs:ignore ?></a><?php endif; ?>
			<?php if ( $bag ) : ?><a class="ib thread-bag" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-minicart-open aria-label="Open your bag"><?php echo thread_icon( 'bag' ) . thread_bag_count_html(); // phpcs:ignore ?></a><?php endif; ?>
		</div>
	</header>
	<dialog class="menu" id="th-menu" aria-label="Menu">
		<div class="menu-h"><?php echo thread_logo_svg( 'word' ); // phpcs:ignore ?><button type="button" class="ib" data-close aria-label="Close menu"><?php echo thread_icon( 'close' ); // phpcs:ignore ?></button></div>
		<?php if ( $o['search'] ) : ?><button type="button" class="menu-s" data-open="th-search"><?php echo thread_icon( 'search', 20 ); // phpcs:ignore ?>Search for clothes</button><?php endif; ?>
		<ul>
			<?php foreach ( $cats as $c ) : ?><li><a href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?><small><?php echo esc_html( sprintf( _n( '%d piece', '%d pieces', $c->count, 'thread-elementor' ), $c->count ) ); ?></small></a></li><?php endforeach; ?>
			<li><a href="<?php echo esc_url( $shop ); ?>">Shop all<small><?php echo esc_html( thread_product_count() ); ?> pieces</small></a></li>
		</ul>
		<ul class="sub">
			<?php
			$seen = [ untrailingslashit( $shop ) ];
			foreach ( array_merge( $links, $more, [ [ 'My account', $account, false ] ] ) as $l ) :
				if ( in_array( untrailingslashit( $l[1] ), $seen, true ) ) { continue; }
				$seen[] = untrailingslashit( $l[1] );
				?>
				<li><a href="<?php echo esc_url( $l[1] ); ?>"><?php echo esc_html( $l[0] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</dialog>
	<?php if ( $o['search'] ) : ?>
	<dialog class="srch" id="th-search" aria-label="Search">
		<form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<?php echo thread_icon( 'search', 26 ); // phpcs:ignore ?>
			<input type="search" name="s" placeholder="Try “linen” or “coat”" aria-label="Search for clothes" autocomplete="off" required>
			<button type="button" class="ib" data-close aria-label="Close search"><?php echo thread_icon( 'close' ); // phpcs:ignore ?></button>
		</form>
		<div class="srch-r" data-results aria-live="polite"></div>
		<p class="srch-c"><?php foreach ( $cats as $c ) : ?><a class="chip" href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?></p>
	</dialog>
	<?php endif;
}

/** Live search: ?wc-ajax=thread_search&q=… → up to six products. */
add_action( 'wc_ajax_thread_search', function () {
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( mb_strlen( $q ) < 2 ) { wp_send_json( [ 'items' => [], 'total' => 0 ] ); }
	$ids   = thread_search_products( $q );
	$items = [];
	foreach ( array_slice( $ids, 0, 6 ) as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) { continue; }
		$items[] = [ 'name' => $p->get_name(), 'url' => $p->get_permalink(), 'price' => html_entity_decode( thread_price_text( $p ) ), 'img' => wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) ?: '', 'field' => thread_field( $p ) ];
	}
	wp_send_json( [ 'items' => $items, 'total' => count( $ids ), 'all' => add_query_arg( 's', rawurlencode( $q ), home_url( '/' ) ) ] );
} );

/** Products matching a search: by name and description, then by category, colour or tag name ("blue", "dresses"). */
function thread_search_products( $q ) {
	$vis  = [ 'relation' => 'AND', [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'exclude-from-search' ], 'operator' => 'NOT IN' ] ];
	$base = [ 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 48, 'fields' => 'ids', 'no_found_rows' => true ];
	$ids  = get_posts( $base + [ 's' => $q, 'tax_query' => $vis, 'orderby' => 'relevance' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$word = rtrim( mb_strtolower( $q ), 's' );
	if ( mb_strlen( $word ) >= 3 ) {
		foreach ( [ 'product_cat', 'pa_color', 'product_tag' ] as $tax ) {
			$terms = get_terms( [ 'taxonomy' => $tax, 'name__like' => $word, 'fields' => 'ids', 'hide_empty' => true ] );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$ids = array_merge( $ids, get_posts( $base + [ 'tax_query' => array_merge( $vis, [ [ 'taxonomy' => $tax, 'terms' => $terms ] ] ) ] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			}
		}
	}
	return array_values( array_unique( $ids ) );
}

/** Big title for the theme's own templates (plain page, lists, 404 …). */
function thread_banner( $title, $text = '' ) {
	echo '<section class="ban wrap">' . thread_split( $title, 'h1' ) . ( $text ? '<p>' . wp_kses_post( $text ) . '</p>' : '' ) . thread_weave() . '</section>'; // phpcs:ignore
}

/** Footer used when no Elementor footer is active. */
function thread_footer_fallback() {
	?>
	<footer class="ft th-wine"><div class="wrap ft-top"><div><?php echo thread_split( 'New pieces, every week.' ) . thread_btn( 'Shop new arrivals', wc_get_page_permalink( 'shop' ), 'btn inv' ); // phpcs:ignore ?></div>
	<div class="ft-cols"><div><h3>Shop</h3><ul><?php foreach ( thread_categories() as $c ) : ?><li><a href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a></li><?php endforeach; ?></ul></div></div></div>
	<div class="ft-word wrap"><?php echo thread_logo_svg( 'word', '', true ); // phpcs:ignore ?></div></footer>
	<?php
}
