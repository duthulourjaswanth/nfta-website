<?php
/**
 * Site footer.
 *
 * Contact details, social links and the taglines are Customizer settings
 * (Appearance > Customize > NFTA), so the client edits them in one place
 * instead of in four templates.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nfta_email = nfta_text( 'nfta_email' );
$nfta_phone = nfta_text( 'nfta_phone_display' );
$nfta_tel   = preg_replace( '/[^0-9+]/', '', nfta_text( 'nfta_phone_href' ) );
$nfta_fb    = nfta_text( 'nfta_facebook' );
$nfta_ig    = nfta_text( 'nfta_instagram' );
?>
</main><?php // opened in header.php ?>

<footer class="footer">
	<div class="footer__cols">
		<div class="footer__brand">
			<div class="nav__brand">
				<svg class="nav__mark" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">
					<path d="M2 9h2v6H2zM20 9h2v6h-2zM5 7h2v10H5zM17 7h2v10h-2zM8 11h8v2H8z" fill="currentColor"/>
				</svg>
				<span class="nav__name"><?php bloginfo( 'name' ); ?></span>
			</div>
			<p><?php echo esc_html( nfta_text( 'nfta_footer_tagline' ) ); ?></p>
		</div>

		<nav class="footer__nav" aria-label="<?php esc_attr_e( 'Explore', 'nfta' ); ?>">
			<h3><?php esc_html_e( 'Explore', 'nfta' ); ?></h3>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'explore',
					'container'      => false,
					'items_wrap'     => '%3$s',
					'depth'          => 1,
					'walker'         => new NFTA_Nav_Walker(),
					'fallback_cb'    => 'nfta_explore_fallback',
				)
			);
			?>
		</nav>

		<nav class="footer__nav" aria-label="<?php esc_attr_e( 'Follow', 'nfta' ); ?>">
			<h3><?php esc_html_e( 'Follow', 'nfta' ); ?></h3>
			<?php if ( $nfta_fb ) : ?>
				<a href="<?php echo esc_url( $nfta_fb ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Facebook', 'nfta' ); ?></a>
			<?php endif; ?>
			<?php if ( $nfta_ig ) : ?>
				<a href="<?php echo esc_url( $nfta_ig ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Instagram', 'nfta' ); ?></a>
			<?php endif; ?>
		</nav>

		<div class="footer__nav">
			<h3><?php esc_html_e( 'Reach us', 'nfta' ); ?></h3>
			<?php if ( $nfta_email ) : ?>
				<a href="mailto:<?php echo esc_attr( $nfta_email ); ?>"><?php echo esc_html( $nfta_email ); ?></a>
			<?php endif; ?>
			<?php if ( $nfta_phone ) : ?>
				<a href="tel:<?php echo esc_attr( $nfta_tel ); ?>"><?php echo esc_html( $nfta_phone ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<div class="footer__wordmark" aria-hidden="true"><?php bloginfo( 'name' ); ?></div>

	<div class="footer__base">
		<p>
			<?php
			printf(
				/* translators: %1$s: year, %2$s: site name. */
				esc_html__( '© %1$s %2$s — Nutrition and Fitness Trainers Alliance.', 'nfta' ),
				esc_html( gmdate( 'Y' ) ),
				esc_html( get_bloginfo( 'name' ) )
			);
			?>
		</p>
		<nav class="footer__legal" aria-label="<?php esc_attr_e( 'Legal', 'nfta' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'legal',
					'container'      => false,
					'items_wrap'     => '%3$s',
					'depth'          => 1,
					'walker'         => new NFTA_Nav_Walker(),
					'fallback_cb'    => '__return_empty_string',
				)
			);
			?>
		</nav>
		<p><?php echo esc_html( nfta_text( 'nfta_footer_tagline2' ) ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
