<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

if ( thread_is_elementor_page() ) :
	// Full-width canvas: Elementor controls the whole layout of this page.
	?>
	<main id="content" class="site-main thread-elementor-page">
		<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
	</main>
	<?php
else :
	?>
	<main id="content" class="site-main thread-content">
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'thread-page' ); ?>>
				<?php if ( ! is_front_page() ) : ?><h1 class="thread-title"><?php the_title(); ?></h1><?php endif; ?>
				<div class="thread-entry-content"><?php the_content(); ?></div>
			</article>
		<?php endwhile; ?>
	</main>
	<?php
endif;

get_footer();
