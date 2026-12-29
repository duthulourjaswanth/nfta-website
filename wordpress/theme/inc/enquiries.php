<?php
/**
 * Contact enquiries.
 *
 * The static site handed the form straight to WhatsApp, so a lead only
 * existed if the visitor actually pressed send there. Here the enquiry is
 * stored first and WhatsApp opens second — the lead survives either way.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'nfta_register_enquiry_type' );
/**
 * Private post type holding submitted enquiries.
 */
function nfta_register_enquiry_type() {
	register_post_type(
		'nfta_enquiry',
		array(
			'labels'          => array(
				'name'          => __( 'Enquiries', 'nfta' ),
				'singular_name' => __( 'Enquiry', 'nfta' ),
				'not_found'     => __( 'No enquiries yet.', 'nfta' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'menu_position'   => 23,
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ), // Only the form creates these.
			'map_meta_cap'    => true,
			'supports'        => array( 'title' ),
			'has_archive'     => false,
			'rewrite'         => false,
			'exclude_from_search' => true,
		)
	);
}

add_action( 'admin_init', 'nfta_enquiry_columns_setup' );
/**
 * Show the useful fields in the Enquiries list.
 */
function nfta_enquiry_columns_setup() {
	add_filter(
		'manage_nfta_enquiry_posts_columns',
		function ( $cols ) {
			return array(
				'cb'       => $cols['cb'] ?? '',
				'title'    => __( 'Name', 'nfta' ),
				'contact'  => __( 'Contact', 'nfta' ),
				'course'   => __( 'Course', 'nfta' ),
				'message'  => __( 'Message', 'nfta' ),
				'date'     => __( 'Received', 'nfta' ),
			);
		}
	);

	add_action(
		'manage_nfta_enquiry_posts_custom_column',
		function ( $col, $post_id ) {
			if ( 'contact' === $col ) {
				$phone = get_post_meta( $post_id, '_nfta_phone', true );
				$email = get_post_meta( $post_id, '_nfta_email', true );
				if ( $phone ) {
					echo '<a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a><br>';
				}
				if ( $email ) {
					echo '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
				}
			} elseif ( 'course' === $col ) {
				echo esc_html( get_post_meta( $post_id, '_nfta_course', true ) );
			} elseif ( 'message' === $col ) {
				echo esc_html( wp_trim_words( get_post_meta( $post_id, '_nfta_message', true ), 18 ) );
			}
		},
		10,
		2
	);
}

add_action( 'admin_post_nopriv_nfta_enquiry', 'nfta_handle_enquiry' );
add_action( 'admin_post_nfta_enquiry', 'nfta_handle_enquiry' );
/**
 * Store a submitted enquiry, then hand the visitor to WhatsApp.
 */
function nfta_handle_enquiry() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	if ( ! isset( $_POST['nfta_enquiry_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nfta_enquiry_nonce'] ) ), 'nfta_enquiry' ) ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'error', $back ) );
		exit;
	}

	// Honeypot: a real person never fills a field they cannot see.
	if ( ! empty( $_POST['nfta_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'sent', $back ) ); // Lie to the bot.
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$course  = sanitize_text_field( wp_unslash( $_POST['course'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

	if ( '' === $name || '' === $phone ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'error', $back ) );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'nfta_enquiry',
			'post_status' => 'publish',
			'post_title'  => $name,
		),
		true
	);

	if ( ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_nfta_phone', $phone );
		update_post_meta( $post_id, '_nfta_email', $email );
		update_post_meta( $post_id, '_nfta_course', $course );
		update_post_meta( $post_id, '_nfta_message', $message );

		// Notify the academy. On a host with no mail configured this simply
		// returns false; the enquiry is already saved, so nothing is lost.
		wp_mail(
			get_theme_mod( 'nfta_email', get_option( 'admin_email' ) ),
			/* translators: %s: enquirer name. */
			sprintf( __( 'New enquiry from %s', 'nfta' ), $name ),
			implode(
				"\n",
				array(
					__( 'Name: ', 'nfta' ) . $name,
					__( 'Phone: ', 'nfta' ) . $phone,
					__( 'Email: ', 'nfta' ) . $email,
					__( 'Course: ', 'nfta' ) . $course,
					'',
					$message,
				)
			)
		);
	}

	// Hand off to WhatsApp with the enquiry prefilled, as the old site did.
	$whatsapp = preg_replace( '/\D/', '', get_theme_mod( 'nfta_whatsapp', '919008343579' ) );
	if ( $whatsapp ) {
		$text = sprintf(
			/* translators: 1: name, 2: phone, 3: email, 4: course, 5: message. */
			__( "Hi NFTA, I'd like to enquire.\n\nName: %1\$s\nPhone: %2\$s\nEmail: %3\$s\nCourse: %4\$s\n\n%5\$s", 'nfta' ),
			$name,
			$phone,
			$email,
			$course,
			$message
		);
		wp_redirect( 'https://wa.me/' . $whatsapp . '?text=' . rawurlencode( $text ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- deliberate off-site hand-off.
		exit;
	}

	wp_safe_redirect( add_query_arg( 'enquiry', 'sent', $back ) );
	exit;
}

/**
 * The enquiry form.
 *
 * @param string $heading_plain  Heading, plain part.
 * @param string $heading_accent Heading, accent word.
 */
function nfta_enquiry_form( $heading_plain = '', $heading_accent = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag.
	$status = isset( $_GET['enquiry'] ) ? sanitize_key( wp_unslash( $_GET['enquiry'] ) ) : '';
	?>
	<?php if ( $heading_plain ) : ?>
		<?php nfta_split_heading( $heading_plain, $heading_accent ); ?>
	<?php endif; ?>

	<?php if ( 'sent' === $status ) : ?>
		<div class="verify__result is-valid" role="status">
			<h2 class="verify__title"><?php esc_html_e( 'Enquiry received', 'nfta' ); ?></h2>
			<p class="verify__note"><?php esc_html_e( 'Thank you — we will be in touch shortly.', 'nfta' ); ?></p>
		</div>
	<?php elseif ( 'error' === $status ) : ?>
		<div class="verify__result is-invalid" role="alert">
			<h2 class="verify__title"><?php esc_html_e( 'That did not go through', 'nfta' ); ?></h2>
			<p class="verify__note"><?php esc_html_e( 'Please check your name and phone number and try again.', 'nfta' ); ?></p>
		</div>
	<?php endif; ?>

	<form class="contact__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'nfta_enquiry', 'nfta_enquiry_nonce' ); ?>
		<input type="hidden" name="action" value="nfta_enquiry" />

		<?php /* Honeypot: hidden from people, irresistible to bots. */ ?>
		<div aria-hidden="true" style="position:absolute;left:-9999px" >
			<label for="nfta-website"><?php esc_html_e( 'Leave this empty', 'nfta' ); ?></label>
			<input type="text" id="nfta-website" name="nfta_website" tabindex="-1" autocomplete="off" />
		</div>

		<div class="field">
			<label for="c-name"><?php esc_html_e( 'Name', 'nfta' ); ?></label>
			<input id="c-name" name="name" type="text" placeholder="<?php esc_attr_e( 'Your full name', 'nfta' ); ?>" required />
		</div>
		<div class="field-row">
			<div class="field">
				<label for="c-phone"><?php esc_html_e( 'Phone', 'nfta' ); ?></label>
				<input id="c-phone" name="phone" type="tel" placeholder="<?php esc_attr_e( 'WhatsApp number', 'nfta' ); ?>" required />
			</div>
			<div class="field">
				<label for="c-email"><?php esc_html_e( 'Email', 'nfta' ); ?></label>
				<input id="c-email" name="email" type="email" placeholder="<?php esc_attr_e( 'you@example.com', 'nfta' ); ?>" />
			</div>
		</div>
		<div class="field">
			<label for="c-course"><?php esc_html_e( 'Course', 'nfta' ); ?></label>
			<select id="c-course" name="course">
				<option value=""><?php esc_html_e( 'Not sure — need guidance', 'nfta' ); ?></option>
				<?php
				foreach ( get_posts( array( 'post_type' => 'nfta_course', 'numberposts' => 20, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $nfta_c ) {
					echo '<option value="' . esc_attr( $nfta_c->post_title ) . '">' . esc_html( $nfta_c->post_title ) . '</option>';
				}
				?>
			</select>
		</div>
		<div class="field">
			<label for="c-message"><?php esc_html_e( 'Message', 'nfta' ); ?></label>
			<textarea id="c-message" name="message" rows="4" placeholder="<?php esc_attr_e( 'Anything you would like us to know', 'nfta' ); ?>"></textarea>
		</div>
		<button class="btn btn--solid" type="submit"><?php esc_html_e( 'Send Enquiry', 'nfta' ); ?></button>
		<p class="contact__note"><?php esc_html_e( 'Sending opens WhatsApp with your details filled in. We keep a copy either way.', 'nfta' ); ?></p>
	</form>
	<?php
}
