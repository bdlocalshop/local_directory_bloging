<?php
/**
 * BD Local Shop editorial dashboard screen.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders editorial overview counts, quick actions, and system status.
 */
final class Dashboard_Page {

	/**
	 * Collect article and environment summary metrics.
	 *
	 * @return array<string, mixed>
	 */
	public function get_summary_data(): array {
		$counts = function_exists( 'wp_count_posts' ) ? wp_count_posts( 'post' ) : (object) array();
		$core   = bdls_core();

		return array(
			'publish'         => (int) ( $counts->publish ?? 0 ),
			'future'          => (int) ( $counts->future ?? 0 ),
			'draft'           => (int) ( $counts->draft ?? 0 ),
			'pending'         => (int) ( $counts->pending ?? 0 ),
			'trash'           => (int) ( $counts->trash ?? 0 ),
			'polylang_active' => $core->languages()->is_polylang_active(),
			'rank_math_active'=> $core->seo()->is_rank_math_active(),
			'cron'            => $core->scheduling()->get_cron_status(),
		);
	}

	/**
	 * Render the Dashboard admin page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bdls-article-manager' ) );
		}

		$data = $this->get_summary_data();
		?>
		<div class="wrap bdls-admin-wrap">
			<h1><?php esc_html_e( 'BD Local Shop — Editorial Dashboard', 'bdls-article-manager' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Manage Bangla and English articles, media, and scheduled publications using WordPress native posts and Gutenberg.', 'bdls-article-manager' ); ?>
			</p>

			<div class="bdls-admin-stats">
				<a class="bdls-stat-card" href="<?php echo esc_url( admin_url( 'edit.php?post_status=publish&post_type=post' ) ); ?>">
					<span class="bdls-stat-card__value"><?php echo esc_html( (string) $data['publish'] ); ?></span>
					<span class="bdls-stat-card__label"><?php esc_html_e( 'Published Articles', 'bdls-article-manager' ); ?></span>
				</a>
				<a class="bdls-stat-card" href="<?php echo esc_url( admin_url( 'edit.php?post_status=future&post_type=post' ) ); ?>">
					<span class="bdls-stat-card__value"><?php echo esc_html( (string) $data['future'] ); ?></span>
					<span class="bdls-stat-card__label"><?php esc_html_e( 'Scheduled Articles', 'bdls-article-manager' ); ?></span>
				</a>
				<a class="bdls-stat-card" href="<?php echo esc_url( admin_url( 'edit.php?post_status=draft&post_type=post' ) ); ?>">
					<span class="bdls-stat-card__value"><?php echo esc_html( (string) $data['draft'] ); ?></span>
					<span class="bdls-stat-card__label"><?php esc_html_e( 'Drafts', 'bdls-article-manager' ); ?></span>
				</a>
				<a class="bdls-stat-card" href="<?php echo esc_url( admin_url( 'edit.php?post_status=pending&post_type=post' ) ); ?>">
					<span class="bdls-stat-card__value"><?php echo esc_html( (string) $data['pending'] ); ?></span>
					<span class="bdls-stat-card__label"><?php esc_html_e( 'Pending Review', 'bdls-article-manager' ); ?></span>
				</a>
			</div>

			<div class="bdls-admin-panels">
				<div class="bdls-admin-panel">
					<h2><?php esc_html_e( 'Quick Actions', 'bdls-article-manager' ); ?></h2>
					<p class="bdls-admin-actions">
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">
							<?php esc_html_e( 'Add New Article', 'bdls-article-manager' ); ?>
						</a>
						<a class="button" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
							<?php esc_html_e( 'All Articles', 'bdls-article-manager' ); ?>
						</a>
						<a class="button" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>">
							<?php esc_html_e( 'Media Library', 'bdls-article-manager' ); ?>
						</a>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Admin_Menu::SETTINGS_SLUG ) ); ?>">
								<?php esc_html_e( 'Settings', 'bdls-article-manager' ); ?>
							</a>
						<?php endif; ?>
					</p>
				</div>

				<div class="bdls-admin-panel">
					<h2><?php esc_html_e( 'Platform Integrations & Scheduling', 'bdls-article-manager' ); ?></h2>
					<table class="widefat striped">
						<tbody>
							<tr>
								<th><?php esc_html_e( 'Polylang Free (bn / en)', 'bdls-article-manager' ); ?></th>
								<td>
									<?php
									echo $data['polylang_active']
										? esc_html__( 'Active', 'bdls-article-manager' )
										: esc_html__( 'Not Active (install & activate Polylang Free for bilingual workflows)', 'bdls-article-manager' );
									?>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( 'Rank Math SEO Free', 'bdls-article-manager' ); ?></th>
								<td>
									<?php
									echo $data['rank_math_active']
										? esc_html__( 'Active (synced with BDLS SEO fields)', 'bdls-article-manager' )
										: esc_html__( 'Not Active (using built-in BDLS SEO metadata)', 'bdls-article-manager' );
									?>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( 'Site Timezone', 'bdls-article-manager' ); ?></th>
								<td><?php echo esc_html( (string) ( $data['cron']['timezone'] ?? 'Asia/Dhaka' ) ); ?></td>
							</tr>
							<tr>
								<th><?php esc_html_e( 'WP-Cron Mode', 'bdls-article-manager' ); ?></th>
								<td>
									<?php
									echo ! empty( $data['cron']['disable_wp_cron'] )
										? esc_html__( 'Server Cron Enabled (DISABLE_WP_CRON = true)', 'bdls-article-manager' )
										: esc_html__( 'Traffic-Triggered WP-Cron (configure server cron for production)', 'bdls-article-manager' );
									?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}
}
