<?php
/**
 * Stage 4.3 Article Scheduling operations, Asia/Dhaka conversion, cron cleanup, and admin tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );

$GLOBALS['wp_version']         = '7.2';
$GLOBALS['wpdb']               = (object) array( 'prefix' => 'bdls_' );
$GLOBALS['bdls_options']       = array( 'timezone_string' => 'Asia/Dhaka' );
$GLOBALS['bdls_posts']         = array();
$GLOBALS['bdls_post_meta']     = array();
$GLOBALS['bdls_post_terms']    = array();
$GLOBALS['bdls_cron_events']   = array();
$GLOBALS['bdls_transients']    = array();
$GLOBALS['bdls_redirected_to'] = null;
$GLOBALS['bdls_next_id']       = 700;
$GLOBALS['bdls_nonce_valid']   = true;
$GLOBALS['bdls_can_map']       = array(
	'edit_post'      => true,
	'publish_post'   => true,
	'manage_options' => true,
);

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
		public string $post_name = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_status = 'draft';
		public string $post_date = '';
		public string $post_date_gmt = '';
		public string $post_modified_gmt = '';
	}
}

function is_wp_error( $t ): bool { return $t instanceof WP_Error; }
function plugin_dir_path( string $f ): string { return rtrim( dirname( $f ), '/\\' ) . '/'; }
function plugin_dir_url( string $f ): string { return 'http://localhost/BDLocalShop/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }
function plugin_basename( string $f ): string { return basename( dirname( $f ) ) . '/' . basename( $f ); }
function register_activation_hook( string $f, callable $cb ): void {}
function register_deactivation_hook( string $f, callable $cb ): void {}
function add_action( string $t, callable $cb, int $p = 10, int $args = 1 ): void {}
function remove_action( string $t, callable $cb, int $p = 10 ): void {}
function add_filter( string $t, callable $cb, int $p = 10, int $args = 1 ): void {}
function do_action( string $t, ...$args ): void {}
function load_plugin_textdomain( string $d, bool $dep = false, string $p = '' ): bool { return true; }
function wp_json_encode( $d, int $f = 0 ) { return json_encode( $d, $f ); }
function wp_timezone(): DateTimeZone { return new DateTimeZone( $GLOBALS['bdls_options']['timezone_string'] ?: 'Asia/Dhaka' ); }
function __( string $v, string $d = 'default' ): string { return $v; }
function esc_html__( string $v, string $d = 'default' ): string { return $v; }
function esc_html_e( string $v, string $d = 'default' ): void { echo htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( string $v ): string { return $v; }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_textarea_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_key( string $v ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $v ) ); }
function sanitize_file_name( string $v ): string { return preg_replace( '/[^A-Za-z0-9._\-]/', '-', $v ); }
function wp_kses_post( string $v ): string { return $v; }
function wp_strip_all_tags( string $v ): string { return strip_tags( $v ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function absint( $v ): int { return abs( (int) $v ); }
function get_option( string $n, $d = false ) { return $GLOBALS['bdls_options'][ $n ] ?? $d; }
function add_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function update_option( string $n, $v ): bool { $GLOBALS['bdls_options'][ $n ] = $v; return true; }
function get_post( int $id ): ?WP_Post { return $GLOBALS['bdls_posts'][ $id ] ?? null; }
function get_post_meta( int $id, string $k, bool $s = false ) { return $GLOBALS['bdls_post_meta'][ $id ][ $k ] ?? ''; }
function get_post_thumbnail_id( int $id ): int { return 0; }
function wp_get_post_categories( int $id, array $a = array() ): array { return array(); }
function wp_get_post_tags( int $id, array $a = array() ): array { return array(); }
function get_permalink( int $id ): string { return 'http://localhost/BDLocalShop/?p=' . $id; }
function current_user_can( string $cap, ...$args ): bool { return (bool) ( $GLOBALS['bdls_can_map'][ $cap ] ?? false ); }
function get_current_user_id(): int { return 1; }
function admin_url( string $path = '' ): string { return 'http://localhost/BDLocalShop/wp-admin/' . ltrim( $path, '/' ); }
function wp_nonce_field( string $a, string $n ): void { echo '<input type="hidden" name="' . $n . '" value="ok">'; }
function wp_nonce_url( string $u, string $a ): string { return $u . '&_wpnonce=ok'; }
function wp_verify_nonce( string $n, string $a ): bool { return $GLOBALS['bdls_nonce_valid']; }
function check_admin_referer( string $a ): bool {
	if ( ! $GLOBALS['bdls_nonce_valid'] ) {
		throw new RuntimeException( 'Invalid nonce' );
	}
	return true;
}
function wp_die( string $msg ): void { throw new RuntimeException( $msg ); }
function set_transient( string $k, $v, int $e = 0 ): bool { $GLOBALS['bdls_transients'][ $k ] = $v; return true; }
function get_transient( string $k ) { return $GLOBALS['bdls_transients'][ $k ] ?? false; }
function delete_transient( string $k ): bool { unset( $GLOBALS['bdls_transients'][ $k ] ); return true; }
function wp_date( string $fmt, int $ts, ?DateTimeZone $tz = null ): string {
	$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz ?? wp_timezone() );
	return $dt->format( $fmt );
}
function wp_next_scheduled( string $hook, array $args = array() ) {
	$pid = (int) ( $args[0] ?? 0 );
	return $GLOBALS['bdls_cron_events'][ $hook ][ $pid ] ?? false;
}
function wp_clear_scheduled_hook( string $hook, array $args = array() ): void {
	$pid = (int) ( $args[0] ?? 0 );
	unset( $GLOBALS['bdls_cron_events'][ $hook ][ $pid ] );
}
function wp_insert_post( array $postarr, bool $wp_error = false ) {
	$id = ++$GLOBALS['bdls_next_id'];
	$p = new WP_Post();
	$p->ID            = $id;
	$p->post_type     = $postarr['post_type'] ?? 'post';
	$p->post_title    = $postarr['post_title'] ?? '';
	$p->post_content  = $postarr['post_content'] ?? '';
	$p->post_status   = $postarr['post_status'] ?? 'draft';
	$p->post_date     = $postarr['post_date'] ?? '2026-12-17 21:00:00';
	$p->post_date_gmt = $postarr['post_date_gmt'] ?? '2026-12-17 15:00:00';
	$p->post_modified_gmt = $p->post_date_gmt;
	$GLOBALS['bdls_posts'][ $id ] = $p;
	if ( 'future' === $p->post_status ) {
		$GLOBALS['bdls_cron_events']['publish_future_post'][ $id ] = strtotime( $p->post_date_gmt . ' UTC' );
	}
	return $id;
}
function wp_update_post( array $postarr, bool $wp_error = false ) {
	$id = (int) $postarr['ID'];
	$p  = $GLOBALS['bdls_posts'][ $id ];
	if ( isset( $postarr['post_title'] ) )    { $p->post_title = $postarr['post_title']; }
	if ( isset( $postarr['post_content'] ) )  { $p->post_content = $postarr['post_content']; }
	if ( isset( $postarr['post_status'] ) )   { $p->post_status = $postarr['post_status']; }
	if ( isset( $postarr['post_date'] ) )     { $p->post_date = $postarr['post_date']; }
	if ( isset( $postarr['post_date_gmt'] ) ) { $p->post_date_gmt = $postarr['post_date_gmt']; }
	if ( 'future' === $p->post_status ) {
		$GLOBALS['bdls_cron_events']['publish_future_post'][ $id ] = strtotime( $p->post_date_gmt . ' UTC' );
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

// 1. Save as draft.
$draft = bdls_core()->articles()->create(
	array(
		'title'    => 'Draft Local Story',
		'content'  => '<p>Initial draft</p>',
		'language' => 'bn',
		'status'   => 'draft',
	)
);
bdls_assert( ! is_wp_error( $draft ) && 'draft' === $draft['status'], '1. Save as draft succeeds' );

// 2. Publish immediately.
$pub = bdls_core()->articles()->create(
	array(
		'title'    => 'Immediate Story',
		'content'  => '<p>Published immediately</p>',
		'language' => 'bn',
		'status'   => 'publish',
	)
);
bdls_assert( ! is_wp_error( $pub ) && 'publish' === $pub['status'], '2. Publish immediately succeeds' );

// 3. Schedule future publication (Asia/Dhaka).
$iso1 = bdls_core()->scheduling()->local_to_iso8601( '2028-05-10T14:30' );
bdls_assert( ! is_wp_error( $iso1 ) && false !== strpos( $iso1, '+06:00' ), 'local_to_iso8601 produces Asia/Dhaka (+06:00) offset' );

$sched = bdls_core()->articles()->create(
	array(
		'title'        => 'Scheduled Business Feature',
		'content'      => '<p>Scheduled content</p>',
		'language'     => 'bn',
		'status'       => 'future',
		'scheduled_at' => $iso1,
	)
);
$sched_id = (int) $sched['id'];
bdls_assert(
	'future' === $sched['status']
	&& null !== bdls_core()->scheduling()->get_next_cron_timestamp( $sched_id ),
	'3. Schedule future publication sets status=future and queues publish_future_post cron'
);

// 4. Edit scheduled article (content/title change preserves future schedule).
$edited = bdls_core()->articles()->update(
	$sched_id,
	array( 'title' => 'Edited Scheduled Business Feature' )
);
bdls_assert(
	'future' === $edited['status']
	&& 'Edited Scheduled Business Feature' === $edited['title']
	&& $edited['published_at'] === $sched['published_at'],
	'4. Editing scheduled article preserves status=future and scheduled timestamp'
);

// 5. Reschedule article via Scheduling_Manager metabox action.
$_POST = array(
	\BDLS\ArticleManager\Scheduling_Manager::NONCE_NAME => 'ok',
	'bdls_schedule_action'                              => 'reschedule',
	'bdls_schedule_datetime'                            => '2028-07-20T09:15',
);
$am->scheduling()->save_metabox_action( $sched_id, get_post( $sched_id ) );
$rescheduled = bdls_core()->articles()->get( $sched_id, true );
bdls_assert(
	'future' === $rescheduled['status']
	&& '2028-07-20T09:15:00+06:00' === $rescheduled['published_at'],
	'5. Reschedule updates scheduled timestamp in Asia/Dhaka'
);

// 6. Row actions rendered on scheduled post & Cancel scheduling / Return to draft clears cron.
$row_actions = $am->scheduling()->add_row_actions( array(), get_post( $sched_id ) );
bdls_assert( isset( $row_actions['bdls_publish_now'], $row_actions['bdls_cancel_schedule'] ), 'Scheduled post displays Publish Now and Return to Draft row actions' );

$_GET = array( 'post_id' => (string) $sched_id );
$am->scheduling()->handle_cancel_schedule();
$cancelled = bdls_core()->articles()->get( $sched_id, true );
bdls_assert(
	'draft' === $cancelled['status']
	&& null === $cancelled['published_at']
	&& null === bdls_core()->scheduling()->get_next_cron_timestamp( $sched_id ),
	'6-7. Cancel scheduling returns article to draft and clears publish_future_post cron hook'
);

// 7b. Reschedule then Publish Now immediately via row action handler.
bdls_core()->articles()->update(
	$sched_id,
	array(
		'status'       => 'future',
		'scheduled_at' => '2028-08-01T10:00:00+06:00',
	)
);
bdls_assert( null !== bdls_core()->scheduling()->get_next_cron_timestamp( $sched_id ), 'Re-scheduled article restores cron event' );

$am->scheduling()->handle_publish_now();
$published_now = bdls_core()->articles()->get( $sched_id, true );
bdls_assert(
	'publish' === $published_now['status']
	&& null === bdls_core()->scheduling()->get_next_cron_timestamp( $sched_id ),
	'Publish Now transitions scheduled article to publish and clears cron hook'
);

// 8. Admin timezone warning when timezone_string != Asia/Dhaka.
$GLOBALS['bdls_options']['timezone_string'] = 'UTC';
ob_start();
$am->scheduling()->render_admin_notices();
$tz_warn = (string) ob_get_clean();
bdls_assert( false !== strpos( $tz_warn, 'Asia/Dhaka' ), 'Admin notice warns when WordPress timezone is not Asia/Dhaka' );

echo "\nAll Stage 4.3 scheduling tests passed.\n";
