<?php
/**
 * 404 Not Found Template (`404.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary">
	<section class="bdls-section">
		<div class="bdls-container">
			<div class="bdls-article-main" style="max-width: 720px; margin-inline: auto; text-align: center;">
				<p class="bdls-badge" style="margin-bottom: 1rem;">404</p>
				<h1 class="bdls-page-header__title">
					<?php echo esc_html( bdls_theme_t( 'পৃষ্ঠাটি খুঁজে পাওয়া যায়নি', 'Page Not Found' ) ); ?>
				</h1>
				<p style="margin-bottom: 1.5rem; color: var(--bdls-text-muted);">
					<?php
					echo esc_html(
						bdls_theme_t(
							'দুঃখিত, আপনি যে পৃষ্ঠাটি খুঁজছেন তা সরানো হয়েছে বা অস্তিত্ব নেই। নিচে অনুসন্ধান করুন অথবা হোমপেজে ফিরে যান।',
							'Sorry, the page you are looking for may have been moved or does not exist. Try searching below or return to the homepage.'
						)
					);
					?>
				</p>

				<div style="margin-bottom: 1.5rem;">
					<?php get_template_part( 'template-parts/search-form', null, array( 'input_id' => 'bdls-404-search-input' ) ); ?>
				</div>

				<a class="bdls-btn bdls-btn--primary" href="<?php echo esc_url( bdls_theme_home_url() ); ?>">
					<?php echo esc_html( bdls_theme_t( 'হোমপেজে ফিরে যান', 'Back to Homepage' ) ); ?>
				</a>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
