<?php
/**
 * Journal story. Use the normal editor or Elementor; built in Elementor, the page is shown exactly as designed there.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
$journal = get_page_by_path( 'journal' );
?>
<main id="content" class="<?php echo thread_is_elementor_page() ? 'el-page' : 'story'; ?>">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( thread_is_elementor_page() ) : the_content(); else : $cat = get_the_category(); $words = str_word_count( wp_strip_all_tags( get_the_content() ) ); ?>
			<article>
				<header class="st-h wrap">
					<p class="st-m"><?php if ( $journal ) : ?><a href="<?php echo esc_url( get_permalink( $journal ) ); ?>">Journal</a><?php endif; ?><?php if ( $cat && 'Journal' !== $cat[0]->name ) : ?><span><?php echo esc_html( $cat[0]->name ); ?></span><?php endif; ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time><span><?php echo (int) max( 1, round( $words / 220 ) ); ?> min read</span></p>
					<h1 data-split><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?><p class="st-l"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<?php echo thread_weave(); // phpcs:ignore ?></header>
				<?php if ( has_post_thumbnail() ) : ?><figure class="st-p wrap" data-r><?php the_post_thumbnail( 'full', [ 'sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high' ] ); ?></figure><?php endif; ?>
				<div class="wrap txt"><?php the_content(); ?></div>
			</article>
			<?php $more = get_posts( [ 'posts_per_page' => 2, 'post__not_in' => [ get_the_ID() ] ] ); if ( $more ) : ?>
			<section class="wrap sec"><?php echo thread_split( 'Keep reading' ); // phpcs:ignore ?><div class="jour-g two"><?php foreach ( $more as $i => $m ) : ?><article data-r style="--i:<?php echo (int) $i; ?>"><a href="<?php echo esc_url( get_permalink( $m ) ); ?>"><span class="hid"><?php echo get_the_post_thumbnail( $m, 'full', [ 'sizes' => thread_cover_sizes( get_post_thumbnail_id( $m ), '(max-width:767px) 92vw, 46vw', 1.1 ), 'loading' => 'lazy', 'alt' => '' ] ); ?></span><div><h3><?php echo esc_html( get_the_title( $m ) ); ?></h3><p><?php echo esc_html( get_the_excerpt( $m ) ); ?></p></div></a></article><?php endforeach; ?></div></section>
			<?php endif; ?>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
