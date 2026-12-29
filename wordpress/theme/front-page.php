<?php
/**
 * Home page.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<section class="hero2" id="top">
	<?php /* .hero2__inner carries the two-column grid AND the top padding that clears the fixed nav. */ ?>
	<div class="hero2__inner">
	<div class="hero2__text">
		<p class="eyebrow"><?php echo esc_html( nfta_text( 'nfta_hero_eyebrow' ) ); ?></p>
		<h1 class="hero2__title">
			<?php echo esc_html( nfta_text( 'nfta_hero_title' ) ); ?>
			<span class="accent"><?php echo esc_html( nfta_text( 'nfta_hero_accent' ) ); ?></span>
			<?php echo esc_html( nfta_text( 'nfta_hero_title2' ) ); ?>
		</h1>
		<p class="hero2__sub"><?php echo esc_html( nfta_text( 'nfta_hero_sub' ) ); ?></p>

		<div class="hero2__cta">
			<a href="<?php echo esc_url( nfta_contact_url() ); ?>" class="btn btn--solid"><?php echo esc_html( nfta_text( 'nfta_hero_cta' ) ); ?></a>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'nfta_course' ) ); ?>" class="btn btn--outline"><?php echo esc_html( nfta_text( 'nfta_hero_cta2' ) ); ?></a>
		</div>

		<div class="hero2__trust">
			<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
				<div class="hero2__stat">
					<b><?php echo esc_html( nfta_text( "nfta_stat{$i}_value" ) ); ?></b>
					<span><?php echo esc_html( nfta_text( "nfta_stat{$i}_label" ) ); ?></span>
				</div>
			<?php endfor; ?>
		</div>
	</div>

	<div class="hero2__visual">
		<div class="hero2__accent" aria-hidden="true"></div>
		<figure class="hero2__img">
			<?php
			// Set in Appearance > Customize > NFTA, or fall back to the site icon.
			$nfta_hero_id = (int) get_theme_mod( 'nfta_hero_image', 0 );
			if ( $nfta_hero_id ) {
				echo wp_get_attachment_image( $nfta_hero_id, 'nfta-card', false, array( 'fetchpriority' => 'high' ) );
			}
			?>
		</figure>
		<div class="hero2__badge">
			<b><?php echo esc_html( nfta_text( 'nfta_badge_title' ) ); ?></b>
			<span><?php echo esc_html( nfta_text( 'nfta_badge_sub' ) ); ?></span>
		</div>
	</div>
	</div><?php // .hero2__inner ?>
</section>

<?php get_template_part( 'template-parts/marquee' ); ?>

<?php get_template_part( 'template-parts/science' ); ?>

<?php
$nfta_courses = new WP_Query(
	array(
		'post_type'      => 'nfta_course',
		'posts_per_page' => 8,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);

if ( $nfta_courses->have_posts() ) :
	?>
	<section class="programs" id="programs">
		<div class="section-head">
			<?php nfta_split_heading( __( 'Certification', 'nfta' ), __( 'Programs', 'nfta' ) ); ?>
		</div>

		<div class="prog-grid">
			<?php
			while ( $nfta_courses->have_posts() ) :
				$nfta_courses->the_post();
				?>
				<article class="prog" data-card>
					<div class="prog__img"><?php nfta_the_image( get_the_ID(), 'nfta-card' ); ?></div>
					<div class="prog__body">
						<?php if ( $nfta_tag = get_post_meta( get_the_ID(), '_nfta_tag', true ) ) : ?>
							<span class="prog__tag"><?php echo esc_html( $nfta_tag ); ?></span>
						<?php endif; ?>
						<h3><?php the_title(); ?></h3>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						<a href="<?php the_permalink(); ?>" class="prog__link"><?php esc_html_e( 'Learn more', 'nfta' ); ?> <span>↗</span></a>
					</div>
				</article>
				<?php
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</section>
	<?php
endif;
?>

<section class="tagline" aria-label="<?php esc_attr_e( 'What NFTA stands for', 'nfta' ); ?>">
	<p class="tagline__text">
		<span class="tagline__line"><?php echo esc_html( nfta_text( 'nfta_tagline_1' ) ); ?></span>
		<span class="tagline__line"><?php echo esc_html( nfta_text( 'nfta_tagline_2' ) ); ?></span>
	</p>
</section>


<?php get_template_part( 'template-parts/founder' ); ?>

<?php
$nfta_plans = new WP_Query( array( 'post_type' => 'nfta_course', 'posts_per_page' => 4, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
if ( $nfta_plans->have_posts() ) :
	?>
	<section class="pricing" id="pricing">
		<div class="section-head">
			<?php nfta_split_heading( __( 'Choose Your', 'nfta' ), __( 'Path', 'nfta' ) ); ?>
		</div>
		<div class="plans">
			<?php
			while ( $nfta_plans->have_posts() ) :
				$nfta_plans->the_post();
				$nfta_price = get_post_meta( get_the_ID(), '_nfta_price', true );
				?>
				<article class="plan" data-card>
					<header class="plan__head">
						<h3><?php the_title(); ?></h3>
						<?php if ( $nfta_price ) : ?>
							<p class="plan__price"><?php echo esc_html( nfta_price_label( $nfta_price ) ); ?></p>
						<?php endif; ?>
						<?php if ( $nfta_tag = get_post_meta( get_the_ID(), '_nfta_tag', true ) ) : ?>
							<p class="plan__meta"><?php echo esc_html( $nfta_tag ); ?></p>
						<?php endif; ?>
					</header>
					<a class="btn btn--outline plan__cta" href="<?php the_permalink(); ?>"><?php esc_html_e( 'View details', 'nfta' ); ?></a>
				</article>
				<?php
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</section>
	<?php
endif;
?>

<section class="cta">
	<div class="cta__inner">
		<h2 class="cta__text"><?php echo esc_html( nfta_text( 'nfta_tagline_1' ) ); ?></h2>
		<a href="<?php echo esc_url( nfta_contact_url() ); ?>" class="btn btn--solid cta__btn"><?php echo esc_html( nfta_text( 'nfta_hero_cta' ) ); ?></a>
	</div>
</section>

<section class="contact" id="contact">
	<div class="contact__grid">
		<div class="contact__intro">
			<?php nfta_split_heading( __( 'Get In', 'nfta' ), __( 'Touch', 'nfta' ) ); ?>
			<ul class="contact__methods">
				<li><span><?php esc_html_e( 'Email', 'nfta' ); ?></span><a href="mailto:<?php echo esc_attr( nfta_text( 'nfta_email' ) ); ?>"><?php echo esc_html( nfta_text( 'nfta_email' ) ); ?></a></li>
				<li><span><?php esc_html_e( 'Call / WhatsApp', 'nfta' ); ?></span><a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', nfta_text( 'nfta_phone_href' ) ) ); ?>"><?php echo esc_html( nfta_text( 'nfta_phone_display' ) ); ?></a></li>
			</ul>
		</div>
		<div class="contact__formwrap">
			<?php nfta_enquiry_form(); ?>
		</div>
	</div>
</section>

<?php get_footer(); ?>
