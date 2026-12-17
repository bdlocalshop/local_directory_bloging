<?php
/**
 * BDLocalShop Theme Bootstrap.
 *
 * Keeps presentation separate from backend article management and API logic.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDLS_THEME_VERSION', '0.1.0' );
define( 'BDLS_THEME_DIR', get_template_directory() );
define( 'BDLS_THEME_URI', get_template_directory_uri() );

require_once BDLS_THEME_DIR . '/inc/template-tags.php';
require_once BDLS_THEME_DIR . '/inc/class-theme.php';

\BDLS\Theme\Theme::instance()->register();
