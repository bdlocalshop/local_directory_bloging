<?php
/**
 * Stage 6.5 Article Deletion API (DELETE /articles/{id}) tests.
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
$GLOBALS['bdls_cron_cleared']   = array();
$GLOBALS['bdls_perm_deleted']   = array();
$GLOBALS['bdls_users']          = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin' ),
);
$GLOBALS['bdls_posts']          = array();
$GLOBALS['bdls_post_meta']      = array();
$GLOBALS['bdls_post_terms']     = array();
$GLOBALS['bdls_pll_post_lang']  = array();
$GLOBALS['bdls_pll_trans']      = array();

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_title = '';
		public string $post_name = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_status = 'publish';
		public int $post_author = 1;
		public string $post_date = '';
		public string $post_date_gmt = '';
		public string $post_modified = '';
		public string $post_modified_gmt = '';

		public function __construct( array $props = array() ) {
			foreach ( $props as $k => $v ) {
				if ( property_exists( $this, $k ) ) {
					$this->$k = $v;
				}
			}
		}
	}
}

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		public array $posts = array();
		public int $found_posts = 0;
		public int $max_num_pages = 0;

		public function __construct( array $args = array() ) {
			$status  = (string) ( $args['post_status'] ?? 'publish' );
			$matched = array_values(
				array_filter(
					$GLOBALS['bdls_posts'],
					static function ( WP_Post $p ) use ( $status ): bool {
						if ( 'post' !== $p->post_type ) {
							return false;
						}
						if ( 'any' === $status ) {
							return 'trash' !== $p->post_status;
						}
						return $p->post_status === $status;
					}
				)
			);
			$this->found_posts   = count( $matched );
			$this->max_num_pages = $this->found_posts > 0 ? 1 : 0;
			$this->posts         = $matched;
		}
	}
}

class BDLS_Delete_Test_WPDB {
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

$GLOBALS['wpdb'] = new BDLS_Delete_Test_WPDB();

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
		private string $body   = '';
		private array $params  = array();

		public function __construct( string $method = 'DELETE', string $route = '/bdls/v1/articles/101' ) {
			$this->method = strtoupper( $method );
			$this->route  = $route;
		}
		public function set_header( string $name, string $value ): void {
			$this->headers[ strtolower( $name ) ] = $value;
		}
		public function get_header( string $name ): ?string {
			return $this->headers[ strtolower( $name ) ] ?? null;
		}
		public function set_param( string $name, $value ): void {
			$this->params[ $name ] = $value;
		}
		public function get_param( string $name ) {
			return $this->params[ $name ] ?? null;
		}
		public function set_body( string $raw ): void {
			$this->body = $raw;
		}
		public function get_body(): string {
			return $this->body;
		}
		public function get_json_params(): ?array {
			if ( '' === trim( $this->body ) ) {
				return null;
			}
			$decoded = json_decode( $this->body, true );
			return ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) ? $decoded : null;
		}
		public function get_body_params(): array {
			return array();
		}
		public function get_params(): array {
			return $this->params;
		}
		public function get_query_params(): array {
			return array();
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
			return is_wp_error( $this->data ) ? $this->data : null;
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
function sanitize_title( string $title ): string {
	return trim( (string) preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( trim( $title ) ) ), '-' );
}
function absint( $maybeint ): int {
	return abs( (int) $maybeint );
}
function wp_json_encode( $data, int $flags = 0 ) {
	return json_encode( $data, $flags );
}
function get_option( string $option, $default = false ) {
	return $GLOBALS['bdls_options'][ $option ] ?? $default;
}
function wp_timezone(): DateTimeZone {
	return new DateTimeZone( (string) get_option( 'timezone_string', 'Asia/Dhaka' ) );
}
function get_transient( string $key ) {
	return $GLOBALS['bdls_transients'][ $key ]['value'] ?? false;
}
function set_transient( string $key, $value, int $expiration = 0 ): bool {
	$GLOBALS['bdls_transients'][ $key ] = array( 'value' => $value, 'expires' => time() + $expiration );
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
function get_post( int $post_id ) {
	return $GLOBALS['bdls_posts'][ $post_id ] ?? null;
}
function wp_trash_post( int $post_id ) {
	if ( ! isset( $GLOBALS['bdls_posts'][ $post_id ] ) ) {
		return false;
	}
	$GLOBALS['bdls_posts'][ $post_id ]->post_status = 'trash';
	return $GLOBALS['bdls_posts'][ $post_id ];
}
function wp_delete_post( int $post_id, bool $force_delete = false ) {
	$GLOBALS['bdls_perm_deleted'][] = $post_id;
	unset( $GLOBALS['bdls_posts'][ $post_id ] );
	return true;
}
function wp_clear_scheduled_hook( string $hook, array $args = array() ): void {
	$GLOBALS['bdls_cron_cleared'][] = array( 'hook' => $hook, 'args' => $args );
}
function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
	return $single ? '' : array();
}
function get_post_thumbnail_id( int $post_id ): int {
	return 0;
}
function wp_get_post_categories( int $post_id, array $args = array() ): array {
	return array();
}
function wp_get_post_tags( int $post_id, array $args = array() ): array {
	return array();
}
function get_permalink( int $post_id ): string {
	$post = $GLOBALS['bdls_posts'][ $post_id ] ?? null;
	return $post ? 'https://bdlocalshop.com/' . $post->post_name . '/' : '';
}
function wp_get_attachment_url( int $id ): string {
	return '';
}
function get_post_mime_type( int $id ): string {
	return '';
}
function wp_basename( string $path ): string {
	return basename( $path );
}
function pll_languages_list( array $args = array() ): array {
	return array();
}
function pll_get_post_language( int $id, string $field = 'slug' ): ?string {
	return null;
}
function pll_get_post_translations( int $id ): array {
	return array();
}

require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-config.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-errors.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/class-logger.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-language-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-media-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-scheduling-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-seo-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-validation-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-core/includes/services/class-article-service.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-permissions.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-key-repository.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-log-repository.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-rate-limiter.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-idempotency-store.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-api-response.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/class-auth-middleware.php';
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/rest/class-articles-controller.php';

function bdls_core() {
	static $container = null;
	if ( null === $container ) {
		$container = new class {
			private \BDLS\Core\Services\Language_Service $languages;
			private \BDLS\Core\Services\Media_Service $media;
			private \BDLS\Core\Services\Scheduling_Service $scheduling;
			private \BDLS\Core\Services\SEO_Service $seo;
			private \BDLS\Core\Services\Validation_Service $validation;
			private \BDLS\Core\Services\Article_Service $articles;

			public function __construct() {
				$this->languages  = new \BDLS\Core\Services\Language_Service();
				$this->media      = new \BDLS\Core\Services\Media_Service();
				$this->scheduling = new \BDLS\Core\Services\Scheduling_Service();
				$this->seo        = new \BDLS\Core\Services\SEO_Service();
				$this->validation = new \BDLS\Core\Services\Validation_Service( $this->languages, $this->media, $this->scheduling );
				$this->articles   = new \BDLS\Core\Services\Article_Service( $this->validation, $this->languages, $this->media, $this->scheduling, $this->seo );
			}
			public function languages(): \BDLS\Core\Services\Language_Service {
				return $this->languages;
			}
			public function scheduling(): \BDLS\Core\Services\Scheduling_Service {
				return $this->scheduling;
			}
			public function articles(): \BDLS\Core\Services\Article_Service {
				return $this->articles;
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
use BDLS\PublishingAPI\Idempotency_Store;
use BDLS\PublishingAPI\Rate_Limiter;
use BDLS\PublishingAPI\Rest\Articles_Controller;

function bdls_assert_del( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_dispatch_item_method( string $method, int $id, ?string $api_key, array $params = array(), string $raw_body = '' ): WP_REST_Response {
	$route_key = '/bdls/v1/articles/(?P<id>\d+)';
	$req       = new WP_REST_Request( $method, '/bdls/v1/articles/' . $id );
	$req->set_param( 'id', (string) $id );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	if ( '' !== $raw_body ) {
		$req->set_body( $raw_body );
	}

	$route = null;
	foreach ( $GLOBALS['bdls_rest_routes'][ $route_key ] as $ep ) {
		if ( strtoupper( $method ) === ( $ep['methods'] ?? '' ) ) {
			$route = $ep;
			break;
		}
	}
	bdls_assert_del( is_array( $route ), "{$method} route on {$route_key} must exist" );

	$perm = call_user_func( $route['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}

	$resp = call_user_func( $route['callback'], $req );
	return API_Response::normalize_rest_post_dispatch( $resp, null, $req );
}

function bdls_dispatch_list( ?string $api_key, array $params = array() ): WP_REST_Response {
	$req = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	$route = $GLOBALS['bdls_rest_routes']['/bdls/v1/articles'][0];
	$perm  = call_user_func( $route['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}
	return API_Response::normalize_rest_post_dispatch( call_user_func( $route['callback'], $req ), null, $req );
}

// Seed articles: 101 published, 102 scheduled future, 200 attachment.
$GLOBALS['bdls_posts'][101] = new WP_Post(
	array(
		'ID'          => 101,
		'post_type'   => 'post',
		'post_title'  => 'Published Local Business',
		'post_name'   => 'published-local-business',
		'post_status' => 'publish',
		'post_date'   => '2026-12-10 10:00:00',
		'post_date_gmt'=> '2026-12-10 04:00:00',
	)
);
$GLOBALS['bdls_posts'][102] = new WP_Post(
	array(
		'ID'          => 102,
		'post_type'   => 'post',
		'post_title'  => 'Scheduled Story',
		'post_name'   => 'scheduled-story',
		'post_status' => 'future',
		'post_date'   => '2027-02-01 10:00:00',
		'post_date_gmt'=> '2027-02-01 04:00:00',
	)
);
$GLOBALS['bdls_posts'][200] = new WP_Post(
	array(
		'ID'          => 200,
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
	)
);

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys       = new API_Key_Repository();
$logs       = new API_Log_Repository();
$auth       = new Auth_Middleware( $keys, $logs, new Rate_Limiter() );
$controller = new Articles_Controller( $auth, $logs, new Idempotency_Store() );
$controller->register_routes();

$no_del_key = $keys->create( 'Read Update Only', array( 'articles:read', 'articles:update' ), null, 1 );
$full_key   = $keys->create( 'Full Deleter Key', array( 'articles:read', 'articles:update', 'articles:delete' ), null, 1 );

// 1. Auth & permission enforcement.
bdls_assert_del( 401 === bdls_dispatch_item_method( 'DELETE', 101, null )->get_status(), 'Unauthenticated DELETE must return 401' );
bdls_assert_del( 403 === bdls_dispatch_item_method( 'DELETE', 101, $no_del_key['raw_key'] )->get_status(), 'Key without articles:delete must return 403' );
bdls_assert_del( 'publish' === $GLOBALS['bdls_posts'][101]->post_status, 'Rejected DELETE must not modify post' );

// 2. Reject permanent deletion attempts (?force=true or body force=true).
$r_force_q = bdls_dispatch_item_method( 'DELETE', 101, $full_key['raw_key'], array( 'force' => 'true' ) );
bdls_assert_del( 422 === $r_force_q->get_status() && 'bdls_permanent_delete_disabled' === $r_force_q->get_data()['code'], '?force=true must return 422 bdls_permanent_delete_disabled' );
$r_force_b = bdls_dispatch_item_method( 'DELETE', 101, $full_key['raw_key'], array(), '{"force":true}' );
bdls_assert_del( 422 === $r_force_b->get_status() && 'bdls_permanent_delete_disabled' === $r_force_b->get_data()['code'], 'JSON force=true must return 422' );
bdls_assert_del( empty( $GLOBALS['bdls_perm_deleted'] ) && 'publish' === $GLOBALS['bdls_posts'][101]->post_status, 'Force rejection must never delete or trash post' );

// 3. Move published article 101 to WordPress trash cleanly.
$r_del_1 = bdls_dispatch_item_method( 'DELETE', 101, $full_key['raw_key'] );
$d_del_1 = $r_del_1->get_data()['data'];
bdls_assert_del( 200 === $r_del_1->get_status(), 'DELETE /articles/101 must return 200' );
bdls_assert_del( 101 === $d_del_1['id'] && 'trash' === $d_del_1['status'] && false === $d_del_1['already_trashed'], 'Response must show id=101, status=trash, already_trashed=false' );
bdls_assert_del( isset( $GLOBALS['bdls_posts'][101] ) && 'trash' === $GLOBALS['bdls_posts'][101]->post_status, 'Post 101 must remain in WordPress with post_status=trash (never permanently deleted)' );
bdls_assert_del( empty( $GLOBALS['bdls_perm_deleted'] ), 'wp_delete_post must never be called' );

// 4. Activity log recorded for DELETE with post_id=101.
$del_logs = array_values(
	array_filter(
		$GLOBALS['wpdb']->logs,
		static fn( $row ) => 'DELETE' === $row['http_method'] && 'success' === $row['request_status'] && 101 === (int) $row['post_id']
	)
);
bdls_assert_del( ! empty( $del_logs ), 'DELETE operation must be recorded in API activity logs with post_id=101' );

// 5. Trashed article handling across GET /articles, GET /articles/{id}, PUT /articles/{id}, and repeat DELETE.
$r_pub_list = bdls_dispatch_list( $full_key['raw_key'] );
bdls_assert_del( 0 === $r_pub_list->get_data()['data']['pagination']['total'], 'Trashed article 101 must be excluded from default published GET /articles' );

$r_any_list = bdls_dispatch_list( $full_key['raw_key'], array( 'status' => 'any' ) );
bdls_assert_del( 1 === $r_any_list->get_data()['data']['pagination']['total'] && 102 === $r_any_list->get_data()['data']['items'][0]['id'], 'Trashed article 101 must be excluded from status=any' );

$r_trash_list = bdls_dispatch_list( $full_key['raw_key'], array( 'status' => 'trash' ) );
bdls_assert_del( 1 === $r_trash_list->get_data()['data']['pagination']['total'] && 101 === $r_trash_list->get_data()['data']['items'][0]['id'], 'Trashed article 101 must appear under status=trash for authorized clients' );

$r_get_trashed = bdls_dispatch_item_method( 'GET', 101, $full_key['raw_key'] );
bdls_assert_del( 200 === $r_get_trashed->get_status() && 'trash' === $r_get_trashed->get_data()['data']['status'], 'Authorized GET /articles/101 returns status=trash' );

$r_put_trashed = bdls_dispatch_item_method( 'PUT', 101, $full_key['raw_key'], array(), '{"title":"Nope"}' );
bdls_assert_del( 409 === $r_put_trashed->get_status() && 'bdls_article_trashed' === $r_put_trashed->get_data()['code'], 'Updating trashed article 101 must return 409 bdls_article_trashed' );

$r_del_repeat = bdls_dispatch_item_method( 'DELETE', 101, $full_key['raw_key'] );
bdls_assert_del( 200 === $r_del_repeat->get_status() && true === $r_del_repeat->get_data()['data']['already_trashed'] && empty( $GLOBALS['bdls_perm_deleted'] ), 'Repeating DELETE on already-trashed article stays safe and never permanently deletes' );

// 6. Trashing a scheduled article clears publish_future_post cron hook cleanly.
$GLOBALS['bdls_cron_cleared'] = array();
$r_del_future = bdls_dispatch_item_method( 'DELETE', 102, $full_key['raw_key'] );
bdls_assert_del( 200 === $r_del_future->get_status() && 'trash' === $GLOBALS['bdls_posts'][102]->post_status, 'Scheduled article 102 must move to trash' );
bdls_assert_del( ! empty( $GLOBALS['bdls_cron_cleared'] ) && array( 102 ) === $GLOBALS['bdls_cron_cleared'][0]['args'], 'Trashing scheduled article must clear publish_future_post cron' );

// 7. Missing post ID or non-post attachment ID -> 404.
bdls_assert_del( 404 === bdls_dispatch_item_method( 'DELETE', 99999, $full_key['raw_key'] )->get_status(), 'Non-existent article must return 404' );
bdls_assert_del( 404 === bdls_dispatch_item_method( 'DELETE', 200, $full_key['raw_key'] )->get_status(), 'Attachment ID must return 404 on DELETE /articles/{id}' );

echo "PASSED: Stage 6.5 DELETE /articles/{id} trash-only behavior, permission checks, activity logs, cron cleanup, and trashed article handling succeeded.\n";
