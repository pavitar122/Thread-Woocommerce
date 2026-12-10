<?php
/**
 * Bag page: item cards on the left, order summary on the right, suggestions below.
 *
 * Keeps the class names WooCommerce's cart script relies on (.woocommerce-cart-form,
 * .woocommerce-cart-form__contents, .cart_item, .product-remove > a, update_cart, div.cart_totals).
 *
 * @version 11.0.0
 */
defined( 'ABSPATH' ) || exit;

$count = WC()->cart->get_cart_contents_count();

do_action( 'woocommerce_before_cart' );
?>
<div class="thread-cart">
	<div class="thread-cart-main">
		<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<?php do_action( 'woocommerce_before_cart_table' ); ?>

			<div class="thread-cart-head">
				<h1>Your bag <span><?php echo esc_html( sprintf( _n( '%d item', '%d items', $count, 'thread-elementor' ), $count ) ); ?></span></h1>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="thread-cart-continue">← Continue shopping</a>
			</div>

			<?php echo thread_free_ship_html(); // phpcs:ignore ?>

			<div class="thread-cart-items woocommerce-cart-form__contents">
				<?php do_action( 'woocommerce_before_cart_contents' ); ?>
				<?php
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
					$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
					$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
					$visible    = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );
					if ( ! ( $_product instanceof WC_Product ) || ! $_product->exists() || $cart_item['quantity'] < 1 || ! $visible ) {
						continue;
					}
					$info      = thread_cart_item_info( $cart_item );
					$link      = apply_filters( 'woocommerce_cart_item_permalink', $info['link'], $cart_item, $cart_item_key );
					$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_single' ), $cart_item, $cart_item_key );
					$max_qty   = $_product->is_sold_individually() ? 1 : $_product->get_max_purchase_quantity();
					$min_qty   = $_product->is_sold_individually() ? 1 : 0;
					?>
					<article class="thread-cart-item woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
						<a class="thread-cart-thumb" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // phpcs:ignore ?></a>

						<div class="thread-cart-info">
							<div class="thread-cart-top">
								<div>
									<?php if ( $info['cat'] ) : ?><span class="thread-cart-cat"><?php echo esc_html( $info['cat'] ); ?></span><?php endif; ?>
									<h2 class="thread-cart-name product-name">
										<?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $info['name'] ); ?></a><?php else : echo esc_html( $info['name'] ); endif; ?>
									</h2>
									<?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); ?>
									<p class="thread-cart-attrs">
										<?php if ( $info['size'] ) : ?><span>Size <strong><?php echo esc_html( $info['size'] ); ?></strong></span><?php endif; ?>
										<?php if ( $info['colour'] ) : ?><span><i class="thread-swatch" style="--swatch:<?php echo esc_attr( thread_colour_hex( $info['colour']->slug ) ); ?>"></i><?php echo esc_html( $info['colour']->name ); ?></span><?php endif; ?>
									</p>
									<?php
									if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
										echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>', $product_id ) );
									}
									?>
								</div>
								<div class="thread-cart-price product-subtotal">
									<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore ?>
									<?php if ( $info['regular'] ) : ?><del><?php echo wc_price( $info['regular'] * $cart_item['quantity'] ); // phpcs:ignore ?></del><?php endif; ?>
								</div>
							</div>

							<div class="thread-cart-bottom">
								<div class="thread-qty product-quantity">
									<button type="button" class="thread-qty-btn" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'thread-elementor' ); ?>">−</button>
									<?php
									$qty_html = woocommerce_quantity_input(
										[
											'input_name'   => "cart[{$cart_item_key}][qty]",
											'input_value'  => $cart_item['quantity'],
											'max_value'    => $max_qty,
											'min_value'    => $min_qty,
											'product_name' => $info['name'],
										],
										$_product,
										false
									);
									echo apply_filters( 'woocommerce_cart_item_quantity', $qty_html, $cart_item_key, $cart_item ); // phpcs:ignore
									?>
									<button type="button" class="thread-qty-btn" data-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'thread-elementor' ); ?>">+</button>
								</div>
								<?php if ( $cart_item['quantity'] > 1 ) : ?>
									<span class="thread-cart-each"><?php echo WC()->cart->get_product_price( $_product ); // phpcs:ignore ?> each</span>
								<?php endif; ?>
								<span class="product-remove">
									<?php
									echo apply_filters( // phpcs:ignore
										'woocommerce_cart_item_remove_link',
										sprintf(
											'<a role="button" href="%s" class="remove thread-cart-remove" aria-label="%s" data-product_id="%s" data-product_sku="%s"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg><span>Remove</span></a>',
											esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
											esc_attr( sprintf( __( 'Remove %s from cart', 'woocommerce' ), $info['name'] ) ),
											esc_attr( $product_id ),
											esc_attr( $_product->get_sku() )
										),
										$cart_item_key
									);
									?>
								</span>
							</div>
						</div>
					</article>
					<?php
				}
				?>
				<?php do_action( 'woocommerce_cart_contents' ); ?>
			</div>

			<div class="thread-cart-actions actions">
				<?php if ( wc_coupons_enabled() ) : ?>
					<details class="thread-coupon"<?php echo WC()->cart->get_applied_coupons() ? ' open' : ''; ?>>
						<summary>Have a promo code?</summary>
						<div class="coupon">
							<label for="coupon_code" class="screen-reader-text"><?php esc_html_e( 'Coupon:', 'woocommerce' ); ?></label>
							<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Enter promo code', 'thread-elementor' ); ?>" />
							<button type="submit" class="button" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>">Apply</button>
							<?php do_action( 'woocommerce_cart_coupon' ); ?>
						</div>
					</details>
				<?php endif; ?>

				<button type="submit" class="button thread-update-cart" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>
				<?php do_action( 'woocommerce_cart_actions' ); ?>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</div>

			<?php do_action( 'woocommerce_after_cart_contents' ); ?>
			<?php do_action( 'woocommerce_after_cart_table' ); ?>
		</form>
	</div>

	<aside class="thread-cart-side">
		<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>
		<div class="cart-collaterals">
			<?php do_action( 'woocommerce_cart_collaterals' ); ?>
		</div>
		<ul class="thread-cart-perks">
			<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg><span><strong>Free 30-day returns</strong> and size exchanges</span></li>
			<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg><span><strong>Delivered in 3–5 days</strong>, or 1–2 with express</span></li>
			<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span><strong>Need help?</strong> <a href="<?php echo esc_url( get_permalink( get_page_by_path( 'contact' ) ) ); ?>">Talk to our team</a></span></li>
		</ul>
	</aside>
</div>

<?php thread_cart_suggestions_html( 'Complete the look' ); ?>

<?php do_action( 'woocommerce_after_cart' ); ?>
