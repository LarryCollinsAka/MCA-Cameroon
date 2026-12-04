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

## 3. Review and Change Management

When a decision changes:

1. Record the reason for the change.
2. Update the decision status.
3. Document the replacement decision.
4. Identify affected implementation and documentation.
5. Update related technical and user documentation.

---
