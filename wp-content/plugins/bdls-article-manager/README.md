# BDLocalShop Article Manager (`bdls-article-manager`)

WordPress admin article management plugin for BDLocalShop.

## Implemented Features (Stage 4.1)

- **Admin Navigation (`BD Local Shop`):**
  - Dashboard (`bdls-dashboard`)
  - All Articles (`edit.php`)
  - Add New Article (`post-new.php`)
  - Scheduled Articles (`edit.php?post_status=future&post_type=post`)
  - Drafts (`edit.php?post_status=draft&post_type=post`)
  - Published Articles (`edit.php?post_status=publish&post_type=post`)
  - Media (`upload.php`)
  - Settings (`bdls-settings`)
- **Gutenberg & Post Editor Integration:**
  - `BDLocalShop SEO & Article Info` meta box (SEO Title, SEO Meta Description, language & Rank Math status) backed by `bdls_core()->seo()`.
  - REST-registered `_bdls_seo_title` and `_bdls_seo_description` meta with strict `edit_post` `auth_callback`.
  - Native post list table `SEO Metadata` (and fallback `Language`) status columns.

- **Media Management (Stage 4.2):**
  - Enforces JPG, JPEG, PNG, and WebP MIME/extension and configurable max upload size via `bdls_core()->media()`.
  - WordPress Media Library meta box (`BDLocalShop Media & Featured Image`) supporting featured image upload/selection/replacement/removal, live preview, alt text & caption updates, and Gutenberg/Classic inline image insertion (`assets/js/media-manager.js`).
  - Media Library `Alt & Caption` status column in `upload.php`.

- **Scheduling Workflows (Stage 4.3):**
  - `Scheduling_Manager` (`Asia/Dhaka` timezone verification, **BDLocalShop Scheduling** meta box for rescheduling/publishing now/cancelling to draft, `Publish Now` and `Return to Draft` row actions on `edit.php`, and automatic `publish_future_post` cron cleanup).
  - See [docs/scheduling.md](../../../docs/scheduling.md) for production server cron setup.

## Architecture Boundary

Uses native WordPress posts (`post`) and WordPress Media Library (`upload.php`) exclusively, delegating shared SEO, language, and scheduling checks to `bdls-core`.
