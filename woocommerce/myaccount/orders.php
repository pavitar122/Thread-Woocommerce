<?php
/**
 * Orders as cards: number, status, date, items, total, actions.
 *
 * @version 9.5.0
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders ); ?>

<h1 class="thread-account-title">Orders</h1>

<?php if ( $has_orders ) : ?>

	<div class="thread-orders woocommerce-orders-table woocommerce-MyAccount-orders account-orders-table">
		<?php
		foreach ( $customer_orders->orders as $customer_order ) :
			$order      = wc_get_order( $customer_order ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$item_count = $order->get_item_count() - $order->get_item_count_refunded();
			$actions    = wc_get_account_orders_actions( $order );
			$names      = array_map( function ( $i ) { return $i->get_name(); }, array_values( $order->get_items() ) );
			?>
			<article class="thread-order woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr( $order->get_status() ); ?> order">
				<header class="thread-order-head">
					<div>
						<h2>
							<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View order number %s', 'woocommerce' ), $order->get_order_number() ) ); ?>">Order #<?php echo esc_html( $order->get_order_number() ); ?></a>
						</h2>
						<p>Placed <time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></time></p>
					</div>
					<?php echo thread_order_status_pill( $order ); // phpcs:ignore ?>
				</header>

				<div class="thread-order-body">
					<?php echo thread_order_thumbs( $order, 4 ); // phpcs:ignore ?>
					<div class="thread-order-summary">
						<p class="thread-order-items"><?php echo esc_html( implode( ', ', array_slice( $names, 0, 2 ) ) . ( count( $names ) > 2 ? ' and ' . ( count( $names ) - 2 ) . ' more' : '' ) ); ?></p>
						<p class="thread-order-total"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?> <span>· <?php echo esc_html( sprintf( _n( '%d item', '%d items', $item_count, 'thread-elementor' ), $item_count ) ); ?></span></p>
					</div>
					<?php if ( $actions ) : ?>
						<div class="thread-order-actions">
							<?php
							foreach ( $actions as $key => $action ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
								$label = empty( $action['aria-label'] ) ? sprintf( __( '%1$s order number %2$s', 'woocommerce' ), $action['name'], $order->get_order_number() ) : $action['aria-label'];
								$cls   = 'view' === $key ? 'thread-btn' : 'thread-btn is-outline';
								echo '<a href="' . esc_url( $action['url'] ) . '" class="woocommerce-button button ' . esc_attr( $cls . ' ' . sanitize_html_class( $key ) ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( 'view' === $key ? 'View order' : $action['name'] ) . '</a>';
							}
							?>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination thread-orders-pager">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--previous button thread-btn is-outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">← Newer orders</a>
			<?php endif; ?>
			<?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--next button thread-btn is-outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>">Older orders →</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

<?php else : ?>

	<div class="thread-empty-mini is-large">
		<span class="thread-empty-ico"><?php echo thread_account_icon( 'orders', 28 ); // phpcs:ignore ?></span>
		<div>
			<strong>No orders yet</strong>
			<p>Once you place an order, you can follow it from here.</p>
		</div>
		<a class="thread-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">Browse products</a>
	</div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
