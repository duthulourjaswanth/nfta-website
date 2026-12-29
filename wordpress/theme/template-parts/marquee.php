<?php
/**
 * Scrolling marquee band.
 *
 * The CSS animation needs two identical groups back to back to loop
 * seamlessly; the second is aria-hidden so the text is not read twice.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nfta_items = nfta_lines( nfta_text( 'nfta_marquee_items' ) );
if ( ! $nfta_items ) {
	return;
}
?>
<section class="marquee" aria-label="<?php esc_attr_e( 'At a glance', 'nfta' ); ?>">
	<div class="marquee__track">
		<?php for ( $nfta_g = 0; $nfta_g < 2; $nfta_g++ ) : ?>
			<div class="marquee__group"<?php echo $nfta_g ? ' aria-hidden="true"' : ''; ?>>
				<?php foreach ( $nfta_items as $nfta_item ) : ?>
					<span><span><?php echo esc_html( $nfta_item ); ?></span><b>&#10022;</b></span>
				<?php endforeach; ?>
			</div>
		<?php endfor; ?>
	</div>
</section>
