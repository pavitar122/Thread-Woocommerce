<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content" class="site-main thread-content">
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'thread-page' ); ?>>
			<h1 class="thread-title"><?php the_title(); ?></h1>
			<div class="thread-entry-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; else : ?>
		<div class="thread-page"><h1 class="thread-title">Nothing here yet.</h1></div>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
