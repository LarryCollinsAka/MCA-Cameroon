# MCA Cameroon — Configuration Guide

## 1. Purpose

This document describes the application's configuration, environment variables and operational settings.

It distinguishes existing configuration from settings that remain under development.

## 2. Configuration Principles

- Keep environment-specific values outside application source code.
- Use Laravel configuration files for application settings.
- Never commit secrets or production credentials.
- Keep development, testing and production environments separate.
- Document configuration changes alongside implementation changes.

## 3. Environment Configuration

The `.env` file contains local environment-specific settings.

It must never be committed to version control.

The `.env.example` file provides a safe template for other developers.

### Important environment variables

| Variable | Purpose |
|---|---|
| APP_NAME | Application name |
| APP_ENV | Current environment |
| APP_KEY | Application encryption key |
| APP_DEBUG | Enables or disables debug output |
| APP_URL | Application base URL |
| APP_LOCALE | Default application locale |
| APP_FALLBACK_LOCALE | Fallback locale |
| DB_CONNECTION | Database driver |
| DB_HOST | Database server address |
| DB_PORT | Database server port |
| DB_DATABASE | Application database |
| DB_USERNAME | Database username |
| DB_PASSWORD | Database password |
| SESSION_DRIVER | Session storage mechanism |
| CACHE_STORE | Application cache store |
| QUEUE_CONNECTION | Queue backend |

Actual values depend on the environment.

## 4. Application Configuration

Laravel configuration files are located in:

```text
config/
```

Important configuration files include:
FileResponsibility
app.phpApplication identity, locale and timezone
auth.phpAuthentication guards and providers
database.phpDatabase connections
cache.phpCache configuration
session.phpSession handling
filesystems.phpFile storage
mail.phpEmail delivery
logging.phpApplication logging

Environment-specific values should be read through Laravel configuration rather than accessed directly throughout application code.

## 5. Database Configuration
The application uses PostgreSQL.

Current local configuration:
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mca_cameroon
DB_USERNAME=postgres
DB_PASSWORD=your-local-password


The password shown above is a placeholder.

Production should use a dedicated database account with only the privileges required by the application.

Database migrations are maintained in:
database/migrations/


Run migrations with:
php artisan migrate


Inspect migration status with:
php artisan migrate:status


## 6. Localization Configuration
The public website will support:
- English (en)
- French (fr)
Laravel's default locale is configured through APP_LOCALE.

The fallback locale is configured through APP_FALLBACK_LOCALE.

The current application configuration uses English as the default and fallback locale.
Planned language resolution
The public language selection priority is:
1. Explicit visitor preference.
2. Browser language preference.
3. Country as a secondary signal.
4. English fallback.
Language-prefixed URLs will use /en and /fr.

The SetLocale middleware has been created to validate supported route locales and set Laravel's active locale.

Automatic language detection, localized routing and visitor preference persistence remain pending.

## 7. Authentication and Access Control
The installed Livewire starter kit uses Laravel Fortify for authentication functionality.

Existing authentication infrastructure includes login, password reset, email verification and other starter-kit security features.

Before production:
- Disable unrestricted public registration.
- Define authorized account provisioning.
- Implement role-based permissions.
- Review authentication and session settings.
- Verify password and multi-factor authentication policies.
- Review passkey configuration.
- Protect administrative routes with appropriate middleware and authorization policies.
The presence of authentication routes does not mean the complete institutional authorization model has been implemented.

## 8. Frontend Configuration
Frontend tooling is managed through:
- package.json
- vite.config.js
- resources/css/app.css
- resources/js/app.js
The application uses Tailwind CSS 4, Livewire Flux and Vite Plus.

Development assets:
npm run dev


Production asset build:
npm run build


Do not remove existing Flux styles or starter-kit configuration without reviewing their dependencies.

## 9. Application Routes
Application routes are maintained in:
routes/web.php
routes/settings.php
routes/console.php


Public routes and authenticated administrative routes should remain clearly separated.

The public locale middleware must not unintentionally affect authentication, dashboard or account settings routes.

Inspect routes with:
php artisan route:list


## 10. Configuration Cache
After changing production configuration, rebuild Laravel's configuration cache:
php artisan config:cache


To clear cached configuration during development:
php artisan config:clear


For general development troubleshooting:
php artisan optimize:clear


Do not cache configuration while relying on runtime .env changes.

## 11. Security Requirements
- Keep application debug mode disabled in production.
- Use HTTPS.
- Protect environment files and credentials.
- Use least-privilege database accounts.
- Restrict administrative access.
- Configure secure session cookies.
- Apply appropriate upload validation and storage controls.
- Maintain backups and test restoration procedures.
- Monitor application logs.
- Keep dependencies updated and review security advisories.

## 12. Configuration Maintenance
Every new integration or major feature must document:
- Required environment variables.
- Configuration files affected.
- Credentials and secret-management requirements.
- Permissions and security implications.
- Development and production differences.
- Backup and recovery considerations where applicable.

