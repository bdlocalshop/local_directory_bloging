# BDLocalShop — Python Integration Examples (`requests`)

Working Python 3 examples for the BDLocalShop Publishing API (`/wp-json/bdls/v1/`) using the `requests` library.

---

## 1. Setup & Environment Variables

Install dependencies:

```bash
pip install requests
```

Store credentials cleanly in environment variables—never hardcode API keys in source files:

**Linux / macOS:**

```bash
export BDLS_BASE_URL="https://bdlocalshop.com/wp-json/bdls/v1"
export BDLS_API_KEY="replace-with-your-generated-api-key"
```

**Windows PowerShell:**

```powershell
$env:BDLS_BASE_URL = "http://localhost/BDLocalShop/wp-json/bdls/v1"
$env:BDLS_API_KEY  = "replace-with-your-generated-api-key"
```

> [!IMPORTANT]
> Production requests (`https://bdlocalshop.com`) must use HTTPS. Always send credentials in the `X-BDLS-API-Key` HTTP header (URL query parameters are rejected with `401`).

---

## 2. Reusable API Client & Authentication

```python
import os
import uuid
import time
from typing import Any, Optional
import requests


class BdlsApiError(RuntimeError):
    """Raised when BDLocalShop returns a non-2xx standardized API error."""

    def __init__(self, status_code: int, code: str, message: str, details: Any = None):
        self.status_code = status_code
        self.code = code
        self.details = details
        super().__init__(f"HTTP {status_code} [{code}]: {message}")


class BdlsClient:
    def __init__(self, base_url: Optional[str] = None, api_key: Optional[str] = None, timeout: int = 20):
        self.base_url = (base_url or os.environ.get("BDLS_BASE_URL", "https://bdlocalshop.com/wp-json/bdls/v1")).rstrip("/")
        self.api_key = api_key or os.environ["BDLS_API_KEY"]
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            "X-BDLS-API-Key": self.api_key,
            "Accept": "application/json",
        })

    def _parse(self, response: requests.Response) -> dict[str, Any]:
        payload = response.json()
        if not response.ok or not payload.get("success", False):
            raise BdlsApiError(
                status_code=response.status_code,
                code=payload.get("code", "bdls_unknown_error"),
                message=payload.get("message", response.text),
                details=payload.get("details"),
            )
        return payload

    def request(self, method: str, path: str, max_retries: int = 3, **kwargs: Any) -> dict[str, Any]:
        url = f"{self.base_url}/{path.lstrip('/')}"
        for attempt in range(1, max_retries + 1):
            resp = self.session.request(method, url, timeout=self.timeout, **kwargs)
            if resp.status_code == 429 and attempt < max_retries:
                retry_after = int(resp.headers.get("Retry-After", "5"))
                time.sleep(max(1, min(retry_after, 60)))
                continue
            return self._parse(resp)
        return self._parse(resp)
```

---

## 3. Health Check (Public Endpoint)

`GET /health` does not require an API key (`30 req/min` per IP):

```python
import os
import requests

base_url = os.environ.get("BDLS_BASE_URL", "https://bdlocalshop.com/wp-json/bdls/v1").rstrip("/")
resp = requests.get(f"{base_url}/health", timeout=10)
resp.raise_for_status()
print(resp.json())
# -> {"success": true, "message": "BDLocalShop Publishing API is healthy.", "data": {"status": "ok", ...}}
```

---

## 4. Retrieve Languages, Categories, and Tags

Requires `languages:read`, `categories:read`, and `tags:read` permissions:

```python
client = BdlsClient()

languages = client.request("GET", "/languages")["data"]
print("Default language:", languages["default_language"], "Polylang active:", languages["polylang_active"])

categories = client.request("GET", "/categories", params={"page": 1, "per_page": 50, "hide_empty": False})["data"]
for cat in categories["items"]:
    print(f"Category {cat['id']}: {cat['name']} ({cat['slug']})")

tags = client.request("GET", "/tags", params={"page": 1, "per_page": 50})["data"]
for tag in tags["items"]:
    print(f"Tag {tag['id']}: {tag['name']} ({tag['slug']})")
```

---

## 5. Upload an Image (`POST /media` & `GET /media/{id}`)

Requires `media:upload` (and `upload_files` capability on the key owner) plus `media:read` for lookup:

```python
with open("local-shop-banner.webp", "rb") as fp:
    upload_res = client.request(
        "POST",
        "/media",
        files={"file": ("local-shop-banner.webp", fp, "image/webp")},
        data={
            "alt_text": "ঢাকার স্থানীয় কারুশিল্পের দোকান",
            "title": "Dhaka Local Craft Shop",
            "caption": "Verified BDLocalShop business storefront.",
        },
    )

media = upload_res["data"]
media_id = media["media_id"]
print("Uploaded media ID:", media_id, "URL:", media["url"])

# Inspect uploaded media metadata
media_details = client.request("GET", f"/media/{media_id}")["data"]
print("Retrieved media filename:", media_details["filename"], "MIME:", media_details["mime_type"])
```

---

## 6. Create a Bangla Article with Featured Image (`POST /articles`)

Requires `articles:create` (plus `articles:publish` if publishing immediately). Always pass `Idempotency-Key` so retries never create duplicates:

```python
bn_idem_key = f"py-bn-{uuid.uuid4().hex[:16]}"

bn_res = client.request(
    "POST",
    "/articles",
    headers={"Idempotency-Key": bn_idem_key},
    json={
        "title": "ঢাকার বিশ্বস্ত স্থানীয় বইয়ের দোকান",
        "content": "<p>স্থানীয় ব্যবসায়ীদের সঙ্গে সরাসরি পরিচিত হয়ে নিরাপদে ব্যবসা করুন।</p>",
        "excerpt": "ঢাকার নির্ভরযোগ্য বই ও স্টেশনারি দোকানের পরিচিতি।",
        "language": "bn",
        "status": "draft",
        "categories": [2],
        "tags": [3],
        "featured_media": media_id,
        "seo_title": "ঢাকার বিশ্বস্ত বইয়ের দোকান | BDLocalShop",
        "seo_description": "স্থানীয় মানুষের সাথে বিশ্বাসের সাথে ব্যবসা করুন।",
    },
)

bn_article = bn_res["data"]
bn_id = bn_article["id"]
print("Created Bangla draft ID:", bn_id)
```

---

## 7. Create a Linked English Article (`language="en"`)

Set `translation_of` to the Bangla article ID (linked automatically when Polylang Free is active):

```python
en_res = client.request(
    "POST",
    "/articles",
    headers={"Idempotency-Key": f"py-en-{uuid.uuid4().hex[:16]}"},
    json={
        "title": "Trusted Local Bookstores in Dhaka",
        "content": "<p>Discover local bookshops and do business with people you know and trust.</p>",
        "excerpt": "Guide to trusted neighborhood bookstores in Dhaka.",
        "language": "en",
        "status": "draft",
        "categories": [2],
        "tags": [3],
        "featured_media": media_id,
        "translation_of": bn_id,
        "seo_title": "Trusted Local Bookstores in Dhaka | BDLocalShop",
        "seo_description": "Explore trusted Bangladeshi neighborhood bookstores.",
    },
)

en_id = en_res["data"]["id"]
print("Created English draft ID:", en_id)
```

---

## 8. Publish an Article Immediately (`status="publish"`)

Requires `articles:update` + `articles:publish` (or `articles:create` + `articles:publish` during `POST /articles`):

```python
published = client.request(
    "PUT",
    f"/articles/{bn_id}",
    json={"status": "publish"},
)["data"]
print("Published URL:", published["url"], "Published at:", published["published_at"])
```

---

## 9. Schedule an Article in `Asia/Dhaka` (`status="future"`)

Requires `articles:schedule`. Pass an ISO 8601 timestamp with timezone offset (`+06:00` or `Z`, normalized to `Asia/Dhaka`):

```python
from datetime import datetime, timedelta, timezone

dhaka_tz = timezone(timedelta(hours=6))
publish_time = (datetime.now(dhaka_tz) + timedelta(hours=6)).replace(microsecond=0).isoformat()

scheduled = client.request(
    "PUT",
    f"/articles/{en_id}",
    json={
        "status": "future",
        "scheduled_at": publish_time,
    },
)["data"]
print("Scheduled English article:", scheduled["id"], "at", scheduled["scheduled_at"])

# Reschedule later without re-sending unrelated fields:
new_time = (datetime.now(dhaka_tz) + timedelta(hours=12)).replace(microsecond=0).isoformat()
rescheduled = client.request("PUT", f"/articles/{en_id}", json={"scheduled_at": new_time})["data"]
print("Rescheduled to:", rescheduled["scheduled_at"])

# Cancel scheduling cleanly (reverts to draft and clears WP-Cron):
cancelled = client.request("PUT", f"/articles/{en_id}", json={"scheduled_at": None})["data"]
print("Cancelled status:", cancelled["status"], "scheduled_at:", cancelled["scheduled_at"])
```

---

## 10. Retrieve Articles (`GET /articles` & `GET /articles/{id}`)

Requires `articles:read`. Note that published listings omit internal `seo`/`translations` fields unless `include_internal=true` is passed:

```python
# Single article (with internal SEO & translation details)
fetched = client.request("GET", f"/articles/{bn_id}", params={"include_internal": "true"})["data"]
print("Title:", fetched["title"], "SEO Title:", fetched.get("seo", {}).get("title"))

# Filtered list query
listing = client.request(
    "GET",
    "/articles",
    params={
        "page": 1,
        "per_page": 10,
        "status": "publish",
        "language": "bn",
        "category": 2,
        "search": "বইয়ের",
        "orderby": "date",
        "order": "DESC",
    },
)["data"]
print("Total matching articles:", listing["pagination"]["total"])
```

---

## 11. Partial Update (`PUT /articles/{id}`)

Requires `articles:update`. Omitted fields remain untouched; you can also assign or update `featured_media` here:

```python
updated = client.request(
    "PUT",
    f"/articles/{bn_id}",
    json={
        "title": "ঢাকার সেরা স্থানীয় বইয়ের দোকান (আপডেট)",
        "featured_media": media_id,
        "seo_title": "ঢাকার সেরা বইয়ের দোকান | BDLocalShop",
    },
)["data"]
print("Updated title:", updated["title"])
print("Preserved excerpt:", updated["excerpt"])
```

---

## 12. Move an Article to WordPress Trash (`DELETE /articles/{id}`)

Requires `articles:delete`. Moves the post safely to WordPress trash (permanent deletion is disabled in v1.0):

```python
trashed = client.request("DELETE", f"/articles/{en_id}")["data"]
print("Trash result:", trashed)
# -> {"id": 102, "status": "trash", "already_trashed": false}
```

---

## 13. Complete End-to-End Script Notes

- Always catch `BdlsApiError` to inspect `err.status_code`, `err.code`, and `err.details` (e.g. validation field maps on `422`, `409 bdls_idempotency_conflict`).
- Keep `Idempotency-Key` identical when retrying a timed-out `POST /articles` request; generate a fresh `Idempotency-Key` whenever creating a genuinely new article.
- Respect `X-RateLimit-Remaining` and `Retry-After` headers (`60 req/min` per API key).
