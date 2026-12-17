<?php
/**
 * Theme Header Template.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand = bdls_theme_get_brand_copy();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="bdls-skip-link" href="#primary">
	<?php echo esc_html( bdls_theme_t( 'মূল বিষয়বস্তুতে যান', 'Skip to main content' ) ); ?>
</a>

<div class="bdls-utility-bar">
	<div class="bdls-container bdls-utility-bar__inner">
		<p class="bdls-utility-bar__motto"><?php echo esc_html( $brand['motto'] ); ?></p>
		<?php if ( has_nav_menu( 'utility' ) ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'utility',
					'container'      => false,
					'menu_class'     => 'bdls-utility-bar__links',
					'depth'          => 1,
				)
			);
			?>
		<?php else : ?>
			<ul class="bdls-utility-bar__links">
				<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-about.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'আমাদের সম্পর্কে', 'About Us' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'বিজ্ঞাপন', 'Advertise' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-contact.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'যোগাযোগ', 'Contact' ) ); ?></a></li>
			</ul>
		<?php endif; ?>
	</div>
</div>

<header class="bdls-site-header">
	<div class="bdls-container bdls-header-main">
		<div class="bdls-logo-area">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="bdls-brand" href="<?php echo esc_url( bdls_theme_home_url() ); ?>">
					<span class="bdls-brand__mark" aria-hidden="true">BD</span>
					<span class="bdls-brand__text">
						<span class="bdls-brand__name"><?php echo esc_html( $brand['name'] ); ?></span>
						<span class="bdls-brand__slogan"><?php echo esc_html( $brand['slogan'] ); ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>

		<nav class="bdls-primary-nav" aria-label="<?php echo esc_attr( bdls_theme_t( 'মূল মেনু', 'Primary Navigation' ) ); ?>">
			<?php if ( has_nav_menu( 'primary' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'bdls-nav-list',
						'depth'          => 2,
					)
				);
				?>
			<?php else : ?>
				<ul class="bdls-nav-list">
					<li><a href="<?php echo esc_url( bdls_theme_home_url() ); ?>"><?php echo esc_html( bdls_theme_t( 'হোম', 'Home' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-about.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'আমাদের সম্পর্কে', 'About' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'ব্যবসা প্রচার', 'Advertise' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-contact.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'যোগাযোগ', 'Contact' ) ); ?></a></li>
				</ul>
			<?php endif; ?>
		</nav>

		<div class="bdls-header-actions">
			<button
				type="button"
				class="bdls-icon-btn bdls-search-toggle"
				aria-expanded="false"
				aria-controls="bdls-header-search"
				aria-label="<?php echo esc_attr( bdls_theme_t( 'অনুসন্ধান খুলুন', 'Toggle search' ) ); ?>"
			>
				<span aria-hidden="true">&#128269;</span>
			</button>

			<?php get_template_part( 'template-parts/language-switcher' ); ?>

			<button
				type="button"
				class="bdls-icon-btn bdls-mobile-toggle"
				aria-expanded="false"
				aria-controls="bdls-mobile-drawer"
				aria-label="<?php echo esc_attr( bdls_theme_t( 'মেনু খুলুন', 'Toggle navigation menu' ) ); ?>"
			>
				<span aria-hidden="true">&#9776;</span>
			</button>
		</div>
	</div>

	<div id="bdls-header-search" class="bdls-header-search" hidden>
		<div class="bdls-container">
			<?php get_template_part( 'template-parts/search-form', null, array( 'input_id' => 'bdls-header-search-input' ) ); ?>
		</div>
	</div>

	<div id="bdls-mobile-drawer" class="bdls-mobile-drawer" hidden>
		<div class="bdls-container">
			<nav aria-label="<?php echo esc_attr( bdls_theme_t( 'মোবাইল মেনু', 'Mobile Navigation' ) ); ?>">
				<?php if ( has_nav_menu( 'primary' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'bdls-nav-list',
							'depth'          => 2,
						)
					);
					?>
				<?php else : ?>
					<ul class="bdls-nav-list">
						<li><a href="<?php echo esc_url( bdls_theme_home_url() ); ?>"><?php echo esc_html( bdls_theme_t( 'হোম', 'Home' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-about.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'আমাদের সম্পর্কে', 'About Us' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'বিজ্ঞাপন ও প্রচার', 'Advertise With Us' ) ); ?></a></li>
						<li><a href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-contact.php' ) ); ?>"><?php echo esc_html( bdls_theme_t( 'যোগাযোগ', 'Contact Us' ) ); ?></a></li>
					</ul>
				<?php endif; ?>
			</nav>
			<p class="bdls-mobile-drawer__motto"><?php echo esc_html( $brand['motto'] ); ?></p>
		</div>
	</div>
</header>
