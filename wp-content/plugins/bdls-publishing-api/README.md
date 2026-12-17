# BDLocalShop Publishing API (`bdls-publishing-api`)

External REST API plugin for BDLocalShop (`/wp-json/bdls/v1/`).

## Implemented Components (Stages 5.2–6.1)

- **Permissions Registry:** `BDLS\PublishingAPI\API_Permissions` (all 11 PRD permission scopes).
- **API Key Repository:** `BDLS\PublishingAPI\API_Key_Repository` (CSPRNG `random_bytes()` key generation, SHA-256 hash storage in `{prefix}bdls_api_keys`, prefix tracking, expiration, revocation, `last_used_at` updates, constant-time `hash_equals()` verification).
- **Activity Log Repository:** `BDLS\PublishingAPI\API_Log_Repository` (prepared logging to `{prefix}bdls_api_logs`, query-string stripping, daily retention purge via WP-Cron).
- **API Management Dashboard:** `BD Local Shop → API Management` (`bdls-api-management`), protected by `manage_options` capability checks and administrative nonces, displaying generated plaintext keys strictly once.
- **Authentication Middleware (Stage 5.3):** `BDLS\PublishingAPI\Auth_Middleware` (extracts `X-BDLS-API-Key`, enforces HTTPS in production, blocks URL query credentials, validates hash/revocation/expiration/owner, enforces granular permissions via `permission_callback()`, enforces per-key rate limiting, updates `last_used_at`, and logs auth/permission denials safely).
- **API Foundation & Metadata Endpoints (Stage 6.1):**
  - `BDLS\PublishingAPI\Rate_Limiter` (transient-backed per-key 60/min and per-IP 30/min rate limits with `X-RateLimit-*` headers).
  - `BDLS\PublishingAPI\API_Response` (standardized PRD JSON `{ success, message, data }` / `{ success, code, message, details }` formatting + `rest_post_dispatch` normalization).
  - `BDLS\PublishingAPI\Rest\Metadata_Controller` registering `/wp-json/bdls/v1/health` (minimal non-sensitive public health check), `/languages` (`languages:read`), `/categories` (`categories:read`), and `/tags` (`tags:read`).
- **Article Endpoints (Stages 6.2–6.5 & 6.7):**
  - `BDLS\PublishingAPI\Idempotency_Store` (scoped, SHA-256 hashed `Idempotency-Key` protection, configurable `idempotency_retention_hours` policy defaulting to 24h with daily cron pruning, concurrent in-flight lock, and payload hash conflict detection `409`).
  - `BDLS\PublishingAPI\Rest\Articles_Controller` implementing:
    - `POST /wp-json/bdls/v1/articles` (`articles:create`, plus `articles:publish` for `publish` and `articles:schedule` for `future`) via `bdls-core` `Article_Service`.
    - `GET /wp-json/bdls/v1/articles` and `GET /wp-json/bdls/v1/articles/{id}` (`articles:read`) with pagination, `status`/`language`/`category`/`tag`/`search`/`date_from`/`date_to`/`orderby`/`order` filtering, strict privacy separation for unpublished/private posts, and lean public formatting.
    - `PUT /wp-json/bdls/v1/articles/{id}` (`articles:update`, plus `articles:publish` / `articles:schedule` when transitioning status, rescheduling via `scheduled_at`, or cancelling schedule via `scheduled_at: null` / `status: "draft"`) supporting partial updates without overwriting omitted fields.
    - `DELETE /wp-json/bdls/v1/articles/{id}` (`articles:delete`) moving articles safely to WordPress trash (permanent deletion disallowed) with activity logging.

- **Media Upload & Retrieval Endpoints (Stage 6.6):**
  - `BDLS\PublishingAPI\Rest\Media_Controller` implementing `POST /wp-json/bdls/v1/media` (`media:upload`, `multipart/form-data`, JPG/JPEG/PNG/WebP size/extension/MIME validation + `upload_files` capability check via WordPress Media Library) and `GET /wp-json/bdls/v1/media/{id}` (`media:read`).

- **Swagger UI Documentation Page (Stage 7.2):** `BDLS\PublishingAPI\Docs\API_Docs_Page` serving `/api-docs/` (self-hosted Swagger UI v5.18.2 with `X-BDLS-API-Key` authentication instructions) and `/api-docs/openapi.yaml` (live `docs/openapi.yaml`).

## Current Status

- Stage 5 (API Key Management Dashboard & Authentication Middleware) and Stage 6 (External Publishing API) complete.
- Stage 7.1 (`docs/openapi.yaml`) and Stage 7.2 (`/api-docs/` Swagger UI) complete; Stage 7.3–7.5 (`docs/API.md`, Postman/n8n/Python guides) pending approval.
