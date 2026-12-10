<?php
/**
 * Sign in / create account: photo panel on the left, forms on the right.
 *
 * @version 9.9.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$can_register  = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
$show_register = $can_register && ! empty( $_POST['register'] ); // phpcs:ignore WordPress.Security.NonceVerification
$shop_url      = wc_get_page_permalink( 'shop' );

do_action( 'woocommerce_before_customer_login_form' ); ?>

<div class="thread-auth" id="customer_login">

	<div class="thread-auth-visual">
		<?php echo thread_account_photo_html(); // phpcs:ignore ?>
		<div class="thread-auth-visual-copy">
			<span class="thread-auth-kicker">Thread account</span>
			<p class="thread-auth-title">Your wardrobe, all in one place.</p>
			<ul>
				<li><?php echo thread_account_icon( 'check', 16 ); // phpcs:ignore ?>Track orders and start returns in a tap</li>
				<li><?php echo thread_account_icon( 'check', 16 ); // phpcs:ignore ?>Save addresses for a faster checkout</li>
				<li><?php echo thread_account_icon( 'check', 16 ); // phpcs:ignore ?>Early access to new drops and members-only offers</li>
			</ul>
		</div>
	</div>

	<div class="thread-auth-panel">
		<?php if ( $can_register ) : ?>
			<div class="thread-auth-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account', 'thread-elementor' ); ?>">
				<button type="button" role="tab" id="thread-tab-login" aria-controls="thread-panel-login" aria-selected="<?php echo $show_register ? 'false' : 'true'; ?>" data-auth-tab="login">Sign in</button>
				<button type="button" role="tab" id="thread-tab-register" aria-controls="thread-panel-register" aria-selected="<?php echo $show_register ? 'true' : 'false'; ?>" data-auth-tab="register">Create account</button>
			</div>
		<?php endif; ?>

		<section class="thread-auth-section" id="thread-panel-login" role="<?php echo $can_register ? 'tabpanel' : 'region'; ?>" aria-labelledby="<?php echo $can_register ? 'thread-tab-login' : 'thread-login-title'; ?>" <?php echo $show_register ? 'hidden' : ''; ?>>
			<h1 id="thread-login-title">Welcome back</h1>
			<p class="thread-auth-lede">Sign in to see your orders, returns and saved details.</p>

			<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>

				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="username">Email or username&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" placeholder="you@example.com" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
				</p>
				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<span class="thread-label-row">
						<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<a class="thread-forgot" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Forgot password?</a>
					</span>
					<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
				</p>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<p class="form-row thread-auth-remember">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
						<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span>Keep me signed in</span>
					</label>
				</p>
				<p class="form-row">
					<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
					<button type="submit" class="woocommerce-button button woocommerce-form-login__submit thread-auth-submit" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>">Sign in</button>
				</p>

				<?php do_action( 'woocommerce_login_form_end' ); ?>

			</form>

			<?php if ( $can_register ) : ?>
				<p class="thread-auth-switch">New to Thread? <button type="button" data-auth-tab="register">Create an account</button></p>
			<?php else : ?>
				<div class="thread-auth-guest">
					<strong>New to Thread?</strong>
					<p>You don't need an account to shop. Check out as a guest and we will email you every update about your order.</p>
					<a class="thread-btn is-outline" href="<?php echo esc_url( $shop_url ); ?>">Start shopping</a>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( $can_register ) : ?>
			<section class="thread-auth-section" id="thread-panel-register" role="tabpanel" aria-labelledby="thread-tab-register" <?php echo $show_register ? '' : 'hidden'; ?>>
				<h1>Create your account</h1>
				<p class="thread-auth-lede">Join in seconds. Track orders, save addresses and get early access to new drops.</p>

				<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >

					<?php do_action( 'woocommerce_register_form_start' ); ?>

					<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
						<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
							<label for="reg_username"><?php esc_html_e( 'Username', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
							<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
						</p>
					<?php endif; ?>

					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" placeholder="you@example.com" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
					</p>

					<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
						<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
							<label for="reg_password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
							<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" />
						</p>
					<?php else : ?>
						<p class="thread-auth-note">We will email you a link to set your password.</p>
					<?php endif; ?>

					<?php do_action( 'woocommerce_register_form' ); ?>

					<p class="woocommerce-form-row form-row">
						<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
						<button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit thread-auth-submit" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>">Create account</button>
					</p>

					<?php do_action( 'woocommerce_register_form_end' ); ?>

				</form>

				<p class="thread-auth-switch">Already have an account? <button type="button" data-auth-tab="login">Sign in</button></p>
			</section>
		<?php endif; ?>
	</div>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
