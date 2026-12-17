<?php
/**
 * Shared archive listing section used by home, category, tag, and archive templates.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$archive_title = isset( $args['title'] ) ? (string) $args['title'] : get_the_archive_title();
$archive_desc  = isset( $args['description'] ) ? (string) $args['description'] : get_the_archive_description();
?>
<main id="primary">
	<header class="bdls-page-header">
		<div class="bdls-container">
			<?php bdls_theme_breadcrumbs(); ?>
			<h1 class="bdls-page-header__title"><?php echo wp_kses_post( $archive_title ); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( $archive_desc ) ) ) : ?>
				<div class="bdls-page-header__desc"><?php echo wp_kses_post( $archive_desc ); ?></div>
			<?php endif; ?>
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
