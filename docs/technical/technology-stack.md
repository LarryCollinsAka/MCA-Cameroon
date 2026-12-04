# MCA Cameroon — Technology Stack

## 1. Purpose

This document records the technologies selected for the MCA Cameroon platform, their responsibilities, installed versions and operational considerations.

It should be updated whenever a dependency or major technology decision changes.

## 2. Technology Overview

| Layer | Technology | Installed Version | Responsibility |
|---|---|---|---|
| Backend framework | Laravel | 13.45.0 | Application foundation and backend services |
| PHP runtime | PHP | 8.4.12 | Server-side execution |
| Interactive UI | Livewire | 4.4.11 | Server-driven interactive interfaces |
| UI component library | Livewire Flux | 2.22.0 | Reusable interface components |
| Authentication | Laravel Fortify | Starter-kit dependency | Authentication and account security |
| Database | PostgreSQL | 18.3 | Relational data persistence |
| CSS framework | Tailwind CSS | 4.x | Styling and responsive design |
| JavaScript | Alpine.js | Livewire-managed integration | Lightweight client-side interactions |
| Asset tooling | Vite Plus | 1.8.0 | Frontend development and builds |
| Vite engine | Vite Plus Core | 8.3.8001 | Asset processing |
| Local environment | Laragon | Installed locally | Windows development environment |

Versions recorded here reflect the initial development environment and should be reverified before production deployment.

## 3. Backend

### Laravel 13

Laravel is the primary application framework.

Responsibilities include:

- HTTP routing and middleware.
- Request validation.
- Application services and business logic.
- Authentication and authorization integration.
- Database access and migrations.
- Queue and notification infrastructure.
- File storage.
- Scheduled operations.
- Error handling and logging.

The application uses Laravel's modern application configuration structure, with middleware configuration in `bootstrap/app.php`.

### PHP 8.4

PHP is the application runtime.

Required PHP extensions must be verified against the dependencies and deployment requirements.

The local environment currently includes PostgreSQL connectivity through PDO PostgreSQL.

## 4. Interactive Application Layer

### Livewire 4

Livewire provides server-driven interactive components using Laravel.

It will be used for interactive administrative interfaces and other suitable application workflows.

The initial public website will use server-rendered pages to support accessibility, search-engine indexing and straightforward deployment.

### Livewire Flux

Flux provides reusable interface components.

It is part of the installed starter kit and is currently used as the foundation for the authenticated application interface.

The public MCA design system will be developed independently rather than inheriting the starter kit's administrative layout.

### Alpine.js

Alpine.js supports lightweight browser-side interactions.

Typical applications include:

- Navigation menus.
- Dropdowns.
- Mobile navigation.
- Simple interface state.
- Interactive presentation behaviour.

Livewire provides Alpine.js integration. Avoid introducing a second JavaScript framework without a clear architectural justification.

## 5. Frontend Styling and Assets

### Tailwind CSS 4

Tailwind CSS is the styling framework.

It will support:

- Responsive layouts.
- Design tokens.
- Typography.
- Colours.
- Spacing.
- Component styling.
- Accessibility-related visual states.

The institutional public design system will define its own colours, typography and component conventions.

### Vite Plus

Vite Plus is used for frontend asset development and compilation.

The project currently defines the following npm scripts:

- `npm run dev` — starts the frontend development environment.
- `npm run build` — compiles production assets.

The Laravel Vite integration connects compiled frontend assets to Blade layouts.

## 6. Database

### PostgreSQL 18

PostgreSQL is the primary relational database.

The local development database is named:

`mca_cameroon`

Database configuration is maintained in the local `.env` file.

Database credentials must never be committed to source control or included in documentation.

Database changes should be implemented through Laravel migrations.

Use appropriate database constraints, indexes, foreign keys and transactions to protect data integrity.

## 7. Authentication and Security

The application was created using the Laravel Livewire starter kit.

Installed authentication-related functionality includes Laravel Fortify and Laravel Passkeys.

The starter kit includes capabilities for:

- Login and logout.
- Password recovery.
- Email verification.
- Two-factor authentication.
- Passkey support.
- Account security settings.

The final institutional authentication and account-provisioning policies remain to be implemented and verified.

Public registration must be reviewed and disabled for the institutional production environment unless explicitly authorized.

Authorization must be implemented independently of authentication.

## 8. Development Environment

The current local development environment is:

| Component | Environment |
|---|---|
| Operating system | Windows |
| Local development server | Laragon |
| PHP | 8.4.12 |
| Composer | 2.11.3 |
| Node.js | 26.13.0 |
| npm | 11.18.0 |
| PostgreSQL | 18.3 |
| Git | 2.52.0 |

Docker is not required for local development.

The application has been successfully started using:

```powershell
php artisan serve


The default local application address is:

http://127.0.0.1:8000
```
## 9. Dependency Management
PHP dependencies
PHP packages are managed through Composer.

Important files:
- composer.json
- composer.lock
Install dependencies using:
composer install


Do not modify installed vendor files directly.
JavaScript dependencies
Frontend packages are managed through npm.

Important files:
- package.json
- package-lock.json
Install dependencies using:
npm install


Use the lockfile to maintain consistent dependency versions.

## 10. Coding and Quality Standards
The project should follow:
- Laravel conventions.
- PSR-12 PHP coding standards.
- Clear separation of responsibilities.
- Meaningful class and method documentation.
- Explanatory comments for complex logic and business rules.
- Consistent naming conventions.
- Automated tests for important functionality.
- Static analysis and formatting checks.
Do not add dependencies without first evaluating their necessity, compatibility, maintenance status and security implications.

## 11. Production Considerations
The target deployment environment is institutional in-house hosting.

Production readiness requires verification of:
- PHP version and extensions.
- PostgreSQL compatibility.
- Web server configuration.
- Compiled frontend assets.
- Environment variables and secrets.
- HTTPS.
- File permissions.
- Queue workers.
- Scheduled tasks.
- Backup and recovery.
- Logging and monitoring.
- Security updates.
Local development success does not automatically establish production compatibility.

## 12. Maintenance
When changing a major dependency:
1. Review its compatibility with the existing stack.
2. Record the reason for the change.
3. Update Composer or npm dependencies.
4. Run relevant automated tests.
5. Verify the application builds successfully.
6. Update this document and the project changelog.
13. Current Status
The Laravel, Livewire, Flux, PostgreSQL and frontend tooling foundations are installed.

The application has successfully connected to PostgreSQL and completed its initial migrations.

The public website, CMS and stakeholder workspace are still under development.
