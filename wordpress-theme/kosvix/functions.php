<?php
/**
 * KOSVIX theme bootstrap.
 *
 * @package Kosvix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KOSVIX_VERSION', '1.0.0' );
define( 'KOSVIX_DIR', get_template_directory() );
define( 'KOSVIX_URI', get_template_directory_uri() );

require_once KOSVIX_DIR . '/inc/setup.php';
require_once KOSVIX_DIR . '/inc/content-model.php';
require_once KOSVIX_DIR . '/inc/template-tags.php';
require_once KOSVIX_DIR . '/inc/seo.php';
