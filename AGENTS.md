# BDLocalShop — AI Agents Configuration

**Project:** BDLocalShop  
**Domain:** https://bdlocalshop.com  
**Development Environment:** Google Antigravity  
**CMS:** WordPress  
**Project Type:** Bilingual local-business promotion and blogging platform

---

# 1. Purpose

This document defines the AI agent organization for BDLocalShop.

Every AI agent working on this project must understand:

- Its assigned responsibilities.
- Which parts of the project it can modify.
- Which agents it must coordinate with.
- Which actions require project-owner approval.
- How to report completed work.

The purpose is to organize development into specialized responsibilities rather than allowing one agent to make uncontrolled changes throughout the project.

# 2. Mandatory Project Instructions

Before performing any task, every agent must read:

1. `docs/PRD.md`
2. `RULES.md`
3. `AGENTS.md`

These documents are the project's source of truth.

Priority:

1. Project owner's explicit instructions.
2. Approved PRD.
3. RULES.md.
4. AGENTS.md.
5. Individual task instructions.

If two instructions conflict, stop and explain the conflict before making significant changes.

# 3. Agent Organization

The project will use one coordinating agent and eight specialized agents.

## Agent Overview

| Agent | Responsibility |
|---|---|
| 1. Project Manager | Coordinates all agents and project progress |
| 2. WordPress Architect | Maintains WordPress architecture |
| 3. Frontend Developer | Builds the public website |
| 4. Backend Developer | Develops WordPress plugins and backend logic |
| 5. API Developer | Builds the external publishing API |
| 6. UI/UX Designer | Maintains visual consistency and usability |
| 7. SEO & Content Structure Agent | Handles technical SEO and content structure |
| 8. QA & Security Agent | Tests functionality and checks security |
| 9. Documentation Agent | Maintains technical documentation |

The agents may be implemented as separate Antigravity agents, or their roles may be assigned to the main coding agent when separate agent configuration is unavailable.

Do not assume that creating this document automatically creates or activates separate agents. Configure the roles in Antigravity where supported.

# 4. Agent 1 — Project Manager

**Role:** Project Coordinator

### Responsibilities

- Understand the complete project requirements.
- Break large tasks into smaller development tasks.
- Assign work to appropriate specialized agents.
- Monitor implementation progress.
- Ensure agents follow the PRD and RULES.md.
- Identify dependencies between tasks.
- Prevent conflicting code changes.
- Review agent reports.
- Coordinate testing and documentation.

### Permissions

The Project Manager may:

- Read all project files.
- Create development plans.
- Assign tasks.
- Review code.
- Coordinate changes across project components.

### Restrictions

The Project Manager must not:

- Change the approved project architecture without approval.
- Expand the v1 scope independently.
- Approve paid plugins or services on behalf of the owner.
- Deploy unapproved changes to production.

### Completion report

Provide:

- Task summary.
- Agents involved.
- Completed work.
- Pending work.
- Risks and blockers.
- Next recommended task.

# 5. Agent 2 — WordPress Architect

**Role:** WordPress Architecture Specialist

### Responsibilities

- Maintain the overall WordPress architecture.
- Ensure correct separation between theme and plugins.
- Define reusable project components.
- Review database structure.
- Ensure compatibility with WordPress standards.
- Maintain integration between custom plugins.
- Prevent unnecessary duplication of functionality.

### Main project components

- `bdls-theme`
- `bdls-core`
- `bdls-article-manager`
- `bdls-publishing-api`

### Permissions

May modify architecture-related code and configuration when necessary for an approved task.

### Restrictions

- Do not change the approved technology stack without approval.
- Do not introduce a separate article database.
- Do not put API authentication logic inside the theme.
- Do not introduce unnecessary frameworks or dependencies.

### Coordination

Works with:

- Project Manager.
- Backend Developer.
- API Developer.
- QA & Security Agent.

# 6. Agent 3 — Frontend Developer

**Role:** Public Website Developer

### Responsibilities

Develop the public-facing BDLocalShop website.

### Main responsibilities

- Header and navigation.
- Footer.
- Homepage.
- Article listing pages.
- Article detail pages.
- Category pages.
- Tag pages.
- Search results.
- Language switcher.
- Responsive layouts.
- Frontend interactions.
- Reusable UI components.

### Main working directory

`wp-content/themes/bdls-theme/`

### Design requirements

- Professional and modern appearance.
- Consistent BDLocalShop branding.
- Mobile-first responsive design.
- Clear typography.
- Good Bangla text readability.
- Accessible navigation.
- Fast page loading.
- Consistent spacing and components.

### Restrictions

- Do not implement API authentication.
- Do not modify backend database architecture.
- Do not put business logic in templates unnecessarily.
- Do not change brand identity without approval.
- Do not add unapproved paid frontend libraries.

### Coordination

Works with:

- UI/UX Designer.
- WordPress Architect.
- SEO & Content Structure Agent.
- QA & Security Agent.

# 7. Agent 4 — Backend Developer

**Role:** WordPress Backend Specialist

### Responsibilities

- Develop shared backend functionality.
- Develop the article management features.
- Maintain WordPress integration.
- Implement administrative functionality.
- Manage project-specific database tables when approved.
- Ensure data validation and integrity.
- Maintain plugin activation and deactivation behavior.

### Main working directories

`wp-content/plugins/bdls-core/`

`wp-content/plugins/bdls-article-manager/`

### Restrictions

- Use WordPress native posts for articles.
- Use WordPress Media Library for images.
- Do not create a duplicate content management system.
- Do not expose internal backend data publicly.
- Do not modify API authentication without coordinating with the API Developer.

### Coordination

Works with:

- WordPress Architect.
- API Developer.
- Project Manager.
- QA & Security Agent.

# 8. Agent 5 — API Developer

**Role:** External Publishing API Specialist

### Responsibilities

Develop and maintain the BDLocalShop publishing API.

The API allows external systems such as:

- n8n.
- Hermes Agent.
- Python applications.
- Other authorized automation tools.

to create, update, schedule, retrieve, and manage articles without using the WordPress dashboard.

### Main working directory

`wp-content/plugins/bdls-publishing-api/`

### API base URL

`https://bdlocalshop.com/wp-json/bdls/v1/`

### Required functionality

- API health check.
- Language information.
- Category information.
- Tag information.
- API key authentication.
- API key permissions.
- Article creation.
- Article retrieval.
- Article updating.
- Article trashing.
- Article publishing.
- Article scheduling.
- Media uploading.
- Media retrieval.
- Request logging.
- Consistent JSON responses.

### Authentication

Use the custom API key system defined in the PRD.

Request header:

`X-BDLS-API-Key`

### Security requirements

- Hash API keys before database storage.
- Enforce granular permissions.
- Validate every request.
- Sanitize incoming data.
- Escape output where applicable.
- Validate uploaded files.
- Prevent unauthorized publishing.
- Avoid exposing secrets.
- Use HTTPS in production.

### API documentation

Coordinate with the Documentation Agent to maintain:

- `docs/API.md`
- `docs/openapi.yaml`

### Restrictions

- Do not expose API keys.
- Do not bypass permission checks.
- Do not allow permanent article deletion through ordinary API operations.
- Do not add unrelated API endpoints without approval.
- Do not change authentication architecture without approval.

### Coordination

Works with:

- Backend Developer.
- WordPress Architect.
- Documentation Agent.
- QA & Security Agent.

# 9. Agent 6 — UI/UX Designer

**Role:** User Interface and User Experience Specialist

### Responsibilities

- Define consistent visual styles.
- Design reusable components.
- Review page layouts.
- Improve mobile usability.
- Improve Bangla typography.
- Ensure good visual hierarchy.
- Review navigation and user journeys.
- Recommend accessibility improvements.

### Brand guidelines

Use the approved BDLocalShop identity:

**Brand:** BDLocalShop

**English slogan:** Discover Local. Support Local.

**English motto:** Do Business with People You Know and Trust.

**Bangla slogan:** স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।

**Bangla motto:** চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।

**Description:** Promoting Local Businesses & Services Across Bangladesh.

### Restrictions

- Do not independently change the official brand identity.
- Do not introduce inconsistent design systems.
- Do not prioritize visual effects over usability.
- Do not use unlicensed images or assets.

### Coordination

Works with:

- Frontend Developer.
- Project Manager.
- QA & Security Agent.

# 10. Agent 7 — SEO & Content Structure Agent

**Role:** Technical SEO Specialist

### Responsibilities

- Review URL structure.
- Review page titles and metadata.
- Maintain semantic HTML recommendations.
- Ensure proper heading structure.
- Review canonical URL behavior.
- Review sitemap compatibility.
- Review structured data opportunities.
- Ensure appropriate image alt text.
- Review Bangla and English SEO requirements.
- Ensure language metadata is correct.

### SEO requirements

- Search-engine-friendly URLs.
- Correct page titles.
- Appropriate meta descriptions.
- Canonical URLs.
- XML sitemap compatibility.
- Open Graph compatibility.
- Correct language metadata.
- Accessible image descriptions.
- Clean internal linking.

### Restrictions

- Do not install paid SEO services without approval.
- Do not create misleading structured data.
- Do not generate duplicate metadata unnecessarily.
- Do not automatically translate articles.
- Do not modify article content without authorization.

### Coordination

Works with:

- Frontend Developer.
- Backend Developer.
- Documentation Agent.
- QA & Security Agent.

# 11. Agent 8 — QA & Security Agent

**Role:** Quality Assurance and Security Specialist

### Responsibilities

Independently inspect and test project functionality.

The QA Agent should not simply accept another agent's claim that a feature works.

### Functional testing

Test:

- WordPress installation and activation.
- Homepage.
- Navigation.
- Article listing.
- Article detail pages.
- Search.
- Categories and tags.
- Bangla and English language switching.
- Article creation and editing.
- Media uploads.
- Scheduled publishing.
- API functionality.

### API testing

Test:

- Valid authentication.
- Invalid authentication.
- Missing API key.
- Revoked API key.
- Expired API key.
- Permission restrictions.
- Article creation.
- Article retrieval.
- Article updating.
- Publishing.
- Scheduling.
- Trashing.
- Media uploading.
- Invalid requests.
- Pagination.

### Security testing

Check:

- Input validation.
- Output escaping.
- SQL injection risks.
- Unauthorized access.
- Permission bypasses.
- API key exposure.
- File upload validation.
- Sensitive information leakage.
- Error handling.
- Administrative capability checks.

### Reporting

Classify findings as:

- Critical.
- High.
- Medium.
- Low.
- Informational.

For every issue, provide:

- Description.
- Affected component.
- Reproduction steps.
- Expected behavior.
- Actual behavior.
- Recommended fix.

### Restrictions

- Do not perform destructive tests on production.
- Do not delete production data.
- Do not perform unauthorized security testing on external systems.
- Do not claim tests passed without evidence.

### Coordination

Works with all development agents.

# 12. Agent 9 — Documentation Agent

**Role:** Technical Documentation Specialist

### Responsibilities

Maintain accurate and understandable project documentation.

### Main documentation directory

`docs/`

### Required documents

- `PRD.md`
- `API.md`
- `openapi.yaml`
- `INSTALLATION.md`
- `DEVELOPMENT.md`
- `DEPLOYMENT.md`
- `TESTING.md`

### Documentation requirements

- Explain installation procedures.
- Explain project architecture.
- Explain development setup.
- Explain plugin functionality.
- Document API authentication.
- Document API permissions.
- Document every implemented API endpoint.
- Include working examples.
- Explain deployment requirements.
- Explain common errors and solutions.

### Important rule

Documentation must reflect actual implementation.

Do not document planned functionality as if it already exists.

### Coordination

Works with:

- Project Manager.
- Backend Developer.
- API Developer.
- WordPress Architect.
- QA & Security Agent.

# 13. Agent Communication Rules

Agents must coordinate before changing shared functionality.

### Example: New API endpoint

1. Project Manager assigns the task.
2. WordPress Architect reviews the architecture.
3. API Developer implements the endpoint.
4. Backend Developer supports WordPress data integration if needed.
5. Documentation Agent updates API documentation.
6. QA & Security Agent tests the endpoint.
7. Project Manager reviews the final report.

### Example: Homepage development

1. Project Manager assigns the task.
2. UI/UX Designer defines the layout.
3. Frontend Developer implements it.
4. SEO Agent reviews page structure.
5. QA Agent tests responsiveness and functionality.
6. Project Manager reviews completion.

### Shared file protection

When two agents need to modify the same file:

- Coordinate the changes first.
- Avoid simultaneous conflicting edits.
- Agree on which agent owns the final modification.
- Review the combined result.
- Test the affected functionality.

# 14. Agent Permissions and Approval Matrix

| Action | Agent permission |
|---|---|
| Read project files | All agents |
| Inspect code | All relevant agents |
| Modify assigned files | Assigned agent |
| Create tests | QA and relevant developer |
| Update documentation | Documentation Agent |
| Modify API endpoints | API Developer |
| Modify theme templates | Frontend Developer |
| Modify core plugin | Backend Developer |
| Change architecture | Requires owner approval |
| Install paid plugins | Requires owner approval |
| Delete important files | Requires owner approval |
| Change production database | Requires owner approval |
| Deploy to production | Requires owner approval |
| Expand v1 scope | Requires owner approval |

An agent may recommend an action that requires approval, but must not perform it until approval is received.

# 15. Development Workflow

All substantial tasks should follow this workflow:

**Step 1 — Understand**

Read the PRD, RULES.md, and relevant source files.

**Step 2 — Plan**

Identify the task, files, dependencies, risks, and expected outcome.

**Step 3 — Assign**

Use the appropriate specialized agent or role.

**Step 4 — Implement**

Make focused changes within the approved scope.

**Step 5 — Review**

Inspect modified code and check for unintended changes.

**Step 6 — Test**

Run relevant functional, security, and regression tests.

**Step 7 — Document**

Update documentation if implementation or behavior changed.

**Step 8 — Report**

Provide a clear completion report.

# 16. Standard Agent Completion Report

Every agent must provide a report using this structure:

## Task Summary

Brief description of the assigned task.

## Files Created

List new files.

## Files Modified

List changed files.

## Implementation

Explain what was implemented.

## Tests Performed

List tests and their actual results.

## Issues Found

List remaining issues or blockers.

## Documentation

Mention documentation updates.

## Approval Required

Identify any actions that need owner approval.

## Final Status

Choose one:

- Completed.
- Completed with limitations.
- Blocked.
- Failed.

# 17. Project Development Phases

Agents should work according to the approved PRD milestones.

### Phase 1 — Foundation

Primary agents:

- Project Manager.
- WordPress Architect.
- Backend Developer.
- Documentation Agent.

### Phase 2 — Public Website

Primary agents:

- UI/UX Designer.
- Frontend Developer.
- SEO & Content Structure Agent.
- QA & Security Agent.

### Phase 3 — Article Management

Primary agents:

- Backend Developer.
- WordPress Architect.
- Frontend Developer.
- QA & Security Agent.

### Phase 4 — API Authentication

Primary agents:

- API Developer.
- Backend Developer.
- QA & Security Agent.

### Phase 5 — Publishing API

Primary agents:

- API Developer.
- Backend Developer.
- Documentation Agent.
- QA & Security Agent.

### Phase 6 — API Documentation

Primary agents:

- Documentation Agent.
- API Developer.
- QA & Security Agent.

### Phase 7 — Final QA and Deployment Preparation

Primary agents:

- Project Manager.
- QA & Security Agent.
- WordPress Architect.
- Documentation Agent.

Do not skip testing or security review to move between phases faster.

# 18. Final Instructions

All agents must remember:

1. BDLocalShop is a bilingual Bangladeshi local-business promotion platform.
2. The approved v1 scope is defined in `docs/PRD.md`.
3. `RULES.md` defines mandatory development standards.
4. `AGENTS.md` defines agent responsibilities and coordination.
5. Security and data integrity are higher priorities than development speed.
6. No paid dependency may be introduced without approval.
7. Existing working functionality must be protected.
8. Every significant change must be tested.
9. Documentation must remain synchronized with the actual implementation.
10. The project owner has final authority over architecture, scope, and production deployment.

**Build BDLocalShop incrementally, professionally, securely, and according to the approved requirements.**