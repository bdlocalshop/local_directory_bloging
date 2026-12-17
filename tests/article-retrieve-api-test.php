<?php
/**
 * Stage 6.3 Article Retrieval API (GET /articles and GET /articles/{id}) tests.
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
		2 => (object) array( 'term_id' => 2, 'name' => 'Local Business Stories', 'slug' => 'local-business-stories' ),
		4 => (object) array( 'term_id' => 4, 'name' => 'SME Guides', 'slug' => 'sme-guides' ),
	),
	'post_tag' => array(
		3 => (object) array( 'term_id' => 3, 'name' => 'Dhaka', 'slug' => 'dhaka' ),
		5 => (object) array( 'term_id' => 5, 'name' => 'Retail', 'slug' => 'retail' ),
	),
);
$GLOBALS['bdls_posts']         = array();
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
		public string $post_status = 'publish';
		public int $post_author = 1;
		public string $post_date = '';
		public string $post_date_gmt = '';
		public string $post_modified = '';
		public string $post_modified_gmt = '';
		public string $post_mime_type = '';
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

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		public array $posts = array();
		public int $found_posts = 0;
		public int $max_num_pages = 0;

		public function __construct( array $args = array() ) {
			$matched = array_filter(
				$GLOBALS['bdls_posts'],
				static function ( WP_Post $p ) use ( $args ): bool {
					if ( $p->post_type !== ( $args['post_type'] ?? 'post' ) ) {
						return false;
					}

					$status = (string) ( $args['post_status'] ?? 'publish' );
					if ( 'any' === $status ) {
						if ( 'trash' === $p->post_status ) {
							return false;
						}
					} elseif ( $p->post_status !== $status ) {
						return false;
					}

					if ( ! empty( $args['lang'] ) ) {
						$plang = $GLOBALS['bdls_pll_post_lang'][ $p->ID ] ?? '';
						if ( $plang !== $args['lang'] ) {
							return false;
						}
					}

					if ( ! empty( $args['cat'] ) ) {
						$cats = $GLOBALS['bdls_post_terms'][ $p->ID ]['category'] ?? array();
						if ( ! in_array( (int) $args['cat'], $cats, true ) ) {
							return false;
						}
					}

					if ( ! empty( $args['tag_id'] ) ) {
						$tags = $GLOBALS['bdls_post_terms'][ $p->ID ]['post_tag'] ?? array();
						if ( ! in_array( (int) $args['tag_id'], $tags, true ) ) {
							return false;
						}
					}

					if ( ! empty( $args['s'] ) ) {
						$hay = strtolower( $p->post_title . ' ' . $p->post_content . ' ' . $p->post_excerpt );
						if ( false === strpos( $hay, strtolower( (string) $args['s'] ) ) ) {
							return false;
						}
					}

					if ( ! empty( $args['date_query'][0] ) && is_array( $args['date_query'][0] ) ) {
						$dq = $args['date_query'][0];
						if ( ! empty( $dq['after'] ) && strcmp( $p->post_date, (string) $dq['after'] ) < 0 ) {
							return false;
						}
						if ( ! empty( $dq['before'] ) && strcmp( $p->post_date, (string) $dq['before'] ) > 0 ) {
							return false;
						}
					}

					return true;
				}
			);

			$matched = array_values( $matched );
			$orderby = (string) ( $args['orderby'] ?? 'date' );
			$order   = 'ASC' === strtoupper( (string) ( $args['order'] ?? 'DESC' ) ) ? 1 : -1;

			usort(
				$matched,
				static function ( WP_Post $a, WP_Post $b ) use ( $orderby, $order ): int {
					if ( 'ID' === $orderby ) {
						return ( $a->ID <=> $b->ID ) * $order;
					}
					if ( 'title' === $orderby ) {
						return strcmp( $a->post_title, $b->post_title ) * $order;
					}
					if ( 'modified' === $orderby ) {
						return strcmp( $a->post_modified, $b->post_modified ) * $order;
					}
					return strcmp( $a->post_date, $b->post_date ) * $order;
				}
			);

			$this->found_posts = count( $matched );
			$per_page          = max( 1, (int) ( $args['posts_per_page'] ?? 10 ) );
			$paged             = max( 1, (int) ( $args['paged'] ?? 1 ) );
			$this->max_num_pages = $this->found_posts > 0 ? (int) ceil( $this->found_posts / $per_page ) : 0;
			$this->posts       = array_slice( $matched, ( $paged - 1 ) * $per_page, $per_page );
		}
	}
}

class BDLS_Retrieve_Test_WPDB {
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

$GLOBALS['wpdb'] = new BDLS_Retrieve_Test_WPDB();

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

		public function __construct( string $method = 'GET', string $route = '/bdls/v1/articles' ) {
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
	$slug = preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( trim( $title ) ) );
	return trim( (string) $slug, '-' );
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
function get_term_by( string $field, string $value, string $taxonomy ) {
	foreach ( ( $GLOBALS['bdls_terms'][ $taxonomy ] ?? array() ) as $term ) {
		if ( 'slug' === $field && $term->slug === $value ) {
			return $term;
		}
	}
	return false;
}
function get_post( int $post_id ) {
	return $GLOBALS['bdls_posts'][ $post_id ] ?? null;
}
function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
	$val = $GLOBALS['bdls_post_meta'][ $post_id ][ $key ] ?? '';
	return $single ? $val : array( $val );
}
function get_post_thumbnail_id( int $post_id ): int {
	return (int) ( $GLOBALS['bdls_post_meta'][ $post_id ]['_thumbnail_id'] ?? 0 );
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
function wp_get_attachment_url( int $attachment_id ): string {
	return '';
}
function get_post_mime_type( int $attachment_id ): string {
	return '';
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
function pll_set_post_language( int $post_id, string $lang ): void {}
function pll_get_post_language( int $post_id, string $field = 'slug' ): ?string {
	return $GLOBALS['bdls_pll_post_lang'][ $post_id ] ?? null;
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

function bdls_assert_ret( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAILED: {$msg}\n" );
		exit( 1 );
	}
}

function bdls_dispatch_get( string $route_key, ?string $api_key, array $params = array(), string $actual_route = '' ): WP_REST_Response {
	$req = new WP_REST_Request( 'GET', '' !== $actual_route ? $actual_route : $route_key );
	if ( null !== $api_key ) {
		$req->set_header( Config::API_KEY_HEADER, $api_key );
	}
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}

	$routes = $GLOBALS['bdls_rest_routes'][ $route_key ];
	$target = null;
	foreach ( $routes as $endpoint ) {
		if ( 'GET' === $endpoint['methods'] ) {
			$target = $endpoint;
			break;
		}
	}
	bdls_assert_ret( null !== $target, "GET handler for {$route_key} must exist" );

	$perm = call_user_func( $target['permission_callback'], $req );
	if ( is_wp_error( $perm ) ) {
		$raw = new WP_REST_Response( $perm, (int) ( $perm->get_error_data()['status'] ?? 403 ) );
		return API_Response::normalize_rest_post_dispatch( $raw, null, $req );
	}

	$resp = call_user_func( $target['callback'], $req );
	return API_Response::normalize_rest_post_dispatch( $resp, null, $req );
}

// Seed diverse sample posts (publish bn/en, draft, future, private, attachment).
$seed_posts = array(
	array( 101, 'post', 'Alpha Dhaka Shop', 'alpha-dhaka-shop', '<p>Craft shop story.</p>', 'publish', 'bn', array( 2 ), array( 3 ), '2026-12-01 10:00:00', '2026-12-01 04:00:00' ),
	array( 102, 'post', 'Beta Coffee Roasters', 'beta-coffee-roasters', '<p>Local cafe guide.</p>', 'publish', 'en', array( 4 ), array( 5 ), '2026-12-05 14:00:00', '2026-12-05 08:00:00' ),
	array( 103, 'post', 'Charlie Dhaka Market', 'charlie-dhaka-market', '<p>Fresh market story.</p>', 'publish', 'bn', array( 2 ), array( 3 ), '2026-12-10 18:00:00', '2026-12-10 12:00:00' ),
	array( 104, 'post', 'Unpublished Draft Story', 'draft-story', '<p>Confidential draft copy.</p>', 'draft', 'bn', array( 2 ), array( 3 ), '2026-12-12 09:00:00', '0000-00-00 00:00:00' ),
	array( 105, 'post', 'Scheduled Future Story', 'future-story', '<p>Scheduled publication.</p>', 'future', 'en', array( 4 ), array( 5 ), '2027-01-20 10:30:00', '2027-01-20 04:30:00' ),
	array( 106, 'post', 'Private Partner Note', 'private-note', '<p>Internal partner details.</p>', 'private', 'en', array( 4 ), array( 3 ), '2026-12-08 11:00:00', '2026-12-08 05:00:00' ),
	array( 200, 'attachment', 'Uploaded Banner', 'uploaded-banner', '', 'inherit', null, array(), array(), '2026-12-01 10:00:00', '2026-12-01 04:00:00' ),
);

foreach ( $seed_posts as $s ) {
	$GLOBALS['bdls_posts'][ $s[0] ] = new WP_Post(
		array(
			'ID'                => $s[0],
			'post_type'         => $s[1],
			'post_title'        => $s[2],
			'post_name'         => $s[3],
			'post_content'      => $s[4],
			'post_status'       => $s[5],
			'post_date'         => $s[9],
			'post_date_gmt'     => $s[10],
			'post_modified'     => $s[9],
			'post_modified_gmt' => $s[10],
		)
	);
	if ( null !== $s[6] ) {
		$GLOBALS['bdls_pll_post_lang'][ $s[0] ] = $s[6];
	}
	$GLOBALS['bdls_post_terms'][ $s[0] ]['category'] = $s[7];
	$GLOBALS['bdls_post_terms'][ $s[0] ]['post_tag'] = $s[8];
	$GLOBALS['bdls_post_meta'][ $s[0] ]['_bdls_seo_title']       = $s[2] . ' SEO';
	$GLOBALS['bdls_post_meta'][ $s[0] ]['_bdls_seo_description'] = 'Internal SEO desc for ' . $s[0];
}
$GLOBALS['bdls_pll_trans'][101] = array( 'bn' => 101, 'en' => 102 );
$GLOBALS['bdls_pll_trans'][102] = array( 'bn' => 101, 'en' => 102 );

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$keys         = new API_Key_Repository();
$logs         = new API_Log_Repository();
$rate_limiter = new Rate_Limiter();
$auth         = new Auth_Middleware( $keys, $logs, $rate_limiter );
$controller   = new Articles_Controller( $auth, $logs, new Idempotency_Store() );
$controller->register_routes();

bdls_assert_ret( isset( $GLOBALS['bdls_rest_routes']['/bdls/v1/articles/(?P<id>\d+)'] ), 'GET /articles/{id} route must be registered' );

$no_read_key = $keys->create( 'Create Only Key', array( 'articles:create' ), null, 1 );
$reader_key  = $keys->create( 'Article Reader Key', array( 'articles:read' ), null, 1 );

// 1. Authorization isolation: missing key -> 401; wrong scope -> 403.
$r_unauth_list = bdls_dispatch_get( '/bdls/v1/articles', null );
bdls_assert_ret( 401 === $r_unauth_list->get_status(), 'Unauthenticated GET /articles must return 401' );

$r_unauth_item = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', null, array( 'id' => 104 ), '/bdls/v1/articles/104' );
bdls_assert_ret( 401 === $r_unauth_item->get_status(), 'Unauthenticated GET /articles/104 draft must return 401' );

$r_forbid_list = bdls_dispatch_get( '/bdls/v1/articles', $no_read_key['raw_key'] );
bdls_assert_ret( 403 === $r_forbid_list->get_status(), 'Key without articles:read must receive 403' );

$r_forbid_item = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $no_read_key['raw_key'], array( 'id' => 106 ), '/bdls/v1/articles/106' );
bdls_assert_ret( 403 === $r_forbid_item->get_status(), 'Key without articles:read must not access private article 106' );

// 2. Publicly published listing omits internal metadata (seo, translations) and hides draft/future/private posts.
$r_pub_list = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'] );
$pub_data   = $r_pub_list->get_data()['data'];
bdls_assert_ret( 200 === $r_pub_list->get_status(), 'Default GET /articles must return 200' );
bdls_assert_ret( 3 === $pub_data['pagination']['total'], 'Default GET /articles must only include the 3 published posts' );
foreach ( $pub_data['items'] as $item ) {
	bdls_assert_ret( 'publish' === $item['status'], 'Default listing must only contain publish status' );
	bdls_assert_ret( ! array_key_exists( 'seo', $item ) && ! array_key_exists( 'translations', $item ), 'Published listing must not expose internal SEO/translation metadata by default' );
}

// 3. Single published GET /articles/{id} also keeps internal metadata hidden unless include_internal=true.
$r_pub_one = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 101 ), '/bdls/v1/articles/101' );
bdls_assert_ret( 200 === $r_pub_one->get_status(), 'GET /articles/101 must return 200' );
bdls_assert_ret( ! array_key_exists( 'seo', $r_pub_one->get_data()['data'] ), 'Single published article must omit internal seo metadata by default' );

$r_pub_internal = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 101, 'include_internal' => 'true' ), '/bdls/v1/articles/101' );
bdls_assert_ret( 200 === $r_pub_internal->get_status() && 'Alpha Dhaka Shop SEO' === ( $r_pub_internal->get_data()['data']['seo']['title'] ?? '' ), 'Authorized explicit include_internal=true exposes internal SEO metadata' );

// 4. Single unpublished/private/future/missing GET /articles/{id}.
$r_draft_one = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 104 ), '/bdls/v1/articles/104' );
bdls_assert_ret( 200 === $r_draft_one->get_status() && 'draft' === $r_draft_one->get_data()['data']['status'] && isset( $r_draft_one->get_data()['data']['seo'] ), 'Authorized articles:read retrieves draft with internal metadata' );

$r_private_one = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 106 ), '/bdls/v1/articles/106' );
bdls_assert_ret( 200 === $r_private_one->get_status() && 'private' === $r_private_one->get_data()['data']['status'], 'Authorized articles:read retrieves private post' );

$r_missing = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 99999 ), '/bdls/v1/articles/99999' );
bdls_assert_ret( 404 === $r_missing->get_status() && 'bdls_article_not_found' === $r_missing->get_data()['code'], 'Unknown ID must return 404' );

$r_att = bdls_dispatch_get( '/bdls/v1/articles/(?P<id>\d+)', $reader_key['raw_key'], array( 'id' => 200 ), '/bdls/v1/articles/200' );
bdls_assert_ret( 404 === $r_att->get_status(), 'Attachment ID must not be returned as an article' );

// 5. Pagination & per_page limit.
$r_page2 = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'page' => '2', 'per_page' => '2', 'orderby' => 'id', 'order' => 'ASC' ) );
$page2_d = $r_page2->get_data()['data'];
bdls_assert_ret( 200 === $r_page2->get_status() && 1 === count( $page2_d['items'] ) && 103 === $page2_d['items'][0]['id'], 'Page 2 per_page=2 orderby=id ASC must return post 103' );
bdls_assert_ret( 3 === $page2_d['pagination']['total'] && 2 === $page2_d['pagination']['total_pages'], 'Pagination metadata must compute 3 total / 2 pages' );

// 6. Status filters (draft, future, private, any).
$r_drafts = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'status' => 'draft' ) );
bdls_assert_ret( 1 === count( $r_drafts->get_data()['data']['items'] ) && 104 === $r_drafts->get_data()['data']['items'][0]['id'], 'status=draft must return post 104' );

$r_priv = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'status' => 'private' ) );
bdls_assert_ret( 1 === count( $r_priv->get_data()['data']['items'] ) && 106 === $r_priv->get_data()['data']['items'][0]['id'], 'status=private must return post 106' );

$r_any = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'status' => 'any' ) );
bdls_assert_ret( 6 === $r_any->get_data()['data']['pagination']['total'], 'status=any must return all 6 non-trash articles' );

// 7. Language, Category (ID + slug), Tag (ID + slug), Search, Date range, Sorting.
$r_lang = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'language' => 'en', 'status' => 'any' ) );
bdls_assert_ret( 3 === $r_lang->get_data()['data']['pagination']['total'], 'language=en status=any must match posts 102, 105, 106' );

$r_cat_slug = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'category' => 'local-business-stories' ) );
bdls_assert_ret( 2 === $r_cat_slug->get_data()['data']['pagination']['total'], 'Category slug filter must match 2 published posts (101, 103)' );

$r_tag_id = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'tag' => '5' ) );
bdls_assert_ret( 1 === $r_tag_id->get_data()['data']['pagination']['total'] && 102 === $r_tag_id->get_data()['data']['items'][0]['id'], 'Tag ID 5 must match post 102' );

$r_search = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'search' => 'Coffee' ) );
bdls_assert_ret( 1 === $r_search->get_data()['data']['pagination']['total'] && 102 === $r_search->get_data()['data']['items'][0]['id'], 'Search=Coffee must match post 102' );

$r_dates = bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'date_from' => '2026-12-05', 'date_to' => '2026-12-10', 'orderby' => 'title', 'order' => 'DESC' ) );
$dates_items = $r_dates->get_data()['data']['items'];
bdls_assert_ret( 2 === count( $dates_items ) && 103 === $dates_items[0]['id'] && 102 === $dates_items[1]['id'], 'Date filter 2026-12-05..2026-12-10 sorted title DESC must return 103 then 102' );

// 8. Validation errors (422).
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'per_page' => '101' ) )->get_status(), 'per_page=101 must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'status' => 'unknown' ) )->get_status(), 'Invalid status must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'language' => 'fr' ) )->get_status(), 'Unsupported language must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'category' => 'nonexistent-cat' ) )->get_status(), 'Unknown category slug must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'date_from' => '2026-02-31' ) )->get_status(), 'Invalid calendar date must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'date_from' => '2026-12-15', 'date_to' => '2026-12-01' ) )->get_status(), 'Inverted date range must return 422' );
bdls_assert_ret( 422 === bdls_dispatch_get( '/bdls/v1/articles', $reader_key['raw_key'], array( 'orderby' => 'rand' ) )->get_status(), 'Unsupported orderby must return 422' );

echo "PASSED: Stage 6.3 GET /articles and GET /articles/{id} filtering, pagination, sorting, and privacy checks succeeded.\n";
