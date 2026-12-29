<?php
/**
 * NFTA theme bootstrap.
 *
 * Everything real lives in inc/. This file only wires those pieces up, so
 * there is one obvious place to look for each concern.
 *
 * @package nfta
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Loaded outside WordPress.
}

define( 'NFTA_VERSION', '1.0.0' );
define( 'NFTA_DIR', get_template_directory() );
define( 'NFTA_URI', get_template_directory_uri() );

require_once NFTA_DIR . '/inc/setup.php';
require_once NFTA_DIR . '/inc/enqueue.php';
require_once NFTA_DIR . '/inc/post-types.php';
require_once NFTA_DIR . '/inc/customizer.php';
require_once NFTA_DIR . '/inc/template-helpers.php';
require_once NFTA_DIR . '/inc/certificates.php';
require_once NFTA_DIR . '/inc/enquiries.php';
