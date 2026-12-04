# MCA Cameroon Institutional Website

## 1. Project Overview

The MCA Cameroon website is being developed as a bilingual institutional web platform to communicate the institution's mandate, activities, publications, opportunities and relevant programme information.

The platform is intended to support both public communication and, through subsequent development phases, secure institutional administration and stakeholder collaboration.

The website will provide English and French experiences.

## 2. Project Objectives

- Establish a professional, accessible institutional web presence.
- Present verified institutional information and publications.
- Support English and French throughout the public website.
- Provide a manageable content publishing workflow.
- Support secure, role-based administration.
- Establish an extensible foundation for future institutional modules.

## 3. Technology Stack

| Component | Technology |
|---|---|
| Backend framework | Laravel 13 |
| Interactive application layer | Livewire 4 |
| UI components | Livewire Flux |
| CSS framework | Tailwind CSS 4 |
| JavaScript | Alpine.js through Livewire |
| Database | PostgreSQL 18 |
| Asset build tooling | Vite Plus |
| Local development | Laragon |
| Runtime | PHP 8.4 |

The application is being developed as a modular monolith. Modules will share common infrastructure while maintaining clear functional boundaries.

## 4. Project Structure

```text
app/                 Application logic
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
The public website is designed to support:
- English (en)
- French (fr)
The intended URL structure uses language prefixes, for example:
- /en
- /fr
- /en/about
- /fr/a-propos
The planned language resolution strategy prioritizes an explicitly saved visitor preference, followed by browser language and country-based defaults.

Visitors must always be able to switch languages manually.

Dynamic content such as news, publications and events will have independently managed translations.


## 6. Application Areas
The planned platform is organized into three broad areas:
1. Public website — institutional information and public content.
2. Administration — secure website and content management.
3. Stakeholder workspace — future collaboration and institutional workflows.
The administration and stakeholder workspace will use authenticated, permission-controlled access.


## 7. Development Principles
- Build incrementally and validate each development stage.
- Keep modules reusable where practical.
- Maintain clear separation of responsibilities.
- Follow Laravel conventions and established coding standards.
- Comment code to explain responsibilities, business rules and non-obvious logic.
- Document architectural decisions and implementation changes.
- Do not publish unverified institutional information.
- Do not invent programme activities, indicators, budgets or appointments.


## 8. Documentation
Project documentation is maintained in the docs/ directory.
- docs/technical/ — technical architecture and implementation.
- docs/user-guides/ — operational instructions for platform users.
- docs/decisions/ — architectural decisions and their rationale.
- docs/changelog.md — significant development changes.
Documentation must distinguish between planned, implemented, tested and institutionally approved functionality.


## 9. Local Development
The project is currently developed locally using Laragon on Windows.

Start the Laravel development server:
php artisan serve


The default development address is:

http://127.0.0.1:8000

The PostgreSQL database is configured through the local .env file.

Never commit .env, database passwords, API credentials or other secrets.


## 10. Current Development Status
The Laravel application has been installed and successfully opened locally.

PostgreSQL connectivity and initial database migrations have been verified.

A custom locale middleware for English and French has been created. Public language-prefixed routing, automatic language resolution, the language switcher and translation management remain under development.

The public homepage, custom CMS and stakeholder workspace have not yet been implemented.


## 11. Institutional Information and Approval
Institutional names, governance appointments, programme status, indicators, procurement notices and other official information must be verified against authoritative documents or approved by the relevant institutional representatives before publication.


## 12. Maintenance
Update this README and the relevant technical and user documentation when significant architecture, setup instructions or application capabilities change.