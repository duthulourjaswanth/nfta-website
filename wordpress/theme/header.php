<?php
/**
 * Document head, skip link and site navigation.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<?php /* no-js lives on <html>: main.js removes it, and the reveal CSS keys off it. */ ?>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'nfta' ); ?></a>

<header class="nav<?php echo nfta_has_hero_band() ? '' : ' nav--light'; ?>" id="nav">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nav__brand" aria-label="<?php esc_attr_e( 'NFTA home', 'nfta' ); ?>">
		<svg class="nav__mark" viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false">
			<path d="M2 9h2v6H2zM20 9h2v6h-2zM5 7h2v10H5zM17 7h2v10h-2zM8 11h8v2H8z" fill="currentColor"/>
		</svg>
		<span class="nav__name"><?php bloginfo( 'name' ); ?></span>
	</a>

	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => 'nav',
			'container_class'=> 'nav__links',
			'container_aria_label' => __( 'Primary', 'nfta' ),
			'items_wrap'     => '%3$s',   // Bare <a>s, as the CSS expects — no <ul>.
			'depth'          => 1,
			'walker'         => new NFTA_Nav_Walker(),
			'fallback_cb'    => 'nfta_nav_fallback',
		)
	);
	?>

	<a href="<?php echo esc_url( nfta_contact_url() ); ?>" class="btn btn--solid nav__cta">
		<?php echo esc_html( nfta_text( 'nfta_nav_cta' ) ); ?>
	</a>

	<button class="nav__burger" id="burger" aria-label="<?php esc_attr_e( 'Menu', 'nfta' ); ?>" aria-expanded="false">
		<span></span><span></span>
	</button>
</header>

<main id="main">
