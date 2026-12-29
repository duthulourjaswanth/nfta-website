<?php
/**
 * Trainers.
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
		<span class="eyebrow"><?php esc_html_e( 'Practitioners, not just instructors', 'nfta' ); ?></span>
		<h1 class="page-hero__title"><?php esc_html_e( 'Our', 'nfta' ); ?> <span class="accent"><?php esc_html_e( 'Trainers', 'nfta' ); ?></span></h1>
	</div>
</section>

<section class="wrap">
	<?php if ( have_posts() ) : ?>
		<div class="team">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article class="member" data-card>
					<div class="member__img"><?php nfta_the_image( get_the_ID(), 'nfta-square' ); ?></div>
					<div class="member__body">
						<h3><?php the_title(); ?></h3>
						<?php the_excerpt(); ?>
						<a class="prog__link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'nfta' ); ?> <span>↗</span></a>
					</div>
				</article>
				<?php
			endwhile;
			?>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'No trainers published yet.', 'nfta' ); ?></p>
	<?php endif; ?>
</section>

<?php get_footer(); ?>
