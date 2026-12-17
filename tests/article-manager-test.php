<?php
/**
 * Stage 4.1 Article Manager admin menu, dashboard, settings, metabox, and columns tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );

$GLOBALS['wp_version']        = '7.2';
$GLOBALS['wpdb']              = (object) array( 'prefix' => 'bdls_' );
$GLOBALS['bdls_options']      = array();
$GLOBALS['bdls_post_meta']    = array();
$GLOBALS['bdls_menus']        = array();
$GLOBALS['bdls_submenus']     = array();
$GLOBALS['bdls_metaboxes']    = array();
$GLOBALS['bdls_rest_meta']    = array();
$GLOBALS['bdls_enqueued']     = array();
$GLOBALS['bdls_can_map']      = array(
	'edit_posts'     => true,
	'manage_options' => true,
	'edit_post'      => true,
);
$GLOBALS['bdls_nonce_valid']  = true;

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

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_title = '';
		public string $post_excerpt = '';
		public string $post_mime_type = '';
	}
}

function is_wp_error( $t ): bool { return $t instanceof WP_Error; }
function plugin_dir_path( string $f ): string { return rtrim( dirname( $f ), '/\\' ) . '/'; }
function plugin_dir_url( string $f ): string { return 'http://localhost/BDLocalShop/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }
function plugin_basename( string $f ): string { return basename( dirname( $f ) ) . '/' . basename( $f ); }
function register_activation_hook( string $f, callable $cb ): void {}
function register_deactivation_hook( string $f, callable $cb ): void {}
function add_action( string $t, callable $cb, int $p = 10, int $args = 1 ): void {}
function add_filter( string $t, callable $cb, int $p = 10, int $args = 1 ): void {}
function do_action( string $t, ...$args ): void {}
function load_plugin_textdomain( string $d, bool $dep = false, string $p = '' ): bool { return true; }
function wp_json_encode( $d, int $f = 0 ) { return json_encode( $d, $f ); }
function wp_timezone(): DateTimeZone { return new DateTimeZone( 'Asia/Dhaka' ); }
function __( string $v, string $d = 'default' ): string { return $v; }
function esc_html__( string $v, string $d = 'default' ): string { return $v; }
function esc_attr__( string $v, string $d = 'default' ): string { return $v; }
function esc_html_e( string $v, string $d = 'default' ): void { echo htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr_e( string $v, string $d = 'default' ): void { echo htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( string $v ): string { return $v; }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_textarea_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_key( string $v ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $v ) ); }
function sanitize_file_name( string $v ): string { return preg_replace( '/[^A-Za-z0-9._\-]/', '-', $v ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function absint( $v ): int { return abs( (int) $v ); }
function get_option( string $n, $d = false ) { return $GLOBALS['bdls_options'][ $n ] ?? $d; }
function add_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function update_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function get_post_meta( int $id, string $k, bool $s = false ) { return $GLOBALS['bdls_post_meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( int $id, string $k, $v ): bool { $GLOBALS['bdls_post_meta'][ $id ][ $k ] = $v; return true; }
function delete_post_meta( int $id, string $k ): bool { unset( $GLOBALS['bdls_post_meta'][ $id ][ $k ] ); return true; }
function current_user_can( string $cap, ...$args ): bool { return (bool) ( $GLOBALS['bdls_can_map'][ $cap ] ?? false ); }
function wp_die( string $msg ): void { throw new RuntimeException( $msg ); }
function admin_url( string $path = '' ): string { return 'http://localhost/BDLocalShop/wp-admin/' . ltrim( $path, '/' ); }
function wp_count_posts( string $type = 'post' ): object {
	return (object) array( 'publish' => 4, 'future' => 2, 'draft' => 3, 'pending' => 1, 'trash' => 0 );
}
function add_menu_page( string $page_title, string $menu_title, string $cap, string $slug, $cb = '', string $icon = '', $pos = null ): string {
	$GLOBALS['bdls_menus'][ $slug ] = array( 'title' => $menu_title, 'cap' => $cap );
	return 'toplevel_page_' . $slug;
}
function add_submenu_page( string $parent, string $page_title, string $menu_title, string $cap, string $slug, $cb = '' ): string {
	$GLOBALS['bdls_submenus'][ $parent ][] = array( 'title' => $menu_title, 'cap' => $cap, 'slug' => $slug );
	return $parent . '_page_' . $slug;
}
function register_setting( string $group, string $name, array $args = array() ): void {}
function settings_fields( string $group ): void { echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '">'; }
function submit_button(): void { echo '<button type="submit">Save Changes</button>'; }
function selected( $selected, $current = true, bool $echo = true ): string {
	$res = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
	if ( $echo ) { echo $res; }
	return $res;
}
function wp_parse_args( $args, array $defaults = array() ): array { return array_merge( $defaults, is_array( $args ) ? $args : array() ); }
function register_post_meta( string $type, string $key, array $args ): void { $GLOBALS['bdls_rest_meta'][ $type ][ $key ] = $args; }
function add_meta_box( string $id, string $title, callable $cb, string $screen, string $ctx, string $prio ): void {
	$GLOBALS['bdls_metaboxes'][ $id ] = array( 'title' => $title, 'screen' => $screen );
}
function wp_nonce_field( string $action, string $name ): void { echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce">'; }
function wp_verify_nonce( string $nonce, string $action ): bool { return $GLOBALS['bdls_nonce_valid']; }
function wp_enqueue_style( string $h, string $src, array $deps = array(), $ver = false ): void { $GLOBALS['bdls_enqueued'][] = $h; }
function wp_enqueue_script( string $h, string $src, array $deps = array(), $ver = false, bool $in_footer = false ): void { $GLOBALS['bdls_enqueued'][] = $h; }
function wp_enqueue_media(): void { $GLOBALS['bdls_enqueued'][] = 'wp-media'; }
function get_post( int $id ): ?WP_Post { return $GLOBALS['bdls_posts'][ $id ] ?? null; }
function get_post_mime_type( int $id ): string { return $GLOBALS['bdls_posts'][ $id ]->post_mime_type ?? ''; }
function wp_get_attachment_url( int $id ): string { return isset( $GLOBALS['bdls_posts'][ $id ] ) ? 'http://localhost/BDLocalShop/wp-content/uploads/item-' . $id . '.jpg' : ''; }
function wp_basename( string $p ): string { return basename( $p ); }
function get_post_thumbnail_id( int $id ): int { return (int) ( $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] ?? 0 ); }
function set_post_thumbnail( int $id, int $thumb_id ): bool { $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] = $thumb_id; return true; }
function delete_post_thumbnail( int $id ): bool { unset( $GLOBALS['bdls_post_meta'][ $id ]['_thumbnail_id'] ); return true; }
function wp_update_post( array $postarr, bool $wp_error = false ) {
	$id = (int) $postarr['ID'];
	if ( isset( $GLOBALS['bdls_posts'][ $id ], $postarr['post_excerpt'] ) ) {
		$GLOBALS['bdls_posts'][ $id ]->post_excerpt = $postarr['post_excerpt'];
	}
	return $id;
}

function bdls_assert( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$msg}\n" );
		exit( 1 );
	}
	echo "[PASS] {$msg}\n";
}

require_once dirname( __DIR__ ) . '/wp-content/plugins/bdls-core/bdls-core.php';
require_once dirname( __DIR__ ) . '/wp-content/plugins/bdls-article-manager/bdls-article-manager.php';

bdls_core()->boot();
$am = \BDLS\ArticleManager\Plugin::instance();
$am->boot();

// 1. Admin menu & submenus.
$am->menu()->add_menu_pages();
bdls_assert( isset( $GLOBALS['bdls_menus']['bdls-dashboard'] ) && 'BD Local Shop' === $GLOBALS['bdls_menus']['bdls-dashboard']['title'], 'Top-level BD Local Shop menu is registered' );
$submenu_titles = array_column( $GLOBALS['bdls_submenus']['bdls-dashboard'] ?? array(), 'title' );
$expected_subs  = array( 'Dashboard', 'All Articles', 'Add New Article', 'Scheduled Articles', 'Drafts', 'Published Articles', 'Media', 'Settings' );
bdls_assert( $expected_subs === $submenu_titles, 'All 8 required submenus are registered in order' );

// 2. Dashboard page rendering & capability check.
ob_start();
( new \BDLS\ArticleManager\Dashboard_Page() )->render();
$dash_html = (string) ob_get_clean();
bdls_assert( false !== strpos( $dash_html, 'Published Articles' ) && false !== strpos( $dash_html, '>4<' ) && false !== strpos( $dash_html, 'Asia/Dhaka' ), 'Dashboard renders live post status counts and Asia/Dhaka timezone' );

$GLOBALS['bdls_can_map']['edit_posts'] = false;
$dash_denied = false;
try {
	( new \BDLS\ArticleManager\Dashboard_Page() )->render();
} catch ( RuntimeException $e ) {
	$dash_denied = true;
}
bdls_assert( $dash_denied, 'Dashboard enforces edit_posts capability check' );
$GLOBALS['bdls_can_map']['edit_posts'] = true;

// 3. Settings sanitization & capability check.
$sanitized = $am->settings()->sanitize_settings(
	array(
		'default_language'   => 'fr',
		'max_upload_mb'      => 999,
		'log_retention_days' => 1,
	)
);
bdls_assert( 'bn' === $sanitized['default_language'] && 40 === $sanitized['max_upload_mb'] && 7 === $sanitized['log_retention_days'] && 'Asia/Dhaka' === $sanitized['timezone'], 'Settings sanitizer clamps values and falls back to bn/Asia/Dhaka' );

$GLOBALS['bdls_can_map']['manage_options'] = false;
$settings_denied = false;
try {
	$am->settings()->render();
} catch ( RuntimeException $e ) {
	$settings_denied = true;
}
bdls_assert( $settings_denied, 'Settings page enforces manage_options capability check' );
$GLOBALS['bdls_can_map']['manage_options'] = true;

// 4. Gutenberg REST meta & SEO metabox save.
$am->metabox()->register_rest_meta();
$am->metabox()->add_meta_boxes();
bdls_assert( isset( $GLOBALS['bdls_metaboxes']['bdls_article_seo_box'] ), 'SEO metabox registers on native post editor' );
bdls_assert( true === ( $GLOBALS['bdls_rest_meta']['post']['_bdls_seo_title']['show_in_rest'] ?? false ), 'SEO post meta exposes show_in_rest for Gutenberg' );

$post     = new WP_Post();
$post->ID = 401;
$_POST    = array(
	\BDLS\ArticleManager\Article_Metabox::NONCE_NAME => 'valid',
	'bdls_seo_title'                                 => '<b>Bangla Business SEO Title</b>',
	'bdls_seo_description'                           => 'Description for local shop article',
);
$am->metabox()->save( 401, $post );
$saved_seo = bdls_core()->seo()->get_meta( 401 );
bdls_assert( 'Bangla Business SEO Title' === $saved_seo['title'] && 'Description for local shop article' === $saved_seo['description'], 'Metabox saves sanitized SEO fields via bdls-core SEO_Service' );

// Reject save when nonce is invalid.
$GLOBALS['bdls_nonce_valid'] = false;
$_POST['bdls_seo_title']     = 'Should Not Overwrite';
$am->metabox()->save( 401, $post );
bdls_assert( 'Bangla Business SEO Title' === bdls_core()->seo()->get_meta( 401 )['title'], 'Invalid nonce prevents metabox overwrite' );

// 5. Admin columns & scoped asset enqueuing.
$cols = $am->columns()->add_columns( array( 'title' => 'Title' ) );
bdls_assert( isset( $cols['bdls_lang'], $cols['bdls_seo'] ), 'Admin columns add Language and SEO Metadata columns' );

ob_start();
$am->columns()->render_column( 'bdls_seo', 401 );
$col_html = (string) ob_get_clean();
bdls_assert( false !== strpos( $col_html, 'Complete' ), 'Admin SEO column renders Complete badge when title and description exist' );

$am->enqueue_admin_assets( 'options-general.php' );
bdls_assert( empty( $GLOBALS['bdls_enqueued'] ), 'Admin CSS does not load on unrelated WP admin screens' );
$am->enqueue_admin_assets( 'toplevel_page_bdls-dashboard' );
bdls_assert( in_array( 'bdls-article-manager-admin', $GLOBALS['bdls_enqueued'], true ), 'Admin CSS loads on BD Local Shop dashboard' );

// 6. Stage 4.2 Media Management tests.
$img_post                 = new WP_Post();
$img_post->ID             = 501;
$img_post->post_type      = 'attachment';
$img_post->post_mime_type = 'image/jpeg';
$img_post->post_title     = 'Shop Banner';
$GLOBALS['bdls_posts'][501] = $img_post;

$allowed_mimes = $am->media()->filter_upload_mimes( array( 'pdf' => 'application/pdf' ) );
bdls_assert( array( 'jpg|jpeg|jpe', 'png', 'webp' ) === array_keys( $allowed_mimes ), 'Media upload MIME filter allows only JPG, JPEG, PNG, WebP' );

$bad_upload = $am->media()->validate_media_upload(
	array( 'name' => 'script.php', 'tmp_name' => __FILE__, 'size' => 256, 'error' => UPLOAD_ERR_OK )
);
bdls_assert( ! empty( $bad_upload['error'] ), 'Media upload prefilter rejects non-image .php file' );

$oversized = $am->media()->validate_media_upload(
	array( 'name' => 'huge.jpg', 'tmp_name' => __FILE__, 'size' => 100 * 1024 * 1024, 'error' => UPLOAD_ERR_OK )
);
bdls_assert( ! empty( $oversized['error'] ), 'Media upload prefilter rejects oversized image' );

$GLOBALS['bdls_nonce_valid'] = true;
$_POST = array(
	\BDLS\ArticleManager\Media_Manager::NONCE_NAME => 'valid',
	'bdls_featured_media_id'                       => '501',
	'bdls_featured_media_dirty'                    => '1',
	'bdls_featured_alt_text'                       => 'Local bakery display in Chattogram',
	'bdls_featured_caption'                        => 'Fresh bread every morning',
);
$am->media()->save( 401, $post );
$featured = bdls_core()->media()->get_featured( 401 );
bdls_assert(
	is_array( $featured )
	&& 501 === $featured['media_id']
	&& 'Local bakery display in Chattogram' === $featured['alt_text']
	&& 'Fresh bread every morning' === $featured['caption'],
	'Media_Manager assigns featured image and updates attachment alt text and caption'
);

ob_start();
$am->media()->render( $post );
$media_box_html = (string) ob_get_clean();
bdls_assert(
	false !== strpos( $media_box_html, 'Replace Featured Image' )
	&& false !== strpos( $media_box_html, 'Insert Inline Image' )
	&& false !== strpos( $media_box_html, 'Local bakery display in Chattogram' ),
	'Media_Manager renders preview, replace, alt/caption inputs, and inline image button'
);

ob_start();
$am->media()->render_media_column( 'bdls_media_meta', 501 );
$media_col_html = (string) ob_get_clean();
bdls_assert( false !== strpos( $media_col_html, 'Alt Ready' ), 'Media Library column shows Alt Ready badge' );

$am->enqueue_admin_assets( 'post.php' );
bdls_assert(
	in_array( 'wp-media', $GLOBALS['bdls_enqueued'], true )
	&& in_array( 'bdls-article-manager-media', $GLOBALS['bdls_enqueued'], true ),
	'Post editor enqueues wp_enqueue_media and media-manager.js'
);

echo "\nAll Stage 4.1 & 4.2 Article Manager tests passed.\n";
