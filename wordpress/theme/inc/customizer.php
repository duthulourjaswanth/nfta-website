<?php
/**
 * Customizer settings — the site-wide text the static site kept in
 * content-schema.js (hero, stats, contact details, footer taglines).
 *
 * The Customizer is used rather than a plugin so the theme has no
 * dependencies, and the client sees changes live as they type.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every setting, as id => [label, default, type].
 *
 * Declared once so the Customizer, the defaults and the template helper
 * can never drift apart.
 *
 * @return array<string,array<string,mixed>>
 */
function nfta_settings() {
	return array(
		// Hero.
		'nfta_hero_eyebrow'   => array( 'Hero — eyebrow', "India's Premier Personal Trainer Academy", 'text' ),
		'nfta_hero_title'     => array( 'Hero — headline (plain part)', 'Become The', 'text' ),
		'nfta_hero_accent'    => array( 'Hero — headline accent word', 'Coach', 'text' ),
		'nfta_hero_title2'    => array( 'Hero — headline (after accent)', 'They Trust', 'text' ),
		'nfta_hero_sub'       => array( 'Hero — subtext', 'A career in fitness takes more than a certificate — it takes real skill. NFTA trains personal trainers, nutritionists, and contest-prep coaches through science-backed certifications, led by an International Master Trainer.', 'textarea' ),
		'nfta_hero_cta'       => array( 'Hero — primary button label', 'Enquire Now', 'text' ),
		'nfta_hero_cta2'      => array( 'Hero — secondary button label', 'Browse Courses', 'text' ),
		'nfta_badge_title'    => array( 'Hero — badge title', 'Founder-led', 'text' ),
		'nfta_badge_sub'      => array( 'Hero — badge subtitle', 'by Intl. Master Trainer "Sharu"', 'text' ),

		// Trust stats.
		'nfta_stat1_value'    => array( 'Stat 1 — value', '2500+', 'text' ),
		'nfta_stat1_label'    => array( 'Stat 1 — label', 'Trainers certified', 'text' ),
		'nfta_stat2_value'    => array( 'Stat 2 — value', '2007', 'text' ),
		'nfta_stat2_label'    => array( 'Stat 2 — label', 'Coaching since', 'text' ),
		'nfta_stat3_value'    => array( 'Stat 3 — value', '3', 'text' ),
		'nfta_stat3_label'    => array( 'Stat 3 — label', 'Certifications', 'text' ),

		// Science section.
		'nfta_science_pre'    => array( 'Science — heading (before accent)', 'Where', 'text' ),
		'nfta_science_accent' => array( 'Science — heading accent word', 'Science', 'text' ),
		'nfta_science_post'   => array( 'Science — heading (after accent)', 'Is Applied', 'text' ),
		'nfta_science_lead'   => array( 'Science — lead text', 'Most fitness education stops at "here\'s the muscle, here\'s the exercise." NFTA goes further: into why a movement works, how to adjust it for a real client in front of you, and what to do when the textbook answer does not fit the person you are training.', 'textarea' ),
		'nfta_science_points' => array( 'Science — points (one per line, first sentence is bolded)', "Case-based correction. Spot and fix form errors the way you will actually meet them: mid-session, under pressure.\nApplied program design. Build around real constraints: injury history, time limits, conflicting goals.\nEvidence over trends. Nutrition and coaching grounded in what holds up, not what is viral this week.", 'textarea' ),

		// Marquee.
		'nfta_marquee_items'  => array( 'Marquee items (one per line)', "Since 2007\n2500+ Trainers Certified\nScience-Backed Curriculum\nOnline / Offline / Hybrid\nFounder-Led Training", 'textarea' ),

		// Founder section.
		'nfta_founder_pre'    => array( 'Founder — heading (plain part)', 'Meet The', 'text' ),
		'nfta_founder_accent' => array( 'Founder — heading accent word', 'Founder', 'text' ),
		'nfta_founder_lead'   => array( 'Founder — lead text', "NFTA is led by a working professional — not a name licensed to a curriculum he doesn't oversee. Sharu still coaches real clients and competes at a professional level.", 'textarea' ),
		'nfta_founder_points' => array( 'Founder — numbered points (one per line)', "Taught by practitioners, not just instructors\nCertifications that hold up in the real world\nCoaching skill, not just exam theory", 'textarea' ),
		'nfta_founder_cta'    => array( 'Founder — button label', 'Book a Free Counseling Call', 'text' ),

		// Tagline section.
		'nfta_tagline_1'      => array( 'Tagline — line 1', 'Certification is the easy part.', 'text' ),
		'nfta_tagline_2'      => array( 'Tagline — line 2', 'We train you to coach the person standing in front of you.', 'text' ),

		// Contact and social.
		'nfta_email'          => array( 'Email address', 'nftaacademy@gmail.com', 'text' ),
		'nfta_phone_display'  => array( 'Phone — as displayed', '090083 43579', 'text' ),
		'nfta_phone_href'     => array( 'Phone — for tel: links', '09008343579', 'text' ),
		'nfta_whatsapp'       => array( 'WhatsApp number (country code + number, digits only)', '919008343579', 'text' ),
		'nfta_facebook'       => array( 'Facebook URL', 'https://www.facebook.com/NFTA.Academy', 'url' ),
		'nfta_instagram'      => array( 'Instagram URL', 'https://instagram.com/nfta.academy', 'url' ),

		// Chrome.
		'nfta_nav_cta'        => array( 'Header button label', 'Contact Us', 'text' ),
		'nfta_footer_tagline' => array( 'Footer — tagline', 'Train to coach. Built on science, not shortcuts.', 'text' ),
		'nfta_footer_tagline2'=> array( 'Footer — closing line', 'Built on science. Made to coach.', 'text' ),
	);
}

add_action( 'customize_register', 'nfta_customize_register' );
/**
 * Build the NFTA panel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function nfta_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'nfta',
		array(
			'title'       => __( 'NFTA content', 'nfta' ),
			'description' => __( 'Text used across the site. Courses, trainers and blog posts are edited in their own menus.', 'nfta' ),
			'priority'    => 20,
		)
	);

	$sections = array(
		'hero'    => __( 'Hero', 'nfta' ),
		'stats'   => __( 'Trust stats', 'nfta' ),
		'science' => __( 'Science section', 'nfta' ),
		'marquee' => __( 'Scrolling marquee', 'nfta' ),
		'founder' => __( 'Founder section', 'nfta' ),
		'tagline' => __( 'Tagline section', 'nfta' ),
		'contact' => __( 'Contact & social', 'nfta' ),
		'chrome'  => __( 'Header & footer', 'nfta' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section( 'nfta_' . $id, array( 'title' => $title, 'panel' => 'nfta' ) );
	}

	foreach ( nfta_settings() as $id => $config ) {
		list( $label, $default, $type ) = $config;

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'transport'         => 'refresh',
				'sanitize_callback' => 'url' === $type ? 'esc_url_raw' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'nfta_' . nfta_setting_section( $id ),
				'type'    => 'textarea' === $type ? 'textarea' : ( 'url' === $type ? 'url' : 'text' ),
			)
		);
	}
}

/**
 * Which Customizer section a setting belongs in.
 *
 * @param string $id Setting id.
 * @return string
 */
function nfta_setting_section( $id ) {
	if ( str_starts_with( $id, 'nfta_hero_' ) || str_starts_with( $id, 'nfta_badge_' ) ) {
		return 'hero';
	}
	if ( str_starts_with( $id, 'nfta_stat' ) ) {
		return 'stats';
	}
	if ( str_starts_with( $id, 'nfta_tagline_' ) ) {
		return 'tagline';
	}
	if ( str_starts_with( $id, 'nfta_science_' ) ) {
		return 'science';
	}
	if ( str_starts_with( $id, 'nfta_marquee_' ) ) {
		return 'marquee';
	}
	if ( str_starts_with( $id, 'nfta_founder_' ) ) {
		return 'founder';
	}
	if ( in_array( $id, array( 'nfta_email', 'nfta_phone_display', 'nfta_phone_href', 'nfta_whatsapp', 'nfta_facebook', 'nfta_instagram' ), true ) ) {
		return 'contact';
	}
	return 'chrome';
}

/**
 * Read a setting, falling back to the declared default.
 *
 * get_theme_mod()'s own default argument is easy to forget, which silently
 * renders an empty section; this wrapper takes it from nfta_settings().
 *
 * @param string $id Setting id.
 * @return string
 */
function nfta_text( $id ) {
	$all = nfta_settings();
	$default = isset( $all[ $id ] ) ? $all[ $id ][1] : '';
	return (string) get_theme_mod( $id, $default );
}
