# MCA Cameroon — Changelog
All notable project changes are recorded here, with the newest entries first.

This changelog records implemented and verified changes separately from planned work. A committed technical foundation does not imply that a complete institutional module or production deployment is available.

## [Unreleased]

## Added (CMS-fed public website, pending review and verification)
- Added the additive CMS foundation migration (locales, pages, blocks, posts, menus, settings and their translation tables) using UUIDv7 keys.
- Added the public content service, controllers and routes so every public page, menu, block, news item and footer detail is read from the CMS.
- Languages are now read from the `locales` table; the locale middleware and root redirect use the active languages.
- Rebuilt the public layout, header (CMS mega menu and mobile drawer), footer and homepage blocks; removed byte-order marks from view and CSS files.
- Added English and French interface language files, the idempotent `CmsFoundationSeeder` and feature tests for the publication rules.
- Removed the duplicate `configureDefaults()` call in `AppServiceProvider`.
- Aligned the public site with ANTIC's 2009 architecture presentation: full language names in the switcher, State-symbol slot in the header, site map page and footer link.
- Rebuilt the public header: top bar (contacts, timeline slot, language switch, Report fraud button) and a menu bar with the MCA Cameroon logo left, centred menu and MCC logo right.
- Added the first administration screen, Site settings, behind the explicit `cms.settings.manage` permission, with a Super Administrator role seeder and the `cms:make-super-admin` command.
- Rebuilt the header: top bar unchanged, logo band on artwork (MCA Cameroon, MCC, coat of arms) and a centred menu bar.
- Added the Pages screen with a page builder (nine components), the Posts screen and the Media library (images, documents, video, audio), with per-language publication status and the `cms.content.publish` approver permission.
- Added the media migration, media storage rules, and public rendering of post attachments, FAQ, document lists and video/audio.
- Documented the design in `docs/technical/cms.md`.

## Implemented
- Established Laravel 13 and Livewire 4 application foundations.
- Configured PostgreSQL as the primary relational database.
- Implemented English and French locale middleware.
- Implemented preferred-language redirection for the root URL.
- Established Laravel Fortify authentication flows.
- Disabled public self-registration and added automated tests confirming that registration endpoints are unavailable.
- Retained password recovery, email verification, two-factor authentication and passkey
functionality.
- Implemented UUIDv7 identifiers for User and Passkey models.
- Adapted authentication relationships and database columns for UUID identifiers.
- Added PostgreSQL integration tests for UUID types, UUIDv7 identifiers, relationships and cascading deletion.
- Added Laravel Sanctum API authentication infrastructure.
- Added UUID-compatible PersonalAccessToken model and migration.
- Added Spatie Laravel Permission integration with UUID-compatible Role and Permission models and migrations.
- Added the API route foundation.
- Removed obsolete Chisel scaffolding and the associated installation command.
- Added an initial Wasmer deployment configuration.

## Verified
- PostgreSQL authentication identifier tests pass.
- Public registration GET and POST endpoints return unavailable responses as expected.
- The preferred-language root redirect is covered by automated tests.
- The full automated test suite passes: 43 tests and 105 assertions.
- The application foundation and related changes are committed locally in Git.

## Documentation
- Established the initial technical documentation structure.
- Added the project README and development overview.
- Added system architecture, configuration, installation and technology-stack documentation.
- Added the Architecture Decision Records register.

## In Progress
- Complete bilingual public website and reusable public layouts.
- Complete localized routing and language switching.
- CMS and database-driven content translation management.
- Consolidated architecture and database blueprint.
- Institutional account provisioning and invitation workflows.
- Complete organization-scoped authorization and access policies.
- Technical security documentation and operational procedures.
- User guides for administrators and other authorized users.

## Planned
- Institutional governance and appointment management.
- Stakeholder and organization management.
- Content management and editorial approval workflows.
- News, publications, events and document management.
- Executive and administrative coordination.
- Meeting, calendar, task and project management.
- Monitoring and evaluation capabilities.
- Confidential reporting and suggestions workflows.
- Notification integrations and external services.
- Production deployment validation, backup and recovery procedures.
[0.1.0] — Initial Development

## Added
- Laravel 13 application foundation.
- Livewire 4 starter kit.
- PostgreSQL database connection.
- Initial database migrations.
- Authentication starter-kit infrastructure.
- Local development environment using Laragon.
- Initial project documentation directories.
Notes
- This is an initial development baseline, not a production release.
- Planned features are not considered implemented until verified in the application.
- Institutional content must be validated and approved before publication.
- Production deployment has not been established by local development or the presence of deployment configuration.
  '@ | Set-Content -Path docs/changelog.md -Encoding UTF8

Then verify the changes:

```powershell
git diff --check
git diff --stat
```
