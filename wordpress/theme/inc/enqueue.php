<?php
/**
 * Styles and scripts.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'nfta_enqueue' );
/**
 * Fonts, the ported stylesheet, GSAP and the site script.
 *
 * Versions come from filemtime() rather than a hand-bumped number, so a CSS
 * edit busts the cache on its own — the static site needed ?v=23 maintained
 * by hand, and a forgotten bump meant stale CSS.
 */
function nfta_enqueue() {
	$css = '/assets/css/styles.css';
	$js  = '/assets/js/main.js';

	wp_enqueue_style(
		'nfta-fonts',
		'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap',
		array(),
		null // Google serves its own cache headers; a version string only breaks them.
	);

	wp_enqueue_style( 'nfta', NFTA_URI . $css, array( 'nfta-fonts' ), nfta_asset_version( $css ) );

	// GSAP powers the preloader, marquee, parallax and FAQ height animation.
	wp_enqueue_script( 'gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', array(), '3.12.5', true );
	wp_enqueue_script( 'gsap-scrolltrigger', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', true );

	wp_enqueue_script( 'nfta', NFTA_URI . $js, array( 'gsap', 'gsap-scrolltrigger' ), nfta_asset_version( $js ), true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

/**
 * Cache-busting version for a theme asset: its modification time, falling
 * back to the theme version if the file is missing.
 *
 * @param string $relative_path Path from the theme root, with a leading slash.
 * @return string
 */
function nfta_asset_version( $relative_path ) {
	$file = NFTA_DIR . $relative_path;
	return file_exists( $file ) ? (string) filemtime( $file ) : NFTA_VERSION;
}

add_action( 'wp_head', 'nfta_preconnect', 1 );
/**
 * Warm up the font connections before the stylesheet asks for them.
 */
function nfta_preconnect() {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}
