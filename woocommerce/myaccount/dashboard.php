<?php
/**
 * Account overview: quick stats, latest order, shortcuts.
 *
 * @version 4.4.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$uid        = get_current_user_id();
$customer   = new WC_Customer( $uid );
$all_count  = (int) wc_get_customer_order_count( $uid );
$open_count = count( wc_get_orders( [ 'customer_id' => $uid, 'status' => [ 'pending', 'processing', 'on-hold' ], 'limit' => -1, 'return' => 'ids' ] ) );
$latest     = wc_get_orders( [ 'customer_id' => $uid, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ] );
$latest     = $latest ? $latest[0] : null;
$addresses  = (int) (bool) $customer->get_billing_address_1() + (int) (bool) $customer->get_shipping_address_1();
$help_url   = get_permalink( get_page_by_path( 'help' ) );
$ship_url   = get_permalink( get_page_by_path( 'shipping-returns' ) );
?>

<h1 class="thread-account-title">Overview</h1>

<div class="thread-stats">
	<a class="thread-stat" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">
		<span class="thread-stat-ico"><?php echo thread_account_icon( 'orders' ); // phpcs:ignore ?></span>
		<strong><?php echo esc_html( $all_count ); ?></strong>
		<span><?php echo esc_html( _n( 'Order placed', 'Orders placed', $all_count, 'thread-elementor' ) ); ?></span>
	</a>
	<a class="thread-stat" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">
		<span class="thread-stat-ico"><?php echo thread_account_icon( 'returns' ); // phpcs:ignore ?></span>
		<strong><?php echo esc_html( $open_count ); ?></strong>
		<span>In progress</span>
	</a>
	<a class="thread-stat" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>">
		<span class="thread-stat-ico"><?php echo thread_account_icon( 'edit-address' ); // phpcs:ignore ?></span>
		<strong><?php echo esc_html( $addresses ); ?>/2</strong>
		<span>Addresses saved</span>
	</a>
</div>

<section class="thread-panel">
	<div class="thread-panel-head">
		<h2>Latest order</h2>
		<?php if ( $latest ) : ?><a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">View all orders</a><?php endif; ?>
	</div>
	<?php if ( $latest ) : ?>
		<?php $n = $latest->get_item_count(); ?>
		<div class="thread-latest">
			<?php echo thread_order_thumbs( $latest, 3 ); // phpcs:ignore ?>
			<div class="thread-latest-info">
				<p class="thread-latest-top"><strong>Order #<?php echo esc_html( $latest->get_order_number() ); ?></strong> <?php echo thread_order_status_pill( $latest ); // phpcs:ignore ?></p>
				<p class="thread-latest-meta">
					Placed <?php echo esc_html( wc_format_datetime( $latest->get_date_created() ) ); ?>
					<span aria-hidden="true">·</span> <?php echo esc_html( sprintf( _n( '%d item', '%d items', $n, 'thread-elementor' ), $n ) ); ?>
					<span aria-hidden="true">·</span> <?php echo wp_kses_post( $latest->get_formatted_order_total() ); ?>
				</p>
			</div>
			<a class="thread-btn" href="<?php echo esc_url( $latest->get_view_order_url() ); ?>">View order</a>
		</div>
	<?php else : ?>
		<div class="thread-empty-mini">
			<span class="thread-empty-ico"><?php echo thread_account_icon( 'orders', 26 ); // phpcs:ignore ?></span>
			<div>
				<strong>No orders yet</strong>
				<p>When you place an order, you can track it here.</p>
			</div>
			<a class="thread-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Start shopping</a>
		</div>
	<?php endif; ?>
</section>

<div class="thread-tiles">
	<a class="thread-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">
		<span class="thread-tile-ico"><?php echo thread_account_icon( 'orders' ); // phpcs:ignore ?></span>
		<span class="thread-tile-text"><strong>Orders &amp; returns</strong><span>Track parcels, view invoices and start a return.</span></span>
		<?php echo thread_account_icon( 'arrow', 18 ); // phpcs:ignore ?>
	</a>
	<a class="thread-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>">
		<span class="thread-tile-ico"><?php echo thread_account_icon( 'edit-address' ); // phpcs:ignore ?></span>
		<span class="thread-tile-text"><strong>Addresses</strong><span>Save billing and delivery addresses for a faster checkout.</span></span>
		<?php echo thread_account_icon( 'arrow', 18 ); // phpcs:ignore ?>
	</a>
	<a class="thread-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>">
		<span class="thread-tile-ico"><?php echo thread_account_icon( 'edit-account' ); // phpcs:ignore ?></span>
		<span class="thread-tile-text"><strong>Account details</strong><span>Update your name, email and password.</span></span>
		<?php echo thread_account_icon( 'arrow', 18 ); // phpcs:ignore ?>
	</a>
	<a class="thread-tile" href="<?php echo esc_url( $ship_url ?: $help_url ); ?>">
		<span class="thread-tile-ico"><?php echo thread_account_icon( 'help' ); // phpcs:ignore ?></span>
		<span class="thread-tile-text"><strong>Delivery &amp; returns</strong><span>Free delivery over ₹1,999 and 30-day returns.</span></span>
		<?php echo thread_account_icon( 'arrow', 18 ); // phpcs:ignore ?>
	</a>
</div>

<?php
	do_action( 'woocommerce_account_dashboard' );

	do_action( 'woocommerce_before_my_account' );

	do_action( 'woocommerce_after_my_account' );
