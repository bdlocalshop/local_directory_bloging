<?php
/**
 * Plugin Name:       BDLocalShop Publishing API
 * Plugin URI:        https://bdlocalshop.com
 * Description:       External REST publishing API (/wp-json/bdls/v1/) with API key authentication, permissions, idempotency, and logging for BDLocalShop.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Requires Plugins:  bdls-core
 * Author:            BDLocalShop Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bdls-publishing-api
 * Domain Path:       /languages
 *
 * @package BDLS_Publishing_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDLS_PUBLISHING_API_VERSION', '0.1.0' );
define( 'BDLS_PUBLISHING_API_FILE', __FILE__ );
define( 'BDLS_PUBLISHING_API_DIR', plugin_dir_path( __FILE__ ) );
define( 'BDLS_PUBLISHING_API_URL', plugin_dir_url( __FILE__ ) );

require_once BDLS_PUBLISHING_API_DIR . 'includes/class-api-permissions.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-api-key-repository.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-api-log-repository.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-rate-limiter.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-idempotency-store.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-api-response.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-auth-middleware.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/rest/class-metadata-controller.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/rest/class-articles-controller.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/rest/class-media-controller.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/docs/class-api-docs-page.php';
require_once BDLS_PUBLISHING_API_DIR . 'admin/class-api-management-page.php';
require_once BDLS_PUBLISHING_API_DIR . 'includes/class-plugin.php';

/**
 * Convenience accessor for the BDLocalShop Publishing API container.
 *
 * @return \BDLS\PublishingAPI\Plugin
 */
function bdls_publishing_api(): \BDLS\PublishingAPI\Plugin {
	return \BDLS\PublishingAPI\Plugin::instance();
}

register_activation_hook( __FILE__, array( \BDLS\PublishingAPI\Plugin::instance(), 'activate' ) );
register_deactivation_hook( __FILE__, array( \BDLS\PublishingAPI\Plugin::instance(), 'deactivate' ) );
add_action( 'plugins_loaded', array( \BDLS\PublishingAPI\Plugin::instance(), 'boot' ), 20 );
