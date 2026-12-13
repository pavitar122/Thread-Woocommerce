<?php
/**
 * Home page, built in Elementor.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content" class="<?php echo thread_is_elementor_page() ? 'el-page' : 'plain'; ?>">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( thread_is_elementor_page() ) : the_content(); else : ?>
			<?php thread_banner( get_the_title() ); ?>
			<div class="wrap txt"><?php the_content(); ?></div>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
