# BDLocalShop — Testing Guide

## Available Automated Checks (Stage 1)

### PHP Syntax Check

Run the PowerShell syntax verification script using XAMPP PHP:

```powershell
powershell -ExecutionPolicy Bypass -File .\tests\syntax-check.ps1
```

This checks all PHP files under:

- `wp-content/themes/bdls-theme/`
- `wp-content/plugins/bdls-core/`
- `wp-content/plugins/bdls-article-manager/`
- `wp-content/plugins/bdls-publishing-api/`

### Architecture & Lifecycle Test

Run the Stage 2.1 isolated architecture, dependency, activation/deactivation, error-handling, and log-redaction test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\architecture-test.php
```

### Core Services Test

Run the Stage 2.2 isolated core services test suite (Article, Media, Language, Scheduling, Validation, SEO, and Database):

```powershell
D:\applications\xampp\php\php.exe .\tests\core-services-test.php
```

### Bilingual Theme Test

Run the Stage 3.3 bilingual compatibility & Polylang integration test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\bilingual-theme-test.php
```

### Responsive & SEO Compatibility Test

Run the Stage 3.4 responsive breakpoints, alt text, heading hierarchy, Open Graph, canonical, and Rank Math compatibility test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\responsive-seo-test.php
```

### Article Manager Test

Run the Stage 4.1 & 4.2 admin menu, dashboard, settings, Gutenberg SEO metabox, post columns, and media management test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\article-manager-test.php
```

### Article Scheduling Test

Run the Stage 4.3 scheduling workflows, `Asia/Dhaka` conversion, row actions, and cron cleanup test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\scheduling-test.php
```

### API Key Management Dashboard Test

Run the Stage 5.2 API key generation, SHA-256 hashing, revocation, expiration, activity logging, and admin security test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\api-key-dashboard-test.php
```

### Authentication Middleware Test

Run the Stage 5.3 authentication middleware test suite (missing, query-param, non-HTTPS production, invalid, revoked, expired, orphan owner, insufficient permissions, valid owner/scope/last-used):

```powershell
D:\applications\xampp\php\php.exe .\tests\auth-middleware-test.php
```

### API Foundation & Metadata Endpoints Test

Run the Stage 6.1 REST API foundation test suite (`/health` security policy and IP rate limiting, `/languages`, `/categories`, `/tags`, pagination/language validation, per-key rate limiting, standardized error envelopes, and activity logging):

```powershell
D:\applications\xampp\php\php.exe .\tests\api-foundation-test.php
```

### Article Creation API Test (`POST /articles`)

Run the Stage 6.2 article creation REST endpoint test suite (draft/pending/publish/future creation, status permission checks, taxonomy/language/media/schedule validation, translation linking, and `Idempotency-Key` replay and conflict protection):

```powershell
D:\applications\xampp\php\php.exe .\tests\article-create-api-test.php
```

### Article Retrieval API Test (`GET /articles`, `GET /articles/{id}`)

Run the Stage 6.3 article retrieval REST endpoint test suite (pagination, status/language/category/tag/search/date filtering, sorting, permission enforcement on private/unpublished posts, and exclusion of internal metadata on published responses):

```powershell
D:\applications\xampp\php\php.exe .\tests\article-retrieve-api-test.php
```

### Article Updating API Test (`PUT /articles/{id}`)

Run the Stage 6.4 article updating REST endpoint test suite (partial updates without overwriting omitted fields, title/content/excerpt/language/taxonomy/media/SEO/status/schedule updates, `articles:publish` and `articles:schedule` permission checks, trashed/invalid ID errors, and cron cleanup):

```powershell
D:\applications\xampp\php\php.exe .\tests\article-update-api-test.php
```

### Article Deletion API Test (`DELETE /articles/{id}`)

Run the Stage 6.5 article deletion REST endpoint test suite (trash-only behavior, `force=true` rejection, `articles:delete` permission enforcement, activity logging, cron cleanup, and downstream handling of trashed articles across `GET`/`PUT`/`DELETE`):

```powershell
D:\applications\xampp\php\php.exe .\tests\article-delete-api-test.php
```

### Media Upload & Retrieval API Test (`POST /media`, `GET /media/{id}`)

Run the Stage 6.6 media REST endpoint test suite (multipart/form-data uploads, extension/MIME/size/capability validation, `alt_text`/`title`/`caption` persistence, `GET /media/{id}` retrieval, and end-to-end attachment as `featured_media` on `POST /articles`):

```powershell
D:\applications\xampp\php\php.exe .\tests\media-api-test.php
```

### Scheduling & Idempotency Test

Run the Stage 6.7 scheduling and idempotency verification suite (ISO 8601 offset normalization to `Asia/Dhaka`, rescheduling, cancellation via `status=draft` or `scheduled_at=null`, repeated idempotent retries, payload conflicts, concurrent locks, and 24-hour retention expiry & pruning):

```powershell
D:\applications\xampp\php\php.exe .\tests\scheduling-idempotency-api-test.php
```

### Swagger UI & OpenAPI Endpoint Test

Run the Stage 7.2 Swagger UI and OpenAPI rewrite/rendering test suite:

```powershell
D:\applications\xampp\php\php.exe .\tests\swagger-docs-test.php
```

## Planned Test Suites (Upcoming Stages)
- Responsive and bilingual theme rendering checks (Stage 3)
- Article manager and scheduling workflow tests (Stage 4)
- End-to-end integration and security audit tests (Stages 7–8)
