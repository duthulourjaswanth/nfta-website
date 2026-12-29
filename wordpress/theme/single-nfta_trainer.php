<?php
/**
 * One trainer.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="page-hero">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="page-hero__bg"><?php nfta_the_image( get_the_ID(), 'nfta-band' ); ?></div>
		<?php endif; ?>
		<div class="page-hero__inner">
			<span class="eyebrow"><?php esc_html_e( 'NFTA faculty', 'nfta' ); ?></span>
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
		</div>
	</section>

	<section class="wrap">
		<div class="legal"><?php the_content(); ?></div>
		<p>
			<a class="btn btn--solid" href="<?php echo esc_url( nfta_contact_url() ); ?>">
				<?php esc_html_e( 'Book a free counselling call', 'nfta' ); ?>
			</a>
		</p>
	</section>
	<?php
endwhile;

get_footer();
