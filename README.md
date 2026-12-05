# MCA Cameroon Institutional Website

## 1. Project Overview

MCA Cameroon is being developed as a bilingual institutional web platform for public communication, content management and, in subsequent phases, secure institutional administration and stakeholder collaboration.

The platform supports English and French and is being built as a custom Laravel application. Botble and WordPress are reference points for CMS functionality and user experience, not dependencies or the underlying CMS.

## 2. Project Objectives

- Establish a professional, accessible institutional web presence.
- Present verified institutional information and publications.
- Support English and French throughout the public website.
- Provide structured content publishing and editorial workflows.
- Establish secure, invitation-based institutional account management.
- Support role-based and resource-level authorization.
- Provide an extensible foundation for institutional workflows and collaboration.

## 3. Technology Stack

| Component | Technology |
|---|---|
| Backend framework | Laravel 13 |
| Interactive application layer | Livewire 4 |
| UI components | Livewire Flux |
| CSS framework | Tailwind CSS 4 |
| JavaScript | Alpine.js through Livewire |
| Database | PostgreSQL 18 |
| Authentication | Laravel Fortify |
| Passkeys | Laravel Passkeys |
| API authentication foundation | Laravel Sanctum |
| Role and permission foundation | Spatie Laravel Permission |
| Asset tooling | Vite Plus |
| Local development | Laragon |
| Runtime | PHP 8.4 |

The application follows a modular monolith architecture. Functional domains will maintain clear boundaries while sharing common application infrastructure.

## 4. Project Structure

```text
app/                 Application logic and models
bootstrap/           Framework bootstrapping
config/              Application configuration
database/            Migrations, factories and seeders
docs/                Technical and user documentation
public/              Publicly accessible assets
resources/           Views, styles and JavaScript
routes/              Application routes
storage/             Logs, cache and generated files
tests/               Automated tests
```

## 5. Localization
The application supports the following languages:
- English (en)
- French (fr)
The intended public URL structure uses language prefixes, for example:
- /en
- /fr
- /en/about
- /fr/a-propos
The language-resolution policy prioritizes:
1. An explicitly saved visitor preference.
2. Browser language preference.
3. Country-based defaults where an appropriate and trusted signal is available.
4. The configured fallback language.
Visitors must always be able to switch languages manually.

The locale middleware and preferred-language root redirect have been implemented. The complete bilingual public website, localized content management and translation workflows remain under development.

Dynamic content such as news, publications and events will have independently managed translations.

## 6. Application Areas
The planned platform has three broad areas:
1. Public website: Institutional information and public content.
2. Administration and CMS: Secure website administration, content management and editorial workflows.
3. Stakeholder workspace: Future institutional collaboration and operational workflows.
Public pages must remain accessible without authentication. Administrative and stakeholder capabilities require controlled access and appropriate authorization.

## 7. Development Principles
- Build incrementally and validate each development stage.
- Maintain clear module and domain boundaries.
- Reuse common infrastructure where appropriate.
- Follow Laravel conventions and established coding standards.
- Comment code to explain responsibilities, business rules and non-obvious logic.
- Maintain technical documentation, user guides and architectural decisions.
- Do not publish unverified institutional information.
- Do not invent programme activities, indicators, budgets, procurement notices or appointments.
- Preserve existing work and avoid destructive changes without explicit authorization.

## 8. Documentation
Project documentation is maintained in docs/.
- docs/technical/ — Architecture, setup, configuration and implementation.
- docs/user-guides/ — Operational instructions for platform users.
- docs/decisions/ — Architecture Decision Records and approved decisions.
- docs/changelog.md — Significant development changes.
Documentation must distinguish between proposed, approved, implemented, tested and institutionally validated functionality.

The consolidated architecture and database blueprint will be maintained as a separate reviewable project artifact. Domain database implementation must follow its review and explicit approval.

## 9. Local Development
The project is developed locally using Laragon on Windows.

Start the Laravel development server:
php artisan serve


Default development address:

http://127.0.0.1:8000

The PostgreSQL connection is configured through the local .env file.

Never commit .env, database passwords, API credentials or other secrets.

Docker is not required for the current development environment.

## 10. Current Development Status
The following foundations have been implemented and committed:
- Laravel 13 application foundation and Livewire 4 starter kit.
- PostgreSQL connectivity and initial database migrations.
- English and French locale middleware and preferred-language root redirect.
- Authentication using Laravel Fortify.
- Login, password recovery, email verification and two-factor authentication flows.
- Passkey authentication integration.
- Disabled public self-registration, verified by automated tests.
- UUIDv7 support for User and Passkey identifiers.
- UUID-compatible authentication relationships and PostgreSQL tests.
- Sanctum API authentication foundation.
- Spatie role and permission package integration with UUID-compatible models and migrations.
- Removal of obsolete Chisel scaffolding and installer command.
- Initial Wasmer deployment configuration.
The automated test suite currently passes 43 tests with 105 assertions.

The following remain under development or pending:
- Complete bilingual public website and reusable public layouts.
- CMS and database-driven translation management.
- Institutional account provisioning and invitation workflows.
- Complete organization-scoped roles, permissions and authorization policies.
- Consolidated architecture and database blueprint review.
- Institutional governance and stakeholder modules.
- Meetings, executive coordination, tasks and project management.
- Monitoring and evaluation capabilities.
- Notifications and external integrations.
- Production deployment validation and operational procedures.
The Wasmer configuration is exploratory. It does not establish production readiness or replace the institution's intended hosting requirements.

## 11. Institutional Information and Approval
Institutional names, governance appointments, programme status, indicators, procurement notices and other official information must be verified against authoritative documents or approved by the relevant institutional representatives before publication.

Technical approval of a feature does not constitute institutional approval of the information or process it represents.

## 12. Maintenance
Update this README and the relevant technical, decision and user documentation when significant architecture, setup instructions, dependencies or application capabilities change.
