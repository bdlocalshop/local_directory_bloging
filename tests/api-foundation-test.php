<?php
/**
 * Stage 6.1 API Foundation and Metadata Endpoints tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'BDLS_PUBLISHING_API_VERSION', '0.1.0' );
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

$GLOBALS['wp_version']          = '7.2';
$GLOBALS['bdls_options']        = array( 'timezone_string' => 'Asia/Dhaka' );
$GLOBALS['bdls_transients']     = array();
$GLOBALS['bdls_rest_routes']    = array();
$GLOBALS['bdls_env_type']       = 'local';
$GLOBALS['bdls_is_ssl']         = false;
$GLOBALS['bdls_current_user']   = 0;
$GLOBALS['bdls_users']          = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin' ),
);
$GLOBALS['bdls_terms'] = array(
	'category' => array(
		(object) array( 'term_id' => 1, 'name' => 'Uncategorized', 'slug' => 'uncategorized', 'description' => '', 'parent' => 0, 'count' => 1 ),
		(object) array( 'term_id' => 2, 'name' => 'Local Business Stories', 'slug' => 'local-business-stories', 'description' => 'Stories about local businesses.', 'parent' => 0, 'count' => 5 ),
		(object) array( 'term_id' => 4, 'name' => 'SME Guides', 'slug' => 'sme-guides', 'description' => 'Practical guides.', 'parent' => 0, 'count' => 2 ),
	),
	'post_tag' => array(
		(object) array( 'term_id' => 3, 'name' => 'Dhaka', 'slug' => 'dhaka', 'description' => 'Dhaka businesses.', 'parent' => 0, 'count' => 4 ),
		(object) array( 'term_id' => 5, 'name' => 'Retail', 'slug' => 'retail', 'description' => 'Retail shops.', 'parent' => 0, 'count' => 3 ),
	),
);

class BDLS_Foundation_Test_WPDB {
	public string $prefix = 'bdls_';
	public int $insert_id = 0;
	public array $keys = array();
	public array $logs = array();
	private int $next_key = 1;
	private int $next_log = 1;

	public function prepare( string $query, ...$args ): string {
		$flat = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
		$i    = 0;
		return (string) preg_replace_callback(
			'/%(s|d)/',
			static function ( $m ) use ( $flat, &$i ) {
				$val = $flat[ $i++ ] ?? '';
				return 'd' === $m[1] ? (string) (int) $val : "'" . addslashes( (string) $val ) . "'";
			},
			$query
		);
	}

	public function insert( string $table, array $data, array $formats = array() ) {
		if ( false !== strpos( $table, 'bdls_api_keys' ) ) {
			$id                = $this->next_key++;
			$data['id']        = $id;
			$this->keys[ $id ] = $data;
			$this->insert_id   = $id;
			return 1;
		}
		if ( false !== strpos( $table, 'bdls_api_logs' ) ) {
			$id                = $this->next_log++;
			$data['id']        = $id;
			$this->logs[ $id ] = $data;
			$this->insert_id   = $id;
			return 1;
		}
		return false;
	}

	public function update( string $table, array $data, array $where, array $formats = array(), array $where_formats = array() ) {
		if ( false !== strpos( $table, 'bdls_api_keys' ) && isset( $where['id'] ) ) {
			$id = (int) $where['id'];
			if ( isset( $this->keys[ $id ] ) ) {
				$this->keys[ $id ] = array_merge( $this->keys[ $id ], $data );
				return 1;
			}
		}
		return 0;
	}

	public function get_row( string $query, $output = OBJECT ) {
		if ( preg_match( "/key_hash\s*=\s*'([^']+)'/", $query, $m ) ) {
			$hash = $m[1];
			foreach ( $this->keys as $row ) {
				if ( isset( $row['key_hash'] ) && hash_equals( $row['key_hash'], $hash ) ) {
					return $row;
				}
			}
		}
		return null;
	}

	public function query( string $query ): int {
		if ( preg_match( "/last_used_at\s*=\s*'([^']+)'.*WHERE id = (\d+)/s", $query, $m ) ) {
			$id = (int) $m[2];
			if ( isset( $this->keys[ $id ] ) ) {
				$this->keys[ $id ]['last_used_at'] = $m[1];
				return 1;
			}
		}
		return 0;
	}
}

$GLOBALS['wpdb'] = new BDLS_Foundation_Test_WPDB();

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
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

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private string $method;
		private string $route;
		private array $headers = array();
		private array $params  = array();

		public function __construct( string $method = 'GET', string $route = '/' ) {
			$this->method = strtoupper( $method );
			$this->route  = $route;
		}
		public function set_header( string $name, string $value ): void {
			$this->headers[ strtolower( $name ) ] = $value;
		}
		public function get_header( string $name ): ?string {
			$key = strtolower( $name );
			return $this->headers[ $key ] ?? null;
		}
		public function set_param( string $name, $value ): void {
			$this->params[ $name ] = $value;
		}
		public function get_param( string $name ) {
			return $this->params[ $name ] ?? null;
		}
		public function get_query_params(): array {
			return $this->params;
		}
		public function get_route(): string {
			return $this->route;
		}
		public function get_method(): string {
			return $this->method;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		private $data;
		private int $status;
		private array $headers = array();

		public function __construct( $data = null, int $status = 200 ) {
			$this->data   = $data;
			$this->status = $status;
		}
		public function get_data() {
			return $this->data;
		}
		public function get_status(): int {
			return $this->status;
		}
		public function header( string $key, string $value ): void {
			$this->headers[ $key ] = $value;
		}
		public function get_headers(): array {
			return $this->headers;
		}
		public function is_error(): bool {
			return $this->status >= 400 || is_wp_error( $this->data );
		}
		public function as_error(): ?WP_Error {
			if ( is_wp_error( $this->data ) ) {
				return $this->data;
			}
			if ( is_array( $this->data ) && isset( $this->data['code'], $this->data['message'] ) ) {
				return new WP_Error( (string) $this->data['code'], (string) $this->data['message'], array( 'status' => $this->status ) );
			}
			return null;
		}
	}
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}
function __( string $text, string $domain = 'default' ): string {
	return $text;
}
function sanitize_key( string $key ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
}
function sanitize_text_field( string $str ): string {
	return trim( strip_tags( $str ) );
}
function wp_json_encode( $data, int $flags = 0 ) {
	return json_encode( $data, $flags );
}
function get_option( string $option, $default = false ) {
	return $GLOBALS['bdls_options'][ $option ] ?? $default;
}
function get_transient( string $key ) {
	if ( ! isset( $GLOBALS['bdls_transients'][ $key ] ) ) {
		return false;
	}
	$entry = $GLOBALS['bdls_transients'][ $key ];
	if ( $entry['expires'] > 0 && time() > $entry['expires'] ) {
		unset( $GLOBALS['bdls_transients'][ $key ] );
		return false;
	}
	return $entry['value'];
}
function set_transient( string $key, $value, int $expiration = 0 ): bool {
	$GLOBALS['bdls_transients'][ $key ] = array(
		'value'   => $value,
		'expires' => $expiration > 0 ? time() + $expiration : 0,
	);
	return true;
}
function delete_transient( string $key ): bool {
	unset( $GLOBALS['bdls_transients'][ $key ] );
	return true;
}
function register_rest_route( string $namespace, string $route, array $args ): bool {
	$GLOBALS['bdls_rest_routes'][ '/' . trim( $namespace, '/' ) . $route ] = $args;
	return true;
}
function wp_get_environment_type(): string {
	return (string) $GLOBALS['bdls_env_type'];
}
function is_ssl(): bool {
	return (bool) $GLOBALS['bdls_is_ssl'];
}
function get_userdata( int $user_id ) {
	return $GLOBALS['bdls_users'][ $user_id ] ?? false;
}
function wp_set_current_user( int $user_id ): void {
	$GLOBALS['bdls_current_user'] = $user_id;
}
function get_terms( array $args ) {
	$taxonomy = (string) ( $args['taxonomy'] ?? 'category' );
	$list     = $GLOBALS['bdls_terms'][ $taxonomy ] ?? array();

	if ( ! empty( $args['hide_empty'] ) ) {
		$list = array_values( array_filter( $list, static fn( $t ) => (int) $t->count > 0 ) );
	}
	if ( ! empty( $args['search'] ) ) {
		$needle = strtolower( (string) $args['search'] );
		$list   = array_values(
			array_filter(
				$list,
				static fn( $t ) => false !== strpos( strtolower( $t->name . ' ' . $t->slug ), $needle )
			)
		);
	}

	usort( $list, static fn( $a, $b ) => strcmp( $a->name, $b->name ) );

	if ( isset( $args['fields'] ) && 'count' === $args['fields'] ) {
		return count( $list );
	}

	$offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
	$number = isset( $args['number'] ) && (int) $args['number'] > 0 ? (int) $args['number'] : count( $list );
	return array_slice( $list, $offset, $number );
}

require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-config.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-errors.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-logger.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-language-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-permissions.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-key-repository.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-log-repository.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-rate-limiter.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-response.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-auth-middleware.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/rest/class-metadata-controller.php';

function bdls_core() {
	static $container = null;
	if ( null === $container ) {
		$container = new class {
			private \BDLS\Core\Services\Language_Service $langs;
			public function __construct() {
				$this->langs = new \BDLS\Core\Services\Language_Service();
			}
			public function languages(): \BDLS\Core\Services\Language_Service {
				return $this->langs;
			}
		};
	}
	return $container;
}

use BDLS\Core\Config;
use BDLS\PublishingAPI\API_Key_Repository;
use BDLS\PublishingAPI\API_Log_Repository;
use BDLS\PublishingAPI\API_Response;
use BDLS\PublishingAPI\Auth_Middleware;
use BDLS\PublishingAPI\Rate_Limiter;
use BDLS\PublishingAPI\Rest\Metadata_Controller;

function bdls_assert_foundation( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAILED: {$message}\n" );
		exit( 1 );
	}
}

/**
 * Simulate WP REST dispatch for a registered route in tests.
 */
function bdls_dispatch_route( WP_REST_Request $request ) {
	$route_key = $request->get_route();
	bdls_assert_foundation( isset( $GLOBALS['bdls_rest_routes'][ $route_key ] ), "Route {$route_key} must be registered" );
	$route = $GLOBALS['bdls_rest_routes'][ $route_key ];

	$perm = call_user_func( $route['permission_callback'], $request );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $request );
	}

	$resp = call_user_func( $route['callback'], $request );
	return API_Response::normalize_rest_post_dispatch( $resp, null, $request );
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys         = new API_Key_Repository();
$logs         = new API_Log_Repository();
$rate_limiter = new Rate_Limiter();
$auth         = new Auth_Middleware( $keys, $logs, $rate_limiter );
$controller   = new Metadata_Controller( $auth, $logs, $rate_limiter );

// 1. Verify route registration under bdls/v1.
$controller->register_routes();
foreach ( array( '/bdls/v1/health', '/bdls/v1/languages', '/bdls/v1/categories', '/bdls/v1/tags' ) as $expected_route ) {
	bdls_assert_foundation( isset( $GLOBALS['bdls_rest_routes'][ $expected_route ] ), "{$expected_route} should be registered" );
}

// 2. Verify GET /health is public, returns minimal non-sensitive status, and obeys security policy.
$health_req  = new WP_REST_Request( 'GET', '/bdls/v1/health' );
$health_resp = bdls_dispatch_route( $health_req );
$health_data = $health_resp->get_data();
$health_json = (string) wp_json_encode( $health_data );
bdls_assert_foundation( 200 === $health_resp->get_status(), 'GET /health must return 200 publicly' );
bdls_assert_foundation( true === $health_data['success'], 'GET /health success must be true' );
bdls_assert_foundation( 'ok' === $health_data['data']['status'], 'GET /health status must be ok' );
bdls_assert_foundation( Config::TIMEZONE === $health_data['data']['timezone'], 'GET /health timezone must be Asia/Dhaka' );
bdls_assert_foundation( false === stripos( $health_json, 'bdlocalshop_db' ) && false === stripos( $health_json, ABSPATH ), 'GET /health must not leak internal DB or server paths' );
bdls_assert_foundation( isset( $health_resp->get_headers()['X-RateLimit-Limit'] ), 'GET /health should include X-RateLimit-Limit header' );

// 3. Verify GET /health enforces per-IP rate limiting (30/min).
for ( $i = 2; $i <= 30; $i++ ) {
	$r = bdls_dispatch_route( new WP_REST_Request( 'GET', '/bdls/v1/health' ) );
	bdls_assert_foundation( 200 === $r->get_status(), "Health request #{$i} within 30/min limit should pass" );
}
$health_limited = bdls_dispatch_route( new WP_REST_Request( 'GET', '/bdls/v1/health' ) );
$limited_body   = $health_limited->get_data();
bdls_assert_foundation( 429 === $health_limited->get_status(), '31st GET /health request must be rate limited (429)' );
bdls_assert_foundation( false === $limited_body['success'] && 'bdls_rate_limit_exceeded' === $limited_body['code'], '429 error must match standardized error schema' );
bdls_assert_foundation( isset( $health_limited->get_headers()['Retry-After'] ), '429 response must include Retry-After header' );

// Create keys for protected endpoint testing.
$full_meta_key = $keys->create(
	'Metadata Reader',
	array( 'languages:read', 'categories:read', 'tags:read' ),
	null,
	1
);
$tags_only_key = $keys->create(
	'Tags Only Reader',
	array( 'tags:read' ),
	null,
	1
);

// 4. Missing API key on GET /languages returns normalized 401 envelope.
$unauth_lang = bdls_dispatch_route( new WP_REST_Request( 'GET', '/bdls/v1/languages' ) );
bdls_assert_foundation( 401 === $unauth_lang->get_status(), 'Unauthenticated GET /languages must return 401' );
bdls_assert_foundation( false === $unauth_lang->get_data()['success'] && 'bdls_missing_api_key' === $unauth_lang->get_data()['code'], '401 must have standardized error JSON' );

// 5. Insufficient scope returns normalized 403 envelope.
$forbidden_lang_req = new WP_REST_Request( 'GET', '/bdls/v1/languages' );
$forbidden_lang_req->set_header( Config::API_KEY_HEADER, $tags_only_key['raw_key'] );
$forbidden_lang = bdls_dispatch_route( $forbidden_lang_req );
bdls_assert_foundation( 403 === $forbidden_lang->get_status(), 'Wrong-scope key on GET /languages must return 403' );
bdls_assert_foundation( 'bdls_insufficient_permissions' === $forbidden_lang->get_data()['code'], '403 code must be bdls_insufficient_permissions' );

// 6. Valid GET /languages response.
$lang_req = new WP_REST_Request( 'GET', '/bdls/v1/languages' );
$lang_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$lang_resp = bdls_dispatch_route( $lang_req );
$lang_data = $lang_resp->get_data();
bdls_assert_foundation( 200 === $lang_resp->get_status(), 'Valid GET /languages must return 200' );
bdls_assert_foundation( 'bn' === $lang_data['data']['default_language'], 'Default language must be bn' );
bdls_assert_foundation( 2 === count( $lang_data['data']['languages'] ), 'Two languages (bn, en) must be returned' );
bdls_assert_foundation( '60' === ( $lang_resp->get_headers()['X-RateLimit-Limit'] ?? '' ), 'Authenticated response must expose 60/min X-RateLimit-Limit' );

// 7. Valid GET /categories with pagination & search.
$cat_req = new WP_REST_Request( 'GET', '/bdls/v1/categories' );
$cat_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$cat_req->set_param( 'page', '1' );
$cat_req->set_param( 'per_page', '2' );
$cat_resp = bdls_dispatch_route( $cat_req );
$cat_body = $cat_resp->get_data();
bdls_assert_foundation( 200 === $cat_resp->get_status(), 'Valid GET /categories must return 200' );
bdls_assert_foundation( 2 === count( $cat_body['data']['items'] ), 'per_page=2 should return 2 items' );
bdls_assert_foundation( 3 === $cat_body['data']['pagination']['total'] && 2 === $cat_body['data']['pagination']['total_pages'], 'Pagination totals should match 3 items / 2 pages' );

$cat_search_req = new WP_REST_Request( 'GET', '/bdls/v1/categories' );
$cat_search_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$cat_search_req->set_param( 'search', 'business' );
$cat_search_req->set_param( 'language', 'bn' );
$cat_search_resp = bdls_dispatch_route( $cat_search_req );
$cat_search_body = $cat_search_resp->get_data();
bdls_assert_foundation( 200 === $cat_search_resp->get_status(), 'Filtered GET /categories must return 200' );
bdls_assert_foundation( 1 === count( $cat_search_body['data']['items'] ) && 'local-business-stories' === $cat_search_body['data']['items'][0]['slug'], 'Category search must return matching term' );
bdls_assert_foundation( 'bn' === $cat_search_body['data']['filters']['language'], 'Validated language filter must echo back cleanly' );

// 8. Validation errors (422) on invalid pagination / language.
$bad_page_req = new WP_REST_Request( 'GET', '/bdls/v1/categories' );
$bad_page_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$bad_page_req->set_param( 'page', '0' );
$bad_page_resp = bdls_dispatch_route( $bad_page_req );
bdls_assert_foundation( 422 === $bad_page_resp->get_status() && 'bdls_invalid_pagination' === $bad_page_resp->get_data()['code'], 'Invalid page must return 422 bdls_invalid_pagination' );

$bad_per_page_req = new WP_REST_Request( 'GET', '/bdls/v1/categories' );
$bad_per_page_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$bad_per_page_req->set_param( 'per_page', '150' );
$bad_per_page_resp = bdls_dispatch_route( $bad_per_page_req );
bdls_assert_foundation( 422 === $bad_per_page_resp->get_status() && 'bdls_invalid_pagination' === $bad_per_page_resp->get_data()['code'], 'per_page > 100 must return 422' );

$bad_lang_req = new WP_REST_Request( 'GET', '/bdls/v1/tags' );
$bad_lang_req->set_header( Config::API_KEY_HEADER, $full_meta_key['raw_key'] );
$bad_lang_req->set_param( 'language', 'fr' );
$bad_lang_resp = bdls_dispatch_route( $bad_lang_req );
bdls_assert_foundation( 422 === $bad_lang_resp->get_status() && 'bdls_invalid_language' === $bad_lang_resp->get_data()['code'], 'Unsupported language must return 422 bdls_invalid_language' );

// 9. Valid GET /tags with tags:read scope + permission isolation.
$tag_req = new WP_REST_Request( 'GET', '/bdls/v1/tags' );
$tag_req->set_header( Config::API_KEY_HEADER, $tags_only_key['raw_key'] );
$tag_resp = bdls_dispatch_route( $tag_req );
$tag_body = $tag_resp->get_data();
bdls_assert_foundation( 200 === $tag_resp->get_status(), 'Valid GET /tags must return 200' );
bdls_assert_foundation( 2 === count( $tag_body['data']['items'] ) && 'dhaka' === $tag_body['data']['items'][0]['slug'], 'GET /tags must return sorted post_tag items' );

$forbidden_cat_req = new WP_REST_Request( 'GET', '/bdls/v1/categories' );
$forbidden_cat_req->set_header( Config::API_KEY_HEADER, $tags_only_key['raw_key'] );
$forbidden_cat_resp = bdls_dispatch_route( $forbidden_cat_req );
bdls_assert_foundation( 403 === $forbidden_cat_resp->get_status(), 'tags:read key must get 403 on /categories' );

// 10. Per-key rate limit (60/min) enforcement.
$rate_limiter->reset_bucket( 'key_' . $tags_only_key['id'] );
for ( $k = 1; $k <= 60; $k++ ) {
	$req = new WP_REST_Request( 'GET', '/bdls/v1/tags' );
	$req->set_header( Config::API_KEY_HEADER, $tags_only_key['raw_key'] );
	$res = bdls_dispatch_route( $req );
	bdls_assert_foundation( 200 === $res->get_status(), "Authenticated request #{$k} within 60/min should succeed" );
}
$key_limited_req = new WP_REST_Request( 'GET', '/bdls/v1/tags' );
$key_limited_req->set_header( Config::API_KEY_HEADER, $tags_only_key['raw_key'] );
$key_limited_resp = bdls_dispatch_route( $key_limited_req );
bdls_assert_foundation( 429 === $key_limited_resp->get_status() && 'bdls_rate_limit_exceeded' === $key_limited_resp->get_data()['code'], '61st authenticated request must return 429' );

// 11. normalize_rest_post_dispatch preserves non-bdls routes.
$non_bdls_req  = new WP_REST_Request( 'GET', '/wp/v2/posts' );
$non_bdls_resp = new WP_REST_Response( new WP_Error( 'rest_forbidden', 'Nope', array( 'status' => 403 ) ), 403 );
$untouched     = API_Response::normalize_rest_post_dispatch( $non_bdls_resp, null, $non_bdls_req );
bdls_assert_foundation( $untouched === $non_bdls_resp, 'normalize_rest_post_dispatch must not modify routes outside /bdls/v1' );

// 12. Verify activity logs recorded validation_error and rate_limited alongside successes.
$logged_statuses = array_column( $GLOBALS['wpdb']->logs, 'request_status' );
bdls_assert_foundation( in_array( 'success', $logged_statuses, true ), 'Logs should record successful requests' );
bdls_assert_foundation( in_array( 'validation_error', $logged_statuses, true ), 'Logs should record validation errors' );
bdls_assert_foundation( in_array( 'rate_limited', $logged_statuses, true ), 'Logs should record rate_limited events' );

echo "PASSED: API foundation, health security policy, metadata endpoints, rate limiting, and error normalization assertions succeeded.\n";
