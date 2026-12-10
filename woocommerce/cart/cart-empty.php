<?php
/**
 * Empty bag. Keeps .wc-empty-cart-message, which WooCommerce's cart script looks for
 * when the last item is removed.
 *
 * @version 7.0.1
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' );

$cats = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
?>
<div class="wc-empty-cart-message thread-cart-empty">
	<span class="thread-cart-empty-icon"><?php echo thread_bag_svg( 40 ); // phpcs:ignore ?></span>
	<h1 class="cart-empty">Your bag is empty</h1>
	<p>Nothing in here yet. Start with our best sellers, or browse by category.</p>
	<a class="thread-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">Shop all products</a>
	<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
		<nav class="thread-cart-empty-cats" aria-label="<?php esc_attr_e( 'Product categories', 'thread-elementor' ); ?>">
			<?php foreach ( $cats as $c ) : ?><a href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
		</nav>
	<?php endif; ?>
</div>

<?php thread_cart_suggestions_html( 'Popular right now' ); ?>
