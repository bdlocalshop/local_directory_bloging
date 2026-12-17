# BDLocalShop Theme (`bdls-theme`)

Custom bilingual (Bangla default `bn`, English `en`) WordPress theme for [BDLocalShop](https://bdlocalshop.com).

## Templates & Modular Structure

- **Bootstrap & Presentation Helpers:** `functions.php`, `inc/class-theme.php`, `inc/template-tags.php`
- **Assets:** `assets/css/main.css` (mobile-first CSS3 design tokens, Noto Sans Bengali + Plus Jakarta Sans), `assets/js/main.js` (vanilla accessible drawer, search toggle, copy-link)
- **WordPress Template Hierarchy:**
  - `front-page.php` (Homepage)
  - `home.php` (Blog archive)
  - `single.php` (Article detail)
  - `page.php` (Gutenberg pages, Privacy Policy, Terms)
  - `category.php`, `tag.php`, `archive.php`, `index.php`
  - `search.php`, `404.php`
  - `header.php`, `footer.php`
- **Custom Page Templates (`page-templates/`):**
  - `template-about.php` (`BDLS About Us`)
  - `template-contact.php` (`BDLS Contact Us`)
  - `template-advertise.php` (`BDLS Advertise With Us`)
- **Reusable Template Parts (`template-parts/`):**
  - `content-card.php`, `content-none.php`, `archive-loop.php`, `language-switcher.php`, `search-form.php`, `share-buttons.php`

## Architecture Boundary

Contains presentation, layout, and WordPress template logic only. No API authentication or article database business logic lives in the theme.
