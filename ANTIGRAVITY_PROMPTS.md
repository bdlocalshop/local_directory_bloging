# BDLocalShop — Google Antigravity Development Prompts

**Project:** BDLocalShop\
**Domain:** [https://bdlocalshop.com](https://bdlocalshop.com)\
**Version:** 1.0\
**Development Tool:** Google Antigravity\
**CMS:** WordPress\
**Primary Languages:** Bangla and English

---

# HOW TO USE THIS DOCUMENT

This document contains the step-by-step development prompts for building BDLocalShop.

Follow the prompts in the specified order.

## Important instructions

1. Open the BDLocalShop project in Google Antigravity.
2. Make sure the project folder is selected correctly.
3. Keep `docs/PRD.md`, `RULES.md`, and `AGENTS.md` in the project.
4. Copy only the prompt for the current stage.
5. Paste it into Antigravity.
6. Allow Antigravity to inspect and implement the task.
7. Review its completion report.
8. Test the result.
9. Approve the next stage only after the current stage is satisfactory.

Do not submit all prompts together.

## Project development stages

| Stage | Development task                       |
| ----- | -------------------------------------- |
| 1     | Project inspection and foundation      |
| 2     | WordPress architecture and core plugin |
| 3     | Public website and custom theme        |
| 4     | Article management system              |
| 5     | API key authentication                 |
| 6     | External publishing API                |
| 7     | API documentation and integrations     |
| 8     | Testing and security                   |
| 9     | Deployment preparation                 |

---

# GLOBAL INSTRUCTIONS

These instructions apply to every development prompt.

You are developing BDLocalShop, a professional bilingual local-business promotion and blogging platform for Bangladesh.

Before starting any task, read:

- `docs/PRD.md`
- `RULES.md`
- `AGENTS.md`

Follow these documents throughout development.

## Brand identity

Website: BDLocalShop

English slogan: Discover Local. Support Local.

English motto: Do Business with People You Know and Trust.

Bangla slogan: স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।

Bangla motto: চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।

Website description: Promoting Local Businesses & Services Across Bangladesh.

## Technical restrictions

- Use WordPress.
- Use PHP compatible with the target hosting environment.
- Use MySQL/MariaDB.
- Use custom WordPress theme and plugins.
- Use WordPress REST API.
- Use Gutenberg.
- Use Polylang Free integration.
- Maintain Rank Math Free compatibility.
- Do not introduce paid plugins or mandatory subscriptions.
- Do not create a separate article database.
- Do not modify production data without explicit approval.

## Development behavior

- Work incrementally.
- Inspect before modifying.
- Explain substantial changes.
- Avoid unnecessary dependencies.
- Test implemented functionality.
- Update documentation.
- Report incomplete work honestly.
- Wait for approval between stages.

---

# STAGE 1 — PROJECT INSPECTION AND FOUNDATION

## Objective

Inspect the existing development environment and establish a safe project foundation.

## Prompt 1.1 — Initial Project Inspection

You are the lead WordPress architect for BDLocalShop.

Read the following documents completely:

- docs/PRD.md
- RULES.md
- AGENTS.md

Now inspect the entire existing project structure.

Identify:

1. Whether WordPress is already installed.
2. The current WordPress version.
3. The PHP version, if available.
4. The database environment, if available.
5. Existing themes.
6. Existing plugins.
7. Existing configuration files.
8. Existing custom code.
9. Existing Git repository and branch.
10. Any existing functionality that must be preserved.

Do not modify or delete anything during this inspection.

Prepare a detailed report containing:

- Existing environment.
- Existing folder structure.
- Installed technologies.
- Potential compatibility issues.
- Missing requirements.
- Recommended development structure.
- Risks and precautions.

Do not begin implementation until the inspection report is ready and the project owner approves the proposed plan.

## Prompt 1.2 — Project Foundation

After approval of the inspection report, establish the project foundation.

Create the required directory structure for:

1. Custom theme: bdls-theme
2. Core plugin: bdls-core
3. Article manager: bdls-article-manager
4. Publishing API: bdls-publishing-api
5. Documentation.
6. Tests.
7. Development configuration.

Suggested structure:

```text
bdlocalshop/
│
├── docs/
│   ├── PRD.md
│   └── ...
│
├── tests/
│
├── wp-content/
│   ├── themes/
│   │   └── bdls-theme/
│   │
│   └── plugins/
│       ├── bdls-core/
│       ├── bdls-article-manager/
│       └── bdls-publishing-api/
│
├── RULES.md
├── AGENTS.md
├── ANTIGRAVITY_PROMPTS.md
└── README.md
```

Important:

Adapt this structure to the actual WordPress installation.

Do not create a nested WordPress installation unnecessarily.

Create:

- Initial plugin bootstrap files.
- Theme bootstrap files.
- Readme files.
- Appropriate asset directories.
- Development documentation.
- Git ignore configuration where necessary.

Do not implement the complete functionality yet.

Run PHP syntax checks where possible.

Provide a report of all files created.

Wait for approval before proceeding to Stage 2.

---

# STAGE 2 — WORDPRESS ARCHITECTURE AND CORE PLUGIN

## Objective

Build the foundation of the custom WordPress architecture.

## Prompt 2.1 — WordPress Architecture

Act as the senior WordPress architect.

Review the approved project structure.

Implement the architecture for:

- bdls-theme
- bdls-core
- bdls-article-manager
- bdls-publishing-api

Ensure that each component has a clearly defined responsibility.

Implement:

- Plugin bootstrap classes.
- Namespaces or appropriate prefixes.
- Activation hooks.
- Deactivation hooks.
- Dependency checks.
- Version constants.
- Shared configuration.
- Error handling.
- Logging utilities.

Ensure that the article manager and publishing API depend on the core plugin appropriately.

Do not make the theme responsible for backend business logic.

Do not create a separate article database.

Provide an architecture diagram using Mermaid and explain the dependencies.

Test plugin activation and deactivation.

Wait for approval.

## Prompt 2.2 — Core Plugin Development

Implement the bdls-core plugin.

Create modular services for:

1. Article operations.
2. Media operations.
3. Language integration.
4. Scheduling.
5. Shared validation.
6. SEO integration.
7. Logging.
8. Database installation and upgrades.

Use WordPress native APIs.

Article storage must use WordPress posts.

Media storage must use the WordPress Media Library.

Implement shared methods for:

- Creating articles.
- Updating articles.
- Retrieving articles.
- Validating article data.
- Handling article status.
- Handling publication dates.
- Managing media references.

Ensure that the API plugin and article manager can reuse these services.

Avoid duplicate business logic.

Write tests for the core functionality.

Wait for approval.

---

# STAGE 3 — PUBLIC WEBSITE AND CUSTOM THEME

## Objective

Develop the complete public-facing BDLocalShop website.

## Prompt 3.1 — Design Planning

Act as the lead UI/UX designer.

Read the project documentation and establish the website's visual design system.

Brand:

BDLocalShop

Slogan:

Discover Local. Support Local.

Motto:

Do Business with People You Know and Trust.

Bangla slogan:

স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।

Bangla motto:

চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।

Design requirements:

- Modern editorial website.
- Professional appearance.
- Green and dark navy branding.
- Clear typography.
- Excellent Bangla readability.
- Mobile-first design.
- Accessible navigation.
- Consistent spacing and components.

Prepare:

1. Color palette.
2. Typography system.
3. Button styles.
4. Navigation design.
5. Article card design.
6. Homepage layout.
7. Article detail layout.
8. Mobile layout.

Do not modify the existing website yet.

Present the design plan for approval.

## Prompt 3.2 — Theme Development

After design approval, develop the custom theme:

`bdls-theme`

Implement:

- Header.
- Logo area.
- Main navigation.
- Language switcher.
- Homepage.
- Blog archive.
- Article detail.
- Category archive.
- Tag archive.
- Search results.
- About page template.
- Contact page template.
- Advertise page template.
- Footer.
- 404 page.

Use WordPress template hierarchy correctly.

Use Gutenberg-compatible content areas.

Keep templates reusable and modular.

Do not implement API or article database logic inside the theme.

## Prompt 3.3 — Bangla and English Support

Implement bilingual frontend compatibility.

Bangla must be the default language.

English must be available as the secondary language.

Integrate with Polylang Free.

Implement:

- Language switcher.
- Language-specific navigation.
- Language-specific page templates where necessary.
- Translation relationships.
- Correct language metadata.
- Correct language-specific URLs.
- Appropriate typography for both languages.

Use Unicode Bengali text.

Do not use images to display Bangla text.

If Polylang is unavailable, explain the limitation rather than silently implementing a conflicting translation system.

## Prompt 3.4 — Responsive Design and SEO

Optimize the theme for:

- Desktop.
- Laptop.
- Tablet.
- Mobile.

Implement:

- Responsive navigation.
- Responsive article cards.
- Responsive images.
- Accessible controls.
- Semantic HTML.
- Breadcrumb compatibility.
- Canonical URL compatibility.
- Open Graph compatibility.
- SEO plugin compatibility.
- Appropriate image alt text.

Test representative page templates at different screen sizes.

Report any remaining design limitations.

Wait for approval.

---

# STAGE 4 — ARTICLE MANAGEMENT SYSTEM

## Objective

Develop a professional article management experience inside WordPress.

## Prompt 4.1 — Article Manager

Develop the plugin:

`bdls-article-manager`

Create the WordPress admin menu:

BD Local Shop

Submenus:

- Dashboard.
- All Articles.
- Add New Article.
- Scheduled Articles.
- Drafts.
- Published Articles.
- Media.
- Settings.

Use the native WordPress post editor wherever practical.

Implement:

- Article title.
- Article content.
- Excerpt.
- Language.
- Categories.
- Tags.
- Featured image.
- Inline images.
- SEO title.
- SEO description.
- Article status.
- Publication date.

Ensure compatibility with Gutenberg.

## Prompt 4.2 — Media Management

Implement image management.

Requirements:

- Featured image upload.
- Featured image selection.
- Inline images.
- Image captions.
- Image alt text.
- Image previews.
- Image replacement.
- File type validation.
- File size validation.

Use WordPress Media Library.

Supported image formats:

- JPG.
- JPEG.
- PNG.
- WebP.

Do not implement custom image storage.

## Prompt 4.3 — Article Scheduling

Implement reliable scheduling.

The system must support:

- Save as draft.
- Publish immediately.
- Schedule future publication.
- Edit scheduled articles.
- Reschedule articles.
- Cancel scheduling.
- Return scheduled articles to draft.

Timezone:

Asia/Dhaka.

Use WordPress native scheduling functionality.

Ensure that server cron can reliably trigger scheduled publishing.

Provide instructions for configuring production server cron.

Test all scheduling operations.

## Prompt 4.4 — Article Management Testing

Test the complete article workflow.

Create:

1. One Bangla article.
2. One English article.
3. One article with featured image.
4. One article with inline images.
5. One draft.
6. One scheduled article.
7. One published article.

Test editing, preview, rescheduling and cancellation.

Verify that the public website displays the articles correctly.

Do not use production content for testing without permission.

Wait for approval.

---

# STAGE 5 — API KEY AUTHENTICATION

## Objective

Build the secure external API authentication system before implementing publishing endpoints.

## Prompt 5.1 — API Key Architecture

Act as a senior API security engineer.

Design the custom API key authentication system for:

`bdls-publishing-api`

Authentication header:

`X-BDLS-API-Key`

Implement:

- Secure key generation.
- Secure key hashing.
- Key prefixes.
- Key names.
- Permissions.
- Expiration dates.
- Revocation.
- Last-used tracking.
- API activity logging.

Recommended database table:

`{prefix}bdls_api_keys`

Recommended log table:

`{prefix}bdls_api_logs`

Use WordPress's actual database prefix.

Never store plaintext API keys.

Display the complete API key only once after generation.

Prepare the database schema and security implementation plan for approval before proceeding.

## Prompt 5.2 — API Key Management Dashboard

Implement:

BD Local Shop → API Management

The dashboard must support:

- Generate API key.
- Name API client.
- Select permissions.
- Set expiration.
- View key prefix.
- View creation date.
- View last-used date.
- Revoke key.
- Delete key.
- Review API logs.

Implement WordPress capability checks and administrative nonces.

Use secure handling for all API credentials.

## Prompt 5.3 — Authentication Middleware

Implement reusable API authentication middleware.

It must:

1. Read the API key from the required request header.
2. Reject missing credentials.
3. Reject invalid credentials.
4. Reject revoked credentials.
5. Reject expired credentials.
6. Identify the API key owner.
7. Load the assigned permissions.
8. Enforce endpoint-specific permissions.
9. Update last-used information.
10. Return consistent authentication errors.

Use secure comparison practices.

Test all authentication scenarios.

Do not implement the article endpoints yet.

Wait for approval.

---

# STAGE 6 — EXTERNAL PUBLISHING API

## Objective

Build the complete BDLocalShop external publishing API.

Base URL:

`https://bdlocalshop.com/wp-json/bdls/v1/`

## Prompt 6.1 — API Foundation

Register the custom REST API namespace:

`bdls/v1`

Implement:

- Route registration.
- Authentication integration.
- Permission callbacks.
- Request validation.
- Response formatting.
- Error handling.
- Logging.
- Rate limiting.

All protected endpoints must use appropriate authentication and permissions.

Implement GET /health according to the documented health-check security policy.

Implement:

- GET /languages
- GET /categories
- GET /tags

Test the metadata endpoints.

## Prompt 6.2 — Article Creation API

Implement:

POST /articles

Support:

- title.
- content.
- excerpt.
- language.
- status.
- categories.
- tags.
- featured_media.
- SEO title.
- SEO description.
- scheduled_at.
- translation information where applicable.

Supported statuses:

- draft.
- pending.
- publish.
- future.

Requirements:

- Validate all fields.
- Check API permissions.
- Use the shared core article service.
- Validate category and tag IDs.
- Validate language.
- Validate media references.
- Support idempotency.
- Return the created article ID and relevant metadata.

Do not bypass WordPress publishing workflows.

Write automated tests.

## Prompt 6.3 — Article Retrieval API

Implement:

GET /articles

GET /articles/{id}

Support:

- Pagination.
- Per-page limit.
- Language filtering.
- Status filtering.
- Category filtering.
- Tag filtering.
- Search.
- Date filtering.
- Sorting.

Ensure that private and unpublished article information is only returned to authorized API clients.

Publicly published content must not expose unnecessary internal metadata.

Test all filtering and pagination behavior.

## Prompt 6.4 — Article Updating API

Implement:

PUT /articles/{id}

Support updating:

- Title.
- Content.
- Excerpt.
- Language where valid.
- Categories.
- Tags.
- Featured image.
- SEO metadata.
- Publication status.
- Scheduled publication date.

Check the API key permissions and authorization for the requested operation.

Do not silently overwrite unrelated article fields.

Handle invalid IDs and unsupported changes gracefully.

Test updates on existing articles.

## Prompt 6.5 — Article Deletion API

Implement:

DELETE /articles/{id}

The default behavior must move the article to WordPress trash.

Do not permanently delete articles.

Verify API permissions.

Record the operation in the activity log.

Test the operation and confirm that trashed articles are handled correctly.

## Prompt 6.6 — Media Upload API

Implement:

POST /media

Use multipart/form-data.

Support:

- file.
- alt_text.
- title.
- caption.

Use WordPress Media Library APIs.

Validate:

- File type.
- MIME type.
- File extension.
- File size.
- Upload permissions.

Return:

- media_id.
- URL.
- filename.
- MIME type.
- alt text.

Implement:

GET /media/{id}

Verify that the returned media ID can be used as the featured image of an article.

Test valid and invalid uploads.

## Prompt 6.7 — Scheduling and Idempotency

Review and complete scheduling and duplicate-prevention functionality.

Scheduling must:

- Accept ISO 8601 dates.
- Respect Asia/Dhaka.
- Validate future dates.
- Use WordPress native future post status.
- Support rescheduling.
- Support cancellation.

Idempotency must:

- Accept an Idempotency-Key header for article creation.
- Prevent duplicate creation on retry.
- Handle repeated requests safely.
- Define a retention policy.
- Avoid treating different requests as identical.

Test repeated requests and scheduling behavior.

## Prompt 6.8 — API Integration Review

Review all API endpoints together.

Check:

- Authentication consistency.
- Permission enforcement.
- Error response consistency.
- Pagination.
- Input validation.
- Media handling.
- Scheduling.
- Idempotency.
- Logging.
- Rate limiting.

Verify that all API operations use the same WordPress article data as the admin interface.

Produce an endpoint checklist.

Wait for approval.

---

# STAGE 7 — API DOCUMENTATION AND INTEGRATIONS

## Objective

Deliver complete documentation so external applications can use BDLocalShop without needing direct developer assistance.

## Prompt 7.1 — OpenAPI Documentation

Create:

`docs/openapi.yaml`

Use OpenAPI 3.x.

Document every implemented API endpoint.

Include:

- Base URL.
- Authentication scheme.
- Required permissions.
- Request headers.
- Query parameters.
- Request body schemas.
- Response schemas.
- HTTP status codes.
- Error responses.
- Examples.

Ensure that the documentation accurately matches the actual API implementation.

Do not document nonexistent endpoints.

## Prompt 7.2 — Swagger UI

Create a public API documentation page:

`https://bdlocalshop.com/api-docs/`

Use Swagger UI.

Requirements:

- Display available endpoints.
- Show request schemas.
- Show response examples.
- Support authorization testing.
- Clearly explain API key usage.
- Load the actual OpenAPI specification.

Do not expose any real API credentials in the documentation.

## Prompt 7.3 — n8n Integration

Create:

`docs/n8n-integration.md`

Create an importable workflow:

`docs/n8n/bdlocalshop-publishing-workflow.json`

The example workflow must demonstrate:

1. Workflow trigger.
2. Article data preparation.
3. Image upload.
4. Media ID extraction.
5. Article creation.
6. Immediate publishing.
7. Scheduled publishing.
8. Error handling.
9. Retry handling.
10. Final response.

Use n8n credentials or secure credential storage.

Never hardcode real API keys.

Validate the workflow structure and document any manual setup requirements.

## Prompt 7.4 — Python Integration

Create:

`docs/python-examples.md`

Provide working Python examples using the requests library.

Include:

- API authentication.
- Health check.
- Retrieve categories.
- Retrieve tags.
- Upload an image.
- Create a Bangla article.
- Create an English article.
- Assign a featured image.
- Publish an article.
- Schedule an article.
- Retrieve an article.
- Update an article.
- Move an article to trash.

Use environment variables for API credentials.

## Prompt 7.5 — Postman Collection

Create:

`docs/postman/BDLocalShop-API.postman_collection.json`

Create a collection covering all implemented endpoints.

Include:

- Authentication examples.
- Article operations.
- Media operations.
- Metadata operations.
- Scheduling examples.
- Error examples.

Use collection variables for:

- base_url.
- api_key.
- article_id.
- media_id.

Do not include real production credentials.

## Prompt 7.6 — Documentation Review

Review the complete documentation package.

Ensure:

- Every endpoint is documented.
- Every permission is explained.
- Request examples are correct.
- Response examples match implementation.
- n8n workflow is importable.
- Python examples are executable with valid configuration.
- Postman collection is importable.
- Swagger UI loads the OpenAPI file.

Prepare a documentation completion report.

Wait for approval.

---

# STAGE 8 — TESTING AND SECURITY

## Objective

Perform comprehensive testing before production deployment.

## Prompt 8.1 — Functional Testing

Test the public website.

Test:

- Homepage.
- Navigation.
- Search.
- Article archives.
- Article detail.
- Categories.
- Tags.
- Bangla language.
- English language.
- Language switching.
- Mobile responsiveness.
- Desktop responsiveness.

Test the article manager.

Test:

- Article creation.
- Article editing.
- Draft saving.
- Media uploading.
- Featured image.
- Scheduling.
- Rescheduling.
- Cancellation.
- Publishing.

Provide a detailed test report.

## Prompt 8.2 — API Testing

Test every endpoint.

Test:

- Valid API key.
- Missing API key.
- Invalid API key.
- Revoked API key.
- Expired API key.
- Insufficient permissions.
- Article creation.
- Article retrieval.
- Article updating.
- Article trashing.
- Media upload.
- Pagination.
- Search.
- Language filtering.
- Scheduling.
- Idempotency.
- Rate limiting.

Use automated tests where possible.

Provide actual test results.

## Prompt 8.3 — Security Review

Act as an independent WordPress and API security reviewer.

Inspect the complete codebase.

Check:

- Authentication bypass.
- Permission bypass.
- API key exposure.
- SQL injection.
- Cross-site scripting.
- CSRF.
- Unsafe file uploads.
- Unauthorized publishing.
- Sensitive information leakage.
- Insecure database operations.
- Unsafe logging.
- Improper error handling.
- Missing REST permission callbacks.

Do not make destructive changes.

Classify findings by severity:

- Critical.
- High.
- Medium.
- Low.

Provide recommended fixes.

Fix confirmed vulnerabilities within the approved scope.

Retest every security fix.

## Prompt 8.4 — Performance and Regression Testing

Inspect:

- Page loading performance.
- Image loading.
- Database queries.
- API response size.
- Pagination.
- CSS and JavaScript loading.
- Mobile performance.
- Plugin compatibility.

Check that changes have not broken previously completed functionality.

Provide a final quality report.

Do not claim production readiness while critical or high-severity issues remain unresolved.

---

# STAGE 9 — DEPLOYMENT PREPARATION

## Objective

Prepare the completed system for deployment to bdlocalshop.com.

## Prompt 9.1 — Deployment Audit

Inspect the complete project.

Verify:

- Theme functionality.
- Plugin functionality.
- API functionality.
- Authentication.
- Permissions.
- Media uploads.
- Scheduling.
- Multilingual functionality.
- Documentation.
- Automated tests.
- Security findings.

Create a deployment checklist.

Do not deploy yet.

## Prompt 9.2 — Production Configuration

Prepare production configuration instructions.

Production domain:

`https://bdlocalshop.com`

Timezone:

`Asia/Dhaka`

Requirements:

- HTTPS.
- Production API credentials.
- Secure database configuration.
- Debug display disabled.
- Appropriate error logging.
- Server cron configuration.
- Backup configuration.
- File permissions.
- Production permalink settings.

Do not expose credentials in Git or documentation.

## Prompt 9.3 — Release Package

Prepare versioned release packages for:

- bdls-theme.
- bdls-core.
- bdls-article-manager.
- bdls-publishing-api.

Include:

- Installation instructions.
- Activation instructions.
- Update instructions.
- Configuration instructions.
- API documentation.
- Database migration notes.
- Rollback instructions.

Do not include development secrets, temporary files, or test credentials.

## Prompt 9.4 — Final Production Approval

Prepare the final deployment report.

Include:

1. Completed functionality.
2. Incomplete functionality.
3. Test results.
4. Security results.
5. Performance findings.
6. Required server configuration.
7. Backup requirements.
8. Installation instructions.
9. Deployment instructions.
10. Rollback instructions.

Wait for explicit project-owner approval before making any changes to the production website.

---

# FINAL PROJECT COMPLETION CHECKLIST

## Public Website

- [ ] Professional homepage.
- [ ] Responsive design.
- [ ] Bangla support.
- [ ] English support.
- [ ] Language switcher.
- [ ] Article archives.
- [ ] Article detail pages.
- [ ] Search.
- [ ] Categories.
- [ ] Tags.
- [ ] SEO compatibility.

## WordPress Article Management

- [ ] Article creation.
- [ ] Article editing.
- [ ] Draft management.
- [ ] Featured image.
- [ ] Inline images.
- [ ] Categories and tags.
- [ ] Bangla articles.
- [ ] English articles.
- [ ] Immediate publishing.
- [ ] Scheduled publishing.
- [ ] Rescheduling.
- [ ] Scheduling cancellation.

## Publishing API

- [ ] API key generation.
- [ ] API key hashing.
- [ ] API permissions.
- [ ] API key expiration.
- [ ] API key revocation.
- [ ] Activity logging.
- [ ] Health endpoint.
- [ ] Language endpoint.
- [ ] Category endpoint.
- [ ] Tag endpoint.
- [ ] Article creation.
- [ ] Article retrieval.
- [ ] Article updating.
- [ ] Article trashing.
- [ ] Media upload.
- [ ] Media retrieval.
- [ ] Scheduling.
- [ ] Idempotency.
- [ ] Rate limiting.

## Documentation

- [ ] PRD.
- [ ] RULES.
- [ ] AGENTS.
- [ ] OpenAPI.
- [ ] Swagger UI.
- [ ] API documentation.
- [ ] n8n integration.
- [ ] Python examples.
- [ ] Postman collection.
- [ ] Installation guide.
- [ ] Deployment guide.

## Final Quality

- [ ] Functional testing.
- [ ] API testing.
- [ ] Security testing.
- [ ] Responsive testing.
- [ ] Performance review.
- [ ] Regression testing.
- [ ] Backup verification.
- [ ] Production approval.

---

# FINAL INSTRUCTION

Build BDLocalShop one stage at a time.

Never skip a stage.

Never assume that an untested feature is complete.

Never make unauthorized changes to production.

Never introduce paid dependencies without approval.

Keep all four project documents updated as the project evolves.

The project owner has final authority over requirements, architecture, development approval, and production deployment.

**BDLocalShop — Discover Local. Support Local.**

**Do Business with People You Know and Trust.**
