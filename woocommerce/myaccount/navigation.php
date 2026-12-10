<?php
/**
 * Account menu with icons (side menu on desktop, scrolling chips on mobile).
 *
 * @version 9.3.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_account_navigation' );
?>

<nav class="woocommerce-MyAccount-navigation thread-account-nav" aria-label="<?php esc_attr_e( 'Account pages', 'woocommerce' ); ?>">
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
			<li class="<?php echo wc_get_account_menu_item_classes( $endpoint ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo wc_is_current_account_menu_item( $endpoint ) ? 'aria-current="page"' : ''; ?>>
					<?php echo thread_account_icon( $endpoint, 19 ); // phpcs:ignore ?>
					<span><?php echo esc_html( $label ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<div class="thread-account-help">
		<strong>Need a hand?</strong>
		<p>Questions about sizing, delivery or returns? We reply within a day.</p>
		<a href="<?php echo esc_url( get_permalink( get_page_by_path( 'contact' ) ) ); ?>">Contact us <?php echo thread_account_icon( 'arrow', 14 ); // phpcs:ignore ?></a>
	</div>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
