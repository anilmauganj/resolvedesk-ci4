# Software Requirements Specification (SRS)

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Document Property       | Details                        |
| ----------------------- | ------------------------------ |
| Project Name            | ResolveDesk                    |
| Document Version        | 1.0                            |
| Document Status         | Draft                          |
| Created On              | 13 December 2026               |
| Application Type        | Multi-Tenant Web Application   |
| Architecture            | Modular Monolith               |
| Development Methodology | Iterative Development with TDD |
| Repository              | anilmauganj/resolvedesk-ci4    |
| License                 | MIT                            |

---

## 1. Introduction

### 1.1 Purpose

This document defines the functional requirements, non-functional requirements, business rules, security requirements, constraints and acceptance criteria for ResolveDesk.

It serves as the primary reference for system architecture, database design, software development, automated testing and future enhancements.

### 1.2 Product Overview

ResolveDesk is a multi-tenant helpdesk and ticket management system designed to help organizations centralize, assign, track and resolve customer and employee support requests.

The platform shall support multiple independent organizations while maintaining strict isolation between their users, tickets, configurations and business data.

### 1.3 Business Objectives

- Centralize support requests.
- Improve accountability and transparency.
- Reduce ticket resolution delays.
- Enable structured ticket assignment.
- Monitor service-level agreements.
- Improve support team productivity.
- Maintain a complete history of important activities.
- Provide actionable management reports.
- Enable secure access for multiple organizations.

### 1.4 Intended Audience

- Software developers
- System architects
- Quality assurance engineers
- Organization administrators
- Support managers
- Support agents
- Project maintainers

---

## 2. Project Scope

### 2.1 In Scope

- User authentication and identity management
- Multi-tenant organization management
- Organization memberships
- Dynamic role-based access control
- Department management
- Ticket category management
- Ticket creation and tracking
- Ticket assignment and reassignment
- Ticket lifecycle management
- Comments and internal notes
- Secure file attachments
- SLA management
- Notifications
- Audit logging
- Dashboard and reporting
- REST API integration
- Automated testing
- Production deployment

### 2.2 Out of Scope for Version 1.0

- Native mobile applications
- AI-powered automatic ticket resolution
- WhatsApp integration
- Live customer chat
- Subscription billing and payment gateways
- Microservices architecture
- Advanced workflow designer
- Third-party marketplace
- Separate database for every organization

These features may be considered in future releases.

---

## 3. System Users

### 3.1 Platform Super Admin

Responsible for platform-level administration.

Responsibilities:

- Manage organizations.
- Activate or suspend organizations.
- Manage platform administrators.
- Monitor platform-level health and statistics.
- Review platform-level audit information.

Access to organization-specific business data shall require explicit authorization and audit logging.

### 3.2 Organization Admin

Responsible for administration within an organization.

Responsibilities:

- Manage organization settings.
- Invite and manage members.
- Create roles and assign permissions.
- Manage departments and categories.
- Configure SLA policies.
- Access organization-level reports.

### 3.3 Support Manager

Responsible for managing support operations.

Responsibilities:

- Monitor department tickets.
- Assign and reassign tickets.
- Monitor SLA compliance.
- Review ticket resolution.
- Monitor agent performance.

### 3.4 Support Agent

Responsible for resolving support requests.

Responsibilities:

- View authorized tickets.
- Accept assigned work.
- Update ticket status.
- Add public replies and internal notes.
- Upload supporting attachments.
- Submit ticket resolutions.

### 3.5 Customer / Employee

Responsible for submitting and tracking support requests.

Responsibilities:

- Create tickets.
- View authorized personal tickets.
- Add public replies.
- Upload supporting attachments.
- Review ticket resolutions.
- Reopen eligible tickets.

---

## 4. Functional Requirements

Priority classification:

- P0 — Mandatory core requirement
- P1 — Important operational requirement
- P2 — Enhancement requirement

### 4.1 Authentication and Identity Management

| ID          | Requirement                                                                             | Priority |
| ----------- | --------------------------------------------------------------------------------------- | -------- |
| FR-AUTH-001 | Users shall authenticate using valid credentials.                                       | P0       |
| FR-AUTH-002 | Users shall securely log out of the application.                                        | P0       |
| FR-AUTH-003 | Users shall be able to reset forgotten passwords securely.                              | P0       |
| FR-AUTH-004 | The system shall prevent unauthorized access to protected resources.                    | P0       |
| FR-AUTH-005 | Inactive users shall not be permitted to authenticate or continue protected operations. | P0       |
| FR-AUTH-006 | The system shall support secure session management.                                     | P0       |
| FR-AUTH-007 | Authentication endpoints shall implement rate limiting.                                 | P0       |
| FR-AUTH-008 | Users shall manage their permitted profile information.                                 | P1       |
| FR-AUTH-009 | The system shall support revocable API access tokens.                                   | P1       |

### 4.2 Organization and Multi-Tenancy

| ID         | Requirement                                                         | Priority |
| ---------- | ------------------------------------------------------------------- | -------- |
| FR-ORG-001 | Platform administrators shall create organizations.                 | P0       |
| FR-ORG-002 | Each organization shall have a unique identifier and slug.          | P0       |
| FR-ORG-003 | A user may belong to multiple organizations.                        | P0       |
| FR-ORG-004 | Users shall switch between their authorized organizations.          | P0       |
| FR-ORG-005 | Organization-specific data shall remain isolated.                   | P0       |
| FR-ORG-006 | Organization administrators shall manage member invitations.        | P0       |
| FR-ORG-007 | Organizations shall maintain independent settings.                  | P1       |
| FR-ORG-008 | Suspended organizations shall be restricted from normal operations. | P0       |

### 4.3 Role-Based Access Control

| ID          | Requirement                                                           | Priority |
| ----------- | --------------------------------------------------------------------- | -------- |
| FR-RBAC-001 | The system shall provide predefined roles.                            | P0       |
| FR-RBAC-002 | Organization administrators shall create custom roles.                | P0       |
| FR-RBAC-003 | Roles shall contain configurable permissions.                         | P0       |
| FR-RBAC-004 | Members may receive multiple authorized roles within an organization. | P0       |
| FR-RBAC-005 | All protected operations shall enforce backend authorization.         | P0       |
| FR-RBAC-006 | Permissions shall be scoped to the active organization.               | P0       |
| FR-RBAC-007 | Important permission changes shall be audited.                        | P1       |

### 4.4 Department and Category Management

| ID          | Requirement                                                 | Priority |
| ----------- | ----------------------------------------------------------- | -------- |
| FR-DEPT-001 | Administrators shall create and manage departments.         | P0       |
| FR-DEPT-002 | Authorized users shall assign members to departments.       | P0       |
| FR-DEPT-003 | Managers shall monitor authorized department tickets.       | P0       |
| FR-DEPT-004 | Administrators shall activate or deactivate departments.    | P1       |
| FR-CAT-001  | Organizations shall manage ticket categories.               | P0       |
| FR-CAT-002  | Ticket categories may be associated with departments.       | P1       |
| FR-CAT-003  | Inactive categories shall not be available for new tickets. | P1       |

### 4.5 Ticket Management

| ID         | Requirement                                                                                                       | Priority |
| ---------- | ----------------------------------------------------------------------------------------------------------------- | -------- |
| FR-TKT-001 | Authorized users shall create support tickets.                                                                    | P0       |
| FR-TKT-002 | Each ticket shall have a unique organization-scoped ticket number.                                                | P0       |
| FR-TKT-003 | Tickets shall contain a subject, description, category and priority.                                              | P0       |
| FR-TKT-004 | Tickets shall record their requester and creation timestamp.                                                      | P0       |
| FR-TKT-005 | Authorized users shall view ticket details.                                                                       | P0       |
| FR-TKT-006 | Ticket lists shall support pagination, search and filtering.                                                      | P0       |
| FR-TKT-007 | Authorized users shall update permitted ticket information.                                                       | P0       |
| FR-TKT-008 | Ticket modifications shall prevent conflicting concurrent updates.                                                | P0       |
| FR-TKT-009 | Duplicate ticket creation caused by repeated API requests shall be prevented when an idempotency key is supplied. | P1       |
| FR-TKT-010 | Historical ticket records shall be preserved.                                                                     | P0       |

### 4.6 Ticket Assignment

| ID         | Requirement                                                          | Priority |
| ---------- | -------------------------------------------------------------------- | -------- |
| FR-ASG-001 | Authorized managers shall assign tickets to eligible agents.         | P0       |
| FR-ASG-002 | Authorized users shall reassign tickets.                             | P0       |
| FR-ASG-003 | Assigned agents shall belong to the same organization as the ticket. | P0       |
| FR-ASG-004 | Assignment and reassignment history shall be recorded.               | P0       |
| FR-ASG-005 | Assigned agents shall receive notifications.                         | P1       |

### 4.7 Ticket Workflow

| ID        | Requirement                                                              | Priority |
| --------- | ------------------------------------------------------------------------ | -------- |
| FR-WF-001 | Tickets shall follow a controlled status lifecycle.                      | P0       |
| FR-WF-002 | Invalid status transitions shall be rejected.                            | P0       |
| FR-WF-003 | Every status transition shall record the responsible user and timestamp. | P0       |
| FR-WF-004 | Resolution shall require a resolution summary.                           | P0       |
| FR-WF-005 | Authorized users shall close resolved tickets.                           | P0       |
| FR-WF-006 | Authorized users shall reopen eligible tickets with a reason.            | P1       |
| FR-WF-007 | Ticket status and history updates shall be transactional.                | P0       |

### 4.8 Comments and Attachments

| ID         | Requirement                                                | Priority |
| ---------- | ---------------------------------------------------------- | -------- |
| FR-CMT-001 | Authorized users shall add public ticket replies.          | P0       |
| FR-CMT-002 | Authorized support staff shall add internal notes.         | P0       |
| FR-CMT-003 | Customers shall not access internal notes.                 | P0       |
| FR-ATT-001 | Authorized users shall upload supporting attachments.      | P1       |
| FR-ATT-002 | Attachments shall enforce file type and size restrictions. | P0       |
| FR-ATT-003 | Attachments shall require authorization before download.   | P0       |
| FR-ATT-004 | Attachments shall be stored outside the public web root.   | P0       |

### 4.9 Service-Level Agreement Management

| ID         | Requirement                                              | Priority |
| ---------- | -------------------------------------------------------- | -------- |
| FR-SLA-001 | Organizations shall configure SLA policies.              | P1       |
| FR-SLA-002 | SLA policies shall define first-response deadlines.      | P1       |
| FR-SLA-003 | SLA policies shall define resolution deadlines.          | P1       |
| FR-SLA-004 | SLA deadlines may depend on ticket priority.             | P1       |
| FR-SLA-005 | The system shall detect SLA breaches.                    | P1       |
| FR-SLA-006 | Authorized users shall receive SLA breach notifications. | P1       |
| FR-SLA-007 | Historical SLA results shall remain traceable.           | P1       |

### 4.10 Notifications

| ID         | Requirement                                                                 | Priority |
| ---------- | --------------------------------------------------------------------------- | -------- |
| FR-NOT-001 | Users shall receive ticket assignment notifications.                        | P1       |
| FR-NOT-002 | Users shall receive relevant ticket status notifications.                   | P1       |
| FR-NOT-003 | Users shall receive authorized ticket reply notifications.                  | P1       |
| FR-NOT-004 | The system shall provide in-application notifications.                      | P1       |
| FR-NOT-005 | The system shall support email notifications.                               | P1       |
| FR-NOT-006 | Failed background notification deliveries shall support controlled retries. | P1       |

### 4.11 Audit Logging

| ID         | Requirement                                                                    | Priority |
| ---------- | ------------------------------------------------------------------------------ | -------- |
| FR-AUD-001 | Important business and security operations shall be audited.                   | P0       |
| FR-AUD-002 | Audit records shall contain actor, action, entity and timestamp information.   | P0       |
| FR-AUD-003 | Ordinary application users shall not modify audit records.                     | P0       |
| FR-AUD-004 | Authorized administrators shall search and filter audit logs.                  | P1       |
| FR-AUD-005 | Audit logs shall not contain passwords, tokens or sensitive credential values. | P0       |

### 4.12 Dashboard and Reporting

| ID         | Requirement                                              | Priority |
| ---------- | -------------------------------------------------------- | -------- |
| FR-RPT-001 | Dashboards shall display ticket counts by status.        | P1       |
| FR-RPT-002 | Managers shall monitor agent workload.                   | P1       |
| FR-RPT-003 | Organizations shall monitor SLA compliance.              | P1       |
| FR-RPT-004 | Reports shall support date and department filters.       | P1       |
| FR-RPT-005 | Reports shall enforce organization and permission scope. | P0       |
| FR-RPT-006 | Authorized users shall export permitted reports.         | P2       |

### 4.13 REST API

| ID         | Requirement                                                   | Priority |
| ---------- | ------------------------------------------------------------- | -------- |
| FR-API-001 | The system shall provide versioned REST APIs.                 | P1       |
| FR-API-002 | Protected API endpoints shall require authentication.         | P0       |
| FR-API-003 | API endpoints shall enforce organization-level authorization. | P0       |
| FR-API-004 | APIs shall use consistent response and error formats.         | P1       |
| FR-API-005 | List APIs shall support pagination and validated filtering.   | P1       |
| FR-API-006 | Publicly supported APIs shall be documented using OpenAPI.    | P1       |

---

## 5. Business Rules

### BR-001 — Organization Isolation

Every organization-owned business record shall belong to exactly one organization.

Users shall not access another organization's records without authorized membership or explicitly granted platform-level access.

### BR-002 — User Membership

A user may participate in multiple organizations, but each organization membership shall be unique.

Membership status and assigned roles shall determine organization-specific access.

### BR-003 — Default Access Denial

Access shall be denied unless explicitly permitted.

Frontend menu visibility shall not replace backend permission validation.

### BR-004 — Ticket Number Generation

Ticket numbers shall be generated by the server.

Proposed format:

`TKT-2026-000001`

Ticket numbering shall be unique within an organization and calendar year.

Concurrent ticket creation shall not generate duplicate ticket numbers.

### BR-005 — Ticket Priority

Supported priorities:

- LOW
- MEDIUM
- HIGH
- URGENT

The default priority shall be MEDIUM.

### BR-006 — Ticket Status

Supported statuses:

- OPEN
- ASSIGNED
- IN_PROGRESS
- ON_HOLD
- RESOLVED
- CLOSED
- REOPENED

A newly created ticket shall have the OPEN status.

### BR-007 — Allowed Status Transitions

| Current Status | Allowed Next Status |
| -------------- | ------------------- |
| OPEN           | ASSIGNED            |
| ASSIGNED       | IN_PROGRESS         |
| IN_PROGRESS    | ON_HOLD, RESOLVED   |
| ON_HOLD        | IN_PROGRESS         |
| RESOLVED       | CLOSED, REOPENED    |
| CLOSED         | REOPENED            |
| REOPENED       | IN_PROGRESS         |

Every transition shall require appropriate authorization.

Reopening a closed ticket shall be subject to organization policy.

### BR-008 — Ticket Assignment

A ticket may have one active assigned agent at a time.

Reassignment shall preserve previous assignment history.

### BR-009 — Ticket Resolution

A resolution summary shall be mandatory before marking a ticket as RESOLVED.

### BR-010 — Internal Notes

Internal notes shall be visible only to authorized organization support members.

Customers shall never receive internal notes through API responses, exports or notifications.

### BR-011 — Historical Data

Tickets, assignment history and status history shall not be permanently deleted through ordinary operational actions.

### BR-012 — Transactional Consistency

Ticket creation, required history records, audit events and pending notification events shall be persisted atomically where applicable.

A failed operation shall not leave inconsistent partial records.

### BR-013 — Concurrent Updates

The system shall detect conflicting ticket modifications and reject stale updates instead of silently overwriting newer information.

### BR-014 — SLA Time Calculation

Initial SLA calculations shall use elapsed calendar time.

Business hours, holidays and pause rules shall be separately specified before implementation.

### BR-015 — Date and Time

Database timestamps shall use UTC.

Dates and times shall be displayed according to the authorized organization's configured timezone.

---

## 6. Non-Functional Requirements

The following numerical targets are proposed initial acceptance targets and require validation through performance testing.

| ID      | Category        | Requirement                                                                                                        |
| ------- | --------------- | ------------------------------------------------------------------------------------------------------------------ |
| NFR-001 | Security        | Enforce strict tenant isolation.                                                                                   |
| NFR-002 | Security        | Authenticate and authorize all protected operations.                                                               |
| NFR-003 | Security        | Protect against SQL injection, XSS and CSRF.                                                                       |
| NFR-004 | Security        | Require HTTPS in production.                                                                                       |
| NFR-005 | Performance     | Standard ticket list requests should achieve a p95 response time below 500 ms under the agreed test workload.      |
| NFR-006 | Performance     | Standard ticket creation requests should achieve a p95 response time below 1 second, excluding attachment uploads. |
| NFR-007 | Scalability     | Initial design target of 100 organizations and 100,000 total tickets.                                              |
| NFR-008 | Scalability     | Support an initial workload of 50 concurrent active users.                                                         |
| NFR-009 | Reliability     | Critical business operations shall use database transactions.                                                      |
| NFR-010 | Maintainability | Use modular architecture and separation of concerns.                                                               |
| NFR-011 | Code Quality    | PHPStan Level 5 or higher shall pass without reported errors within its configured scope.                          |
| NFR-012 | Code Quality    | PSR-12 checks shall pass within the configured formatting scope.                                                   |
| NFR-013 | Testability     | All automated tests shall pass before merging changes.                                                             |
| NFR-014 | Testability     | Critical business and security rules shall have positive and negative automated tests.                             |
| NFR-015 | Usability       | The application shall provide a responsive user interface.                                                         |
| NFR-016 | Accessibility   | Core interfaces should target WCAG 2.2 Level AA.                                                                   |
| NFR-017 | Auditability    | Important business and security events shall be traceable.                                                         |
| NFR-018 | Compatibility   | The initial verified runtime shall be PHP 8.4.                                                                     |
| NFR-019 | Deployment      | Local development shall support Docker Compose.                                                                    |
| NFR-020 | Deployment      | Production shall support compatible cPanel hosting.                                                                |
| NFR-021 | Recoverability  | Initial recovery targets shall be RPO of 24 hours and RTO of 4 hours.                                              |
| NFR-022 | Observability   | Application errors and background task failures shall be logged securely.                                          |

---

## 7. Security Requirements

### 7.1 Authentication Security

- Use established password hashing mechanisms.
- Never store plaintext passwords.
- Apply authentication rate limiting.
- Regenerate sessions after authentication.
- Support secure session invalidation.
- Use expiring, single-use password reset tokens.

### 7.2 Authorization Security

- Enforce authorization on the server.
- Validate organization membership.
- Prevent insecure direct object references.
- Prevent unauthorized privilege escalation.
- Apply least privilege and default-deny policies.

### 7.3 Database Security

- Use separate development and testing databases.
- Use dedicated database credentials.
- Validate testing database configuration.
- Use parameterized database queries.
- Restrict cross-organization data access.
- Apply appropriate database constraints.

### 7.4 File Security

- Validate file extensions, content types and file sizes.
- Generate secure storage filenames.
- Store private files outside the public web directory.
- Authenticate and authorize downloads.
- Prevent uploaded files from being executed as scripts.

### 7.5 Credential Security

- Store secrets in environment configuration.
- Exclude actual environment files from version control.
- Never expose secrets in API responses or logs.
- Use temporary credentials in CI environments.
- Restrict production credential access.

---

## 8. Technology Constraints

| Component               | Selected Technology               |
| ----------------------- | --------------------------------- |
| Backend Framework       | CodeIgniter 4                     |
| Programming Language    | PHP                               |
| Development Runtime     | PHP 8.4                           |
| Database                | MariaDB 11.4                      |
| Frontend                | Bootstrap 5 and JavaScript        |
| Authentication          | CodeIgniter Shield, planned       |
| Architecture            | Modular Monolith                  |
| Tenancy Model           | Shared database and shared schema |
| API Architecture        | REST                              |
| API Documentation       | OpenAPI                           |
| Automated Testing       | PHPUnit                           |
| Code Coverage           | Xdebug                            |
| Static Analysis         | PHPStan                           |
| Coding Standards        | PSR-12                            |
| Development Environment | Docker Compose                    |
| Version Control         | Git and GitHub                    |
| Continuous Integration  | GitHub Actions                    |
| Production Hosting      | Compatible cPanel hosting         |

PHP 8.2 compatibility remains unverified despite the current Composer minimum version requirement.

---

## 9. External Interfaces

### 9.1 User Interface

The application shall provide:

- Authentication pages
- Organization selection
- Role-based navigation
- Organization administration
- Ticket listing
- Ticket creation
- Ticket details
- Ticket assignment
- Notification center
- Dashboard and reports

### 9.2 API Interface

Proposed API base path:

`/api/v1/organizations/{slug}/`

Common HTTP status codes:

| Status | Purpose                                     |
| ------ | ------------------------------------------- |
| 200    | Successful request                          |
| 201    | Resource created                            |
| 204    | Successful request without response content |
| 401    | Authentication required                     |
| 403    | Permission denied                           |
| 404    | Resource not found or not visible           |
| 409    | Resource conflict or concurrent update      |
| 422    | Validation failure                          |
| 429    | Rate limit exceeded                         |
| 500    | Unexpected server error                     |

### 9.3 Email Interface

The system shall support configurable SMTP-based email delivery for password resets, organization invitations and ticket notifications.

---

## 10. Acceptance Criteria

| ID     | Related Requirement | Acceptance Criteria                                                                       |
| ------ | ------------------- | ----------------------------------------------------------------------------------------- |
| AC-001 | FR-AUTH-001         | Valid credentials authenticate successfully. Invalid credentials are rejected.            |
| AC-002 | FR-AUTH-005         | Inactive users cannot access protected operations.                                        |
| AC-003 | FR-ORG-005          | A member of Organization A cannot access Organization B records without authorization.    |
| AC-004 | FR-RBAC-005         | A user without the required permission receives an authorization failure.                 |
| AC-005 | FR-TKT-002          | Concurrent ticket creation does not produce duplicate organization-scoped ticket numbers. |
| AC-006 | FR-TKT-006          | Ticket lists return paginated and correctly filtered organization-scoped records.         |
| AC-007 | FR-ASG-003          | Assigning a ticket to a member of another organization is rejected.                       |
| AC-008 | FR-WF-002           | Invalid status transitions are rejected without modifying the ticket.                     |
| AC-009 | FR-WF-004           | A ticket cannot be resolved without a resolution summary.                                 |
| AC-010 | FR-CMT-003          | Customer responses never include internal notes.                                          |
| AC-011 | FR-ATT-003          | Unauthorized attachment downloads are rejected.                                           |
| AC-012 | FR-SLA-005          | An overdue eligible ticket is recorded as an SLA breach.                                  |
| AC-013 | FR-AUD-001          | Important operations create the required audit records.                                   |
| AC-014 | BR-012              | A failed transactional operation leaves no inconsistent partial records.                  |
| AC-015 | BR-013              | A stale ticket update is rejected without overwriting newer data.                         |
| AC-016 | NFR-011             | Configured PHPStan analysis completes successfully.                                       |
| AC-017 | NFR-012             | Configured coding standards checks complete successfully.                                 |
| AC-018 | NFR-013             | The automated quality gate passes locally and in CI.                                      |
| AC-019 | FR-API-003          | An API token cannot bypass tenant or resource authorization.                              |
| AC-020 | FR-RPT-005          | Reports contain only records within the user's authorized scope.                          |

---

## 11. Requirement Traceability

Every implemented requirement shall be traceable to:

1. Requirement identifier.
2. Associated business rules.
3. Database entities.
4. Application components.
5. API endpoints, where applicable.
6. Automated test cases.
7. Acceptance criteria.
8. Relevant Git commits.

Example:

| Requirement | Component                        | Planned Test                |
| ----------- | -------------------------------- | --------------------------- |
| FR-ORG-005  | Tenant Context and Authorization | TenantIsolationTest         |
| FR-RBAC-005 | Permission Service               | PermissionServiceTest       |
| FR-TKT-002  | Ticket Number Generator          | TicketNumberGeneratorTest   |
| FR-WF-002   | Ticket Workflow Service          | TicketWorkflowTest          |
| FR-CMT-003  | Ticket Comment Policy            | InternalNoteVisibilityTest  |
| FR-ATT-003  | Attachment Authorization Policy  | AttachmentAuthorizationTest |
| BR-012      | Ticket Transaction Service       | TicketTransactionTest       |

---

## 12. Assumptions and Dependencies

- Docker is available for local development.
- MariaDB supports transactional database operations.
- Production hosting supports the required PHP extensions.
- Production hosting provides scheduled task execution for background jobs.
- Organizations provide valid user and department information.
- Email delivery depends on a configured SMTP provider.
- Backup and recovery capabilities depend on the selected hosting environment.
- Business requirements may evolve through controlled revisions.

---

## 13. Outstanding Decisions

The following decisions require confirmation before the corresponding modules are implemented:

- Organization onboarding and approval process.
- Email verification requirements.
- Ticket reopening time limits.
- SLA business hours and holiday calendars.
- SLA pause conditions.
- Attachment size limits and allowed file types.
- Data retention and archival periods.
- Platform administrator support-access policy.
- Production PHP version and hosting capabilities.
- Performance test workload and infrastructure.

---

## 14. Development Status

### Completed Foundation

- Docker development infrastructure
- CodeIgniter framework configuration
- MariaDB development and testing databases
- Database Safety Guard
- Bidirectional database permission isolation
- PHPUnit automated testing
- Xdebug code coverage
- PHPStan static analysis
- PSR-12 coding standards
- Composer quality automation
- Environment templates
- Git version control
- GitHub repository setup
- Successful GitHub Actions CI execution

### Planned Business Modules

All functional business modules described in this document remain planned until their implementation and acceptance tests are completed.

---

## 15. Requirement Change Management

Every significant requirement change shall be recorded with:

- Requirement identifier
- Previous requirement
- Updated requirement
- Reason for change
- Impacted components
- Impacted test cases
- Document version

Major architectural decisions shall be maintained separately as Architectural Decision Records.

---

## 16. Revision History

| Version | Date             | Description                                                                                                    |
| ------- | ---------------- | -------------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial draft of functional requirements, non-functional requirements, business rules and acceptance criteria. |

**End of Document**
