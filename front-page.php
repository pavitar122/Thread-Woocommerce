<?php
/**
 * Home page template — modern sections
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// When the front page is built with Elementor, let Elementor render it.
if ( thread_is_elementor_page() ) {
	get_template_part( 'page' );
	return;
}

get_header();
?>

<main id="content" class="site-main">
	<div class="thread-home-v3">

		<!-- HERO -->
		<section class="thread-home-hero" data-thread-hero>
			<div class="thread-hero-slides" aria-hidden="true">
				<div class="thread-hero-slide is-active" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-hero-fashion.jpg' ); ?>');"></div>
				<div class="thread-hero-slide" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-lookbook-fashion.jpg' ); ?>');"></div>
				<div class="thread-hero-slide" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-knitwear.jpg' ); ?>');"></div>
			</div>
			<div class="thread-home-hero-content thread-reveal">
				<div class="thread-kicker">New season · Autumn 2026</div>
				<h1>Clothes<br>worth living in.</h1>
				<p>Considered layers, everyday essentials, and slow-made staples — designed to be worn often and loved for years.</p>
				<div class="thread-actions">
					<a class="thread-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Shop the collection</a>
					<a class="thread-button thread-button-light" href="<?php echo esc_url( home_url( '/about/' ) ); ?>">Our story</a>
				</div>
				<div class="thread-home-hero-stats">
					<div><strong>120k+</strong><span>Happy members</span></div>
					<div><strong>4.9★</strong><span>Average rating</span></div>
					<div><strong>30</strong><span>Day returns</span></div>
				</div>
			</div>
			<div class="thread-hero-controls">
				<button type="button" class="thread-hero-arrow" data-hero-prev aria-label="Previous hero image">←</button>
				<div class="thread-hero-dots" role="tablist" aria-label="Hero slides">
					<button type="button" class="is-active" data-hero-slide="0" role="tab" aria-label="Show first hero image" aria-selected="true"></button>
					<button type="button" data-hero-slide="1" role="tab" aria-label="Show second hero image" aria-selected="false"></button>
					<button type="button" data-hero-slide="2" role="tab" aria-label="Show third hero image" aria-selected="false"></button>
				</div>
				<button type="button" class="thread-hero-arrow" data-hero-next aria-label="Next hero image">→</button>
			</div>
		</section>

		<!-- INTRO -->
		<section class="thread-home-intro thread-reveal" data-delay="1">
			<div>
				<div class="thread-kicker">Shop by category</div>
				<h2>Find your everyday uniform.</h2>
			</div>
			<p>Six core categories, hundreds of considered pieces. Built to mix, match, and outlast every season in between.</p>
		</section>

		<!-- CATEGORY GRID -->
		<section class="thread-category-grid">
			<a class="thread-category-card thread-reveal" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-lookbook-fashion.jpg' ); ?>" alt="Women" loading="lazy">
				<div class="thread-category-card-content"><span>01 — Womenswear</span><h3>Women<span class="thread-arrow">→</span></h3></div>
			</a>
			<a class="thread-category-card thread-reveal" data-delay="1" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-studio.jpg' ); ?>" alt="Menswear" loading="lazy">
				<div class="thread-category-card-content"><span>02 — Menswear</span><h3>Men<span class="thread-arrow">→</span></h3></div>
			</a>
			<a class="thread-category-card thread-reveal" data-delay="2" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-hero-fashion.jpg' ); ?>" alt="Outerwear" loading="lazy">
				<div class="thread-category-card-content"><span>03 — Layers</span><h3>Outerwear<span class="thread-arrow">→</span></h3></div>
			</a>
			<a class="thread-category-card thread-reveal" data-delay="3" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-knitwear.jpg' ); ?>" alt="Accessories" loading="lazy">
				<div class="thread-category-card-content"><span>04 — Edit</span><h3>Accessories<span class="thread-arrow">→</span></h3></div>
			</a>
		</section>

		<!-- BRAND PROMISE -->
		<section class="thread-promise">
			<div class="thread-promise-item thread-reveal">
				<div class="thread-promise-icon">✦</div>
				<h3>Considered design</h3>
				<p>Every piece is shaped, sampled, and re-shaped until it earns its place in your wardrobe.</p>
			</div>
			<div class="thread-promise-item thread-reveal" data-delay="1">
				<div class="thread-promise-icon">♺</div>
				<h3>Better materials</h3>
				<p>Organic cottons, recycled wools, and low-impact dyes — chosen for how they age, not just how they photograph.</p>
			</div>
			<div class="thread-promise-item thread-reveal" data-delay="2">
				<div class="thread-promise-icon">⌖</div>
				<h3>Made to last</h3>
				<p>Reinforced seams, considered weight, and details you only notice after the hundredth wear.</p>
			</div>
			<div class="thread-promise-item thread-reveal" data-delay="3">
				<div class="thread-promise-icon">♡</div>
				<h3>Made for everyone</h3>
				<p>Sizes from XXS to 4XL, with free alterations on full-price pieces within 30 days.</p>
			</div>
		</section>

		<!-- FEATURED PRODUCTS -->
		<section class="thread-featured">
			<div class="thread-featured-head thread-reveal">
				<div>
					<div class="thread-kicker">New this week</div>
					<h2>The current edit.</h2>
				</div>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Shop all →</a>
			</div>
			<?php
			$featured = new WP_Query( array(
				'post_type'      => 'product',
				'posts_per_page' => 4,
				'orderby'        => 'date',
				'order'          => 'DESC',
			) );
			if ( $featured->have_posts() ) : ?>
				<ul class="products thread-reveal" data-delay="1">
					<?php while ( $featured->have_posts() ) : $featured->the_post();
						wc_get_template_part( 'content', 'product' );
					endwhile; wp_reset_postdata(); ?>
				</ul>
			<?php else : ?>
				<ul class="products thread-reveal" data-delay="1">
					<li class="product thread-category-card"><div class="thread-category-card-content"><span>Coming soon</span><h3>The new drop</h3></div></li>
					<li class="product thread-category-card"><div class="thread-category-card-content"><span>Coming soon</span><h3>The new drop</h3></div></li>
					<li class="product thread-category-card"><div class="thread-category-card-content"><span>Coming soon</span><h3>The new drop</h3></div></li>
					<li class="product thread-category-card"><div class="thread-category-card-content"><span>Coming soon</span><h3>The new drop</h3></div></li>
				</ul>
			<?php endif; ?>
		</section>

		<!-- LOOKBOOK -->
		<section class="thread-home-lookbook thread-reveal">
			<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-lookbook-fashion.jpg' ); ?>" alt="The Thread lookbook" loading="lazy">
			<div class="thread-home-lookbook-content">
				<div class="thread-kicker">The Lookbook</div>
				<h2>Autumn, considered.</h2>
				<p>Twenty-six pieces styled across five real days — from Tuesday meetings to slow Sundays. See how the collection actually lives.</p>
				<a class="thread-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Browse the lookbook</a>
			</div>
		</section>

		<!-- STATS / NUMBERS -->
		<section class="thread-stats">
			<div class="thread-stat thread-reveal">
				<strong data-count="120">120k</strong>
				<span>Members worldwide</span>
				<small>And growing every week</small>
			</div>
			<div class="thread-stat thread-reveal" data-delay="1">
				<strong>4.9</strong>
				<span>Average review</span>
				<small>From 18,000+ reviews</small>
			</div>
			<div class="thread-stat thread-reveal" data-delay="2">
				<strong>92%</strong>
				<span>Reorder rate</span>
				<small>Customers who come back</small>
			</div>
			<div class="thread-stat thread-reveal" data-delay="3">
				<strong>0</strong>
				<span>Plastics in transit</span>
				<small>100% recycled mailers</small>
			</div>
		</section>

		<!-- EDITORIAL -->
		<section class="thread-editorial thread-reveal">
			<div class="thread-section-head">
				<div>
					<div class="thread-kicker">Read &amp; watch</div>
					<h2>From the journal.</h2>
				</div>
				<a class="thread-button thread-button-light" href="<?php echo esc_url( home_url( '/journal/' ) ); ?>">All stories</a>
			</div>
			<div class="thread-editorial-grid">
				<a class="thread-editorial-card" href="#">
					<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-studio.jpg' ); ?>" alt="Inside the studio">
					<div class="thread-editorial-copy">
						<span class="thread-kicker">Inside the studio</span>
						<h3>How a single sweater is made.</h3>
						<p>A behind-the-scenes look at the seven-week journey from raw cotton to finished garment.</p>
					</div>
				</a>
				<div class="thread-editorial-side">
					<a class="thread-editorial-card" href="#">
						<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-lookbook-fashion.jpg' ); ?>" alt="Style guide">
						<div class="thread-editorial-copy">
							<span class="thread-kicker">Style guide</span>
							<h3>Five ways to wear the overshirt.</h3>
						</div>
					</a>
					<a class="thread-editorial-card" href="#">
						<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-knitwear.jpg' ); ?>" alt="Materials">
						<div class="thread-editorial-copy">
							<span class="thread-kicker">Materials</span>
							<h3>Why we choose recycled wool.</h3>
						</div>
					</a>
				</div>
			</div>
		</section>

		<!-- TESTIMONIALS -->
		<section class="thread-testimonials">
			<div class="thread-section-head thread-reveal">
				<div>
					<div class="thread-kicker">Loved by 120,000+</div>
					<h2>What our community says.</h2>
				</div>
				<p>Real reviews from real people wearing Thread every day.</p>
			</div>
			<div class="thread-testimonial-grid">
				<div class="thread-testimonial thread-reveal">
					<div class="thread-testimonial-stars">★★★★★</div>
					<blockquote>“The fit, the fabric, the way it holds up after a year of washes — I keep replacing my old favourites with Thread and nothing else.”</blockquote>
					<div class="thread-testimonial-author">
						<div class="thread-testimonial-avatar">AM</div>
						<div><strong>Aisha M.</strong><span>Verified buyer · London</span></div>
					</div>
				</div>
				<div class="thread-testimonial thread-reveal" data-delay="1">
					<div class="thread-testimonial-stars">★★★★★</div>
					<blockquote>“Finally a brand that gets the balance right. Looks considered, feels effortless, and ships faster than anything I order these days.”</blockquote>
					<div class="thread-testimonial-author">
						<div class="thread-testimonial-avatar">JK</div>
						<div><strong>Jordan K.</strong><span>Verified buyer · Toronto</span></div>
					</div>
				</div>
				<div class="thread-testimonial thread-reveal" data-delay="2">
					<div class="thread-testimonial-stars">★★★★★</div>
					<blockquote>“I've worn the everyday tee three times a week for eight months. It still looks brand new. That alone makes me a customer for life.”</blockquote>
					<div class="thread-testimonial-author">
						<div class="thread-testimonial-avatar">SR</div>
						<div><strong>Sam R.</strong><span>Verified buyer · Melbourne</span></div>
					</div>
				</div>
			</div>
		</section>

		<!-- INSTAGRAM STRIP -->
		<section class="thread-reveal">
			<div class="thread-section-head">
				<div>
					<div class="thread-kicker">@thread</div>
					<h2>From the community.</h2>
				</div>
				<a class="thread-button thread-button-light" href="#">Follow along</a>
			</div>
			<div class="thread-image-strip">
				<figure><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-lookbook-fashion.jpg' ); ?>" alt=""><figcaption>@aisha · everyday</figcaption></figure>
				<figure><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-studio.jpg' ); ?>" alt=""><figcaption>@jordan · sunday</figcaption></figure>
				<figure><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/thread-knitwear.jpg' ); ?>" alt=""><figcaption>@sam · off-duty</figcaption></figure>
			</div>
		</section>

		<!-- CTA / NEWSLETTER -->
		<section class="thread-home-cta thread-reveal">
			<div>
				<div class="thread-kicker" style="color: #6ee7b7;">The inner circle</div>
				<h2>Get first access to every drop.</h2>
				<p>Be the first to shop new releases, members-only pieces, and seasonal stories — straight to your inbox, never more than once a week.</p>
			</div>
			<form class="thread-newsletter" onsubmit="event.preventDefault(); this.querySelector('button').textContent='You\\'re in'; this.querySelector('button').disabled=true;">
				<label for="thread-cta-email" style="position:absolute;left:-9999px;">Email</label>
				<div>
					<input id="thread-cta-email" type="email" placeholder="Your email address" required>
					<button type="submit">Join</button>
				</div>
			</form>
		</section>

	</div>
</main>

<?php get_footer(); ?>
