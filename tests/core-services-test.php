<?php
/**
 * Unit & workflow tests for bdls-core Stage 2.2 modular services.
 *
 * Uses lightweight in-memory WordPress function/post/meta/taxonomy stubs to test
 * Article, Media, Language, Scheduling, Validation, SEO, Logger, and Database services.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );

$GLOBALS['wp_version']         = '7.2';
$GLOBALS['wpdb']               = (object) array( 'prefix' => 'bdls_' );
$GLOBALS['bdls_options']       = array();
$GLOBALS['bdls_posts']         = array();
$GLOBALS['bdls_post_meta']     = array();
$GLOBALS['bdls_post_terms']    = array();
$GLOBALS['bdls_post_langs']    = array();
$GLOBALS['bdls_translations']  = array();
$GLOBALS['bdls_polylang_on']   = false;
$GLOBALS['bdls_next_post_id']  = 100;
$GLOBALS['bdls_terms']         = array(
	'category' => array( 1, 2 ),
	'post_tag' => array( 10, 11 ),
);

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
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_title = '';
		public string $post_name = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_status = 'draft';
		public string $post_date = '2026-12-17 14:00:00';
		public string $post_date_gmt = '2026-12-17 08:00:00';
		public string $post_modified_gmt = '2026-12-17 08:00:00';
		public string $post_mime_type = '';
		public int $post_author = 1;
	}
}

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		public array $posts = array();
		public int $found_posts = 0;
		public int $max_num_pages = 0;

		public function __construct( array $args ) {
			$matched = array();
			foreach ( $GLOBALS['bdls_posts'] as $post ) {
				if ( 'post' !== $post->post_type ) {
					continue;
				}
				if ( 'any' !== ( $args['post_status'] ?? 'publish' ) && $post->post_status !== ( $args['post_status'] ?? 'publish' ) ) {
					continue;
				}
				if ( ! empty( $args['lang'] ) && ( $GLOBALS['bdls_post_langs'][ $post->ID ] ?? null ) !== $args['lang'] ) {
					continue;
				}
				if ( ! empty( $args['s'] ) && false === stripos( $post->post_title . ' ' . $post->post_content, (string) $args['s'] ) ) {
					continue;
				}
				$matched[] = $post;
			}
			$per_page = max( 1, (int) ( $args['posts_per_page'] ?? 10 ) );
			$page     = max( 1, (int) ( $args['paged'] ?? 1 ) );
			$this->found_posts   = count( $matched );
			$this->max_num_pages = (int) ceil( $this->found_posts / $per_page );
			$this->posts         = array_slice( $matched, ( $page - 1 ) * $per_page, $per_page );
		}
	}
}

function is_wp_error( $thing ): bool { return $thing instanceof WP_Error; }
function plugin_dir_path( string $f ): string { return rtrim( dirname( $f ), '/\\' ) . '/'; }
function plugin_dir_url( string $f ): string { return 'http://localhost/BDLocalShop/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }
function plugin_basename( string $f ): string { return basename( dirname( $f ) ) . '/' . basename( $f ); }
function register_activation_hook( string $f, callable $cb ): void {}
function register_deactivation_hook( string $f, callable $cb ): void {}
function add_action( string $tag, callable $cb, int $p = 10 ): void {}
function do_action( string $tag, ...$args ): void {}
function load_plugin_textdomain( string $d, bool $dep = false, string $p = '' ): bool { return true; }
function wp_timezone(): DateTimeZone { return new DateTimeZone( 'Asia/Dhaka' ); }
function wp_json_encode( $data, int $flags = 0 ) { return json_encode( $data, $flags ); }
function sanitize_text_field( string $str ): string { return trim( strip_tags( $str ) ); }
function sanitize_textarea_field( string $str ): string { return trim( strip_tags( $str ) ); }
function sanitize_key( string $key ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function sanitize_file_name( string $name ): string { return preg_replace( '/[^A-Za-z0-9._\-]/', '-', $name ); }
function wp_kses_post( string $content ): string { return preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $content ); }
function wp_strip_all_tags( string $text ): string { return strip_tags( $text ); }
function absint( $val ): int { return abs( (int) $val ); }
function wp_basename( string $path ): string { return basename( $path ); }
function get_option( string $name, $default = false ) { return $GLOBALS['bdls_options'][ $name ] ?? $default; }
function add_option( string $name, $val ): bool { $GLOBALS['bdls_options'][ $name ] = $val; return true; }
function update_option( string $name, $val ): bool { $GLOBALS['bdls_options'][ $name ] = $val; return true; }
function term_exists( $term, string $taxonomy ) { return in_array( (int) $term, $GLOBALS['bdls_terms'][ $taxonomy ] ?? array(), true ) ? (int) $term : null; }
function get_post( int $id ): ?WP_Post { return $GLOBALS['bdls_posts'][ $id ] ?? null; }
function get_post_mime_type( int $id ): string { return $GLOBALS['bdls_posts'][ $id ]->post_mime_type ?? ''; }
function wp_get_attachment_url( int $id ): string { return isset( $GLOBALS['bdls_posts'][ $id ] ) ? 'http://localhost/BDLocalShop/wp-content/uploads/sample-' . $id . '.webp' : ''; }
function get_post_meta( int $id, string $key, bool $single = false ) { return $GLOBALS['bdls_post_meta'][ $id ][ $key ] ?? ( $single ? '' : array() ); }
function update_post_meta( int $id, string $key, $value ): bool { $GLOBALS['bdls_post_meta'][ $id ][ $key ] = $value; return true; }
function delete_post_meta( int $id, string $key ): bool { unset( $GLOBALS['bdls_post_meta'][ $id ][ $key ] ); return true; }
function get_post_thumbnail_id( int $id ): int { return (int) ( $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] ?? 0 ); }
function set_post_thumbnail( int $id, int $thumb_id ): bool { $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] = $thumb_id; return true; }
function delete_post_thumbnail( int $id ): bool { unset( $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] ); return true; }
function wp_set_post_categories( int $id, array $cats, bool $append = false ): void { $GLOBALS['bdls_post_terms'][ $id ]['category'] = $cats; }
function wp_set_post_terms( int $id, array $tags, string $tax, bool $append = false ): void { $GLOBALS['bdls_post_terms'][ $id ][ $tax ] = $tags; }
function wp_get_post_categories( int $id, array $args = array() ): array { return $GLOBALS['bdls_post_terms'][ $id ]['category'] ?? array(); }
function wp_get_post_tags( int $id, array $args = array() ): array { return $GLOBALS['bdls_post_terms'][ $id ]['post_tag'] ?? array(); }
function get_permalink( int $id ): string { return 'http://localhost/BDLocalShop/?p=' . $id; }
function wp_insert_post( array $postarr, bool $wp_error = false ) {
	$id = ++$GLOBALS['bdls_next_post_id'];
	$p = new WP_Post();
	$p->ID            = $id;
	$p->post_type     = $postarr['post_type'] ?? 'post';
	$p->post_title    = $postarr['post_title'] ?? '';
	$p->post_name     = sanitize_key( str_replace( ' ', '-', $p->post_title ) );
	$p->post_content  = $postarr['post_content'] ?? '';
	$p->post_excerpt  = $postarr['post_excerpt'] ?? '';
	$p->post_status   = $postarr['post_status'] ?? 'draft';
	$p->post_date     = $postarr['post_date'] ?? '2026-12-17 20:00:00';
	$p->post_date_gmt = $postarr['post_date_gmt'] ?? '2026-12-17 14:00:00';
	$p->post_modified_gmt = $p->post_date_gmt;
	$GLOBALS['bdls_posts'][ $id ] = $p;
	return $id;
}
function wp_update_post( array $postarr, bool $wp_error = false ) {
	$id = (int) $postarr['ID'];
	$p  = $GLOBALS['bdls_posts'][ $id ];
	if ( isset( $postarr['post_title'] ) )   { $p->post_title = $postarr['post_title']; }
	if ( isset( $postarr['post_content'] ) ) { $p->post_content = $postarr['post_content']; }
	if ( isset( $postarr['post_excerpt'] ) ) { $p->post_excerpt = $postarr['post_excerpt']; }
	if ( isset( $postarr['post_status'] ) )  { $p->post_status = $postarr['post_status']; }
	if ( isset( $postarr['post_date'] ) )    { $p->post_date = $postarr['post_date']; }
	if ( isset( $postarr['post_date_gmt'] ) ) { $p->post_date_gmt = $postarr['post_date_gmt']; }
	return $id;
}
function wp_trash_post( int $id ) {
	if ( ! isset( $GLOBALS['bdls_posts'][ $id ] ) ) { return false; }
	$GLOBALS['bdls_posts'][ $id ]->post_status = 'trash';
	return $GLOBALS['bdls_posts'][ $id ];
}
function pll_languages_list( array $args = array() ): array { return $GLOBALS['bdls_polylang_on'] ? array( 'bn', 'en' ) : array(); }
function pll_default_language( string $field = 'slug' ): string { return 'bn'; }
function pll_set_post_language( int $id, string $lang ): void { if ( $GLOBALS['bdls_polylang_on'] ) { $GLOBALS['bdls_post_langs'][ $id ] = $lang; } }
function pll_get_post_language( int $id, string $field = 'slug' ) { return $GLOBALS['bdls_polylang_on'] ? ( $GLOBALS['bdls_post_langs'][ $id ] ?? '' ) : false; }
function pll_save_post_translations( array $map ): void { foreach ( $map as $id ) { $GLOBALS['bdls_translations'][ $id ] = $map; } }
function pll_get_post_translations( int $id ): array { return $GLOBALS['bdls_polylang_on'] ? ( $GLOBALS['bdls_translations'][ $id ] ?? array() ) : array(); }

function bdls_assert( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$msg}\n" );
		exit( 1 );
	}
	echo "[PASS] {$msg}\n";
}

require_once dirname( __DIR__ ) . '/wp-content/plugins/bdls-core/bdls-core.php';

$core = bdls_core();
$core->boot();

// Seed one valid WebP attachment and one invalid PDF attachment.
$img = new WP_Post();
$img->ID = 50;
$img->post_type = 'attachment';
$img->post_mime_type = 'image/webp';
$img->post_title = 'Dhaka Local Shop';
$GLOBALS['bdls_posts'][50] = $img;
$GLOBALS['bdls_post_meta'][50]['_wp_attachment_image_alt'] = 'Local shop storefront in Dhaka';

$pdf = new WP_Post();
$pdf->ID = 51;
$pdf->post_type = 'attachment';
$pdf->post_mime_type = 'application/pdf';
$GLOBALS['bdls_posts'][51] = $pdf;

// 1. Database schema checks (uses dynamic $wpdb->prefix).
$schemas = $core->database()->get_schemas( 'DEFAULT CHARSET=utf8mb4' );
bdls_assert( 2 === count( $schemas ) && false !== strpos( $schemas[0], 'bdls_bdls_api_keys' ) && false !== strpos( $schemas[1], 'bdls_bdls_api_logs' ), 'Database schemas define prefixed api_keys and api_logs tables' );

// 2. Language checks when Polylang has no languages configured yet, then when configured.
$unconfigured_lang = $core->languages()->validate_language( 'bn' );
bdls_assert( is_wp_error( $unconfigured_lang ) && 'bdls_language_not_configured' === $unconfigured_lang->get_error_code(), 'Unconfigured Polylang language returns bdls_language_not_configured' );

$bad_lang = $core->languages()->validate_language( 'fr' );
bdls_assert( is_wp_error( $bad_lang ) && 'bdls_invalid_language' === $bad_lang->get_error_code(), 'Unsupported language code "fr" is rejected' );

$link_err = $core->languages()->link_translations( array( 'bn' => 1, 'en' => 2 ) );
bdls_assert( is_wp_error( $link_err ) && 'bdls_language_not_configured' === $link_err->get_error_code(), 'Linking translations fails when Polylang languages are unconfigured' );

$GLOBALS['bdls_polylang_on'] = true;
bdls_assert( 'bn' === $core->languages()->validate_language( 'bn' ), 'Bangla language code passes validation' );

// 3. Scheduling checks (Asia/Dhaka ISO 8601).
$naive = $core->scheduling()->parse_iso8601( '2027-01-15T10:30:00' );
bdls_assert( is_wp_error( $naive ), 'Scheduling rejects naive timestamps without timezone offset' );

$past = $core->scheduling()->prepare_status_and_dates( 'future', '2020-01-01T10:00:00+06:00' );
bdls_assert( is_wp_error( $past ), 'Scheduling rejects past timestamps for future status' );

$future_prep = $core->scheduling()->prepare_status_and_dates( 'future', '2028-06-15T10:30:00+06:00' );
bdls_assert(
	! is_wp_error( $future_prep )
	&& 'future' === $future_prep['post_status']
	&& '2028-06-15 10:30:00' === $future_prep['post_date']
	&& '2028-06-15 04:30:00' === $future_prep['post_date_gmt'],
	'Scheduling converts Asia/Dhaka (+06:00) to UTC accurately without manual math'
);

// 4. Media validation checks.
bdls_assert( 50 === $core->media()->validate_attachment_id( 50 ), 'Media service accepts valid WebP attachment ID' );
bdls_assert( is_wp_error( $core->media()->validate_attachment_id( 51 ) ), 'Media service rejects non-image PDF attachment ID' );
$bad_upload = $core->media()->validate_upload_array(
	array( 'name' => 'shell.php', 'tmp_name' => __FILE__, 'size' => 100, 'error' => UPLOAD_ERR_OK )
);
bdls_assert( is_wp_error( $bad_upload ) && 'bdls_invalid_extension' === $bad_upload->get_error_code(), 'Media service rejects executable .php upload' );

// 5. Article creation, validation, XSS stripping, translation linking, and SEO.
$invalid_article = $core->articles()->create( array( 'title' => '', 'content' => '' ) );
bdls_assert( is_wp_error( $invalid_article ) && 'bdls_validation_failed' === $invalid_article->get_error_code(), 'Article create returns structured validation error for empty fields' );

$bn_article = $core->articles()->create(
	array(
		'title'           => 'ঢাকার স্থানীয় ব্যবসা',
		'content'         => '<p>বাংলা নিবন্ধ</p><script>alert(1)</script>',
		'excerpt'         => 'সংক্ষিপ্ত বিবরণ',
		'language'        => 'bn',
		'status'          => 'publish',
		'categories'      => array( 1 ),
		'tags'            => array( 10 ),
		'featured_media'  => 50,
		'seo_title'       => 'ঢাকার ব্যবসা — BDLocalShop',
		'seo_description' => 'স্থানীয় ব্যবসার গল্প',
	)
);
bdls_assert(
	! is_wp_error( $bn_article )
	&& 'publish' === $bn_article['status']
	&& 'bn' === $bn_article['language']
	&& false === strpos( $bn_article['content'], '<script>' )
	&& 50 === $bn_article['featured_media']['media_id']
	&& 'ঢাকার ব্যবসা — BDLocalShop' === $bn_article['seo']['title'],
	'Article create saves Bangla post, strips unsafe script tags, links media, and syncs SEO'
);

$en_article = $core->articles()->create(
	array(
		'title'          => 'Dhaka Local Business',
		'content'        => '<p>English story</p>',
		'language'       => 'en',
		'status'         => 'future',
		'scheduled_at'   => '2028-06-15T10:30:00+06:00',
		'translation_of' => $bn_article['id'],
	)
);
bdls_assert(
	! is_wp_error( $en_article )
	&& 'future' === $en_article['status']
	&& 'en' === $en_article['language']
	&& $bn_article['id'] === ( $en_article['translations']['bn'] ?? null ),
	'Scheduled English article links translation to Bangla article via Polylang'
);

// 6. Public vs internal retrieval & query filtering.
bdls_assert( is_wp_error( $core->articles()->get( $en_article['id'], false ) ), 'Public get() hides future/unpublished article' );
$public_list = $core->articles()->query( array( 'language' => 'bn' ), false );
bdls_assert( 1 === count( $public_list['items'] ) && ! isset( $public_list['items'][0]['seo'] ), 'Public query() returns only published Bangla article without internal SEO metadata' );

// 7. Partial update preserves omitted fields & cancels scheduling cleanly.
$updated = $core->articles()->update(
	$en_article['id'],
	array(
		'title'  => 'Dhaka Local Business Updated',
		'status' => 'draft',
	)
);
bdls_assert(
	! is_wp_error( $updated )
	&& 'Dhaka Local Business Updated' === $updated['title']
	&& '<p>English story</p>' === $updated['content']
	&& 'draft' === $updated['status']
	&& null === $updated['published_at'],
	'Partial update preserves existing content and cancels scheduled date when moved to draft'
);

// 8. Trash (never permanent delete).
$trashed = $core->articles()->trash( $en_article['id'] );
bdls_assert( ! is_wp_error( $trashed ) && 'trash' === $trashed['status'], 'Trash moves article to WordPress trash' );
bdls_assert( is_wp_error( $core->articles()->update( $en_article['id'], array( 'title' => 'Nope' ) ) ), 'Updating a trashed article is rejected' );

echo "\nAll Stage 2.2 core service tests passed.\n";
