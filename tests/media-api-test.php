<?php
/**
 * Stage 6.6 Media Upload & Retrieval API (POST /media and GET /media/{id}) tests.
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
	'timezone_string' => 'Asia/Dhaka',
	'bdls_settings'   => array( 'max_upload_mb' => 5 ),
);
$GLOBALS['bdls_transients']     = array();
$GLOBALS['bdls_rest_routes']    = array();
$GLOBALS['bdls_env_type']       = 'local';
$GLOBALS['bdls_is_ssl']         = false;
$GLOBALS['bdls_current_user']   = 0;
$GLOBALS['bdls_users']          = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin', 'caps' => array( 'upload_files' => true, 'edit_posts' => true ) ),
	3 => (object) array( 'ID' => 3, 'user_login' => 'bdls_subscriber', 'caps' => array( 'upload_files' => false ) ),
);
$GLOBALS['bdls_posts']          = array();
$GLOBALS['bdls_next_post_id']   = 300;
$GLOBALS['bdls_post_meta']      = array();
$GLOBALS['bdls_post_terms']     = array();
$GLOBALS['bdls_pll_post_lang']  = array();
$GLOBALS['bdls_pll_trans']      = array();

// Create real temporary files for mime/type verification tests.
$tmp_dir = sys_get_temp_dir();
$valid_png_file = tempnam( $tmp_dir, 'bdls_png_' );
// Minimal valid 1x1 transparent PNG bytes.
file_put_contents(
	$valid_png_file,
	base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=' )
);
$spoofed_php_file = tempnam( $tmp_dir, 'bdls_php_' );
file_put_contents( $spoofed_php_file, "<?php echo 'spoof'; ?>" );

register_shutdown_function(
	static function () use ( $valid_png_file, $spoofed_php_file ): void {
		if ( file_exists( $valid_png_file ) ) {
			@unlink( $valid_png_file );
		}
		if ( file_exists( $spoofed_php_file ) ) {
			@unlink( $spoofed_php_file );
		}
	}
);

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_title = '';
		public string $post_name = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_status = 'inherit';
		public string $post_mime_type = '';
		public int $post_author = 1;
		public string $post_date = '';
		public string $post_date_gmt = '';
		public string $post_modified = '';
		public string $post_modified_gmt = '';
		public string $guid = '';

		public function __construct( array $props = array() ) {
			foreach ( $props as $k => $v ) {
				if ( property_exists( $this, $k ) ) {
					$this->$k = $v;
				}
			}
		}
	}
}

class BDLS_Media_Test_WPDB {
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

$GLOBALS['wpdb'] = new BDLS_Media_Test_WPDB();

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
		private array $files   = array();

		public function __construct( string $method = 'POST', string $route = '/bdls/v1/media' ) {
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
		public function set_file_params( array $files ): void {
			$this->files = $files;
		}
		public function get_file_params(): array {
			return $this->files;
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
			return $this->params;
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
function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^A-Za-z0-9._-]/', '-', $filename );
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
function user_can( int $user_id, string $cap ): bool {
	return ! empty( $GLOBALS['bdls_users'][ $user_id ]->caps[ $cap ] );
}
function wp_set_current_user( int $user_id ): void {
	$GLOBALS['bdls_current_user'] = $user_id;
}
function wp_check_filetype_and_ext( string $file, string $filename, array $mimes ): array {
	$ext = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
	if ( ! isset( $mimes[ $ext ] ) ) {
		return array( 'ext' => false, 'type' => false );
	}
	$head = file_get_contents( $file, false, null, 0, 16 );
	$is_png = ( false !== $head && 0 === strpos( $head, "\x89PNG\r\n\x1a\n" ) );
	if ( 'png' === $ext && ! $is_png ) {
		return array( 'ext' => false, 'type' => false );
	}
	return array( 'ext' => $ext, 'type' => $mimes[ $ext ] );
}
function wp_handle_upload( array $file, array $overrides ): array {
	$filename = sanitize_file_name( (string) $file['name'] );
	$ext      = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
	$mime     = $overrides['mimes'][ $ext ] ?? '';
	return array(
		'file' => '/uploads/2026/12/' . $filename,
		'url'  => 'https://bdlocalshop.com/wp-content/uploads/2026/12/' . $filename,
		'type' => $mime,
	);
}
function wp_insert_attachment( array $args, string $file_path, int $parent = 0, bool $wp_error = false ) {
	$id   = ++$GLOBALS['bdls_next_post_id'];
	$post = new WP_Post(
		array(
			'ID'             => $id,
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => (string) ( $args['post_mime_type'] ?? '' ),
			'post_title'     => (string) ( $args['post_title'] ?? '' ),
			'post_excerpt'   => (string) ( $args['post_excerpt'] ?? '' ),
			'post_author'    => (int) ( $args['post_author'] ?? 0 ),
			'guid'           => 'https://bdlocalshop.com/wp-content/uploads/2026/12/' . basename( $file_path ),
		)
	);
	$GLOBALS['bdls_posts'][ $id ] = $post;
	$GLOBALS['bdls_post_meta'][ $id ]['_wp_attached_file'] = '2026/12/' . basename( $file_path );
	return $id;
}
function wp_generate_attachment_metadata( int $id, string $file_path ): array {
	return array( 'width' => 1, 'height' => 1 );
}
function wp_update_attachment_metadata( int $id, array $data ): bool {
	return true;
}
function wp_delete_file( string $path ): void {}
function wp_insert_post( array $postarr, bool $wp_error = false ) {
	$id = ++$GLOBALS['bdls_next_post_id'];
	$now = gmdate( 'Y-m-d H:i:s' );
	$GLOBALS['bdls_posts'][ $id ] = new WP_Post(
		array(
			'ID'                => $id,
			'post_type'         => 'post',
			'post_title'        => (string) ( $postarr['post_title'] ?? '' ),
			'post_name'         => sanitize_title( (string) ( $postarr['post_title'] ?? '' ) ),
			'post_content'      => (string) ( $postarr['post_content'] ?? '' ),
			'post_status'       => (string) ( $postarr['post_status'] ?? 'draft' ),
			'post_author'       => (int) ( $postarr['post_author'] ?? 0 ),
			'post_date'         => $now,
			'post_date_gmt'     => '0000-00-00 00:00:00',
			'post_modified'     => $now,
			'post_modified_gmt' => $now,
		)
	);
	return $id;
}
function get_post( int $post_id ) {
	return $GLOBALS['bdls_posts'][ $post_id ] ?? null;
}
function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
	$val = $GLOBALS['bdls_post_meta'][ $post_id ][ $key ] ?? '';
	return $single ? $val : array( $val );
}
function update_post_meta( int $post_id, string $key, $value ): bool {
	$GLOBALS['bdls_post_meta'][ $post_id ][ $key ] = $value;
	return true;
}
function delete_post_meta( int $post_id, string $key ): bool {
	unset( $GLOBALS['bdls_post_meta'][ $post_id ][ $key ] );
	return true;
}
function set_post_thumbnail( int $post_id, int $thumbnail_id ): bool {
	$GLOBALS['bdls_post_meta'][ $post_id ]['_thumbnail_id'] = $thumbnail_id;
	return true;
}
function delete_post_thumbnail( int $post_id ): bool {
	unset( $GLOBALS['bdls_post_meta'][ $post_id ]['_thumbnail_id'] );
	return true;
}
function get_post_thumbnail_id( int $post_id ): int {
	return (int) ( $GLOBALS['bdls_post_meta'][ $post_id ]['_thumbnail_id'] ?? 0 );
}
function wp_get_attachment_url( int $id ): string {
	$p = $GLOBALS['bdls_posts'][ $id ] ?? null;
	return $p ? (string) $p->guid : '';
}
function get_post_mime_type( int $id ): string {
	$p = $GLOBALS['bdls_posts'][ $id ] ?? null;
	return $p ? (string) $p->post_mime_type : '';
}
function wp_basename( string $path, string $suffix = '' ): string {
	return basename( $path, $suffix );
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
require_once ABSPATH . 'wp-content/plugins/bdls-publishing-api/includes/rest/class-media-controller.php';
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
			public function media(): \BDLS\Core\Services\Media_Service {
				return $this->media;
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
use BDLS\PublishingAPI\Rest\Media_Controller;

function bdls_assert_media( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_dispatch_media( string $method, string $route_key, string $actual_route, ?string $api_key, array $params = array(), array $files = array() ): WP_REST_Response {
	$req = new WP_REST_Request( $method, $actual_route );
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	if ( ! empty( $files ) ) {
		$req->set_file_params( $files );
	}

	$route = $GLOBALS['bdls_rest_routes'][ $route_key ][0];
	$perm  = call_user_func( $route['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}

	$resp = call_user_func( $route['callback'], $req );
	return API_Response::normalize_rest_post_dispatch( $resp, null, $req );
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys         = new API_Key_Repository();
$logs         = new API_Log_Repository();
$auth         = new Auth_Middleware( $keys, $logs, new Rate_Limiter() );
$media_ctrl   = new Media_Controller( $auth, $logs );
$article_ctrl = new Articles_Controller( $auth, $logs, new Idempotency_Store() );
$media_ctrl->register_routes();
$article_ctrl->register_routes();

bdls_assert_media( isset( $GLOBALS['bdls_rest_routes']['/bdls/v1/media'], $GLOBALS['bdls_rest_routes']['/bdls/v1/media/(?P<id>\d+)'] ), 'Media routes must be registered' );

$read_only_key  = $keys->create( 'Media Reader Only', array( 'media:read' ), null, 1 );
$upload_only_key = $keys->create( 'Media Upload Only', array( 'media:upload' ), null, 1 );
$sub_owner_key  = $keys->create( 'Subscriber Media Key', array( 'media:upload', 'media:read' ), null, 3 );
$full_key       = $keys->create( 'Full Publisher Media Key', array( 'media:upload', 'media:read', 'articles:create', 'articles:read' ), null, 1 );

$valid_file = array(
	'name'     => 'storefront-banner.png',
	'type'     => 'image/png',
	'tmp_name' => $valid_png_file,
	'error'    => UPLOAD_ERR_OK,
	'size'     => filesize( $valid_png_file ),
);

// 1. Auth, permission, and capability enforcement.
bdls_assert_media( 401 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', null, array(), array( 'file' => $valid_file ) )->get_status(), 'Unauthenticated POST /media must return 401' );
bdls_assert_media( 403 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $read_only_key['raw_key'], array(), array( 'file' => $valid_file ) )->get_status(), 'media:read key cannot upload media (403)' );
bdls_assert_media( 403 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $sub_owner_key['raw_key'], array(), array( 'file' => $valid_file ) )->get_status(), 'WordPress user without upload_files must receive 403' );
bdls_assert_media( 401 === bdls_dispatch_media( 'GET', '/bdls/v1/media/(?P<id>\d+)', '/bdls/v1/media/301', null, array( 'id' => 301 ) )->get_status(), 'Unauthenticated GET /media/{id} must return 401' );
bdls_assert_media( 403 === bdls_dispatch_media( 'GET', '/bdls/v1/media/(?P<id>\d+)', '/bdls/v1/media/301', $upload_only_key['raw_key'], array( 'id' => 301 ) )->get_status(), 'media:upload-only key cannot GET /media/{id} (403)' );

// 2. Invalid upload validations.
bdls_assert_media( 400 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'] )->get_status(), 'Missing file must return 400' );

$multi_file = array( 'name' => array( 'a.png', 'b.png' ), 'tmp_name' => array( $valid_png_file ), 'error' => array( 0 ), 'size' => array( 100 ) );
bdls_assert_media( 422 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'], array(), array( 'file' => $multi_file ) )->get_status(), 'Multi-file array field must return 422' );

$empty_file = array_merge( $valid_file, array( 'size' => 0 ) );
bdls_assert_media( 422 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'], array(), array( 'file' => $empty_file ) )->get_status(), 'Zero-byte file must return 422' );

$huge_file = array_merge( $valid_file, array( 'size' => 6 * 1024 * 1024 ) );
bdls_assert_media( 413 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'], array(), array( 'file' => $huge_file ) )->get_status(), 'Oversized file must return 413' );

$php_file = array( 'name' => 'shell.php', 'type' => 'application/x-php', 'tmp_name' => $spoofed_php_file, 'error' => UPLOAD_ERR_OK, 'size' => filesize( $spoofed_php_file ) );
bdls_assert_media( 422 === bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'], array(), array( 'file' => $php_file ) )->get_status(), 'Disallowed .php extension must return 422' );

$spoofed_png = array( 'name' => 'fake.png', 'type' => 'image/png', 'tmp_name' => $spoofed_php_file, 'error' => UPLOAD_ERR_OK, 'size' => filesize( $spoofed_php_file ) );
$r_spoof     = bdls_dispatch_media( 'POST', '/bdls/v1/media', '/bdls/v1/media', $full_key['raw_key'], array(), array( 'file' => $spoofed_png ) );
bdls_assert_media( 422 === $r_spoof->get_status() && 'bdls_invalid_mime' === $r_spoof->get_data()['code'], 'Spoofed PNG containing PHP bytes must return 422 bdls_invalid_mime' );

// 3. Valid multipart/form-data upload with alt_text, title, caption.
$r_up = bdls_dispatch_media(
	'POST',
	'/bdls/v1/media',
	'/bdls/v1/media',
	$full_key['raw_key'],
	array(
		'alt_text' => 'Local handicraft storefront in Dhaka',
		'title'    => 'Dhaka Handicraft Banner',
		'caption'  => 'Crafted locally in Old Dhaka.',
	),
	array( 'file' => $valid_file )
);
$up_data = $r_up->get_data()['data'];
bdls_assert_media( 201 === $r_up->get_status(), 'Valid PNG upload must return 201' );
bdls_assert_media( isset( $r_up->get_headers()['Location'] ), 'Upload 201 response must include Location header' );
bdls_assert_media( ( $up_data['media_id'] ?? 0 ) > 0 && 'storefront-banner.png' === ( $up_data['filename'] ?? '' ), 'Upload response must include media_id and filename' );
bdls_assert_media( 'image/png' === ( $up_data['mime_type'] ?? '' ) && 'Local handicraft storefront in Dhaka' === ( $up_data['alt_text'] ?? '' ), 'Upload response must return mime_type and alt_text' );
bdls_assert_media( 'Dhaka Handicraft Banner' === ( $up_data['title'] ?? '' ) && 'Crafted locally in Old Dhaka.' === ( $up_data['caption'] ?? '' ), 'Title and caption must persist' );
$media_id = (int) $up_data['media_id'];
bdls_assert_media( 1 === $GLOBALS['bdls_posts'][ $media_id ]->post_author, 'Uploaded attachment owner must match API key owner' );

// 4. GET /media/{id} lookup & 404 check.
$r_get = bdls_dispatch_media( 'GET', '/bdls/v1/media/(?P<id>\d+)', '/bdls/v1/media/' . $media_id, $read_only_key['raw_key'], array( 'id' => (string) $media_id ) );
$g_data = $r_get->get_data()['data'];
bdls_assert_media( 200 === $r_get->get_status() && $media_id === $g_data['media_id'] && 'image/png' === $g_data['mime_type'], 'GET /media/{id} must return stored attachment metadata' );
bdls_assert_media( 404 === bdls_dispatch_media( 'GET', '/bdls/v1/media/(?P<id>\d+)', '/bdls/v1/media/99999', $read_only_key['raw_key'], array( 'id' => '99999' ) )->get_status(), 'Unknown media ID must return 404' );

// 5. Returned media_id usable as featured_media on POST /articles.
$post_req = new WP_REST_Request( 'POST', '/bdls/v1/articles' );
$post_req->set_header( Config::API_KEY_HEADER, $full_key['raw_key'] );
$post_req->set_body(
	(string) wp_json_encode(
		array(
			'title'          => 'Article With Uploaded Media',
			'content'        => '<p>Featuring the freshly uploaded PNG.</p>',
			'status'         => 'draft',
			'featured_media' => $media_id,
		)
	)
);
$post_route = null;
foreach ( $GLOBALS['bdls_rest_routes']['/bdls/v1/articles'] as $ep ) {
	if ( 'POST' === ( $ep['methods'] ?? '' ) ) {
		$post_route = $ep;
		break;
	}
}
call_user_func( $post_route['permission_callback'], $post_req );
$r_art = call_user_func( $post_route['callback'], $post_req );
$art_data = $r_art->get_data()['data'];
bdls_assert_media( 201 === $r_art->get_status() && $media_id === ( $art_data['featured_media']['media_id'] ?? 0 ), 'Returned media_id must attach cleanly as article featured_media' );

echo "PASSED: Stage 6.6 POST /media, GET /media/{id}, validation, capability checks, and featured_media article integration succeeded.\n";
