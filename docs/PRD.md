# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# Project: bdlocalshop.com

**Document:** Product Requirements Document  
**Version:** 1.0  
**Status:** Approved Development Specification  
**Platform:** WordPress (Self-hosted)  
**Development Environment:** Google Antigravity  
**Primary Market:** Bangladesh  
**Primary Languages:** Bangla and English  

---

# 1. PROJECT OVERVIEW

## 1.1 Project Name

bdlocalshop.com

## 1.2 Brand Identity

**Main Slogan:**
Discover Local. Support Local.

**Brand Motto:**
Do Business with People You Know and Trust.

**Bangla Slogan:**
স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।

**Bangla Brand Motto:**
চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।

**Website Description:**

Promoting Local Businesses & Services Across Bangladesh.

## 1.3 Project Vision

bdlocalshop.com aims to become a trusted online platform for discovering, promoting and supporting local businesses and services throughout Bangladesh.

The initial platform will operate as a bilingual business-focused blogging website.

It will provide an environment where visitors can discover interesting local businesses, read business stories, learn about products and services, and explore useful information about entrepreneurship and local commerce.

The platform will eventually expand into a comprehensive local business discovery platform, business directory and marketplace.

## 1.4 Project Mission

The mission is to:

- Increase the online visibility of local businesses in Bangladesh.
- Promote small and medium-sized businesses.
- Help customers discover local products and services.
- Publish useful business-related articles and stories.
- Connect local entrepreneurs with potential customers.
- Encourage people to support businesses in their communities.
- Make local business information accessible in Bangla and English.

## 1.5 Core Philosophy

"Do Business with People You Know and Trust."

The platform should emphasize trust, transparency, community relationships and the importance of supporting local businesses.

---

# 2. PROJECT OBJECTIVES

The first release must achieve the following objectives.

### Objective 1: Build a professional bilingual website

Develop a responsive website supporting Bangla and English.

### Objective 2: Establish a content publishing platform

Allow administrators to create, edit, manage, schedule and publish articles through WordPress.

### Objective 3: Develop an external publishing API

Allow external applications such as n8n, Hermes Agent, Python scripts and other applications to publish articles without accessing the WordPress dashboard.

### Objective 4: Provide secure API integration

Implement an API key management system with permissions, expiration, revocation and activity logging.

### Objective 5: Provide complete developer documentation

Supply API documentation, OpenAPI specification, Postman collection, Python examples and n8n integration instructions.

### Objective 6: Keep operating costs low

Use WordPress, open-source technologies, free plugins and custom development.

No mandatory paid plugin, theme or SaaS subscription should be required for the first release.

---

# 3. PROJECT SCOPE

## 3.1 Included in Version 1.0

The first release includes four major components.

1. Public bilingual website.
2. WordPress article management system.
3. External article publishing API.
4. API documentation and integration examples.

## 3.2 Excluded from Version 1.0

The following features are intentionally excluded:

- Business directory management.
- Business owner registration.
- Business profile submission.
- Product marketplace.
- E-commerce functionality.
- Shopping cart and checkout.
- Payment gateway integration.
- AI article research.
- AI article generation.
- Automatic social media posting.
- Customer review system.
- Paid advertising management.
- Subscription-based business listings.
- Multi-vendor functionality.

These features may be introduced in future versions without requiring a complete platform rewrite.

## 3.3 Future Expansion

The architecture must remain extensible for:

- Business directory.
- Business profile management.
- Business submission API.
- Local service discovery.
- Featured business advertising.
- Business owner dashboard.
- Product catalog.
- Marketplace.
- AI-powered content automation.
- Social media integrations.

Do not implement these features prematurely in Version 1.0.

---

# 4. TECHNOLOGY STACK

The project must use the following technology stack.

| Component | Technology |
|---|---|
| CMS | WordPress.org |
| Backend | PHP 8.x |
| Database | MySQL / MariaDB |
| Frontend | HTML5, CSS3, JavaScript |
| Theme | Custom WordPress theme |
| Editor | Gutenberg |
| API | WordPress REST API |
| API Authentication | Custom API keys |
| Multilingual | Polylang Free |
| SEO | Rank Math Free compatibility |
| Scheduling | WordPress Cron + Server Cron |
| Documentation | OpenAPI 3.x + Swagger UI |
| Version Control | Git |
| Development | Google Antigravity |

All technologies must be compatible with the target hosting environment.

The implementation must prioritize WordPress-native functionality and avoid unnecessary dependencies.

---

# 5. SYSTEM ARCHITECTURE

The platform must contain three independent WordPress plugins and one custom theme.

## 5.1 Custom Theme

Name: bdls-theme

Responsibilities:

- Public website presentation.
- Homepage.
- Article layouts.
- Category archives.
- Search pages.
- Responsive navigation.
- Language switcher.
- Branding.
- Footer and header.
- SEO-friendly templates.

The theme must not contain core article management or API authentication logic.

## 5.2 Core Plugin

Name: bdls-core

Responsibilities:

- Shared content management services.
- Article creation and updating.
- Media handling.
- Language integration.
- SEO metadata integration.
- Scheduling utilities.
- Shared validation.
- Database installation and upgrades.
- Logging utilities.

This plugin provides the common functionality used by the other plugins.

## 5.3 Article Manager Plugin

Name: bdls-article-manager

Responsibilities:

- WordPress admin interface.
- Article creation.
- Article editing.
- Media selection.
- Language selection.
- Category and tag management.
- SEO fields.
- Article preview.
- Scheduling.
- Publication management.

## 5.4 Publishing API Plugin

Name: bdls-publishing-api

Responsibilities:

- Custom REST API endpoints.
- API key generation.
- API key authentication.
- Permission management.
- Media upload endpoints.
- Article creation and updating.
- Article retrieval.
- Scheduling.
- Rate limiting.
- Idempotency.
- API activity logging.
- API documentation integration.

All three plugins must remain independent of the custom theme.

---

# 6. PUBLIC WEBSITE REQUIREMENTS

## 6.1 General Requirements

The website must:

- Be fully responsive.
- Support Bangla and English.
- Have a professional editorial appearance.
- Load efficiently on mobile devices.
- Support desktop, tablet and mobile screens.
- Use accessible navigation.
- Provide SEO-friendly URLs.
- Support social sharing.
- Display article images correctly.
- Provide clear article categories.

## 6.2 Branding

Website name: bdlocalshop.com

Main slogan: Discover Local. Support Local.

Brand motto: Do Business with People You Know and Trust.

Primary color: Green.

Secondary color: Dark Navy.

Design style: Modern, clean, professional and community-oriented.

Bangla typography: Noto Sans Bengali or another suitable Bengali font.

English typography: A modern sans-serif font.

## 6.3 Homepage

The homepage must contain:

1. Header and logo.
2. Bangla/English language switcher.
3. Main navigation.
4. Search section.
5. Featured articles.
6. Latest articles.
7. Popular categories.
8. Local business stories.
9. Business promotion invitation.
10. Newsletter section (optional).
11. Footer.

The layout must be manageable through WordPress content and theme settings where appropriate.

## 6.4 Required Pages

- Homepage.
- Blog.
- About Us.
- Contact Us.
- Advertise With Us.
- Privacy Policy.
- Terms and Conditions.
- Search Results.
- Category Archive.
- Tag Archive.
- Single Article.
- 404 Page.

## 6.5 Article Display

Each article page must support:

- Article title.
- Featured image.
- Publication date.
- Author information.
- Article content.
- Categories.
- Tags.
- Social sharing.
- Related articles.
- Breadcrumb navigation.
- SEO metadata.
- Proper Bangla and English typography.

---

# 7. MULTILINGUAL REQUIREMENTS

## 7.1 Supported Languages

Bangla: bn

English: en

Bangla is the default website language.

English is the secondary language.

## 7.2 Language Switching

Visitors must be able to switch between Bangla and English.

The selected language should be retained during navigation and subsequent visits, subject to the selected multilingual plugin's capabilities.

## 7.3 Article Language

Every article must have a defined language.

Allowed language codes:

- bn
- en

## 7.4 Translation Relationships

Bangla and English versions of the same article should be linked using Polylang's translation functionality.

The system must not assume that two articles are translations merely because their titles are similar.

## 7.5 API Language Handling

External API requests must accept:

- bn
- en

Invalid or unsupported language values must return a validation error.

The system must verify that the requested language is configured and available.

---

# 8. ARTICLE MANAGEMENT SYSTEM

## 8.1 Admin Navigation

Create a WordPress administration menu:

BD Local Shop

Submenus:

- Dashboard
- All Articles
- Add New Article
- Scheduled Articles
- Drafts
- Published Articles
- Media
- API Management
- API Documentation
- Settings

The API Management and Documentation screens may be implemented by the API plugin.

## 8.2 Article Creation

Administrators must be able to:

- Create an article.
- Edit an existing article.
- Enter article title.
- Write article content.
- Add an excerpt.
- Select language.
- Select categories.
- Add tags.
- Upload a featured image.
- Insert inline images.
- Add image alt text.
- Add SEO title.
- Add meta description.
- Preview the article.
- Save a draft.
- Publish immediately.
- Schedule future publication.

Use the native WordPress post system and Gutenberg editor wherever practical.

## 8.3 Article Statuses

The system must support:

- Draft.
- Pending Review.
- Scheduled.
- Published.
- Trashed.

Use WordPress native post statuses wherever possible.

## 8.4 Article Scheduling

Administrators must be able to:

- Publish immediately.
- Schedule a future publication.
- Edit a scheduled article.
- Change its publication date.
- Cancel scheduled publication.
- Return a scheduled article to draft.

All publication scheduling must use the configured WordPress timezone.

Required timezone:

Asia/Dhaka (UTC+06:00).

Do not manually add or subtract timezone offsets in PHP.

Use WordPress date and timezone functions.

A reliable server cron must be configured for production scheduling.

## 8.5 Media Management

Supported formats:

- JPG.
- JPEG.
- PNG.
- WebP.

Requirements:

- Featured image selection.
- Featured image upload.
- Inline article images.
- Image captions.
- Image descriptions.
- Alt text.
- Image previews.
- File-size validation.
- File-type validation.

The WordPress Media Library must remain the primary media storage system.

---

# 9. EXTERNAL PUBLISHING API

## 9.1 API Purpose

The API must allow external applications to create, manage, schedule and retrieve WordPress articles without logging into the WordPress administration dashboard.

Supported external applications include:

- n8n.
- Hermes Agent.
- Python applications.
- JavaScript applications.
- cURL.
- Postman.
- Other applications supporting HTTP requests.

## 9.2 API Base URL

https://bdlocalshop.com/wp-json/bdls/v1/

All custom endpoints must use the bdls/v1 namespace.

## 9.3 Authentication

Implement a custom API key authentication system.

The WordPress administration dashboard must allow authorized administrators to:

- Create API keys.
- Name API clients.
- Assign permissions.
- Set expiration dates.
- View key prefixes.
- View last-used timestamps.
- Revoke keys.
- Delete keys.
- Review API activity.

API key requirements:

- Cryptographically secure generation.
- Secure hash storage.
- Plaintext key shown only once.
- HTTPS-only use.
- Header-based authentication.
- Key expiration.
- Immediate revocation.
- Per-key permission enforcement.
- No credentials in URL parameters.

Required authentication header:

X-BDLS-API-Key

## 9.4 API Permissions

Implement granular permissions:

- articles:read
- articles:create
- articles:update
- articles:publish
- articles:schedule
- articles:delete
- media:upload
- media:read
- categories:read
- tags:read
- languages:read

Each API key must only be allowed to perform the operations explicitly granted to it.

## 9.5 Required API Endpoints

### Health and Metadata

GET /health

GET /languages

GET /categories

GET /tags

### Articles

POST /articles

GET /articles

GET /articles/{id}

PUT /articles/{id}

DELETE /articles/{id}

### Media

POST /media

GET /media/{id}

## 9.6 Article Creation

POST /articles

Must support:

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

Supported publication states:

- draft.
- pending.
- publish.
- future.

The API must validate all input before saving.

## 9.7 Article Retrieval

GET /articles

Must support:

- Pagination.
- Page size.
- Status filters.
- Language filters.
- Category filters.
- Search filters.
- Date filters.
- Ordering.

GET /articles/{id}

Must return article details, status, language, media, categories, tags, publication date and available URLs.

## 9.8 Article Updating

PUT /articles/{id}

Must support updating existing article fields.

The API must verify that the API key has permission to update the requested article.

## 9.9 Article Deletion

DELETE /articles/{id}

The default operation must move the article to the WordPress trash.

Permanent deletion is not required in Version 1.0.

## 9.10 Media Upload

POST /media

Must support multipart/form-data.

Fields:

- file.
- alt_text.
- title.
- caption.

Return:

- media_id.
- media URL.
- file name.
- MIME type.
- alt text.

The returned media ID must be usable as the featured_media value when creating or updating an article.

## 9.11 Scheduling

The API must support immediate publication, drafts and future scheduling.

A scheduling request must include an ISO 8601 date and timezone offset.

Example:

2027-01-15T10:30:00+06:00

The server must validate and normalize the date before passing it to WordPress.

Scheduling must use WordPress's native future post status and publication mechanisms.

## 9.12 Idempotency

Article creation requests must support an Idempotency-Key header.

If an identical request is retried with the same key, the API must not create a duplicate article.

Idempotency records must be stored and validated securely.

## 9.13 API Responses

All endpoints must use a consistent JSON response structure.

Successful responses must include:

- success.
- message.
- data.

Error responses must include:

- success.
- error code.
- error message.
- relevant validation details.

Use appropriate HTTP status codes.

---

# 10. API KEY MANAGEMENT DASHBOARD

Create a dedicated admin page:

BD Local Shop → API Management

Features:

- API key creation.
- Application name.
- Permissions selection.
- Expiration date.
- Key status.
- Key prefix.
- Creation date.
- Last-used date.
- Revocation.
- Deletion.
- Activity log.

The system must never display the original key again after its initial creation.

Use secure database storage.

---

# 11. API ACTIVITY LOGGING

Log important API operations.

Log fields:

- API key ID.
- Endpoint.
- HTTP method.
- Request status.
- Response code.
- Related article ID.
- Timestamp.
- Client IP address, where appropriate.

Never log:

- Full API keys.
- Authorization secrets.
- Full article content.
- Unnecessary sensitive information.

Provide log retention and cleanup settings.

---

# 12. API DOCUMENTATION

Documentation is a mandatory project deliverable.

Create:

docs/openapi.yaml

docs/api-reference.md

docs/authentication.md

docs/n8n-integration.md

docs/python-examples.md

docs/curl-examples.md

docs/scheduling.md

docs/security.md

docs/troubleshooting.md

Provide a public API documentation page:

https://bdlocalshop.com/api-docs/

Use OpenAPI 3.x and Swagger UI.

The documentation must explain:

- API base URL.
- Authentication.
- API key creation.
- Permissions.
- All endpoints.
- Request formats.
- Response formats.
- Error codes.
- Media upload.
- Article creation.
- Article updates.
- Article retrieval.
- Scheduling.
- Language handling.
- Pagination.
- Idempotency.
- Security.

## 12.1 n8n Integration

Provide an importable n8n workflow JSON example.

Demonstrate:

1. Workflow trigger.
2. Article data preparation.
3. Image upload.
4. Media ID retrieval.
5. Article creation.
6. Scheduling.
7. Error handling.
8. Retry handling.
9. Final response.

API credentials must be configured through n8n credentials, not hardcoded in exported workflow files.

## 12.2 Python Integration

Provide working Python examples using the requests library.

## 12.3 Postman

Provide an importable Postman collection.

Use environment variables for:

- base_url.
- api_key.

---

# 13. DATABASE REQUIREMENTS

Use the native WordPress database for articles and media.

Do not create a separate article table.

Use custom tables only where needed.

## 13.1 API Keys Table

Recommended table:

wp_bdls_api_keys

Fields:

- id.
- key_name.
- key_prefix.
- key_hash.
- permissions.
- created_at.
- expires_at.
- last_used_at.
- revoked_at.
- created_by.

## 13.2 API Logs Table

Recommended table:

wp_bdls_api_logs

Fields:

- id.
- api_key_id.
- endpoint.
- http_method.
- request_status.
- response_code.
- post_id.
- ip_address.
- created_at.

Use the actual WordPress database table prefix rather than hardcoding wp_.

All database changes must be versioned and upgrade-safe.

---

# 14. SECURITY REQUIREMENTS

Security must be implemented throughout the project.

Mandatory requirements:

- HTTPS-only API access.
- Secure API key generation.
- Hashed API key storage.
- Authentication on protected endpoints.
- Permission checks on every operation.
- WordPress capability checks.
- Input sanitization.
- Output escaping.
- SQL injection prevention.
- XSS prevention.
- CSRF protection for admin operations.
- Secure media validation.
- File-size restrictions.
- Rate limiting.
- Idempotency protection.
- Secure error handling.
- No sensitive information in logs.
- No secrets in Git.
- No public access to private metadata.

Use WordPress-native security functions and recommended REST API permission callbacks.

---

# 15. PERFORMANCE REQUIREMENTS

The website must be optimized for typical Bangladeshi mobile and desktop users.

Requirements:

- Responsive design.
- Efficient CSS and JavaScript.
- Image optimization.
- Lazy loading.
- Appropriate image sizes.
- Minimal unnecessary plugins.
- Database query optimization.
- Pagination for API listings.
- Efficient logging.
- Caching compatibility.
- No unnecessary external API calls.

Avoid introducing large frontend frameworks unless justified.

---

# 16. SEO REQUIREMENTS

The website must be SEO-friendly.

Requirements:

- SEO-friendly permalinks.
- XML sitemap compatibility.
- Canonical URLs.
- Meta titles.
- Meta descriptions.
- Open Graph metadata.
- Social sharing metadata.
- Image alt text.
- Breadcrumbs.
- Structured data compatibility.
- Language-specific URLs.
- Appropriate hreflang handling.

Support Rank Math Free without requiring Rank Math Pro.

SEO metadata must remain optional.

---

# 17. TESTING REQUIREMENTS

The development team must implement automated tests and manual integration tests.

## 17.1 Website Tests

- Homepage loads.
- Bangla homepage works.
- English homepage works.
- Language switching works.
- Articles display correctly.
- Images display correctly.
- Search works.
- Categories work.
- Mobile layout works.
- Desktop layout works.

## 17.2 Article Manager Tests

- Article creation.
- Article editing.
- Draft saving.
- Image uploading.
- Language selection.
- Category selection.
- SEO metadata.
- Preview.
- Immediate publication.
- Scheduling.
- Rescheduling.
- Scheduling cancellation.

## 17.3 API Tests

- Health endpoint.
- Valid API key.
- Invalid API key.
- Revoked API key.
- Expired API key.
- Permission restrictions.
- Article creation.
- Article updating.
- Article retrieval.
- Article listing.
- Pagination.
- Image uploading.
- Featured image assignment.
- Bangla publishing.
- English publishing.
- Scheduling.
- Idempotency.
- Rate limiting.
- Invalid file rejection.
- Delete-to-trash behavior.

## 17.4 Integration Tests

- n8n can create articles.
- n8n can upload images.
- n8n can schedule articles.
- Python can create articles.
- API-created articles appear in WordPress.
- WordPress-created articles are accessible through the API.
- Documentation matches actual endpoint behavior.

---

# 18. DEPLOYMENT REQUIREMENTS

Support separate development and production environments.

Development environment:

- Local WordPress.
- Development database.
- Test API keys.
- Debug logging.
- Test media.

Production environment:

- https://bdlocalshop.com
- Production database.
- HTTPS.
- Production API keys.
- Server cron.
- Database backups.
- Secure configuration.
- Error logging without public debug display.

Never deploy untested changes directly to production.

---

# 19. DEVELOPMENT MILESTONES

The project must be implemented in the following order.

### Milestone 1: Foundation

- Inspect environment.
- Initialize Git repository.
- Create folder structure.
- Create plugin skeletons.
- Create theme skeleton.
- Implement activation checks.

### Milestone 2: Public Website

- Branding.
- Homepage.
- Article layouts.
- Responsive design.
- Bangla and English.
- Navigation.
- Search and archives.

### Milestone 3: Article Management

- Article editor.
- Media handling.
- Language management.
- Categories and tags.
- SEO fields.
- Scheduling.
- Article dashboard.

### Milestone 4: API Authentication

- API key creation.
- API key hashing.
- Permission management.
- Revocation.
- Expiration.
- Activity logging.

### Milestone 5: Publishing API

- Health endpoint.
- Article endpoints.
- Media endpoints.
- Categories and tags.
- Language endpoints.
- Scheduling.
- Idempotency.
- Error handling.

### Milestone 6: Documentation

- OpenAPI.
- Swagger UI.
- n8n examples.
- Python examples.
- cURL examples.
- Postman collection.

### Milestone 7: Quality Assurance

- Automated tests.
- Integration tests.
- Security tests.
- Performance checks.
- Deployment documentation.
- Production readiness.

Each milestone requires testing and human approval before the next milestone begins.

---

# 20. ACCEPTANCE CRITERIA

Version 1.0 will be accepted only when all of the following are satisfied.

## Public Website

- Responsive website is functional.
- Bangla and English are available.
- Visitors can switch languages.
- Articles display correctly.
- Search and category archives work.

## Article Management

- Administrators can create and edit articles.
- Images can be uploaded.
- Articles can be saved as drafts.
- Articles can be published immediately.
- Articles can be scheduled.
- Scheduled articles can be rescheduled or cancelled.

## External API

- API keys can be created and revoked.
- API keys are securely stored.
- Permissions are enforced.
- All required endpoints work.
- Articles can be created externally.
- Images can be uploaded externally.
- Featured images can be assigned.
- Bangla and English are supported.
- Articles can be scheduled externally.
- Duplicate creation is prevented.
- Errors are properly returned.

## Documentation

- OpenAPI specification is complete.
- Swagger UI works.
- n8n workflow example is supplied.
- Python examples are supplied.
- Postman collection is supplied.
- Installation instructions are supplied.
- Security documentation is supplied.

## Quality

- Important tests pass.
- No critical security issues remain.
- No mandatory paid plugin is required.
- All modules are independently maintainable.
- No production data is lost.
- Deployment documentation is complete.

---

# 21. DEVELOPMENT GOVERNANCE

The following rules apply throughout development.

1. Follow the approved PRD.
2. Do not implement excluded features without explicit approval.
3. Do not replace the chosen technology stack without approval.
4. Do not introduce paid plugin dependencies.
5. Do not mix theme and plugin responsibilities.
6. Do not duplicate core business logic.
7. Do not skip testing.
8. Do not claim incomplete functionality is complete.
9. Document important architectural decisions.
10. Maintain Git version history.
11. Request approval after each milestone.
12. Protect existing data and production environments.

If a requirement is ambiguous or technically infeasible, explain the issue and propose a solution before implementing a different approach.

---

# 22. FINAL PRODUCT DEFINITION

bdlocalshop.com Version 1.0 is a bilingual WordPress-based local business promotion and publishing platform.

It consists of:

- A professional Bangla and English public website.
- A custom WordPress theme.
- A shared core plugin.
- A WordPress article management plugin.
- An external publishing API plugin.
- Secure API key management.
- Article and media management.
- Publication scheduling.
- Complete API documentation.
- n8n and Python integration examples.

The platform must allow an administrator to manage articles through WordPress and allow authorized external applications to create, update, retrieve and schedule articles through the REST API.

Both methods must use the same WordPress content database.

The architecture must support future expansion into a local business directory and marketplace without requiring a complete system rewrite.

**END OF PRODUCT REQUIREMENTS DOCUMENT**