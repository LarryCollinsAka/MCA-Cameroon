# MCA Cameroon — Installation Guide

## 1. Purpose

This document explains how to prepare a Windows development environment and install the MCA Cameroon application.

The instructions describe the current Laragon-based development setup. Production installation is documented separately.

## 2. Prerequisites

Install the following software:

| Software | Required version |
|---|---|
| Windows | Supported 64-bit version |
| Laragon | Current compatible release |
| PHP | 8.4.x |
| Composer | 2.x |
| Node.js | 26.x |
| npm | 11.x |
| PostgreSQL | 18.x |
| Git | 2.x |

Verify installed versions:

```powershell
php -v
composer --version
node -v
npm -v
psql --version
git --version
```

## 3. Prepare the Development Environment
1. Install and configure Laragon.
2. Ensure PHP is available through the terminal.
3. Install PostgreSQL and verify that its server is running.
4. Install Composer, Node.js and Git.
5. Confirm that all required commands are available in PowerShell.
Docker is not required for the current development setup.

## 4. Obtain the Application Source
Clone the project repository into the Laragon web directory:
cd C:\laragon\www
git clone <repository-url> mcacameroon
cd .\mcacameroon


Replace <repository-url> with the actual repository address.

If working from an existing project directory, do not clone over it.

## 5. Install Backend Dependencies
Run:
composer install

This installs the PHP dependencies defined in composer.lock.

## 6. Install Frontend Dependencies
Run:
npm install

This installs the JavaScript and frontend tooling dependencies defined in package-lock.json.

## 7. Configure Environment Variables
Create the local environment file:
Copy-Item .env.example .env

Configure the database settings in .env:
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mca_cameroon
DB_USERNAME=postgres
DB_PASSWORD=your-local-password


Use the credentials configured on the local PostgreSQL installation.

Never commit .env or expose database credentials in documentation, source control or screenshots.

## 8. Create the Database
Connect to PostgreSQL using an authorized database administrator account.

Create the application database:
CREATE DATABASE mca_cameroon;

Ensure the configured application database user has the necessary privileges.

## 9. Generate the Application Key
Run:
php artisan key:generate


## 10. Run Database Migrations
Run:
php artisan migrate

Review migration output and investigate any failures before continuing.

## 11. Build Frontend Assets
For a production-style asset build:
npm run build


For active frontend development:
npm run dev


## 12. Start the Application
Start the Laravel development server:
php artisan serve


Open:

http://127.0.0.1:8000

The development server is intended for local development, not production hosting.

## 13. Common Maintenance Commands
Clear application caches:
php artisan optimize:clear


Inspect registered routes:
php artisan route:list


Inspect migration status:
php artisan migrate:status


## 14. Troubleshooting
Database connection failure
- Confirm that PostgreSQL is running.
- Check the database host and port.
- Verify the database name and username.
- Confirm that the application database exists.
- Check the credentials in .env.
Composer dependency installation failure
- Verify the PHP version.
- Check required PHP extensions.
- Review Composer's error output.
- Confirm that the Composer package archives can be extracted.
Frontend build failure
- Verify Node.js and npm versions.
- Confirm that dependencies are installed.
- Review the terminal output for missing packages or configuration errors.
Application key missing
Run:
php artisan key:generate


## 15. Security Notes
- Never publish .env.
- Do not use development credentials in production.
- Do not expose the Laravel development server to the public internet.
- Production deployment must use HTTPS.
- Production environment configuration and access must be restricted.
- Back up the database and uploaded files.
- Review authentication, authorization and account provisioning before production use.

## 16. Documentation Maintenance
Update this guide whenever installation requirements, dependency management, database setup or environment configuration changes.

