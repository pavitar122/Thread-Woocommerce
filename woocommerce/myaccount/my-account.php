<?php
/**
 * Signed-in account shell: greeting header, side menu, content.
 *
 * @version 3.5.0
 */
defined( 'ABSPATH' ) || exit;

$user  = wp_get_current_user();
$since = $user->user_registered ? date_i18n( 'F Y', strtotime( $user->user_registered ) ) : '';
?>
<div class="thread-account">
	<header class="thread-account-head">
		<span class="thread-avatar" aria-hidden="true"><?php echo esc_html( thread_account_initials( $user ) ); ?></span>
		<div class="thread-account-hello">
			<span class="thread-account-kicker">My account</span>
			<p class="thread-account-name">Hello, <?php echo esc_html( thread_account_first_name( $user ) ); ?></p>
			<p class="thread-account-meta">
				<?php echo esc_html( $user->user_email ); ?>
				<?php if ( $since ) : ?><span aria-hidden="true">·</span> Member since <?php echo esc_html( $since ); ?><?php endif; ?>
			</p>
		</div>
		<a class="thread-btn is-outline thread-account-shop" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Continue shopping</a>
	</header>

	<div class="thread-account-grid">
		<?php do_action( 'woocommerce_account_navigation' ); ?>

		<div class="woocommerce-MyAccount-content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</div>
