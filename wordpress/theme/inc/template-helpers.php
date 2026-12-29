<?php
/**
 * Small helpers shared by the templates.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nav walker that emits bare <a> elements.
 *
 * The ported CSS styles `.nav__links a` directly and uses flexbox on the
 * container, so WordPress's default <ul><li> wrapper would break the layout.
 * This walker drops the list entirely and marks the current page with
 * aria-current, which is what the stylesheet and screen readers both expect.
 */
class NFTA_Nav_Walker extends Walker_Nav_Menu {

	/** Flat menu: no sub-lists. */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/** Flat menu: no sub-lists. */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * Output one link.
	 *
	 * @param string   $output Accumulated markup, by reference.
	 * @param WP_Post  $item   Menu item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Menu args.
	 * @param int      $id     Item id.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$current = ! empty( $item->current )
			|| ! empty( $item->current_item_ancestor )
			|| ! empty( $item->current_item_parent );

		$output .= sprintf(
			'<a href="%1$s"%2$s%3$s>%4$s</a>',
			esc_url( $item->url ),
			$current ? ' aria-current="page"' : '',
			$item->target ? ' target="' . esc_attr( $item->target ) . '" rel="noopener"' : '',
			esc_html( $item->title )
		);
	}

	/** The anchor is self-contained. */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {}
}

/**
 * Navigation shown before anyone has built a menu in Appearance > Menus.
 *
 * Without this a fresh install renders no navigation at all, which looks
 * broken rather than unconfigured.
 */
function nfta_nav_fallback() {
	echo '<nav class="nav__links" aria-label="' . esc_attr__( 'Primary', 'nfta' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '"' . ( is_front_page() ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Home', 'nfta' ) . '</a>';

	foreach ( array( 'about' => 'About', 'courses' => 'Courses', 'trainers' => 'Trainers' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			echo '<a href="' . esc_url( get_permalink( $page ) ) . '"' . ( is_page( $page->ID ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
	}

	$blog = get_option( 'page_for_posts' );
	$blog_url = $blog ? get_permalink( $blog ) : home_url( '/?post_type=post' );
	echo '<a href="' . esc_url( $blog_url ) . '"' . ( is_home() ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Blog', 'nfta' ) . '</a>';
	echo '</nav>';
}

/**
 * URL for the header's Contact button — the Contact page if one exists,
 * otherwise the home page's contact section.
 *
 * @return string
 */
function nfta_contact_url() {
	$page = get_page_by_path( 'contact' );
	return $page ? get_permalink( $page ) : home_url( '/#contact' );
}

/**
 * Echo a themed image for a post, falling back to nothing rather than a
 * broken <img> when no featured image has been set.
 *
 * @param int    $post_id Post id.
 * @param string $size    Registered image size.
 * @param string $class   Optional class for the <img>.
 */
function nfta_the_image( $post_id, $size = 'nfta-card', $class = '' ) {
	if ( ! has_post_thumbnail( $post_id ) ) {
		return;
	}
	echo get_the_post_thumbnail(
		$post_id,
		$size,
		array(
			'class'   => $class,
			'loading' => 'lazy',
			'decoding'=> 'async',
			// Alt text comes from the media library, where the client sets it.
			'alt'     => esc_attr( get_post_meta( get_post_thumbnail_id( $post_id ), '_wp_attachment_image_alt', true ) ),
		)
	);
}

/**
 * A heading split into a plain part and an accent word, matching the static
 * site's `<span>Plain</span> <span class="accent">Word</span>` pattern.
 *
 * @param string $plain  Leading words.
 * @param string $accent Accent word.
 * @param string $tag    Wrapping tag.
 * @param string $class  Wrapper class.
 */
function nfta_split_heading( $plain, $accent, $tag = 'h2', $class = 'h-section' ) {
	printf(
		'<%1$s class="%2$s" data-reveal><span>%3$s</span> <span class="accent">%4$s</span></%1$s>',
		esc_html( $tag ),
		esc_attr( $class ),
		esc_html( $plain ),
		esc_html( $accent )
	);
}

/**
 * Is there a dark image band behind the fixed nav on this view?
 *
 * The nav's default frosted-dark style assumes one — its links are white.
 * The static site always had a band on inner pages, so this never came up
 * there; in WordPress a page with no featured image would render white
 * links on a white background. Views without a band get `nav--light`.
 *
 * @return bool
 */
function nfta_has_hero_band() {
	return is_singular() && ! is_front_page() && has_post_thumbnail();
}

/**
 * Price as shown. A figure gets the rupee sign; anything else ("Enquire",
 * "Launching soon") is left exactly as the client typed it.
 *
 * @param string $price Raw price meta.
 * @return string
 */
function nfta_price_label( $price ) {
	$price = trim( (string) $price );
	if ( '' === $price ) {
		return '';
	}
	return preg_match( '/^[0-9]/', $price ) ? "\u{20B9}" . $price : $price;
}

/**
 * Footer "Explore" links before a menu has been assigned.
 *
 * Without this the column renders as a bare heading with nothing under it,
 * which reads as broken rather than unconfigured.
 */
function nfta_explore_fallback() {
	$links = array();

	foreach ( array( 'about' => __( 'About', 'nfta' ), 'contact' => __( 'Contact', 'nfta' ), 'verify' => __( 'Verify a Certificate', 'nfta' ) ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$links[ get_permalink( $page ) ] = $label;
		}
	}

	$courses = get_post_type_archive_link( 'nfta_course' );
	if ( $courses ) {
		$links[ $courses ] = __( 'Courses', 'nfta' );
	}
	$trainers = get_post_type_archive_link( 'nfta_trainer' );
	if ( $trainers ) {
		$links[ $trainers ] = __( 'Trainers', 'nfta' );
	}

	foreach ( $links as $url => $label ) {
		echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
}
