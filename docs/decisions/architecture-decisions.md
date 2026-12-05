# MCA Cameroon — Architecture Decision Records

## 1. Purpose

This document records significant technical and architectural decisions made during the development of the MCA Cameroon platform.

Each decision includes its context, rationale, consequences and implementation status. Decisions should only be changed deliberately and with the reason documented.

## 2. Decision Status

- **Accepted:** The direction has been agreed upon.
- **Proposed:** Under consideration and not yet finalized.
- **Implemented:** The decision has been reflected in the application.
- **Superseded:** Replaced by a later decision.

## ADR-001: Laravel as the Backend Framework

**Status:** Accepted

**Decision:** Use Laravel 13 as the primary application framework.

**Context:** The project requires a maintainable institutional website, content management capabilities, authentication, administrative workflows and room for future platform modules.

**Rationale:**
- Provides an integrated application framework.
- Supports structured routing, middleware, validation and authorization.
- Offers a mature ecosystem for long-term maintenance.
- Supports server-rendered pages and interactive application features.

**Consequences:** Backend functionality will be developed within the Laravel application rather than distributed across separate backend services.

## ADR-002: Livewire for Interactive Interfaces

**Status:** Accepted

**Decision:** Use Livewire 4 with Laravel for interactive application interfaces.

**Rationale:**
- Keeps most application logic within the Laravel ecosystem.
- Reduces the need for a separate frontend application.
- Supports interactive administrative interfaces.
- Simplifies deployment and maintenance.

**Consequences:** Use Livewire for suitable interactive features. Alpine.js may support lightweight browser-side interactions where necessary.

## ADR-003: PostgreSQL as the Primary Database

**Status:** Accepted

**Decision:** Use PostgreSQL 18 as the primary relational database.

**Rationale:**
- Strong relational data integrity.
- Support for complex queries and reporting.
- Suitable for institutional records and structured workflows.
- Provides room for future analytical requirements.

**Consequences:** Application migrations, database relationships and queries should remain compatible with PostgreSQL.

## ADR-004: Modular Monolith Architecture

**Status:** Accepted

**Decision:** Build the platform as a modular monolith.

**Context:** The platform will eventually support multiple institutional capabilities, but the immediate delivery deadline and operational environment do not justify distributed services.

**Rationale:**
- Keeps deployment and maintenance manageable.
- Allows clear separation of business domains.
- Supports incremental development.
- Avoids premature microservice complexity.

**Consequences:** Organize application functionality into clear modules and domain boundaries while retaining one deployable Laravel application.

## ADR-005: In-house Hosting

**Status:** Accepted

**Decision:** The deployment target is an institution-controlled, in-house hosting environment.

**Rationale:**
- Aligns with the hosting requirement.
- Allows the institution to maintain operational control.
- Encourages attention to backups, security, monitoring and infrastructure documentation.

**Consequences:** Development must not depend on Docker or cloud-only services. Production deployment requirements must be documented separately.

## ADR-006: Separation of Public Website and Institutional Workspace

**Status:** Accepted

**Decision:** Distinguish three application areas:

1. Public institutional website.
2. Administrative and content-management interface.
3. Future private stakeholder workspace.

**Rationale:** Public information, editorial administration and internal institutional collaboration have different access, security and workflow requirements.

**Consequences:** Public pages must remain accessible without authentication. Administrative and stakeholder capabilities must use controlled access and appropriate permissions.

## ADR-007: Bilingual Application

**Status:** Accepted

**Decision:** Support English and French throughout the public website.

**URL convention:** Use language-prefixed public URLs, such as `/en` and `/fr`.

**Language selection priority:**
1. Explicit language selection or saved visitor preference.
2. Browser language preference.
3. Country as a secondary signal.
4. English as the fallback.

**Rationale:** Cameroon is bilingual, so country-based language selection alone is insufficient.

**Consequences:**
- Every public page must have an English and French interface.
- Dynamic content translations must be managed independently.
- Language switching should preserve the equivalent page where a translation exists.
- Explicit language selection must never be overridden by automatic detection.
- Country detection must rely on a trusted hosting header or a suitable geolocation mechanism.

**Implementation status:** Localization middleware has been created. Full routing and automatic language resolution remain pending.

## ADR-008: Controlled Account Provisioning

**Status:** Accepted

**Decision:** Do not provide unrestricted public account registration for institutional or administrative access.

**Rationale:** Access to institutional records and internal workflows must be controlled.

**Consequences:** Accounts should be created or invited through an authorized administrative process. Roles and permissions must be defined separately from official institutional appointments.

**Implementation status:** Authentication infrastructure exists. Registration restrictions and the complete authorization model remain to be implemented and verified.

## ADR-009: Verified Institutional Information

**Status:** Accepted

**Decision:** Do not publish invented institutional information, programme activities, budgets, procurement notices, appointments, indicators or project status.

**Rationale:** The website represents a public institution and must maintain factual accuracy and institutional credibility.

**Consequences:**
- Use approved institutional records and legal documents.
- Mark unconfirmed information for review.
- Keep modules inactive or clearly unavailable until their applicability and content are confirmed.
- Require appropriate editorial approval before publication.

## ADR-010: Incremental Delivery

**Status:** Accepted

**Decision:** Deliver the platform in manageable increments, prioritizing a functional public website and secure administrative foundation.

**Rationale:** The initial presentation deadline requires a working product without compromising the long-term architecture.

**Consequences:** Future modules should be anticipated through sound boundaries and reusable foundations, but should not delay the immediate website delivery.

## ADR-011: UUIDv7 as the Application Identifier Standard

**Status:** Accepted

**Decision:** Use UUID version 7 (UUIDv7) as the standard primary-key identifier for application entities throughout the platform.

All corresponding foreign keys, relationship tables and polymorphic references must support UUID identifiers.

**Context:**

The platform will contain multiple interconnected domains, including identity and access management, content management, institutional governance, stakeholder management, meetings, projects and monitoring and evaluation.

A consistent identifier strategy is required before these domains introduce substantial data relationships.

**Rationale:**

- Provides a consistent identifier strategy across application modules.
- Supports time-ordered identifiers.
- Avoids dependence on sequential integer identifiers for application entities.
- Facilitates integration between modules and external systems.
- Establishes a predictable convention for third-party package integration.

**Implementation conventions:**

1. Application entity primary keys use PostgreSQL `uuid` columns.
2. Application-generated identifiers use UUIDv7.
3. Foreign keys referencing application entities use UUID columns.
4. Many-to-many pivot tables use UUID foreign keys.
5. Polymorphic relationships must support UUID identifiers.
6. Eloquent models use Laravel's `HasUuids` trait where appropriate.
7. Package migrations must be reviewed and adapted before execution.
8. Public-facing resources should use localized slugs where appropriate rather than exposing internal database identifiers.
9. Framework-managed technical tables must be evaluated individually rather than automatically converting every internal identifier.

**Consequences:**

- New application migrations must follow this convention.
- Existing application tables must be reviewed before introducing new relationships.
- Third-party authentication, authorization and integration packages must be checked for UUID compatibility.
- Database tests must verify identifier types, relationships and constraints using PostgreSQL.
- Any exception must be explicitly documented and justified.

**Implementation status:**

The User and Passkey models have been configured for UUIDv7 identifiers. The authentication schema conversion has been successfully tested against PostgreSQL.

The development database conversion remains pending.

The project-wide UUID convention is accepted, but implementation across all future application entities remains ongoing.

## ADR-012: CMS-fed Public Website with Per-language Publication

**Status:** Proposed (pending review)

**Decision:** The public website renders only content stored in CMS tables. Each language version of a page, post, block or menu item has its own publication status, and only published versions are shown. There is no fallback to another language. Languages are database records.

**Rationale:** Meets the blueprint rules on database-driven translations (section 16.1), institutional accuracy (section 2.2) and CMS-managed menus (section 16.3).

**Consequences:** Editors need an administrative interface before content can be managed without tinker or seeders. Migrations remain subject to the implementation gate in blueprint section 29.

## 3. Review and Change Management

When a decision changes:

1. Record the reason for the change.
2. Update the decision status.
3. Document the replacement decision.
4. Identify affected implementation and documentation.
5. Update related technical and user documentation.

---
