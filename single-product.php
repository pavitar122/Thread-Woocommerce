<?php
/**
 * Product page. Laid out by the Elementor template "Product page" (Appearance → Ultimate Addons list);
 * without it, the theme prints the same parts itself.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header( 'shop' );
?>
<main id="content" class="el-page">
	<?php
	while ( have_posts() ) :
		the_post();
		global $product;
		$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		do_action( 'woocommerce_before_single_product' );
		$template = thread_product_template_id();
		if ( $template ) {
			echo thread_elementor_part( $template ); // phpcs:ignore
		} else {
			thread_product_main();
			echo '<section class="wrap sec">' . thread_split( 'Goes well with' ) . '<ul class="grid">'; // phpcs:ignore
			foreach ( thread_get_products( [ 'source' => 'related', 'limit' => 4 ] ) as $i => $p ) { thread_card( $p, $i ); }
			echo '</ul></section>';
		}
		do_action( 'woocommerce_after_single_product' );
	endwhile;
	?>
</main>
<?php
get_footer( 'shop' );
