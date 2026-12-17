<?php
/**
 * Stage 6.4 Article Updating API (PUT /articles/{id}) tests.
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
$GLOBALS['bdls_users']          = array(
	1 => (object) array( 'ID' => 1, 'user_login' => 'bdls_dev_admin' ),
);
$GLOBALS['bdls_terms'] = array(
	'category' => array(
		2 => (object) array( 'term_id' => 2, 'name' => 'Local Business Stories', 'slug' => 'local-business-stories' ),
		4 => (object) array( 'term_id' => 4, 'name' => 'SME Guides', 'slug' => 'sme-guides' ),
	),
	'post_tag' => array(
		3 => (object) array( 'term_id' => 3, 'name' => 'Dhaka', 'slug' => 'dhaka' ),
		5 => (object) array( 'term_id' => 5, 'name' => 'Retail', 'slug' => 'retail' ),
	),
);
$GLOBALS['bdls_posts'] = array(
	50 => (object) array(
		'ID'             => 50,
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image/webp',
		'post_title'     => 'Old Featured',
		'post_excerpt'   => '',
		'guid'           => 'https://bdlocalshop.com/wp-content/uploads/old.webp',
	),
	51 => (object) array(
		'ID'             => 51,
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'application/pdf',
		'post_title'     => 'Doc PDF',
		'post_excerpt'   => '',
		'guid'           => 'https://bdlocalshop.com/wp-content/uploads/doc.pdf',
	),
	52 => (object) array(
		'ID'             => 52,
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image/jpeg',
		'post_title'     => 'New Featured',
		'post_excerpt'   => '',
		'guid'           => 'https://bdlocalshop.com/wp-content/uploads/new.jpg',
	),
);
$GLOBALS['bdls_post_meta']     = array();
$GLOBALS['bdls_post_terms']    = array();
$GLOBALS['bdls_pll_post_lang'] = array();
$GLOBALS['bdls_pll_trans']     = array();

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

class BDLS_Update_Test_WPDB {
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

$GLOBALS['wpdb'] = new BDLS_Update_Test_WPDB();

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

		public function __construct( string $method = 'PUT', string $route = '/bdls/v1/articles/101' ) {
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
function wp_kses_post( string $content ): string {
	return (string) preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $content );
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
function term_exists( $term, string $taxonomy = '' ) {
	$id = (int) $term;
	return isset( $GLOBALS['bdls_terms'][ $taxonomy ][ $id ] ) ? array( 'term_id' => $id ) : null;
}
function get_post( int $post_id ) {
	return $GLOBALS['bdls_posts'][ $post_id ] ?? null;
}
function wp_update_post( array $postarr, bool $wp_error = false ) {
	$id = (int) ( $postarr['ID'] ?? 0 );
	if ( ! isset( $GLOBALS['bdls_posts'][ $id ] ) ) {
		return new WP_Error( 'not_found', 'Post missing' );
	}
	$post = $GLOBALS['bdls_posts'][ $id ];
	foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_status', 'post_date', 'post_date_gmt' ) as $prop ) {
		if ( array_key_exists( $prop, $postarr ) ) {
			$post->$prop = (string) $postarr[ $prop ];
		}
	}
	$post->post_modified     = gmdate( 'Y-m-d H:i:s', time() + 6 * 3600 );
	$post->post_modified_gmt = gmdate( 'Y-m-d H:i:s' );
	return $id;
}
function wp_clear_scheduled_hook( string $hook, array $args = array() ): void {
	$GLOBALS['bdls_cron_cleared'][] = array( 'hook' => $hook, 'args' => $args );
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
function wp_set_post_categories( int $post_id, array $cats, bool $append = false ): void {
	$GLOBALS['bdls_post_terms'][ $post_id ]['category'] = array_map( 'intval', $cats );
}
function wp_set_post_terms( int $post_id, array $tags, string $taxonomy = 'post_tag', bool $append = false ): void {
	$GLOBALS['bdls_post_terms'][ $post_id ][ $taxonomy ] = array_map( 'intval', $tags );
}
function wp_get_post_categories( int $post_id, array $args = array() ): array {
	return $GLOBALS['bdls_post_terms'][ $post_id ]['category'] ?? array();
}
function wp_get_post_tags( int $post_id, array $args = array() ): array {
	return $GLOBALS['bdls_post_terms'][ $post_id ]['post_tag'] ?? array();
}
function get_permalink( int $post_id ): string {
	$post = $GLOBALS['bdls_posts'][ $post_id ] ?? null;
	return $post ? 'https://bdlocalshop.com/' . $post->post_name . '/' : '';
}
function wp_attachment_is_image( int $attachment_id ): bool {
	$att = $GLOBALS['bdls_posts'][ $attachment_id ] ?? null;
	return $att && 'attachment' === $att->post_type && 0 === strpos( $att->post_mime_type, 'image/' );
}
function get_post_mime_type( int $attachment_id ): string {
	$att = $GLOBALS['bdls_posts'][ $attachment_id ] ?? null;
	return $att ? (string) ( $att->post_mime_type ?? '' ) : '';
}
function wp_get_attachment_url( int $attachment_id ): string {
	$att = $GLOBALS['bdls_posts'][ $attachment_id ] ?? null;
	return $att ? (string) ( $att->guid ?? '' ) : '';
}
function wp_basename( string $path, string $suffix = '' ): string {
	return basename( $path, $suffix );
}
function pll_languages_list( array $args = array() ): array {
	return array( 'bn', 'en' );
}
function pll_default_language( string $field = 'slug' ): string {
	return 'bn';
}
function pll_set_post_language( int $post_id, string $lang ): void {
	$GLOBALS['bdls_pll_post_lang'][ $post_id ] = $lang;
}
function pll_get_post_language( int $post_id, string $field = 'slug' ): ?string {
	return $GLOBALS['bdls_pll_post_lang'][ $post_id ] ?? null;
}
function pll_save_post_translations( array $arr ): void {
	foreach ( $arr as $pid ) {
		$GLOBALS['bdls_pll_trans'][ (int) $pid ] = $arr;
	}
}
function pll_get_post_translations( int $post_id ): array {
	return $GLOBALS['bdls_pll_trans'][ $post_id ] ?? array();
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

function bdls_assert_upd( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_dispatch_put_article( int $id, ?string $api_key, $body ): WP_REST_Response {
	$req = new WP_REST_Request( 'PUT', '/bdls/v1/articles/' . $id );
	$req->set_param( 'id', (string) $id );
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	$req->set_body( is_string( $body ) ? $body : (string) wp_json_encode( $body ) );

	$route = null;
	foreach ( $GLOBALS['bdls_rest_routes']['/bdls/v1/articles/(?P<id>\d+)'] as $ep ) {
		if ( 'PUT' === ( $ep['methods'] ?? '' ) ) {
			$route = $ep;
			break;
		}
	}
	bdls_assert_upd( is_array( $route ), 'PUT /articles/{id} route must exist' );

	$perm = call_user_func( $route['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}

	$resp = call_user_func( $route['callback'], $req );
	return API_Response::normalize_rest_post_dispatch( $resp, null, $req );
}

// Seed editable draft post (101), Bangla source post (102), and trashed post (109).
$GLOBALS['bdls_posts'][101] = new WP_Post(
	array(
		'ID'           => 101,
		'post_type'    => 'post',
		'post_title'   => 'Original Title',
		'post_name'    => 'original-title',
		'post_content' => '<p>Original rich content.</p>',
		'post_excerpt' => 'Original excerpt.',
		'post_status'  => 'draft',
		'post_date'    => '2026-12-10 10:00:00',
		'post_date_gmt'=> '0000-00-00 00:00:00',
	)
);
$GLOBALS['bdls_pll_post_lang'][101] = 'bn';
$GLOBALS['bdls_post_terms'][101]['category'] = array( 2 );
$GLOBALS['bdls_post_terms'][101]['post_tag'] = array( 3 );
$GLOBALS['bdls_post_meta'][101]['_thumbnail_id']         = 50;
$GLOBALS['bdls_post_meta'][101]['_bdls_seo_title']       = 'Original SEO Title';
$GLOBALS['bdls_post_meta'][101]['_bdls_seo_description'] = 'Original SEO Desc';

$GLOBALS['bdls_posts'][102] = new WP_Post(
	array(
		'ID'          => 102,
		'post_type'   => 'post',
		'post_title'  => 'Bangla Source Article',
		'post_status' => 'publish',
	)
);
$GLOBALS['bdls_pll_post_lang'][102] = 'bn';

$GLOBALS['bdls_posts'][109] = new WP_Post(
	array(
		'ID'          => 109,
		'post_type'   => 'post',
		'post_title'  => 'Trashed Post',
		'post_status' => 'trash',
	)
);

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys         = new API_Key_Repository();
$logs         = new API_Log_Repository();
$rate_limiter = new Rate_Limiter();
$auth         = new Auth_Middleware( $keys, $logs, $rate_limiter );
$controller   = new Articles_Controller( $auth, $logs, new Idempotency_Store() );
$controller->register_routes();

$read_only_key = $keys->create( 'Read Only Key', array( 'articles:read' ), null, 1 );
$update_only   = $keys->create( 'Update Only Key', array( 'articles:update' ), null, 1 );
$full_editor   = $keys->create(
	'Full Editor Key',
	array( 'articles:update', 'articles:publish', 'articles:schedule', 'articles:read' ),
	null,
	1
);

// 1. Permission gates.
bdls_assert_upd( 401 === bdls_dispatch_put_article( 101, null, array( 'title' => 'X' ) )->get_status(), 'Unauthenticated PUT must return 401' );
bdls_assert_upd( 403 === bdls_dispatch_put_article( 101, $read_only_key['raw_key'], array( 'title' => 'X' ) )->get_status(), 'Key without articles:update must receive 403' );

$forbid_pub = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'status' => 'publish' ) );
bdls_assert_upd( 403 === $forbid_pub->get_status() && 'draft' === $GLOBALS['bdls_posts'][101]->post_status, 'Publishing on PUT without articles:publish must fail 403' );

$future_1 = ( new DateTimeImmutable( '+3 hours', new DateTimeZone( 'Asia/Dhaka' ) ) )->format( DateTimeInterface::ATOM );
$forbid_sched = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'status' => 'future', 'scheduled_at' => $future_1 ) );
bdls_assert_upd( 403 === $forbid_sched->get_status(), 'Scheduling on PUT without articles:schedule must fail 403' );

$forbid_implicit_sched = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'scheduled_at' => $future_1 ) );
bdls_assert_upd( 403 === $forbid_implicit_sched->get_status(), 'Sending scheduled_at without status must also enforce articles:schedule' );

// 2. Partial update modifies ONLY title and leaves all other fields intact!
$r_partial = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'title' => 'Updated Title Only' ) );
$d_partial = $r_partial->get_data()['data'];
bdls_assert_upd( 200 === $r_partial->get_status(), 'Partial title update must return 200' );
bdls_assert_upd( 'Updated Title Only' === $d_partial['title'], 'Title must be updated' );
bdls_assert_upd( '<p>Original rich content.</p>' === $d_partial['content'], 'Content must not be overwritten' );
bdls_assert_upd( 'Original excerpt.' === $d_partial['excerpt'], 'Excerpt must not be overwritten' );
bdls_assert_upd( 'bn' === $d_partial['language'], 'Language must not be overwritten' );
bdls_assert_upd( array( 2 ) === $d_partial['categories'], 'Categories must not be overwritten' );
bdls_assert_upd( array( 3 ) === $d_partial['tags'], 'Tags must not be overwritten' );
bdls_assert_upd( 50 === $d_partial['featured_media']['media_id'], 'Featured media must not be overwritten' );
bdls_assert_upd( 'Original SEO Title' === $d_partial['seo']['title'] && 'Original SEO Desc' === $d_partial['seo']['description'], 'SEO fields must not be overwritten' );

// 3. Partial SEO title update keeps SEO description intact.
$r_seo_partial = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'seo_title' => 'Refined SEO Title' ) );
$d_seo_partial = $r_seo_partial->get_data()['data'];
bdls_assert_upd( 200 === $r_seo_partial->get_status() && 'Refined SEO Title' === $d_seo_partial['seo']['title'] && 'Original SEO Desc' === $d_seo_partial['seo']['description'], 'Updating seo_title alone must preserve seo_description' );

// 4. Multi-field update (content, excerpt, language, categories, tags, featured_media, seo_description, translation_of).
$r_multi = bdls_dispatch_put_article(
	101,
	$update_only['raw_key'],
	array(
		'content'         => '<p>Expanded English edition.</p><script>alert(1)</script>',
		'excerpt'         => 'Updated excerpt.',
		'language'        => 'en',
		'categories'      => array( 4 ),
		'tags'            => array( 5 ),
		'featured_media'  => 52,
		'seo_description' => 'Refined SEO Desc',
		'translation_of'  => 102,
	)
);
$d_multi = $r_multi->get_data()['data'];
bdls_assert_upd( 200 === $r_multi->get_status(), 'Multi-field update must return 200' );
bdls_assert_upd( false === strpos( $d_multi['content'], '<script>' ), 'Updated content must sanitize scripts' );
bdls_assert_upd( 'en' === $d_multi['language'], 'Language updated to en' );
bdls_assert_upd( array( 4 ) === $d_multi['categories'] && array( 5 ) === $d_multi['tags'], 'Categories and tags updated cleanly' );
bdls_assert_upd( 52 === $d_multi['featured_media']['media_id'], 'Featured media replaced cleanly' );
bdls_assert_upd( 'Refined SEO Title' === $d_multi['seo']['title'] && 'Refined SEO Desc' === $d_multi['seo']['description'], 'Existing seo_title preserved alongside updated seo_description' );
bdls_assert_upd( 102 === ( $d_multi['translations']['bn'] ?? 0 ), 'Translation link stored via Polylang' );

// 5. Clear featured_media cleanly with null.
$r_clear_media = bdls_dispatch_put_article( 101, $update_only['raw_key'], array( 'featured_media' => null ) );
bdls_assert_upd( 200 === $r_clear_media->get_status() && null === $r_clear_media->get_data()['data']['featured_media'], 'Setting featured_media=null removes thumbnail' );

// 6. Status & scheduling transitions + cron cleanup.
$r_sched = bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'status' => 'future', 'scheduled_at' => $future_1 ) );
bdls_assert_upd( 200 === $r_sched->get_status() && 'future' === $r_sched->get_data()['data']['status'], 'Draft transitions to future' );

$future_2 = ( new DateTimeImmutable( '+6 hours', new DateTimeZone( 'Asia/Dhaka' ) ) )->format( DateTimeInterface::ATOM );
$r_resched = bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'status' => 'future', 'scheduled_at' => $future_2 ) );
bdls_assert_upd( 200 === $r_resched->get_status() && 'future' === $r_resched->get_data()['data']['status'], 'Rescheduling future article succeeds' );

$GLOBALS['bdls_cron_cleared'] = array();
$r_cancel = bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'status' => 'draft' ) );
bdls_assert_upd( 200 === $r_cancel->get_status() && 'draft' === $r_cancel->get_data()['data']['status'], 'Cancelling schedule transitions back to draft' );
bdls_assert_upd( '0000-00-00 00:00:00' === $GLOBALS['bdls_posts'][101]->post_date_gmt, 'Cancelling schedule resets post_date_gmt' );
bdls_assert_upd( ! empty( $GLOBALS['bdls_cron_cleared'] ), 'Cancelling schedule clears publish_future_post cron' );

$r_pub = bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'status' => 'publish' ) );
bdls_assert_upd( 200 === $r_pub->get_status() && 'publish' === $r_pub->get_data()['data']['status'], 'Authorized key publishes article' );

// 7. Invalid IDs & unsupported changes.
bdls_assert_upd( 404 === bdls_dispatch_put_article( 99999, $full_editor['raw_key'], array( 'title' => 'X' ) )->get_status(), 'Non-existent post returns 404' );
bdls_assert_upd( 404 === bdls_dispatch_put_article( 50, $full_editor['raw_key'], array( 'title' => 'X' ) )->get_status(), 'Attachment ID returns 404' );
bdls_assert_upd( 409 === bdls_dispatch_put_article( 109, $full_editor['raw_key'], array( 'title' => 'X' ) )->get_status(), 'Trashed post returns 409' );
bdls_assert_upd( 422 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], array() )->get_status(), 'Empty update payload returns 422' );
bdls_assert_upd( 400 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], '{bad json' )->get_status(), 'Malformed JSON returns 400' );
bdls_assert_upd( 422 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'status' => 'trash' ) )->get_status(), 'Unsupported status=trash on PUT returns 422' );
bdls_assert_upd( 422 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'categories' => array( 999 ) ) )->get_status(), 'Non-existent category returns 422' );
bdls_assert_upd( 422 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'featured_media' => 51 ) )->get_status(), 'Non-image featured_media returns 422' );
bdls_assert_upd( 422 === bdls_dispatch_put_article( 101, $full_editor['raw_key'], array( 'translation_of' => 101 ) )->get_status(), 'Self-referencing translation_of returns 422' );

echo "PASSED: Stage 6.4 PUT /articles/{id} partial updates, permission checks, status/schedule transitions, and error handling succeeded.\n";
