<?php
/**
 * Public Swagger UI documentation page and OpenAPI specification endpoint.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI\Docs;

use BDLS\Core\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves /api-docs/ (Swagger UI) and /api-docs/openapi.yaml without exposing real credentials.
 */
final class API_Docs_Page {

	private const QUERY_VAR       = 'bdls_api_docs';
	private const REWRITE_OPTION  = 'bdls_api_docs_rewrite_version';
	private const REWRITE_VERSION = '0.1.0';

	/**
	 * Register WordPress rewrite, query var, and rendering hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! function_exists( 'add_action' ) || ! function_exists( 'add_filter' ) ) {
			return;
		}

		add_action( 'init', array( $this, 'add_rewrite_rules' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );
		add_filter( 'query_vars', array( $this, 'register_query_var' ) );
		add_action( 'template_redirect', array( $this, 'handle_request' ), 1 );
	}

	/**
	 * Register /api-docs/ and /api-docs/openapi.yaml rewrite rules.
	 *
	 * @return void
	 */
	public function add_rewrite_rules(): void {
		if ( ! function_exists( 'add_rewrite_rule' ) ) {
			return;
		}

		add_rewrite_rule( '^api-docs/openapi\.yaml/?$', 'index.php?' . self::QUERY_VAR . '=spec', 'top' );
		add_rewrite_rule( '^api-docs/?$', 'index.php?' . self::QUERY_VAR . '=ui', 'top' );
	}

	/**
	 * Flush rewrite rules once per docs route version when active.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules(): void {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'flush_rewrite_rules' ) ) {
			return;
		}

		$stored = (string) get_option( self::REWRITE_OPTION, '' );
		$rules  = get_option( 'rewrite_rules', array() );
		$has_ui = is_array( $rules ) && isset( $rules['^api-docs/?$'] );

		if ( self::REWRITE_VERSION !== $stored || ! $has_ui ) {
			flush_rewrite_rules( false );
			if ( function_exists( 'update_option' ) ) {
				update_option( self::REWRITE_OPTION, self::REWRITE_VERSION );
			}
		}
	}

	/**
	 * Register public query var used by rewrite rules.
	 *
	 * @param string[] $vars Existing query vars.
	 * @return string[]
	 */
	public function register_query_var( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Intercept /api-docs/ and /api-docs/openapi.yaml requests cleanly.
	 *
	 * @return void
	 */
	public function handle_request(): void {
		if ( ! function_exists( 'get_query_var' ) ) {
			return;
		}

		$mode = (string) get_query_var( self::QUERY_VAR, '' );
		if ( '' === $mode ) {
			return;
		}

		if ( 'spec' === $mode ) {
			$this->serve_openapi_spec();
			exit;
		}

		if ( 'ui' === $mode ) {
			$this->serve_swagger_ui();
			exit;
		}
	}

	/**
	 * Locate the canonical OpenAPI 3.x YAML specification file path.
	 *
	 * @return string|null
	 */
	public function resolve_spec_path(): ?string {
		$candidates = array(
			ABSPATH . 'docs/openapi.yaml',
			dirname( ABSPATH ) . '/docs/openapi.yaml',
		);

		foreach ( $candidates as $path ) {
			if ( is_string( $path ) && file_exists( $path ) && is_readable( $path ) ) {
				return $path;
			}
		}

		return null;
	}

	/**
	 * Output the OpenAPI YAML specification with safe content headers.
	 *
	 * @return void
	 */
	public function serve_openapi_spec(): void {
		$spec_path = $this->resolve_spec_path();
		if ( null === $spec_path ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 404 );
			}
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'OpenAPI specification not found.';
			return;
		}

		$contents = file_get_contents( $spec_path );
		if ( false === $contents ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 500 );
			}
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'Unable to read OpenAPI specification.';
			return;
		}

		if ( function_exists( 'status_header' ) ) {
			status_header( 200 );
		}
		header( 'Content-Type: application/yaml; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: no-cache, must-revalidate' );
		echo $contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw YAML OpenAPI specification.
	}

	/**
	 * Render the public Swagger UI page explaining X-BDLS-API-Key usage and loading docs/openapi.yaml.
	 *
	 * @return void
	 */
	public function serve_swagger_ui(): void {
		if ( function_exists( 'status_header' ) ) {
			status_header( 200 );
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: no-referrer' );

		echo $this->render_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped internally per field.
	}

	/**
	 * Build complete Swagger UI HTML document (callable cleanly in tests).
	 *
	 * @return string
	 */
	public function render_html(): string {
		$site_home   = function_exists( 'home_url' ) ? home_url( '/' ) : 'https://bdlocalshop.com/';
		$spec_url    = function_exists( 'home_url' ) ? home_url( '/api-docs/openapi.yaml' ) : '/api-docs/openapi.yaml';
		$rest_base   = function_exists( 'rest_url' ) ? untrailingslashit( rest_url( Config::REST_NAMESPACE ) ) : 'https://bdlocalshop.com/wp-json/bdls/v1';
		$asset_base  = defined( 'BDLS_PUBLISHING_API_URL' ) ? BDLS_PUBLISHING_API_URL . 'assets/' : '/wp-content/plugins/bdls-publishing-api/assets/';
		$ver         = defined( 'BDLS_PUBLISHING_API_VERSION' ) ? BDLS_PUBLISHING_API_VERSION : '0.1.0';
		$header_name = Config::API_KEY_HEADER;

		ob_start();
		?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( Config::BRAND_NAME . ' — API Documentation (Swagger UI)' ); ?></title>
	<meta name="description" content="Interactive OpenAPI 3.0 documentation for the BDLocalShop Publishing API.">
	<link rel="stylesheet" href="<?php echo esc_url( $asset_base . 'swagger-ui/swagger-ui.css?ver=' . rawurlencode( $ver ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( $asset_base . 'css/api-docs.css?ver=' . rawurlencode( $ver ) ); ?>">
</head>
<body class="bdls-api-docs-body">
	<header class="bdls-docs-header">
		<div class="bdls-docs-container bdls-docs-header-inner">
			<div>
				<h1 class="bdls-docs-brand"><?php echo esc_html( Config::BRAND_NAME . ' Publishing API Reference' ); ?></h1>
				<p class="bdls-docs-subtitle"><?php echo esc_html( Config::BRAND_DESCRIPTION . ' Base URL: ' . $rest_base ); ?></p>
			</div>
			<div class="bdls-docs-actions">
				<a class="bdls-docs-btn bdls-docs-btn-primary" href="<?php echo esc_url( $spec_url ); ?>" download="bdlocalshop-openapi.yaml">Download OpenAPI YAML</a>
				<a class="bdls-docs-btn bdls-docs-btn-secondary" href="<?php echo esc_url( $site_home ); ?>">Back to <?php echo esc_html( Config::BRAND_NAME ); ?></a>
			</div>
		</div>
	</header>

	<section class="bdls-docs-container bdls-docs-guide" aria-label="API Key Authentication Guide">
		<div class="bdls-docs-guide-card">
			<h2>How to Authenticate &amp; Test Endpoints</h2>
			<div class="bdls-docs-guide-grid">
				<div>
					<h3>1. Obtain an API Key</h3>
					<p>Generate a scoped key in WordPress Admin under <strong>BD Local Shop &rarr; API Management</strong>. Copy it immediately&mdash;plaintext keys are shown once and never retrievable again. Example format: <code>bdls_live_xxxxxxxxxxxx</code> (placeholder only).</p>
				</div>
				<div>
					<h3>2. Send Header (<code><?php echo esc_html( $header_name ); ?></code>)</h3>
					<p>Click <strong>Authorize</strong> below and paste your API key into <code><?php echo esc_html( $header_name ); ?></code>. Never pass credentials in URL query parameters (`?api_key=` is rejected with <code>401</code>). Production requires HTTPS.</p>
				</div>
				<div>
					<h3>3. Scopes, Rate Limits &amp; Idempotency</h3>
					<ul>
						<li>Each key enforces granular scopes (<code>articles:create</code>, <code>articles:publish</code>, <code>media:upload</code>, etc.).</li>
						<li>Rate limits: <code>60 req/min</code> per API key; <code>30 req/min</code> per IP on <code>GET /health</code>.</li>
						<li>Use <code>Idempotency-Key</code> on <code>POST /articles</code> to safely prevent duplicates on retry (24h retention).</li>
					</ul>
				</div>
			</div>
		</div>
	</section>

	<main class="bdls-docs-container bdls-swagger-wrap">
		<div id="bdls-swagger-ui"></div>
	</main>

	<script src="<?php echo esc_url( $asset_base . 'swagger-ui/swagger-ui-bundle.js?ver=' . rawurlencode( $ver ) ); ?>"></script>
	<script src="<?php echo esc_url( $asset_base . 'swagger-ui/swagger-ui-standalone-preset.js?ver=' . rawurlencode( $ver ) ); ?>"></script>
	<script>
		window.addEventListener('load', function () {
			if (typeof SwaggerUIBundle !== 'function') {
				return;
			}
			window.bdlsSwaggerUI = SwaggerUIBundle({
				url: <?php echo wp_json_encode( $spec_url, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ); ?>,
				dom_id: '#bdls-swagger-ui',
				deepLinking: true,
				displayRequestDuration: true,
				docExpansion: 'list',
				defaultModelsExpandDepth: 1,
				persistAuthorization: false,
				presets: [
					SwaggerUIBundle.presets.apis,
					SwaggerUIStandalonePreset
				],
				layout: 'BaseLayout'
			});
		});
	</script>
</body>
</html>
		<?php
		return (string) ob_get_clean();
	}
}
