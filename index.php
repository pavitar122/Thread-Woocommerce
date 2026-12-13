<?php
/**
 * Lists of stories (categories, dates, blog).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content">
	<?php thread_banner( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : 'Journal', is_archive() ? get_the_archive_description() : '' ); ?>
	<section class="wrap sec">
		<?php if ( have_posts() ) : ?>
			<div class="jour-g"><?php $i = 0; while ( have_posts() ) : the_post(); ?><article data-r style="--i:<?php echo $i++ % 3; ?>"><a href="<?php the_permalink(); ?>"><span class="hid"><?php the_post_thumbnail( 'full', [ 'sizes' => '(max-width:767px) 100vw, 33vw', 'loading' => 'lazy', 'alt' => '' ] ); ?></span><div><h3><?php the_title(); ?></h3><p><?php echo esc_html( get_the_excerpt() ); ?></p></div></a></article><?php endwhile; ?></div>
			<div class="more"><?php the_posts_pagination( [ 'prev_text' => 'Newer', 'next_text' => 'Older' ] ); ?></div>
		<?php else : ?><div class="none"><h2>Nothing here yet.</h2></div><?php endif; ?>
	</section>
</main>
<?php
get_footer();
