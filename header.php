<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0a0a0a">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="thread-skip-link" href="#content">Skip to content</a>
<?php if ( thread_hfe_active( 'header' ) ) : hfe_render_header(); else : ?>
<div class="thread-utility">Complimentary shipping on orders over ₹1,999 <span>Easy 30-day returns</span><span>Secure checkout</span><span>Carbon-neutral delivery</span></div>
<header class="thread-site-header">
	<nav class="thread-nav" aria-label="<?php esc_attr_e( 'Primary menu', 'thread-elementor' ); ?>">
		<a class="thread-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">THREAD</a>
		<button class="thread-mobile-toggle" type="button" aria-expanded="false" aria-controls="thread-navigation" aria-label="Toggle menu">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
		</button>
		<div class="thread-search">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			<input type="search" placeholder="Search styles, essentials..." aria-label="Search products">
		</div>
		<div class="thread-nav-actions">
			<a class="thread-icon-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="Account">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			</a>
			<a class="thread-icon-link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" aria-label="Wishlist">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
			</a>
			<a class="thread-icon-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Cart">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
				<b class="thread-cart-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></b>
			</a>
		</div>
	</nav>
	<div class="thread-nav-row" id="thread-navigation">
		<div class="thread-menu">
			<a class="thread-menu-featured" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">New in</a>
			<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Shop all</a>
			<a href="<?php echo esc_url( add_query_arg( 'product_cat', 'tops', wc_get_page_permalink( 'shop' ) ) ); ?>">Tops</a>
			<a href="<?php echo esc_url( add_query_arg( 'product_cat', 'dresses', wc_get_page_permalink( 'shop' ) ) ); ?>">Dresses</a>
			<a href="<?php echo esc_url( add_query_arg( 'product_cat', 'bottoms', wc_get_page_permalink( 'shop' ) ) ); ?>">Bottoms</a>
			<a href="<?php echo esc_url( add_query_arg( 'product_cat', 'outerwear', wc_get_page_permalink( 'shop' ) ) ); ?>">Outerwear</a>
			<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">Our story</a>
			<a href="<?php echo esc_url( home_url( '/journal/' ) ); ?>">Journal</a>
			<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact</a>
		</div>
	</div>
</header>
<div class="thread-promo-rail" aria-label="Store highlights"><div><span>NEW SEASON · EVERYDAY LAYERS</span><span>FREE SHIPPING OVER ₹1,999</span><span>DESIGNED FOR REPEAT WEAR</span><span>30-DAY EASY RETURNS</span><span>NEW SEASON · EVERYDAY LAYERS</span><span>FREE SHIPPING OVER ₹1,999</span><span>DESIGNED FOR REPEAT WEAR</span><span>30-DAY EASY RETURNS</span></div></div>
<?php endif; ?>
