<?php
/**
 * Stage 6.2 Article Creation API (POST /articles) and Idempotency tests.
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
	2 => (object) array( 'ID' => 2, 'user_login' => 'bdls_api_editor' ),
);
$GLOBALS['bdls_terms'] = array(
	'category' => array(
		2 => (object) array( 'term_id' => 2, 'name' => 'Local Business Stories', 'slug' => 'local-business-stories' ),
	),
	'post_tag' => array(
		3 => (object) array( 'term_id' => 3, 'name' => 'Dhaka', 'slug' => 'dhaka' ),
	),
);
$GLOBALS['bdls_posts'] = array(
	50 => (object) array(
		'ID'             => 50,
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image/webp',
		'post_title'     => 'Local Shop Hero',
		'post_excerpt'   => 'Shop caption',
		'guid'           => 'https://bdlocalshop.com/wp-content/uploads/hero.webp',
	),
	51 => (object) array(
		'ID'             => 51,
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'application/pdf',
		'post_title'     => 'Brochure PDF',
		'post_excerpt'   => '',
		'guid'           => 'https://bdlocalshop.com/wp-content/uploads/brochure.pdf',
	),
);
$GLOBALS['bdls_next_post_id']   = 100;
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
		public int $post_author = 0;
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

class BDLS_Create_Test_WPDB {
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

$GLOBALS['wpdb'] = new BDLS_Create_Test_WPDB();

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
		public function set_body_params( array $params ): void {
			$this->params = $params;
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
function sanitize_title( string $title ): string {
	$slug = preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( trim( $title ) ) );
	return trim( (string) $slug, '-' ) ?: 'article';
}
function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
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
function term_exists( $term, string $taxonomy = '' ) {
	$id = (int) $term;
	return isset( $GLOBALS['bdls_terms'][ $taxonomy ][ $id ] ) ? array( 'term_id' => $id ) : null;
}
function get_post( int $post_id ) {
	return $GLOBALS['bdls_posts'][ $post_id ] ?? null;
}
function wp_insert_post( array $postarr, bool $wp_error = false ) {
	$id = ++$GLOBALS['bdls_next_post_id'];
	$now_local = gmdate( 'Y-m-d H:i:s', time() + 6 * 3600 );
	$now_gmt   = gmdate( 'Y-m-d H:i:s' );

	$post = new WP_Post(
		array(
			'ID'                => $id,
			'post_type'         => (string) ( $postarr['post_type'] ?? 'post' ),
			'post_title'        => (string) ( $postarr['post_title'] ?? '' ),
			'post_name'         => sanitize_title( (string) ( $postarr['post_title'] ?? '' ) ) . '-' . $id,
			'post_content'      => (string) ( $postarr['post_content'] ?? '' ),
			'post_excerpt'      => (string) ( $postarr['post_excerpt'] ?? '' ),
			'post_status'       => (string) ( $postarr['post_status'] ?? 'draft' ),
			'post_author'       => (int) ( $postarr['post_author'] ?? 0 ),
			'post_date'         => (string) ( $postarr['post_date'] ?? $now_local ),
			'post_date_gmt'     => (string) ( $postarr['post_date_gmt'] ?? ( 'draft' === ( $postarr['post_status'] ?? 'draft' ) ? '0000-00-00 00:00:00' : $now_gmt ) ),
			'post_modified'     => $now_local,
			'post_modified_gmt' => $now_gmt,
		)
	);
	$GLOBALS['bdls_posts'][ $id ] = $post;
	return $id;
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
	foreach ( $arr as $lang => $pid ) {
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

function bdls_assert_create( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_dispatch_post_article( ?string $api_key, $body, array $extra_headers = array() ): WP_REST_Response {
	$req = new WP_REST_Request( 'POST', '/bdls/v1/articles' );
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	foreach ( $extra_headers as $k => $v ) {
		$req->set_header( $k, $v );
	}
	if ( is_string( $body ) ) {
		$req->set_body( $body );
	} else {
		$req->set_body( (string) wp_json_encode( $body ) );
	}

	$route = null;
	foreach ( $GLOBALS['bdls_rest_routes']['/bdls/v1/articles'] as $endpoint ) {
		if ( 'POST' === ( $endpoint['methods'] ?? '' ) ) {
			$route = $endpoint;
			break;
		}
	}
	bdls_assert_create( is_array( $route ), 'POST /bdls/v1/articles route definition must exist' );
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
$rate_limiter = new Rate_Limiter();
$idempotency  = new Idempotency_Store();
$auth         = new Auth_Middleware( $keys, $logs, $rate_limiter );
$controller   = new Articles_Controller( $auth, $logs, $idempotency );
$controller->register_routes();

bdls_assert_create( isset( $GLOBALS['bdls_rest_routes']['/bdls/v1/articles'][0] ), 'POST /bdls/v1/articles must be registered' );

$read_only_key = $keys->create( 'Reader Key', array( 'articles:read' ), null, 1 );
$draft_only_key = $keys->create( 'Draft Writer Key', array( 'articles:create' ), null, 2 );
$full_writer_key = $keys->create(
	'Full Publisher Key',
	array( 'articles:create', 'articles:publish', 'articles:schedule', 'articles:read' ),
	null,
	1
);

// 1. Missing key -> 401; read-only key -> 403.
$r_unauth = bdls_dispatch_post_article( null, array( 'title' => 'T', 'content' => 'C' ) );
bdls_assert_create( 401 === $r_unauth->get_status() && 'bdls_missing_api_key' === $r_unauth->get_data()['code'], 'Missing API key must return 401' );

$r_no_create = bdls_dispatch_post_article( $read_only_key['raw_key'], array( 'title' => 'T', 'content' => 'C' ) );
bdls_assert_create( 403 === $r_no_create->get_status() && 'bdls_insufficient_permissions' === $r_no_create->get_data()['code'], 'articles:read key must be rejected with 403' );

// 2. Draft-only key can create draft & pending, NOT publish or future.
$r_draft = bdls_dispatch_post_article(
	$draft_only_key['raw_key'],
	array(
		'title'    => 'Draft Local Story',
		'content'  => '<p>Pending review story.</p>',
		'language' => 'bn',
	)
);
$draft_data = $r_draft->get_data();
bdls_assert_create( 201 === $r_draft->get_status(), 'Draft creation with articles:create must return 201' );
bdls_assert_create( true === $draft_data['success'] && 'draft' === $draft_data['data']['status'], 'Omitted status must default to draft' );
$draft_id = (int) $draft_data['data']['id'];
bdls_assert_create( 2 === $GLOBALS['bdls_posts'][ $draft_id ]->post_author, 'Created post author must match API key owner (2)' );

$r_pending = bdls_dispatch_post_article(
	$draft_only_key['raw_key'],
	array(
		'title'   => 'Pending Review Story',
		'content' => '<p>Ready for editor approval.</p>',
		'status'  => 'pending',
	)
);
bdls_assert_create( 201 === $r_pending->get_status() && 'pending' === $r_pending->get_data()['data']['status'], 'Pending status creation must return 201' );

$before_count = count( $GLOBALS['bdls_posts'] );
$r_forbid_pub = bdls_dispatch_post_article(
	$draft_only_key['raw_key'],
	array(
		'title'   => 'Unauthorized Publish',
		'content' => '<p>Should fail.</p>',
		'status'  => 'publish',
	)
);
bdls_assert_create( 403 === $r_forbid_pub->get_status() && 'bdls_insufficient_permissions' === $r_forbid_pub->get_data()['code'], 'Publishing without articles:publish must return 403' );
bdls_assert_create( count( $GLOBALS['bdls_posts'] ) === $before_count, 'Failed publish permission check must not create a post' );

$future_iso = ( new DateTimeImmutable( '+2 hours', new DateTimeZone( 'Asia/Dhaka' ) ) )->format( DateTimeInterface::ATOM );
$r_forbid_sched = bdls_dispatch_post_article(
	$draft_only_key['raw_key'],
	array(
		'title'        => 'Unauthorized Schedule',
		'content'      => '<p>Should fail.</p>',
		'status'       => 'future',
		'scheduled_at' => $future_iso,
	)
);
bdls_assert_create( 403 === $r_forbid_sched->get_status() && 'bdls_insufficient_permissions' === $r_forbid_sched->get_data()['code'], 'Scheduling without articles:schedule must return 403' );

// 3. Full Bangla publish with categories, tags, featured_media, and SEO fields.
$r_pub = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	array(
		'title'           => 'ঢাকার সেরা স্থানীয় দোকান',
		'content'         => '<p>স্থানীয় ব্যবসায়ীদের বিশ্বস্ত গল্প।</p><script>alert(1)</script>',
		'excerpt'         => 'সংক্ষিপ্ত বিবরণ',
		'language'        => 'bn',
		'status'          => 'publish',
		'categories'      => array( 2 ),
		'tags'            => array( 3 ),
		'featured_media'  => 50,
		'seo_title'       => 'ঢাকার সেরা স্থানীয় দোকান | BDLocalShop',
		'seo_description' => 'ঢাকার স্থানীয় ব্যবসা পরিচিতি।',
	)
);
$pub_data = $r_pub->get_data();
bdls_assert_create( 201 === $r_pub->get_status(), 'Full Bangla publish must return 201' );
bdls_assert_create( isset( $r_pub->get_headers()['Location'] ), '201 response must include Location header' );
bdls_assert_create( isset( $r_pub->get_headers()['X-RateLimit-Limit'] ), '201 response must include X-RateLimit-Limit header' );
$bn_id = (int) $pub_data['data']['id'];
bdls_assert_create( 'publish' === $pub_data['data']['status'], 'Published status must persist' );
bdls_assert_create( 'bn' === $pub_data['data']['language'], 'Bangla language must link via Polylang' );
bdls_assert_create( array( 2 ) === $pub_data['data']['categories'], 'Categories must persist' );
bdls_assert_create( array( 3 ) === $pub_data['data']['tags'], 'Tags must persist' );
bdls_assert_create( 50 === $pub_data['data']['featured_media']['media_id'], 'Featured media must persist' );
bdls_assert_create( false === strpos( $pub_data['data']['content'], '<script>' ), 'Script tags must be sanitized from content' );
bdls_assert_create( 'ঢাকার সেরা স্থানীয় দোকান | BDLocalShop' === $pub_data['data']['seo']['title'], 'SEO title must persist' );

// 4. Scheduled English translation linked to Bangla source article.
$r_sched = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	array(
		'title'          => 'Best Local Shops in Dhaka',
		'content'        => '<p>Trusted stories from local merchants in Dhaka.</p>',
		'language'       => 'en',
		'status'         => 'future',
		'scheduled_at'   => $future_iso,
		'categories'     => array( 2 ),
		'tags'           => array( 3 ),
		'featured_media' => 50,
		'translation_of' => $bn_id,
	)
);
$sched_data = $r_sched->get_data();
bdls_assert_create( 201 === $r_sched->get_status(), 'Scheduled English translation must return 201' );
bdls_assert_create( 'future' === $sched_data['data']['status'], 'Scheduled status must be future' );
$en_id = (int) $sched_data['data']['id'];
bdls_assert_create( ( $sched_data['data']['translations']['bn'] ?? 0 ) === $bn_id, 'Translations map must link Bangla post' );
bdls_assert_create( ( $sched_data['data']['translations']['en'] ?? 0 ) === $en_id, 'Translations map must link English post' );

// 5. Field validation checks (no orphan posts created).
$count_before_val = count( $GLOBALS['bdls_posts'] );

$r_bad_json = bdls_dispatch_post_article( $full_writer_key['raw_key'], '{"title":' );
bdls_assert_create( 400 === $r_bad_json->get_status() && 'bdls_invalid_json' === $r_bad_json->get_data()['code'], 'Malformed JSON must return 400' );

$r_empty = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => '', 'content' => '' ) );
bdls_assert_create( 422 === $r_empty->get_status() && isset( $r_empty->get_data()['details']['title'], $r_empty->get_data()['details']['content'] ), 'Empty title/content must return 422 field details' );

$r_bad_cat = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'categories' => array( 999 ) ) );
bdls_assert_create( 422 === $r_bad_cat->get_status() && isset( $r_bad_cat->get_data()['details']['categories'] ), 'Missing category ID must return 422' );

$r_bad_tag = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'tags' => array( 888 ) ) );
bdls_assert_create( 422 === $r_bad_tag->get_status() && isset( $r_bad_tag->get_data()['details']['tags'] ), 'Missing tag ID must return 422' );

$r_bad_media = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'featured_media' => 51 ) );
bdls_assert_create( 422 === $r_bad_media->get_status() && isset( $r_bad_media->get_data()['details']['featured_media'] ), 'Non-image featured_media must return 422' );

$r_bad_lang = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'language' => 'de' ) );
bdls_assert_create( 422 === $r_bad_lang->get_status() && isset( $r_bad_lang->get_data()['details']['language'] ), 'Unsupported language must return 422' );

$r_bad_sched = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'status' => 'future', 'scheduled_at' => '2020-01-01T10:00:00+06:00' ) );
bdls_assert_create( 422 === $r_bad_sched->get_status() && isset( $r_bad_sched->get_data()['details']['scheduled_at'] ), 'Past scheduled_at must return 422' );

$r_bad_trans = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'language' => 'en', 'translation_of' => 99999 ) );
bdls_assert_create( 422 === $r_bad_trans->get_status() && isset( $r_bad_trans->get_data()['details']['translation_of'] ), 'Non-existent translation_of must return 422' );

$r_same_trans = bdls_dispatch_post_article( $full_writer_key['raw_key'], array( 'title' => 'X', 'content' => 'Y', 'language' => 'bn', 'translation_of' => $bn_id ) );
bdls_assert_create( 422 === $r_same_trans->get_status() && isset( $r_same_trans->get_data()['details']['translation_of'] ), 'Same-language translation_of must return 422' );

bdls_assert_create( count( $GLOBALS['bdls_posts'] ) === $count_before_val, 'Validation errors must never leave orphan posts behind' );

// 6. Idempotency-Key behavior.
$r_bad_idem = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	array( 'title' => 'T', 'content' => 'C' ),
	array( 'Idempotency-Key' => 'bad key with spaces!' )
);
bdls_assert_create( 422 === $r_bad_idem->get_status() && 'bdls_invalid_idempotency_key' === $r_bad_idem->get_data()['code'], 'Malformed Idempotency-Key must return 422' );

$idem_payload = array(
	'title'      => 'Idempotent Story',
	'content'    => '<p>Reliable retry body.</p>',
	'status'     => 'draft',
	'categories' => array( 2 ),
);
$r_idem_1 = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	$idem_payload,
	array( 'Idempotency-Key' => 'req-article-001' )
);
bdls_assert_create( 201 === $r_idem_1->get_status(), 'First idempotent request must return 201' );
$idem_id = (int) $r_idem_1->get_data()['data']['id'];

$count_after_idem_1 = count( $GLOBALS['bdls_posts'] );

// Retry with reversed JSON key order (semantically identical payload).
$reordered_payload = array(
	'categories' => array( 2 ),
	'status'     => 'draft',
	'content'    => '<p>Reliable retry body.</p>',
	'title'      => 'Idempotent Story',
);
$r_idem_retry = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	$reordered_payload,
	array( 'Idempotency-Key' => 'req-article-001' )
);
bdls_assert_create( 200 === $r_idem_retry->get_status(), 'Identical idempotent retry must return 200' );
bdls_assert_create( 'true' === ( $r_idem_retry->get_headers()['X-BDLS-Idempotent-Replay'] ?? '' ), 'Replay must set X-BDLS-Idempotent-Replay header' );
bdls_assert_create( $idem_id === (int) $r_idem_retry->get_data()['data']['id'], 'Replay must return the original article ID' );
bdls_assert_create( count( $GLOBALS['bdls_posts'] ) === $count_after_idem_1, 'Replay must not create a duplicate post' );

// Reuse same Idempotency-Key with modified payload on the same API key -> 409 Conflict.
$r_idem_conflict = bdls_dispatch_post_article(
	$full_writer_key['raw_key'],
	array(
		'title'   => 'Modified Story Title',
		'content' => '<p>Different payload.</p>',
		'status'  => 'draft',
	),
	array( 'Idempotency-Key' => 'req-article-001' )
);
bdls_assert_create( 409 === $r_idem_conflict->get_status() && 'bdls_idempotency_conflict' === $r_idem_conflict->get_data()['code'], 'Mismatched payload with same Idempotency-Key must return 409' );
bdls_assert_create( count( $GLOBALS['bdls_posts'] ) === $count_after_idem_1, '409 conflict must not create a duplicate post' );

// Different API key using the same Idempotency-Key string is isolated and creates its own post.
$r_idem_other_key = bdls_dispatch_post_article(
	$draft_only_key['raw_key'],
	$idem_payload,
	array( 'Idempotency-Key' => 'req-article-001' )
);
bdls_assert_create( 201 === $r_idem_other_key->get_status() && (int) $r_idem_other_key->get_data()['data']['id'] !== $idem_id, 'Idempotency keys must be isolated per API key' );

// Verify activity log statuses.
$log_statuses = array_column( $GLOBALS['wpdb']->logs, 'request_status' );
bdls_assert_create( in_array( 'idempotent_replay', $log_statuses, true ), 'Logs must record idempotent_replay' );
bdls_assert_create( in_array( 'conflict', $log_statuses, true ), 'Logs must record idempotency conflict' );

echo "PASSED: Stage 6.2 POST /articles validation, permissions, WordPress post workflows, and idempotency tests succeeded.\n";
