# BDLocalShop Publishing API — Developer Documentation

**API Namespace:** `bdls/v1`  
**Production Base URL:** `https://bdlocalshop.com/wp-json/bdls/v1/`  
**Local Development Base URL:** `http://localhost/BDLocalShop/wp-json/bdls/v1/`  
**Interactive Swagger UI:** `https://bdlocalshop.com/api-docs/`  
**OpenAPI 3.0.3 Specification:** [docs/openapi.yaml](openapi.yaml) (`/api-docs/openapi.yaml`)

Related integration packages:
- **n8n Guide & Workflow:** [docs/n8n-integration.md](n8n-integration.md) · [bdlocalshop-publishing-workflow.json](n8n/bdlocalshop-publishing-workflow.json)
- **Python (`requests`) Examples:** [docs/python-examples.md](python-examples.md)
- **Postman Collection (v2.1):** [BDLocalShop-API.postman_collection.json](postman/BDLocalShop-API.postman_collection.json)
- **Scheduling & Cron Operations:** [docs/scheduling.md](scheduling.md)

---

## 1. Authentication

All endpoints except `GET /health` require an API key supplied in the `X-BDLS-API-Key` HTTP header:

```http
X-BDLS-API-Key: <your-api-key>
```

### Security Rules

- **Key Management:** Generate keys under WordPress Admin → **BD Local Shop → API Management**. The full plaintext key is displayed strictly once upon creation and stored only as a SHA-256 hash in `{prefix}bdls_api_keys`.
- **No Query Credentials:** Passing credentials via URL query parameters (such as `?api_key=...`) is rejected with `401 bdls_query_credentials_forbidden`.
- **HTTPS Required in Production:** Plain HTTP requests are rejected with `403 bdls_https_required` when WordPress runs in `production` environment mode.
- **Lifecycle Enforcement:** Revoked keys, expired keys, or keys whose WordPress user no longer exists fail immediately with `401`.

---

## 2. Granular Permissions

Every API key is restricted to the explicit permission scopes selected when creating the key:

| Permission Scope | Description | Required By |
|---|---|---|
| `languages:read` | Read supported language configuration (`bn`, `en`, Polylang status) | `GET /languages` |
| `categories:read` | Read WordPress article categories | `GET /categories` |
| `tags:read` | Read WordPress article tags | `GET /tags` |
| `articles:read` | Read published, draft, pending, scheduled, private, and trashed articles | `GET /articles`, `GET /articles/{id}` |
| `articles:create` | Create new articles (`draft` or `pending`) | `POST /articles` |
| `articles:update` | Partially or fully update existing non-trashed articles | `PUT /articles/{id}` |
| `articles:publish` | Publish articles immediately (`status: "publish"`) | `POST /articles`, `PUT /articles/{id}` (when `status` is `publish`) |
| `articles:schedule` | Schedule, reschedule, or clear scheduled publication (`status: "future"` or `scheduled_at`) | `POST /articles`, `PUT /articles/{id}` (when scheduling/cancelling) |
| `articles:delete` | Move articles safely to WordPress trash (permanent delete disallowed) | `DELETE /articles/{id}` |
| `media:upload` | Upload JPG/JPEG/PNG/WebP images to WordPress Media Library (owner must also hold WP `upload_files` capability) | `POST /media` |
| `media:read` | Retrieve WordPress Media Library attachment metadata | `GET /media/{id}` |

---

## 3. Rate Limiting, Idempotency & Scheduling

### Rate Limiting

- **Authenticated requests:** `60` requests per `60`-second window per API key.
- **Public `GET /health`:** `30` requests per `60`-second window per client IP.
- Every BDLocalShop API response attaches:
  - `X-RateLimit-Limit`
  - `X-RateLimit-Remaining`
  - `X-RateLimit-Reset`
- Exceeded limits return `429 bdls_rate_limit_exceeded` with a `Retry-After` header (seconds).

### Idempotency (`Idempotency-Key` on `POST /articles`)

- Supply `Idempotency-Key` (`1–128` characters matching `^[A-Za-z0-9._:-]+$`) when creating articles.
- Records are scoped to `(api_key_id, method, route, Idempotency-Key)` and paired with a SHA-256 canonical payload digest.
- **Identical retries** within the retention window (**`24` hours** default via `idempotency_retention_hours`, configurable `1–168` hours) return HTTP `200`, the existing article, and header `X-BDLS-Idempotent-Replay: true` without creating a duplicate post.
- Reusing a key with a modified payload returns `409 bdls_idempotency_conflict`; concurrent duplicate collisions return `409 bdls_idempotency_in_progress`.

### Scheduling (`Asia/Dhaka`)

- Scheduling timestamps (`scheduled_at`) must be valid future ISO 8601 strings containing an explicit timezone offset (e.g. `2027-01-15T10:30:00+06:00` or `Z`). Naive timestamps without offsets are rejected with `422`.
- All dates normalize to `Asia/Dhaka` (`UTC+06:00`) via WordPress `wp_timezone()` and rely on WordPress native `post_status = 'future'` and the `publish_future_post` cron hook.
- Cancel scheduling cleanly via `PUT /articles/{id}` with `{"status": "draft"}` or `{"scheduled_at": null}` (requires `articles:schedule` when touching `scheduled_at`).

---

## 4. Standardized JSON Envelopes & Error Codes

### Success Envelope

```json
{
  "success": true,
  "message": "Human-readable status message.",
  "data": {}
}
```

### Error Envelope

```json
{
  "success": false,
  "code": "bdls_validation_failed",
  "message": "Article validation failed.",
  "details": {
    "title": "Article title is required and cannot be empty."
  }
}
```

### Common HTTP Status & Error Codes

| HTTP Status | Representative Error Codes | Meaning |
|---|---|---|
| `400` | `bdls_invalid_json`, `bdls_invalid_payload`, `bdls_missing_file`, `bdls_upload_error`, `bdls_media_upload_failed` | Malformed JSON body or invalid upload request |
| `401` | `bdls_missing_api_key`, `bdls_invalid_api_key`, `bdls_revoked_api_key`, `bdls_expired_api_key`, `bdls_invalid_key_owner`, `bdls_query_credentials_forbidden` | Missing, rejected, or invalid authentication credential |
| `403` | `bdls_insufficient_permissions`, `bdls_upload_capability_denied`, `bdls_https_required` | Valid key lacks required scope/capability, or HTTP used in production |
| `404` | `bdls_article_not_found`, `bdls_media_not_found` | Target post or media attachment does not exist |
| `409` | `bdls_idempotency_conflict`, `bdls_idempotency_in_progress`, `bdls_idempotency_target_missing`, `bdls_article_trashed` | Payload conflict on reused key or updating a trashed post |
| `413` | `bdls_file_too_large` | Uploaded file exceeds `max_upload_mb` setting (`5` MB default) |
| `422` | `bdls_validation_failed`, `bdls_invalid_pagination`, `bdls_invalid_language`, `bdls_invalid_status`, `bdls_invalid_date`, `bdls_invalid_mime`, `bdls_permanent_delete_disabled` | Field/query validation failure or disallowed `force=true` delete |
| `429` | `bdls_rate_limit_exceeded` | Per-key (`60/min`) or per-IP (`30/min`) limit exceeded |
| `500` | `bdls_core_unavailable`, `bdls_internal_error` | Unexpected server-side processing error |

---

## 5. Endpoint Reference

### `GET /health` (Public)

Returns minimal non-sensitive API status only (`status`, `service`, `version`, `timezone`, `timestamp`). Rate-limited to `30 req/min` per IP.

```bash
curl -s https://bdlocalshop.com/wp-json/bdls/v1/health
```

```json
{
  "success": true,
  "message": "BDLocalShop Publishing API is healthy.",
  "data": {
    "status": "ok",
    "service": "bdlocalshop-publishing-api",
    "version": "0.1.0",
    "timezone": "Asia/Dhaka",
    "timestamp": "2026-12-17T16:45:00+00:00"
  }
}
```

---

### `GET /languages` (`languages:read`)

Returns supported languages (`bn` default, `en` secondary) and active Polylang configuration state.

```bash
curl -s -H "X-BDLS-API-Key: REPLACE_WITH_BDLS_API_KEY" \
  https://bdlocalshop.com/wp-json/bdls/v1/languages
```

```json
{
  "success": true,
  "message": "Supported languages retrieved.",
  "data": {
    "default_language": "bn",
    "polylang_active": true,
    "languages": [
      {
        "code": "bn",
        "name": "বাংলা (Bangla)",
        "locale": "bn_BD",
        "is_default": true,
        "configured": true
      },
      {
        "code": "en",
        "name": "English",
        "locale": "en_US",
        "is_default": false,
        "configured": true
      }
    ]
  }
}
```

---

### `GET /categories` (`categories:read`) & `GET /tags` (`tags:read`)

Paginated WordPress category (`category`) and tag (`post_tag`) discovery.

**Query Parameters:** `page` (default `1`), `per_page` (`1–100`, default `20`), `hide_empty` (`false`), `search` (string), `language` (`bn` | `en`).

```bash
curl -s -H "X-BDLS-API-Key: REPLACE_WITH_BDLS_API_KEY" \
  "https://bdlocalshop.com/wp-json/bdls/v1/categories?page=1&per_page=20"
```

```json
{
  "success": true,
  "message": "Categories retrieved.",
  "data": {
    "items": [
      {
        "id": 2,
        "name": "Local Business Stories",
        "slug": "local-business-stories",
        "description": "Stories about local businesses.",
        "parent": 0,
        "count": 5,
        "language": "bn"
      }
    ],
    "pagination": {
      "page": 1,
      "per_page": 20,
      "total": 1,
      "total_pages": 1
    },
    "filters": {
      "language": null,
      "search": null,
      "hide_empty": false
    }
  }
}
```

---

### `POST /media` (`media:upload`)

Uploads an image (`jpg`, `jpeg`, `png`, `webp`) using `multipart/form-data` into the WordPress Media Library.

**Form Fields:** `file` (required binary), `alt_text`, `title`, `caption`.

```bash
curl -s -X POST \
  -H "X-BDLS-API-Key: REPLACE_WITH_BDLS_API_KEY" \
  -F "file=@./dhaka-shop.webp" \
  -F "alt_text=Dhaka local handicraft shop" \
  -F "title=Dhaka Shop Banner" \
  https://bdlocalshop.com/wp-json/bdls/v1/media
```

```json
{
  "success": true,
  "message": "Media uploaded successfully.",
  "data": {
    "media_id": 15,
    "url": "https://bdlocalshop.com/wp-content/uploads/2026/12/dhaka-shop.webp",
    "filename": "dhaka-shop.webp",
    "mime_type": "image/webp",
    "alt_text": "Dhaka local handicraft shop",
    "title": "Dhaka Shop Banner",
    "caption": ""
  }
}
```

---

### `GET /media/{id}` (`media:read`)

Retrieves attachment details for an existing WordPress Media Library ID (`404 bdls_media_not_found` if absent).

---

### `POST /articles` (`articles:create`, + `articles:publish` / `articles:schedule`)

Creates a native WordPress post (`post_type = 'post'`). Supports optional `Idempotency-Key` header.

**Body Fields:** `title` (required), `content` (required, HTML sanitized via `wp_kses_post`), `excerpt`, `language` (`bn` default | `en`), `status` (`draft` default | `pending` | `publish` | `future`), `categories` (`int[]`), `tags` (`int[]`), `featured_media` (attachment ID or `0`/`null`), `seo_title`, `seo_description` (or nested `seo.{title,description}`), `scheduled_at` (required ISO 8601 when `status` is `future`), `translation_of` (source post ID).

```bash
curl -s -X POST \
  -H "X-BDLS-API-Key: REPLACE_WITH_BDLS_API_KEY" \
  -H "Idempotency-Key: cli-article-20261217-01" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "ঢাকার ঐতিহ্যবাহী স্থানীয় ব্যবসা",
    "content": "<p>স্থানীয় ব্যবসায়ীদের বিশ্বস্ত গল্প।</p>",
    "language": "bn",
    "status": "publish",
    "categories": [2],
    "tags": [3],
    "featured_media": 15,
    "seo_title": "ঢাকার স্থানীয় ব্যবসা | BDLocalShop"
  }' \
  https://bdlocalshop.com/wp-json/bdls/v1/articles
```

Returns HTTP `201 Created` (`Location` header + `X-BDLS-Idempotency-Retention` header when `Idempotency-Key` is provided) with the full `ArticleInternal` object.

---

### `GET /articles` & `GET /articles/{id}` (`articles:read`)

Retrieves paginated filtered articles or a single article.

- **List Query Parameters:** `page` (default `1`), `per_page` (`1–100`, default `10`), `status` (`publish` default | `draft` | `pending` | `future` | `private` | `trash` | `any`), `language` (`bn` | `en`), `category` (ID or slug), `tag` (ID or slug), `search`, `date_from`, `date_to`, `orderby` (`date` | `modified` | `title` | `id`), `order` (`ASC` | `DESC`), `include_internal` (`boolean`).
- **Privacy & Internal Metadata:** Published (`publish`) queries omit internal `seo` and `translations` metadata unless `include_internal=true` is explicitly requested by an authorized client; unpublished/private articles are accessible only to authorized `articles:read` clients.

---

### `PUT /articles/{id}` (`articles:update`, + conditional `articles:publish` / `articles:schedule`)

Updates only the supplied fields (`title`, `content`, `excerpt`, `language`, `status`, `categories`, `tags`, `featured_media`, `seo_title`, `seo_description`, `scheduled_at`, `translation_of`) without silently overwriting omitted fields.

- Reschedule a `future` article by sending `{"scheduled_at": "2027-02-01T14:00:00+06:00"}`.
- Cancel scheduling back to `draft` via `{"status": "draft"}` or `{"scheduled_at": null}`.
- Trashed articles return `409 bdls_article_trashed`.

---

### `DELETE /articles/{id}` (`articles:delete`)

Moves an article safely to WordPress trash (`post_status = 'trash'`) and clears any pending `publish_future_post` cron event. Permanent deletion (`?force=true`) is disabled in v1.0 (`422 bdls_permanent_delete_disabled`).

```bash
curl -s -X DELETE \
  -H "X-BDLS-API-Key: REPLACE_WITH_BDLS_API_KEY" \
  https://bdlocalshop.com/wp-json/bdls/v1/articles/42
```

```json
{
  "success": true,
  "message": "Article moved to trash.",
  "data": {
    "id": 42,
    "status": "trash",
    "already_trashed": false
  }
}
```
