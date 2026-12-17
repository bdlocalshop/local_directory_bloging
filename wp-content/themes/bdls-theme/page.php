<?php
/**
 * Default Gutenberg-compatible Page Template (`page.php`).
 *
 * Also serves Privacy Policy and Terms & Conditions pages.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary">
		<header class="bdls-page-header">
			<div class="bdls-container">
				<?php bdls_theme_breadcrumbs(); ?>
				<h1 class="bdls-page-header__title"><?php the_title(); ?></h1>
				<?php
				$page_translations = bdls_theme_get_post_translations( get_the_ID() );
				if ( ! empty( $page_translations ) ) :
					?>
					<div class="bdls-article-meta">
						<?php foreach ( $page_translations as $t_lang => $t_item ) : ?>
							<a href="<?php echo esc_url( $t_item['url'] ); ?>" hreflang="<?php echo esc_attr( $t_lang ); ?>">
								<?php echo esc_html( $t_item['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</header>

		<section class="bdls-section">
			<div class="bdls-container">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'bdls-article-main' ); ?>>
					<div class="bdls-prose entry-content">
						<?php
						the_content();
						wp_link_pages(
							array(
								'before' => '<div class="bdls-pagination">',
								'after'  => '</div>',
							)
						);
						?>
					</div>
				</article>
			</div>
		</section>
	</main>
<?php
endwhile;

get_footer();
