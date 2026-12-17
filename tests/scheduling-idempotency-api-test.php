<?php
/**
 * Stage 6.7 Scheduling (Asia/Dhaka ISO 8601) and Idempotency retention/duplicate-prevention tests.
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
$GLOBALS['bdls_options']        = array(
	'timezone_string'   => 'Asia/Dhaka',
	'bdls_core_settings'=> array( 'idempotency_retention_hours' => 24 ),
);
$GLOBALS['bdls_transients']     = array();
$GLOBALS['bdls_rest_routes']    = array();
$GLOBALS['bdls_env_type']       = 'local';
$GLOBALS['bdls_is_ssl']         = false;
$GLOBALS['bdls_current_user']   = 0;
$GLOBALS['bdls_cron_cleared']   = array();
$GLOBALS['bdls_users']          = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin' ),
);
$GLOBALS['bdls_posts']          = array();
$GLOBALS['bdls_next_post_id']   = 500;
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
		public string $post_status = 'draft';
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

class BDLS_Stage67_Test_WPDB {
	public string $prefix  = 'bdls_';
	public string $options = 'bdls_options';
	public int $insert_id  = 0;
	public array $keys     = array();
	public array $logs     = array();
	public array $option_rows = array();
	private int $next_key  = 1;
	private int $next_log  = 1;

	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}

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

	public function get_col( string $query ): array {
		$unescaped = str_replace( '\\', '', $query );
		if ( false !== strpos( $unescaped, '_transient_timeout_bdls_idem_' ) && preg_match( '/<\s*(\d+)/', $unescaped, $m ) ) {
			$now     = (int) $m[1];
			$expired = array();
			foreach ( $this->option_rows as $opt_name => $opt_val ) {
				if ( 0 === strpos( $opt_name, '_transient_timeout_bdls_idem_' ) && (int) $opt_val < $now ) {
					$expired[] = $opt_name;
				}
			}
			return $expired;
		}
		return array();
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

$GLOBALS['wpdb'] = new BDLS_Stage67_Test_WPDB();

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

		public function __construct( string $method = 'POST', string $route = '/bdls/v1/articles' ) {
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
function sanitize_textarea_field( string $str ): string {
	return trim( strip_tags( $str ) );
}
function sanitize_title( string $title ): string {
	return trim( (string) preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( trim( $title ) ) ), '-' ) ?: 'item';
}
function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}
function wp_kses_post( string $content ): string {
	return $content;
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
	$exp = $expiration > 0 ? time() + $expiration : 0;
	$GLOBALS['bdls_transients'][ $key ] = array( 'value' => $value, 'expires' => $exp );
	$GLOBALS['wpdb']->option_rows[ '_transient_' . $key ]         = $value;
	$GLOBALS['wpdb']->option_rows[ '_transient_timeout_' . $key ] = $exp;
	return true;
}
function delete_transient( string $key ): bool {
	$existed = isset( $GLOBALS['bdls_transients'][ $key ] ) || isset( $GLOBALS['wpdb']->option_rows[ '_transient_' . $key ] );
	unset( $GLOBALS['bdls_transients'][ $key ] );
	unset( $GLOBALS['wpdb']->option_rows[ '_transient_' . $key ] );
	unset( $GLOBALS['wpdb']->option_rows[ '_transient_timeout_' . $key ] );
	return $existed;
}
function register_rest_route( string $namespace, string $route, array $args ): bool {
	$GLOBALS['bdls_rest_routes'][ '/' . trim( $namespace, '/' ) . $route ] = $args;
	return true;
}
function rest_url( string $path = '' ): string {
	return 'https://bdlocalshop.com/wp-json/' . ltrim( $path, '/' );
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
function wp_insert_post( array $postarr, bool $wp_error = false ) {
	$id  = ++$GLOBALS['bdls_next_post_id'];
	$now = gmdate( 'Y-m-d H:i:s' );
	$GLOBALS['bdls_posts'][ $id ] = new WP_Post(
		array(
			'ID'                => $id,
			'post_type'         => 'post',
			'post_title'        => (string) ( $postarr['post_title'] ?? '' ),
			'post_name'         => sanitize_title( (string) ( $postarr['post_title'] ?? '' ) ) . '-' . $id,
			'post_content'      => (string) ( $postarr['post_content'] ?? '' ),
			'post_status'       => (string) ( $postarr['post_status'] ?? 'draft' ),
			'post_date'         => (string) ( $postarr['post_date'] ?? $now ),
			'post_date_gmt'     => (string) ( $postarr['post_date_gmt'] ?? '0000-00-00 00:00:00' ),
			'post_modified'     => $now,
			'post_modified_gmt' => $now,
		)
	);
	return $id;
}
function wp_update_post( array $postarr, bool $wp_error = false ) {
	$id   = (int) ( $postarr['ID'] ?? 0 );
	$post = $GLOBALS['bdls_posts'][ $id ];
	foreach ( array( 'post_title', 'post_content', 'post_status', 'post_date', 'post_date_gmt' ) as $prop ) {
		if ( array_key_exists( $prop, $postarr ) ) {
			$post->$prop = (string) $postarr[ $prop ];
		}
	}
	return $id;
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
	$p = $GLOBALS['bdls_posts'][ $post_id ] ?? null;
	return $p ? 'https://bdlocalshop.com/' . $p->post_name . '/' : '';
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

function bdls_assert_si( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_call_articles( string $method, string $route_key, string $actual_route, string $api_key, array $body, array $headers = array(), array $params = array() ): WP_REST_Response {
	$req = new WP_REST_Request( $method, $actual_route );
	$req->set_header( Config::API_KEY_HEADER, $api_key );
	foreach ( $headers as $k => $v ) {
		$req->set_header( $k, $v );
	}
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	$req->set_body( (string) wp_json_encode( $body ) );

	$route = null;
	foreach ( $GLOBALS['bdls_rest_routes'][ $route_key ] as $ep ) {
		if ( strtoupper( $method ) === ( $ep['methods'] ?? '' ) ) {
			$route = $ep;
			break;
		}
	}
	bdls_assert_si( is_array( $route ), "{$method} handler missing" );

	$perm = call_user_func( $route['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}

	return API_Response::normalize_rest_post_dispatch( call_user_func( $route['callback'], $req ), null, $req );
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys        = new API_Key_Repository();
$logs        = new API_Log_Repository();
$idempotency = new Idempotency_Store();
$auth        = new Auth_Middleware( $keys, $logs, new Rate_Limiter() );
$controller  = new Articles_Controller( $auth, $logs, $idempotency );
$controller->register_routes();

$key_full = $keys->create( 'Scheduler & Idempotency Key', array( 'articles:create', 'articles:update', 'articles:publish', 'articles:schedule', 'articles:read' ), null, 1 );
$key_b    = $keys->create( 'Second Client Key', array( 'articles:create', 'articles:read' ), null, 1 );
$key_upd_only = $keys->create( 'Update Only Without Schedule', array( 'articles:update' ), null, 1 );

// 1. Scheduling with UTC 'Z' ISO 8601 converts cleanly to Asia/Dhaka (+06:00).
$utc_future_ts  = time() + 10800; // +3 hours UTC.
$utc_future_iso = gmdate( 'Y-m-d\TH:i:s\Z', $utc_future_ts );
$expected_dhaka = ( new DateTimeImmutable( '@' . $utc_future_ts ) )->setTimezone( new DateTimeZone( 'Asia/Dhaka' ) );

$r_sched = bdls_call_articles(
	'POST',
	'/bdls/v1/articles',
	'/bdls/v1/articles',
	$key_full['raw_key'],
	array(
		'title'        => 'UTC Normalized to Dhaka',
		'content'      => '<p>Scheduled article.</p>',
		'status'       => 'future',
		'scheduled_at' => $utc_future_iso,
	)
);
$d_sched = $r_sched->get_data()['data'];
bdls_assert_si( 201 === $r_sched->get_status() && 'future' === $d_sched['status'], 'Scheduling with ISO 8601 Z suffix must return 201' );
$sched_id = (int) $d_sched['id'];
bdls_assert_si( $expected_dhaka->format( 'Y-m-d H:i:s' ) === $GLOBALS['bdls_posts'][ $sched_id ]->post_date, 'post_date must reflect Asia/Dhaka local wall clock' );
bdls_assert_si( gmdate( 'Y-m-d H:i:s', $utc_future_ts ) === $GLOBALS['bdls_posts'][ $sched_id ]->post_date_gmt, 'post_date_gmt must reflect UTC' );
bdls_assert_si( $expected_dhaka->format( DateTimeInterface::ATOM ) === $d_sched['scheduled_at'], 'Response scheduled_at must be ISO 8601 +06:00' );

// 2. Reschedule via PUT omitting status (sending only scheduled_at).
$dhaka_plus_8 = ( new DateTimeImmutable( '+8 hours', new DateTimeZone( 'Asia/Dhaka' ) ) );
$r_resched    = bdls_call_articles(
	'PUT',
	'/bdls/v1/articles/(?P<id>\d+)',
	'/bdls/v1/articles/' . $sched_id,
	$key_full['raw_key'],
	array( 'scheduled_at' => $dhaka_plus_8->format( DateTimeInterface::ATOM ) ),
	array(),
	array( 'id' => (string) $sched_id )
);
bdls_assert_si( 200 === $r_resched->get_status() && 'future' === $r_resched->get_data()['data']['status'], 'Rescheduling by scheduled_at alone must succeed' );
bdls_assert_si( $dhaka_plus_8->format( 'Y-m-d H:i:s' ) === $GLOBALS['bdls_posts'][ $sched_id ]->post_date, 'Rescheduled post_date must update accurately' );

// 3. Cancellation via scheduled_at=null enforces articles:schedule, moves back to draft, clears cron & scheduled_at.
$r_forbid_null = bdls_call_articles(
	'PUT',
	'/bdls/v1/articles/(?P<id>\d+)',
	'/bdls/v1/articles/' . $sched_id,
	$key_upd_only['raw_key'],
	array( 'scheduled_at' => null ),
	array(),
	array( 'id' => (string) $sched_id )
);
bdls_assert_si( 403 === $r_forbid_null->get_status(), 'Clearing scheduled_at on future post without articles:schedule must return 403' );

$GLOBALS['bdls_cron_cleared'] = array();
$r_cancel_null = bdls_call_articles(
	'PUT',
	'/bdls/v1/articles/(?P<id>\d+)',
	'/bdls/v1/articles/' . $sched_id,
	$key_full['raw_key'],
	array( 'scheduled_at' => null ),
	array(),
	array( 'id' => (string) $sched_id )
);
bdls_assert_si( 200 === $r_cancel_null->get_status() && 'draft' === $r_cancel_null->get_data()['data']['status'], 'scheduled_at=null on future post must cancel to draft' );
bdls_assert_si( null === $r_cancel_null->get_data()['data']['scheduled_at'], 'Cancelled post must expose scheduled_at=null' );
bdls_assert_si( ! empty( $GLOBALS['bdls_cron_cleared'] ), 'Cancelling schedule via scheduled_at=null must clear cron event' );

// 4. Retention policy validation (default 24h, clamped 1..168h).
bdls_assert_si( 86400 === $idempotency->get_retention_seconds(), 'Default idempotency retention policy must be 24 hours (86400s)' );
$GLOBALS['bdls_options']['bdls_core_settings']['idempotency_retention_hours'] = 500;
bdls_assert_si( 168 * 3600 === $idempotency->get_retention_seconds(), 'Retention policy must clamp upper bound to 168 hours (7 days)' );
$GLOBALS['bdls_options']['bdls_core_settings']['idempotency_retention_hours'] = 24;

// 5. Idempotency repeated retries, conflict detection, concurrent lock, expiration & pruning.
$base_payload = array(
	'title'   => 'Reliable Idempotent Article',
	'content' => '<p>Retry safe.</p>',
	'status'  => 'draft',
);
$r1 = bdls_call_articles(
	'POST',
	'/bdls/v1/articles',
	'/bdls/v1/articles',
	$key_full['raw_key'],
	$base_payload,
	array( 'Idempotency-Key' => 'retry-chain-01' )
);
bdls_assert_si( 201 === $r1->get_status() && '86400' === ( $r1->get_headers()['X-BDLS-Idempotency-Retention'] ?? '' ), 'Initial idempotent POST returns 201 + retention header' );
$first_id = (int) $r1->get_data()['data']['id'];

for ( $attempt = 2; $attempt <= 4; $attempt++ ) {
	$r_rep = bdls_call_articles(
		'POST',
		'/bdls/v1/articles',
		'/bdls/v1/articles',
		$key_full['raw_key'],
		$base_payload,
		array( 'Idempotency-Key' => 'retry-chain-01' )
	);
	bdls_assert_si( 200 === $r_rep->get_status() && $first_id === (int) $r_rep->get_data()['data']['id'], "Retry attempt #{$attempt} must return 200 with original ID" );
}

// Payload difference -> 409 conflict.
$r_diff = bdls_call_articles(
	'POST',
	'/bdls/v1/articles',
	'/bdls/v1/articles',
	$key_full['raw_key'],
	array_merge( $base_payload, array( 'status' => 'pending' ) ),
	array( 'Idempotency-Key' => 'retry-chain-01' )
);
bdls_assert_si( 409 === $r_diff->get_status() && 'bdls_idempotency_conflict' === $r_diff->get_data()['code'], 'Changed status on reused Idempotency-Key must return 409' );

// Concurrent in-flight lock collision -> 409 bdls_idempotency_in_progress.
bdls_assert_si( $idempotency->acquire_lock( (int) $key_full['id'], 'POST', '/bdls/v1/articles', 'inflight-key-01' ), 'Lock acquisition must succeed initially' );
$r_inflight = bdls_call_articles(
	'POST',
	'/bdls/v1/articles',
	'/bdls/v1/articles',
	$key_full['raw_key'],
	$base_payload,
	array( 'Idempotency-Key' => 'inflight-key-01' )
);
bdls_assert_si( 409 === $r_inflight->get_status() && 'bdls_idempotency_in_progress' === $r_inflight->get_data()['code'], 'Concurrent duplicate in-flight key must return 409 bdls_idempotency_in_progress' );
$idempotency->release_lock( (int) $key_full['id'], 'POST', '/bdls/v1/articles', 'inflight-key-01' );

// Simulate expired retention entry and verify lookup evicts it and purge_expired prunes expired rows.
set_transient( 'bdls_idem_expiredtest123', array( 'request_hash' => 'abc', 'post_id' => 999, 'expires_at' => time() - 60 ), 0 );
$GLOBALS['wpdb']->option_rows['_transient_timeout_bdls_idem_expiredtest123'] = time() - 60;
$purged = $idempotency->purge_expired();
bdls_assert_si( $purged >= 1 && false === get_transient( 'bdls_idem_expiredtest123' ), 'purge_expired() must prune expired idempotency transients' );

// Same Idempotency-Key across a second API key remains isolated and does not collide.
$r_other = bdls_call_articles(
	'POST',
	'/bdls/v1/articles',
	'/bdls/v1/articles',
	$key_b['raw_key'],
	$base_payload,
	array( 'Idempotency-Key' => 'retry-chain-01' )
);
bdls_assert_si( 201 === $r_other->get_status() && (int) $r_other->get_data()['data']['id'] !== $first_id, 'Different API keys must keep separate idempotency scopes' );

echo "PASSED: Stage 6.7 scheduling (Asia/Dhaka ISO 8601, reschedule, cancel) and idempotency (retries, retention, lock, conflicts, purge) succeeded.\n";
