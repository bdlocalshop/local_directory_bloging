# BDLocalShop — Release Package Guide (`v0.1.0`)

**Release Version:** `0.1.0`  
**Target Environment:** `https://bdlocalshop.com` (`Asia/Dhaka`, WordPress `6.0+` / `7.2`, PHP `8.0+` / `8.2+`, MariaDB `10.4+` / MySQL `8.0+`)  
**Release Artifacts Directory:** `releases/0.1.0/`

> [!IMPORTANT]
> Release archives contain **zero** development secrets, local database dumps (`*.sql`), log files (`*.log`), `wp-config.php`, or test credentials. Never extract local `bdls_dev_*` keys or local test data into production.

---

## 1. Release Artifacts

| Artifact | Component | Required Order |
|---|---|---|
| `bdls-core-0.1.0.zip` | Core shared services (`Article_Service`, `Media_Service`, `Language_Service`, `Scheduling_Service`, `SEO_Service`, `Validation_Service`, `Database`, `Logger`) | **1st (Required Base)** |
| `bdls-article-manager-0.1.0.zip` | Editorial WordPress Admin UI (**BD Local Shop** dashboard, menus, scheduling, Media Library integration, SEO meta box) | **2nd** |
| `bdls-publishing-api-0.1.0.zip` | External REST API (`/wp-json/bdls/v1/*`), `X-BDLS-API-Key` auth, permissions, idempotency, rate limiting, API Management & Swagger UI | **3rd** |
| `bdls-theme-0.1.0.zip` | Bilingual (`bn` default / `en` secondary) public theme (`bdls-theme`) | **4th** |
| `bdlocalshop-api-docs-0.1.0.zip` | Public OpenAPI YAML (`docs/openapi.yaml`), API reference, n8n workflow, Python guide, Postman collection, Deployment & Release docs | Companion bundle |

Verify package integrity before uploading using `SHA256SUMS.txt` in `releases/0.1.0/`:

```bash
sha256sum -c SHA256SUMS.txt
```

```powershell
Get-FileHash .\releases\0.1.0\*.zip -Algorithm SHA256
```

---

## 2. Installation Instructions

Ensure WordPress core is installed and configured for production per [DEPLOYMENT.md](DEPLOYMENT.md) (`WP_ENVIRONMENT_TYPE = 'production'`, `HTTPS`, `WP_DEBUG = false`, `DISABLE_WP_CRON = true`).

### Method A — WordPress Admin Upload
1. Sign in to `https://bdlocalshop.com/wp-admin/` as an Administrator.
2. Go to **Plugins → Add New Plugin → Upload Plugin**:
   - Upload and install `bdls-core-0.1.0.zip` (do not activate other BDLocalShop plugins before `bdls-core`).
   - Upload and install `bdls-article-manager-0.1.0.zip`.
   - Upload and install `bdls-publishing-api-0.1.0.zip`.
3. Go to **Appearance → Themes → Add New Theme → Upload Theme**:
   - Upload and install `bdls-theme-0.1.0.zip`.
4. Extract `docs/openapi.yaml` from `bdlocalshop-api-docs-0.1.0.zip` into `<WP_ROOT>/docs/openapi.yaml` (or one directory above `ABSPATH` at `../docs/openapi.yaml`) so `https://bdlocalshop.com/api-docs/` and `https://bdlocalshop.com/api-docs/openapi.yaml` serve the live OpenAPI specification.

### Method B — WP-CLI / Server Deployment
```bash
wp plugin install bdls-core-0.1.0.zip
wp plugin install bdls-article-manager-0.1.0.zip
wp plugin install bdls-publishing-api-0.1.0.zip
wp theme install bdls-theme-0.1.0.zip

# Copy OpenAPI specification required by /api-docs/
unzip -j bdlocalshop-api-docs-0.1.0.zip "docs/openapi.yaml" -d /var/www/bdlocalshop/public_html/docs/
```

---

## 3. Activation Instructions

`bdls-article-manager` and `bdls-publishing-api` enforce dependency checks (`Requires Plugins: bdls-core` and `BDLS\Core\Dependencies::assert_on_activation()`). Activate strictly in this order:

1. Activate **BDLocalShop Core (`bdls-core`)**.
   - Creates/verifies `{prefix}bdls_api_keys` and `{prefix}bdls_api_logs`, initializes `bdls_core_version`, `bdls_core_db_version`, and `bdls_core_settings`, and initializes timezone to `Asia/Dhaka` if unset.
2. Activate **BDLocalShop Article Manager (`bdls-article-manager`)**.
3. Activate **BDLocalShop Publishing API (`bdls-publishing-api`)**.
   - Schedules daily log/idempotency pruning (`bdls_daily_api_log_cleanup`) and registers `/api-docs/` rewrite rules.
4. Activate **BDLocalShop (`bdls-theme`)** under **Appearance → Themes**.
5. Flush rewrite rules immediately:
   - Via Admin: **Settings → Permalinks → Save Changes** (`Post name` `/%postname%/`).
   - Or via WP-CLI: `wp rewrite flush --hard`.

---

## 4. Configuration Instructions

1. **General Settings:** Verify **Site Language** (`bn_BD` or Polylang default) and **Timezone** (`Asia/Dhaka`) under **Settings → General**.
2. **Polylang Free (Recommended/Required for `/en/`):** Install and activate **Polylang Free**, configure `bn` (`bn_BD`) as default and `en` (`en_US`) as secondary, then link **Primary**, **Top Utility**, and **Footer** menus for both languages.
3. **Rank Math SEO (Optional):** Install/activate Rank Math SEO if used; `bdls-theme` detects it automatically and avoids duplicate canonical/Open Graph tags.
4. **Static Pages:** Create **About**, **Contact**, and **Advertise** pages in `bn` (and `en` translations) assigned to `template-about.php`, `template-contact.php`, and `template-advertise.php`.
5. **Server Cron:** Ensure `define( 'DISABLE_WP_CRON', true );` is set in `wp-config.php` and a 2-minute Linux crontab runs `wp cron event run --due-now` (verified on **BD Local Shop → Dashboard**).
6. **Production API Keys:** Open **BD Local Shop → API Management**, generate scoped `bdls_live_*` keys for automation clients (n8n, Python), copy the plaintext secret once, and store in secure credential vaults / environment variables.
7. **Post-Activation Smoke Test:**
   - Visit `https://bdlocalshop.com/` and verify Bangla layout, mobile responsiveness, search, and archives.
   - Visit `https://bdlocalshop.com/api-docs/` and test `GET /wp-json/bdls/v1/health`.

---

## 5. API Documentation Included (`bdlocalshop-api-docs-0.1.0.zip`)

| File | Purpose |
|---|---|
| `docs/openapi.yaml` | Authoritative OpenAPI 3.0 specification for all `11` routes under `/wp-json/bdls/v1/` |
| `docs/API.md` | Complete authentication, permissions, schemas, error envelope, rate-limit, and idempotency reference |
| `docs/n8n-integration.md` | n8n credential setup and automation guide |
| `docs/n8n/bdlocalshop-publishing-workflow.json` | Importable n8n workflow (media upload → article create → immediate/scheduled publish + retry/error handling) |
| `docs/python-examples.md` | Executable Python `requests` integration examples using `BDLS_API_KEY` env var |
| `docs/postman/BDLocalShop-API.postman_collection.json` | Importable Postman collection parameterized with `base_url`, `api_key`, `article_id`, `media_id` |
| `docs/scheduling.md` | `Asia/Dhaka` scheduling and server cron specification |
| `docs/DEPLOYMENT.md` | Full production hardening, TLS, permissions, and backup guide |

---

## 6. Database Migration Notes

- **Native WordPress Storage:** All articles remain native `wp_posts` (`post_type = 'post'`) and all images remain native WordPress Media Library attachments (`wp_posts` `attachment` + `wp_postmeta`). No separate article or media tables exist.
- **Custom Auxiliary Tables (Prefix-Aware via `$wpdb->prefix`):**
  1. `{prefix}bdls_api_keys` — stores `key_name`, `key_prefix`, SHA-256 `key_hash` (never plaintext), JSON `permissions`, timestamps (`created_at`, `expires_at`, `last_used_at`, `revoked_at`), and `created_by`. Indexes: `PRIMARY`, `idx_key_hash` (unique), `idx_key_prefix`, `idx_revoked_expires`, `idx_created_by`.
  2. `{prefix}bdls_api_logs` — stores `api_key_id`, sanitized `endpoint`, `http_method`, `request_status`, `response_code`, `post_id`, `ip_address`, `created_at`. Indexes: `PRIMARY`, `idx_api_key_id`, `idx_post_id`, `idx_created_at`, `idx_status_code`.
- **Automatic Upgrade Behavior:** `BDLS\Core\Database::maybe_upgrade()` compares option `bdls_core_db_version` against `BDLS\Core\Config::DB_VERSION` and executes `dbDelta()` safely on upgrade without dropping existing keys or logs.
- **Deactivation Safety:** Deactivating any BDLocalShop plugin preserves all posts, media, settings, API keys, and activity logs (clearing only scheduled log-cleanup hooks and flushing permalinks).

---

## 7. Update Instructions

1. Take a full off-webroot **database backup** (`mysqldump` compressed) and file backup of `wp-content/themes/bdls-theme/`, `wp-content/plugins/bdls-*`, and `wp-content/uploads/`.
2. Enable temporary maintenance mode if performing live production updates (`wp maintenance-mode activate`).
3. Update components in dependency order (replace plugin/theme directories or upload new `.zip` packages with overwrite):
   1. `bdls-core-<version>.zip` first
   2. `bdls-article-manager-<version>.zip`
   3. `bdls-publishing-api-<version>.zip`
   4. `bdls-theme-<version>.zip`
   5. Replace `<WP_ROOT>/docs/openapi.yaml` from the new docs bundle
4. Run `wp cron event run --due-now` / hit an admin screen so `Database::maybe_upgrade()` applies any `dbDelta()` schema diff cleanly.
5. Flush rewrite rules (`wp rewrite flush --hard`) and object/page cache (`wp cache flush`).
6. Disable maintenance mode (`wp maintenance-mode deactivate`) and verify `GET /wp-json/bdls/v1/health`, `/api-docs/`, and a test article read/draft cycle.

---

## 8. Rollback Instructions

If any regression occurs after deployment or an upgrade:

1. **Enter Maintenance Mode:** `wp maintenance-mode activate` (or place temporary `.maintenance` page).
2. **Restore Previous Code Packages:**
   - Deactivate affected plugin(s) if needed (`wp plugin deactivate bdls-publishing-api bdls-article-manager`), restore the prior verified `bdls-core`, `bdls-article-manager`, `bdls-publishing-api`, `bdls-theme`, and `docs/openapi.yaml` directories/zips from backup, then reactivate in order (`bdls-core` first).
3. **Database Rollback (Only if DB schema or content changed adversely):**
   - Restore the pre-deployment `mysqldump` snapshot into the production database cleanly, preserving `wp-content/uploads/` consistency.
4. **Credential Safety Check:**
   - If a key or admin session was compromised during an incident, immediately revoke affected keys in **BD Local Shop → API Management** (or set `revoked_at = UTC_TIMESTAMP()` in `{prefix}bdls_api_keys`) and rotate WordPress salts/admin passwords.
5. **Flush & Verify:**
   - Run `wp rewrite flush --hard` and `wp cache flush`.
   - Deactivate maintenance mode and confirm `https://bdlocalshop.com/`, `https://bdlocalshop.com/wp-json/bdls/v1/health`, and recent posts render without errors.
