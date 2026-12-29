<?php
/**
 * Custom post types.
 *
 * The static site hardcoded courses and trainers in content-schema.js, which
 * meant adding one was a code edit. As post types the client adds, reorders
 * and retires them from the normal WordPress screens.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'nfta_register_post_types' );
/**
 * Courses and trainers.
 */
function nfta_register_post_types() {
	register_post_type(
		'nfta_course',
		array(
			'labels'        => array(
				'name'               => __( 'Courses', 'nfta' ),
				'singular_name'      => __( 'Course', 'nfta' ),
				'add_new_item'       => __( 'Add Course', 'nfta' ),
				'edit_item'          => __( 'Edit Course', 'nfta' ),
				'not_found'          => __( 'No courses yet.', 'nfta' ),
			),
			'public'        => true,
			'menu_icon'     => 'dashicons-welcome-learn-more',
			'menu_position' => 20,
			'has_archive'   => 'courses',
			'rewrite'       => array( 'slug' => 'courses', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest'  => true,
		)
	);

	register_post_type(
		'nfta_trainer',
		array(
			'labels'        => array(
				'name'          => __( 'Trainers', 'nfta' ),
				'singular_name' => __( 'Trainer', 'nfta' ),
				'add_new_item'  => __( 'Add Trainer', 'nfta' ),
				'edit_item'     => __( 'Edit Trainer', 'nfta' ),
				'not_found'     => __( 'No trainers yet.', 'nfta' ),
			),
			'public'        => true,
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 21,
			'has_archive'   => 'trainers',
			'rewrite'       => array( 'slug' => 'trainers', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'show_in_rest'  => true,
		)
	);
}

/* ---------------------------------------------------------------------
   Course details — price, duration, FAQ
   --------------------------------------------------------------------- */

/**
 * The editable fields on a course, as id => label.
 *
 * @return array<string,string>
 */
function nfta_course_fields() {
	return array(
		'price'    => __( 'Price (e.g. ₹30,000)', 'nfta' ),
		'tag'      => __( 'Tag line (e.g. 12-week course · International standard)', 'nfta' ),
		'duration' => __( 'Duration note (e.g. 12 weeks · online / offline / hybrid)', 'nfta' ),
		'cta'      => __( 'Enrol button link', 'nfta' ),
	);
}

add_action( 'add_meta_boxes', 'nfta_course_meta_boxes' );
/**
 * Register the course detail panel.
 */
function nfta_course_meta_boxes() {
	add_meta_box( 'nfta-course-details', __( 'Course details', 'nfta' ), 'nfta_course_box', 'nfta_course', 'normal', 'high' );
	add_meta_box( 'nfta-course-faq', __( 'Frequently asked questions', 'nfta' ), 'nfta_course_faq_box', 'nfta_course', 'normal', 'default' );
}

/**
 * Course detail fields.
 *
 * @param WP_Post $post Course.
 */
function nfta_course_box( $post ) {
	wp_nonce_field( 'nfta_course_save', 'nfta_course_nonce' );
	echo '<div style="display:grid;gap:12px">';
	foreach ( nfta_course_fields() as $key => $label ) {
		$value = get_post_meta( $post->ID, '_nfta_' . $key, true );
		printf(
			'<label style="display:block"><strong style="display:block;margin-bottom:4px">%1$s</strong>
			 <input type="text" name="nfta_%2$s" value="%3$s" class="widefat" /></label>',
			esc_html( $label ),
			esc_attr( $key ),
			esc_attr( $value )
		);
	}
	echo '</div>';
}

/**
 * FAQ rows, stored as one meta array.
 *
 * A plain textarea with "Q :: A" per line beats a JS repeater here: it is
 * obvious how to use, survives copy-paste from a document, and has no
 * dependency that can break on a WordPress update.
 *
 * @param WP_Post $post Course.
 */
function nfta_course_faq_box( $post ) {
	$faqs = get_post_meta( $post->ID, '_nfta_faqs', true );
	$text = '';
	if ( is_array( $faqs ) ) {
		foreach ( $faqs as $faq ) {
			$text .= $faq['q'] . ' :: ' . $faq['a'] . "\n";
		}
	}
	echo '<p>' . esc_html__( 'One per line, question and answer separated by two colons:', 'nfta' ) . '</p>';
	printf(
		'<textarea name="nfta_faqs" rows="8" class="widefat" placeholder="%1$s">%2$s</textarea>',
		esc_attr__( 'Is this recognised for gym employment? :: NFTA certification is built and taught under…', 'nfta' ),
		esc_textarea( trim( $text ) )
	);
}

add_action( 'save_post_nfta_course', 'nfta_save_course', 10, 2 );
/**
 * Persist the course panels.
 *
 * @param int     $post_id Course id.
 * @param WP_Post $post    Course.
 */
function nfta_save_course( $post_id, $post ) {
	if ( ! isset( $_POST['nfta_course_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nfta_course_nonce'] ) ), 'nfta_course_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( array_keys( nfta_course_fields() ) as $key ) {
		$raw = isset( $_POST[ 'nfta_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'nfta_' . $key ] ) ) : '';
		update_post_meta( $post_id, '_nfta_' . $key, $raw );
	}

	$faqs = array();
	if ( isset( $_POST['nfta_faqs'] ) ) {
		$lines = preg_split( '/\r\n|\r|\n/', wp_unslash( $_POST['nfta_faqs'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- split then sanitised per part below.
		foreach ( $lines as $line ) {
			if ( ! str_contains( $line, '::' ) ) {
				continue;
			}
			list( $q, $a ) = array_map( 'trim', explode( '::', $line, 2 ) );
			if ( '' === $q || '' === $a ) {
				continue;
			}
			$faqs[] = array(
				'q' => sanitize_text_field( $q ),
				'a' => wp_kses_post( $a ),
			);
		}
	}
	update_post_meta( $post_id, '_nfta_faqs', $faqs );
}

/* ---------------------------------------------------------------------
   Trainer details — role, credentials, and which one leads the home page
   --------------------------------------------------------------------- */

add_action( 'add_meta_boxes', 'nfta_trainer_meta_boxes' );
/**
 * Register the trainer detail panel.
 */
function nfta_trainer_meta_boxes() {
	add_meta_box( 'nfta-trainer-details', __( 'Trainer details', 'nfta' ), 'nfta_trainer_box', 'nfta_trainer', 'normal', 'high' );
}

/**
 * Trainer fields.
 *
 * @param WP_Post $post Trainer.
 */
function nfta_trainer_box( $post ) {
	wp_nonce_field( 'nfta_trainer_save', 'nfta_trainer_nonce' );
	$role    = get_post_meta( $post->ID, '_nfta_role', true );
	$creds   = get_post_meta( $post->ID, '_nfta_credentials', true );
	$founder = get_post_meta( $post->ID, '_nfta_is_founder', true );
	?>
	<p>
		<label><strong style="display:block;margin-bottom:4px"><?php esc_html_e( 'Role', 'nfta' ); ?></strong>
			<input type="text" name="nfta_role" class="widefat" value="<?php echo esc_attr( $role ); ?>"
				placeholder="<?php esc_attr_e( 'Founder & Chief Training Officer', 'nfta' ); ?>" /></label>
	</p>
	<p>
		<label><strong style="display:block;margin-bottom:4px"><?php esc_html_e( 'Credentials', 'nfta' ); ?></strong>
			<input type="text" name="nfta_credentials" class="widefat" value="<?php echo esc_attr( $creds ); ?>"
				placeholder="<?php esc_attr_e( 'ACE-PT · CHFT · CSN · PY-T', 'nfta' ); ?>" /></label>
	</p>
	<p>
		<label><input type="checkbox" name="nfta_is_founder" value="1" <?php checked( $founder, '1' ); ?> />
			<?php esc_html_e( 'Feature this trainer in the "Meet the Founder" section on the home page', 'nfta' ); ?></label>
	</p>
	<p class="description">
		<?php esc_html_e( 'The excerpt is used as the short bio in that section. If more than one trainer is ticked, the most recently updated one wins.', 'nfta' ); ?>
	</p>
	<?php
}

add_action( 'save_post_nfta_trainer', 'nfta_save_trainer', 10, 2 );
/**
 * Persist trainer fields.
 *
 * @param int     $post_id Trainer id.
 * @param WP_Post $post    Trainer.
 */
function nfta_save_trainer( $post_id, $post ) {
	if ( ! isset( $_POST['nfta_trainer_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nfta_trainer_nonce'] ) ), 'nfta_trainer_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, '_nfta_role', sanitize_text_field( wp_unslash( $_POST['nfta_role'] ?? '' ) ) );
	update_post_meta( $post_id, '_nfta_credentials', sanitize_text_field( wp_unslash( $_POST['nfta_credentials'] ?? '' ) ) );
	update_post_meta( $post_id, '_nfta_is_founder', empty( $_POST['nfta_is_founder'] ) ? '' : '1' );
}

/**
 * The trainer shown in the home page's founder section.
 *
 * Falls back to the first trainer, so the section still renders if nobody
 * has ticked the box yet — an empty "Meet the Founder" looks broken.
 *
 * @return WP_Post|null
 */
function nfta_founder() {
	$flagged = get_posts(
		array(
			'post_type'      => 'nfta_trainer',
			'posts_per_page' => 1,
			'meta_key'       => '_nfta_is_founder', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => '1',                // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'modified',
			'order'          => 'DESC',
		)
	);
	if ( $flagged ) {
		return $flagged[0];
	}

	$any = get_posts( array( 'post_type' => 'nfta_trainer', 'posts_per_page' => 1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	return $any ? $any[0] : null;
}

/**
 * Split a textarea setting into trimmed, non-empty lines.
 *
 * Used for the marquee items and the founder's numbered points — a plain
 * one-per-line textarea rather than a repeater, so there is no plugin to
 * depend on and the client can paste from a document.
 *
 * @param string $value Raw textarea value.
 * @return string[]
 */
function nfta_lines( $value ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $value );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}
