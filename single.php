<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

if ( thread_is_elementor_page() ) :
	?>
	<main id="content" class="site-main thread-elementor-page">
		<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
	</main>
	<?php
else :
	$journal = get_page_by_path( 'journal' );
	?>
	<main id="content" class="site-main thread-article">
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class(); ?>>
				<header class="thread-article-header">
					<div class="thread-article-meta">
						<?php $cats = get_the_category(); if ( $cats ) : ?><span><?php echo esc_html( $cats[0]->name ); ?></span><?php endif; ?>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					</div>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?><p class="thread-article-lede"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				</header>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="thread-article-image"><?php the_post_thumbnail( 'full' ); ?></figure>
				<?php endif; ?>
				<div class="thread-article-body"><?php the_content(); ?></div>
				<footer class="thread-article-footer">
					<a href="<?php echo esc_url( $journal ? get_permalink( $journal ) : home_url( '/' ) ); ?>">← Back to the journal</a>
				</footer>
			</article>
		<?php endwhile; ?>
	</main>
	<?php
endif;

get_footer();
