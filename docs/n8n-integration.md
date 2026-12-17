# BDLocalShop — n8n Integration Guide

This guide explains how to connect **n8n** securely to the BDLocalShop Publishing API using [bdlocalshop-publishing-workflow.json](n8n/bdlocalshop-publishing-workflow.json).

---

## 1. Prerequisites & API Key Creation

1. Log into WordPress Admin (`https://bdlocalshop.com/wp-admin/`).
2. Open **BD Local Shop → API Management**.
3. Create an API key for your n8n instance with the exact permissions required by the workflow:
   - `media:upload` (uploading images via `POST /media`)
   - `articles:create` (creating drafts/pending articles via `POST /articles`)
   - `articles:publish` (needed when `status: "publish"`)
   - `articles:schedule` (needed when `status: "future"`)
   - Optional discovery scopes: `languages:read`, `categories:read`, `tags:read`
4. Copy the generated key immediately (shown only once). Never hardcode it in workflow JSON files or Git repositories.

---

## 2. Configure Secure Credentials in n8n

1. In n8n, go to **Credentials → Add Credential**.
2. Search for **Header Auth** (`httpHeaderAuth`).
3. Configure:
   - **Credential Name:** `BDLocalShop API Key Header`
   - **Name:** `X-BDLS-API-Key`
   - **Value:** Paste the API key generated in **BD Local Shop → API Management**
4. Save the credential. All HTTP Request nodes inside the imported workflow reference **Header Auth** credentials rather than embedding keys in node parameters.

> [!IMPORTANT]
> Never pass API keys in URL query parameters (`?api_key=...`) — the BDLocalShop API rejects query credentials with HTTP `401` and strips query strings from logs. Always use the `X-BDLS-API-Key` Header Auth credential.

---

## 3. Import & Configure the Workflow

1. Download or copy [bdlocalshop-publishing-workflow.json](n8n/bdlocalshop-publishing-workflow.json).
2. In n8n, select **Workflows → Add workflow → Import from File** and choose `bdlocalshop-publishing-workflow.json`.
3. Attach your **`BDLocalShop API Key Header`** credential on these HTTP Request nodes:
   - `Upload Media to BDLocalShop`
   - `Create & Publish Immediately`
   - `Create Scheduled Article`
   - `Create Draft / Pending Article`
4. **Environment Base URL:**
   - The workflow defaults to `https://bdlocalshop.com/wp-json/bdls/v1/...`.
   - For local XAMPP testing (`http://localhost/BDLocalShop`), replace the URL prefix on those four HTTP Request nodes with `http://localhost/BDLocalShop/wp-json/bdls/v1/...`.
5. Verify **Workflow Settings → Timezone** is `Asia/Dhaka` (preconfigured in the JSON export).

---

## 4. Workflow Walkthrough

| Step | Node(s) | Purpose |
|---|---|---|
| 1. Trigger | `Webhook Trigger` | Receives `POST /webhook/bdlocalshop-publish` payloads (or swap for Schedule / RSS / Google Sheets trigger). |
| 2. Payload Prep | `Prepare Article Payload` | Validates `title`, `content`, `language` (`bn`/`en`), `status`, `scheduled_at`, taxonomies, SEO fields, and generates a deterministic `Idempotency-Key`. |
| 3. Image Upload | `Has Image URL?` → `Download Source Image` → `Upload Media to BDLocalShop` | Downloads an image URL (JPG/JPEG/PNG/WebP) and uploads `multipart/form-data` (`file`, `alt_text`, `title`, `caption`) to `POST /media`. |
| 4. Media Extraction | `Extract Media ID` | Reads `data.media_id` from `POST /media` (or skips cleanly when `image_url` is omitted) and builds the `POST /articles` JSON payload. |
| 5. Article Routing | `Route Publication Mode` | Branches into immediate publishing, scheduled publishing, or draft/pending creation. |
| 6. Immediate Publish | `Create & Publish Immediately` | Calls `POST /articles` with `status: "publish"` and `Idempotency-Key`. |
| 7. Scheduled Publish | `Create Scheduled Article` | Calls `POST /articles` with `status: "future"`, ISO 8601 `scheduled_at` (e.g. `2027-01-15T10:30:00+06:00`), and `Idempotency-Key`. |
| 8. Retry Protection | Node Retry Settings (`3` tries / `3000ms` wait) + `Idempotency-Key` | Retries transient failures safely. Because `Idempotency-Key` is attached, retried `POST /articles` calls return HTTP `200` (`X-BDLS-Idempotent-Replay: true`) without creating duplicate articles. |
| 9. Error Handling | `Handle API Error` + `Return Error Response` + `Catch Unhandled Workflow Error` | Captures non-2xx API responses (`{ success: false, code, message, details }`) and unexpected runtime failures. |
| 10. Final Response | `Format Success Response` → `Return Success Response` | Returns clean JSON summary containing `article_id`, `status`, `url`, `featured_media_id`, `scheduled_at`, and `idempotency_key`. |

---

## 5. Example Webhook Payloads

### Immediate Bangla Article with Image

```json
{
  "title": "ঢাকার স্থানীয় কারুশিল্প মেলা",
  "content": "<p>স্থানীয় উদ্যোক্তাদের তৈরি পণ্যের বিশেষ প্রদর্শনী।</p>",
  "excerpt": "ঢাকার স্থানীয় কারুশিল্প উদ্যোক্তাদের পরিচিতি।",
  "language": "bn",
  "status": "publish",
  "categories": [2],
  "tags": [3],
  "seo_title": "ঢাকার স্থানীয় কারুশিল্প মেলা | BDLocalShop",
  "seo_description": "স্থানীয় ব্যবসার গল্প ও পরিচিতি।",
  "image_url": "https://example.com/craft-fair.webp",
  "image_alt_text": "Dhaka local craft exhibition booth",
  "idempotency_key": "n8n-craft-fair-20261217"
}
```

### Scheduled English Article (`Asia/Dhaka`)

```json
{
  "title": "Dhaka Local Craft Exhibition Highlights",
  "content": "<p>Featured local craft businesses participating in this week's fair.</p>",
  "language": "en",
  "status": "future",
  "scheduled_at": "2027-01-15T10:30:00+06:00",
  "categories": [2],
  "tags": [3],
  "idempotency_key": "n8n-craft-fair-en-20261217"
}
```

---

## 6. Manual Setup & Security Checklist

- Assign your real `BDLocalShop API Key Header` credential manually after import (placeholder ID `REPLACE_WITH_N8N_CREDENTIAL_ID` will not run until linked).
- Ensure your WordPress user owning the API key has `upload_files` capability if uploading images via `POST /media`.
- Do not exceed `60 req/min` per API key; keep batch loops paced or split across intervals cleanly.
- Activate the workflow in n8n and copy the production Webhook URL before pointing external schedulers or upstream triggers at it.
