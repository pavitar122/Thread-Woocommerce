<?php
/**
 * Shop and product pages: WooCommerce settings, filters and the markup printed by the
 * "Thread: shop" and "Thread: product" Elementor widgets (also used by the theme templates without Elementor).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------------------
 * WooCommerce settings
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_show_page_title', '__return_false' );
add_filter( 'loop_shop_per_page', function () { return 12; } );
add_filter( 'woocommerce_default_catalog_orderby', function () { return 'date'; } );
add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) { $d['home'] = 'Home'; return $d; } );
add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) { return $product->is_type( 'variable' ) && $product->is_purchasable() ? 'Choose size' : $text; }, 10, 2 );
add_filter( 'woocommerce_dropdown_variation_attribute_options_args', function ( $args ) { $args['show_option_none'] = 'Choose a size'; return $args; } );
add_filter( 'woocommerce_reset_variations_link', '__return_empty_string' );
// Whole rupees read better without ".00" (prices with paise keep them).
add_filter( 'woocommerce_price_trim_zeros', '__return_true' );

// "On sale" and "In stock" filters (?on_sale=1, ?in_stock=1).
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( isset( $_GET['on_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$q->set( 'post__in', array_merge( [ 0 ], wc_get_product_ids_on_sale() ) );
	}
	if ( isset( $_GET['in_stock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = [ 'key' => '_stock_status', 'value' => 'instock' ];
		$q->set( 'meta_query', $meta );
	}
} );

/* ------------------------------------------------------------------------
 * Editing the Shop page and the product page in Elementor
 * ---------------------------------------------------------------------- */

/** Elementor template that lays out every product page (made in the Header & Footer Builder list, "Product page"). */
function thread_product_template_id() {
	$id = (int) get_option( 'thread_product_template' );
	return ( $id && 'publish' === get_post_status( $id ) && did_action( 'elementor/loaded' ) ) ? $id : 0;
}

/** True while the Shop page itself is open in the Elementor editor. */
function thread_editing_shop() {
	return isset( $_GET['elementor-preview'] ) && (int) $_GET['elementor-preview'] === (int) wc_get_page_id( 'shop' ) && current_user_can( 'edit_pages' ); // phpcs:ignore WordPress.Security.NonceVerification
}
// WooCommerce turns the Shop page into a product list, which Elementor cannot open. While editing, show it as a normal page.
add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->is_main_query() && thread_editing_shop() ) { remove_action( 'pre_get_posts', [ WC()->query, 'pre_get_posts' ] ); }
}, 1 );

/** Output of an Elementor document placed inside a theme template. */
function thread_elementor_part( $post_id ) {
	return \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $post_id );
}
add_action( 'wp_enqueue_scripts', function () {
	if ( ! did_action( 'elementor/loaded' ) ) { return; }
	$id = 0;
	if ( is_product() ) { $id = thread_product_template_id(); }
	elseif ( is_shop() || is_product_taxonomy() ) { $id = wc_get_page_id( 'shop' ); }
	if ( $id && thread_is_elementor_page( $id ) ) {
		\Elementor\Plugin::$instance->frontend->enqueue_styles();
		\Elementor\Core\Files\CSS\Post::create( $id )->enqueue();
	}
}, 30 );

/* ------------------------------------------------------------------------
 * Shop
 * ---------------------------------------------------------------------- */

/** Colours, sizes and price steps that exist in the current category (remembered until a product changes). */
function thread_shop_facets( $term = null ) {
	$key  = 'thread_facets_' . ( $term ? $term->term_id : 0 ) . '_' . WC_Cache_Helper::get_transient_version( 'product' );
	$data = get_transient( $key );
	if ( is_array( $data ) ) { return $data; }
	$args = [ 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ];
	if ( $term ) { $args['tax_query'] = [ [ 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ] ]; } // phpcs:ignore WordPress.DB.SlowDBQuery
	$ids  = get_posts( $args );
	$data = [ 'color' => [], 'size' => [], 'steps' => [] ];
	if ( $ids ) {
		foreach ( [ 'color' => 'pa_color', 'size' => 'pa_size' ] as $k => $tax ) {
			if ( ! taxonomy_exists( $tax ) ) { continue; }
			$terms = wp_get_object_terms( $ids, $tax, [ 'orderby' => 'none' ] );
			if ( is_wp_error( $terms ) ) { continue; }
			$rank = array_flip( get_terms( [ 'taxonomy' => $tax, 'fields' => 'ids', 'hide_empty' => false ] ) );
			usort( $terms, function ( $a, $b ) use ( $rank ) { return ( $rank[ $a->term_id ] ?? 99 ) <=> ( $rank[ $b->term_id ] ?? 99 ); } );
			foreach ( $terms as $t ) { $data[ $k ][ $t->slug ] = $t->name; }
		}
		$prices = array_values( array_filter( array_map( function ( $id ) { $p = wc_get_product( $id ); return $p ? (float) wc_get_price_to_display( $p ) : 0; }, $ids ) ) );
		sort( $prices );
		if ( count( $prices ) >= 6 ) {
			$unit = end( $prices ) > 6000 ? 1000 : 500;
			$a    = (int) ( round( $prices[ (int) floor( count( $prices ) / 3 ) ] / $unit ) * $unit );
			$b    = (int) ( round( $prices[ (int) floor( count( $prices ) * 2 / 3 ) ] / $unit ) * $unit );
			if ( $a > 0 && $b > $a ) { $data['steps'] = [ $a, $b ]; }
		}
	}
	set_transient( $key, $data, DAY_IN_SECONDS );
	return $data;
}

/** Current shop address with some filters changed (null removes one). */
function thread_shop_url( $change = [] ) {
	$term = is_product_taxonomy() ? get_queried_object() : null;
	$base = $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' );
	$args = [];
	foreach ( [ 'orderby', 'filter_color', 'query_type_color', 'filter_size', 'query_type_size', 'min_price', 'max_price', 'on_sale', 'in_stock' ] as $k ) {
		if ( isset( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { $args[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); } // phpcs:ignore WordPress.Security.NonceVerification
	}
	foreach ( $change as $k => $v ) { if ( null === $v ) { unset( $args[ $k ] ); } else { $args[ $k ] = $v; } }
	return str_replace( '%2C', ',', add_query_arg( array_map( 'rawurlencode', $args ), $base ) );
}

/** Link that switches one value of a multi-choice filter on or off. */
function thread_shop_toggle( $name, $slug ) {
	$now = isset( $_GET[ 'filter_' . $name ] ) ? array_filter( explode( ',', sanitize_text_field( wp_unslash( $_GET[ 'filter_' . $name ] ) ) ) ) : []; // phpcs:ignore WordPress.Security.NonceVerification
	$on  = in_array( $slug, $now, true );
	$new = $on ? array_diff( $now, [ $slug ] ) : array_merge( $now, [ $slug ] );
	return [ $on, thread_shop_url( [ 'filter_' . $name => $new ? implode( ',', $new ) : null, 'query_type_' . $name => $new ? 'or' : null ] ) ];
}

/** The three price steps of the current category: [ [ label, short label, is on, link ], … ]. */
function thread_shop_prices( $facet ) {
	if ( ! $facet['steps'] ) { return []; }
	$g    = function ( $k ) { return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; }; // phpcs:ignore WordPress.Security.NonceVerification
	$list = [];
	list( $a, $b ) = $facet['steps'];
	$short = thread_money( $a ) . '–' . preg_replace( '/^\D+/u', '', thread_money( $b ) );
	foreach ( [ [ null, $a, 'Under ' . thread_money( $a ) ], [ $a, $b, thread_money( $a ) . ' to ' . thread_money( $b ), $short ], [ $b, null, 'Over ' . thread_money( $b ) ] ] as $r ) {
		$is     = ( $g( 'min_price' ) || $g( 'max_price' ) ) && (string) $r[0] === $g( 'min_price' ) && (string) $r[1] === $g( 'max_price' );
		$list[] = [ $r[2], $r[3] ?? $r[2], $is, thread_shop_url( [ 'min_price' => $is ? null : $r[0], 'max_price' => $is ? null : $r[1] ] ) ];
	}
	return $list;
}

/** Filters that are switched on, each with the link that takes it away: [ [ label, link, colour ], … ]. */
function thread_shop_picked( $facet ) {
	$list = [];
	foreach ( [ 'color', 'size' ] as $k ) {
		foreach ( $facet[ $k ] as $slug => $name ) {
			list( $is, $url ) = thread_shop_toggle( $k, $slug );
			if ( $is ) { $list[] = [ $name, $url, 'color' === $k ? thread_colour_hex( $slug ) : '' ]; }
		}
	}
	foreach ( thread_shop_prices( $facet ) as $p ) { if ( $p[2] ) { $list[] = [ $p[0], $p[3], '' ]; } }
	if ( ! empty( $_GET['on_sale'] ) ) { $list[] = [ 'On sale', thread_shop_url( [ 'on_sale' => null ] ), '' ]; } // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['in_stock'] ) ) { $list[] = [ 'In stock', thread_shop_url( [ 'in_stock' => null ] ), '' ]; } // phpcs:ignore WordPress.Security.NonceVerification
	return $list;
}

/** Phones: every filter in one sheet that slides up from the bottom. */
function thread_shop_sheet( $facet, $total, $clear ) {
	$opt = function ( $key, $is, $url, $html, $style = '' ) {
		echo '<a data-swap rel="nofollow" role="button" data-k="' . esc_attr( $key ) . '" aria-pressed="' . ( $is ? 'true' : 'false' ) . '" href="' . esc_url( $url ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $html . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$sale  = ! empty( $_GET['on_sale'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$stock = ! empty( $_GET['in_stock'] ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<dialog class="fsheet" id="th-filters" aria-labelledby="th-filters-t" data-fsheet>
		<div class="fs-h"><h2 id="th-filters-t" tabindex="-1" autofocus>Filters</h2><button type="button" class="ib" data-close aria-label="Close filters"><?php echo thread_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="fs-b">
			<?php if ( $facet['color'] ) : ?><h3>Colour</h3><div class="fs-c"><?php foreach ( $facet['color'] as $slug => $name ) { list( $is, $url ) = thread_shop_toggle( 'color', $slug ); $opt( 'color-' . $slug, $is, $url, '<i></i>' . esc_html( $name ), '--c:' . thread_colour_hex( $slug ) ); } ?></div><?php endif; ?>
			<?php if ( $facet['size'] ) : ?><h3>Size</h3><div class="fs-z"><?php foreach ( $facet['size'] as $slug => $name ) { list( $is, $url ) = thread_shop_toggle( 'size', $slug ); $opt( 'size-' . $slug, $is, $url, esc_html( $name ) ); } ?></div><?php endif; ?>
			<?php if ( $facet['steps'] ) : ?><h3>Price</h3><div class="fs-z is-p"><?php foreach ( thread_shop_prices( $facet ) as $n => $p ) { $opt( 'price-' . $n, $p[2], $p[3], esc_html( $p[1] ) ); } ?></div><?php endif; ?>
			<div class="fs-w"><?php
				$opt( 'sale', $sale, thread_shop_url( [ 'on_sale' => $sale ? null : '1' ] ), 'On sale<i></i>' );
				$opt( 'stock', $stock, thread_shop_url( [ 'in_stock' => $stock ? null : '1' ] ), 'In stock only<i></i>' );
			?></div>
		</div>
		<div class="fs-f">
			<?php if ( thread_shop_picked( $facet ) ) : ?><a class="lnk" data-swap data-k="clear" href="<?php echo esc_url( $clear ); ?>">Clear all</a><?php endif; ?>
			<button type="button" class="btn" data-close><?php echo esc_html( $total ? sprintf( _n( 'Show %d piece', 'Show %d pieces', $total, 'thread-elementor' ), $total ) : 'Nothing matches' ); ?></button>
		</div>
	</dialog>
	<?php
}

/**
 * The whole shop: banner, category tabs, filters, grid and "show more".
 *
 * @param array $o title, text, tip, tip_title, tip_text, tip_link.
 */
function thread_shop_render( $o = [] ) {
	$o     = wp_parse_args( $o, [ 'title' => 'Shop all', 'text' => 'Considered layers, everyday essentials and pieces designed for repeat wear.', 'tip' => true, 'tip_title' => 'Between sizes?', 'tip_text' => 'Our pieces have an easy, relaxed fit. Size down for a closer fit, or up for more room.', 'tip_label' => 'Size guide', 'tip_link' => home_url( '/size-guide/' ) ] );
	$live  = is_shop() || is_product_taxonomy();
	$term  = is_product_taxonomy() ? get_queried_object() : null;
	$facet = thread_shop_facets( $term );
	$g     = function ( $k ) { return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; }; // phpcs:ignore WordPress.Security.NonceVerification
	$on    = array_filter( [ 'filter_color' => $g( 'filter_color' ), 'filter_size' => $g( 'filter_size' ), 'min_price' => $g( 'min_price' ), 'max_price' => $g( 'max_price' ), 'on_sale' => $g( 'on_sale' ), 'in_stock' => $g( 'in_stock' ) ] );
	$more  = count( array_intersect_key( $on, [ 'filter_size' => 1, 'in_stock' => 1 ] ) ) + ( isset( $on['min_price'] ) || isset( $on['max_price'] ) ? 1 : 0 );
	global $wp_query;
	$total = $live ? (int) $wp_query->found_posts : thread_product_count();
	$page  = max( 1, (int) get_query_var( 'paged' ) );
	$pages = $live ? (int) $wp_query->max_num_pages : 1;
	$sort  = $g( 'orderby' ) ?: 'date';
	$plain = ! $on && 1 === $page;
	$clear = $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' );
	$pick  = thread_shop_picked( $facet );
	?>
	<div class="shop" data-shop>
	<section class="sh-h wrap">
		<h1><?php echo esc_html( $term ? $term->name : $o['title'] ); ?></h1>
		<p class="sh-d"><?php echo esc_html( $term && $term->description ? wp_strip_all_tags( $term->description ) : $o['text'] ); ?></p>
		<?php echo thread_weave(); // phpcs:ignore ?>
	</section>

	<div class="bar wrap">
		<nav class="tabs" aria-label="Product categories">
			<a data-swap href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" <?php echo $term ? '' : 'aria-current="page"'; ?>>All</a>
			<?php foreach ( thread_categories() as $c ) : ?><a data-swap href="<?php echo esc_url( get_term_link( $c ) ); ?>" <?php echo ( $term && $term->term_id === $c->term_id ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
		</nav>
		<div class="bar-r">
			<button type="button" class="flt-b only-m" data-open="th-filters" aria-haspopup="dialog"><?php echo thread_icon( 'filter', 20 ); // phpcs:ignore ?>Filters<?php echo $pick ? ' <b>' . count( $pick ) . '</b>' : ''; ?></button>
			<div class="cols" role="group" aria-label="Colour">
				<?php foreach ( $facet['color'] as $slug => $name ) : list( $is, $url ) = thread_shop_toggle( 'color', $slug ); ?><a data-swap rel="nofollow" href="<?php echo esc_url( $url ); ?>" aria-pressed="<?php echo $is ? 'true' : 'false'; ?>" role="button" aria-label="<?php echo esc_attr( $name ); ?>" title="<?php echo esc_attr( $name ); ?>" style="--c:<?php echo esc_attr( thread_colour_hex( $slug ) ); ?>"></a><?php endforeach; ?>
			</div>
			<a data-swap rel="nofollow" role="button" class="flt-sale" aria-pressed="<?php echo isset( $on['on_sale'] ) ? 'true' : 'false'; ?>" href="<?php echo esc_url( thread_shop_url( [ 'on_sale' => isset( $on['on_sale'] ) ? null : '1' ] ) ); ?>">On sale</a>
			<details class="flt" data-flt><summary><?php echo thread_icon( 'filter', 18 ); // phpcs:ignore ?>Filters<?php echo $more ? ' <b>' . (int) $more . '</b>' : ''; ?></summary><div class="flt-p">
				<?php if ( $facet['size'] ) : ?><p>Size</p><div class="flt-s"><?php foreach ( $facet['size'] as $slug => $name ) : list( $is, $url ) = thread_shop_toggle( 'size', $slug ); ?><a data-swap rel="nofollow" role="button" class="chip" aria-pressed="<?php echo $is ? 'true' : 'false'; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a><?php endforeach; ?></div><?php endif; ?>
				<?php if ( $facet['steps'] ) : ?><p>Price</p><div class="flt-s"><?php foreach ( thread_shop_prices( $facet ) as $p ) : ?><a data-swap rel="nofollow" role="button" class="chip" aria-pressed="<?php echo $p[2] ? 'true' : 'false'; ?>" href="<?php echo esc_url( $p[3] ); ?>"><?php echo esc_html( $p[0] ); ?></a><?php endforeach; ?></div><?php endif; ?>
				<p>Availability</p><div class="flt-s"><a data-swap rel="nofollow" role="button" class="chip" aria-pressed="<?php echo isset( $on['in_stock'] ) ? 'true' : 'false'; ?>" href="<?php echo esc_url( thread_shop_url( [ 'in_stock' => isset( $on['in_stock'] ) ? null : '1' ] ) ); ?>">In stock only</a></div>
			</div></details>
			<form class="sort" method="get" action="<?php echo esc_url( $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' ) ); ?>" data-sort>
				<label class="sr" for="th-sort">Sort by</label>
				<select id="th-sort" name="orderby"><?php foreach ( [ 'date' => 'Newest first', 'popularity' => 'Best selling', 'price' => 'Price, low to high', 'price-desc' => 'Price, high to low' ] as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $sort, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
				<?php foreach ( $on as $k => $v ) : ?><input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>"><?php endforeach; ?>
				<?php foreach ( [ 'color', 'size' ] as $k ) { if ( isset( $on[ 'filter_' . $k ] ) ) { echo '<input type="hidden" name="query_type_' . esc_attr( $k ) . '" value="or">'; } } ?>
				<noscript><button>Sort</button></noscript>
			</form>
		</div>
	</div>

	<section class="wrap shopg">
		<?php woocommerce_output_all_notices(); ?>
		<?php if ( $pick ) : ?><div class="picked only-m" role="group" aria-label="Filters in use"><?php foreach ( $pick as $p ) : ?><a data-swap rel="nofollow" href="<?php echo esc_url( $p[1] ); ?>" aria-label="Remove <?php echo esc_attr( $p[0] ); ?>"><?php if ( $p[2] ) : ?><i style="--c:<?php echo esc_attr( $p[2] ); ?>"></i><?php endif; echo esc_html( $p[0] ), thread_icon( 'close', 13 ); // phpcs:ignore ?></a><?php endforeach; ?><a class="clr" data-swap href="<?php echo esc_url( $clear ); ?>">Clear all</a></div><?php endif; ?>
		<p class="cnt" aria-live="polite"><?php echo esc_html( sprintf( _n( '%d piece', '%d pieces', $total, 'thread-elementor' ), $total ) ); ?><?php if ( $on ) : ?><a class="lnk" data-swap href="<?php echo esc_url( $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' ) ); ?>">Clear all filters</a><?php endif; ?></p>
		<?php
		$list = [];
		if ( $live ) {
			while ( have_posts() ) { the_post(); $p = wc_get_product( get_the_ID() ); if ( $p && $p->is_visible() ) { $list[] = $p; } }
			wp_reset_postdata();
			thread_prime_products( $list );
		} else {
			$list = thread_get_products( [ 'source' => 'newest', 'limit' => 12 ] );
		}
		if ( $list ) :
			$tip = $o['tip'] && $plain && count( $list ) > 8;
			?>
			<ul class="grid" data-grid>
				<?php
				foreach ( $list as $i => $p ) {
					if ( $tip && 8 === $i ) {
						echo '<li class="insert"><h2>' . esc_html( $o['tip_title'] ) . '</h2><p>' . esc_html( $o['tip_text'] ) . '</p>' . thread_btn( $o['tip_label'], $o['tip_link'], 'lnk' ) . '</li>'; // phpcs:ignore
					}
					thread_card( $p, $i, $i > 3 ? true : ( $i ? false : 'first' ) ); // the first row is visible at once
				}
				?>
			</ul>
			<?php if ( $page < $pages ) : ?>
				<div class="more"><p><?php echo esc_html( sprintf( 'Showing %d of %d', min( $total, $page * 12 ), $total ) ); ?></p><a class="btn" data-more href="<?php echo esc_url( get_pagenum_link( $page + 1, false ) ); ?>"><span>Show more</span><?php echo thread_icon( 'plus' ); // phpcs:ignore ?></a></div>
			<?php endif; ?>
		<?php else : ?>
			<div class="none"><h2>Nothing matches those filters.</h2><p>Try taking one away, or look at everything.</p><?php echo thread_btn( 'Clear all filters', $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' ) ); // phpcs:ignore ?></div>
		<?php endif; ?>
	</section>
	</div>
	<?php
	thread_shop_sheet( $facet, $total, $clear );
}

/** ₹1,500 */
function thread_money( $n ) { return html_entity_decode( wp_strip_all_tags( wc_price( $n, [ 'decimals' => 0 ] ) ) ); }

/* ------------------------------------------------------------------------
 * Product page
 * ---------------------------------------------------------------------- */

/** Product shown while the product template is being edited. */
function thread_current_product() {
	global $product;
	if ( $product instanceof WC_Product ) { return $product; }
	$p = wc_get_products( [ 'limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ] );
	return $p ? $p[0] : null;
}

/**
 * Top of the product page: name, photos, price, sizes, notes.
 *
 * @param array $o notes [ [ title, text ], … ], facts [ [ icon, text ], … ], size_link, line.
 */
function thread_product_main( $o = [] ) {
	$p = thread_current_product();
	if ( ! $p ) { echo '<p class="wrap">Add a product to see this page.</p>'; return; }
	$o = wp_parse_args( $o, [ 'size_link' => home_url( '/size-guide/' ), 'line' => 'Prices include all taxes', 'facts' => [], 'notes' => [
		[ 'Fit and care', 'Relaxed, true-to-size fit. Machine wash cool, inside out, and line dry to keep the shape.' ],
		[ 'Delivery and returns', 'Standard delivery in 3 to 5 business days, free on orders over ₹1,999 and ₹99 otherwise. Express in 1 to 2 business days for ₹199. Return unworn pieces within 30 days.' ],
	] ] );
	global $product, $post;
	$keep    = [ $product, $post ];
	$product = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$post    = get_post( $p->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $post );

	$main   = (int) $p->get_image_id();
	$ids    = array_values( array_unique( array_filter( array_merge( [ $main ], $p->get_gallery_image_ids() ) ) ) );
	$name   = $p->get_name();
	$cats   = get_the_terms( $p->get_id(), 'product_cat' );
	$cat    = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0] : null;
	$colour = thread_product_colour( $p );
	$off    = thread_discount_percent( $p );
	$short  = trim( $p->get_short_description() );
	$long   = trim( $p->get_description() );
	// A "Fit and care" heading inside the description moves to its own drawer, so it is not shown twice.
	if ( preg_match( '~^(.*?)<h[2-4][^>]*>\s*fit\s*(?:&amp;|&#038;|&|and)\s*care\s*</h[2-4]>(.+)$~is', $long, $m ) ) {
		$long = trim( $m[1] );
		foreach ( $o['notes'] as &$n ) { if ( preg_match( '~^fit~i', $n[0] ) ) { $n[1] = trim( $m[2] ); } }
		unset( $n );
	}
	$sized  = $p->is_type( 'variable' );
	$img    = function ( $id, $class = '', $eager = false ) use ( $name ) {
		return wp_get_attachment_image( $id, 'full', false, [ 'class' => $class, 'alt' => get_post_meta( $id, '_wp_attachment_image_alt', true ) ?: $name, 'sizes' => '(max-width:767px) 90vw, 55vw', 'loading' => $eager ? 'eager' : 'lazy', 'fetchpriority' => $eager ? 'high' : 'auto' ] );
	};
	?>
	<section class="pd wrap thread-pdp" id="product-<?php echo esc_attr( $p->get_id() ); ?>" style="--field:<?php echo esc_attr( thread_field( $p ) ); ?>" data-pd>
		<p class="crumb"><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Shop</a><?php if ( $cat ) : ?> / <a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?></p>
		<div class="gal n<?php echo count( $ids ) > 1 ? count( $ids ) : 3; ?>">
			<?php
			// One photo only: show it whole, then two close-ups of it.
			$shots = count( $ids ) > 1 ? array_map( function ( $id ) { return [ $id, '' ]; }, $ids ) : ( $main ? [ [ $main, '' ], [ $main, 'close-a' ], [ $main, 'close-b' ] ] : [] );
			foreach ( $shots as $i => $sh ) :
				?><button type="button" class="hid is-<?php echo esc_attr( thread_photo_kind( $sh[0] ) . ' ' . $sh[1] ); ?>" data-zoom="<?php echo esc_url( wp_get_attachment_image_url( $sh[0], 'full' ) ); ?>" aria-label="<?php echo esc_attr( $sh[1] ? 'Close-up, enlarge the photo' : 'Enlarge photo ' . ( $i + 1 ) ); ?>"><?php echo $img( $sh[0], '', 0 === $i ); // phpcs:ignore ?></button><?php
			endforeach;
			if ( ! $shots ) { echo wc_placeholder_img( 'large' ); } // phpcs:ignore
			?>
		</div>
		<div class="inf">
			<?php woocommerce_output_all_notices(); ?>
			<h1 data-split><?php echo esc_html( $name ); ?></h1>
			<div class="price"><?php echo $p->get_price_html(); // phpcs:ignore ?><?php if ( $off ) : ?> <span class="tag"><?php echo (int) $off; ?>% off</span><?php endif; ?></div>
			<?php if ( $o['line'] ) : ?><p class="tax"><?php echo esc_html( $o['line'] ); ?></p><?php endif; ?>
			<?php woocommerce_template_single_rating(); ?>
			<?php if ( $short ) : ?><div class="lead"><?php echo wp_kses_post( wpautop( $short ) ); ?></div><?php endif; ?>
			<?php if ( $colour ) : ?><p class="colr"><i style="background:<?php echo esc_attr( thread_colour_hex( $colour->slug ) ); ?>"></i><?php echo esc_html( $colour->name ); ?></p><?php endif; ?>
			<div class="buy" data-buy><?php woocommerce_template_single_add_to_cart(); ?></div>
			<?php if ( $sized && $o['size_link'] ) : ?><a class="lnk sg" href="<?php echo esc_url( $o['size_link'] ); ?>">Size guide</a><?php endif; ?>
			<?php if ( $o['facts'] ) : ?><ul class="mini"><?php foreach ( $o['facts'] as $f ) : ?><li><?php echo thread_icon( $f[0], 20 ) . esc_html( $f[1] ); // phpcs:ignore ?></li><?php endforeach; ?></ul><?php endif; ?>
			<div class="acc">
				<?php if ( $long && wp_strip_all_tags( $long ) !== wp_strip_all_tags( $short ) ) : ?><details open><summary>Product details</summary><div><?php echo wp_kses_post( wpautop( $long ) ); ?></div></details><?php endif; ?>
				<?php foreach ( $o['notes'] as $n ) : ?><details><summary><?php echo esc_html( $n[0] ); ?></summary><div><?php echo wp_kses_post( wpautop( $n[1] ) ); ?></div></details><?php endforeach; ?>
				<?php if ( comments_open( $p->get_id() ) ) : ?><details id="reviews"><summary>Reviews (<?php echo (int) $p->get_review_count(); ?>)</summary><div><?php comments_template(); ?></div></details><?php endif; ?>
			</div>
		</div>
	</section>
	<?php if ( $p->is_purchasable() && $p->is_in_stock() ) : ?>
	<div class="sticky" data-sticky><p><b><?php echo esc_html( $name ); ?></b><?php echo esc_html( html_entity_decode( thread_price_text( $p ) ) ); ?></p><button class="btn" type="button"><span><?php echo $sized ? 'Choose a size' : 'Add to bag'; ?></span></button></div>
	<?php endif; ?>
	<dialog class="zoom" data-zoombox aria-label="Photo"><button type="button" class="ib" data-close aria-label="Close"><?php echo thread_icon( 'close' ); // phpcs:ignore ?></button><img alt="<?php echo esc_attr( $name ); ?>"></dialog>
	<?php
	if ( is_product() && function_exists( 'WC' ) && WC()->structured_data ) { WC()->structured_data->generate_product_data( $p ); }
	list( $product, $post ) = $keep; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	if ( $post ) { setup_postdata( $post ); }
}

// One button label across the product page.
add_filter( 'woocommerce_product_single_add_to_cart_text', function () { return 'Add to bag'; } );
