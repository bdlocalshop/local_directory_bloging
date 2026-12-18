# BDLocalShop — Production Deployment & Configuration Guide

**Production Domain:** `https://bdlocalshop.com`  
**Canonical Timezone:** `Asia/Dhaka` (`UTC+06:00`)  
**Default Language:** Bangla (`bn_BD` via Polylang `bn`)  
**Secondary Language:** English (`en_US` via Polylang `en`)  
**API Base URL:** `https://bdlocalshop.com/wp-json/bdls/v1/`

> [!CAUTION]
> Never store real database passwords, WordPress salts, SSH keys, `.sql` database dumps, or `bdls_live_*` / `bdls_dev_*` API keys inside Git or the public web root. Use placeholder tokens in documentation and rotate any leaked credential immediately.

---

## 1. Deployment Artifact Scope (What to Upload)

Deploy only production application files to the document root (for example `/var/www/bdlocalshop/public_html`):

**Include:**
- WordPress core files (`7.2` or latest verified compatible `6.x`/`7.x` release)
- `wp-content/themes/bdls-theme/`
- `wp-content/plugins/bdls-core/`
- `wp-content/plugins/bdls-article-manager/`
- `wp-content/plugins/bdls-publishing-api/`
- `docs/openapi.yaml` (required by the public `/api-docs/` and `/api-docs/openapi.yaml` routes)
- Approved third-party WordPress.org plugins installed from official sources:
  - **Polylang Free** (`bn` default, `en` secondary)
  - **Rank Math SEO** (if enabled for metadata/sitemaps)

**Exclude (Do NOT Deploy to Public Web Root):**
- `tests/` (local automated test harnesses)
- `*.sql` / `bdlocalshop.sql` (local database dumps must never sit in the web root)
- `wp-content/debug.log` or any `*.log` / `*.tmp` / `*.bak` files
- Local `wp-config.php` or `.env` files

---

## 2. Server & PHP Requirements

- **PHP:** `8.1+` or `8.2+` (verified on `PHP 8.2.12`)
- **Required PHP Extensions:** `mysqli` / `pdo_mysql`, `gd`, `zip`, `mbstring`, `curl`, `openssl`, `json`, `intl`, `fileinfo`
- **Recommended PHP Settings (`php.ini` / FPM pool):**
  - `opcache.enable=1` (strongly recommended for fast WordPress & REST API response times)
  - `expose_php=Off`
  - `display_errors=Off`
  - `upload_max_filesize=40M` and `post_max_size=45M` (aligned with `bdls_core_settings['max_upload_mb']`)
  - `max_execution_time=60`
- **Database:** MariaDB `10.4+` or MySQL `8.0+` with `utf8mb4` / `utf8mb4_unicode_ci` (required for Bangla Unicode content and SEO metadata)

---

## 3. HTTPS & TLS Configuration

`bdls-publishing-api` enforces HTTPS when `WP_ENVIRONMENT_TYPE` is `'production'` (`Auth_Middleware::enforce_https_in_production()` rejects plain HTTP requests with `403 bdls_https_required`).

1. Provision a valid TLS certificate for `bdlocalshop.com` and `www.bdlocalshop.com` (e.g., Let's Encrypt / Certbot or hosting SSL).
2. Configure permanent HTTP → HTTPS redirects (`301`) at the web server (Apache or Nginx):

**Apache VirtualHost / Redirect Example:**
```apache
<VirtualHost *:80>
    ServerName bdlocalshop.com
    ServerAlias www.bdlocalshop.com
    Redirect permanent / https://bdlocalshop.com/
</VirtualHost>
```

**Nginx Server Block Snippet:**
```nginx
server {
    listen 80;
    server_name bdlocalshop.com www.bdlocalshop.com;
    return 301 https://bdlocalshop.com$request_uri;
}
```

3. Force SSL for WordPress Admin in `wp-config.php`:
```php
define( 'FORCE_SSL_ADMIN', true );
```
4. **Reverse Proxy / CDN Note (Cloudflare, Nginx Load Balancer):**
   By default, `bdls-publishing-api` trusts only WordPress `is_ssl()` (`bdls_trust_forwarded_proto` filter defaults to `false`) so clients cannot spoof `X-Forwarded-Proto: https` over plain HTTP. If TLS terminates at a trusted reverse proxy that strips client-supplied `X-Forwarded-Proto`, ensure WordPress sets `$_SERVER['HTTPS'] = 'on'` only when the request genuinely arrived from your trusted proxy / Cloudflare Full (Strict) TLS.

---

## 4. Secure Database Configuration

1. Create a dedicated production database and least-privilege user (never reuse `root` or local XAMPP credentials):

```sql
CREATE DATABASE bdlocalshop_prod
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'bdls_prod_user'@'localhost'
  IDENTIFIED BY '<STRONG_RANDOM_DB_PASSWORD>';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP
  ON bdlocalshop_prod.*
  TO 'bdls_prod_user'@'localhost';

FLUSH PRIVILEGES;
```
*(After initial installation and plugin table creation, `DROP` may optionally be revoked unless running plugin upgrades.)*

2. Use a non-default WordPress table prefix in `wp-config.php` (for example `$table_prefix = 'bdls_';`). BDLocalShop's auxiliary tables (`{prefix}bdls_api_keys` and `{prefix}bdls_api_logs`) automatically adapt to `$table_prefix`.
3. Never commit production `wp-config.php` or SQL backups into Git.

---

## 5. Production `wp-config.php` Template (Debug Disabled & Safe Logging)

Place error logs **outside** the public `public_html` directory (e.g., `/var/www/bdlocalshop/logs/php-wp-error.log`).

```php
<?php
// Database configuration (use environment variables or server-managed secrets).
define( 'DB_NAME', 'bdlocalshop_prod' );
define( 'DB_USER', 'bdls_prod_user' );
define( 'DB_PASSWORD', '<STRONG_RANDOM_DB_PASSWORD>' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', 'utf8mb4_unicode_ci' );

$table_prefix = 'bdls_';

// Generate unique production salts from https://api.wordpress.org/secret-key/1.1/salt/
define( 'AUTH_KEY',         '<GENERATE_UNIQUE_SALT>' );
define( 'SECURE_AUTH_KEY',  '<GENERATE_UNIQUE_SALT>' );
define( 'LOGGED_IN_KEY',    '<GENERATE_UNIQUE_SALT>' );
define( 'NONCE_KEY',        '<GENERATE_UNIQUE_SALT>' );
define( 'AUTH_SALT',        '<GENERATE_UNIQUE_SALT>' );
define( 'SECURE_AUTH_SALT', '<GENERATE_UNIQUE_SALT>' );
define( 'LOGGED_IN_SALT',   '<GENERATE_UNIQUE_SALT>' );
define( 'NONCE_SALT',       '<GENERATE_UNIQUE_SALT>' );

// Production environment & security hardening.
define( 'WP_ENVIRONMENT_TYPE', 'production' );
define( 'FORCE_SSL_ADMIN', true );
define( 'DISALLOW_FILE_EDIT', true );

// Disable debug display; log PHP/WordPress errors outside public web root.
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', false );
@ini_set( 'display_errors', '0' );
@ini_set( 'log_errors', '1' );
@ini_set( 'error_log', '/var/www/bdlocalshop/logs/wp-errors.log' );

// Disable traffic-triggered WP-Cron; use system crontab instead.
define( 'DISABLE_WP_CRON', true );

// Canonical site URLs.
define( 'WP_HOME', 'https://bdlocalshop.com' );
define( 'WP_SITEURL', 'https://bdlocalshop.com' );

/* That's all, stop editing! Happy publishing. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
```

### Error & Activity Logging Policy
- `BDLS\Core\Logger` automatically suppresses `debug`/`info` logs when `WP_DEBUG` / `WP_DEBUG_LOG` are disabled in production, emitting only `warning`/`error`/`critical` entries to PHP `error_log` while redacting keys matching `api_key`, `x-bdls-api-key`, `key_hash`, `password`, `secret`, `token`, `authorization`, and `salt`.
- API audit records in `{prefix}bdls_api_logs` strip query strings and retain metadata for the configured `log_retention_days` window (default `90` days, pruned daily by `bdls_daily_api_log_cleanup`).

---

## 6. File Permissions & Web Root Hardening

Run web server processes under a dedicated non-privileged user (`www-data` on Debian/Ubuntu, or hosting account user) and lock down permissions:

```bash
# Base directory ownership (adjust user:group for your server)
sudo chown -R deploy_user:www-data /var/www/bdlocalshop/public_html

# Directories 755, regular files 644
find /var/www/bdlocalshop/public_html -type d -exec chmod 755 {} \;
find /var/www/bdlocalshop/public_html -type f -exec chmod 644 {} \;

# Restrict wp-config.php strictly
chmod 640 /var/www/bdlocalshop/public_html/wp-config.php

# Ensure WordPress uploads and log directory (outside web root) are writable by web user
chmod 755 /var/www/bdlocalshop/public_html/wp-content/uploads
mkdir -p /var/www/bdlocalshop/logs
chown www-data:www-data /var/www/bdlocalshop/logs
chmod 750 /var/www/bdlocalshop/logs
```

### Block PHP Execution in Uploads (`wp-content/uploads/`)
Add `wp-content/uploads/.htaccess` on Apache (or equivalent Nginx location block):

**Apache (`wp-content/uploads/.htaccess`):**
```apache
<FilesMatch "\.(?i:php|phtml|php\d+|phar|pl|py|jsp|asp|sh|cgi)$">
    Require all denied
</FilesMatch>
```

**Nginx:**
```nginx
location ~* /(?:uploads|files)/.*\.php$ {
    deny all;
}
```

### Block Sensitive Dotfiles & Direct Log/SQL Access
Ensure `.git/`, `.htaccess`, `wp-config.php`, `*.log`, and `*.sql` are denied by Apache/Nginx (`Require all denied` / `deny all`) and never leave SQL dumps in `public_html`.

---

## 7. Production Permalink Settings & Rewrite Rules

REST endpoints (`/wp-json/bdls/v1/*`), Swagger UI (`/api-docs/`), the OpenAPI spec (`/api-docs/openapi.yaml`), and Polylang language URLs (`/en/`) require pretty permalinks:

1. In WordPress Admin → **Settings → Permalinks**, select **Post name** (`/%postname%/`) and click **Save Changes**.
2. Confirm Apache `mod_rewrite` (`AllowOverride All`) or Nginx `try_files` is active:

**Nginx WordPress Rewrite Rule:**
```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}
```

3. Verify the following URLs return `200 OK`:
   - `https://bdlocalshop.com/`
   - `https://bdlocalshop.com/wp-json/bdls/v1/health`
   - `https://bdlocalshop.com/api-docs/`
   - `https://bdlocalshop.com/api-docs/openapi.yaml`

---

## 8. Timezone & Server Cron Configuration (`Asia/Dhaka`)

1. In WordPress Admin → **Settings → General**, verify **Timezone** is `Asia/Dhaka`.
2. In **BD Local Shop → Settings**, verify **Configured Scheduling Timezone** is `Asia/Dhaka` and **Default Language** is `Bangla (bn)`.
3. Confirm `define( 'DISABLE_WP_CRON', true );` is present in `wp-config.php`.
4. Add a system crontab entry running every `2` minutes:

```cron
# Preferred (WP-CLI)
*/2 * * * * cd /var/www/bdlocalshop/public_html && /usr/local/bin/wp cron event run --due-now --quiet

# Alternative (HTTP loopback via curl)
*/2 * * * * /usr/bin/curl -fsS -m 30 https://bdlocalshop.com/wp-cron.php?doing_wp_cron > /dev/null 2>&1
```

5. Check **BD Local Shop → Dashboard** to verify `Server Cron Enabled (DISABLE_WP_CRON = true)`.

---

## 9. Production API Credentials (`bdls_live_*`)

When `WP_ENVIRONMENT_TYPE` is `'production'`, `API_Key_Repository` automatically generates keys with the **`bdls_live_`** prefix.

1. Never import or reuse local `bdls_dev_*` keys from development databases. Truncate or ensure `{prefix}bdls_api_keys` contains zero dev keys before cutover.
2. Sign in to `https://bdlocalshop.com/wp-admin/` with a strong production Administrator account.
3. Open **BD Local Shop → API Management**.
4. Create separate, least-privilege keys per external consumer:
   - **n8n Publishing Automation:** grant only required scopes (e.g., `articles:read`, `articles:create`, `articles:update`, `articles:publish`, `articles:schedule`, `media:upload`, `media:read`, `categories:read`, `tags:read`, `languages:read`; omit `articles:delete` unless automation trashing is required).
   - **Read-Only / Monitoring Integration:** grant only `articles:read`, `categories:read`, `tags:read`, `languages:read`.
5. Copy the plaintext key immediately from the one-time banner and store it in:
   - **n8n Credentials** (`Header Auth` credential for `X-BDLS-API-Key`)
   - **Python / Backend Environment Variable** (`BDLS_API_KEY`)
6. Set optional expiration dates and rotate/revoke keys immediately if any integration secret is suspected exposed.

---

## 10. Multilingual, SEO & Static Page Production Setup

1. Activate **bdls-core**, **bdls-article-manager**, **bdls-publishing-api**, and the **BDLocalShop (`bdls-theme`)** theme.
2. Install and activate **Polylang Free**:
   - Configure **Bangla (`bn`, locale `bn_BD`)** as the **default language** (URL prefix omitted or default per your Polylang setting).
   - Add **English (`en`, locale `en_US`)** as the **secondary language** (`/en/` prefix).
   - Assign **Primary**, **Top Utility**, and **Footer** menus for both `bn` and `en`.
3. Install and configure **Rank Math SEO** (if used) and verify XML sitemap + canonical behavior without duplicate meta tags.
4. Create and link translated pairs (`bn` + `en`) for static pages using their dedicated theme templates:
   - **About** (`template-about.php`)
   - **Contact** (`template-contact.php`)
   - **Advertise** (`template-advertise.php`)

---

## 11. Backup & Recovery Configuration

Store all backups **outside the public web root** and replicate off-server (encrypted cloud object storage or remote backup volume):

1. **Daily Automated Database Backup (`mysqldump`):**
   ```bash
   # Store in /var/backups/bdlocalshop/ (0700, root/backup user only), never in public_html
   mysqldump --single-transaction --quick -u bdls_backup_user -p'<BACKUP_PASS>' bdlocalshop_prod \
     | gzip > /var/backups/bdlocalshop/bdlocalshop_db_$(date +\%F).sql.gz
   ```
   - Retain daily backups for at least `14–30` days (weekly archives for `90` days).
2. **Media & Configuration Backup:**
   - Daily incremental sync of `wp-content/uploads/` (`rsync` / object storage snapshot).
   - Secure encrypted offline backup of production `wp-config.php`.
3. **Log Rotation (`/etc/logrotate.d/bdlocalshop`):**
   ```conf
   /var/www/bdlocalshop/logs/*.log {
       daily
       rotate 14
       compress
       missingok
       notifempty
       create 0640 www-data www-data
   }
   ```
4. **Restore Drill:** Test restoring `bdlocalshop_db_*.sql.gz` + `uploads/` into an isolated staging environment quarterly to confirm backup integrity.
