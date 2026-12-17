# BDLocalShop — Development Rules

**Project:** BDLocalShop  
**Domain:** https://bdlocalshop.com  
**Slogan:** Discover Local. Support Local.  
**Technology:** Self-hosted WordPress with custom theme and plugins  
**Development Environment:** Google Antigravity  

---

## 1. Purpose of This Document

This document defines the mandatory development rules for BDLocalShop.

All AI agents, developers, and automated coding tools working on this project must follow these rules.

The goal is to ensure that:

- The project follows the approved Product Requirements Document (`docs/PRD.md`).
- The codebase remains clean, modular, secure, and maintainable.
- The website works correctly on desktop, tablet, and mobile.
- The website supports Bangla and English.
- The system does not depend on unnecessary paid plugins or subscriptions.
- The publishing API is secure and properly documented.
- Existing working functionality is not accidentally broken.

**Important:** If a development instruction conflicts with this document or the PRD, stop and explain the conflict before making changes.

## 2. Project Scope Rules

The approved v1 scope is defined in `docs/PRD.md`.

### 2.1 Features allowed in v1

- Public-facing BDLocalShop website.
- Bangla and English content support.
- Homepage and content listing pages.
- Article details pages.
- Article categories and tags.
- Search functionality.
- Responsive navigation.
- Article management through WordPress administration.
- Image and media management.
- Article publishing and scheduling.
- External publishing API.
- API key authentication.
- API documentation.
- SEO-friendly page structure.
- Basic security, performance, and accessibility.

### 2.2 Features not allowed in v1

Do not implement the following unless the project owner explicitly approves:

- Business owner registration.
- Business directory or business listing management.
- Online marketplace.
- E-commerce functionality.
- Shopping cart or payment gateway.
- Subscription or membership systems.
- Paid advertising platform.
- Public user reviews and ratings.
- AI-powered automatic article research or writing.
- Automatic social media publishing.
- Multi-vendor functionality.

The architecture may remain extensible for future development, but do not build these features in v1.

## 3. Technology and Dependency Rules

### 3.1 Approved technology

Use the following technologies:

- WordPress as the CMS.
- PHP compatible with the hosting environment.
- MySQL or MariaDB.
- HTML5.
- CSS3.
- JavaScript.
- WordPress REST API.
- Gutenberg editor.
- Custom WordPress theme.
- Custom WordPress plugins.
- OpenAPI 3.x for API documentation.

### 3.2 Plugin policy

Use free plugins wherever a plugin is necessary.

Preferred integrations:

- Polylang Free for Bangla and English translations.
- Rank Math Free compatibility for SEO.

These integrations must not become hard dependencies for unrelated core functionality.

Do not install or recommend a paid plugin, subscription, premium theme, or external paid service without obtaining approval first.

Before installing any plugin:

1. Check whether WordPress already provides the required functionality.
2. Check whether an existing project component already handles it.
3. Check the plugin's compatibility and maintenance status.
4. Explain why it is needed.
5. Obtain approval if it introduces a paid dependency or changes the approved architecture.

Never duplicate WordPress functionality unnecessarily.

## 4. Project Architecture Rules

Keep the project modular.

Use the following main components:

### 4.1 Custom theme

Folder:

`wp-content/themes/bdls-theme/`

Purpose:

- Website layout.
- Header and footer.
- Homepage.
- Article templates.
- Category and tag templates.
- Search results.
- Responsive design.
- Theme styling and frontend interactions.

The theme must not contain business logic for API authentication or article publishing.

### 4.2 Core plugin

Folder:

`wp-content/plugins/bdls-core/`

Purpose:

- Shared project functionality.
- Common helper functions.
- Language-related integrations.
- Shared configuration and reusable services.

### 4.3 Article manager plugin

Folder:

`wp-content/plugins/bdls-article-manager/`

Purpose:

- Article-related administrative improvements.
- Article metadata and workflow features approved in the PRD.
- Integration with WordPress posts and media.

Do not create a separate article storage system. Use WordPress's native post and media functionality.

### 4.4 Publishing API plugin

Folder:

`wp-content/plugins/bdls-publishing-api/`

Purpose:

- Custom REST API endpoints.
- API key authentication.
- Permission checking.
- Media upload endpoints.
- Article creation and updating.
- Publishing and scheduling.
- API request logging.
- API-related security controls.

Keep API functionality independent of the active frontend theme.

### 4.5 Documentation

Store project documentation in:

`docs/`

Important files:

- `PRD.md`
- `openapi.yaml`
- `API.md`
- `INSTALLATION.md`
- `DEVELOPMENT.md`
- `DEPLOYMENT.md`
- `TESTING.md`

Keep documentation updated whenever the corresponding functionality changes.

## 5. Coding Standards

### 5.1 General rules

- Write clean, readable, maintainable code.
- Use meaningful variable, function, class, and file names.
- Avoid unnecessary complexity.
- Avoid duplicated code.
- Use reusable functions and components.
- Keep functions focused on one responsibility.
- Add comments where the purpose of code is not obvious.
- Remove unused code and debug statements before completion.
- Do not introduce unnecessary dependencies.

### 5.2 WordPress and PHP rules

Follow WordPress coding standards.

- Use appropriate WordPress hooks and filters.
- Use proper activation and deactivation hooks.
- Prefix project-specific functions, classes, constants, and global identifiers with `bdls_` or an appropriate `BDLS_` namespace.
- Avoid generic function and class names.
- Use namespaces where appropriate.
- Use WordPress APIs instead of directly implementing existing WordPress functionality.
- Escape output according to context.
- Sanitize all incoming data.
- Validate data before saving.
- Use prepared SQL queries for database operations.
- Never expose database credentials or secret keys in frontend code.

### 5.3 JavaScript and CSS rules

- Use modern, readable JavaScript.
- Avoid unnecessary JavaScript libraries.
- Keep JavaScript and CSS in appropriate files.
- Avoid inline scripts and styles unless genuinely necessary.
- Use responsive CSS.
- Avoid excessive CSS overrides.
- Use consistent naming conventions.
- Ensure keyboard accessibility for interactive elements.

## 6. Design and User Interface Rules

The website must represent a professional Bangladeshi local-business promotion platform.

### 6.1 Brand consistency

Always use the approved brand identity:

**Brand:** BDLocalShop

**English slogan:** Discover Local. Support Local.

**English motto:** Do Business with People You Know and Trust.

**Bangla slogan:** স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।

**Bangla motto:** চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।

**Description:** Promoting Local Businesses & Services Across Bangladesh.

Do not change these official brand messages without approval.

### 6.2 Visual design

- Use a clean, modern, professional design.
- Prioritize readability.
- Use consistent typography, spacing, colors, and components.
- Ensure sufficient color contrast.
- Avoid unnecessary animations.
- Avoid cluttered layouts.
- Use high-quality images.
- Do not use placeholder images in production.
- Do not introduce random design styles across different pages.

### 6.3 Responsive design

All pages must work on:

- Desktop computers.
- Laptops.
- Tablets.
- Mobile phones.

Test navigation, images, forms, article layouts, and typography at different screen sizes.

### 6.4 Bangla and English

- Bangla is the default website language.
- English must also be supported.
- Use proper Unicode text.
- Never convert Bangla content into image-based text.
- Use language-aware navigation and page metadata.
- Keep translations connected through the approved multilingual integration.
- Do not automatically translate article content unless explicitly approved.

## 7. WordPress Content Rules

### 7.1 Article storage

Use WordPress native posts for articles.

Use WordPress categories and tags for article classification.

Use the WordPress Media Library for images and other supported media.

Do not create a custom article database unless the project owner explicitly approves a change to the architecture.

### 7.2 Article fields

Support the article information defined in the PRD, including:

- Title.
- Content.
- Excerpt.
- Language.
- Status.
- Categories.
- Tags.
- Featured image.
- SEO metadata.
- Publication date.
- Scheduling information.

### 7.3 Article status

Respect native WordPress post statuses and scheduling behavior.

Supported workflow:

- Draft.
- Pending review, where applicable.
- Published.
- Scheduled.
- Trashed.

Do not implement a separate status system that conflicts with WordPress.

### 7.4 Content integrity

- Do not overwrite existing articles without authorization.
- Preserve existing article IDs during updates.
- Do not permanently delete articles through normal API operations.
- Use WordPress trash functionality for deletion.
- Validate language and taxonomy references before saving.
- Preserve existing media relationships unless an update explicitly changes them.

## 8. API Development Rules

The external publishing API is a core project requirement.

API base path:

`/wp-json/bdls/v1/`

All API endpoints must follow the approved PRD.

### 8.1 API scope

The v1 API is limited to:

- Health checks.
- Language information.
- Category information.
- Tag information.
- Article creation.
- Article reading.
- Article updating.
- Article deletion by moving to trash.
- Media uploading.
- Media information retrieval.

Do not add unrelated API functionality without approval.

### 8.2 Authentication

Use custom API keys.

API requests must authenticate using:

`X-BDLS-API-Key`

Rules:

- Never store API keys in plaintext in the database.
- Store only secure hashes of API keys.
- Show the full key only when it is first generated.
- Provide a way to revoke API keys.
- Support expiration where configured.
- Track the key prefix and last-used information.
- Validate permissions on every protected request.
- Never expose API keys in API responses or logs.

### 8.3 Permissions

Use granular permissions.

Examples:

- `articles:read`
- `articles:create`
- `articles:update`
- `articles:publish`
- `articles:schedule`
- `articles:delete`
- `media:upload`
- `media:read`
- `categories:read`
- `tags:read`
- `languages:read`

A key must only perform actions permitted by its assigned scopes.

Do not assume that permission to create an article automatically grants permission to publish it.

### 8.4 API input validation

For every endpoint:

1. Validate authentication.
2. Check required permissions.
3. Validate request parameters.
4. Sanitize incoming data.
5. Validate referenced categories, tags, languages, and media.
6. Execute the operation.
7. Return a consistent response.
8. Record appropriate request logs.

Never trust external input.

### 8.5 API response format

Use consistent JSON responses.

Successful responses should include:

- `success`
- `data`
- Optional `message`

Error responses should include:

- `success`
- `code`
- `message`

Do not return raw PHP errors, stack traces, database queries, or secret information.

Use appropriate HTTP status codes.

### 8.6 API scheduling

- Respect the `Asia/Dhaka` timezone.
- Accept documented ISO 8601 date/time values.
- Convert and store dates using WordPress timezone-aware functions.
- Validate scheduled dates.
- Use WordPress scheduling functionality.
- Ensure server cron is documented for reliable scheduled publishing.

### 8.7 API documentation

Every public endpoint must be documented.

Keep `docs/openapi.yaml` synchronized with the actual implementation.

Document:

- HTTP method.
- Endpoint URL.
- Authentication requirements.
- Required permissions.
- Request parameters.
- Request body.
- Response format.
- Error responses.
- Example requests.
- Example responses.

Do not document endpoints that do not exist.

Do not implement undocumented public endpoints.

## 9. Database Rules

- Use WordPress native tables wherever possible.
- Use `$wpdb->prefix`; never hardcode `wp_`.
- Create custom database tables only when necessary.
- Use proper activation and upgrade routines.
- Avoid destructive database changes.
- Do not drop or truncate tables without explicit approval.
- Use database schema versioning when custom tables change.
- Use indexes where appropriate.
- Use prepared queries for SQL operations.

The API key and API logging tables must follow the approved PRD.

## 10. Security Rules

Security is mandatory.

### 10.1 Input and output

- Sanitize all incoming data.
- Validate all incoming data.
- Escape all output.
- Use nonces for relevant WordPress administrative actions.
- Apply capability checks to administrative operations.
- Prevent unauthorized access to protected endpoints.

### 10.2 API security

- Require HTTPS in production.
- Use secure API key hashing.
- Enforce API permissions.
- Avoid leaking sensitive information.
- Apply reasonable request-size limits.
- Validate uploaded file types and sizes.
- Prevent unauthorized media uploads.
- Avoid exposing internal server errors.
- Implement appropriate abuse and rate-limiting protections where feasible.

### 10.3 File uploads

- Use WordPress media handling APIs.
- Validate MIME types and file extensions.
- Enforce configurable file-size limits.
- Never trust the filename or MIME type supplied by an external client.
- Do not allow executable files to be uploaded as media.
- Return only safe, relevant media information.

### 10.4 Secrets

Never commit the following to Git:

- Database passwords.
- WordPress authentication secrets.
- API keys.
- Hosting credentials.
- Private tokens.
- Production environment secrets.

Use environment-specific configuration or secure hosting configuration.

## 11. Performance Rules

- Avoid unnecessary plugins.
- Avoid unnecessary database queries.
- Optimize image sizes.
- Use responsive images where appropriate.
- Avoid loading unused CSS and JavaScript.
- Use caching where compatible with the hosting environment.
- Avoid excessive external requests.
- Keep API responses reasonably small.
- Use pagination for article lists.
- Avoid loading all articles or media records in a single request.

Performance improvements must not break functionality.

## 12. SEO and Accessibility Rules

### SEO

- Use semantic HTML.
- Use meaningful page titles.
- Provide appropriate meta descriptions.
- Use clean URLs.
- Support canonical URLs.
- Support XML sitemap compatibility.
- Use appropriate image alt text.
- Support social sharing metadata.
- Ensure Bangla and English pages have correct language metadata.
- Maintain compatibility with the approved free SEO plugin integration.

### Accessibility

- Use semantic headings.
- Provide accessible navigation.
- Ensure keyboard navigation works.
- Use meaningful labels for forms.
- Provide alternative text for meaningful images.
- Maintain sufficient color contrast.
- Do not rely on color alone to communicate important information.

## 13. Git and File Management Rules

Use Git for version control.

### 13.1 File safety

Before changing a file:

1. Inspect the existing file.
2. Understand its purpose.
3. Check what depends on it.
4. Make the smallest appropriate change.
5. Test the affected functionality.

Never replace an entire file unnecessarily when a targeted change is sufficient.

### 13.2 Git rules

- Use meaningful commit messages.
- Do not commit secrets.
- Do not commit temporary files.
- Do not commit unnecessary generated files.
- Keep project documentation in version control.
- Review changes before committing.
- Do not overwrite existing Git history without explicit approval.

### 13.3 Important protection rule

Never delete, rename, move, or overwrite important project files without first understanding the impact.

If a change could cause data loss, ask for approval before proceeding.

## 14. Testing Rules

Testing is required after implementation.

### 14.1 General testing

Check:

- PHP syntax.
- WordPress activation.
- WordPress deactivation.
- Frontend rendering.
- Admin functionality.
- Responsive behavior.
- Browser console errors.
- Database operations.
- API responses.

### 14.2 API testing

Test:

- Valid API key.
- Missing API key.
- Invalid API key.
- Revoked API key.
- Expired API key.
- Insufficient permissions.
- Article creation.
- Article retrieval.
- Article updates.
- Article publishing.
- Article scheduling.
- Article trashing.
- Media uploads.
- Invalid file uploads.
- Pagination.
- Invalid request data.

### 14.3 Language testing

Check:

- Bangla homepage.
- English homepage.
- Bangla articles.
- English articles.
- Language switching.
- Translation relationships.
- Language-specific URLs.

### 14.4 Regression testing

After changing an existing feature, check that related existing features still work.

Never claim a feature is tested if it has not actually been tested.

## 15. Antigravity Agent Behavior Rules

These rules apply to every AI agent working on BDLocalShop.

### 15.1 Before starting a task

The agent must:

1. Read `docs/PRD.md`.
2. Read `RULES.md`.
3. Inspect the existing project structure.
4. Understand the relevant files.
5. Identify dependencies and possible side effects.
6. Explain the planned changes when the task is substantial.

Do not assume the project is empty or that existing files can be replaced.

### 15.2 While working

- Follow the approved architecture.
- Work incrementally.
- Prefer small, focused changes.
- Reuse existing functionality.
- Avoid unrelated modifications.
- Do not invent requirements.
- Do not introduce unapproved paid dependencies.
- Preserve working features.
- Keep documentation synchronized with code.

### 15.3 Before finishing

The agent must:

1. Review all modified files.
2. Run relevant tests.
3. Fix issues introduced by the changes.
4. Report files created.
5. Report files modified.
6. Report tests performed and their results.
7. Mention anything that remains incomplete.
8. Identify any manual setup required from the project owner.

Do not report success if the implementation is incomplete or untested.

### 15.4 Ask before proceeding

The agent must ask for approval before:

- Introducing paid services or plugins.
- Changing the approved technology stack.
- Changing the database architecture.
- Removing existing functionality.
- Deleting important files or data.
- Making breaking API changes.
- Changing authentication architecture.
- Expanding the approved v1 scope.
- Performing actions that may affect the live website or production database.

## 16. Error Handling and Logging Rules

- Handle errors gracefully.
- Use WordPress debugging facilities during development.
- Never display internal debugging details to public users.
- Keep logs useful and concise.
- Avoid logging passwords, API keys, tokens, or sensitive article data.
- Record API request outcomes without exposing secrets.
- Make errors understandable to developers and API clients.

## 17. Documentation Maintenance Rules

Whenever a feature changes, update the relevant documentation.

Examples:

| Change | Documentation to update |
|---|---|
| New website feature | PRD or development documentation |
| New API endpoint | API.md and openapi.yaml |
| API authentication change | API.md and openapi.yaml |
| Database schema change | DEVELOPMENT.md |
| Installation change | INSTALLATION.md |
| Deployment change | DEPLOYMENT.md |
| Test coverage change | TESTING.md |

Documentation must describe actual working behavior, not planned or imaginary functionality.

## 18. Production Deployment Rules

Never make unapproved changes directly to the live website.

Before production deployment:

- Back up the database.
- Back up the website files.
- Verify configuration.
- Verify HTTPS.
- Verify API authentication.
- Verify scheduled publishing.
- Verify multilingual functionality.
- Verify media uploads.
- Run relevant tests.
- Confirm that no development credentials or debug settings are exposed.

Do not run destructive database migrations on production without explicit approval and a verified backup.

## 19. Definition of Done

A task is complete only when:

- It follows the PRD.
- It follows these development rules.
- It uses the approved architecture.
- It does not introduce unapproved dependencies.
- It does not break existing functionality.
- Relevant tests have been performed.
- Errors introduced by the change have been fixed.
- Documentation has been updated where necessary.
- The implementation status has been accurately reported.

## 20. Final Instruction to All AI Agents

BDLocalShop is intended to become a reliable, professional platform for promoting local businesses and services across Bangladesh.

Build it carefully and incrementally.

**Priority order:**

1. Security.
2. Data integrity.
3. Correct functionality.
4. Maintainable architecture.
5. Performance.
6. User experience.
7. Visual polish.

Do not sacrifice security or data integrity for speed or convenience.

Do not add unnecessary features.

Do not make assumptions about requirements.

When something is unclear, ask the project owner before making a potentially significant architectural or functional decision.

**The PRD defines what to build. RULES.md defines how to build it.**