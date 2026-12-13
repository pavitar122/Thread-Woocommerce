<?php
/**
 * Contact form: saves each message under Thread → Messages and emails it to the site administrator.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'thread_message', [
		'labels'       => [ 'name' => 'Messages', 'singular_name' => 'Message', 'menu_name' => 'Messages', 'edit_item' => 'Message', 'search_items' => 'Search messages', 'not_found' => 'No messages yet.' ],
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'thread',
		'supports'     => [ 'title', 'editor' ],
		'capabilities' => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap' => true,
	] );
} );

add_filter( 'manage_thread_message_posts_columns', function () { return [ 'cb' => '<input type="checkbox">', 'title' => 'From', 'topic' => 'About', 'email' => 'Email', 'date' => 'Received' ]; } );
add_action( 'manage_thread_message_posts_custom_column', function ( $col, $id ) {
	if ( 'email' === $col ) { $e = get_post_meta( $id, '_email', true ); echo '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>'; }
	if ( 'topic' === $col ) { echo esc_html( get_post_meta( $id, '_topic', true ) ); }
}, 10, 2 );

function thread_contact_form( $o ) {
	$u = wp_get_current_user();
	?>
	<form class="cf" data-contact method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-ok="<?php echo esc_attr( $o['ok'] ); ?>">
		<input type="hidden" name="action" value="thread_contact"><input type="hidden" name="_n" value="<?php echo esc_attr( wp_create_nonce( 'thread_contact' ) ); ?>">
		<p class="cf-h" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<div class="cf-2">
			<p><label for="cf-name">Your name</label><input id="cf-name" name="name" type="text" required maxlength="80" autocomplete="name" value="<?php echo esc_attr( $u->exists() ? $u->display_name : '' ); ?>"></p>
			<p><label for="cf-email">Email</label><input id="cf-email" name="email" type="email" required maxlength="120" autocomplete="email" value="<?php echo esc_attr( $u->exists() ? $u->user_email : '' ); ?>"></p>
		</div>
		<?php if ( $o['topics'] ) : ?><fieldset><legend>What is it about?</legend><div><?php foreach ( $o['topics'] as $i => $t ) : ?><label class="chip"><input type="radio" name="topic" value="<?php echo esc_attr( $t ); ?>" <?php checked( 0 === $i ); ?>><span><?php echo esc_html( $t ); ?></span></label><?php endforeach; ?></div></fieldset><?php endif; ?>
		<p><label for="cf-msg">Message</label><textarea id="cf-msg" name="message" rows="5" required maxlength="4000"></textarea></p>
		<p class="cf-m" role="status" <?php echo isset( $_GET['sent'] ) ? '' : 'hidden'; // phpcs:ignore WordPress.Security.NonceVerification ?>><?php echo isset( $_GET['sent'] ) ? esc_html( $o['ok'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification ?></p>
		<button class="btn" type="submit"><span><?php echo esc_html( $o['btn'] ); ?></span><?php echo thread_icon( 'arrow' ); // phpcs:ignore ?></button>
	</form>
	<?php
}

/** Check and store one message. Returns '' when fine, or what to fix. */
function thread_contact_save() {
	if ( ! isset( $_POST['_n'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_n'] ), 'thread_contact' ) ) { return 'This page has been open for a while. Reload it and send your message again.'; }
	if ( ! empty( $_POST['website'] ) ) { return ''; } // filled in by a robot: pretend it worked
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$topic = sanitize_text_field( wp_unslash( $_POST['topic'] ?? '' ) );
	$text  = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ), 0, 4000 );
	if ( '' === $name ) { return 'Please add your name.'; }
	if ( ! is_email( $email ) ) { return 'Please check your email address.'; }
	if ( mb_strlen( $text ) < 5 ) { return 'Please write a short message.'; }
	$lock = 'thread_msg_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( (int) get_transient( $lock ) >= 5 ) { return 'You have sent several messages already. Please try again in an hour.'; }
	set_transient( $lock, (int) get_transient( $lock ) + 1, HOUR_IN_SECONDS );
	$id = wp_insert_post( [ 'post_type' => 'thread_message', 'post_status' => 'private', 'post_title' => $name, 'post_content' => $text, 'meta_input' => [ '_email' => $email, '_topic' => $topic ] ] );
	if ( ! $id || is_wp_error( $id ) ) { return 'Something went wrong on our side. Please try again.'; }
	wp_mail( get_option( 'admin_email' ), 'Thread message: ' . ( $topic ?: 'General' ), $text . "\n\n" . $name . "\n" . $email, [ 'Reply-To: ' . str_replace( [ '<', '>', '"', ',' ], '', $name ) . ' <' . $email . '>' ] );
	return '';
}
$thread_contact_ajax = function () { $e = thread_contact_save(); $e ? wp_send_json_error( $e ) : wp_send_json_success(); };
add_action( 'wp_ajax_thread_contact', $thread_contact_ajax );
add_action( 'wp_ajax_nopriv_thread_contact', $thread_contact_ajax );
$thread_contact_post = function () { // without JavaScript
	$e = thread_contact_save();
	if ( $e ) { wp_die( esc_html( $e ), 'Message not sent', [ 'back_link' => true, 'response' => 400 ] ); }
	wp_safe_redirect( add_query_arg( 'sent', 1, wp_get_referer() ?: home_url( '/contact/' ) ) );
	exit;
};
add_action( 'admin_post_thread_contact', $thread_contact_post );
add_action( 'admin_post_nopriv_thread_contact', $thread_contact_post );
