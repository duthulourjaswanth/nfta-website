<?php
/**
 * Fallback template: blog index, archives and search.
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
		<span class="eyebrow"><?php bloginfo( 'name' ); ?></span>
		<h1 class="page-hero__title">
			<?php if ( is_home() ) : ?>
				<?php esc_html_e( 'The NFTA', 'nfta' ); ?> <span class="accent"><?php esc_html_e( 'Blog', 'nfta' ); ?></span>
			<?php else : ?>
				<?php the_archive_title(); ?>
			<?php endif; ?>
		</h1>
		<?php the_archive_description( '<p class="page-hero__sub">', '</p>' ); ?>
	</div>
</section>

<section class="wrap">
	<?php if ( have_posts() ) : ?>
		<div class="blog-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'post' ); ?> data-card>
					<?php if ( has_post_thumbnail() ) : ?>
						<div class="post__img"><a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php nfta_the_image( get_the_ID(), 'nfta-row' ); ?></a></div>
					<?php endif; ?>
					<div class="post__body">
						<?php
						$nfta_cats = get_the_category();
						if ( $nfta_cats ) :
							?>
							<span class="post__tag"><?php echo esc_html( $nfta_cats[0]->name ); ?></span>
						<?php endif; ?>
						<h2 class="post__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p class="post__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<div class="post__meta">
							<span><?php echo esc_html( get_the_date() ); ?></span>
							<a class="post__link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read', 'nfta' ); ?> <span>&#8594;</span></a>
						</div>
					</div>
				</article>
			<?php endwhile; ?>
		</div>

		<?php
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => __( '&larr; Newer', 'nfta' ),
				'next_text' => __( 'Older &rarr;', 'nfta' ),
			)
		);
		?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing published here yet.', 'nfta' ); ?></p>
	<?php endif; ?>
</section>

<?php get_footer(); ?>
