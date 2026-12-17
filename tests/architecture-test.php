<?php
/**
 * Automated architecture, dependency, activation, deactivation, error, and logger tests.
 *
 * Runs isolated in CLI using lightweight WordPress function stubs so Stage 2.1
 * architecture can be verified deterministically alongside PHP syntax checks.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );

$GLOBALS['wp_version']        = '7.2';
$GLOBALS['bdls_test_options'] = array();
$GLOBALS['bdls_test_hooks']   = array();
$GLOBALS['bdls_test_actions'] = array();
$GLOBALS['bdls_deactivated']  = array();
$GLOBALS['bdls_died_message'] = null;
$GLOBALS['bdls_theme_supports'] = array();
$GLOBALS['bdls_nav_menus']    = array();
$GLOBALS['bdls_enqueued']     = array();
$GLOBALS['wpdb']              = (object) array( 'prefix' => 'bdls_' );

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		/** @var mixed */
		private $data;

		public function __construct( string $code = '', string $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
		public function get_error_code(): string {
			return $this->code;
		}
		public function get_error_message(): string {
			return $this->message;
		}
		public function get_error_data() {
			return $this->data;
		}
	}
}

function plugin_dir_path( string $file ): string {
	return rtrim( dirname( $file ), '/\\' ) . '/';
}
function plugin_dir_url( string $file ): string {
	return 'http://localhost/BDLocalShop/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
}
function plugin_basename( string $file ): string {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}
function register_activation_hook( string $file, callable $callback ): void {
	$GLOBALS['bdls_test_hooks']['activate'][ plugin_basename( $file ) ] = $callback;
}
function register_deactivation_hook( string $file, callable $callback ): void {
	$GLOBALS['bdls_test_hooks']['deactivate'][ plugin_basename( $file ) ] = $callback;
}
function add_action( string $tag, callable $callback, int $priority = 10 ): void {
	$GLOBALS['bdls_test_actions'][ $tag ][ $priority ][] = $callback;
}
function do_action( string $tag, ...$args ): void {
	$GLOBALS['bdls_test_fired'][ $tag ] = $args;
}
function load_plugin_textdomain( string $domain, bool $deprecated = false, string $path = '' ): bool {
	return true;
}
function load_theme_textdomain( string $domain, string $path = '' ): bool {
	return true;
}
function deactivate_plugins( $plugins ): void {
	$GLOBALS['bdls_deactivated'][] = $plugins;
}
function wp_die( string $message ): void {
	$GLOBALS['bdls_died_message'] = $message;
	throw new RuntimeException( 'wp_die: ' . $message );
}
function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}
function __( string $text, string $domain = 'default' ): string {
	return $text;
}
function current_user_can( string $cap ): bool {
	return true;
}
function get_option( string $name, $default = false ) {
	return $GLOBALS['bdls_test_options'][ $name ] ?? $default;
}
function add_option( string $name, $value ): bool {
	if ( array_key_exists( $name, $GLOBALS['bdls_test_options'] ) ) {
		return false;
	}
	$GLOBALS['bdls_test_options'][ $name ] = $value;
	return true;
}
function update_option( string $name, $value ): bool {
	$GLOBALS['bdls_test_options'][ $name ] = $value;
	return true;
}
function wp_json_encode( $data, int $flags = 0 ) {
	return json_encode( $data, $flags );
}
function dbDelta( $queries = '' ): array {
	$GLOBALS['bdls_dbdelta_queries'][] = $queries;
	return array();
}
function get_template_directory(): string {
	return dirname( __DIR__ ) . '/wp-content/themes/bdls-theme';
}
function get_template_directory_uri(): string {
	return 'http://localhost/BDLocalShop/wp-content/themes/bdls-theme';
}
function get_stylesheet_uri(): string {
	return get_template_directory_uri() . '/style.css';
}
function add_theme_support( string $feature, $args = null ): void {
	$GLOBALS['bdls_theme_supports'][ $feature ] = $args ?? true;
}
function register_nav_menus( array $locations ): void {
	$GLOBALS['bdls_nav_menus'] = array_merge( $GLOBALS['bdls_nav_menus'], $locations );
}
function add_image_size( string $name, int $width, int $height, bool $crop = false ): void {}
function add_filter( string $tag, callable $cb, int $p = 10 ): void {}
function determine_locale(): string { return 'bn_BD'; }
function get_locale(): string { return 'bn_BD'; }
function wp_enqueue_style( string $handle, string $src, array $deps = array(), $ver = false ): void {
	$GLOBALS['bdls_enqueued'][] = $handle;
}
function wp_enqueue_script( string $handle, string $src, array $deps = array(), $ver = false, bool $in_footer = false ): void {
	$GLOBALS['bdls_enqueued'][] = $handle;
}

function bdls_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "[FAIL] {$message}\n" );
		exit( 1 );
	}
	echo "[PASS] {$message}\n";
}

$root = dirname( __DIR__ );

// 1. Load dependent plugins BEFORE bdls-core to verify missing-core handling.
require_once $root . '/wp-content/plugins/bdls-article-manager/bdls-article-manager.php';
require_once $root . '/wp-content/plugins/bdls-publishing-api/bdls-publishing-api.php';

$am = \BDLS\ArticleManager\Plugin::instance();
$api = \BDLS\PublishingAPI\Plugin::instance();

$am_failed = false;
try {
	$am->activate();
} catch ( RuntimeException $e ) {
	$am_failed = true;
}
bdls_assert( $am_failed, 'Article Manager activation aborts when bdls-core is missing' );
bdls_assert( in_array( 'bdls-article-manager/bdls-article-manager.php', $GLOBALS['bdls_deactivated'], true ), 'Article Manager self-deactivates when bdls-core is missing' );

$api_failed = false;
try {
	$api->activate();
} catch ( RuntimeException $e ) {
	$api_failed = true;
}
bdls_assert( $api_failed, 'Publishing API activation aborts when bdls-core is missing' );

$am->boot();
$api->boot();
bdls_assert( ! $am->is_booted(), 'Article Manager does not boot without bdls-core' );
bdls_assert( ! $api->is_booted(), 'Publishing API does not boot without bdls-core' );
bdls_assert( ! empty( $GLOBALS['bdls_test_actions']['admin_notices'] ), 'Missing core registers admin notice warning' );

// 2. Load bdls-core and verify activation, boot, and deactivation.
require_once $root . '/wp-content/plugins/bdls-core/bdls-core.php';
$core = \BDLS\Core\Plugin::instance();

$core->activate();
bdls_assert( '0.1.0' === ( $GLOBALS['bdls_test_options'][ \BDLS\Core\Config::OPTION_VERSION ] ?? null ), 'Core activation stores version option' );
bdls_assert( is_array( $GLOBALS['bdls_test_options'][ \BDLS\Core\Config::OPTION_SETTINGS ] ?? null ), 'Core activation initializes default settings option' );

$core->boot();
bdls_assert( $core->is_booted(), 'Core plugin boots cleanly' );
bdls_assert( isset( $GLOBALS['bdls_test_fired']['bdls_core_loaded'] ), 'Core fires bdls_core_loaded action' );

// 3. Activate, boot, and deactivate dependent plugins now that bdls-core is active.
$am->activate();
$api->activate();
bdls_assert( '0.1.0' === ( $GLOBALS['bdls_test_options']['bdls_article_manager_version'] ?? null ), 'Article Manager activates when bdls-core is active' );
bdls_assert( '0.1.0' === ( $GLOBALS['bdls_test_options']['bdls_publishing_api_version'] ?? null ), 'Publishing API activates when bdls-core is active' );

$am->boot();
$api->boot();
bdls_assert( $am->is_booted(), 'Article Manager boots cleanly when bdls-core is active' );
bdls_assert( $api->is_booted(), 'Publishing API boots cleanly when bdls-core is active' );

$am->deactivate();
$api->deactivate();
$core->deactivate();
bdls_assert( true, 'All three plugins deactivate cleanly without error' );

// 4. Shared Config checks (including dynamic $wpdb->prefix).
bdls_assert( 'bdls_bdls_api_keys' === \BDLS\Core\Config::get_api_keys_table(), 'API keys table uses $wpdb->prefix (bdls_)' );
$GLOBALS['wpdb']->prefix = 'custom_';
bdls_assert( 'custom_bdls_api_logs' === \BDLS\Core\Config::get_api_logs_table(), 'API logs table adapts dynamically to $wpdb->prefix' );
$GLOBALS['wpdb']->prefix = 'bdls_';
bdls_assert( 'bn' === \BDLS\Core\Config::DEFAULT_LANGUAGE, 'Default language is bn' );
bdls_assert( 'Asia/Dhaka' === \BDLS\Core\Config::TIMEZONE, 'Configured timezone is Asia/Dhaka' );
bdls_assert( 'bdls/v1' === \BDLS\Core\Config::REST_NAMESPACE, 'REST namespace is bdls/v1' );

// 5. Errors and Logger redaction checks.
$err = \BDLS\Core\Errors::make( 'invalid_language', 'Unsupported language.', 422, array( 'field' => 'language' ) );
$payload = \BDLS\Core\Errors::to_response_array( $err );
bdls_assert( false === $payload['success'] && 'invalid_language' === $payload['code'] && 'language' === $payload['details']['field'], 'Errors::to_response_array returns standardized structure' );

$safe_err = \BDLS\Core\Errors::from_throwable( new RuntimeException( 'SELECT secret_password FROM users' ) );
bdls_assert( 'bdls_internal_error' === $safe_err->get_error_code() && false === strpos( $safe_err->get_error_message(), 'SELECT' ), 'Errors::from_throwable hides internal details from public message' );

$redacted = \BDLS\Core\Logger::redact_context(
	array(
		'api_key'         => 'bdls_live_123456',
		'X-BDLS-API-Key'  => 'secret-header',
		'nested'          => array( 'db_password' => 'hunter2', 'post_id' => 42 ),
		'endpoint'        => '/articles',
	)
);
bdls_assert(
	'[REDACTED]' === $redacted['api_key']
	&& '[REDACTED]' === $redacted['X-BDLS-API-Key']
	&& '[REDACTED]' === $redacted['nested']['db_password']
	&& 42 === $redacted['nested']['post_id']
	&& '/articles' === $redacted['endpoint'],
	'Logger redacts sensitive keys while preserving non-sensitive fields'
);

// 6. Language service graceful behavior when Polylang is absent.
bdls_assert( false === $core->languages()->is_polylang_active(), 'Language_Service detects Polylang absence' );
$link_missing = $core->languages()->link_translations( array( 'bn' => 1, 'en' => 2 ) );
bdls_assert( $link_missing instanceof WP_Error && 'bdls_polylang_unavailable' === $link_missing->get_error_code(), 'Language_Service rejects translation linking when Polylang is absent' );

// 7. Theme presentation-only bootstrap checks.
require_once $root . '/wp-content/themes/bdls-theme/functions.php';
$theme = \BDLS\Theme\Theme::instance();
$theme->setup();
$theme->enqueue_assets();
bdls_assert( isset( $GLOBALS['bdls_theme_supports']['title-tag'], $GLOBALS['bdls_theme_supports']['post-thumbnails'] ), 'Theme registers presentation supports' );
bdls_assert( isset( $GLOBALS['bdls_nav_menus']['primary'], $GLOBALS['bdls_nav_menus']['footer'] ), 'Theme registers primary and footer menus' );
bdls_assert( in_array( 'bdls-theme-style', $GLOBALS['bdls_enqueued'], true ) && in_array( 'bdls-theme-main', $GLOBALS['bdls_enqueued'], true ), 'Theme enqueues stylesheet and main assets' );
bdls_assert( 'bn' === bdls_theme_get_lang(), 'Theme defaults to Bangla (bn) presentation language' );
$brand_copy = bdls_theme_get_brand_copy();
bdls_assert( 'BDLocalShop' === $brand_copy['name'] && false !== strpos( $brand_copy['slogan'], 'স্থানীয়কে জানুন' ), 'Theme returns official Bangla brand copy' );
bdls_assert( in_array( 'bdls-lang-bn', $theme->filter_body_class( array() ), true ), 'Theme body_class filter adds active language class' );

echo "\nAll Stage 2.1 architecture tests passed.\n";
