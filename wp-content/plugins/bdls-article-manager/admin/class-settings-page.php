<?php
/**
 * BD Local Shop Settings screen using WordPress Settings API.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

use BDLS\Core\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages shared BDLocalShop configuration options safely with capability & nonce checks.
 */
final class Settings_Page {

	public const OPTION_GROUP = 'bdls_settings_group';

	/**
	 * Hook into admin_init to register settings.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register bdls_core_settings with WordPress Settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			Config::OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => Config::get_default_settings(),
			)
		);
	}

	/**
	 * Sanitize and validate submitted settings values.
	 *
	 * @param mixed $raw Raw submitted input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $raw ): array {
		$defaults = Config::get_default_settings();
		$input    = is_array( $raw ) ? $raw : array();

		$default_lang = isset( $input['default_language'] ) ? sanitize_key( (string) $input['default_language'] ) : $defaults['default_language'];
		if ( ! in_array( $default_lang, Config::SUPPORTED_LANGUAGES, true ) ) {
			$default_lang = Config::DEFAULT_LANGUAGE;
		}

		$max_upload_mb = isset( $input['max_upload_mb'] ) ? absint( $input['max_upload_mb'] ) : (int) $defaults['max_upload_mb'];
		$max_upload_mb = max( 1, min( 40, $max_upload_mb ) );

		$log_retention_days = isset( $input['log_retention_days'] ) ? absint( $input['log_retention_days'] ) : (int) $defaults['log_retention_days'];
		$log_retention_days = max( 7, min( 365, $log_retention_days ) );

		return array(
			'default_language'    => $default_lang,
			'supported_languages' => Config::SUPPORTED_LANGUAGES,
			'timezone'            => Config::TIMEZONE,
			'max_upload_mb'       => $max_upload_mb,
			'log_retention_days'  => $log_retention_days,
		);
	}

	/**
	 * Render the Settings admin screen.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage BDLocalShop settings.', 'bdls-article-manager' ) );
		}

		$settings = wp_parse_args(
			(array) get_option( Config::OPTION_SETTINGS, array() ),
			Config::get_default_settings()
		);
		?>
		<div class="wrap bdls-admin-wrap">
			<h1><?php esc_html_e( 'BD Local Shop — Settings', 'bdls-article-manager' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( self::OPTION_GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="bdls_default_language"><?php esc_html_e( 'Default Language', 'bdls-article-manager' ); ?></label>
						</th>
						<td>
							<select id="bdls_default_language" name="<?php echo esc_attr( Config::OPTION_SETTINGS ); ?>[default_language]">
								<option value="bn" <?php selected( $settings['default_language'], 'bn' ); ?>>
									<?php esc_html_e( 'Bangla (bn) — Recommended Default', 'bdls-article-manager' ); ?>
								</option>
								<option value="en" <?php selected( $settings['default_language'], 'en' ); ?>>
									<?php esc_html_e( 'English (en)', 'bdls-article-manager' ); ?>
								</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bdls_max_upload_mb"><?php esc_html_e( 'Max API/Media Image Size (MB)', 'bdls-article-manager' ); ?></label>
						</th>
						<td>
							<input
								id="bdls_max_upload_mb"
								type="number"
								min="1"
								max="40"
								class="small-text"
								name="<?php echo esc_attr( Config::OPTION_SETTINGS ); ?>[max_upload_mb]"
								value="<?php echo esc_attr( (string) $settings['max_upload_mb'] ); ?>"
							>
							<p class="description"><?php esc_html_e( 'Applies to JPG, JPEG, PNG, and WebP validation (1–40 MB).', 'bdls-article-manager' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="bdls_log_retention_days"><?php esc_html_e( 'API Log Retention (Days)', 'bdls-article-manager' ); ?></label>
						</th>
						<td>
							<input
								id="bdls_log_retention_days"
								type="number"
								min="7"
								max="365"
								class="small-text"
								name="<?php echo esc_attr( Config::OPTION_SETTINGS ); ?>[log_retention_days]"
								value="<?php echo esc_attr( (string) $settings['log_retention_days'] ); ?>"
							>
							<p class="description"><?php esc_html_e( 'Number of days to retain API activity log entries (7–365).', 'bdls-article-manager' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Configured Scheduling Timezone', 'bdls-article-manager' ); ?></th>
						<td><code><?php echo esc_html( Config::TIMEZONE ); ?></code></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
