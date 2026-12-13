<?php
/**
 * Catalogue: everything the design needs to know about a product, worked out automatically so that
 * new products, categories, sizes and colours appear across the site without touching code.
 *
 * - Colour swatches: each Colour (Products → Attributes → Color) stores its own shade (term meta "thread_hex").
 * - Card colour: blush, or "_thread_field" on the product.
 * - Photo kind: photos on a white background are blended into the card colour; transparent ones sit on top of it.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------------------
 * Colours
 * ---------------------------------------------------------------------- */

/** Swatch colour for a pa_color term slug. */
function thread_colour_hex( $slug ) {
	static $seen = [];
	if ( isset( $seen[ $slug ] ) ) { return $seen[ $slug ]; }
	static $terms = null;
	if ( null === $terms ) { $terms = get_terms( [ 'taxonomy' => 'pa_color', 'hide_empty' => false ] ); $terms = is_wp_error( $terms ) ? [] : array_column( $terms, 'term_id', 'slug' ); } // all shades in one go
	$hex = isset( $terms[ $slug ] ) ? sanitize_hex_color( get_term_meta( $terms[ $slug ], 'thread_hex', true ) ) : '';
	if ( ! $hex ) {
		$map = [ 'black' => '#141414', 'white' => '#ffffff', 'cream' => '#eadfcf', 'beige' => '#d1ab83', 'brown' => '#7a5f4a', 'rust' => '#b5562f', 'yellow' => '#e9a81c', 'green' => '#6f8a5e', 'blue' => '#31558a', 'grey' => '#8f9aa3', 'gray' => '#8f9aa3', 'red' => '#c5281c', 'pink' => '#ee9db0', 'orange' => '#e87a2b', 'purple' => '#6f4b9b', 'navy' => '#1f2d4d', 'maroon' => '#6b1a24', 'olive' => '#56683c' ];
		$hex = $map[ $slug ] ?? '#cccccc';
	}
	return $seen[ $slug ] = $hex;
}

// "Shade" picker on each colour.
add_action( 'pa_color_add_form_fields', function () {
	echo '<div class="form-field"><label for="thread_hex">Shade</label><input type="color" name="thread_hex" id="thread_hex" value="#cccccc"><p>Shown as the round swatch on product cards and in the shop filter.</p></div>';
} );
add_action( 'pa_color_edit_form_fields', function ( $term ) {
	echo '<tr class="form-field"><th scope="row"><label for="thread_hex">Shade</label></th><td><input type="color" name="thread_hex" id="thread_hex" value="' . esc_attr( thread_colour_hex( $term->slug ) ) . '"><p class="description">Shown as the round swatch on product cards and in the shop filter.</p></td></tr>';
} );
$thread_save_hex = function ( $term_id ) {
	// WordPress has already checked the nonce and permission for the term screen.
	if ( isset( $_POST['thread_hex'] ) && current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$hex = sanitize_hex_color( wp_unslash( $_POST['thread_hex'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $hex ) { update_term_meta( $term_id, 'thread_hex', $hex ); }
	}
};
add_action( 'created_pa_color', $thread_save_hex );
add_action( 'edited_pa_color', $thread_save_hex );

/** The product's first colour term, or null. */
function thread_product_colour( $product ) {
	$terms = get_the_terms( $product->get_id(), 'pa_color' );
	if ( is_array( $terms ) && count( $terms ) > 1 ) { $terms = wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] ); } // in the shop's own order
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/** Colour behind photos that have a white or clear background: the product's own choice, or the design's blush. */
function thread_field( $product ) {
	return sanitize_hex_color( (string) $product->get_meta( '_thread_field' ) ) ?: '#f9e6e3';
}

/* ------------------------------------------------------------------------
 * Photos
 * ---------------------------------------------------------------------- */

/** 'white' (studio photo on white), 'clear' (transparent background) or 'photo'. Looked up once per image, then remembered. */
function thread_photo_kind( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) { return 'photo'; }
	$kind = get_post_meta( $attachment_id, '_thread_photo_kind', true );
	if ( $kind ) { return $kind; }
	$kind = 'photo';
	$file = get_attached_file( $attachment_id );
	$size = image_get_intermediate_size( $attachment_id, 'medium' );
	if ( $size && ! empty( $size['path'] ) ) {
		$small = path_join( wp_get_upload_dir()['basedir'], $size['path'] );
		if ( is_readable( $small ) ) { $file = $small; }
	}
	if ( $file && is_readable( $file ) && function_exists( 'imagecreatefromstring' ) && filesize( $file ) < 12 * MB_IN_BYTES ) {
		$im = @imagecreatefromstring( file_get_contents( $file ) ); // phpcs:ignore
		if ( $im ) {
			$w = imagesx( $im ) - 1; $h = imagesy( $im ) - 1; $white = 0; $clear = 0;
			$points = [ [ .01, .01 ], [ .99, .01 ], [ .01, .35 ], [ .99, .35 ], [ .5, .01 ], [ .25, .01 ], [ .75, .01 ], [ .01, .7 ], [ .99, .7 ] ];
			foreach ( $points as $p ) {
				$c = imagecolorsforindex( $im, imagecolorat( $im, (int) round( $w * $p[0] ), (int) round( $h * $p[1] ) ) );
				if ( $c['alpha'] > 100 ) { $clear++; } elseif ( min( $c['red'], $c['green'], $c['blue'] ) > 236 ) { $white++; }
			}
			imagedestroy( $im );
			if ( $clear >= 4 ) { $kind = 'clear'; } elseif ( $white >= 7 ) { $kind = 'white'; }
		}
	}
	update_post_meta( $attachment_id, '_thread_photo_kind', $kind );
	return $kind;
}

/**
 * "sizes" for a photo that fills a frame. A wide photo in a tall frame is cropped, so it needs a larger file than the frame is wide;
 * otherwise the browser measures the frame itself ("auto"). $frame = width divided by height of the frame.
 */
function thread_cover_sizes( $id, $sizes, $frame = .8 ) {
	$m = wp_get_attachment_metadata( $id );
	$r = ! empty( $m['width'] ) && ! empty( $m['height'] ) ? $m['width'] / $m['height'] / $frame : 1;
	if ( $r < 1.08 ) { return 'auto, ' . $sizes; }
	return preg_replace_callback( '/(\d+)vw/', function ( $v ) use ( $r ) { return round( $v[1] * $r ) . 'vw'; }, $sizes );
}
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' ); // decided above, photo by photo

/** Loads everything the cards of these products need in a few queries instead of a few per product. */
function thread_prime_products( $products ) {
	$ids = []; $kids = []; $pics = [];
	foreach ( $products as $p ) {
		$ids[]  = $p->get_id();
		$pics[] = (int) $p->get_meta( '_thread_card_cutout' ) ?: (int) $p->get_image_id();
		if ( $p->is_type( 'variable' ) ) { $kids = array_merge( $kids, $p->get_children() ); }
	}
	if ( $ids ) { _prime_post_caches( array_merge( $ids, $kids ), true, true ); }
	if ( array_filter( $pics ) ) { _prime_post_caches( array_filter( $pics ), false, true ); }
}

/** Product photo for a card. $sizes is the CSS "sizes" attribute; $lazy = false for photos that are visible at once, 'first' for the most important one. */
function thread_product_photo( $product, $sizes = '(max-width:767px) 50vw, (max-width:1024px) 33vw, 25vw', $lazy = true ) {
	$id  = (int) $product->get_meta( '_thread_card_cutout' ) ?: (int) $product->get_image_id();
	$pos = (string) $product->get_meta( '_thread_focus' );
	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ?: $product->get_name();
	$at  = [ 'sizes' => true === $lazy ? thread_cover_sizes( $id, $sizes ) : str_replace( 'auto, ', '', thread_cover_sizes( $id, $sizes ) ), 'alt' => $alt, 'loading' => true === $lazy ? 'lazy' : 'eager', 'decoding' => 'async', 'fetchpriority' => 'first' === $lazy ? 'high' : 'auto' ];
	if ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $pos ) ) { $at['style'] = 'object-position:' . $pos; }
	return $id ? wp_get_attachment_image( $id, 'large', false, $at ) : wc_placeholder_img( 'large' );
}

/** CSS class for a product photo: is-white photos blend into the card colour. */
function thread_photo_class( $product ) {
	return 'is-' . thread_photo_kind( (int) $product->get_meta( '_thread_card_cutout' ) ?: (int) $product->get_image_id() );
}

/* ------------------------------------------------------------------------
 * Prices, sizes, lists
 * ---------------------------------------------------------------------- */

/** Biggest discount on a product, as a whole percentage (0 when not on sale). */
function thread_discount_percent( $product ) {
	if ( ! $product->is_on_sale() ) { return 0; }
	$best  = 0;
	$items = $product->is_type( 'variable' ) ? array_map( 'wc_get_product', $product->get_visible_children() ) : [ $product ];
	foreach ( $items as $p ) {
		if ( ! $p ) { continue; }
		$r = (float) $p->get_regular_price(); $s = (float) $p->get_sale_price();
		if ( $r > 0 && $s > 0 && $s < $r ) { $best = max( $best, round( ( $r - $s ) / $r * 100 ) ); }
	}
	return (int) $best;
}

/** Sizes for the quick-add button: [ [ label, variation id, in stock ], … ]. Empty when the product needs its own page (several options). */
function thread_quick_sizes( $product ) {
	if ( ! $product->is_type( 'variable' ) ) { return []; }
	$attrs = $product->get_variation_attributes();
	if ( 1 !== count( $attrs ) ) { return []; }
	$name  = array_key_first( $attrs );
	$key   = 'attribute_' . sanitize_title( $name );
	$terms = taxonomy_exists( $name ) ? wc_get_product_terms( $product->get_id(), $name, [ 'fields' => 'all' ] ) : [];
	$rank  = []; $label = [];
	foreach ( $terms as $i => $t ) { $rank[ $t->slug ] = $i; $label[ $t->slug ] = $t->name; }
	$out = [];
	foreach ( $product->get_children() as $id ) {
		$v = wc_get_product( $id );
		if ( ! $v || 'publish' !== $v->get_status() || '' === $v->get_price() ) { continue; }
		$slug = $v->get_variation_attributes()[ $key ] ?? '';
		if ( '' === $slug ) { return []; }
		$out[] = [ $label[ $slug ] ?? strtoupper( $slug ), $id, $v->is_in_stock() && $v->is_purchasable(), $rank[ $slug ] ?? 99 ];
	}
	usort( $out, function ( $a, $b ) { return $a[3] <=> $b[3]; } );
	return array_map( function ( $s ) { return array_slice( $s, 0, 3 ); }, $out );
}

/** Top-level product categories that have products, in the order set under Products → Categories. */
function thread_categories() {
	static $cats = null;
	if ( null === $cats ) {
		$cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
		$cats = is_wp_error( $cats ) ? [] : $cats;
		// A category nobody has placed yet (order 0) joins at the end instead of the front.
		$place = function ( $t ) { return (int) get_term_meta( $t->term_id, 'order', true ) ?: 9999; };
		usort( $cats, function ( $a, $b ) use ( $place ) { return $place( $a ) <=> $place( $b ); } );
	}
	return $cats;
}

/** Photo for a category: its own thumbnail, or the newest product's photo. */
function thread_category_image_id( $term ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $id && wp_attachment_is_image( $id ) ) { return $id; }
	$p = wc_get_products( [ 'limit' => 1, 'status' => 'publish', 'category' => [ $term->slug ], 'orderby' => 'date', 'order' => 'DESC' ] );
	return $p ? (int) $p[0]->get_image_id() : 0;
}

function thread_product_count() { return (int) wp_count_posts( 'product' )->publish; }

/**
 * Products for a grid.
 *
 * @param array $a source (picks|newest|sale|best|category|chosen|related), limit, category (slug), ids, exclude.
 * @return WC_Product[]
 */
function thread_get_products( $a ) {
	$a    = wp_parse_args( $a, [ 'source' => 'newest', 'limit' => 8, 'category' => '', 'ids' => [], 'exclude' => [], 'in_stock' => false ] );
	$base = [ 'status' => 'publish', 'visibility' => 'catalog', 'limit' => (int) $a['limit'], 'orderby' => 'date', 'order' => 'DESC', 'exclude' => array_map( 'intval', (array) $a['exclude'] ) ];
	if ( $a['category'] ) { $base['category'] = (array) $a['category']; }
	if ( $a['in_stock'] ) { $base['stock_status'] = 'instock'; }
	switch ( $a['source'] ) {
		case 'chosen':
			$ids = array_filter( array_map( 'intval', (array) $a['ids'] ) );
			$out = array_filter( array_map( 'wc_get_product', $ids ), function ( $p ) { return $p && $p->is_visible(); } );
			break;
		case 'sale':
			$ids = array_diff( wc_get_product_ids_on_sale(), $base['exclude'] );
			$out = $ids ? wc_get_products( array_merge( $base, [ 'include' => $ids ] ) ) : [];
			break;
		case 'best':
			$out = wc_get_products( array_merge( $base, [ 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales' ] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			break;
		case 'related':
			global $product;
			$me  = $product instanceof WC_Product ? $product : null;
			$ids = $me ? ( $me->get_upsell_ids() ?: wc_get_related_products( $me->get_id(), (int) $a['limit'] ) ) : [];
			$out = array_filter( array_map( 'wc_get_product', $ids ), function ( $p ) { return $p && $p->is_visible(); } );
			$out = array_slice( $out, 0, (int) $a['limit'] );
			if ( count( $out ) < (int) $a['limit'] ) {
				$have = array_merge( $base['exclude'], $me ? [ $me->get_id() ] : [], array_map( function ( $p ) { return $p->get_id(); }, $out ) );
				$out  = array_merge( $out, wc_get_products( array_merge( $base, [ 'exclude' => $have, 'limit' => (int) $a['limit'] - count( $out ) ] ) ) );
			}
			break;
		case 'picks': // starred products first (newest first), topped up with the newest ones
			$out = wc_get_products( array_merge( $base, [ 'featured' => true ] ) );
			if ( count( $out ) < (int) $a['limit'] ) {
				$have = array_merge( $base['exclude'], array_map( function ( $p ) { return $p->get_id(); }, $out ) );
				$out  = array_merge( $out, wc_get_products( array_merge( $base, [ 'exclude' => $have, 'limit' => (int) $a['limit'] - count( $out ) ] ) ) );
			}
			break;
		default:
			$out = wc_get_products( $base );
	}
	thread_prime_products( $out );
	return array_values( $out );
}

/** Print one product card. */
function thread_card( $product, $i = 0, $lazy = true ) {
	$GLOBALS['thread_card_i'] = $i;
	$GLOBALS['thread_card_lazy'] = $lazy;
	$keep                     = $GLOBALS['product'] ?? null;
	$GLOBALS['product']       = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	wc_get_template_part( 'content', 'product' );
	$GLOBALS['product']       = $keep; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
}

/** Simple price text for small places (₹2,699 or "From ₹899"). */
function thread_price_text( $product ) {
	if ( $product->is_type( 'variable' ) ) {
		$min = $product->get_variation_price( 'min', true ); $max = $product->get_variation_price( 'max', true );
		return ( $min !== $max ? 'From ' : '' ) . wp_strip_all_tags( wc_price( $min, [ 'decimals' => 0 ] ) );
	}
	return wp_strip_all_tags( wc_price( wc_get_price_to_display( $product ), [ 'decimals' => 0 ] ) );
}

/* ------------------------------------------------------------------------
 * "Thread look" box on the product screen
 * ---------------------------------------------------------------------- */
add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'thread-look', 'Thread look', function ( $post ) {
		$p   = wc_get_product( $post->ID );
		$own = $p ? (string) $p->get_meta( '_thread_field' ) : '';
		wp_nonce_field( 'thread_look', 'thread_look_nonce' );
		?>
		<p><label><input type="checkbox" name="thread_field_auto" value="1" data-tha-auto <?php checked( '' === $own ); ?>> Use the standard card colour</label></p>
		<p data-tha-own <?php echo '' === $own ? 'hidden' : ''; ?>><label>Card colour <input type="color" name="thread_field" value="<?php echo esc_attr( $own ?: '#f9e6e3' ); ?>"></label></p>
		<p class="description">Seen behind photos that have a white or clear background.</p>
		<?php
	}, 'product', 'side' );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( ! isset( $_POST['thread_look_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['thread_look_nonce'] ), 'thread_look' ) ) { return; }
	$hex = isset( $_POST['thread_field'] ) ? sanitize_hex_color( wp_unslash( $_POST['thread_field'] ) ) : '';
	$product->update_meta_data( '_thread_field', isset( $_POST['thread_field_auto'] ) ? '' : (string) $hex );
} );
