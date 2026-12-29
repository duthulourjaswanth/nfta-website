<?php
/**
 * Generic page: About, Contact, Verify, Privacy, Terms.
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
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-hero__sub"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="wrap">
		<div class="legal">
			<?php
			the_content();
			wp_link_pages( array( 'before' => '<nav class="page-links">', 'after' => '</nav>' ) );
			?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
