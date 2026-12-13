<?php
/**
 * Shop and product categories. Laid out by the Shop page in Elementor (widget "Thread: shop");
 * without it, the theme prints the same shop itself.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header( 'shop' );
?>
<main id="content" class="el-page">
	<?php
	$shop = wc_get_page_id( 'shop' );
	if ( thread_editing_shop() ) {
		while ( have_posts() ) { the_post(); the_content(); }
	} elseif ( thread_is_elementor_page( $shop ) ) {
		echo thread_elementor_part( $shop ); // phpcs:ignore
	} else {
		thread_shop_render();
	}
	?>
</main>
<?php
get_footer( 'shop' );
