<?php
/**
 * Single blog post.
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
	<article <?php post_class(); ?>>
		<section class="page-hero">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="page-hero__bg"><?php nfta_the_image( get_the_ID(), 'nfta-band' ); ?></div>
			<?php endif; ?>
			<div class="page-hero__inner">
				<?php
				$nfta_cats = get_the_category();
				if ( $nfta_cats ) :
					?>
					<span class="eyebrow"><?php echo esc_html( $nfta_cats[0]->name ); ?></span>
				<?php endif; ?>
				<h1 class="page-hero__title"><?php the_title(); ?></h1>
				<p class="page-hero__sub"><?php echo esc_html( get_the_date() ); ?></p>
			</div>
		</section>

		<section class="wrap">
			<div class="legal">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="page-links">', 'after' => '</nav>' ) );
				?>
			</div>

			<nav class="post-nav" aria-label="<?php esc_attr_e( 'More articles', 'nfta' ); ?>">
				<?php previous_post_link( '%link', '&larr; %title' ); ?>
				<?php next_post_link( '%link', '%title &rarr;' ); ?>
			</nav>
		</section>
	</article>
	<?php
endwhile;

get_footer();
