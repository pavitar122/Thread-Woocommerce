<?php
/**
 * Elementor widgets of the Thread design. They appear in the Elementor panel under "Thread".
 * Text, pictures, colours and choices are edited in Elementor; products, categories, prices and stock come from WooCommerce.
 * Styles: assets/css/thread.css. Behaviour: assets/js/thread.js.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Elementor\Controls_Manager as C;
use Elementor\Repeater;

/** Names for select controls (editor only). */
function thread_choices( $what ) {
	static $c = [];
	if ( isset( $c[ $what ] ) ) { return $c[ $what ]; }
	$out = [];
	if ( 'product' === $what ) {
		foreach ( get_posts( [ 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ] ) as $p ) { $out[ $p->ID ] = $p->post_title; }
	} elseif ( 'cat' === $what ) {
		foreach ( get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] ) as $t ) { $out[ $t->slug ] = $t->name; }
	} elseif ( 'menu' === $what ) {
		$out[0] = 'None';
		foreach ( wp_get_nav_menus() as $m ) { $out[ $m->term_id ] = $m->name; }
	}
	return $c[ $what ] = $out;
}

abstract class Thread_Widget extends \Elementor\Widget_Base {
	const KEY = ''; const TITLE = ''; const ICON = 'eicon-apps'; const WORDS = [];
	public function get_name() { return 'thread-' . static::KEY; }
	public function get_title() { return 'Thread: ' . static::TITLE; }
	public function get_icon() { return static::ICON; }
	public function get_categories() { return [ 'thread' ]; }
	public function get_keywords() { return array_merge( [ 'thread', 'shop' ], static::WORDS ); }
	// Products and prices change, so Elementor must not keep a stored copy of these widgets.
	protected function is_dynamic_content(): bool { return true; }
	public function has_widget_inner_wrapper(): bool { return false; }
	protected function sec( $id, $label ) { $this->start_controls_section( $id, [ 'label' => $label ] ); }
	protected function end() { $this->end_controls_section(); }
	protected function text( $id, $label, $default = '', $type = C::TEXT, $more = [] ) { $this->add_control( $id, [ 'label' => $label, 'type' => $type, 'default' => $default, 'label_block' => true ] + $more ); }
	protected function pick( $id, $label, $options, $default = '', $more = [] ) { $this->add_control( $id, [ 'label' => $label, 'type' => C::SELECT, 'options' => $options, 'default' => $default ] + $more ); }
	protected function yes( $id, $label, $default = 'yes', $more = [] ) { $this->add_control( $id, [ 'label' => $label, 'type' => C::SWITCHER, 'default' => $default ] + $more ); }
	protected function num( $id, $label, $default, $min = 1, $max = 48, $more = [] ) { $this->add_control( $id, [ 'label' => $label, 'type' => C::NUMBER, 'default' => $default, 'min' => $min, 'max' => $max ] + $more ); }
	protected function url( $v, $fallback = '' ) { return ! empty( $v['url'] ) ? $v['url'] : $fallback; }
	protected function photo( $v, $sizes = '100vw', $alt = '', $first = false ) {
		$id = (int) ( $v['id'] ?? 0 );
		return $id ? wp_get_attachment_image( $id, 'full', false, [ 'sizes' => $sizes, 'alt' => $alt, 'loading' => $first ? 'eager' : 'lazy', 'fetchpriority' => $first ? 'high' : 'auto' ] ) : '';
	}
	protected function in_editor() { return \Elementor\Plugin::$instance->editor->is_edit_mode(); }
}

/* ---------- Header ---------- */
class Thread_W_Header extends Thread_Widget {
	const KEY = 'header'; const TITLE = 'header'; const ICON = 'eicon-header'; const WORDS = [ 'menu', 'logo', 'bag' ];
	protected function register_controls() {
		$this->sec( 's', 'Header' );
		$this->num( 'cats', 'Categories under “Shop”', 8, 0, 20, [ 'description' => 'New product categories are added automatically. Change their order under Products → Categories.' ] );
		$this->pick( 'menu', 'Page links', thread_choices( 'menu' ), get_nav_menu_locations()['primary'] ?? 0, [ 'description' => 'Edit the links under Appearance → Menus.' ] );
		$this->pick( 'more', 'Extra links (phone and tablet menu)', thread_choices( 'menu' ), get_nav_menu_locations()['footer'] ?? 0 );
		$this->yes( 'search', 'Show search' );
		$this->yes( 'account', 'Show account' );
		$this->add_control( 'n', [ 'type' => C::RAW_HTML, 'raw' => 'Change the logo under <b>Thread → Logo</b> in the WordPress menu.' ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		thread_header( [ 'cats' => (int) $s['cats'], 'menu' => (int) $s['menu'], 'menu_more' => (int) $s['more'], 'search' => 'yes' === $s['search'], 'account' => 'yes' === $s['account'] ] );
	}
}

/* ---------- Logo ---------- */
class Thread_W_Logo extends Thread_Widget {
	const KEY = 'logo'; const TITLE = 'logo'; const ICON = 'eicon-logo'; const WORDS = [ 'brand' ];
	protected function register_controls() {
		$this->sec( 's', 'Logo' );
		$this->pick( 'part', 'Show', [ 'word' => 'Name', 'mark' => 'Badge', 'both' => 'Badge and name' ], 'word' );
		$this->add_responsive_control( 'w', [ 'label' => 'Width', 'type' => C::SLIDER, 'size_units' => [ 'px', '%' ], 'range' => [ 'px' => [ 'min' => 24, 'max' => 1600 ] ], 'default' => [ 'unit' => '%', 'size' => 100 ], 'selectors' => [ '{{WRAPPER}} .lg' => 'width:{{SIZE}}{{UNIT}}' ] ] );
		$this->yes( 'draw', 'Draw it when it comes into view', '' );
		$this->add_control( 'col', [ 'label' => 'Main colour', 'type' => C::COLOR, 'selectors' => [ '{{WRAPPER}} .lg' => 'color:{{VALUE}}' ] ] );
		$this->add_control( 'n', [ 'type' => C::RAW_HTML, 'raw' => 'Pick another logo under <b>Thread → Logo</b>.' ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<a class="lg' . ( 'yes' === $s['draw'] ? ' draw' : '' ) . '" data-seen href="' . esc_url( home_url( '/' ) ) . '" aria-label="Thread, home">' . ( 'word' !== $s['part'] ? thread_logo_svg( 'mark', '', true ) : '' ) . ( 'mark' !== $s['part'] ? thread_logo_svg( 'word', '', true ) : '' ) . '</a>'; // phpcs:ignore
	}
}

/* ---------- Home banner ---------- */
class Thread_W_Hero extends Thread_Widget {
	const KEY = 'hero'; const TITLE = 'home banner'; const ICON = 'eicon-banner'; const WORDS = [ 'hero', 'home' ];
	protected function register_controls() {
		$this->sec( 's', 'Words' );
		$this->text( 'title', 'Headline', 'Clothes worth living in.', C::TEXTAREA );
		$this->text( 'text', 'Text', 'Considered layers, everyday essentials and slow-made staples, designed to be worn often and loved for years.', C::TEXTAREA );
		$this->text( 'btn', 'Button', 'Shop the collection' );
		$this->add_control( 'link', [ 'label' => 'Button link', 'type' => C::URL ] );
		$this->text( 'btn2', 'Second link', 'Our story' );
		$this->add_control( 'link2', [ 'label' => 'Second link address', 'type' => C::URL ] );
		$this->end();
		$this->sec( 'p', 'Photos' );
		$this->add_control( 'pic', [ 'label' => 'Main photo', 'type' => C::MEDIA, 'description' => 'Portrait, at least 1200 pixels wide.' ] );
		$this->text( 'pos', 'Main photo: part to keep in view', '50% 20%', C::TEXT, [ 'description' => 'Left to right, then top to bottom. “50% 20%” keeps the upper middle.' ] );
		$this->add_control( 'pic2', [ 'label' => 'Small photo', 'type' => C::MEDIA ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$alt = function ( $v ) { return trim( (string) get_post_meta( (int) ( $v['id'] ?? 0 ), '_wp_attachment_image_alt', true ) ); };
		$pos = preg_match( '/^\d{1,3}% \d{1,3}%$/', trim( $s['pos'] ) ) ? trim( $s['pos'] ) : '50% 20%';
		?>
		<section class="hero wrap">
			<div class="hero-t">
				<h1 data-split><?php echo esc_html( $s['title'] ); ?></h1>
				<?php if ( $s['text'] ) : ?><p data-r style="--i:4"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
				<p class="go" data-r style="--i:5"><?php echo ( $s['btn'] ? thread_btn( $s['btn'], $this->url( $s['link'], wc_get_page_permalink( 'shop' ) ) ) : '' ) . ( $s['btn2'] ? thread_btn( $s['btn2'], $this->url( $s['link2'], home_url( '/about/' ) ), 'lnk' ) : '' ); // phpcs:ignore ?></p>
			</div>
			<figure class="hero-p"><div class="hid" data-par="-.06" style="--pos:<?php echo esc_attr( $pos ); ?>"><?php echo $this->photo( $s['pic'], '(max-width:767px) 100vw, 46vw', $alt( $s['pic'] ), true ); // phpcs:ignore ?></div></figure>
			<?php if ( ! empty( $s['pic2']['id'] ) ) : ?><figure class="hero-s"><div class="hid"><?php echo $this->photo( $s['pic2'], '22vw', $alt( $s['pic2'] ) ); // phpcs:ignore ?></div></figure><?php endif; ?>
		</section>
		<?php
	}
}

/* ---------- Washing line ---------- */
class Thread_W_Line extends Thread_Widget {
	const KEY = 'line'; const TITLE = 'washing line'; const ICON = 'eicon-product-categories'; const WORDS = [ 'categories', 'photos', 'gallery' ];
	protected function register_controls() {
		$this->sec( 's', 'Washing line' );
		$this->pick( 'show', 'Show', [ 'cats' => 'Product categories (automatic)', 'photos' => 'My own photos' ], 'cats', [ 'description' => 'New categories hang themselves on the line. Set their photo and order under Products → Categories.' ] );
		$this->num( 'max', 'Show at most', 8, 1, 12, [ 'condition' => [ 'show' => 'cats' ] ] );
		$this->add_control( 'pics', [ 'label' => 'Photos', 'type' => C::GALLERY, 'condition' => [ 'show' => 'photos' ] ] );
		$this->end();
	}
	protected function render() {
		$s    = $this->get_settings_for_display();
		$list = [];
		if ( 'photos' === $s['show'] ) {
			foreach ( (array) $s['pics'] as $g ) { $list[] = [ (int) $g['id'], '', '', '', '50% 30%' ]; }
		} else {
			foreach ( array_slice( thread_categories(), 0, (int) $s['max'] ) as $c ) {
				$list[] = [ thread_category_image_id( $c ), get_term_link( $c ), $c->name, sprintf( _n( '%d piece', '%d pieces', $c->count, 'thread-elementor' ), $c->count ), get_term_meta( $c->term_id, 'thread_focus', true ) ?: '50% 30%' ];
			}
		}
		$n = count( $list );
		// Four or five to a row; six hang as two rows of three.
		$cols = $n <= 5 ? max( 2, $n ) : ( 6 === $n ? 3 : 4 );
		echo '<div class="pegs" style="--cols:' . (int) $cols . '">';
		foreach ( $list as $i => $l ) {
			$tag = $l[1] ? 'a href="' . esc_url( $l[1] ) . '"' : 'div';
			echo '<' . $tag . ' class="hang h' . ( (int) $i % 4 ) . '"><i class="peg"></i><span class="hid">' . wp_get_attachment_image( $l[0], 'full', false, [ 'alt' => $l[2] ? '' : trim( (string) get_post_meta( $l[0], '_wp_attachment_image_alt', true ) ), 'sizes' => thread_cover_sizes( $l[0], '(max-width:767px) 46vw, 24vw', .73 ), 'loading' => 'lazy', 'style' => 'object-position:' . esc_attr( $l[4] ) ] ) . '</span>' . ( $l[2] ? '<b>' . esc_html( $l[2] ) . '</b><small>' . esc_html( $l[3] ) . '</small>' : '' ) . ( $l[1] ? '</a>' : '</div>' ); // phpcs:ignore
		}
		echo '</div>';
	}
}

/* ---------- Product grid ---------- */
class Thread_W_Products extends Thread_Widget {
	const KEY = 'products'; const TITLE = 'product grid'; const ICON = 'eicon-products';
	protected function register_controls() {
		$this->sec( 's', 'Products' );
		$this->pick( 'source', 'Which products', [ 'picks' => 'Starred products, newest first', 'newest' => 'Newest', 'sale' => 'On sale', 'best' => 'Best selling', 'category' => 'From a category', 'chosen' => 'Chosen by hand', 'related' => 'Goes well with this product' ], 'picks', [ 'description' => '“Starred” means the star is switched on in the Products list.' ] );
		$this->add_control( 'cat', [ 'label' => 'Category', 'type' => C::SELECT2, 'options' => thread_choices( 'cat' ), 'label_block' => true, 'condition' => [ 'source' => 'category' ] ] );
		$this->add_control( 'ids', [ 'label' => 'Products', 'type' => C::SELECT2, 'multiple' => true, 'options' => thread_choices( 'product' ), 'label_block' => true, 'condition' => [ 'source' => 'chosen' ] ] );
		$this->num( 'limit', 'How many', 8 );
		$this->end();
	}
	protected function render() {
		$s    = $this->get_settings_for_display();
		$list = thread_get_products( [ 'source' => $s['source'], 'limit' => (int) $s['limit'] ?: 8, 'category' => 'category' === $s['source'] ? $s['cat'] : '', 'ids' => $s['ids'] ?? [] ] );
		if ( ! $list ) { if ( $this->in_editor() ) { echo '<p>No products match this choice yet.</p>'; } return; }
		echo '<ul class="grid c' . count( $list ) . '">';
		foreach ( $list as $i => $p ) { thread_card( $p, $i ); }
		echo '</ul>';
	}
}

/* ---------- Notes: icon + title + text ---------- */
class Thread_W_Notes extends Thread_Widget {
	const KEY = 'notes'; const TITLE = 'notes with icons'; const ICON = 'eicon-info-box'; const WORDS = [ 'icon', 'facts', 'delivery' ];
	protected function register_controls() {
		$this->sec( 's', 'Notes' );
		$this->pick( 'look', 'Layout', [ 'strip' => 'One line', 'cols' => 'Columns with text' ], 'cols' );
		$r = new Repeater();
		$r->add_control( 'icon', [ 'label' => 'Icon', 'type' => C::SELECT, 'options' => thread_icon_choices(), 'default' => 'truck' ] );
		$r->add_control( 'title', [ 'label' => 'Title', 'type' => C::TEXT, 'default' => 'Title', 'label_block' => true ] );
		$r->add_control( 'text', [ 'label' => 'Text', 'type' => C::TEXTAREA ] );
		$r->add_control( 'btn', [ 'label' => 'Link text', 'type' => C::TEXT ] );
		$r->add_control( 'link', [ 'label' => 'Link', 'type' => C::URL ] );
		$this->add_control( 'notes', [ 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [
			[ 'icon' => 'truck', 'title' => 'Free delivery', 'text' => 'over ₹1,999' ],
			[ 'icon' => 'back', 'title' => '30 days', 'text' => 'to return it' ],
			[ 'icon' => 'scissors', 'title' => 'Free alterations', 'text' => 'on full-price pieces' ],
		] ] );
		$this->end();
	}
	protected function render() {
		$s     = $this->get_settings_for_display();
		$strip = 'strip' === $s['look'];
		echo '<ul class="' . ( $strip ? 'facts' : 'notes' ) . '" ' . ( $strip ? 'data-r' : '' ) . '>';
		foreach ( (array) $s['notes'] as $i => $n ) {
			$u = $this->url( $n['link'] ?? [] );
			if ( $strip ) { echo '<li>' . thread_icon( $n['icon'], 26 ) . '<p><b>' . esc_html( $n['title'] ) . '</b> ' . wp_kses_post( $n['text'] ) . '</p></li>'; continue; } // phpcs:ignore
			echo '<li data-r style="--i:' . (int) $i . '">' . thread_icon( $n['icon'], 38 ) . '<h3>' . esc_html( $n['title'] ) . '</h3><p>' . wp_kses_post( $n['text'] ) . '</p>' . ( $n['btn'] && $u ? thread_btn( $n['btn'], $u, 'lnk' ) : '' ) . '</li>'; // phpcs:ignore
		}
		echo '</ul>';
	}
}

/* ---------- Journal ---------- */
class Thread_W_Posts extends Thread_Widget {
	const KEY = 'posts'; const TITLE = 'journal stories'; const ICON = 'eicon-post-list'; const WORDS = [ 'blog' ];
	protected function register_controls() {
		$this->sec( 's', 'Stories' );
		$this->num( 'limit', 'How many', 3 );
		$this->yes( 'big', 'Make the first one wide', '' );
		$this->add_control( 'n', [ 'type' => C::RAW_HTML, 'raw' => 'Stories are your WordPress posts, newest first. Write a new one under <b>Posts → Add New</b>.' ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$q = get_posts( [ 'posts_per_page' => (int) $s['limit'] ?: 3, 'post__not_in' => is_singular( 'post' ) ? [ get_the_ID() ] : [] ] );
		echo '<div class="jour-g' . ( 'yes' === $s['big'] ? ' big1' : '' ) . '">';
		foreach ( $q as $i => $p ) {
			$cat = get_the_category( $p->ID );
			$top = ! $i && 'yes' === $s['big']; // the large first photo of the Journal page
			echo '<article data-r style="--i:' . ( (int) $i % 3 ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '"><span class="hid">' . get_the_post_thumbnail( $p, 'full', [ 'sizes' => $top ? '(max-width:1024px) 100vw, 62vw' : thread_cover_sizes( get_post_thumbnail_id( $p ), '(max-width:767px) 92vw, 46vw', 1 ), 'loading' => $top ? 'eager' : 'lazy', 'fetchpriority' => $top ? 'high' : 'auto', 'alt' => '' ] ) . '</span><div>' . ( $cat && 'Journal' !== $cat[0]->name ? '<small>' . esc_html( $cat[0]->name ) . '</small>' : '' ) . '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p>' . esc_html( get_the_excerpt( $p ) ) . '</p></div></a></article>'; // phpcs:ignore
		}
		echo '</div>';
	}
}

/* ---------- Link list (footer) ---------- */
class Thread_W_Links extends Thread_Widget {
	const KEY = 'links'; const TITLE = 'link list'; const ICON = 'eicon-bullet-list'; const WORDS = [ 'footer', 'menu' ];
	protected function register_controls() {
		$this->sec( 's', 'Links' );
		$this->text( 'title', 'Title', 'Shop' );
		$this->pick( 'source', 'Links', [ 'cats' => 'All product categories (automatic)', 'menu' => 'A menu' ], 'cats' );
		$this->pick( 'menu', 'Menu', thread_choices( 'menu' ), 0, [ 'description' => 'Edit the links under Appearance → Menus.', 'condition' => [ 'source' => 'menu' ] ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( 'cats' === $s['source'] ) {
			$l = [ [ 'Shop all', wc_get_page_permalink( 'shop' ) ] ];
			foreach ( thread_categories() as $c ) { $l[] = [ $c->name, get_term_link( $c ) ]; }
		} else { $l = thread_menu_links( (int) $s['menu'], false ); }
		echo '<div class="ft-c"><h3>' . esc_html( $s['title'] ) . '</h3><ul>';
		foreach ( $l as $i ) { echo '<li><a href="' . esc_url( $i[1] ) . '">' . esc_html( $i[0] ) . '</a></li>'; }
		echo '</ul></div>';
	}
}

/* ---------- Shop ---------- */
class Thread_W_Shop extends Thread_Widget {
	const KEY = 'shop'; const TITLE = 'shop'; const ICON = 'eicon-archive-posts';
	protected function register_controls() {
		$this->sec( 's', 'Shop' );
		$this->text( 'title', 'Title', 'Shop all' );
		$this->text( 'text', 'Text', 'Considered layers, everyday essentials and pieces designed for repeat wear.', C::TEXTAREA, [ 'description' => 'A category shows its own description instead, if it has one.' ] );
		$this->yes( 'tip', 'Show the tip card' );
		$this->text( 'tip_title', 'Tip title', 'Between sizes?' );
		$this->text( 'tip_text', 'Tip text', 'Our pieces have an easy, relaxed fit. Size down for a closer fit, or up for more room.', C::TEXTAREA );
		$this->text( 'tip_label', 'Tip link text', 'Open the size guide' );
		$this->add_control( 'tip_link', [ 'label' => 'Tip link', 'type' => C::URL, 'default' => [ 'url' => home_url( '/size-guide/' ) ] ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		thread_shop_render( [ 'title' => $s['title'], 'text' => $s['text'], 'tip' => 'yes' === $s['tip'], 'tip_title' => $s['tip_title'], 'tip_text' => $s['tip_text'], 'tip_label' => $s['tip_label'], 'tip_link' => $this->url( $s['tip_link'], home_url( '/size-guide/' ) ) ] );
	}
}

/* ---------- Product ---------- */
class Thread_W_Product extends Thread_Widget {
	const KEY = 'product'; const TITLE = 'product'; const ICON = 'eicon-single-product';
	protected function register_controls() {
		$this->sec( 's', 'Product' );
		$this->add_control( 'n', [ 'type' => C::RAW_HTML, 'raw' => 'Shows the product being viewed. The newest product is used as an example here.' ] );
		$this->text( 'line', 'Line under the price', 'Prices include all taxes' );
		$this->add_control( 'size', [ 'label' => 'Size guide link', 'type' => C::URL, 'default' => [ 'url' => home_url( '/size-guide/' ) ] ] );
		$f = new Repeater();
		$f->add_control( 'icon', [ 'label' => 'Icon', 'type' => C::SELECT, 'options' => thread_icon_choices(), 'default' => 'truck' ] );
		$f->add_control( 'text', [ 'label' => 'Text', 'type' => C::TEXT, 'label_block' => true ] );
		$this->add_control( 'facts', [ 'label' => 'Short facts under the button', 'type' => C::REPEATER, 'fields' => $f->get_controls(), 'title_field' => '{{{ text }}}', 'default' => [
			[ 'icon' => 'truck', 'text' => 'Free delivery over ₹1,999, in 3 to 5 days' ],
			[ 'icon' => 'back', 'text' => '30-day returns and free size exchanges' ],
			[ 'icon' => 'scissors', 'text' => 'Free alterations within 30 days' ],
		] ] );
		$r = new Repeater();
		$r->add_control( 'title', [ 'label' => 'Title', 'type' => C::TEXT, 'label_block' => true ] );
		$r->add_control( 'text', [ 'label' => 'Text', 'type' => C::TEXTAREA ] );
		$this->add_control( 'notes', [ 'label' => 'Notes on every product', 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [
			[ 'title' => 'Fit and care', 'text' => 'Relaxed, true-to-size fit. Machine wash cool, inside out, and line dry to keep the shape. Free alterations on full-price pieces within 30 days.' ],
			[ 'title' => 'Delivery and returns', 'text' => 'Standard delivery in 3 to 5 business days, free on orders over ₹1,999 and ₹99 otherwise. Express in 1 to 2 business days for ₹199. Return unworn pieces within 30 days.' ],
		] ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		thread_product_main( [ 'line' => $s['line'], 'size_link' => $this->url( $s['size'] ), 'facts' => array_map( function ( $n ) { return [ $n['icon'], $n['text'] ]; }, (array) $s['facts'] ), 'notes' => array_map( function ( $n ) { return [ $n['title'], $n['text'] ]; }, (array) $s['notes'] ) ] );
	}
}

/* ---------- Contact form ---------- */
class Thread_W_Contact extends Thread_Widget {
	const KEY = 'contact'; const TITLE = 'contact form'; const ICON = 'eicon-form-horizontal'; const WORDS = [ 'message', 'email' ];
	protected function register_controls() {
		$this->sec( 's', 'Form' );
		$this->text( 'topics', 'Topics (one per line)', "An order\nSizes and fit\nReturns and exchanges\nSomething else", C::TEXTAREA );
		$this->text( 'btn', 'Button', 'Send message' );
		$this->text( 'ok', 'After sending', 'Thank you. Your message is with us and we will reply within one business day.', C::TEXTAREA );
		$this->add_control( 'n', [ 'type' => C::RAW_HTML, 'raw' => 'Messages are saved under <b>Thread → Messages</b> and emailed to the site administrator.' ] );
		$this->end();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		thread_contact_form( [ 'topics' => array_filter( array_map( 'trim', explode( "\n", $s['topics'] ) ) ), 'btn' => $s['btn'], 'ok' => $s['ok'] ] );
	}
}

/* ---------- Register ---------- */
add_action( 'elementor/elements/categories_registered', function ( $m ) { $m->add_category( 'thread', [ 'title' => 'Thread', 'icon' => 'eicon-apps' ] ); } );
add_action( 'elementor/widgets/register', function ( $m ) {
	foreach ( [ 'Header', 'Logo', 'Hero', 'Line', 'Products', 'Notes', 'Posts', 'Links', 'Shop', 'Product', 'Contact' ] as $w ) {
		$class = 'Thread_W_' . $w;
		$m->register( new $class() );
	}
} );
