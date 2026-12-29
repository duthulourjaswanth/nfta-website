<?php
/**
 * Contact page. Used automatically for the page with slug "contact".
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
			<span class="eyebrow"><?php esc_html_e( 'Enrolment & guidance', 'nfta' ); ?></span>
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-hero__sub"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="contact" id="contact">
		<div class="contact__grid">
			<div class="contact__intro">
				<?php the_content(); ?>
				<ul class="contact__methods">
					<li>
						<span><?php esc_html_e( 'Email', 'nfta' ); ?></span>
						<a href="mailto:<?php echo esc_attr( nfta_text( 'nfta_email' ) ); ?>"><?php echo esc_html( nfta_text( 'nfta_email' ) ); ?></a>
					</li>
					<li>
						<span><?php esc_html_e( 'Call / WhatsApp', 'nfta' ); ?></span>
						<a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', nfta_text( 'nfta_phone_href' ) ) ); ?>"><?php echo esc_html( nfta_text( 'nfta_phone_display' ) ); ?></a>
					</li>
				</ul>
			</div>
			<div class="contact__formwrap">
				<?php nfta_enquiry_form(); ?>
			</div>
		</div>
	</section>
	<?php
endwhile;

get_footer();
