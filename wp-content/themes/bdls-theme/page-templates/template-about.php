<?php
/**
 * Template Name: BDLS About Us
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$brand = bdls_theme_get_brand_copy();

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary">
		<header class="bdls-page-header">
			<div class="bdls-container">
				<?php bdls_theme_breadcrumbs(); ?>
				<h1 class="bdls-page-header__title"><?php the_title(); ?></h1>
				<p class="bdls-page-header__desc"><?php echo esc_html( $brand['description'] ); ?></p>
			</div>
		</header>

		<section class="bdls-section">
			<div class="bdls-container">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'bdls-article-main' ); ?>>
					<div class="bdls-prose entry-content">
						<?php the_content(); ?>
					</div>
				</article>

				<div class="bdls-info-grid bdls-info-grid--3">
					<section class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'আমাদের স্লোগান', 'Our Slogan' ) ); ?></h2>
						<p><?php echo esc_html( $brand['slogan'] ); ?></p>
					</section>
					<section class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'মূল বিশ্বাস', 'Our Motto' ) ); ?></h2>
						<p><?php echo esc_html( $brand['motto'] ); ?></p>
					</section>
					<section class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'আমাদের লক্ষ্য', 'Our Mission' ) ); ?></h2>
						<p>
							<?php
							echo esc_html(
								bdls_theme_t(
									'বাংলাদেশের স্থানীয় ক্ষুদ্র ও মাঝারি ব্যবসা এবং সেবাসমূহকে মানুষের কাছে নির্ভরযোগ্যভাবে তুলে ধরা।',
									'Increasing online visibility for Bangladeshi small and medium businesses while connecting communities with trusted services.'
								)
							);
							?>
						</p>
					</section>
				</div>
			</div>
		</section>
	</main>
<?php
endwhile;

get_footer();
