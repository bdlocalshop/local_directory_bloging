<?php
/**
 * Template Name: BDLS Contact Us
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$contact_email = (string) get_theme_mod( 'bdls_contact_email', 'info@bdlocalshop.com' );

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary">
		<header class="bdls-page-header">
			<div class="bdls-container">
				<?php bdls_theme_breadcrumbs(); ?>
				<h1 class="bdls-page-header__title"><?php the_title(); ?></h1>
				<p class="bdls-page-header__desc">
					<?php
					echo esc_html(
						bdls_theme_t(
							'আপনার মতামত, ব্যবসার তথ্য বা সহযোগিতার জন্য আমাদের সাথে যোগাযোগ করুন।',
							'Get in touch with the BDLocalShop team for inquiries, story ideas, or business promotion.'
						)
					);
					?>
				</p>
			</div>
		</header>

		<section class="bdls-section">
			<div class="bdls-container">
				<div class="bdls-info-grid">
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'bdls-article-main' ); ?>>
						<div class="bdls-prose entry-content">
							<?php the_content(); ?>
						</div>
					</article>

					<aside class="bdls-info-card">
						<h2><?php echo esc_html( bdls_theme_t( 'সরাসরি যোগাযোগ', 'Direct Contact' ) ); ?></h2>
						<?php if ( '' !== $contact_email ) : ?>
							<p>
								<strong><?php echo esc_html( bdls_theme_t( 'ইমেইল:', 'Email:' ) ); ?></strong>
								<a href="<?php echo esc_url( 'mailto:' . $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a>
							</p>
						<?php endif; ?>
						<p>
							<strong><?php echo esc_html( bdls_theme_t( 'অবস্থান:', 'Location:' ) ); ?></strong>
							<?php echo esc_html( bdls_theme_t( 'বাংলাদেশ', 'Bangladesh' ) ); ?>
						</p>
						<p style="color: var(--bdls-text-muted);">
							<?php
							echo esc_html(
								bdls_theme_t(
									'ব্যবসা প্রচার সংক্রান্ত তথ্যের জন্য "আমাদের সাথে প্রচার করুন" পৃষ্ঠা দেখুন।',
									'For business feature inquiries, please also visit our Advertise With Us page.'
								)
							);
							?>
						</p>
						<a class="bdls-btn bdls-btn--outline" href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>">
							<?php echo esc_html( bdls_theme_t( 'ব্যবসা প্রচার পৃষ্ঠা', 'Advertise With Us' ) ); ?>
						</a>
					</aside>
				</div>
			</div>
		</section>
	</main>
<?php
endwhile;

get_footer();
