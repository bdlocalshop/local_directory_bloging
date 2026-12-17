<?php
/**
 * Stage 7.2 Swagger UI (/api-docs/) and OpenAPI spec serving tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'BDLS_PUBLISHING_API_VERSION', '0.1.0' );
define( 'BDLS_PUBLISHING_API_URL', 'https://bdlocalshop.com/wp-content/plugins/bdls-publishing-api/' );

$GLOBALS['bdls_actions']   = array();
$GLOBALS['bdls_filters']   = array();
$GLOBALS['bdls_rewrites']  = array();
$GLOBALS['bdls_options']   = array( 'rewrite_rules' => array() );
$GLOBALS['bdls_flushed']   = 0;

function add_action( string $hook, $cb, int $prio = 10 ): void {
	$GLOBALS['bdls_actions'][ $hook ][] = $cb;
}
function add_filter( string $hook, $cb, int $prio = 10 ): void {
	$GLOBALS['bdls_filters'][ $hook ][] = $cb;
}
function add_rewrite_rule( string $regex, string $query, string $after = 'bottom' ): void {
	$GLOBALS['bdls_rewrites'][ $regex ] = $query;
}
function get_option( string $option, $default = false ) {
	return $GLOBALS['bdls_options'][ $option ] ?? $default;
}
function update_option( string $option, $value ): bool {
	$GLOBALS['bdls_options'][ $option ] = $value;
	return true;
}
function flush_rewrite_rules( bool $hard = true ): void {
	++$GLOBALS['bdls_flushed'];
	$GLOBALS['bdls_options']['rewrite_rules'] = $GLOBALS['bdls_rewrites'];
}
function home_url( string $path = '' ): string {
	return 'https://bdlocalshop.com' . $path;
}
function rest_url( string $path = '' ): string {
	return 'https://bdlocalshop.com/wp-json/' . ltrim( $path, '/' );
}
function untrailingslashit( string $val ): string {
	return rtrim( $val, '/\\' );
}
function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( string $url ): string {
	return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
}
function wp_json_encode( $data, int $flags = 0 ) {
	return json_encode( $data, $flags );
}

require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-config.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/docs/class-api-docs-page.php';

use BDLS\PublishingAPI\Docs\API_Docs_Page;

function bdls_assert_docs( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

$page = new API_Docs_Page();
$page->register();

// 1. Hooks, rewrite rules, and query vars.
bdls_assert_docs( isset( $GLOBALS['bdls_actions']['init'], $GLOBALS['bdls_actions']['template_redirect'] ), 'init and template_redirect hooks must be registered' );
bdls_assert_docs( isset( $GLOBALS['bdls_filters']['query_vars'] ), 'query_vars filter must be registered' );

$page->add_rewrite_rules();
bdls_assert_docs( '^index\.php\?bdls_api_docs=spec$' === '/^' . str_replace( '?', '\?', $GLOBALS['bdls_rewrites']['^api-docs/openapi\.yaml/?$'] ) . '$/' || 'index.php?bdls_api_docs=spec' === ( $GLOBALS['bdls_rewrites']['^api-docs/openapi\.yaml/?$'] ?? '' ), 'OpenAPI YAML rewrite rule must register cleanly' );
bdls_assert_docs( 'index.php?bdls_api_docs=ui' === ( $GLOBALS['bdls_rewrites']['^api-docs/?$'] ?? '' ), 'Swagger UI rewrite rule must register cleanly' );

$vars = $page->register_query_var( array( 'p', 'name' ) );
bdls_assert_docs( in_array( 'bdls_api_docs', $vars, true ), 'bdls_api_docs query var must be registered' );

// 2. Auto-flush when rules are missing, no duplicate flush once stored.
$page->maybe_flush_rewrite_rules();
bdls_assert_docs( 1 === $GLOBALS['bdls_flushed'], 'Missing rewrite rules trigger one automatic flush' );
$page->maybe_flush_rewrite_rules();
bdls_assert_docs( 1 === $GLOBALS['bdls_flushed'], 'Repeated call must not flush rewrite rules unnecessarily' );

// 3. Resolves canonical docs/openapi.yaml spec and local Swagger UI bundle files exist.
$spec_path = $page->resolve_spec_path();
bdls_assert_docs( null !== $spec_path && false !== strpos( $spec_path, 'openapi.yaml' ), 'Canonical docs/openapi.yaml must resolve cleanly' );

$swagger_dir = ABSPATH . 'wp-content/plugins/bdls-publishing-api/assets/swagger-ui/';
foreach ( array( 'swagger-ui.css', 'swagger-ui-bundle.js', 'swagger-ui-standalone-preset.js', 'LICENSE' ) as $asset ) {
	bdls_assert_docs( file_exists( $swagger_dir . $asset ) && filesize( $swagger_dir . $asset ) > 0, "Bundled Swagger UI asset missing: {$asset}" );
}

// 4. Rendered Swagger UI HTML contains required elements and ZERO real credentials.
$html = $page->render_html();
bdls_assert_docs( false !== strpos( $html, 'SwaggerUIBundle' ), 'Rendered HTML must initialize SwaggerUIBundle' );
bdls_assert_docs( false !== strpos( $html, 'https://bdlocalshop.com/api-docs/openapi.yaml' ), 'Rendered HTML must load actual /api-docs/openapi.yaml URL' );
bdls_assert_docs( false !== strpos( $html, 'X-BDLS-API-Key' ), 'Rendered HTML must document X-BDLS-API-Key authentication header' );
bdls_assert_docs( false !== strpos( $html, 'persistAuthorization: false' ), 'Swagger UI must avoid storing pasted API keys in persistent localStorage' );
bdls_assert_docs( false !== strpos( $html, 'swagger-ui-bundle.js' ) && false !== strpos( $html, 'api-docs.css' ), 'Rendered HTML must enqueue local Swagger UI and styling assets' );
bdls_assert_docs( 0 === preg_match( '/bdls_(dev|live)_[a-f0-9]{16,}/', $html ), 'Rendered Swagger UI HTML must never contain real API credentials' );

echo "PASSED: Stage 7.2 Swagger UI rewrite rules, local assets, OpenAPI spec binding, auth guide, and security checks succeeded.\n";
