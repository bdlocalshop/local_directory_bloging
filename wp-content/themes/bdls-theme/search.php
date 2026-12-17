<?php
/**
 * Search Results Template (`search.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary">
	<header class="bdls-page-header">
		<div class="bdls-container">
			<?php bdls_theme_breadcrumbs(); ?>
			<h1 class="bdls-page-header__title">
				<?php
				echo esc_html(
					sprintf(
						bdls_theme_t( 'অনুসন্ধানের ফলাফল: "%s"', 'Search Results for: "%s"' ),
						get_search_query()
					)
				);
				?>
			</h1>
			<div style="margin-top: 1rem; max-width: 680px;">
				<?php get_template_part( 'template-parts/search-form', null, array( 'input_id' => 'bdls-results-search-input' ) ); ?>
			</div>
		</div>
	</header>

	<section class="bdls-section">
		<div class="bdls-container">
			<?php if ( have_posts() ) : ?>
				<div class="bdls-grid bdls-grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content-card', null, array( 'heading_tag' => 'h2' ) );
					endwhile;
					?>
				</div>
				<?php bdls_theme_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content-none' ); ?>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
