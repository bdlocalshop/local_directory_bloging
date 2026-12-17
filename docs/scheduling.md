# BDLocalShop — Article Scheduling & Production Cron Guide

## 1. Timezone Policy

All BDLocalShop editorial and API scheduling operates in **`Asia/Dhaka` (UTC+06:00)** using WordPress native date and timezone APIs (`wp_timezone()`, `post_date` in `Asia/Dhaka`, `post_date_gmt` in UTC).

- In **WordPress Admin → Settings → General → Timezone**, ensure **Timezone** is set to `Asia/Dhaka` (also initialized automatically on `bdls-core` activation if unset).
- Never manually add or subtract `+6` hours in PHP.

## 2. Supported Scheduling Operations

Both WordPress Admin (`bdls-article-manager`) and `bdls-core` (`Article_Service` / `Scheduling_Service`) use WordPress native post statuses (`draft`, `pending`, `publish`, `future`):

1. **Save as Draft:** Stores post with `post_status = 'draft'`.
2. **Publish Immediately:** Stores post with `post_status = 'publish'` and current `Asia/Dhaka`/UTC timestamp; clears any prior `publish_future_post` cron hook.
3. **Schedule Future Publication:** Stores post with `post_status = 'future'`, validates future date in `Asia/Dhaka`, and relies on WordPress native `publish_future_post` single-event cron hook.
4. **Edit Scheduled Article:** Updates title, content, excerpt, categories, tags, featured image, or SEO fields while preserving `post_status = 'future'` and the scheduled publication date.
5. **Reschedule Article:** Updates `future` post to a new validated future timestamp via Gutenberg or the **BDLocalShop Scheduling (Asia/Dhaka)** meta box (`Quick Schedule Action → Schedule / Reschedule`).
6. **Cancel Scheduling / Return to Draft:** Moves a `future` article back to `draft` (via editor, **BDLocalShop Scheduling** meta box, or the **Return to Draft** row action under **BD Local Shop → Scheduled Articles**), resetting `post_date_gmt` and clearing `publish_future_post`.
7. **Publish Scheduled Article Immediately:** Moves a `future` article to `publish` immediately (via editor, meta box, or the **Publish Now** row action), clearing `publish_future_post`.

## 3. Production Server Cron Configuration

By default, WordPress triggers `wp-cron.php` only when a visitor loads a page. On low-traffic windows or cached sites, scheduled posts can miss their exact minute unless real server cron is configured.

### Step 1: Disable Traffic-Triggered WP-Cron in Production

In production `wp-config.php` (above `/* That's all, stop editing! */`):

```php
define( 'DISABLE_WP_CRON', true );
```

### Step 2: Configure Linux Crontab on Production Server

Run WordPress cron every 1–2 minutes via system cron.

**Option A — HTTP Trigger (`curl`):**

```cron
*/2 * * * * curl -fsS -m 30 https://bdlocalshop.com/wp-cron.php?doing_wp_cron > /dev/null 2>&1
```

**Option B — WP-CLI (Recommended if WP-CLI is installed):**

```cron
*/2 * * * * cd /path/to/bdlocalshop && /usr/local/bin/wp cron event run --due-now --quiet
```

### Step 3: Verify Cron & Scheduled Posts

1. Open **BD Local Shop → Dashboard** and confirm:
   - **Site Timezone:** `Asia/Dhaka`
   - **WP-Cron Mode:** `Server Cron Enabled (DISABLE_WP_CRON = true)`
2. Schedule a test draft 3–5 minutes in the future (`Asia/Dhaka`), inspect the **BDLocalShop Scheduling** meta box to confirm `Cron event verified`, and confirm it transitions automatically from `future` to `publish` after the scheduled minute passes.

## 4. REST API Scheduling & Idempotency Retention Policy

- **API Scheduling (`POST /articles`, `PUT /articles/{id}`):** Accepts ISO 8601 timestamps with explicit timezone offsets (normalizing `Z` or other offsets to `Asia/Dhaka` / UTC via `wp_timezone()`), validates future dates, supports rescheduling via `scheduled_at`, and supports cancellation via `{"status": "draft"}` or `{"scheduled_at": null}` (clearing `publish_future_post`).
- **Idempotency Retention Policy (`Idempotency-Key` on `POST /articles`):** Records are scoped per `(api_key_id, method, route, Idempotency-Key)`, paired with a SHA-256 request payload digest (`409` on payload mismatch or concurrent in-flight collision), and retained for **`24` hours** by default (`idempotency_retention_hours` in `bdls_core_settings`, configurable `1–168` hours). Expired records are automatically evicted on lookup and pruned daily via `bdls_daily_api_log_cleanup`.
