<?php
/**
 * Shop & product-category pages: header, category pills, filter sidebar, product grid.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header( 'shop' );

$term      = is_product_taxonomy() ? get_queried_object() : null;
$shop_url  = wc_get_page_permalink( 'shop' );
$title     = $term ? $term->name : 'Shop all';
$intro     = ( $term && $term->description ) ? wp_strip_all_tags( $term->description ) : 'Considered layers, everyday essentials and pieces designed for repeat wear.';
$all_count = (int) wp_count_posts( 'product' )->publish;
$cats      = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
$active_filters = array_intersect( array_keys( $_GET ), [ 'filter_size', 'filter_color', 'min_price', 'max_price', 'on_sale', 'in_stock', 'rating_filter' ] ); // phpcs:ignore WordPress.Security.NonceVerification
?>
<main id="content" class="site-main thread-shop">

	<section class="thread-shop-hero">
		<div class="thread-wrap">
			<?php woocommerce_breadcrumb( [ 'delimiter' => '<span class="sep">/</span>', 'wrap_before' => '<nav class="thread-breadcrumb" aria-label="Breadcrumb">', 'wrap_after' => '</nav>' ] ); ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $intro ); ?></p>
			<nav class="thread-cat-pills" aria-label="<?php esc_attr_e( 'Product categories', 'thread-elementor' ); ?>">
				<a href="<?php echo esc_url( $shop_url ); ?>" class="<?php echo $term ? '' : 'is-active'; ?>">All <span><?php echo esc_html( $all_count ); ?></span></a>
				<?php foreach ( $cats as $c ) : ?>
					<a href="<?php echo esc_url( get_term_link( $c ) ); ?>" class="<?php echo ( $term && $term->term_id === $c->term_id ) ? 'is-active' : ''; ?>"><?php echo esc_html( $c->name ); ?> <span><?php echo esc_html( $c->count ); ?></span></a>
				<?php endforeach; ?>
			</nav>
		</div>
	</section>

	<div class="thread-wrap thread-shop-layout">

		<aside class="thread-filters" id="thread-filters" aria-label="<?php esc_attr_e( 'Filters', 'thread-elementor' ); ?>">
			<div class="thread-filters-head">
				<strong>Filters</strong>
				<?php if ( $active_filters ) : ?><a href="<?php echo esc_url( $term ? get_term_link( $term ) : $shop_url ); ?>" class="thread-filters-clear">Clear all</a><?php endif; ?>
				<button type="button" class="thread-filters-close" data-filters-close aria-label="<?php esc_attr_e( 'Close filters', 'thread-elementor' ); ?>">×</button>
			</div>

			<?php the_widget( 'WC_Widget_Layered_Nav_Filters', [ 'title' => 'Active filters' ], [ 'before_widget' => '<section class="thread-filter thread-filter-active widget %s">', 'after_widget' => '</section>', 'before_title' => '<h3>', 'after_title' => '</h3>' ] ); ?>

			<details class="thread-filter" open>
				<summary>Category</summary>
				<ul class="thread-filter-list">
					<li><a href="<?php echo esc_url( $shop_url ); ?>" class="<?php echo $term ? '' : 'is-active'; ?>">All products <span><?php echo esc_html( $all_count ); ?></span></a></li>
					<?php foreach ( $cats as $c ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $c ) ); ?>" class="<?php echo ( $term && $term->term_id === $c->term_id ) ? 'is-active' : ''; ?>"><?php echo esc_html( $c->name ); ?> <span><?php echo esc_html( $c->count ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</details>

			<details class="thread-filter" open>
				<summary>Price</summary>
				<?php the_widget( 'WC_Widget_Price_Filter', [ 'title' => '' ], [ 'before_widget' => '<div class="thread-filter-body widget %s">', 'after_widget' => '</div>', 'before_title' => '<span hidden>', 'after_title' => '</span>' ] ); ?>
			</details>

			<details class="thread-filter thread-filter-size" open>
				<summary>Size</summary>
				<?php the_widget( 'WC_Widget_Layered_Nav', [ 'title' => '', 'attribute' => 'size', 'display_type' => 'list', 'query_type' => 'or' ], [ 'before_widget' => '<div class="thread-filter-body widget %s">', 'after_widget' => '</div>', 'before_title' => '<span hidden>', 'after_title' => '</span>' ] ); ?>
			</details>

			<details class="thread-filter thread-filter-colour" open>
				<summary>Colour</summary>
				<?php the_widget( 'WC_Widget_Layered_Nav', [ 'title' => '', 'attribute' => 'color', 'display_type' => 'list', 'query_type' => 'or' ], [ 'before_widget' => '<div class="thread-filter-body widget %s">', 'after_widget' => '</div>', 'before_title' => '<span hidden>', 'after_title' => '</span>' ] ); ?>
			</details>

			<details class="thread-filter" open>
				<summary>Availability</summary>
				<ul class="thread-filter-list thread-filter-checks">
					<?php
					foreach ( [ 'on_sale' => 'On sale', 'in_stock' => 'In stock only' ] as $key => $label ) :
						$on  = isset( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification
						$url = $on ? remove_query_arg( [ $key, 'paged' ] ) : add_query_arg( $key, '1', remove_query_arg( 'paged' ) );
						?>
						<li><a href="<?php echo esc_url( $url ); ?>" class="<?php echo $on ? 'is-active' : ''; ?>" rel="nofollow"><span class="thread-check" aria-hidden="true"></span><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</details>
		</aside>
		<div class="thread-filters-backdrop" data-filters-close></div>

		<div class="thread-shop-main">
			<div class="thread-shop-toolbar">
				<button type="button" class="thread-filters-toggle" data-filters-open aria-controls="thread-filters">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
					Filters<?php if ( $active_filters ) : ?> <span class="thread-filters-count"><?php echo count( $active_filters ); ?></span><?php endif; ?>
				</button>
				<?php woocommerce_result_count(); ?>
				<?php woocommerce_catalog_ordering(); ?>
			</div>

			<?php woocommerce_output_all_notices(); ?>

			<?php if ( woocommerce_product_loop() ) : ?>
				<?php woocommerce_product_loop_start(); ?>
				<?php while ( have_posts() ) : the_post(); wc_get_template_part( 'content', 'product' ); endwhile; ?>
				<?php woocommerce_product_loop_end(); ?>
				<?php woocommerce_pagination(); ?>
			<?php else : ?>
				<div class="thread-empty">
					<h2>No pieces match those filters.</h2>
					<p>Try removing a filter or browse the full collection.</p>
					<a class="thread-btn" href="<?php echo esc_url( $shop_url ); ?>">View all products</a>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<section class="thread-wrap thread-perks">
		<div><strong>Free shipping</strong><span>On orders over ₹1,999</span></div>
		<div><strong>30-day returns</strong><span>Free and easy</span></div>
		<div><strong>Secure checkout</strong><span>Encrypted payments</span></div>
		<div><strong>Free alterations</strong><span>On full-price pieces</span></div>
	</section>
</main>
<?php
get_footer( 'shop' );
