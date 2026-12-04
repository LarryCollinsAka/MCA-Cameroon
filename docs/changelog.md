# MCA Cameroon — Changelog

All notable project changes are recorded here.

The format follows a chronological structure, with the newest entries first.

## [Unreleased]

### Changed
- Standardized application entity identifiers on UUIDv7.
- Updated profile validation rules to accept UUID string identifiers.
- Adapted Laravel Passkeys to use an application-specific UUID-compatible
  model without modifying vendor code.

### Added
- UUIDv7 support for the User and Passkey models.
- PostgreSQL integration tests for UUIDv7 identifiers, relationships,
  foreign keys and cascading deletion.
- Architecture Decision Record ADR-011 establishing UUIDv7 as the
  application identifier standard.
- Initial technical documentation structure.
- Project README and development overview.
- System architecture documentation.
- Technology stack documentation.
- Architecture Decision Records.
- English and French localization middleware.

### In Progress
- Applying the validated authentication UUID migration to the
  development database.
- Extending UUIDv7 conventions to future application entities and
  reviewing third-party package migrations for compatibility.
- Public website implementation.
- Bilingual public routing.
- Automatic language preference resolution.
- Public homepage and reusable page layouts.
- Authentication and administrative access review.


### Planned
- Content management and editorial approval workflows.
- Role-based access control.
- News, publications and events management.
- Institutional stakeholder workspace.
- Meeting, task and project management capabilities.
- Notification integrations.
- Monitoring and evaluation capabilities.

## [0.1.0] — Initial Development

### Added
- Laravel 13 application foundation.
- Livewire 4 starter kit.
- PostgreSQL database connection.
- Initial database migrations.
- Authentication starter-kit infrastructure.
- Local development environment using Laragon.
- Initial project documentation directories.

### Notes
- This is an initial development baseline, not a production release.
- Planned features are not considered implemented until verified in the application.
- Institutional content must be validated and approved before publication.
