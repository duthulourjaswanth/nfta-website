<?php
/**
 * Certificate verification.
 *
 * On the static site this needed Firestore and a get-not-list rule to stop
 * anyone downloading the student roll. WordPress has a real database, so the
 * same guarantee comes for free: the public path only ever runs a single
 * lookup by exact number, and nothing public can list the table.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NFTA_CERT_DB_VERSION', '1' );

/**
 * Table name.
 *
 * @return string
 */
function nfta_cert_table() {
	global $wpdb;
	return $wpdb->prefix . 'nfta_certificates';
}

add_action( 'after_switch_theme', 'nfta_cert_install' );
add_action( 'init', 'nfta_cert_maybe_install' );
/**
 * Create the table on first run, and after a version bump.
 */
function nfta_cert_maybe_install() {
	if ( get_option( 'nfta_cert_db_version' ) !== NFTA_CERT_DB_VERSION ) {
		nfta_cert_install();
	}
}

/**
 * Create or update the certificates table.
 */
function nfta_cert_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = nfta_cert_table();
	$collate = $wpdb->get_charset_collate();

	// `number` is the primary key, so a repeat issue updates rather than
	// duplicating — the same property the Firestore document id gave us.
	dbDelta(
		"CREATE TABLE {$table} (
			number varchar(64) NOT NULL,
			name varchar(200) NOT NULL DEFAULT '',
			course varchar(200) NOT NULL DEFAULT '',
			issued date DEFAULT NULL,
			expires date DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'valid',
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (number),
			KEY status (status)
		) {$collate};"
	);

	update_option( 'nfta_cert_db_version', NFTA_CERT_DB_VERSION );
}

/* ---------------------------------------------------------------------
   Numbers
   --------------------------------------------------------------------- */

/** Characters that never get misread off a printed certificate. */
const NFTA_CERT_ALPHABET = 'ACDEFGHJKMNPQRTUVWXY3469';

/**
 * Strip everything a human might add: case, spaces, dashes.
 *
 * @param string $input Raw input.
 * @return string
 */
function nfta_cert_normalise( $input ) {
	return preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) $input ) );
}

/**
 * Random check code, so sequential numbers can't be walked to harvest names.
 *
 * @param int $length Characters.
 * @return string
 */
function nfta_cert_check_code( $length = 5 ) {
	$alphabet = NFTA_CERT_ALPHABET;
	$n        = strlen( $alphabet );
	$out      = '';
	for ( $i = 0; $i < $length; $i++ ) {
		$out .= $alphabet[ random_int( 0, $n - 1 ) ]; // Cryptographically secure, and unbiased.
	}
	return $out;
}

/**
 * Does this number already end in a check code?
 *
 * @param string $number Number.
 * @param int    $length Code length.
 * @return bool
 */
function nfta_cert_has_check_code( $number, $length = 5 ) {
	$id = nfta_cert_normalise( $number );
	if ( strlen( $id ) < $length + 1 ) {
		return false;
	}
	return strspn( substr( $id, -$length ), NFTA_CERT_ALPHABET ) === $length;
}

/**
 * Display form: re-insert the dash the database can't keep.
 *
 * @param string $number Number.
 * @param int    $length Code length.
 * @return string
 */
function nfta_cert_format( $number, $length = 5 ) {
	$id = nfta_cert_normalise( $number );
	return nfta_cert_has_check_code( $id, $length )
		? substr( $id, 0, -$length ) . '-' . substr( $id, -$length )
		: $id;
}

/* ---------------------------------------------------------------------
   Lookup
   --------------------------------------------------------------------- */

/**
 * Verify one certificate.
 *
 * Returns a fixed, minimal shape rather than the row, so adding an internal
 * column later can never publish it.
 *
 * @param string $number Certificate number as typed.
 * @return array{state:string,record:array<string,string>|null}
 */
function nfta_cert_verify( $number ) {
	global $wpdb;

	$id = nfta_cert_normalise( $number );
	if ( '' === $id ) {
		return array( 'state' => 'notfound', 'record' => null );
	}

	$table = nfta_cert_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, single prepared lookup.
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT number, name, course, issued, expires, status FROM {$table} WHERE number = %s", $id ), ARRAY_A );

	if ( ! $row ) {
		return array( 'state' => 'notfound', 'record' => null );
	}

	$record = array(
		'number'  => nfta_cert_format( $row['number'] ),
		'name'    => (string) $row['name'],
		'course'  => (string) $row['course'],
		'issued'  => (string) $row['issued'],
		'expires' => (string) $row['expires'],
	);

	if ( 'revoked' === $row['status'] ) {
		return array( 'state' => 'revoked', 'record' => $record );
	}
	if ( $record['expires'] && $record['expires'] < current_time( 'Y-m-d' ) ) {
		return array( 'state' => 'expired', 'record' => $record );
	}
	return array( 'state' => 'valid', 'record' => $record );
}

/**
 * Insert or update a certificate. Admin only — callers must check caps.
 *
 * @param array<string,string> $data Certificate.
 * @return string|WP_Error The stored number.
 */
function nfta_cert_save( $data ) {
	global $wpdb;

	$id = nfta_cert_normalise( $data['number'] ?? '' );
	if ( '' === $id ) {
		return new WP_Error( 'nfta_cert_number', __( 'A certificate number is required.', 'nfta' ) );
	}
	if ( '' === trim( (string) ( $data['name'] ?? '' ) ) ) {
		return new WP_Error( 'nfta_cert_name', __( 'A student name is required.', 'nfta' ) );
	}

	$row = array(
		'number'  => $id,
		'name'    => sanitize_text_field( $data['name'] ),
		'course'  => sanitize_text_field( $data['course'] ?? '' ),
		'issued'  => nfta_cert_date( $data['issued'] ?? '' ),
		'expires' => nfta_cert_date( $data['expires'] ?? '' ),
		'status'  => ( 'revoked' === ( $data['status'] ?? '' ) ) ? 'revoked' : 'valid',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table upsert.
	$wpdb->replace( nfta_cert_table(), $row, array( '%s', '%s', '%s', '%s', '%s', '%s' ) );

	return $id;
}

/**
 * Normalise a date to YYYY-MM-DD, or null when blank/unparseable.
 *
 * @param string $value Input.
 * @return string|null
 */
function nfta_cert_date( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}
	$ts = strtotime( $value );
	return $ts ? gmdate( 'Y-m-d', $ts ) : null;
}

/* ---------------------------------------------------------------------
   Public shortcode:  [nfta_verify]
   --------------------------------------------------------------------- */

add_shortcode( 'nfta_verify', 'nfta_cert_shortcode' );
/**
 * The verification form and its result.
 *
 * Plain GET form — it works without JavaScript, the result is linkable and
 * a QR code on the printed certificate can point straight at ?cert=NUMBER.
 *
 * @return string
 */
function nfta_cert_shortcode() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only lookup, no state change.
	$typed = isset( $_GET['cert'] ) ? sanitize_text_field( wp_unslash( $_GET['cert'] ) ) : '';

	ob_start();
	?>
	<div class="verify">
		<form class="verify__form" method="get" action="<?php echo esc_url( get_permalink() ); ?>">
			<label class="verify__label" for="cert-number"><?php esc_html_e( 'Certificate number', 'nfta' ); ?></label>
			<div class="verify__row">
				<input class="verify__input" id="cert-number" name="cert" type="text"
					value="<?php echo esc_attr( $typed ); ?>" autocomplete="off" spellcheck="false"
					placeholder="<?php esc_attr_e( 'e.g. CPT0706248A01-XDJGN', 'nfta' ); ?>" required />
				<button class="btn btn--solid" type="submit"><?php esc_html_e( 'Verify', 'nfta' ); ?></button>
			</div>
			<p class="verify__hint"><?php esc_html_e( 'Spaces, dashes and lower case are fine.', 'nfta' ); ?></p>
		</form>

		<?php if ( '' !== $typed ) : ?>
			<?php
			$result = nfta_cert_verify( $typed );
			$views  = array(
				'valid'    => array( 'is-valid', __( 'Certificate verified', 'nfta' ), __( 'NFTA issued this certificate.', 'nfta' ) ),
				'expired'  => array( 'is-warn', __( 'Certificate expired', 'nfta' ), __( 'NFTA issued this certificate, but its validity period has passed.', 'nfta' ) ),
				'revoked'  => array( 'is-invalid', __( 'Certificate withdrawn', 'nfta' ), __( 'NFTA has withdrawn this certificate. Please contact us before relying on it.', 'nfta' ) ),
				'notfound' => array( 'is-invalid', __( 'No match found', 'nfta' ), __( 'No NFTA certificate carries this number. Check the number and try again, or contact us.', 'nfta' ) ),
			);
			list( $class, $title, $note ) = $views[ $result['state'] ] ?? $views['notfound'];
			?>
			<div class="verify__result <?php echo esc_attr( $class ); ?>" role="status" aria-live="polite">
				<h2 class="verify__title"><?php echo esc_html( $title ); ?></h2>
				<p class="verify__note"><?php echo esc_html( $note ); ?></p>
				<?php if ( $result['record'] ) : ?>
					<dl class="verify__facts">
						<?php
						$facts = array(
							__( 'Name', 'nfta' )               => $result['record']['name'],
							__( 'Course', 'nfta' )             => $result['record']['course'],
							__( 'Certificate number', 'nfta' ) => $result['record']['number'],
							__( 'Issued', 'nfta' )             => nfta_cert_pretty_date( $result['record']['issued'] ),
							__( 'Valid until', 'nfta' )        => nfta_cert_pretty_date( $result['record']['expires'] ),
						);
						foreach ( $facts as $label => $value ) :
							?>
							<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ? $value : '—' ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Human-readable date.
 *
 * @param string $iso YYYY-MM-DD.
 * @return string
 */
function nfta_cert_pretty_date( $iso ) {
	if ( ! $iso ) {
		return '';
	}
	$ts = strtotime( $iso );
	return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : $iso;
}

/* ---------------------------------------------------------------------
   Admin screen
   --------------------------------------------------------------------- */

add_action( 'admin_menu', 'nfta_cert_menu' );
/**
 * Top-level Certificates menu.
 */
function nfta_cert_menu() {
	add_menu_page(
		__( 'Certificates', 'nfta' ),
		__( 'Certificates', 'nfta' ),
		'edit_pages',
		'nfta-certificates',
		'nfta_cert_admin_page',
		'dashicons-awards',
		22
	);
}

/**
 * Handle a form post, then render the screen.
 */
function nfta_cert_admin_page() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage certificates.', 'nfta' ) );
	}

	$notice = nfta_cert_handle_post();
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
	$edit   = isset( $_GET['edit'] ) ? nfta_cert_normalise( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
	$row    = $edit ? nfta_cert_get( $edit ) : null;
	$rows   = nfta_cert_all( $search );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Certificates', 'nfta' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Anyone can check a number on the Verify page. They can only look one up at a time — this list is never public.', 'nfta' ); ?>
		</p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
		<?php endif; ?>

		<h2><?php echo $row ? esc_html__( 'Edit certificate', 'nfta' ) : esc_html__( 'Issue a certificate', 'nfta' ); ?></h2>
		<form method="post">
			<?php wp_nonce_field( 'nfta_cert_save', 'nfta_cert_nonce' ); ?>
			<input type="hidden" name="nfta_cert_action" value="save" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cert-number"><?php esc_html_e( 'Certificate number', 'nfta' ); ?></label></th>
					<td>
						<input name="number" id="cert-number" type="text" class="regular-text" required
							value="<?php echo esc_attr( $row ? nfta_cert_format( $row['number'] ) : '' ); ?>"
							<?php echo $row ? 'readonly' : ''; ?> />
						<?php if ( ! $row ) : ?>
							<button type="button" class="button" id="cert-code"><?php esc_html_e( 'Add check code', 'nfta' ); ?></button>
							<p class="description">
								<?php esc_html_e( 'Five random characters, so nobody can guess a number by counting up from another one. Print the number exactly as it appears here, dash included.', 'nfta' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cert-name"><?php esc_html_e( 'Student name', 'nfta' ); ?></label></th>
					<td><input name="name" id="cert-name" type="text" class="regular-text" required value="<?php echo esc_attr( $row['name'] ?? '' ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cert-course"><?php esc_html_e( 'Course', 'nfta' ); ?></label></th>
					<td><input name="course" id="cert-course" type="text" class="regular-text" value="<?php echo esc_attr( $row['course'] ?? '' ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cert-issued"><?php esc_html_e( 'Issued', 'nfta' ); ?></label></th>
					<td><input name="issued" id="cert-issued" type="date" value="<?php echo esc_attr( $row['issued'] ?? '' ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cert-expires"><?php esc_html_e( 'Valid until', 'nfta' ); ?></label></th>
					<td><input name="expires" id="cert-expires" type="date" value="<?php echo esc_attr( $row['expires'] ?? '' ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cert-status"><?php esc_html_e( 'Status', 'nfta' ); ?></label></th>
					<td>
						<select name="status" id="cert-status">
							<option value="valid" <?php selected( ( $row['status'] ?? 'valid' ), 'valid' ); ?>><?php esc_html_e( 'Valid', 'nfta' ); ?></option>
							<option value="revoked" <?php selected( ( $row['status'] ?? '' ), 'revoked' ); ?>><?php esc_html_e( 'Revoked', 'nfta' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
			<?php submit_button( $row ? __( 'Update certificate', 'nfta' ) : __( 'Issue certificate', 'nfta' ) ); ?>
			<?php if ( $row ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nfta-certificates' ) ); ?>"><?php esc_html_e( 'Cancel', 'nfta' ); ?></a>
			<?php endif; ?>
		</form>

		<hr />

		<h2><?php esc_html_e( 'Import from CSV', 'nfta' ); ?></h2>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'nfta_cert_import', 'nfta_cert_import_nonce' ); ?>
			<input type="hidden" name="nfta_cert_action" value="import" />
			<p class="description">
				<?php esc_html_e( 'One per line: number, name, course, issued (YYYY-MM-DD), valid until. A header row is skipped.', 'nfta' ); ?>
			</p>
			<p><input type="file" name="csv" accept=".csv,text/csv" required /></p>
			<?php submit_button( __( 'Import', 'nfta' ), 'secondary' ); ?>
		</form>

		<hr />

		<h2><?php esc_html_e( 'Issued certificates', 'nfta' ); ?> <span class="count">(<?php echo count( $rows ); ?>)</span></h2>
		<form method="get">
			<input type="hidden" name="page" value="nfta-certificates" />
			<p class="search-box">
				<label class="screen-reader-text" for="cert-search"><?php esc_html_e( 'Search certificates', 'nfta' ); ?></label>
				<input type="search" id="cert-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Number, name or course', 'nfta' ); ?>" />
				<?php submit_button( __( 'Search', 'nfta' ), '', '', false ); ?>
			</p>
		</form>

		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th><?php esc_html_e( 'Number', 'nfta' ); ?></th>
				<th><?php esc_html_e( 'Name', 'nfta' ); ?></th>
				<th><?php esc_html_e( 'Course', 'nfta' ); ?></th>
				<th><?php esc_html_e( 'Valid', 'nfta' ); ?></th>
				<th><?php esc_html_e( 'Status', 'nfta' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'nfta' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No certificates yet.', 'nfta' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $r ) : ?>
					<tr>
						<td><code><?php echo esc_html( nfta_cert_format( $r['number'] ) ); ?></code></td>
						<td><?php echo esc_html( $r['name'] ); ?></td>
						<td><?php echo esc_html( $r['course'] ); ?></td>
						<td><?php echo esc_html( ( $r['issued'] ?: '—' ) . ' → ' . ( $r['expires'] ?: '—' ) ); ?></td>
						<td><?php echo 'revoked' === $r['status'] ? esc_html__( 'Revoked', 'nfta' ) : esc_html__( 'Valid', 'nfta' ); ?></td>
						<td>
							<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'nfta-certificates', 'edit' => rawurlencode( $r['number'] ) ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Edit', 'nfta' ); ?></a> |
							<a href="<?php echo esc_url( nfta_cert_action_url( 'toggle', $r['number'] ) ); ?>">
								<?php echo 'revoked' === $r['status'] ? esc_html__( 'Restore', 'nfta' ) : esc_html__( 'Revoke', 'nfta' ); ?>
							</a> |
							<a href="<?php echo esc_url( nfta_cert_verify_url( $r['number'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Check', 'nfta' ); ?></a> |
							<a href="<?php echo esc_url( nfta_cert_action_url( 'delete', $r['number'] ) ); ?>" style="color:#b32d2e"
								onclick="return confirm('<?php echo esc_js( __( 'Delete permanently? Revoking is usually better — it keeps the record and tells people it was withdrawn.', 'nfta' ) ); ?>')">
								<?php esc_html_e( 'Delete', 'nfta' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>

	<script>
	// Mirrors nfta_cert_check_code() in PHP: same alphabet, crypto-backed.
	document.getElementById('cert-code')?.addEventListener('click', function () {
		var field = document.getElementById('cert-number');
		var base = (field.value || '').trim();
		if (!base) { field.focus(); return; }
		var al = <?php echo wp_json_encode( NFTA_CERT_ALPHABET ); ?>;
		var bytes = new Uint8Array(5);
		crypto.getRandomValues(bytes);
		var code = '';
		for (var i = 0; i < 5; i++) {
			var b = bytes[i];
			while (b >= 256 - (256 % al.length)) { b = Math.floor(Math.random() * 256); }
			code += al[b % al.length];
		}
		field.value = base.replace(/-+$/, '') + '-' + code;
		field.focus();
	});
	</script>
	<?php
}

/**
 * One certificate row, or null.
 *
 * @param string $number Normalised number.
 * @return array<string,string>|null
 */
function nfta_cert_get( $number ) {
	global $wpdb;
	$table = nfta_cert_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE number = %s", $number ), ARRAY_A );
}

/**
 * All certificates, optionally filtered. Admin only.
 *
 * @param string $search Filter.
 * @return array<int,array<string,string>>
 */
function nfta_cert_all( $search = '' ) {
	global $wpdb;
	$table = nfta_cert_table();
	if ( '' !== $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE number LIKE %s OR name LIKE %s OR course LIKE %s ORDER BY issued DESC, number ASC", $like, $like, $like ), ARRAY_A ) ?: array();
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY issued DESC, number ASC", ARRAY_A ) ?: array();
}

/**
 * Nonce-protected admin action link.
 *
 * @param string $action toggle|delete.
 * @param string $number Number.
 * @return string
 */
function nfta_cert_action_url( $action, $number ) {
	return wp_nonce_url(
		add_query_arg(
			array( 'page' => 'nfta-certificates', 'nfta_cert_do' => $action, 'number' => rawurlencode( $number ) ),
			admin_url( 'admin.php' )
		),
		'nfta_cert_' . $action . '_' . $number
	);
}

/**
 * Public verification URL for a number.
 *
 * @param string $number Number.
 * @return string
 */
function nfta_cert_verify_url( $number ) {
	$page = get_page_by_path( 'verify' );
	$base = $page ? get_permalink( $page ) : home_url( '/verify/' );
	return add_query_arg( 'cert', rawurlencode( nfta_cert_format( $number ) ), $base );
}

/**
 * Process saves, imports and row actions.
 *
 * @return array{type:string,text:string}|null
 */
function nfta_cert_handle_post() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return null;
	}

	// Row actions (GET + nonce).
	$do = isset( $_GET['nfta_cert_do'] ) ? sanitize_key( wp_unslash( $_GET['nfta_cert_do'] ) ) : '';
	if ( $do ) {
		$number = isset( $_GET['number'] ) ? nfta_cert_normalise( wp_unslash( $_GET['number'] ) ) : '';
		check_admin_referer( 'nfta_cert_' . $do . '_' . $number );
		global $wpdb;
		if ( 'delete' === $do ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( nfta_cert_table(), array( 'number' => $number ), array( '%s' ) );
			return array( 'type' => 'success', 'text' => sprintf( __( 'Deleted %s.', 'nfta' ), nfta_cert_format( $number ) ) );
		}
		if ( 'toggle' === $do ) {
			$row = nfta_cert_get( $number );
			if ( $row ) {
				$next = 'revoked' === $row['status'] ? 'valid' : 'revoked';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->update( nfta_cert_table(), array( 'status' => $next ), array( 'number' => $number ), array( '%s' ), array( '%s' ) );
				return array(
					'type' => 'success',
					'text' => sprintf(
						/* translators: 1: status, 2: number */
						__( 'Marked %1$s: %2$s.', 'nfta' ),
						$next,
						nfta_cert_format( $number )
					),
				);
			}
		}
		return null;
	}

	$action = isset( $_POST['nfta_cert_action'] ) ? sanitize_key( wp_unslash( $_POST['nfta_cert_action'] ) ) : '';

	if ( 'save' === $action ) {
		check_admin_referer( 'nfta_cert_save', 'nfta_cert_nonce' );
		$result = nfta_cert_save(
			array(
				'number'  => wp_unslash( $_POST['number'] ?? '' ),   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised inside nfta_cert_save().
				'name'    => wp_unslash( $_POST['name'] ?? '' ),     // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'course'  => wp_unslash( $_POST['course'] ?? '' ),   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'issued'  => wp_unslash( $_POST['issued'] ?? '' ),   // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'expires' => wp_unslash( $_POST['expires'] ?? '' ),  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'status'  => sanitize_key( wp_unslash( $_POST['status'] ?? 'valid' ) ),
			)
		);
		return is_wp_error( $result )
			? array( 'type' => 'error', 'text' => $result->get_error_message() )
			: array( 'type' => 'success', 'text' => sprintf( __( 'Saved %s.', 'nfta' ), nfta_cert_format( $result ) ) );
	}

	if ( 'import' === $action ) {
		check_admin_referer( 'nfta_cert_import', 'nfta_cert_import_nonce' );
		if ( empty( $_FILES['csv']['tmp_name'] ) ) {
			return array( 'type' => 'error', 'text' => __( 'No file received.', 'nfta' ) );
		}
		$handle = fopen( sanitize_text_field( $_FILES['csv']['tmp_name'] ), 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $handle ) {
			return array( 'type' => 'error', 'text' => __( 'Could not read that file.', 'nfta' ) );
		}
		$ok = 0;
		$skipped = 0;
		$first = true;
		while ( false !== ( $cols = fgetcsv( $handle ) ) ) {
			if ( $first ) {
				$first = false;
				// Skip a header row.
				if ( isset( $cols[0], $cols[1] ) && stripos( $cols[0], 'number' ) !== false && stripos( $cols[1], 'name' ) !== false ) {
					continue;
				}
			}
			$saved = nfta_cert_save(
				array(
					'number'  => $cols[0] ?? '',
					'name'    => $cols[1] ?? '',
					'course'  => $cols[2] ?? '',
					'issued'  => $cols[3] ?? '',
					'expires' => $cols[4] ?? '',
					'status'  => 'valid',
				)
			);
			if ( is_wp_error( $saved ) ) {
				$skipped++;
			} else {
				$ok++;
			}
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return array(
			'type' => $skipped ? 'warning' : 'success',
			'text' => sprintf(
				/* translators: 1: imported count, 2: skipped count */
				__( 'Imported %1$d certificate(s). %2$d row(s) skipped.', 'nfta' ),
				$ok,
				$skipped
			),
		);
	}

	return null;
}
