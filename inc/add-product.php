<?php
/**
 * Thread → Add a product: one short form that makes a complete WooCommerce product
 * (sizes as variations with their own stock, colour, photos, category, home-page star).
 * The product can be changed afterwards like any other under Products.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Term id for a name in a taxonomy, created when new. */
function thread_term_id( $name, $tax ) {
	$name = trim( $name );
	if ( '' === $name ) { return 0; }
	$t = term_exists( $name, $tax );
	if ( ! $t ) { $t = wp_insert_term( $name, $tax ); }
	return is_wp_error( $t ) ? 0 : (int) $t['term_id'];
}

/**
 * Create a product.
 *
 * @param array $d name, price, sale, category_ids, colour_id, sizes [ term id => stock ], stock (one size), image, gallery, short, long, star, status.
 * @return int|WP_Error Product id.
 */
function thread_create_product( $d ) {
	$sized = ! empty( $d['sizes'] );
	$p     = $sized ? new WC_Product_Variable() : new WC_Product_Simple();
	$p->set_name( $d['name'] );
	$p->set_status( $d['status'] );
	$p->set_short_description( $d['short'] );
	$p->set_description( $d['long'] ?: $d['short'] );
	$p->set_category_ids( $d['category_ids'] );
	$p->set_featured( (bool) $d['star'] );
	$p->set_image_id( (int) $d['image'] );
	$p->set_gallery_image_ids( $d['gallery'] );

	$attrs = [];
	$make  = function ( $tax, $ids, $for_sizes ) use ( &$attrs ) {
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
		$a->set_name( $tax );
		$a->set_options( array_map( 'intval', $ids ) );
		$a->set_position( count( $attrs ) );
		$a->set_visible( true );
		$a->set_variation( $for_sizes );
		$attrs[] = $a;
	};
	if ( $sized ) { $make( 'pa_size', array_keys( $d['sizes'] ), true ); }
	if ( $d['colour_id'] ) { $make( 'pa_color', [ $d['colour_id'] ], false ); }
	$p->set_attributes( $attrs );

	if ( ! $sized ) {
		$p->set_regular_price( $d['price'] );
		$p->set_sale_price( $d['sale'] );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( (int) $d['stock'] );
	}
	$id = $p->save();
	if ( ! $id ) { return new WP_Error( 'thread', 'The product could not be saved.' ); }

	if ( $sized ) {
		$n = 0;
		foreach ( $d['sizes'] as $term_id => $stock ) {
			$t = get_term( $term_id, 'pa_size' );
			if ( ! $t || is_wp_error( $t ) ) { continue; }
			$v = new WC_Product_Variation();
			$v->set_parent_id( $id );
			$v->set_attributes( [ 'pa_size' => $t->slug ] );
			$v->set_regular_price( $d['price'] );
			$v->set_sale_price( $d['sale'] );
			$v->set_manage_stock( true );
			$v->set_stock_quantity( (int) $stock );
			$v->set_menu_order( $n++ );
			$v->set_status( 'publish' );
			$v->save();
		}
		WC_Product_Variable::sync( $id );
	}
	wc_delete_product_transients( $id );
	return $id;
}

add_action( 'admin_post_thread_add_product', function () {
	if ( ! current_user_can( 'publish_products' ) ) { wp_die( 'Sorry, you cannot add products.' ); }
	check_admin_referer( 'thread_add_product' );
	$in   = wp_unslash( $_POST );
	$back = admin_url( 'admin.php?page=thread' );
	$name = sanitize_text_field( $in['name'] ?? '' );
	$price = wc_format_decimal( $in['price'] ?? '' );
	$sale  = wc_format_decimal( $in['sale'] ?? '' );
	$ids   = function ( $v ) { return array_values( array_filter( array_map( 'absint', explode( ',', (string) $v ) ), 'wp_attachment_is_image' ) ); };
	$image = $ids( $in['image'] ?? '' );
	$oops  = [];
	if ( '' === $name ) { $oops[] = 'Give the product a name.'; }
	if ( ! is_numeric( $price ) || (float) $price <= 0 ) { $oops[] = 'Add a price above zero.'; }
	if ( '' !== $sale && (float) $sale >= (float) $price ) { $oops[] = 'The sale price must be lower than the price.'; }
	if ( ! $image ) { $oops[] = 'Choose a main photo.'; }

	$cat = 'new' === ( $in['category'] ?? '' ) ? thread_term_id( sanitize_text_field( $in['category_new'] ?? '' ), 'product_cat' ) : absint( $in['category'] ?? 0 );
	if ( ! $cat ) { $oops[] = 'Choose a category, or name a new one.'; }

	$sizes = [];
	$one   = 'one' === ( $in['sizing'] ?? 'sizes' );
	if ( ! $one ) {
		foreach ( (array) ( $in['size'] ?? [] ) as $tid ) { $sizes[ absint( $tid ) ] = absint( $in['stock'][ absint( $tid ) ] ?? 0 ); }
		foreach ( array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $in['size_new'] ?? '' ) ) ) ) as $s ) { $tid = thread_term_id( $s, 'pa_size' ); if ( $tid ) { $sizes[ $tid ] = absint( $in['stock_new'] ?? 10 ); } }
		unset( $sizes[0] );
		if ( ! $sizes ) { $oops[] = 'Tick at least one size, or choose “One size”.'; }
	}
	if ( $oops ) {
		set_transient( 'thread_form_' . get_current_user_id(), [ 'oops' => $oops, 'in' => $in ], 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( $back );
		exit;
	}
	$colour = 'new' === ( $in['colour'] ?? '' ) ? thread_term_id( sanitize_text_field( $in['colour_new'] ?? '' ), 'pa_color' ) : absint( $in['colour'] ?? 0 );
	if ( $colour && 'new' === ( $in['colour'] ?? '' ) ) { update_term_meta( $colour, 'thread_hex', sanitize_hex_color( $in['colour_hex'] ?? '' ) ?: '#cccccc' ); }
	$id = thread_create_product( [
		'name' => $name, 'price' => $price, 'sale' => $sale, 'category_ids' => [ $cat ], 'colour_id' => $colour, 'sizes' => $sizes, 'stock' => absint( $in['stock_one'] ?? 10 ),
		'image' => $image[0] ?? 0, 'gallery' => $ids( $in['gallery'] ?? '' ),
		'short' => sanitize_textarea_field( $in['short'] ?? '' ), 'long' => sanitize_textarea_field( $in['long'] ?? '' ),
		'star' => ! empty( $in['star'] ), 'status' => isset( $in['draft'] ) ? 'draft' : 'publish',
	] );
	if ( is_wp_error( $id ) ) {
		set_transient( 'thread_form_' . get_current_user_id(), [ 'oops' => [ $id->get_error_message() ], 'in' => $in ], 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( $back );
		exit;
	}
	wp_safe_redirect( add_query_arg( 'added', $id, $back ) );
	exit;
} );

function thread_add_product_screen() {
	$key  = 'thread_form_' . get_current_user_id();
	$old  = get_transient( $key );
	delete_transient( $key );
	$in   = $old['in'] ?? [];
	$v    = function ( $k, $d = '' ) use ( $in ) { return esc_attr( is_scalar( $in[ $k ] ?? null ) ? $in[ $k ] : $d ); };
	$cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
	$cols = get_terms( [ 'taxonomy' => 'pa_color', 'hide_empty' => false ] );
	$size = get_terms( [ 'taxonomy' => 'pa_size', 'hide_empty' => false ] );
	$pick = function ( $name, $label, $hint, $many = false ) use ( $in ) {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) ( $in[ $name ] ?? '' ) ) ) );
		?>
		<div class="tha-media" data-tha-media <?php echo $many ? 'data-many' : ''; ?>>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
			<div class="tha-media-p"><?php foreach ( $ids as $id ) { echo wp_get_attachment_image( $id, 'medium' ); } ?></div>
			<button type="button" class="button" data-pick><?php echo esc_html( $label ); ?></button> <button type="button" class="button-link" data-clear <?php echo $ids ? '' : 'hidden'; ?>>Remove</button>
			<p class="description"><?php echo esc_html( $hint ); ?></p>
		</div>
		<?php
	};
	$added = isset( $_GET['added'] ) ? wc_get_product( absint( $_GET['added'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap tha">
		<h1>Add a product</h1>
		<p class="tha-lead">Fill this in and the product appears in the shop, its category, the filters and search by itself. No design work needed.</p>
		<?php if ( $added ) : ?>
			<div class="notice notice-success"><p><strong><?php echo esc_html( $added->get_name() ); ?></strong> is <?php echo 'publish' === $added->get_status() ? 'live in your shop' : 'saved as a draft'; ?>. <a href="<?php echo esc_url( $added->get_permalink() ); ?>">See it</a> &nbsp; <a href="<?php echo esc_url( get_edit_post_link( $added->get_id() ) ); ?>">Edit it</a></p></div>
		<?php endif; ?>
		<?php if ( ! empty( $old['oops'] ) ) : ?><div class="notice notice-error"><p><?php echo implode( '<br>', array_map( 'esc_html', $old['oops'] ) ); // phpcs:ignore ?></p></div><?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tha-form" data-tha-form>
			<input type="hidden" name="action" value="thread_add_product"><?php wp_nonce_field( 'thread_add_product' ); ?>
			<div class="tha-main">
				<section><h2>What is it?</h2>
					<p><label for="tp-name">Name</label><input id="tp-name" name="name" type="text" required value="<?php echo $v( 'name' ); // phpcs:ignore ?>" placeholder="Striped Cotton Shirt"></p>
					<p><label for="tp-short">One line about it</label><textarea id="tp-short" name="short" rows="2" placeholder="A soft striped shirt with a relaxed collar."><?php echo esc_textarea( $in['short'] ?? '' ); ?></textarea></p>
					<p><label for="tp-long">More details <em>(optional)</em></label><textarea id="tp-long" name="long" rows="4" placeholder="Fabric, weight, buttons, length…"><?php echo esc_textarea( $in['long'] ?? '' ); ?></textarea></p>
					<div class="tha-2">
						<p><label for="tp-cat">Category</label><select id="tp-cat" name="category" required data-tha-new="cat"><option value="">Choose…</option><?php foreach ( $cats as $c ) : ?><option value="<?php echo (int) $c->term_id; ?>" <?php selected( $v( 'category' ), (string) $c->term_id ); ?>><?php echo esc_html( $c->name ); ?></option><?php endforeach; ?><option value="new" <?php selected( $v( 'category' ), 'new' ); ?>>+ New category</option></select></p>
						<p data-tha-show="cat" hidden><label for="tp-catn">New category name</label><input id="tp-catn" name="category_new" type="text" value="<?php echo $v( 'category_new' ); // phpcs:ignore ?>"></p>
					</div>
				</section>
				<section><h2>Photos</h2><div class="tha-2">
					<div><h3>Main photo</h3><?php $pick( 'image', 'Choose photo', 'Portrait photos look best, 1000 × 1250 pixels or larger.' ); ?></div>
					<div><h3>More photos</h3><?php $pick( 'gallery', 'Add photos', 'Back, detail, fabric. Choose several at once. With one photo only, the product page shows two close-ups of it.', true ); ?></div>
				</div></section>
				<section><h2>Price</h2><div class="tha-2">
					<p><label for="tp-price">Price (<?php echo esc_html( html_entity_decode( get_woocommerce_currency_symbol() ) ); ?>)</label><input id="tp-price" name="price" type="number" min="1" step="any" required value="<?php echo $v( 'price' ); // phpcs:ignore ?>"></p>
					<p><label for="tp-sale">Sale price <em>(optional)</em></label><input id="tp-sale" name="sale" type="number" min="1" step="any" value="<?php echo $v( 'sale' ); // phpcs:ignore ?>"></p>
				</div></section>
				<section><h2>Colour</h2>
					<div class="tha-cols"><?php foreach ( $cols as $c ) : ?><label><input type="radio" name="colour" value="<?php echo (int) $c->term_id; ?>" data-hex="<?php echo esc_attr( thread_colour_hex( $c->slug ) ); ?>" data-name="<?php echo esc_attr( $c->name ); ?>" <?php checked( $v( 'colour' ), (string) $c->term_id ); ?>><span><i style="background:<?php echo esc_attr( thread_colour_hex( $c->slug ) ); ?>"></i><?php echo esc_html( $c->name ); ?></span></label><?php endforeach; ?><label><input type="radio" name="colour" value="new" data-tha-new="col" <?php checked( $v( 'colour' ), 'new' ); ?>><span>+ New colour</span></label></div>
					<div class="tha-2" data-tha-show="col" hidden><p><label for="tp-coln">Colour name</label><input id="tp-coln" name="colour_new" type="text" value="<?php echo $v( 'colour_new' ); // phpcs:ignore ?>" placeholder="Teal"></p><p><label for="tp-colh">Shade</label><input id="tp-colh" name="colour_hex" type="color" value="<?php echo $v( 'colour_hex', '#1f7a78' ); // phpcs:ignore ?>"></p></div>
				</section>
				<section><h2>Sizes and stock</h2>
					<p class="tha-cols"><label><input type="radio" name="sizing" value="sizes" <?php checked( $v( 'sizing', 'sizes' ), 'sizes' ); ?> data-tha-size><span>Comes in sizes</span></label><label><input type="radio" name="sizing" value="one" <?php checked( $v( 'sizing' ), 'one' ); ?> data-tha-size><span>One size</span></label></p>
					<div data-tha-sizes><table class="tha-size"><tbody><?php foreach ( $size as $s ) : $on = $in ? in_array( (string) $s->term_id, array_map( 'strval', (array) ( $in['size'] ?? [] ) ), true ) : true; ?><tr><td><label><input type="checkbox" name="size[]" value="<?php echo (int) $s->term_id; ?>" <?php checked( $on ); ?>> <?php echo esc_html( $s->name ); ?></label></td><td><label><input type="number" min="0" name="stock[<?php echo (int) $s->term_id; ?>]" value="<?php echo esc_attr( $in['stock'][ $s->term_id ] ?? 10 ); ?>"> in stock</label></td></tr><?php endforeach; ?></tbody></table>
						<div class="tha-2"><p><label for="tp-sn">Other sizes <em>(optional, with commas)</em></label><input id="tp-sn" name="size_new" type="text" placeholder="2XL, 3XL" value="<?php echo $v( 'size_new' ); // phpcs:ignore ?>"></p><p><label for="tp-ss">Stock for each of those</label><input id="tp-ss" name="stock_new" type="number" min="0" value="<?php echo $v( 'stock_new', '10' ); // phpcs:ignore ?>"></p></div></div>
					<p data-tha-one hidden><label for="tp-so">How many do you have?</label><input id="tp-so" name="stock_one" type="number" min="0" value="<?php echo $v( 'stock_one', '10' ); // phpcs:ignore ?>"></p>
				</section>
			</div>
			<aside class="tha-side">
				<h2>Preview</h2>
				<div class="tha-card"><div class="tha-ph"><span>Your photo</span></div><b data-p-name>Product name</b><p><span data-p-price>Price</span> <s data-p-was></s></p><p class="c"><i data-p-hex></i><span data-p-col>Colour</span></p></div>
				<p><label class="tha-star"><input type="checkbox" name="star" value="1" <?php checked( $in ? ! empty( $in['star'] ) : true ); ?>> Show it on the home page</label></p>
				<button class="button button-primary button-hero" name="publish" value="1">Add to the shop</button>
				<button class="button" name="draft" value="1">Save as draft</button>
			</aside>
		</form>

		<section class="tha-help">
			<h2>Later on</h2>
			<ul>
				<li><b>Change a price, photo or stock:</b> open <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>">All products</a> and click the product. Prices and stock per size are under “Variations”.</li>
				<li><b>Make a similar product quickly:</b> point at a product in that list and click “Duplicate”.</li>
				<li><b>Show or hide it on the home page:</b> click the star in that list.</li>
				<li><b>Add many at once:</b> use <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=product_importer' ) ); ?>">Import</a> with a CSV (spreadsheet) file.</li>
				<li><b>Change a category’s photo or order:</b> open <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>">Categories</a>, then edit it or drag it.</li>
			</ul>
		</section>
	</div>
	<?php
}
