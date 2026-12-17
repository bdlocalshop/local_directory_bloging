<?php
/**
 * Stage 5.2 API Key Repository, Log Repository, and API Management Dashboard tests.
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

$GLOBALS['wp_version']       = '7.2';
$GLOBALS['bdls_options']     = array( 'timezone_string' => 'Asia/Dhaka' );
$GLOBALS['bdls_transients']  = array();
$GLOBALS['bdls_submenus']    = array();
$GLOBALS['bdls_enqueued']    = array();
$GLOBALS['bdls_can_manage']  = true;
$GLOBALS['bdls_nonce_valid'] = true;

class BDLS_Test_WPDB {
	public string $prefix = 'bdls_';
	public int $insert_id = 0;
	public array $keys = array();
	public array $logs = array();
	private int $next_key = 1;
	private int $next_log = 1;

	public function prepare( string $query, ...$args ): string {
		$flat = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
		$GLOBALS['bdls_last_prepared_args'] = $flat;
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
		if ( false !== strpos( $sql, 'bdls_api_logs' ) ) {
			$items = array_reverse( array_values( $this->logs ) );
			foreach ( $items as &$item ) {
				$kid = $item['api_key_id'] ?? null;
				if ( $kid && isset( $this->keys[ $kid ] ) ) {
					$item['key_name']   = $this->keys[ $kid ]['key_name'];
					$item['key_prefix'] = $this->keys[ $kid ]['key_prefix'];
				}
			}
			return $items;
		}

		$out = array();
		foreach ( array_reverse( array_values( $this->keys ) ) as $row ) {
			unset( $row['key_hash'] );
			$out[] = $row;
		}
		return $out;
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
			return 0;
		}
		if ( preg_match( "/DELETE FROM .*bdls_api_logs WHERE created_at < '([^']+)'/", $sql, $m ) ) {
			$deleted = 0;
			foreach ( $this->logs as $id => $log ) {
				if ( $log['created_at'] < $m[1] ) {
					unset( $this->logs[ $id ] );
					$deleted++;
				}
			}
			return $deleted;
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

	public function delete( string $table, array $where, array $f = array() ) {
		$id = (int) ( $where['id'] ?? 0 );
		if ( isset( $this->keys[ $id ] ) ) {
			unset( $this->keys[ $id ] );
			return 1;
		}
		return 0;
	}
}

$GLOBALS['wpdb'] = new BDLS_Test_WPDB();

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
function wp_get_environment_type(): string { return 'local'; }
function __( string $v, string $d = 'default' ): string { return $v; }
function esc_html__( string $v, string $d = 'default' ): string { return $v; }
function esc_html_e( string $v, string $d = 'default' ): void { echo htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr_e( string $v, string $d = 'default' ): void { echo htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( string $v ): string { return $v; }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_key( string $v ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $v ) ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function absint( $v ): int { return abs( (int) $v ); }
function get_option( string $n, $d = false ) { return $GLOBALS['bdls_options'][ $n ] ?? $d; }
function add_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function update_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function set_transient( string $k, $v, int $e = 0 ): bool { $GLOBALS['bdls_transients'][ $k ] = $v; return true; }
function get_transient( string $k ) { return $GLOBALS['bdls_transients'][ $k ] ?? false; }
function delete_transient( string $k ): bool { unset( $GLOBALS['bdls_transients'][ $k ] ); return true; }
function get_current_user_id(): int { return 1; }
function current_user_can( string $cap ): bool { return $GLOBALS['bdls_can_manage']; }
function admin_url( string $p = '' ): string { return 'http://localhost/BDLocalShop/wp-admin/' . ltrim( $p, '/' ); }
function wp_nonce_field( string $a ): void { echo '<input type="hidden" name="_wpnonce" value="ok">'; }
function wp_nonce_url( string $u, string $a ): string { return $u . '&_wpnonce=ok'; }
function check_admin_referer( string $a ): bool {
	if ( ! $GLOBALS['bdls_nonce_valid'] ) {
		throw new RuntimeException( 'Invalid nonce' );
	}
	return true;
}
function wp_die( string $m ): void { throw new RuntimeException( $m ); }
function submit_button( string $t = 'Save' ): void { echo '<button type="submit">' . esc_html( $t ) . '</button>'; }
function wp_date( string $f, int $ts, ?DateTimeZone $tz = null ): string {
	return ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz ?? wp_timezone() )->format( $f );
}
function add_menu_page( string $pt, string $mt, string $c, string $s, $cb = '', string $i = '', $p = null ): void {
	$GLOBALS['bdls_submenus'][ $s ][] = $mt;
}
function add_submenu_page( string $parent, string $pt, string $mt, string $c, string $s, $cb = '' ): void {
	$GLOBALS['bdls_submenus'][ $parent ][] = $mt;
}
function wp_enqueue_style( string $h, string $s, array $d = array(), $v = false ): void { $GLOBALS['bdls_enqueued'][] = $h; }
function wp_enqueue_script( string $h, string $s, array $d = array(), $v = false, bool $f = false ): void { $GLOBALS['bdls_enqueued'][] = $h; }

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

// 1. Permission sanitization.
$clean_perms = \BDLS\PublishingAPI\API_Permissions::sanitize( array( 'articles:create', 'articles:publish', 'admin:all', 'articles:create' ) );
bdls_assert( array( 'articles:create', 'articles:publish' ) === $clean_perms, 'Permission sanitizer keeps valid scopes and strips invalid/duplicate scopes' );

// 2. Key generation, hashing, and one-time plaintext return.
$created = $api->keys()->create( 'n8n Publisher', array( 'articles:create', 'articles:publish', 'media:upload' ), '2028-12-31', 1 );
bdls_assert( ! is_wp_error( $created ) && 0 === strpos( $created['raw_key'], $created['key_prefix'] . '_' ), 'Created key has valid bdls_dev_ prefix and raw_key' );

$stored_row = $GLOBALS['wpdb']->keys[ $created['id'] ];
bdls_assert(
	$stored_row['key_hash'] === hash( 'sha256', $created['raw_key'] )
	&& false === strpos( wp_json_encode( $stored_row ), $created['raw_key'] ),
	'Database stores only SHA-256 hash, never plaintext API key'
);

$listed = $api->keys()->list_all();
bdls_assert( 1 === count( $listed ) && ! array_key_exists( 'key_hash', $listed[0] ) && 'active' === $listed[0]['status'], 'list_all() hides key_hash and reports active status' );

$found = $api->keys()->find_by_raw_key( $created['raw_key'] );
bdls_assert( is_array( $found ) && $found['id'] === $created['id'], 'find_by_raw_key() verifies valid raw key' );
bdls_assert( null === $api->keys()->find_by_raw_key( $created['raw_key'] . 'x' ), 'find_by_raw_key() rejects tampered key' );

// Reject past expiration date.
$bad_exp = $api->keys()->create( 'Expired Client', array( 'articles:read' ), '2020-01-01', 1 );
bdls_assert( is_wp_error( $bad_exp ) && 'bdls_expiration_not_in_future' === $bad_exp->get_error_code(), 'Key creation rejects past expiration dates' );

// 3. Last-used tracking & activity logging (strips query strings, validates IP).
$api->keys()->touch_last_used( $created['id'] );
$api->logs()->record(
	array(
		'api_key_id'     => $created['id'],
		'endpoint'       => '/bdls/v1/articles?api_key=should_be_stripped',
		'http_method'    => 'POST',
		'request_status' => 'success',
		'response_code'  => 201,
		'post_id'        => 123,
		'ip_address'     => '103.10.20.30',
	)
);
$logs = $api->logs()->query();
bdls_assert(
	1 === $logs['total']
	&& '/bdls/v1/articles' === $logs['items'][0]['endpoint']
	&& '103.10.20.30' === $logs['items'][0]['ip_address'],
	'Activity log strips query strings and records endpoint/IP metadata safely'
);

// 4. Dashboard one-time reveal, capability/nonce enforcement, revoke & delete.
$_POST = array(
	'bdls_key_name'        => 'Python Automation',
	'bdls_key_permissions' => array( 'articles:read', 'categories:read' ),
	'bdls_key_expires_at'  => '2029-01-15',
);
$api->admin_page()->handle_create_key();

ob_start();
$api->admin_page()->render();
$first_render = (string) ob_get_clean();
bdls_assert(
	false !== strpos( $first_render, 'Save Your New API Key Now' )
	&& false !== strpos( $first_render, 'bdls_dev_' )
	&& false !== strpos( $first_render, 'Python Automation' )
	&& false !== strpos( $first_render, '/bdls/v1/articles' ),
	'First dashboard render shows one-time key banner, keys table, and activity logs'
);

ob_start();
$api->admin_page()->render();
$second_render = (string) ob_get_clean();
bdls_assert( false === strpos( $second_render, 'Save Your New API Key Now' ), 'Subsequent dashboard render NEVER displays plaintext API key again' );

// Revoke & Delete handlers.
$_GET['key_id'] = (string) $created['id'];
$api->admin_page()->handle_revoke_key();
bdls_assert( 'revoked' === $api->keys()->find_by_raw_key( $created['raw_key'] )['status'], 'Revoke handler sets key status to revoked' );

$api->admin_page()->handle_delete_key();
bdls_assert( null === $api->keys()->find_by_raw_key( $created['raw_key'] ), 'Delete handler removes key record permanently' );

// Capability and nonce security gates.
$GLOBALS['bdls_can_manage'] = false;
$cap_blocked = false;
try {
	$api->admin_page()->handle_create_key();
} catch ( RuntimeException $e ) {
	$cap_blocked = true;
}
bdls_assert( $cap_blocked, 'API Management blocks key creation without manage_options capability' );
$GLOBALS['bdls_can_manage'] = true;

$GLOBALS['bdls_nonce_valid'] = false;
$nonce_blocked = false;
try {
	$api->admin_page()->handle_create_key();
} catch ( RuntimeException $e ) {
	$nonce_blocked = true;
}
bdls_assert( $nonce_blocked, 'API Management blocks key creation with invalid nonce' );
$GLOBALS['bdls_nonce_valid'] = true;

// Scoped assets & menu registration.
$api->admin_page()->enqueue_assets( 'options-general.php' );
bdls_assert( empty( $GLOBALS['bdls_enqueued'] ), 'API Management CSS/JS does not load on unrelated WP admin pages' );
$api->admin_page()->enqueue_assets( 'bd-local-shop_page_bdls-api-management' );
bdls_assert( 2 === count( $GLOBALS['bdls_enqueued'] ), 'API Management CSS/JS loads on bdls-api-management page' );

echo "\nAll Stage 5.2 API Key Management tests passed.\n";
