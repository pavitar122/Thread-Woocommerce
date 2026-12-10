<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php if ( thread_hfe_active( 'footer' ) ) : hfe_render_footer(); else : ?>
<footer class="thread-footer">
	<div class="thread-footer-inner">
		<div>
			<div class="thread-logo">THREAD</div>
			<p>Thoughtful clothing for every day. Designed to be worn often, loved longer, and made for everyone.</p>
			<form class="thread-newsletter">
				<label for="thread-email">Get first access</label>
				<div>
					<input id="thread-email" type="email" placeholder="Your email address" required>
					<button type="submit">Join</button>
				</div>
			</form>
			<div class="thread-social" aria-label="Social media">
				<a href="#" aria-label="Instagram">IG</a>
				<a href="#" aria-label="TikTok">TT</a>
				<a href="#" aria-label="Pinterest">PI</a>
				<a href="#" aria-label="YouTube">YT</a>
			</div>
		</div>
		<div>
			<h3>Shop</h3>
			<p>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">All products</a><br>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">New arrivals</a><br>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Best sellers</a><br>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Sale</a><br>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Gift cards</a>
			</p>
		</div>
		<div>
			<h3>Company</h3>
			<p>
				<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">Our story</a><br>
				<a href="<?php echo esc_url( home_url( '/journal/' ) ); ?>">Journal</a><br>
				<a href="<?php echo esc_url( home_url( '/sustainability/' ) ); ?>">Sustainability</a><br>
				<a href="<?php echo esc_url( home_url( '/careers/' ) ); ?>">Careers</a><br>
				<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact</a>
			</p>
		</div>
		<div>
			<h3>Need help?</h3>
			<p>
				<a href="<?php echo esc_url( home_url( '/help/' ) ); ?>">Help centre</a><br>
				<a href="<?php echo esc_url( home_url( '/shipping/' ) ); ?>">Shipping</a><br>
				<a href="<?php echo esc_url( home_url( '/returns/' ) ); ?>">Returns</a><br>
				<a href="<?php echo esc_url( home_url( '/size-guide/' ) ); ?>">Size guide</a>
			</p>
			<p style="margin-top: 18px;">hello@thread.local<br>Mon–Fri, 9am–5pm</p>
		</div>
	</div>
	<div class="thread-footer-bottom">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Thread. Made for real life.</span>
		<span>Crafted with care · Shipped carbon-neutral · Designed to last</span>
	</div>
</footer>
<?php endif; ?>
<button class="thread-back-top" type="button" aria-label="Back to top">
	<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>
</button>
<?php wp_footer(); ?></body></html>
