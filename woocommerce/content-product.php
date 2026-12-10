<?php
/**
 * Product card used in every product grid (shop, categories, home page, related products).
 */
defined( 'ABSPATH' ) || exit;

global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$link     = $product->get_permalink();
$cats     = get_the_terms( $product->get_id(), 'product_cat' );
$cat_name = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
$colours  = wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] );
$discount = thread_discount_percent( $product );
$is_new   = ( time() - $product->get_date_created()->getTimestamp() ) < 45 * DAY_IN_SECONDS;
?>
<li <?php wc_product_class( 'thread-card', $product ); ?>>
	<div class="thread-card-media">
		<a href="<?php echo esc_url( $link ); ?>" class="woocommerce-LoopProduct-link woocommerce-loop-product__link" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
			<?php echo $product->get_image( 'woocommerce_single', [ 'loading' => 'lazy' ] ); // phpcs:ignore ?>
		</a>
		<div class="thread-card-badges">
			<?php if ( ! $product->is_in_stock() ) : ?>
				<span class="thread-badge-pill is-muted">Sold out</span>
			<?php elseif ( $discount ) : ?>
				<span class="thread-badge-pill is-sale">−<?php echo esc_html( $discount ); ?>%</span>
			<?php elseif ( $is_new ) : ?>
				<span class="thread-badge-pill">New</span>
			<?php endif; ?>
		</div>
		<button type="button" class="thread-wishlist" aria-label="<?php esc_attr_e( 'Save to wishlist', 'thread-elementor' ); ?>" aria-pressed="false">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
		</button>
		<div class="thread-card-action"><?php woocommerce_template_loop_add_to_cart(); ?></div>
	</div>
	<div class="thread-card-body">
		<div class="thread-card-meta">
			<?php if ( $cat_name ) : ?><span class="thread-card-cat"><?php echo esc_html( $cat_name ); ?></span><?php endif; ?>
			<?php if ( $colours && ! is_wp_error( $colours ) ) : ?>
				<span class="thread-card-swatches">
					<?php foreach ( $colours as $c ) : ?>
						<span class="thread-swatch" style="--swatch:<?php echo esc_attr( thread_colour_hex( $c->slug ) ); ?>" title="<?php echo esc_attr( $c->name ); ?>"></span>
					<?php endforeach; ?>
				</span>
			<?php endif; ?>
		</div>
		<h2 class="woocommerce-loop-product__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
		<span class="price"><?php echo $product->get_price_html(); // phpcs:ignore ?></span>
	</div>
</li>
