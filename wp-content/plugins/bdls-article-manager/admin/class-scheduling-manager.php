<?php
/**
 * Article scheduling workflows, row actions, and Asia/Dhaka cron diagnostics.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

use BDLS\Core\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Supports scheduling, editing, rescheduling, cancelling, and immediate publishing in Asia/Dhaka.
 */
final class Scheduling_Manager {

	public const NONCE_ACTION = 'bdls_save_article_schedule';
	public const NONCE_NAME   = 'bdls_article_schedule_nonce';

	/**
	 * Register WordPress scheduling admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_post', array( $this, 'save_metabox_action' ), 20, 2 );
		add_filter( 'post_row_actions', array( $this, 'add_row_actions' ), 10, 2 );
		add_action( 'admin_post_bdls_publish_now', array( $this, 'handle_publish_now' ) );
		add_action( 'admin_post_bdls_cancel_schedule', array( $this, 'handle_cancel_schedule' ) );
		add_action( 'admin_notices', array( $this, 'render_admin_notices' ) );
	}

	/**
	 * Register the BDLocalShop Scheduling meta box on native posts.
	 *
	 * @return void
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'bdls_article_scheduling_box',
			__( 'BDLocalShop Scheduling (Asia/Dhaka)', 'bdls-article-manager' ),
			array( $this, 'render' ),
			'post',
			'side',
			'default'
		);
	}

	/**
	 * Render scheduling status, cron verification, and quick reschedule/cancel controls.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		$scheduling     = bdls_core()->scheduling();
		$post_id        = (int) $post->ID;
		$status         = (string) $post->post_status;
		$next_cron      = $scheduling->get_next_cron_timestamp( $post_id );
		$tz             = $scheduling->get_timezone();
		$local_datetime = '';

		if ( '' !== $post->post_date && '0000-00-00 00:00:00' !== $post->post_date ) {
			try {
				$dt             = new \DateTimeImmutable( $post->post_date, $tz );
				$local_datetime = $dt->format( 'Y-m-d\TH:i' );
			} catch ( \Exception $e ) {
				$local_datetime = '';
			}
		}

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="bdls-scheduling-box">
			<p>
				<strong><?php esc_html_e( 'Current Status:', 'bdls-article-manager' ); ?></strong>
				<code><?php echo esc_html( $status ); ?></code><br>
				<strong><?php esc_html_e( 'Timezone:', 'bdls-article-manager' ); ?></strong>
				<code><?php echo esc_html( $tz->getName() ); ?></code>
			</p>

			<?php if ( 'future' === $status ) : ?>
				<p class="description">
					<?php
					if ( null !== $next_cron ) {
						echo esc_html(
							sprintf(
								/* translators: %s: formatted Asia/Dhaka timestamp */
								__( 'Cron event verified for %s (Asia/Dhaka).', 'bdls-article-manager' ),
								wp_date( 'Y-m-d H:i:s', $next_cron, $tz )
							)
						);
					} else {
						esc_html_e( 'Warning: No native publish_future_post cron event found. Re-save or reschedule to restore cron.', 'bdls-article-manager' );
					}
					?>
				</p>
			<?php endif; ?>

			<p>
				<label for="bdls_schedule_action"><strong><?php esc_html_e( 'Quick Schedule Action', 'bdls-article-manager' ); ?></strong></label><br>
				<select id="bdls_schedule_action" name="bdls_schedule_action" class="widefat">
					<option value="keep"><?php esc_html_e( '— Use WordPress Editor Status —', 'bdls-article-manager' ); ?></option>
					<option value="draft"><?php esc_html_e( 'Cancel Schedule / Return to Draft', 'bdls-article-manager' ); ?></option>
					<option value="publish"><?php esc_html_e( 'Publish Immediately', 'bdls-article-manager' ); ?></option>
					<option value="reschedule"><?php esc_html_e( 'Schedule / Reschedule (Asia/Dhaka)', 'bdls-article-manager' ); ?></option>
				</select>
			</p>

			<p>
				<label for="bdls_schedule_datetime"><strong><?php esc_html_e( 'Target Date & Time (Asia/Dhaka)', 'bdls-article-manager' ); ?></strong></label><br>
				<input
					type="datetime-local"
					id="bdls_schedule_datetime"
					name="bdls_schedule_datetime"
					class="widefat"
					value="<?php echo esc_attr( $local_datetime ); ?>"
				>
			</p>
		</div>
		<?php
	}

	/**
	 * Execute an explicit quick scheduling action when selected in the meta box.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_metabox_action( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ], $_POST['bdls_schedule_action'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['bdls_schedule_action'] ) );
		if ( 'keep' === $action || ! in_array( $action, array( 'draft', 'publish', 'reschedule' ), true ) ) {
			return;
		}

		if ( 'draft' === $action ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}
			$this->run_without_recursion(
				function () use ( $post_id ): void {
					bdls_core()->articles()->update( $post_id, array( 'status' => 'draft' ) );
				}
			);
			return;
		}

		if ( ! current_user_can( 'publish_post', $post_id ) ) {
			return;
		}

		if ( 'publish' === $action ) {
			$this->run_without_recursion(
				function () use ( $post_id ): void {
					bdls_core()->articles()->update( $post_id, array( 'status' => 'publish' ) );
				}
			);
			return;
		}

		if ( 'reschedule' === $action && isset( $_POST['bdls_schedule_datetime'] ) ) {
			$local_dt = sanitize_text_field( wp_unslash( $_POST['bdls_schedule_datetime'] ) );
			$iso      = bdls_core()->scheduling()->local_to_iso8601( $local_dt );
			if ( is_wp_error( $iso ) ) {
				set_transient( 'bdls_schedule_notice_' . get_current_user_id(), $iso->get_error_message(), 60 );
				return;
			}

			$this->run_without_recursion(
				function () use ( $post_id, $iso ): void {
					$result = bdls_core()->articles()->update(
						$post_id,
						array(
							'status'       => 'future',
							'scheduled_at' => $iso,
						)
					);
					if ( is_wp_error( $result ) ) {
						set_transient( 'bdls_schedule_notice_' . get_current_user_id(), $result->get_error_message(), 60 );
					}
				}
			);
		}
	}

	/**
	 * Add "Publish Now" and "Return to Draft" row actions for scheduled articles on edit.php.
	 *
	 * @param array<string, string> $actions Existing row actions.
	 * @param \WP_Post              $post    Current post object.
	 * @return array<string, string>
	 */
	public function add_row_actions( array $actions, \WP_Post $post ): array {
		if ( 'post' !== $post->post_type || 'future' !== $post->post_status ) {
			return $actions;
		}

		$post_id = (int) $post->ID;

		if ( current_user_can( 'publish_post', $post_id ) ) {
			$pub_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=bdls_publish_now&post_id=' . $post_id ),
				'bdls_publish_now_' . $post_id
			);
			$actions['bdls_publish_now'] = '<a href="' . esc_url( $pub_url ) . '">' . esc_html__( 'Publish Now', 'bdls-article-manager' ) . '</a>';
		}

		if ( current_user_can( 'edit_post', $post_id ) ) {
			$cancel_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=bdls_cancel_schedule&post_id=' . $post_id ),
				'bdls_cancel_schedule_' . $post_id
			);
			$actions['bdls_cancel_schedule'] = '<a href="' . esc_url( $cancel_url ) . '">' . esc_html__( 'Return to Draft', 'bdls-article-manager' ) . '</a>';
		}

		return $actions;
	}

	/**
	 * Handle "Publish Now" admin-post action for a scheduled article.
	 *
	 * @return void
	 */
	public function handle_publish_now(): void {
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		check_admin_referer( 'bdls_publish_now_' . $post_id );

		if ( $post_id <= 0 || ! current_user_can( 'publish_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to publish this article.', 'bdls-article-manager' ) );
		}

		$result = bdls_core()->articles()->update( $post_id, array( 'status' => 'publish' ) );
		$notice = is_wp_error( $result )
			? $result->get_error_message()
			: __( 'Scheduled article published immediately.', 'bdls-article-manager' );

		$this->redirect_with_notice( $notice, 'edit.php?post_type=post' );
	}

	/**
	 * Handle "Return to Draft" admin-post action for cancelling a scheduled article.
	 *
	 * @return void
	 */
	public function handle_cancel_schedule(): void {
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		check_admin_referer( 'bdls_cancel_schedule_' . $post_id );

		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to modify this article.', 'bdls-article-manager' ) );
		}

		$result = bdls_core()->articles()->update( $post_id, array( 'status' => 'draft' ) );
		$notice = is_wp_error( $result )
			? $result->get_error_message()
			: __( 'Scheduling cancelled; article returned to draft.', 'bdls-article-manager' );

		$this->redirect_with_notice( $notice, 'edit.php?post_status=draft&post_type=post' );
	}

	/**
	 * Render timezone configuration warning and transient scheduling feedback in wp-admin.
	 *
	 * @return void
	 */
	public function render_admin_notices(): void {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		if ( $user_id > 0 && function_exists( 'get_transient' ) ) {
			$notice = get_transient( 'bdls_schedule_notice_' . $user_id );
			if ( is_string( $notice ) && '' !== $notice ) {
				delete_transient( 'bdls_schedule_notice_' . $user_id );
				echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
			}
		}

		if ( current_user_can( 'manage_options' ) && ! bdls_core()->scheduling()->is_asia_dhaka_configured() ) {
			echo '<div class="notice notice-warning"><p>';
			echo esc_html(
				sprintf(
					/* translators: %s: required timezone Asia/Dhaka */
					__( 'BDLocalShop requires WordPress timezone to be set to %s (Settings → General → Timezone) for accurate article scheduling.', 'bdls-article-manager' ),
					Config::TIMEZONE
				)
			);
			echo '</p></div>';
		}
	}

	/**
	 * Execute an update callback while temporarily unhooking save_post_post to avoid recursion.
	 *
	 * @param callable $callback Update operation.
	 * @return void
	 */
	private function run_without_recursion( callable $callback ): void {
		remove_action( 'save_post_post', array( $this, 'save_metabox_action' ), 20 );
		try {
			$callback();
		} finally {
			add_action( 'save_post_post', array( $this, 'save_metabox_action' ), 20, 2 );
		}
	}

	/**
	 * Store transient notice and redirect safely within wp-admin.
	 *
	 * @param string $message Feedback message.
	 * @param string $target  Relative wp-admin path.
	 * @return void
	 */
	private function redirect_with_notice( string $message, string $target ): void {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		if ( $user_id > 0 && function_exists( 'set_transient' ) ) {
			set_transient( 'bdls_schedule_notice_' . $user_id, $message, 60 );
		}

		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( admin_url( $target ) );
			exit;
		}
	}
}
