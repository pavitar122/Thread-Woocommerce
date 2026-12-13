<?php
/**
 * Product card, used in every grid: shop, categories, home, related, search, bag suggestions.
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;

global $product;
if ( ! $product instanceof WC_Product || ! $product->is_visible() ) { return; }

$i      = (int) ( $GLOBALS['thread_card_i'] ?? 0 );
$link   = $product->get_permalink();
$name   = $product->get_name();
$colour = thread_product_colour( $product );
$off    = thread_discount_percent( $product );
$stock  = $product->is_in_stock();
$sizes  = $stock ? thread_quick_sizes( $product ) : [];
$simple = $product->is_type( 'simple' ) && $stock && $product->is_purchasable();
$fresh  = $product->get_date_created() && ( time() - $product->get_date_created()->getTimestamp() ) < 21 * DAY_IN_SECONDS;
?>
<li <?php wc_product_class( 'card ' . thread_photo_class( $product ), $product ); ?> style="--i:<?php echo $i % 4; ?>;--field:<?php echo esc_attr( thread_field( $product ) ); ?>" data-r>
	<a class="ph" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
		<?php echo thread_product_photo( $product, '(max-width:767px) 50vw, (max-width:1024px) 33vw, 25vw', $GLOBALS['thread_card_lazy'] ?? true ); // phpcs:ignore ?>
		<?php if ( ! $stock ) : ?><span class="tag out">Sold out</span><?php elseif ( $off ) : ?><span class="tag"><?php echo (int) $off; ?>% off</span><?php elseif ( $fresh ) : ?><span class="tag new">New</span><?php endif; ?>
	</a>
	<?php if ( $sizes ) : ?>
		<button class="quick" type="button" data-quick="<?php echo esc_attr( wp_json_encode( $sizes ) ); ?>" aria-label="<?php echo esc_attr( 'Quick add ' . $name ); ?>"><?php echo thread_icon( 'plus', 18 ); // phpcs:ignore ?><span>Quick add</span></button>
	<?php elseif ( $simple ) : ?>
		<button class="quick" type="button" data-add="<?php echo esc_attr( $product->get_id() ); ?>" aria-label="<?php echo esc_attr( 'Add ' . $name . ' to your bag' ); ?>"><?php echo thread_icon( 'plus', 18 ); // phpcs:ignore ?><span>Add to bag</span></button>
	<?php endif; ?>
	<div class="meta">
		<h3><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a></h3>
		<p class="pr"><?php echo $product->get_price_html(); // phpcs:ignore ?></p>
		<?php if ( $colour ) : ?><p class="col"><i style="background:<?php echo esc_attr( thread_colour_hex( $colour->slug ) ); ?>"></i><?php echo esc_html( $colour->name ); ?></p><?php endif; ?>
	</div>
</li>
