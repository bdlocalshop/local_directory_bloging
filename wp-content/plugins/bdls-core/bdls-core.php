<?php
/**
 * Plugin Name:       BDLocalShop Core
 * Plugin URI:        https://bdlocalshop.com
 * Description:       Shared backend services, language integration, validation, scheduling, and logging foundation for BDLocalShop.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            BDLocalShop Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bdls-core
 * Domain Path:       /languages
 *
 * @package BDLS_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDLS_CORE_VERSION', '0.1.0' );
define( 'BDLS_CORE_FILE', __FILE__ );
define( 'BDLS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BDLS_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once BDLS_CORE_DIR . 'includes/class-config.php';
require_once BDLS_CORE_DIR . 'includes/class-logger.php';
require_once BDLS_CORE_DIR . 'includes/class-errors.php';
require_once BDLS_CORE_DIR . 'includes/class-dependencies.php';
require_once BDLS_CORE_DIR . 'includes/class-database.php';
require_once BDLS_CORE_DIR . 'includes/services/class-language-service.php';
require_once BDLS_CORE_DIR . 'includes/services/class-media-service.php';
require_once BDLS_CORE_DIR . 'includes/services/class-scheduling-service.php';
require_once BDLS_CORE_DIR . 'includes/services/class-seo-service.php';
require_once BDLS_CORE_DIR . 'includes/services/class-validation-service.php';
require_once BDLS_CORE_DIR . 'includes/services/class-article-service.php';
require_once BDLS_CORE_DIR . 'includes/class-plugin.php';

/**
 * Convenience accessor for the BDLocalShop Core service container.
 *
 * @return \BDLS\Core\Plugin
 */
function bdls_core(): \BDLS\Core\Plugin {
	return \BDLS\Core\Plugin::instance();
}

register_activation_hook( __FILE__, array( \BDLS\Core\Plugin::instance(), 'activate' ) );
register_deactivation_hook( __FILE__, array( \BDLS\Core\Plugin::instance(), 'deactivate' ) );
add_action( 'plugins_loaded', array( \BDLS\Core\Plugin::instance(), 'boot' ), 10 );
