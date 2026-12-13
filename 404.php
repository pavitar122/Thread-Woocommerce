<?php
/**
 * Page not found.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content" class="lost">
	<section class="ban wrap"><div>
		<?php echo thread_split( 'We lost the thread.', 'h1' ); // phpcs:ignore ?>
		<p>This page has moved or never existed. Try the shop, or search for what you had in mind.</p>
		<form class="sf" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo thread_icon( 'search' ); // phpcs:ignore ?><input type="search" name="s" aria-label="Search for clothes" placeholder="Try “dress”" required><button class="btn"><span>Search</span></button></form>
	</div><?php echo thread_weave(); // phpcs:ignore ?></section>
	<section class="wrap sec"><div class="line-h"><?php echo thread_split( 'Newest pieces' ) . thread_btn( 'Shop all', wc_get_page_permalink( 'shop' ), 'lnk' ); // phpcs:ignore ?></div>
		<ul class="grid"><?php foreach ( thread_get_products( [ 'limit' => 4 ] ) as $i => $p ) { thread_card( $p, $i ); } ?></ul>
	</section>
</main>
<?php
get_footer();
