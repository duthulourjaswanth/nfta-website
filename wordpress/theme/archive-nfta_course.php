<?php
/**
 * All courses.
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
		<span class="eyebrow"><?php esc_html_e( 'Certifications', 'nfta' ); ?></span>
		<h1 class="page-hero__title"><?php esc_html_e( 'Our', 'nfta' ); ?> <span class="accent"><?php esc_html_e( 'Courses', 'nfta' ); ?></span></h1>
	</div>
</section>

<section class="wrap">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			$nfta_price = get_post_meta( get_the_ID(), '_nfta_price', true );
			$nfta_tag   = get_post_meta( get_the_ID(), '_nfta_tag', true );
			?>
			<article class="course" data-reveal>
				<figure class="course__media"><?php nfta_the_image( get_the_ID(), 'nfta-row' ); ?></figure>
				<div class="course__copy">
					<?php if ( $nfta_tag ) : ?>
						<span class="course__tag"><?php echo esc_html( $nfta_tag ); ?></span>
					<?php endif; ?>
					<h2 class="course__title"><?php the_title(); ?></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php if ( $nfta_price ) : ?>
						<p class="course__price"><?php echo esc_html( nfta_price_label( $nfta_price ) ); ?></p>
					<?php endif; ?>
					<a class="btn btn--solid" href="<?php the_permalink(); ?>"><?php esc_html_e( 'View details', 'nfta' ); ?></a>
				</div>
			</article>
			<?php
		endwhile;
		?>
	<?php else : ?>
		<p><?php esc_html_e( 'No courses published yet.', 'nfta' ); ?></p>
	<?php endif; ?>
</section>

<?php get_footer(); ?>
