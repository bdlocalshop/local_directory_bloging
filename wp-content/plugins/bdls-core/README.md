# BDLocalShop Core (`bdls-core`)

Shared backend plugin for BDLocalShop.

## Implemented Components (Stages 2.1–2.2)

- **Bootstrap & Config:** `BDLS\Core\Plugin`, `BDLS\Core\Config`, `BDLS\Core\Dependencies`, `BDLS\Core\Errors`, `BDLS\Core\Logger`
- **Database:** `BDLS\Core\Database` (`{prefix}bdls_api_keys` and `{prefix}bdls_api_logs` via `dbDelta`)
- **Modular Services (`BDLS\Core\Services\*`):**
  - `Article_Service` — Native `post` CRUD, querying, trashing, relation orchestration
  - `Media_Service` — WordPress Media Library upload, validation (JPG/JPEG/PNG/WebP), featured image assignment
  - `Language_Service` — Bangla (`bn`) and English (`en`) validation & Polylang Free integration
  - `Scheduling_Service` — ISO 8601 parsing & `Asia/Dhaka` native WordPress scheduling
  - `Validation_Service` — Shared input sanitization & structured field validation
  - `SEO_Service` — Optional SEO title/description synced with Rank Math Free meta keys

## Accessing Shared Services

Dependent plugins (`bdls-article-manager`, `bdls-publishing-api`) can access the shared service container via `bdls_core()`:

- `bdls_core()->articles()`
- `bdls_core()->media()`
- `bdls_core()->languages()`
- `bdls_core()->scheduling()`
- `bdls_core()->validation()`
- `bdls_core()->seo()`
- `bdls_core()->database()`
