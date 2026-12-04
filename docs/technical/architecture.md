# MCA Cameroon — System Architecture

## 1. Purpose

This document describes the architectural direction of the MCA Cameroon institutional web platform.

It establishes the system's major components, responsibilities, boundaries and architectural principles.

It is a living document and must be updated as implementation decisions evolve.

## 2. Architectural Approach

The application follows a modular monolith architecture.

A modular monolith provides a single deployable Laravel application while maintaining clear boundaries between functional domains.

This approach is appropriate for the current project because it:

- Simplifies initial development and in-house deployment.
- Avoids the operational overhead of microservices.
- Allows modules to share authentication, authorization and infrastructure.
- Supports incremental implementation.
- Preserves the possibility of extracting services later if justified.

Modules must not become tightly coupled simply because they share the same application.

## 3. Major Application Areas

The platform is organized around three major application areas.

### 3.1 Public Website

The public website provides institutional information and public-facing content.

Planned capabilities include:

- Institutional profile, mandate and legal framework.
- Programme information, subject to institutional verification.
- Monitoring and evaluation information.
- News, press releases and activities.
- Events and announcements.
- Opportunities and procurement notices, where applicable.
- Publications and document library.
- Contact information and public enquiries.
- Search and accessibility features.
- English and French language experiences.

The public website must remain accessible without requiring an account.

### 3.2 Administration and Content Management

The administration area provides authorized personnel with tools to manage the website and its content.

Planned capabilities include:

- User and account administration.
- Role and permission management.
- Pages and navigation management.
- News and publication management.
- Media and document management.
- English and French content management.
- Editorial review and approval workflows.
- Publishing schedules.
- Content revision history.
- Audit and activity records.
- Application configuration.

Administrative access must be authenticated and permission-controlled.

Public registration must not be enabled by default. Administrative accounts should be provisioned through controlled invitations or authorized account creation.

### 3.3 Institutional Stakeholder Workspace

The stakeholder workspace is a planned extension for institutional collaboration.

Potential capabilities include:

- Stakeholder profiles and institutional affiliations.
- Governance and committee records.
- Meetings and event coordination.
- Invitations and attendance.
- Agendas, minutes and decisions.
- Tasks, assignments and follow-up actions.
- Project and milestone tracking.
- Controlled document sharing.
- Notifications and reminders.
- Institutional reporting.

This workspace must be separated from public content management.

Access must depend on assigned permissions, institutional relationships and resource-level authorization where necessary.

## 4. High-Level Architecture

```text
Visitors and Authorized Users
             |
             v
       Laravel Application
             |
   +---------+----------+
   |         |          |
   v         v          v
 Public   Administration Stakeholder
 Website  and CMS        Workspace
   |         |          |
   +---------+----------+
             |
     Shared Application
       Infrastructure
             |
   +---------+----------+
   |         |          |
   v         v          v
 Database  File Storage Notifications
             |
             v
       External Services
```

The diagram represents the intended architecture. Not all components have been implemented.

## 5. Technology Responsibilities
LayerTechnologyResponsibility
Application backendLaravel 13Routing, business logic, validation and services
Interactive interfacesLivewire 4Server-driven interactive application components
UI component libraryLivewire FluxReusable interface components
StylingTailwind CSS 4Responsive visual system
JavaScript behaviourAlpine.jsLightweight client-side interactions
DatabasePostgreSQL 18Persistent relational data
Asset pipelineVite PlusFrontend asset development and compilation
Local environmentLaragonLocal Windows development environment

The application uses server-rendered interfaces. A separate frontend application is not required for the initial public website.

## 6. Modular Organization
As the application grows, domain functionality should be organized into clearly defined modules.

Proposed domains include:
- Identity and Access Management.
- Public Website and CMS.
- Media and Document Management.
- Localization and Translation.
- Institutional Governance.
- Stakeholder Management.
- Meetings and Engagements.
- Tasks and Workflow Management.
- Projects and Deliverables.
- Monitoring and Evaluation.
- Notifications and Communications.
- Audit and Compliance.
These are architectural domains, not a claim that all corresponding modules currently exist.

Each module should own its business rules and expose well-defined interfaces to other modules.

Shared infrastructure should be reused instead of duplicated.

## 7. Identity, Roles and Permissions
The system must distinguish between:
- User identity: who can authenticate.
- Institutional affiliation: which organization a person represents.
- Governance appointment: the person's officially recognized institutional position.
- System role: the permissions assigned within the application.
- Resource access: what a person can access or perform on a specific resource.
A governance appointment must not automatically grant unrestricted administrative privileges.

Access control should support least privilege, separation of duties and auditable authorization decisions.

### 7.1 Application Identifier Strategy

The platform uses UUID version 7 (UUIDv7) as its standard identifier
for application entities.

This convention applies across application modules, including identity,
content management, institutional governance, stakeholder management,
meetings, projects, and monitoring and evaluation.

Implementation conventions:

- Application entity primary keys use PostgreSQL `uuid` columns.
- Laravel's `HasUuids` trait generates UUIDv7 identifiers.
- Foreign keys referencing application entities use UUID columns.
- Many-to-many relationships use UUID-compatible pivot keys.
- Polymorphic relationships must support UUID identifiers.
- Third-party package migrations must be reviewed and adapted before
  execution to prevent incompatible numeric identifiers or foreign keys.
- Public-facing resources use localized slugs where appropriate;
  internal UUIDs remain database identifiers.
- Framework-managed infrastructure tables are evaluated individually.
  Their technical identifiers are not automatically converted merely
  to enforce the application entity convention.

The authentication implementation establishes the initial reference
for this standard:

- `users.id` uses UUIDv7.
- `passkeys.id` and `passkeys.user_id` use UUID-compatible columns.
- `sessions.user_id` supports UUID references.
- The application uses an extended Laravel Passkeys model to preserve
  package functionality while supporting UUIDv7 identifiers.

PostgreSQL is used for integration testing because the migration and
schema constraints rely on PostgreSQL-specific behavior.

All new application entities must follow this identifier strategy.
Exceptions require explicit architectural justification.

## 8. Localization Architecture
The public website initially supports:
- English (en).
- French (fr).
The intended URL structure uses language prefixes.

Examples:
- /en
- /fr
- /en/about
- /fr/a-propos
Localization has two distinct dimensions:
Interface localization
Fixed interface text is managed through Laravel translation files.

Examples include navigation labels, buttons, validation messages and interface headings.
Content localization
Dynamic content such as news, events, publications and pages must support independently managed language versions.

Translation records must preserve their relationship to the original content.

Translation and publication states must be tracked independently.

The planned language-resolution strategy prioritizes:
1. An explicitly saved visitor preference.
2. Browser language preference.
3. Country-based defaults where appropriate.
4. The configured fallback language.
Visitors must always be able to switch languages manually.

The custom SetLocale middleware has been created. Complete localized routing and language resolution remain under development.

## 9. Content Publishing and Governance
Public content must follow controlled editorial workflows.

The intended workflow is:

Draft → In Review → Approved → Scheduled or Published → Archived

The workflow must record relevant authorship, review and approval actions.

English and French versions should have independent translation states.

Official content should not be published as a complete bilingual item until both language versions have been approved, unless an authorized exception is documented.

The exact approval authorities and exception policies require institutional confirmation.

## 10. Shared Services
The platform should provide reusable shared services.

Potential shared services include:
- Authentication and authorization.
- Localization.
- Media and file storage.
- Search.
- Notifications.
- Audit logging.
- Activity tracking.
- Document access control.
- Background processing.
- Reporting.
Modules should use these shared capabilities rather than independently implementing duplicate solutions.

## 11. Notifications and External Integrations
The planned notification infrastructure may support:
- In-app notifications.
- Email.
- SMS.
- WhatsApp Business Platform or an authorized provider.
- Calendar invitations and integrations.
Notifications must respect user preferences, consent requirements, confidentiality and institutional communication policies.

External integrations must be isolated behind service interfaces, with appropriate error handling, logging and retry mechanisms.

These capabilities are planned and have not yet been implemented.

## 12. Data and Document Security
The application must implement:
- Authentication for protected areas.
- Role- and permission-based authorization.
- Secure password handling.
- Appropriate session management.
- Protection against unauthorized document access.
- Input validation and output escaping.
- Audit trails for sensitive operations.
- Secure storage of credentials and configuration secrets.
- Backup and recovery procedures.
- Appropriate access controls for confidential institutional information.
Sensitive documents must not be exposed through predictable public URLs.

## 13. Deployment Architecture
The target hosting environment is institutional in-house hosting.

The application should be deployable without requiring Docker.

Deployment planning must cover:
- Supported PHP runtime and extensions.
- PostgreSQL connectivity.
- Web server configuration.
- Application environment variables.
- Compiled frontend assets.
- File permissions.
- Queue workers where required.
- Scheduled tasks where required.
- HTTPS and security configuration.
- Database and file backups.
- Logging and monitoring.
Final production infrastructure specifications remain subject to confirmation.

## 14. Architectural Constraints
The following principles guide implementation:
1. Prefer a modular monolith over premature microservices.
2. Keep public access separate from authenticated administration.
3. Keep governance positions separate from system permissions.
4. Support English and French across public-facing functionality.
5. Treat translations as independently managed content.
6. Reuse common services across modules.
7. Protect confidential institutional records.
8. Maintain traceability for important administrative actions.
9. Do not invent institutional information or publish unverified data.
10. Document significant design decisions and implementation changes.

## 15. Implementation Status
CapabilityStatus
Laravel applicationInstalled and running locally
PostgreSQL connectionVerified
Initial database migrationsCompleted
Livewire starter kitInstalled
Custom locale middlewareCreated
Language-prefixed public routesIn development
Automatic language resolutionPlanned
Public websiteNot yet implemented
CMSPlanned
Stakeholder workspacePlanned
Meetings and engagementsPlanned
Tasks and project managementPlanned
Shared notificationsPlanned
Production deploymentPending infrastructure confirmation

## 16. Document Maintenance
Update this document whenever a significant architectural decision changes.

Implementation status must reflect verified functionality rather than intended functionality.

Record major architectural decisions in docs/decisions/architecture-decisions.md.
