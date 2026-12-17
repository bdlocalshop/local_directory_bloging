<?php
/**
 * Stage 5.3 Reusable Authentication Middleware tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

$GLOBALS['wp_version']        = '7.2';
$GLOBALS['bdls_options']      = array( 'timezone_string' => 'Asia/Dhaka' );
$GLOBALS['bdls_env_type']     = 'local';
$GLOBALS['bdls_is_ssl']       = false;
$GLOBALS['bdls_current_user'] = 0;
$GLOBALS['bdls_users']        = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin' ),
);

class BDLS_Auth_Test_WPDB {
	public string $prefix = 'bdls_';
	public int $insert_id = 0;
	public array $keys = array();
	public array $logs = array();
	private int $next_key = 1;
	private int $next_log = 1;

	public function prepare( string $query, ...$args ): string {
		$flat = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
		$i = 0;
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
			$id = $this->next_key++;
			$data['id'] = $id;
			$this->keys[ $id ] = $data;
			$this->insert_id = $id;
			return 1;
		}
		if ( false !== strpos( $table, 'bdls_api_logs' ) ) {
			$id = $this->next_log++;
			$data['id'] = $id;
			$this->logs[ $id ] = $data;
			$this->insert_id = $id;
			return 1;
		}
		return false;
	}

	public function get_row( string $sql, string $output = ARRAY_A ) {
		if ( preg_match( "/key_hash = '([^']+)'/", $sql, $m ) ) {
			foreach ( $this->keys as $row ) {
				if ( ( $row['key_hash'] ?? '' ) === $m[1] ) {
					return $row;
				}
			}
		}
		return null;
	}

	public function get_results( string $sql, string $output = ARRAY_A ): array {
		return array_reverse( array_values( $this->logs ) );
	}

	public function get_var( string $sql ) {
		return count( $this->logs );
	}

	public function query( string $sql ) {
		if ( preg_match( "/SET revoked_at = '([^']+)' WHERE id = (\d+)/", $sql, $m ) ) {
			$id = (int) $m[2];
			if ( isset( $this->keys[ $id ] ) && null === $this->keys[ $id ]['revoked_at'] ) {
				$this->keys[ $id ]['revoked_at'] = $m[1];
				return 1;
			}
		}
		return 0;
	}

	public function update( string $table, array $data, array $where, array $f = array(), array $wf = array() ) {
		$id = (int) ( $where['id'] ?? 0 );
		if ( isset( $this->keys[ $id ] ) ) {
			$this->keys[ $id ] = array_merge( $this->keys[ $id ], $data );
			return 1;
		}
		return 0;
	}
}

$GLOBALS['wpdb'] = new BDLS_Auth_Test_WPDB();

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private $data;
		public function __construct( string $c = '', string $m = '', $d = '' ) {
			$this->code = $c; $this->message = $m; $this->data = $d;
		}
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private string $method;
		private string $route;
		private array $headers = array();
		private array $query   = array();

		public function __construct( string $method = 'GET', string $route = '/bdls/v1/articles' ) {
			$this->method = $method;
			$this->route  = $route;
		}
		public function set_header( string $name, string $value ): void {
			$this->headers[ strtolower( $name ) ] = $value;
		}
		public function get_header( string $name ): ?string {
			return $this->headers[ strtolower( $name ) ] ?? null;
		}
		public function set_query_params( array $params ): void { $this->query = $params; }
		public function get_query_params(): array { return $this->query; }
		public function get_route(): string { return $this->route; }
		public function get_method(): string { return $this->method; }
	}
}

function is_wp_error( $t ): bool { return $t instanceof WP_Error; }
function plugin_dir_path( string $f ): string { return rtrim( dirname( $f ), '/\\' ) . '/'; }
function plugin_dir_url( string $f ): string { return 'http://localhost/BDLocalShop/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }
function plugin_basename( string $f ): string { return basename( dirname( $f ) ) . '/' . basename( $f ); }
function register_activation_hook( string $f, callable $cb ): void {}
function register_deactivation_hook( string $f, callable $cb ): void {}
function add_action( string $t, callable $cb, int $p = 10, int $a = 1 ): void {}
function do_action( string $t, ...$a ): void {}
function load_plugin_textdomain( string $d, bool $dep = false, string $p = '' ): bool { return true; }
function wp_json_encode( $d, int $f = 0 ) { return json_encode( $d, $f ); }
function wp_timezone(): DateTimeZone { return new DateTimeZone( 'Asia/Dhaka' ); }
function wp_get_environment_type(): string { return $GLOBALS['bdls_env_type']; }
function is_ssl(): bool { return $GLOBALS['bdls_is_ssl']; }
function __( string $v, string $d = 'default' ): string { return $v; }
function esc_html__( string $v, string $d = 'default' ): string { return $v; }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_key( string $v ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $v ) ); }
function get_option( string $n, $d = false ) { return $GLOBALS['bdls_options'][ $n ] ?? $d; }
function add_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function update_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function get_userdata( int $id ) { return $GLOBALS['bdls_users'][ $id ] ?? false; }
function wp_set_current_user( int $id ): void { $GLOBALS['bdls_current_user'] = $id; }

function bdls_assert( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$msg}\n" );
		exit( 1 );
	}
	echo "[PASS] {$msg}\n";
}

require_once dirname( __DIR__ ) . '/wp-content/plugins/bdls-core/bdls-core.php';
require_once dirname( __DIR__ ) . '/wp-content/plugins/bdls-publishing-api/bdls-publishing-api.php';

bdls_core()->boot();
$api = bdls_publishing_api();
$api->boot();
$auth = $api->auth();

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

// Create keys for testing.
$valid_key = $api->keys()->create( 'Valid Client', array( 'articles:create', 'articles:read' ), '2029-01-01', 1 );
$revoked_key = $api->keys()->create( 'Revoked Client', array( 'articles:read' ), null, 1 );
$api->keys()->revoke( $revoked_key['id'] );

$expired_key = $api->keys()->create( 'Expired Client', array( 'articles:read' ), '2029-01-01', 1 );
$GLOBALS['wpdb']->keys[ $expired_key['id'] ]['expires_at'] = '2020-01-01 00:00:00';

$orphan_key = $api->keys()->create( 'Orphan Client', array( 'articles:read' ), null, 999 );

// 1. Reject missing credentials.
$req_missing = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$res_missing = $auth->authorize( $req_missing, array( 'articles:read' ) );
bdls_assert(
	is_wp_error( $res_missing )
	&& 'bdls_missing_api_key' === $res_missing->get_error_code()
	&& 401 === $res_missing->get_error_data()['status'],
	'1. Rejects missing X-BDLS-API-Key header with 401'
);

// 2. Reject credentials in URL query parameters.
$req_query = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_query->set_query_params( array( 'api_key' => $valid_key['raw_key'] ) );
$res_query = $auth->authorize( $req_query, array( 'articles:read' ) );
bdls_assert(
	is_wp_error( $res_query ) && 'bdls_insecure_credential_transport' === $res_query->get_error_code(),
	'2. Rejects API key passed in URL query string'
);

// 3. Enforce HTTPS in production.
$GLOBALS['bdls_env_type'] = 'production';
$GLOBALS['bdls_is_ssl']   = false;
$req_http_prod = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_http_prod->set_header( 'X-BDLS-API-Key', $valid_key['raw_key'] );
$res_http_prod = $auth->authorize( $req_http_prod, array( 'articles:read' ) );
bdls_assert(
	is_wp_error( $res_http_prod ) && 'bdls_https_required' === $res_http_prod->get_error_code() && 403 === $res_http_prod->get_error_data()['status'],
	'3. Rejects non-HTTPS request in production environment'
);
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
$req_spoof_proto = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_spoof_proto->set_header( 'X-BDLS-API-Key', $valid_key['raw_key'] );
$res_spoof_proto = $auth->authorize( $req_spoof_proto, array( 'articles:read' ) );
unset( $_SERVER['HTTP_X_FORWARDED_PROTO'] );
bdls_assert(
	is_wp_error( $res_spoof_proto ) && 'bdls_https_required' === $res_spoof_proto->get_error_code(),
	'3b. Rejects spoofed X-Forwarded-Proto: https when is_ssl() is false'
);
$GLOBALS['bdls_env_type'] = 'local';

// 4. Reject invalid / malformed credentials.
$req_invalid = new WP_REST_Request( 'POST', '/bdls/v1/articles' );
$req_invalid->set_header( 'X-BDLS-API-Key', 'bdls_dev_000000000000_ffffffffffffffffffffffffffffffffffffffffffffffff' );
$res_invalid = $auth->authorize( $req_invalid, array( 'articles:create' ) );
bdls_assert( is_wp_error( $res_invalid ) && 'bdls_invalid_api_key' === $res_invalid->get_error_code(), '4. Rejects invalid API key with 401' );

// 5. Reject revoked credentials.
$req_revoked = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_revoked->set_header( 'X-BDLS-API-Key', $revoked_key['raw_key'] );
$res_revoked = $auth->authorize( $req_revoked, array( 'articles:read' ) );
bdls_assert( is_wp_error( $res_revoked ) && 'bdls_revoked_api_key' === $res_revoked->get_error_code(), '5. Rejects revoked API key with 401' );

// 6. Reject expired credentials.
$req_expired = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_expired->set_header( 'X-BDLS-API-Key', $expired_key['raw_key'] );
$res_expired = $auth->authorize( $req_expired, array( 'articles:read' ) );
bdls_assert( is_wp_error( $res_expired ) && 'bdls_expired_api_key' === $res_expired->get_error_code(), '6. Rejects expired API key with 401' );

// 7. Reject orphaned key owner.
$req_orphan = new WP_REST_Request( 'GET', '/bdls/v1/articles' );
$req_orphan->set_header( 'X-BDLS-API-Key', $orphan_key['raw_key'] );
$res_orphan = $auth->authorize( $req_orphan, array( 'articles:read' ) );
bdls_assert( is_wp_error( $res_orphan ) && 'bdls_invalid_key_owner' === $res_orphan->get_error_code(), '7. Rejects key whose WordPress owner does not exist' );

// 8. Enforce endpoint-specific permissions (403).
$req_forbidden = new WP_REST_Request( 'POST', '/bdls/v1/articles' );
$req_forbidden->set_header( 'X-BDLS-API-Key', $valid_key['raw_key'] );
$res_forbidden = $auth->authorize( $req_forbidden, array( 'articles:create', 'articles:publish' ) );
bdls_assert(
	is_wp_error( $res_forbidden )
	&& 'bdls_insufficient_permissions' === $res_forbidden->get_error_code()
	&& 403 === $res_forbidden->get_error_data()['status']
	&& null === $auth->get_current_key(),
	'8. Rejects insufficient permissions with 403 without setting authenticated context'
);

// 9. Valid authentication via permission_callback factory: resolves owner, loads scopes, updates last_used_at.
$cb        = $auth->permission_callback( array( 'articles:create' ) );
$req_valid = new WP_REST_Request( 'POST', '/bdls/v1/articles' );
$req_valid->set_header( 'X-BDLS-API-Key', $valid_key['raw_key'] );
$res_valid = $cb( $req_valid );
bdls_assert(
	true === $res_valid
	&& 1 === $auth->get_current_owner_id()
	&& 1 === $GLOBALS['bdls_current_user']
	&& $auth->has_permission( 'articles:create' )
	&& ! $auth->has_permission( 'articles:publish' )
	&& ! empty( $GLOBALS['wpdb']->keys[ $valid_key['id'] ]['last_used_at'] ),
	'9. Valid key authorizes via permission_callback, identifies owner, loads permissions, and updates last_used_at'
);

// 10. Consistent error JSON format and failure logs contain zero raw keys.
$err_json = \BDLS\Core\Errors::to_response_array( $res_forbidden );
bdls_assert(
	false === $err_json['success'] && 'bdls_insufficient_permissions' === $err_json['code'],
	'10. Standardized error response format matches PRD'
);

$all_logs_json = wp_json_encode( $GLOBALS['wpdb']->logs );
bdls_assert(
	9 === count( $GLOBALS['wpdb']->logs )
	&& false === strpos( $all_logs_json, $valid_key['raw_key'] )
	&& false === strpos( $all_logs_json, $revoked_key['raw_key'] ),
	'Failed authentication attempts are logged without exposing raw API keys'
);

echo "\nAll Stage 5.3 authentication middleware tests passed.\n";
