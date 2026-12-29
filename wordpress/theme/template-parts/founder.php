<?php
/**
 * "Meet the Founder" — driven by the trainer ticked as founder.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nfta_founder = nfta_founder();
if ( ! $nfta_founder ) {
	return; // No trainers yet: better no section than an empty one.
}

$nfta_role   = get_post_meta( $nfta_founder->ID, '_nfta_role', true );
$nfta_creds  = get_post_meta( $nfta_founder->ID, '_nfta_credentials', true );
$nfta_bio    = get_the_excerpt( $nfta_founder );
$nfta_points = nfta_lines( nfta_text( 'nfta_founder_points' ) );
?>
<section class="founder" id="founder">
	<div class="founder__head">
		<?php nfta_split_heading( nfta_text( 'nfta_founder_pre' ), nfta_text( 'nfta_founder_accent' ) ); ?>
		<p class="lead-muted" data-reveal><?php echo esc_html( nfta_text( 'nfta_founder_lead' ) ); ?></p>
	</div>

	<div class="founder__grid">
		<figure class="founder__photo" data-tilt>
			<?php nfta_the_image( $nfta_founder->ID, 'nfta-card' ); ?>
			<figcaption>
				<strong><?php echo esc_html( get_the_title( $nfta_founder ) ); ?></strong>
				<?php if ( $nfta_role ) : ?>
					<span><?php echo esc_html( $nfta_role ); ?></span>
				<?php endif; ?>
				<?php if ( $nfta_creds ) : ?>
					<em><?php echo esc_html( $nfta_creds ); ?></em>
				<?php endif; ?>
			</figcaption>
		</figure>

		<div class="founder__side">
			<?php if ( $nfta_bio ) : ?>
				<p class="founder__bio" data-reveal><?php echo esc_html( $nfta_bio ); ?></p>
			<?php endif; ?>

			<?php if ( $nfta_points ) : ?>
				<ol class="whatlist">
					<?php foreach ( $nfta_points as $nfta_i => $nfta_point ) : ?>
						<li data-reveal>
							<i>/<?php echo esc_html( str_pad( (string) ( $nfta_i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></i>
							<span><?php echo esc_html( $nfta_point ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>

			<a href="<?php echo esc_url( nfta_contact_url() ); ?>" class="btn btn--solid">
				<?php echo esc_html( nfta_text( 'nfta_founder_cta' ) ); ?>
			</a>
		</div>
	</div>
</section>
