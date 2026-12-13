# High-Level Design (HLD)

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Document Property | Details                     |
| ----------------- | --------------------------- |
| Version           | 1.0                         |
| Status            | Draft                       |
| Date              | 13 December 2026            |
| Architecture      | Modular Monolith            |
| Reference         | requirements.md             |
| Repository        | anilmauganj/resolvedesk-ci4 |

---

## 1. Purpose

This document defines the high-level technical architecture of ResolveDesk.

It describes system components, application layers, module boundaries, multi-tenancy, authentication, authorization, database architecture, background processing, deployment and scalability strategies.

The design is derived from the Software Requirements Specification.

---

## 2. Architectural Objectives

- Maintain strict tenant isolation.
- Provide secure authentication and authorization.
- Separate business logic from presentation and persistence.
- Maintain transactional data consistency.
- Support automated testing.
- Enable independent development of business modules.
- Minimize infrastructure complexity.
- Support compatible cPanel production hosting.
- Enable future scalability without premature architectural complexity.

---

## 3. Architectural Style

### 3.1 Modular Monolith

ResolveDesk shall initially use a modular monolithic architecture.

All business modules shall operate within a single deployable application while maintaining clearly defined responsibilities and logical boundaries.

### 3.2 Reasons for Selection

- Simplified development and deployment.
- Lower infrastructure requirements.
- Easier database transaction management.
- Reduced operational complexity.
- Compatibility with shared hosting.
- Easier debugging and automated testing.
- Appropriate for the initial expected workload.

Microservices shall not be introduced unless measurable business or technical requirements justify them.

---

## 4. System Context

The application shall interact with the following actors and systems:

| Actor / System             | Responsibility                        |
| -------------------------- | ------------------------------------- |
| Platform Administrator     | Platform-level administration         |
| Organization Administrator | Organization administration           |
| Support Manager            | Ticket and support team management    |
| Support Agent              | Ticket resolution                     |
| Customer                   | Support request creation and tracking |
| SMTP Provider              | Email delivery                        |
| MariaDB                    | Persistent data storage               |
| Cron Scheduler             | Scheduled background processing       |
| GitHub Actions             | Continuous integration                |

---

## 5. Application Architecture

### 5.1 Presentation Layer

Responsibilities:

- Render responsive web interfaces.
- Display authorized application data.
- Collect and submit user inputs.
- Provide client-side usability validations.
- Display validation and operation results.

Technologies:

- CodeIgniter Views
- Bootstrap 5
- JavaScript
- HTML and CSS

Frontend authorization controls shall not replace backend security checks.

### 5.2 HTTP and Security Layer

Responsibilities:

- Request routing.
- Authentication.
- Tenant context resolution.
- Authorization.
- CSRF protection.
- Rate limiting.
- Request validation.
- Security headers.

CodeIgniter filters shall enforce applicable request-level security requirements.

### 5.3 Application Layer

Responsibilities:

- Process application use cases.
- Coordinate business services.
- Validate operation inputs.
- Establish transaction boundaries.
- Generate appropriate HTTP responses.

Controllers shall remain thin and delegate business operations to application services.

### 5.4 Business Layer

Responsibilities:

- Enforce domain business rules.
- Validate ticket status transitions.
- Manage ticket assignment.
- Calculate SLA deadlines.
- Enforce resource-level policies.
- Coordinate business operations.

Business rules shall not depend directly on HTML views or HTTP response objects.

### 5.5 Data Access Layer

Responsibilities:

- Database queries.
- Tenant-scoped data retrieval.
- Data persistence.
- Database transactions.
- Pagination and filtering.
- Concurrency handling.

CodeIgniter models shall provide standard persistence operations. Dedicated repositories may be introduced where complex queries or reusable persistence boundaries justify them.

### 5.6 Infrastructure Layer

Responsibilities:

- Email delivery.
- File storage.
- Application logging.
- Background task processing.
- Database connectivity.
- External integrations.

Infrastructure services shall be replaceable where practical.

---

## 6. Module Architecture

| Module        | Primary Responsibility                                         |
| ------------- | -------------------------------------------------------------- |
| Identity      | Authentication, profiles, sessions and API tokens              |
| Organization  | Organizations, memberships, invitations and settings           |
| Authorization | Roles, permissions and resource access policies                |
| Department    | Departments and department memberships                         |
| Ticket        | Ticket creation, categories, priorities and ticket information |
| Assignment    | Ticket assignment and reassignment                             |
| Workflow      | Ticket lifecycle and status history                            |
| Comment       | Public replies and internal notes                              |
| Attachment    | Secure file upload and download                                |
| SLA           | SLA policies, deadlines and breach detection                   |
| Notification  | In-application and email notifications                         |
| Audit         | Business and security activity records                         |
| Reporting     | Dashboards, operational reports and analytics                  |

### 6.1 Module Communication

Modules shall communicate through clearly defined service interfaces and application operations.

Examples:

- Ticket creation uses the current tenant context and authorization service.
- Ticket assignment validates organization membership and agent eligibility.
- Ticket workflow changes generate status history and audit records.
- Notification processing consumes committed outbox events.
- Reporting uses tenant-scoped queries.

Modules shall not bypass another module's business rules by directly modifying its records.

Circular dependencies shall be avoided.

---

## 7. Proposed Application Structure

```text
app/
├── Config/
├── Controllers/
│   ├── Web/
│   └── Api/
│       └── V1/
├── Modules/
│   ├── Identity/
│   ├── Organization/
│   ├── Authorization/
│   ├── Department/
│   ├── Ticket/
│   ├── SLA/
│   ├── Notification/
│   ├── Audit/
│   └── Reporting/
├── Filters/
├── Database/
│   ├── Migrations/
│   └── Seeds/
├── Views/
├── Commands/
└── Common.php
```

A module may contain services, models, repositories, DTOs, enums, validators and policies as required.

The proposed structure shall be introduced incrementally. Empty abstractions and unnecessary repository or service interfaces shall be avoided.

---

## 8. Multi-Tenant Architecture

### 8.1 Tenancy Model

ResolveDesk shall use a shared database and shared schema.

Organization-owned tables shall include an organization identifier.

Global identity records shall remain separate from organization membership records.

### 8.2 Tenant Context

Tenant context shall include:

- Authenticated user identifier.
- Active organization identifier.
- Organization membership identifier.
- Membership status.
- Organization status.
- Effective authorization permissions.

The tenant context shall be established by trusted server-side processing.

### 8.3 Tenant Resolution

For web requests, the active organization may be selected through the authenticated session.

For API requests, an organization slug may identify the requested tenant.

The application shall validate that the authenticated identity has an active and authorized membership in the requested organization.

A client-provided organization identifier shall never be accepted as proof of authorization.

### 8.4 Isolation Controls

- Tenant-scoped database queries.
- Tenant-aware resource authorization policies.
- Composite database constraints where applicable.
- Organization-scoped unique indexes.
- Tenant-aware cache keys.
- Tenant-scoped background processing.
- Authorized attachment access.
- Cross-tenant automated security tests.

Platform-level access to tenant business data shall require explicit permissions and audit logging.

---

## 9. Authentication Architecture

CodeIgniter Shield is the proposed authentication component.

### 9.1 Web Authentication

Web authentication shall use secure session-based authentication.

Proposed flow:

1. User submits credentials.
2. Authentication service validates credentials.
3. User account status is verified.
4. A secure authenticated session is established.
5. Available organization memberships are retrieved.
6. User selects an authorized organization.
7. Subsequent requests validate active membership and permissions.

### 9.2 API Authentication

External API access shall use revocable access tokens.

The initial design shall use opaque tokens rather than custom JWT authentication.

API tokens shall not bypass organization membership validation or resource authorization.

Token abilities, where applicable, shall further restrict access rather than grant additional tenant permissions.

### 9.3 Session Security

- Secure session regeneration.
- Session invalidation on logout.
- Appropriate session expiration.
- HttpOnly cookies.
- Secure cookies in production.
- CSRF protection for session-authenticated state-changing requests.

---

## 10. Authorization Architecture

Authorization shall combine:

- Platform-level permissions.
- Organization-level roles.
- Organization-level permissions.
- Resource-level access policies.

Effective organization permissions shall be resolved from the active membership's assigned roles.

Resource policies shall additionally validate ownership, department access, ticket assignment and operation-specific business rules.

Example permission identifiers:

```text
organization.manage
member.invite
role.manage
department.manage
ticket.create
ticket.view_own
ticket.view_assigned
ticket.view_department
ticket.view_all
ticket.assign
ticket.update
ticket.resolve
ticket.close
ticket.reopen
comment.create
comment.internal
attachment.download
sla.manage
audit.view
report.view
```

Permissions shall be denied by default.

Platform administrators shall not automatically receive unrestricted tenant access.

---

## 11. Request Processing Lifecycle

A protected application request shall follow the applicable sequence:

1. Apache receives the HTTP request.
2. CodeIgniter resolves the route.
3. Authentication is verified.
4. Tenant context is established.
5. Required permissions are evaluated.
6. Controller receives the validated request context.
7. Input validation is performed.
8. Application service executes the use case.
9. Resource-level authorization and business rules are evaluated.
10. Models or repositories perform database operations.
11. Required history, audit and outbox records are persisted.
12. The transaction is committed.
13. An appropriate response is returned.

Failed authorization or validation shall prevent unauthorized data modifications.

---

## 12. Database Architecture

### 12.1 Identity and Organization Entities

- Shield authentication tables
- organizations
- organization_settings
- organization_members
- organization_invitations
- roles
- permissions
- role_permissions
- member_roles
- departments
- department_members

### 12.2 Ticket Entities

- tickets
- ticket_categories
- ticket_counters
- ticket_assignments
- ticket_status_history
- ticket_comments
- ticket_attachments

### 12.3 Operational Entities

- sla_policies
- sla_breaches
- notifications
- outbox_events
- audit_logs
- idempotency_keys

### 12.4 Database Design Principles

- Referential integrity.
- Transactional storage.
- Appropriate normalization.
- Organization-scoped constraints.
- Optimized indexes.
- Explicit column types.
- UTC timestamps.
- Historical record preservation.
- Version-controlled database migrations.

Detailed columns, foreign keys, indexes and entity relationships shall be documented in database-design.md.

---

## 13. Ticket Processing Architecture

### 13.1 Ticket Creation

The ticket creation operation shall:

1. Validate authentication and tenant context.
2. Validate ticket creation permission.
3. Validate ticket inputs.
4. Validate organization-scoped category information.
5. Start a database transaction.
6. Generate a unique ticket number.
7. Create the ticket with OPEN status.
8. Create initial status history.
9. Record the required audit event.
10. Create pending notification events where applicable.
11. Commit the transaction.
12. Return the created ticket.

Any failure before commit shall roll back the required database changes.

### 13.2 Ticket Number Generation

Proposed format:

```text
TKT-2026-000001
```

Ticket numbers shall use organization-scoped yearly counters.

Concurrent generation shall use transactional locking and database uniqueness constraints.

The timezone governing calendar-year rollover shall be finalized in the detailed design.

### 13.3 Concurrent Ticket Updates

Optimistic locking shall be used for conflicting ticket updates.

A version field shall allow the application to identify stale modification attempts.

Conflicting updates shall return an appropriate conflict response without overwriting newer information.

### 13.4 Ticket Workflow

The workflow service shall enforce allowed transitions defined in the SRS.

Status changes shall record the previous status, new status, responsible actor, timestamp and applicable remarks.

---

## 14. Background Processing Architecture

### 14.1 Transactional Outbox

Operations requiring asynchronous processing shall create outbox events in the same database transaction as their business records.

An outbox event may contain:

- Event identifier.
- Organization identifier.
- Event type.
- Entity identifier.
- Required event payload.
- Processing status.
- Attempt count.
- Next retry timestamp.
- Creation timestamp.

### 14.2 Scheduled Processing

CodeIgniter Spark commands shall process scheduled work.

The initial production environment shall use compatible cron scheduling.

Responsibilities:

- Process pending notification events.
- Retry eligible failed events.
- Detect SLA breaches.
- Generate scheduled alerts.
- Perform approved maintenance operations.

### 14.3 Processing Reliability

Background processing shall support:

- Atomic event claiming.
- Concurrent execution protection.
- Bounded retries.
- Retry delays.
- Failed-event tracking.
- Idempotent processing where possible.

Notification delivery shall be designed for possible repeated processing. Exactly-once external email delivery shall not be assumed.

---

## 15. File Storage Architecture

Attachments shall be stored outside the public document root.

The database shall store attachment metadata, including:

- Organization identifier.
- Related ticket or comment.
- Original filename.
- Generated storage filename.
- File size.
- Validated content type.
- Uploaded-by identifier.
- Creation timestamp.

Downloads shall be processed through authorized application endpoints.

File storage and database metadata failures shall be handled using appropriate cleanup or reconciliation procedures.

---

## 16. API Architecture

The application shall provide versioned REST APIs.

Proposed base path:

```text
/api/v1/organizations/{slug}
```

Example endpoints:

```text
GET    /api/v1/organizations/{slug}/tickets
POST   /api/v1/organizations/{slug}/tickets
GET    /api/v1/organizations/{slug}/tickets/{id}
PATCH  /api/v1/organizations/{slug}/tickets/{id}
POST   /api/v1/organizations/{slug}/tickets/{id}/assign
POST   /api/v1/organizations/{slug}/tickets/{id}/transition
POST   /api/v1/organizations/{slug}/tickets/{id}/comments
```

API responsibilities:

- Authentication.
- Tenant validation.
- Resource authorization.
- Input validation.
- Pagination.
- Consistent error responses.
- Conflict handling.
- Idempotency for supported operations.

Detailed endpoint contracts shall be maintained in api-design.md.

---

## 17. Error Handling Architecture

The system shall provide centralized exception handling.

| Error Category               | HTTP Status |
| ---------------------------- | ----------- |
| Authentication failure       | 401         |
| Authorization failure        | 403         |
| Resource not found or hidden | 404         |
| Concurrent modification      | 409         |
| Validation failure           | 422         |
| Rate limit exceeded          | 429         |
| Unexpected server failure    | 500         |

Production responses shall not expose stack traces, database credentials, internal file paths or SQL statements.

Application logs shall include sufficient diagnostic information without exposing sensitive values.

---

## 18. Deployment Architecture

### 18.1 Local Development

Docker Compose services:

| Service    | Responsibility                  |
| ---------- | ------------------------------- |
| app        | PHP 8.4, Apache and CodeIgniter |
| db         | MariaDB 11.4                    |
| phpmyadmin | Local database administration   |

Local ports:

- Application: 8080
- phpMyAdmin: 8081
- MariaDB: 3308

Development and testing databases shall use separate credentials.

### 18.2 Continuous Integration

GitHub Actions shall create temporary isolated environments.

The CI workflow shall:

1. Checkout source code.
2. Generate temporary environment credentials.
3. Build Docker containers.
4. Install locked Composer dependencies.
5. Validate project configuration.
6. Execute coding standards checks.
7. Execute static analysis.
8. Execute automated tests.
9. Generate coverage reports.
10. Clean up temporary infrastructure.

### 18.3 Production

The proposed production architecture shall use compatible cPanel hosting.

Requirements:

- Supported PHP runtime and extensions.
- MariaDB or validated compatible database environment.
- HTTPS.
- Public directory configured as document root.
- Private environment configuration.
- Production-only Composer dependencies.
- Configured SMTP service.
- Scheduled cron execution.
- Secure file storage.
- Backup and recovery procedures.

Xdebug and local development administration tools shall not be deployed to production.

Production hosting capabilities remain subject to verification.

---

## 19. Scalability Strategy

Initial scalability shall be achieved through:

- Efficient database queries.
- Tenant-aware indexes.
- Server-side pagination.
- Background processing.
- Reduced unnecessary database requests.
- Controlled attachment sizes.
- Optimized reporting queries.
- Appropriate caching.

Future scalability options may include shared caching, dedicated queue workers, centralized file storage and horizontal application scaling.

Such changes shall be driven by measured operational requirements.

---

## 20. Testing Architecture

| Test Type         | Purpose                                            |
| ----------------- | -------------------------------------------------- |
| Unit Tests        | Validate isolated business rules                   |
| Integration Tests | Verify database and service interactions           |
| Feature Tests     | Verify complete HTTP operations                    |
| Security Tests    | Verify authentication and authorization boundaries |
| Concurrency Tests | Verify ticket numbering and conflicting updates    |
| Regression Tests  | Detect unintended changes                          |
| Performance Tests | Validate agreed performance targets                |

Testing shall use dedicated test database credentials.

The existing database safety guard shall be strengthened where necessary to prevent explicit development database connections during automated tests.

---

## 21. Quality Architecture

ResolveDesk uses the following engineering tools:

- PHPUnit
- Xdebug
- PHPStan
- PHP CS Fixer
- Composer quality scripts
- GitHub Actions

The combined quality command is:

```bash
docker compose --env-file .env.docker run --rm test composer quality
```

Changes shall pass the configured quality checks before merging.

Coverage measurements shall be used to identify testing gaps rather than as the sole measure of application correctness.

---

## 22. Architectural Risks

| Risk                                | Mitigation                                   |
| ----------------------------------- | -------------------------------------------- |
| Cross-tenant data leakage           | Tenant context, policies and isolation tests |
| Duplicate ticket numbers            | Transactional counters and unique indexes    |
| Concurrent modification             | Optimistic locking                           |
| Privilege escalation                | Scoped permissions and backend authorization |
| Notification processing failure     | Transactional outbox and bounded retries     |
| Cron execution overlap              | Atomic event claiming and locking            |
| Insecure file uploads               | Private storage and content validation       |
| Hosting restrictions                | Production capability verification           |
| Large reporting queries             | Pagination, indexes and query optimization   |
| Development and production mismatch | Version checks and deployment validation     |

---

## 23. Architectural Decision Records

Major architecture decisions shall be documented independently under docs/adr/.

Planned decisions:

- ADR-001: Modular monolith architecture.
- ADR-002: Shared database and shared-schema tenancy.
- ADR-003: CodeIgniter Shield authentication.
- ADR-004: Organization-scoped role-based authorization.
- ADR-005: Transactional ticket number generation.
- ADR-006: Transactional outbox pattern.
- ADR-007: Optimistic locking.
- ADR-008: Private attachment storage.

---

## 24. Outstanding Design Decisions

The following items require detailed design or validation:

- Database primary key strategy.
- Exact database column definitions.
- Organization onboarding workflow.
- Permission catalog and role templates.
- Authentication configuration.
- SLA calendars and pause rules.
- Ticket reopening policy.
- Notification retry limits.
- Attachment validation and storage limits.
- Production hosting capabilities.
- Performance test infrastructure.
- Backup and disaster recovery procedures.

---

## 25. Revision History

| Version | Date             | Description                                  |
| ------- | ---------------- | -------------------------------------------- |
| 1.0     | 13 December 2026 | Initial high-level system architecture draft |

**End of Document**
