<?php
/**
 * Search results: products first, then journal stories.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
$q   = trim( get_search_query( false ) );
$ids = mb_strlen( $q ) > 1 ? thread_search_products( $q ) : [];
?>
<main id="content" class="found">
	<section class="sh-h wrap">
		<div><h1><?php echo $q ? esc_html( '“' . $q . '”' ) : 'Search'; ?></h1><p class="cnt"><?php echo esc_html( sprintf( _n( '%d piece', '%d pieces', count( $ids ), 'thread-elementor' ), count( $ids ) ) ); ?></p></div>
		<form class="sf" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo thread_icon( 'search' ); // phpcs:ignore ?><input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" aria-label="Search for clothes" required><button class="btn"><span>Search</span></button></form>
		<?php echo thread_weave(); // phpcs:ignore ?>
	</section>
	<section class="wrap sec">
		<?php if ( $ids ) : ?>
			<ul class="grid"><?php foreach ( $ids as $i => $id ) { $p = wc_get_product( $id ); if ( $p ) { thread_card( $p, $i ); } } ?></ul>
		<?php else : ?>
			<div class="none"><h2>No pieces found.</h2><p>Check the spelling or try a simpler word, like “dress”, “linen” or “blue”.</p><?php echo thread_btn( 'Shop everything', wc_get_page_permalink( 'shop' ) ); // phpcs:ignore ?></div>
			<?php echo thread_split( 'Newest pieces', 'h2', 'mt' ); // phpcs:ignore ?>
			<ul class="grid"><?php foreach ( thread_get_products( [ 'limit' => 4 ] ) as $i => $p ) { thread_card( $p, $i ); } ?></ul>
		<?php endif; ?>
	</section>
	<?php if ( have_posts() ) : ?>
	<section class="wrap sec"><?php echo thread_split( 'From the journal' ); // phpcs:ignore ?>
		<div class="jour-g"><?php while ( have_posts() ) : the_post(); ?><article data-r><a href="<?php the_permalink(); ?>"><span class="hid"><?php the_post_thumbnail( 'full', [ 'sizes' => '(max-width:767px) 100vw, 33vw', 'loading' => 'lazy', 'alt' => '' ] ); ?></span><div><h3><?php the_title(); ?></h3><p><?php echo esc_html( get_the_excerpt() ); ?></p></div></a></article><?php endwhile; ?></div>
	</section>
	<?php endif; ?>
</main>
<?php
get_footer();
