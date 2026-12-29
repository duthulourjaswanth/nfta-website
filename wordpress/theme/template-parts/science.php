<?php
/**
 * "Where Science Is Applied" — three parallax images and the teaching points.
 *
 * The images come from a Customizer setting holding three attachment ids,
 * so the client swaps them in the media library rather than in code.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nfta_points = nfta_lines( nfta_text( 'nfta_science_points' ) );
$nfta_slots  = array( 'a' => -40, 'b' => 30, 'c' => -25 ); // parallax offsets, as on the static site
?>
<section class="forged" id="about">
	<div class="forged__gallery">
		<?php
		$nfta_n = 0;
		foreach ( $nfta_slots as $nfta_slot => $nfta_offset ) :
			$nfta_n++;
			$nfta_img = (int) get_theme_mod( 'nfta_science_img' . $nfta_n, 0 );
			if ( ! $nfta_img ) {
				continue;
			}
			?>
			<figure class="forged__img forged__img--<?php echo esc_attr( $nfta_slot ); ?>" data-parallax="<?php echo esc_attr( $nfta_offset ); ?>">
				<?php echo wp_get_attachment_image( $nfta_img, 'nfta-card', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
			</figure>
			<?php
		endforeach;
		?>
	</div>

	<div class="forged__copy">
		<h2 class="h-section" data-reveal>
			<span><?php echo esc_html( nfta_text( 'nfta_science_pre' ) ); ?></span>
			<span class="accent"><?php echo esc_html( nfta_text( 'nfta_science_accent' ) ); ?></span>
			<span><?php echo esc_html( nfta_text( 'nfta_science_post' ) ); ?></span>
		</h2>
		<p class="lead-muted" data-reveal><?php echo esc_html( nfta_text( 'nfta_science_lead' ) ); ?></p>

		<?php if ( $nfta_points ) : ?>
			<ul class="forged__points">
				<?php
				foreach ( $nfta_points as $nfta_point ) :
					// "Bold lead. Rest of the sentence." — split on the first full stop.
					$nfta_parts = explode( '.', $nfta_point, 2 );
					?>
					<li data-reveal>
						<b><?php echo esc_html( trim( $nfta_parts[0] ) . '.' ); ?></b>
						<span><?php echo esc_html( trim( $nfta_parts[1] ?? '' ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
