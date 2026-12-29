<?php
/**
 * One course: the page the "Learn more" links point at.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$nfta_id    = get_the_ID();
	$nfta_price = get_post_meta( $nfta_id, '_nfta_price', true );
	$nfta_tag   = get_post_meta( $nfta_id, '_nfta_tag', true );
	$nfta_dur   = get_post_meta( $nfta_id, '_nfta_duration', true );
	$nfta_faqs  = get_post_meta( $nfta_id, '_nfta_faqs', true );
	?>
	<section class="page-hero">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="page-hero__bg"><?php nfta_the_image( $nfta_id, 'nfta-band' ); ?></div>
		<?php endif; ?>
		<div class="page-hero__inner">
			<?php if ( $nfta_tag ) : ?>
				<span class="eyebrow"><?php echo esc_html( $nfta_tag ); ?></span>
			<?php endif; ?>
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-hero__sub"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="wrap">
		<div class="legal">
			<?php the_content(); ?>

			<?php if ( $nfta_price ) : ?>
				<p class="course__price"><?php echo esc_html( nfta_price_label( $nfta_price ) ); ?></p>
				<?php if ( $nfta_dur ) : ?>
					<p class="course__meta"><?php echo esc_html( $nfta_dur ); ?></p>
				<?php endif; ?>
			<?php endif; ?>

			<p>
				<a class="btn btn--solid" href="<?php echo esc_url( nfta_contact_url() ); ?>">
					<?php esc_html_e( 'Enquire about this course', 'nfta' ); ?>
				</a>
			</p>
		</div>

		<?php if ( is_array( $nfta_faqs ) && $nfta_faqs ) : ?>
			<div class="legal">
				<h2 class="h-block" data-reveal><?php esc_html_e( 'Frequently asked questions', 'nfta' ); ?></h2>
				<div class="faq">
					<?php foreach ( $nfta_faqs as $nfta_faq ) : ?>
						<div class="faq__item" data-reveal>
							<button class="faq__q" aria-expanded="false"><?php echo esc_html( $nfta_faq['q'] ); ?></button>
							<div class="faq__a"><p><?php echo wp_kses_post( $nfta_faq['a'] ); ?></p></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</section>
	<?php
endwhile;

get_footer();
