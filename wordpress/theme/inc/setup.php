<?php
/**
 * Theme supports and menus.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', 'nfta_setup' );
/**
 * Declare what the theme supports.
 */
function nfta_setup() {
	// WordPress writes <title>; the static site's hand-written titles become
	// the document title filter instead of hardcoded markup.
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary navigation', 'nfta' ),
			'explore' => __( 'Footer — Explore', 'nfta' ),
			'legal'   => __( 'Footer — Legal', 'nfta' ),
		)
	);

	// Course and trainer images are cropped to the ratios the CSS expects, so
	// the browser is never handed a 4000px photo to squeeze into a card.
	add_image_size( 'nfta-card', 800, 1000, true );   // 4:5 programme cards
	add_image_size( 'nfta-row', 1000, 750, true );    // 4:3 course rows
	add_image_size( 'nfta-band', 1600, 552, true );   // 2.9:1 page-hero bands
	add_image_size( 'nfta-square', 800, 800, true );  // 1:1 trainer tiles
}

add_filter( 'excerpt_more', 'nfta_excerpt_more' );
/**
 * No "[...]" — the card has its own "Read" link.
 *
 * @return string
 */
function nfta_excerpt_more() {
	return '…';
}

/*
 * Note: the `no-js` class goes on <html>, not <body> — main.js removes it
 * with document.documentElement.classList.remove('no-js'), and the reveal
 * CSS (.no-js [data-reveal]) keys off it so content is never left invisible
 * when scripts fail. header.php writes it. The static site omitted it, which
 * meant that whole fallback was dead code there.
 */
