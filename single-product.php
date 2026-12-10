<?php
/**
 * Single product page: gallery + sticky summary, size picker, details accordion, related products.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header( 'shop' );

while ( have_posts() ) :
	the_post();
	global $product;
	$cats     = get_the_terms( $product->get_id(), 'product_cat' );
	$cat      = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0] : null;
	$colours  = wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] );
	$discount = thread_discount_percent( $product );
	$size_url = get_permalink( get_page_by_path( 'size-guide' ) );
	?>
	<main id="content" class="site-main thread-pdp">
		<div class="thread-wrap">
			<?php woocommerce_breadcrumb( [ 'delimiter' => '<span class="sep">/</span>', 'wrap_before' => '<nav class="thread-breadcrumb" aria-label="Breadcrumb">', 'wrap_after' => '</nav>' ] ); ?>
			<?php woocommerce_output_all_notices(); ?>

			<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'thread-pdp-grid', $product ); ?>>
				<div class="thread-pdp-gallery">
					<?php if ( $discount ) : ?><span class="thread-badge-pill is-sale thread-pdp-flag">−<?php echo esc_html( $discount ); ?>%</span><?php endif; ?>
					<?php woocommerce_show_product_images(); ?>
				</div>

				<div class="thread-pdp-summary summary entry-summary">
					<?php if ( $cat ) : ?><a class="thread-pdp-cat" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
					<h1 class="product_title"><?php the_title(); ?></h1>
					<?php woocommerce_template_single_rating(); ?>
					<div class="thread-pdp-price">
						<?php woocommerce_template_single_price(); ?>
						<?php if ( $discount ) : ?><span class="thread-save">You save <?php echo esc_html( $discount ); ?>%</span><?php endif; ?>
					</div>
					<p class="thread-pdp-tax">Inclusive of all taxes</p>

					<div class="thread-pdp-excerpt"><?php woocommerce_template_single_excerpt(); ?></div>

					<?php if ( $colours && ! is_wp_error( $colours ) ) : ?>
						<div class="thread-pdp-colour">
							<span class="thread-pdp-label">Colour</span>
							<span class="thread-swatch is-lg" style="--swatch:<?php echo esc_attr( thread_colour_hex( $colours[0]->slug ) ); ?>"></span>
							<span><?php echo esc_html( $colours[0]->name ); ?></span>
						</div>
					<?php endif; ?>

					<div class="thread-pdp-size-head">
						<span class="thread-pdp-label">Select size</span>
						<?php if ( $size_url ) : ?><a href="<?php echo esc_url( $size_url ); ?>">Size guide</a><?php endif; ?>
					</div>
					<?php woocommerce_template_single_add_to_cart(); ?>

					<ul class="thread-pdp-perks">
						<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg><span><strong>Free delivery</strong> on orders over ₹1,999 · 3–5 business days</span></li>
						<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg><span><strong>30-day returns</strong> · free exchanges on size</span></li>
						<li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span><strong>Secure checkout</strong> · encrypted payments</span></li>
					</ul>

					<div class="thread-pdp-accordion">
						<details open>
							<summary>Product details</summary>
							<div><?php the_content(); ?></div>
						</details>
						<details>
							<summary>Delivery &amp; returns</summary>
							<div><p>Standard delivery in 3–5 business days, free on orders over ₹1,999 (₹99 otherwise). Express delivery in 1–2 business days for ₹199.</p><p>Not quite right? Return unworn items within 30 days for a full refund, or exchange for a different size for free.</p></div>
						</details>
						<?php if ( comments_open() ) : ?>
							<details>
								<summary>Reviews (<?php echo esc_html( $product->get_review_count() ); ?>)</summary>
								<div><?php comments_template(); ?></div>
							</details>
						<?php endif; ?>
					</div>

					<?php woocommerce_template_single_meta(); ?>
				</div>
			</div>
		</div>

		<section class="thread-wrap thread-pdp-related">
			<?php woocommerce_output_related_products(); ?>
		</section>
	</main>
	<?php
	do_action( 'woocommerce_after_single_product' );
endwhile;

get_footer( 'shop' );
