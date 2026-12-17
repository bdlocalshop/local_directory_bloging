<?php
/**
 * Plugin Name:       BDLocalShop Article Manager
 * Plugin URI:        https://bdlocalshop.com
 * Description:       WordPress administration workflows, editorial metadata, and scheduling tools for BDLocalShop articles.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Requires Plugins:  bdls-core
 * Author:            BDLocalShop Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bdls-article-manager
 * Domain Path:       /languages
 *
 * @package BDLS_Article_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDLS_ARTICLE_MANAGER_VERSION', '0.1.0' );
define( 'BDLS_ARTICLE_MANAGER_FILE', __FILE__ );
define( 'BDLS_ARTICLE_MANAGER_DIR', plugin_dir_path( __FILE__ ) );
define( 'BDLS_ARTICLE_MANAGER_URL', plugin_dir_url( __FILE__ ) );

require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-dashboard-page.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-settings-page.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-admin-menu.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-article-metabox.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-media-manager.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-scheduling-manager.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'admin/class-admin-columns.php';
require_once BDLS_ARTICLE_MANAGER_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( \BDLS\ArticleManager\Plugin::instance(), 'activate' ) );
register_deactivation_hook( __FILE__, array( \BDLS\ArticleManager\Plugin::instance(), 'deactivate' ) );
add_action( 'plugins_loaded', array( \BDLS\ArticleManager\Plugin::instance(), 'boot' ), 20 );
