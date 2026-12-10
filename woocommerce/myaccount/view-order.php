<?php
/**
 * Single order: header, progress tracker, updates, then WooCommerce's order details.
 *
 * @version 3.0.0
 */
defined( 'ABSPATH' ) || exit;

$notes  = $order->get_customer_order_notes();
$status = $order->get_status();

// Progress tracker: placed → confirmed → delivered.
$steps = [
	[ 'Order placed', wc_format_datetime( $order->get_date_created() ) ],
	[ 'Confirmed & packing', 'completed' === $order->get_status() ? 'Packed and shipped' : 'We are getting it ready' ],
	[ 'Delivered', $order->get_date_completed() ? wc_format_datetime( $order->get_date_completed() ) : '3–5 business days' ],
];
$reached = [ 'pending' => 0, 'on-hold' => 0, 'failed' => 0, 'processing' => 1, 'completed' => 2 ];
$stopped = in_array( $status, [ 'cancelled', 'refunded', 'failed' ], true );
$current = $reached[ $status ] ?? 0;
?>

<a class="thread-back" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">← All orders</a>

<header class="thread-order-view-head">
	<div>
		<h1 class="thread-account-title">Order #<?php echo esc_html( $order->get_order_number() ); ?></h1>
		<p>Placed on <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></p>
	</div>
	<?php echo thread_order_status_pill( $order ); // phpcs:ignore ?>
</header>

<?php if ( $stopped ) : ?>
	<p class="thread-order-stopped">This order is <?php echo esc_html( strtolower( wc_get_order_status_name( $status ) ) ); ?>. If you have questions, <a href="<?php echo esc_url( get_permalink( get_page_by_path( 'contact' ) ) ); ?>">contact our team</a>.</p>
<?php else : ?>
	<ol class="thread-tracker" aria-label="<?php esc_attr_e( 'Order progress', 'thread-elementor' ); ?>">
		<?php foreach ( $steps as $i => $step ) : ?>
			<li class="<?php echo $i < $current ? 'is-done' : ( $i === $current ? 'is-current' : '' ); ?>" <?php echo $i === $current ? 'aria-current="step"' : ''; ?>>
				<span class="thread-tracker-dot"><?php echo $i <= $current ? thread_account_icon( 'check', 14 ) : ''; // phpcs:ignore ?></span>
				<strong><?php echo esc_html( $step[0] ); ?></strong>
				<span><?php echo esc_html( $step[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>

<?php if ( $notes ) : ?>
	<section class="thread-panel thread-order-updates">
		<div class="thread-panel-head"><h2><?php esc_html_e( 'Order updates', 'woocommerce' ); ?></h2></div>
		<ol class="woocommerce-OrderUpdates commentlist notes">
			<?php foreach ( $notes as $note ) : ?>
				<li class="woocommerce-OrderUpdate comment note">
					<p class="woocommerce-OrderUpdate-meta meta"><?php echo esc_html( date_i18n( 'j F Y, g:ia', strtotime( $note->comment_date ) ) ); ?></p>
					<div class="woocommerce-OrderUpdate-description description"><?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?></div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
<?php endif; ?>

<?php do_action( 'woocommerce_view_order', $order_id ); ?>
