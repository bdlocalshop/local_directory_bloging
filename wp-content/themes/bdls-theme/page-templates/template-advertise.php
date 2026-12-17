<?php
/**
 * Template Name: BDLS Advertise With Us
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$brand       = bdls_theme_get_brand_copy();
$contact_url = bdls_theme_get_template_page_url( 'page-templates/template-contact.php' );

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary">
		<header class="bdls-page-header">
			<div class="bdls-container">
				<?php bdls_theme_breadcrumbs(); ?>
				<h1 class="bdls-page-header__title"><?php the_title(); ?></h1>
				<p class="bdls-page-header__desc"><?php echo esc_html( $brand['slogan'] ); ?></p>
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
						<h2><?php echo esc_html( bdls_theme_t( 'বিশ্বাসযোগ্য পরিচিতি', 'Trusted Visibility' ) ); ?></h2>
						<p>
							<?php
							echo esc_html(
								bdls_theme_t(
									'সম্পাদকীয় গল্পের মাধ্যমে স্থানীয় ক্রেতাদের কাছে আপনার ব্যবসা ও সেবার সঠিক বিবরণ পৌঁছে দিন।',
									'Present your business story and services clearly to local customers through editorial features.'
								)
							);
							?>
						</p>
					</section>
					<section class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'বাংলা ও ইংরেজি প্রচার', 'Bilingual Reach' ) ); ?></h2>
						<p>
							<?php
							echo esc_html(
								bdls_theme_t(
									'বাংলা ও ইংরেজি—উভয় ভাষার পাঠকদের কাছে আপনার স্থানীয় উদ্যোগকে পরিচিত করুন।',
									'Reach readers across Bangladesh in both Bangla and English.'
								)
							);
							?>
						</p>
					</section>
					<section class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'শুরু করুন', 'Get Featured' ) ); ?></h2>
						<p>
							<?php
							echo esc_html(
								bdls_theme_t(
									'আপনার ব্যবসার তথ্য নিয়ে আমাদের সম্পাদকীয় দলের সাথে যোগাযোগ করুন।',
									'Reach out to our editorial team with your business profile and story details.'
								)
							);
							?>
						</p>
						<a class="bdls-btn bdls-btn--primary" href="<?php echo esc_url( $contact_url ); ?>">
							<?php echo esc_html( bdls_theme_t( 'যোগাযোগ করুন', 'Contact Editorial Team' ) ); ?>
						</a>
					</section>
				</div>
			</div>
		</section>
	</main>
<?php
endwhile;

get_footer();
