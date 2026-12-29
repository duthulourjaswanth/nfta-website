<?php
/**
 * 404.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<section class="page-hero">
	<div class="page-hero__inner">
		<span class="eyebrow"><?php esc_html_e( 'Error 404', 'nfta' ); ?></span>
		<h1 class="page-hero__title"><?php esc_html_e( 'Page', 'nfta' ); ?> <span class="accent"><?php esc_html_e( 'Not Found', 'nfta' ); ?></span></h1>
		<p class="page-hero__sub"><?php esc_html_e( 'The page you were after has moved or never existed. Everything else is still here.', 'nfta' ); ?></p>
	</div>
</section>

<section class="wrap">
	<div class="notfound">
		<h2 class="h-block" data-reveal><?php esc_html_e( 'Where to next', 'nfta' ); ?></h2>
		<ul class="notfound__links">
			<li data-reveal><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><b><?php esc_html_e( 'Home', 'nfta' ); ?></b><span><?php esc_html_e( 'Start from the top', 'nfta' ); ?></span></a></li>
			<li data-reveal><a href="<?php echo esc_url( get_post_type_archive_link( 'nfta_course' ) ); ?>"><b><?php esc_html_e( 'Courses', 'nfta' ); ?></b><span><?php esc_html_e( 'Every NFTA certification and its fee', 'nfta' ); ?></span></a></li>
			<li data-reveal><a href="<?php echo esc_url( nfta_contact_url() ); ?>"><b><?php esc_html_e( 'Contact', 'nfta' ); ?></b><span><?php esc_html_e( 'Ask a question or enrol', 'nfta' ); ?></span></a></li>
		</ul>
	</div>
</section>

<?php get_footer(); ?>
