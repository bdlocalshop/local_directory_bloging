<?php
/**
 * BD Local Shop -> API Management administration screen.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI\Admin;

use BDLS\Core\Config;
use BDLS\PublishingAPI\API_Key_Repository;
use BDLS\PublishingAPI\API_Log_Repository;
use BDLS\PublishingAPI\API_Permissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and handles API key generation, revocation, deletion, and log review.
 */
final class API_Management_Page {

	public const MENU_SLUG     = 'bdls-api-management';
	public const PARENT_SLUG   = 'bdls-dashboard';

	private API_Key_Repository $keys;
	private API_Log_Repository $logs;

	/**
	 * Constructor.
	 *
	 * @param API_Key_Repository $keys Key repository.
	 * @param API_Log_Repository $logs Log repository.
	 */
	public function __construct( API_Key_Repository $keys, API_Log_Repository $logs ) {
		$this->keys = $keys;
		$this->logs = $logs;
	}

	/**
	 * Register WordPress admin menu, action handlers, and scoped assets.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_bdls_create_api_key', array( $this, 'handle_create_key' ) );
		add_action( 'admin_post_bdls_revoke_api_key', array( $this, 'handle_revoke_key' ) );
		add_action( 'admin_post_bdls_delete_api_key', array( $this, 'handle_delete_key' ) );
		add_action( 'admin_post_bdls_purge_api_logs', array( $this, 'handle_purge_logs' ) );
	}

	/**
	 * Register API Management under BD Local Shop (or standalone fallback if Article Manager is inactive).
	 *
	 * @return void
	 */
	public function add_menu_page(): void {
		$parent = defined( 'BDLS_ARTICLE_MANAGER_VERSION' ) ? self::PARENT_SLUG : self::MENU_SLUG;

		if ( self::MENU_SLUG === $parent ) {
			add_menu_page(
				__( 'BD Local Shop API', 'bdls-publishing-api' ),
				__( 'BD Local Shop', 'bdls-publishing-api' ),
				'manage_options',
				self::MENU_SLUG,
				array( $this, 'render' ),
				'dashicons-rest-api',
				26
			);
		} else {
			add_submenu_page(
				$parent,
				__( 'API Management', 'bdls-publishing-api' ),
				__( 'API Management', 'bdls-publishing-api' ),
				'manage_options',
				self::MENU_SLUG,
				array( $this, 'render' )
			);
		}
	}

	/**
	 * Enqueue API Management CSS & JS only on the API Management screen.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'bdls-publishing-api-admin',
			BDLS_PUBLISHING_API_URL . 'assets/css/api-admin.css',
			array(),
			BDLS_PUBLISHING_API_VERSION
		);

		wp_enqueue_script(
			'bdls-publishing-api-admin',
			BDLS_PUBLISHING_API_URL . 'assets/js/api-admin.js',
			array(),
			BDLS_PUBLISHING_API_VERSION,
			true
		);
	}

	/**
	 * Handle API key generation POST request.
	 *
	 * @return void
	 */
	public function handle_create_key(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to generate API keys.', 'bdls-publishing-api' ) );
		}

		check_admin_referer( 'bdls_create_api_key' );

		$key_name    = isset( $_POST['bdls_key_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bdls_key_name'] ) ) : '';
		$expires_at  = isset( $_POST['bdls_key_expires_at'] ) ? sanitize_text_field( wp_unslash( $_POST['bdls_key_expires_at'] ) ) : '';
		$permissions = isset( $_POST['bdls_key_permissions'] ) && is_array( $_POST['bdls_key_permissions'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['bdls_key_permissions'] ) )
			: array();

		$result  = $this->keys->create( $key_name, $permissions, '' !== $expires_at ? $expires_at : null, get_current_user_id() );
		$user_id = get_current_user_id();

		if ( is_wp_error( $result ) ) {
			set_transient( 'bdls_api_notice_' . $user_id, array( 'type' => 'error', 'message' => $result->get_error_message() ), 60 );
		} else {
			set_transient(
				'bdls_new_api_key_' . $user_id,
				array(
					'key_name'   => $result['key_name'],
					'key_prefix' => $result['key_prefix'],
					'raw_key'    => $result['raw_key'],
				),
				60
			);
			set_transient( 'bdls_api_notice_' . $user_id, array( 'type' => 'success', 'message' => __( 'API key generated. Copy it now—it will never be shown again.', 'bdls-publishing-api' ) ), 60 );
		}

		$this->redirect_back();
	}

	/**
	 * Handle API key revocation action.
	 *
	 * @return void
	 */
	public function handle_revoke_key(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to revoke API keys.', 'bdls-publishing-api' ) );
		}

		$key_id = isset( $_GET['key_id'] ) ? absint( $_GET['key_id'] ) : 0;
		check_admin_referer( 'bdls_revoke_api_key_' . $key_id );

		$ok      = $this->keys->revoke( $key_id );
		$message = $ok
			? __( 'API key revoked immediately.', 'bdls-publishing-api' )
			: __( 'API key could not be revoked or was already revoked.', 'bdls-publishing-api' );

		set_transient( 'bdls_api_notice_' . get_current_user_id(), array( 'type' => $ok ? 'success' : 'warning', 'message' => $message ), 60 );
		$this->redirect_back();
	}

	/**
	 * Handle API key deletion action.
	 *
	 * @return void
	 */
	public function handle_delete_key(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete API keys.', 'bdls-publishing-api' ) );
		}

		$key_id = isset( $_GET['key_id'] ) ? absint( $_GET['key_id'] ) : 0;
		check_admin_referer( 'bdls_delete_api_key_' . $key_id );

		$ok      = $this->keys->delete( $key_id );
		$message = $ok
			? __( 'API key deleted permanently.', 'bdls-publishing-api' )
			: __( 'API key could not be found.', 'bdls-publishing-api' );

		set_transient( 'bdls_api_notice_' . get_current_user_id(), array( 'type' => $ok ? 'success' : 'error', 'message' => $message ), 60 );
		$this->redirect_back();
	}

	/**
	 * Handle manual log retention purge action.
	 *
	 * @return void
	 */
	public function handle_purge_logs(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to purge API logs.', 'bdls-publishing-api' ) );
		}

		check_admin_referer( 'bdls_purge_api_logs' );

		$settings  = (array) get_option( Config::OPTION_SETTINGS, Config::get_default_settings() );
		$retention = isset( $settings['log_retention_days'] ) ? max( 7, (int) $settings['log_retention_days'] ) : 90;
		$deleted   = $this->logs->purge_older_than( $retention );

		set_transient(
			'bdls_api_notice_' . get_current_user_id(),
			array(
				'type'    => 'info',
				'message' => sprintf( __( 'Purged %d API log record(s) older than %d days.', 'bdls-publishing-api' ), $deleted, $retention ),
			),
			60
		);

		$this->redirect_back();
	}

	/**
	 * Render the API Management dashboard screen.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage BDLocalShop API keys.', 'bdls-publishing-api' ) );
		}

		$user_id  = get_current_user_id();
		$notice   = get_transient( 'bdls_api_notice_' . $user_id );
		$new_key  = get_transient( 'bdls_new_api_key_' . $user_id );

		if ( false !== $notice ) {
			delete_transient( 'bdls_api_notice_' . $user_id );
		}
		if ( false !== $new_key ) {
			delete_transient( 'bdls_new_api_key_' . $user_id );
		}

		$all_keys    = $this->keys->list_all();
		$log_page    = isset( $_GET['log_page'] ) ? max( 1, absint( $_GET['log_page'] ) ) : 1;
		$logs_result = $this->logs->query( array( 'page' => $log_page, 'per_page' => 20 ) );
		$permissions = API_Permissions::all();
		?>
		<div class="wrap bdls-api-wrap">
			<h1><?php esc_html_e( 'BD Local Shop — API Management', 'bdls-publishing-api' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Generate and manage external publishing API keys authenticated via the X-BDLS-API-Key header. Plaintext keys are shown only once upon creation.', 'bdls-publishing-api' ); ?>
			</p>

			<?php if ( is_array( $notice ) && ! empty( $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( (string) ( $notice['type'] ?? 'info' ) ); ?> is-dismissible">
					<p><?php echo esc_html( (string) $notice['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( is_array( $new_key ) && ! empty( $new_key['raw_key'] ) ) : ?>
				<div class="bdls-api-secret-banner" role="alert">
					<h2><?php esc_html_e( 'Save Your New API Key Now', 'bdls-publishing-api' ); ?></h2>
					<p>
						<strong><?php esc_html_e( 'Client:', 'bdls-publishing-api' ); ?></strong>
						<?php echo esc_html( (string) $new_key['key_name'] ); ?>
					</p>
					<p class="bdls-api-secret-row">
						<code id="bdls-generated-api-key"><?php echo esc_html( (string) $new_key['raw_key'] ); ?></code>
						<button
							type="button"
							class="button button-secondary"
							id="bdls-copy-api-key-btn"
							data-copied-label="<?php esc_attr_e( 'Copied!', 'bdls-publishing-api' ); ?>"
						>
							<?php esc_html_e( 'Copy API Key', 'bdls-publishing-api' ); ?>
						</button>
					</p>
					<p class="description">
						<?php esc_html_e( 'For security, only the SHA-256 hash is stored in the database. This full key will not be displayed again.', 'bdls-publishing-api' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div class="bdls-api-panel">
				<h2><?php esc_html_e( 'Generate New API Key', 'bdls-publishing-api' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bdls_create_api_key">
					<?php wp_nonce_field( 'bdls_create_api_key' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="bdls_key_name"><?php esc_html_e( 'API Client Name', 'bdls-publishing-api' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="bdls_key_name"
									name="bdls_key_name"
									class="regular-text"
									maxlength="120"
									required
									placeholder="<?php esc_attr_e( 'e.g., n8n Production Workflow', 'bdls-publishing-api' ); ?>"
								>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="bdls_key_expires_at"><?php esc_html_e( 'Expiration Date (Optional, Asia/Dhaka)', 'bdls-publishing-api' ); ?></label>
							</th>
							<td>
								<input
									type="date"
									id="bdls_key_expires_at"
									name="bdls_key_expires_at"
									min="<?php echo esc_attr( wp_date( 'Y-m-d', time() + DAY_IN_SECONDS, bdls_core()->scheduling()->get_timezone() ) ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Leave blank for a non-expiring key (can be revoked anytime).', 'bdls-publishing-api' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Permissions', 'bdls-publishing-api' ); ?></th>
							<td>
								<fieldset class="bdls-perm-grid">
									<?php foreach ( $permissions as $scope => $desc ) : ?>
										<label class="bdls-perm-item">
											<input type="checkbox" name="bdls_key_permissions[]" value="<?php echo esc_attr( $scope ); ?>">
											<span>
												<code><?php echo esc_html( $scope ); ?></code>
												<small><?php echo esc_html( $desc ); ?></small>
											</span>
										</label>
									<?php endforeach; ?>
								</fieldset>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Generate API Key', 'bdls-publishing-api' ) ); ?>
				</form>
			</div>

			<div class="bdls-api-panel">
				<h2><?php esc_html_e( 'API Keys', 'bdls-publishing-api' ); ?></h2>
				<?php if ( empty( $all_keys ) ) : ?>
					<p><?php esc_html_e( 'No API keys have been generated yet.', 'bdls-publishing-api' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Client Name', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Key Prefix', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Permissions', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Status', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Created (Asia/Dhaka)', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Expires', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Last Used', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'bdls-publishing-api' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $all_keys as $key ) : ?>
								<?php
								$key_id     = (int) $key['id'];
								$status     = (string) $key['status'];
								$revoke_url = wp_nonce_url( admin_url( 'admin-post.php?action=bdls_revoke_api_key&key_id=' . $key_id ), 'bdls_revoke_api_key_' . $key_id );
								$delete_url = wp_nonce_url( admin_url( 'admin-post.php?action=bdls_delete_api_key&key_id=' . $key_id ), 'bdls_delete_api_key_' . $key_id );
								?>
								<tr>
									<td><strong><?php echo esc_html( (string) $key['key_name'] ); ?></strong></td>
									<td><code><?php echo esc_html( (string) $key['key_prefix'] ); ?>...</code></td>
									<td>
										<?php foreach ( $key['permissions'] as $perm ) : ?>
											<code class="bdls-perm-chip"><?php echo esc_html( $perm ); ?></code>
										<?php endforeach; ?>
									</td>
									<td>
										<span class="bdls-status-badge bdls-status-badge--<?php echo esc_attr( $status ); ?>">
											<?php echo esc_html( ucfirst( $status ) ); ?>
										</span>
									</td>
									<td><?php echo esc_html( $this->format_utc_to_dhaka( (string) $key['created_at'] ) ); ?></td>
									<td><?php echo esc_html( $key['expires_at'] ? $this->format_utc_to_dhaka( (string) $key['expires_at'] ) : __( 'Never', 'bdls-publishing-api' ) ); ?></td>
									<td><?php echo esc_html( $key['last_used_at'] ? $this->format_utc_to_dhaka( (string) $key['last_used_at'] ) : __( 'Never', 'bdls-publishing-api' ) ); ?></td>
									<td>
										<?php if ( 'active' === $status ) : ?>
											<a
												class="button button-small"
												href="<?php echo esc_url( $revoke_url ); ?>"
												data-bdls-confirm="<?php esc_attr_e( 'Revoke this API key immediately?', 'bdls-publishing-api' ); ?>"
											>
												<?php esc_html_e( 'Revoke', 'bdls-publishing-api' ); ?>
											</a>
										<?php endif; ?>
										<a
											class="button button-small button-link-delete"
											href="<?php echo esc_url( $delete_url ); ?>"
											data-bdls-confirm="<?php esc_attr_e( 'Permanently delete this API key record?', 'bdls-publishing-api' ); ?>"
										>
											<?php esc_html_e( 'Delete', 'bdls-publishing-api' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<div class="bdls-api-panel">
				<div class="bdls-api-panel__head">
					<h2><?php esc_html_e( 'API Activity Logs', 'bdls-publishing-api' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="bdls_purge_api_logs">
						<?php wp_nonce_field( 'bdls_purge_api_logs' ); ?>
						<button type="submit" class="button"><?php esc_html_e( 'Purge Expired Logs', 'bdls-publishing-api' ); ?></button>
					</form>
				</div>

				<?php if ( empty( $logs_result['items'] ) ) : ?>
					<p><?php esc_html_e( 'No API requests have been logged yet.', 'bdls-publishing-api' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Timestamp (Asia/Dhaka)', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'API Key', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Method', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Endpoint', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Status', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'HTTP Code', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'Post ID', 'bdls-publishing-api' ); ?></th>
								<th><?php esc_html_e( 'IP Address', 'bdls-publishing-api' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $logs_result['items'] as $log ) : ?>
								<tr>
									<td><?php echo esc_html( $this->format_utc_to_dhaka( (string) $log['created_at'] ) ); ?></td>
									<td>
										<?php
										if ( ! empty( $log['key_prefix'] ) ) {
											echo esc_html( (string) $log['key_name'] ) . ' (<code>' . esc_html( (string) $log['key_prefix'] ) . '...</code>)';
										} else {
											esc_html_e( 'Unauthenticated / Unknown', 'bdls-publishing-api' );
										}
										?>
									</td>
									<td><code><?php echo esc_html( (string) $log['http_method'] ); ?></code></td>
									<td><code><?php echo esc_html( (string) $log['endpoint'] ); ?></code></td>
									<td><?php echo esc_html( (string) $log['request_status'] ); ?></td>
									<td><?php echo esc_html( (string) $log['response_code'] ); ?></td>
									<td><?php echo esc_html( ! empty( $log['post_id'] ) ? (string) $log['post_id'] : '—' ); ?></td>
									<td><?php echo esc_html( '' !== (string) $log['ip_address'] ? (string) $log['ip_address'] : '—' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Format a UTC MySQL datetime string in Asia/Dhaka for admin display.
	 *
	 * @param string $utc_datetime UTC datetime string.
	 * @return string
	 */
	private function format_utc_to_dhaka( string $utc_datetime ): string {
		if ( '' === $utc_datetime || '0000-00-00 00:00:00' === $utc_datetime ) {
			return '—';
		}

		try {
			$dt = new \DateTimeImmutable( $utc_datetime, new \DateTimeZone( 'UTC' ) );
			return $dt->setTimezone( bdls_core()->scheduling()->get_timezone() )->format( 'Y-m-d H:i:s' );
		} catch ( \Exception $e ) {
			return $utc_datetime;
		}
	}

	/**
	 * Redirect safely back to the API Management admin page.
	 *
	 * @return void
	 */
	private function redirect_back(): void {
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG ) );
			exit;
		}
	}
}
