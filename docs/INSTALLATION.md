# BDLocalShop — Local Installation Guide

## Local Development Environment (XAMPP on Windows)

- **Local URL:** `http://localhost/BDLocalShop`
- **WordPress Version:** `7.2`
- **PHP Version:** `8.2.12` (`D:\applications\xampp\php\php.exe`)
- **Database:** MariaDB `10.4.32`
- **Database Name:** `bdlocalshop` (`utf8mb4_unicode_ci`)
- **Table Prefix:** `bdls_`

## Setup Steps Completed

1. Enabled `extension=gd` and `extension=zip` in `D:\applications\xampp\php\php.ini`.
2. Installed WordPress `7.2` core files into `D:\applications\xampp\htdocs\BDLocalShop\`.
3. Created MariaDB database `bdlocalshop`.
4. Configured `wp-config.php` (gitignored) with local database settings, random salts, `WP_ENVIRONMENT_TYPE = 'local'`, `WP_DEBUG = true`, `WP_DEBUG_LOG = true`, and `WP_DEBUG_DISPLAY = false`.

## Remaining Manual Setup

1. Ensure Apache and MySQL are running in the XAMPP Control Panel (restart Apache if it was running prior to the `php.ini` edit).
2. Open `http://localhost/BDLocalShop/` in a browser to complete the WordPress 5-minute installation (site title, admin username, password, and email).
3. In **Settings → General**, set:
   - **Site Language:** Bangla (`bn_BD`) or configure via Polylang Free when installed.
   - **Timezone:** `Asia/Dhaka` (UTC+6).
4. In **Settings → Permalinks**, select **Post name** (`/%postname%/`) so REST routes (`/wp-json/bdls/v1/`) work cleanly.
5. Activate the custom theme (`BDLocalShop`) and plugins (`BDLocalShop Core`, `BDLocalShop Article Manager`, `BDLocalShop Publishing API`) after completing Stage 2+ implementation.
