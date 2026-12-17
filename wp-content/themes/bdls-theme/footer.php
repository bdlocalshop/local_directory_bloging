<?php
/**
 * Theme Footer Template.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand         = bdls_theme_get_brand_copy();
$contact_email = (string) get_theme_mod( 'bdls_contact_email', 'info@bdlocalshop.com' );
$privacy_url   = bdls_theme_get_privacy_url();
?>
<footer class="bdls-site-footer">
	<div class="bdls-container">
		<div class="bdls-footer-grid">
			<div>
				<h2 class="bdls-footer-heading"><?php echo esc_html( $brand['name'] ); ?></h2>
				<p><?php echo esc_html( $brand['slogan'] ); ?></p>
				<p><?php echo esc_html( $brand['motto'] ); ?></p>
				<p><?php echo esc_html( $brand['description'] ); ?></p>
			</div>

			<div>
				<h2 class="bdls-footer-heading"><?php echo esc_html( bdls_theme_t( 'প্ল্যাটফর্ম', 'Platform' ) ); ?></h2>
				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'bdls-footer-links',
							'depth'          => 1,
						)
					);
					?>
				<?php else : ?>
					<ul class="bdls-footer-links">
						<li><a href="<?php echo esc_url( bdls_theme_home_url() ); ?>"><?php echo esc_html( bdls_theme_t( 'হোম', 'Home' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-about.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'আমাদের সম্পর্কে', 'About Us' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'ব্যবসা প্রচার করুন', 'Advertise With Us' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-contact.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'যোগাযোগ', 'Contact Us' ) ); ?></a></li>
					</ul>
				<?php endif; ?>
			</div>

			<div>
				<h2 class="bdls-footer-heading"><?php echo esc_html( bdls_theme_t( 'নীতিমালা', 'Legal' ) ); ?></h2>
				<ul class="bdls-footer-links">
					<li><a href="<?php echo esc_url( $privacy_url ); ?>"><?php echo esc_html( bdls_theme_t( 'গোপনীয়তা নীতি', 'Privacy Policy' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( rtrim( bdls_theme_home_url(), '/' ) . '/terms-and-conditions/' ); ?>"><?php echo esc_html( bdls_theme_t( 'শর্তাবলী', 'Terms & Conditions' ) ); ?></a></li>
				</ul>
			</div>

			<div>
				<h2 class="bdls-footer-heading"><?php echo esc_html( bdls_theme_t( 'যোগাযোগ', 'Connect' ) ); ?></h2>
				<ul class="bdls-footer-links">
					<?php if ( '' !== $contact_email ) : ?>
						<li><a href="<?php echo esc_url( 'mailto:' . $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a></li>
					<?php endif; ?>
					<li><span><?php echo esc_html( bdls_theme_t( 'বাংলাদেশ', 'Bangladesh' ) ); ?></span></li>
				</ul>
			</div>
		</div>

		<div class="bdls-footer-bottom">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $brand['name'] ); ?>. <?php echo esc_html( bdls_theme_t( 'সর্বস্বত্ব সংরক্ষিত।', 'All rights reserved.' ) ); ?></span>
			<span><?php echo esc_html( $brand['slogan'] ); ?></span>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
