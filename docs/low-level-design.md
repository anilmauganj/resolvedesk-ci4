# Low-Level Design (LLD)

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property                | Details                               |
| ----------------------- | ------------------------------------- |
| Document Version        | 1.0                                   |
| Status                  | Draft                                 |
| Date                    | 13 December 2026                      |
| Architecture            | Modular Monolith                      |
| Backend                 | CodeIgniter 4                         |
| Language                | PHP                                   |
| Database                | MariaDB                               |
| Development Methodology | Test-Driven Development               |
| References              | requirements.md, high-level-design.md |

---

## 1. Purpose

This document defines the proposed internal software design of ResolveDesk, including application components, class responsibilities, service contracts, validation, authorization, persistence, transaction handling, exception management and automated testing.

It translates the requirements and high-level architecture into implementation-oriented specifications.

All business components described in this document are proposed until implemented and verified.

---

## 2. Design Principles

The application shall follow:

- Single Responsibility Principle.
- Separation of Concerns.
- SOLID principles where applicable.
- Dependency Inversion.
- Explicit dependency management.
- Default-deny authorization.
- Fail-closed tenant isolation.
- Transactional consistency.
- Test-driven development.
- Avoidance of premature abstraction.

Controllers shall not contain complex business logic.

Business services shall not depend directly on HTTP request or response objects.

Interfaces and repositories shall be introduced when they provide meaningful abstraction, testability or persistence boundaries.

---

## 3. Application Directory Structure

```text
app/
├── Config/
│   ├── Routes.php
│   ├── Filters.php
│   ├── Services.php
│   ├── Database.php
│   └── Validation.php
├── Controllers/
│   ├── BaseController.php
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
├── Shared/
│   ├── Contracts/
│   ├── Exceptions/
│   ├── DTOs/
│   └── Database/
├── Filters/
├── Database/
│   ├── Migrations/
│   └── Seeds/
├── Commands/
├── Views/
└── Common.php
```

The structure shall be introduced incrementally as modules are implemented.

### 3.1 Example Module Structure

```text
Modules/Ticket/
├── DTOs/
│   ├── CreateTicketData.php
│   ├── UpdateTicketData.php
│   ├── AssignTicketData.php
│   └── TransitionTicketData.php
├── Enums/
│   ├── TicketStatus.php
│   └── TicketPriority.php
├── Models/
│   ├── TicketModel.php
│   ├── TicketCounterModel.php
│   └── TicketStatusHistoryModel.php
├── Policies/
│   └── TicketPolicy.php
├── Repositories/
│   └── TicketRepository.php
├── Services/
│   ├── TicketService.php
│   ├── TicketNumberService.php
│   ├── TicketAssignmentService.php
│   └── TicketWorkflowService.php
└── Validation/
    └── TicketRules.php
```

Assignment, workflow, comments and attachments may initially remain subcomponents of the Ticket module.

---

## 4. Component Responsibilities

| Component  | Responsibility                                         |
| ---------- | ------------------------------------------------------ |
| Route      | Maps an HTTP method and URL to a controller            |
| Filter     | Handles request-level authentication and authorization |
| Controller | Coordinates HTTP request and response handling         |
| Validator  | Validates external input                               |
| DTO        | Transfers validated data between components            |
| Service    | Executes application use cases and business operations |
| Policy     | Evaluates access to a specific resource                |
| Enum       | Defines supported domain values                        |
| Model      | Provides standard database persistence                 |
| Repository | Encapsulates reusable or complex database operations   |
| Command    | Executes scheduled or CLI operations                   |
| Exception  | Represents a defined application failure               |
| Test       | Verifies component behavior                            |

---

## 5. Dependency Management

Application services shall receive required dependencies through constructors where practical.

CodeIgniter's service configuration shall provide application-level dependency composition.

Example conceptual dependency structure:

```text
TicketController
    └── TicketService
        ├── TicketRepository
        ├── TicketNumberService
        ├── TicketPolicy
        ├── AuditService
        ├── OutboxService
        └── TransactionManager
```

Dependencies shall be replaceable in automated tests where necessary.

Services shall not instantiate unrelated business services repeatedly inside individual operations.

Shared service instances shall not retain mutable request-specific tenant information between requests.

---

## 6. Shared Application Components

### 6.1 TenantContext

Proposed namespace:

`App\Modules\Organization\DTOs`

Responsibilities:

- Represent the verified authenticated identity.
- Represent the active organization.
- Represent the active organization membership.
- Provide trusted context to tenant-scoped operations.

Proposed properties:

| Property         | Type   |
| ---------------- | ------ |
| userId           | int    |
| organizationId   | int    |
| membershipId     | int    |
| organizationSlug | string |

The initial primary key assumption is integer-based identifiers. The final strategy shall be confirmed in database-design.md.

TenantContext shall be immutable after creation.

It shall be constructed only after authentication, organization status and membership validation.

Client-submitted tenant identifiers shall not directly construct a trusted context.

### 6.2 PaginationData

Proposed properties:

- page
- perPage
- search
- sortBy
- sortDirection
- filters

Initial defaults:

- Page: 1
- Page size: 20
- Maximum page size: 100

Sort columns and filter fields shall be allowlisted.

### 6.3 TransactionManager

Responsibilities:

- Establish transaction boundaries.
- Execute transactional application operations.
- Verify transaction success.
- Commit successful operations.
- Roll back failed operations.
- Propagate appropriate application exceptions.

All repositories participating in a transaction shall use the same database connection.

CodeIgniter transaction status and exception behavior shall be explicitly handled. A failed database operation must not be treated as a successful transaction merely because no exception was thrown.

---

## 7. Identity Module

### 7.1 Planned Authentication Component

CodeIgniter Shield shall be evaluated and configured for identity management.

The application shall reuse established authentication mechanisms instead of implementing custom password hashing or token generation unnecessarily.

### 7.2 Proposed Components

| Component               | Responsibility                                       |
| ----------------------- | ---------------------------------------------------- |
| LoginController         | Processes login and logout requests                  |
| PasswordResetController | Handles password recovery                            |
| ProfileController       | Handles authorized profile changes                   |
| IdentityService         | Coordinates application-specific identity operations |
| AccountStatusPolicy     | Validates active account status                      |
| AuthenticationFilter    | Protects authenticated routes                        |

### 7.3 Login Flow

1. Validate login input.
2. Apply authentication rate limiting.
3. Authenticate using the configured identity provider.
4. Validate account status.
5. Establish an authenticated session.
6. Retrieve authorized organization memberships.
7. Redirect to organization selection or an authorized dashboard.

Login failures shall use generic responses that avoid unnecessary account enumeration.

### 7.4 Password Reset

Password reset operations shall use expiring and single-use reset credentials.

Password reset responses shall not unnecessarily disclose whether a particular email address is registered.

### 7.5 API Authentication

The initial API design shall use revocable opaque access tokens.

Token authentication shall be followed by account, tenant, membership and resource authorization checks.

API tokens shall not bypass business authorization.

---

## 8. Organization Module

### 8.1 Proposed Components

| Component                   | Responsibility                             |
| --------------------------- | ------------------------------------------ |
| OrganizationModel           | Organization persistence                   |
| OrganizationMemberModel     | Membership persistence                     |
| OrganizationInvitationModel | Invitation persistence                     |
| OrganizationService         | Organization lifecycle management          |
| MembershipService           | Membership management                      |
| InvitationService           | Invitation creation and acceptance         |
| TenantContextResolver       | Resolves verified tenant context           |
| TenantContextFilter         | Establishes context for protected requests |

### 8.2 Organization Status

Proposed values:

- ACTIVE
- SUSPENDED
- INACTIVE

### 8.3 Membership Status

Proposed values:

- ACTIVE
- INACTIVE
- SUSPENDED

Pending invitations shall be maintained separately from active memberships.

### 8.4 Service Operations

```text
OrganizationService
    create(actor, organizationData)
    update(actor, organizationId, organizationData)
    suspend(actor, organizationId)
    activate(actor, organizationId)

MembershipService
    addMember(context, userId)
    deactivateMember(context, membershipId)
    getActiveMembership(userId, organizationId)
    listMembers(context, filters)

TenantContextResolver
    resolve(userId, organizationSlug)
```

Every operation shall validate its required authorization.

Organization creation and other platform-level operations shall receive a verified platform actor context rather than a tenant context that does not yet exist.

### 8.5 Tenant Resolution Algorithm

1. Retrieve the authenticated user.
2. Validate account status.
3. Resolve the requested organization.
4. Validate organization status.
5. Locate the user's membership within that organization.
6. Validate membership status.
7. Construct trusted tenant context.
8. Reject unauthorized requests.

Tenant identifiers supplied through request bodies, query parameters or headers shall never establish authorization by themselves.

---

## 9. Authorization Module

### 9.1 Proposed Components

| Component           | Responsibility                    |
| ------------------- | --------------------------------- |
| RoleModel           | Organization role persistence     |
| PermissionModel     | Permission catalog                |
| RolePermissionModel | Role-permission mapping           |
| MemberRoleModel     | Membership-role mapping           |
| RoleService         | Organization role management      |
| PermissionService   | Effective permission resolution   |
| PermissionFilter    | Route-level permission validation |
| ResourcePolicy      | Resource-specific authorization   |

### 9.2 Effective Permission Algorithm

1. Validate active organization membership.
2. Retrieve membership roles.
3. Restrict roles to the current organization.
4. Retrieve role permissions.
5. Remove duplicate permission identifiers.
6. Evaluate the requested permission.
7. Apply applicable resource-level restrictions.
8. Deny access when authorization cannot be established.

Multiple organization roles shall provide the union of their authorized permissions.

Explicit permission-denial overrides are not included in the initial design.

### 9.3 Privilege Escalation Prevention

Users shall not assign permissions beyond their permitted delegation authority.

Organization administrators shall not assign platform-level permissions through organization role management.

Changes to sensitive roles and permissions shall be audited.

### 9.4 Authorization Service Contract

```php
public function allows(
    TenantContext $context,
    string $permission
): bool;
```

A positive permission result does not automatically authorize access to every resource.

Resource policies shall also be evaluated.

---

## 10. Department Module

### 10.1 Components

- DepartmentModel
- DepartmentMemberModel
- DepartmentService
- DepartmentPolicy

### 10.2 Service Operations

```text
create(context, departmentData)
update(context, departmentId, departmentData)
activate(context, departmentId)
deactivate(context, departmentId)
addMember(context, departmentId, membershipId)
removeMember(context, departmentId, membershipId)
listDepartments(context, filters)
```

### 10.3 Business Rules

- Departments shall belong to an organization.
- Assigned department members shall belong to the same organization.
- Inactive departments shall not accept new assignments where applicable.
- Existing historical records shall remain accessible according to policy.
- Department access shall be validated during ticket operations.

---

## 11. Ticket Module

### 11.1 TicketStatus Enum

```php
<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Enums;

enum TicketStatus: string
{
    case OPEN = 'OPEN';
    case ASSIGNED = 'ASSIGNED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case ON_HOLD = 'ON_HOLD';
    case RESOLVED = 'RESOLVED';
    case CLOSED = 'CLOSED';
    case REOPENED = 'REOPENED';
}
```

### 11.2 TicketPriority Enum

```php
<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Enums;

enum TicketPriority: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';
    case URGENT = 'URGENT';
}
```

### 11.3 CreateTicketData DTO

```php
<?php

declare(strict_types=1);

namespace App\Modules\Ticket\DTOs;

use App\Modules\Ticket\Enums\TicketPriority;

final readonly class CreateTicketData
{
    public function __construct(
        public string $subject,
        public string $description,
        public int $categoryId,
        public TicketPriority $priority = TicketPriority::MEDIUM,
    ) {
    }
}
```

The requester and organization shall be obtained from trusted tenant context.

### 11.4 TicketService

Responsibilities:

- Create tickets.
- Retrieve authorized ticket details.
- Update permitted ticket fields.
- Coordinate ticket transactions.
- Generate required audit records.
- Create applicable outbox events.

Proposed service contracts:

```text
create(context, CreateTicketData): TicketResult
find(context, ticketId): TicketResult
update(context, ticketId, UpdateTicketData): TicketResult
paginate(context, PaginationData): PaginatedResult
```

### 11.5 TicketRepository

Responsibilities:

- Tenant-scoped ticket retrieval.
- Tenant-scoped filtering and pagination.
- Ticket persistence.
- Optimistic locking.
- Complex ticket queries.

Example contracts:

```text
findById(organizationId, ticketId)
paginate(organizationId, authorizedScope, filters)
insert(ticketData)
updateWithVersion(organizationId, ticketId, version, changes)
```

Every tenant-owned lookup shall require a verified organization scope.

---

## 12. Ticket Creation Algorithm

Related requirements:

- FR-TKT-001
- FR-TKT-002
- FR-TKT-003
- FR-TKT-004
- BR-004
- BR-012

### Processing Steps

1. Validate the authenticated tenant context.
2. Check ticket creation permission.
3. Validate subject, description, priority and category.
4. Begin a database transaction.
5. Validate that the category belongs to the active organization.
6. Generate an organization-scoped ticket number.
7. Insert the ticket with OPEN status.
8. Insert initial status history.
9. Insert the required audit record.
10. Insert applicable notification outbox events.
11. Verify database operation success.
12. Commit the transaction.
13. Return the created ticket.

If any required operation fails, the transaction shall be rolled back.

The service shall not send external emails inside the database transaction.

---

## 13. Ticket Number Generation

### 13.1 Proposed Format

```text
TKT-2026-000001
TKT-2026-000002
TKT-2027-000001
```

Numbering shall be scoped to the organization and calendar year.

The year shall initially be calculated using UTC, subject to confirmation before implementation.

### 13.2 TicketNumberService

Proposed operation:

```text
generate(organizationId, year): string
```

### 13.3 Generation Algorithm

Within the caller's database transaction:

1. Ensure the organization-year counter exists using a concurrency-safe database operation.
2. Acquire an exclusive row lock.
3. Read the current sequence.
4. Increment the sequence.
5. Persist the updated sequence.
6. Format the ticket number.
7. Return the generated number.

A unique database constraint shall protect the organization and year counter combination.

A unique organization and ticket number constraint shall provide an additional protection layer.

Concurrent counter initialization shall be explicitly tested.

Sequence numbers shall not be generated using an unprotected MAX query or by counting existing tickets.

---

## 14. Ticket Assignment Service

### 14.1 Service Operations

```text
assign(context, ticketId, AssignTicketData)
reassign(context, ticketId, AssignTicketData)
getAssignmentHistory(context, ticketId)
```

### 14.2 Assignment Algorithm

1. Validate ticket assignment permission.
2. Retrieve the tenant-scoped ticket.
3. Validate resource access.
4. Validate the target agent's active membership.
5. Validate department eligibility.
6. Begin or join the transaction.
7. Revalidate mutable records under appropriate concurrency controls.
8. End the previous active assignment where applicable.
9. Create the new assignment record.
10. Update current ticket assignment.
11. Apply the permitted status change when required.
12. Record audit and outbox events.
13. Commit the transaction.

Only one active assignment shall be permitted per ticket.

Reassigning an in-progress ticket shall not automatically reset its status unless an explicit workflow rule requires it.

---

## 15. Ticket Workflow Service

### 15.1 Proposed Operations

```text
canTransition(currentStatus, targetStatus): bool

transition(
    context,
    ticketId,
    TransitionTicketData
): TicketResult
```

### 15.2 Transition Map

| Current Status | Allowed Next Status |
| -------------- | ------------------- |
| OPEN           | ASSIGNED            |
| ASSIGNED       | IN_PROGRESS         |
| IN_PROGRESS    | ON_HOLD, RESOLVED   |
| ON_HOLD        | IN_PROGRESS         |
| RESOLVED       | CLOSED, REOPENED    |
| CLOSED         | REOPENED            |
| REOPENED       | IN_PROGRESS         |

### 15.3 Transition Validation

A transition shall be rejected when:

- The user lacks the required permission.
- The ticket belongs to another organization.
- The transition is not allowed.
- Required remarks are missing.
- A resolution summary is missing.
- Reopening violates organization policy.
- The submitted version is outdated.

The ASSIGNED transition shall require a valid active assignment and shall be coordinated through the assignment operation.

### 15.4 Workflow Transaction

A successful transition shall atomically persist:

- Updated ticket status.
- Updated ticket version.
- Status history.
- Required audit record.
- Applicable outbox events.

---

## 16. Optimistic Locking

Each mutable ticket shall maintain a version field.

Example:

```text
Ticket ID: 101
Current version: 5
Submitted version: 5
```

Proposed conditional update:

```sql
UPDATE tickets
SET
    subject = ?,
    version = version + 1,
    updated_at = ?
WHERE
    id = ?
    AND organization_id = ?
    AND version = ?;
```

If no row is updated, the application shall distinguish between an inaccessible resource and a conflicting modification without leaking unauthorized information.

A stale authorized update shall return HTTP 409 Conflict.

The same concurrency protection shall apply to operations modifying ticket status or assignment.

---

## 17. Comments and Internal Notes

### 17.1 Comment Visibility

Proposed values:

- PUBLIC
- INTERNAL

### 17.2 TicketCommentService

```text
create(context, ticketId, commentData)
list(context, ticketId, pagination)
```

### 17.3 Visibility Rules

Public comments shall be accessible only to users authorized to view the related ticket.

Internal notes shall require additional internal-note permissions.

Customer-facing queries, serializers, notifications and exports shall exclude internal notes.

The application shall not rely solely on hiding internal comments in the frontend.

---

## 18. Attachment Module

### 18.1 Components

- AttachmentService
- AttachmentModel
- AttachmentPolicy
- PrivateStorageService
- AttachmentValidator

### 18.2 Upload Processing

1. Validate authentication and tenant context.
2. Validate ticket and optional comment access.
3. Validate file size and allowed content type.
4. Generate a random storage filename.
5. Store the file outside the public web root.
6. Persist attachment metadata.
7. Create the required audit record.
8. Remove orphaned files if metadata persistence fails.

Because filesystem operations are not part of database transactions, compensating cleanup and reconciliation shall be implemented.

### 18.3 Download Processing

1. Resolve the tenant-scoped attachment.
2. Validate access to its related ticket.
3. Validate related comment visibility.
4. Resolve the trusted storage path.
5. Return the file with safe download headers.

Storage paths shall not be constructed directly from user-submitted filenames.

### 18.4 Proposed Initial Limits

- Maximum file size: 10 MB.
- Allowed formats: PDF, JPEG and PNG.
- Executable files: prohibited.

These limits remain configurable proposals until approved.

---

## 19. SLA Module

### 19.1 Components

- SlaPolicyModel
- SlaBreachModel
- SlaPolicyService
- SlaDeadlineService
- SlaBreachService
- MonitorSlaCommand

### 19.2 Initial SLA Calculation

The first version shall use elapsed calendar time.

Proposed development defaults:

| Priority | First Response | Resolution |
| -------- | -------------: | ---------: |
| LOW      |       24 hours |   72 hours |
| MEDIUM   |        8 hours |   48 hours |
| HIGH     |        2 hours |   24 hours |
| URGENT   |     30 minutes |    4 hours |

These are illustrative defaults rather than contractual service commitments.

### 19.3 Deadline Processing

- Select the applicable organization SLA policy.
- Calculate first-response and resolution deadlines.
- Store relevant policy values with the ticket.
- Monitor unresolved SLA obligations.
- Record each breach without duplication.
- Generate applicable notification events.

Historical deadlines shall not silently change when an SLA policy is edited.

The definition of first response, reopening effects, business hours and pause conditions shall be finalized before SLA implementation.

---

## 20. Notification and Outbox Module

### 20.1 Components

- OutboxEventModel
- NotificationModel
- OutboxService
- NotificationService
- EmailDeliveryService
- ProcessOutboxCommand

### 20.2 Outbox Event Status

Proposed values:

- PENDING
- PROCESSING
- PROCESSED
- FAILED

### 20.3 Processing Algorithm

1. Identify eligible pending or retryable events.
2. Atomically claim events using database concurrency controls.
3. Commit the claim.
4. Process the notification outside the claim transaction.
5. Mark successful events as processed.
6. Schedule eligible failures for retry.
7. Record permanently failed events.
8. Recover expired processing claims when appropriate.

### 20.4 Retry Policy

Initial proposal:

- Maximum attempts: 5.
- Increasing retry delays.
- Explicit permanent-failure status.
- Diagnostic logging without sensitive values.

Background processing shall support at-least-once execution.

Notification handlers shall be idempotent where possible.

Exactly-once external email delivery is not guaranteed.

---

## 21. Audit Module

### 21.1 AuditService

Proposed contract:

```text
record(actor, action, entityType, entityId, metadata)
```

### 21.2 Audit Information

- Organization identifier, where applicable.
- Actor identifier.
- Action identifier.
- Entity type.
- Entity identifier.
- Approved before and after values.
- Timestamp.
- Request correlation identifier.

### 21.3 Audit Rules

- Audit records shall be append-only for ordinary application users.
- Required business audit events shall participate in the relevant transaction.
- Failed security operations may be recorded separately.
- Passwords, access tokens and reset credentials shall never be logged.
- Sensitive fields shall be excluded from before-and-after snapshots.

---

## 22. Reporting Module

### 22.1 Components

- DashboardService
- TicketReportService
- SlaReportService
- AgentPerformanceService
- ReportingRepository

### 22.2 Reporting Rules

Reports shall:

- Apply the verified organization scope.
- Apply relevant resource visibility restrictions.
- Validate date filters.
- Use bounded pagination for record listings.
- Use appropriate aggregate database queries.
- Avoid unnecessary per-record database requests.
- Protect sensitive and internal information.

Large data exports shall be subject to additional resource limits.

---

## 23. Validation Strategy

Validation shall occur at multiple levels.

| Level               | Responsibility                   |
| ------------------- | -------------------------------- |
| Frontend            | User experience                  |
| HTTP validation     | Input format and required fields |
| Application service | Business constraints             |
| Resource policy     | Authorized operations            |
| Database            | Integrity and uniqueness         |

### 23.1 Proposed Ticket Validation

| Field              | Validation                                        |
| ------------------ | ------------------------------------------------- |
| Subject            | Required, trimmed, maximum 200 characters         |
| Description        | Required, maximum 10,000 characters               |
| Category           | Required, valid organization-owned category       |
| Priority           | Supported enum value                              |
| Ticket version     | Required positive integer for conflicting updates |
| Resolution summary | Required when resolving                           |
| Reopening reason   | Required when reopening                           |

The frontend shall never be considered a trusted validation boundary.

---

## 24. Exception Design

Proposed application exceptions:

```text
App\Shared\Exceptions\
├── AuthenticationException
├── AuthorizationException
├── ResourceNotFoundException
├── ValidationException
├── BusinessRuleException
├── ConflictException
├── TenantIsolationException
└── PersistenceException
```

Application exceptions shall be translated into appropriate HTTP responses at the request boundary.

### 24.1 HTTP Error Mapping

| Exception / Failure            | HTTP Status |
| ------------------------------ | ----------- |
| Authentication failure         | 401         |
| Authorization failure          | 403         |
| Resource not found or hidden   | 404         |
| Invalid business operation     | 422         |
| Concurrent update conflict     | 409         |
| Input validation failure       | 422         |
| Rate limiting                  | 429         |
| Unexpected persistence failure | 500         |

### 24.2 Proposed Error Response

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The submitted data is invalid.",
    "details": {
      "subject": ["The subject field is required."]
    }
  }
}
```

Unexpected server errors shall not expose internal exceptions, SQL statements or stack traces in production.

---

## 25. API Idempotency

Selected creation endpoints shall support an Idempotency-Key request header.

Proposed behavior:

1. Validate the authenticated actor and tenant.
2. Validate the idempotency key.
3. Calculate a hash of the normalized request.
4. Check existing keys scoped to organization, actor and operation.
5. Replay the previous successful result for an identical completed request.
6. Reject reuse with a conflicting request payload.
7. Handle concurrent in-progress requests safely.
8. Persist the business result and completed idempotency record consistently.

Key expiration, retention and maximum response storage shall be finalized during API design.

Idempotency shall not bypass current authorization checks.

---

## 26. Security Design at Component Level

### 26.1 Tenant-Scoped Queries

Incorrect conceptual query:

```sql
SELECT * FROM tickets WHERE id = ?;
```

Required tenant-scoped query:

```sql
SELECT *
FROM tickets
WHERE id = ?
AND organization_id = ?;
```

Tenant scoping does not replace resource authorization.

### 26.2 Security Controls

- Secure session handling.
- CSRF protection.
- Authentication rate limiting.
- Parameterized database queries.
- Output escaping.
- Mass-assignment protection.
- Allowlisted update fields.
- Resource authorization policies.
- Private attachment storage.
- Tenant-aware cache keys.
- Credential redaction.
- Safe production error responses.

Organization identifiers, role assignments, ticket status and ownership fields shall not be freely writable through generic mass-assignment operations.

---

## 27. Database Transaction Boundaries

The following operations shall be transactional:

| Operation                        | Required Atomic Changes                                           |
| -------------------------------- | ----------------------------------------------------------------- |
| Organization creation            | Organization, initial settings, required administrator membership |
| Membership invitation acceptance | Membership, invitation status, audit record                       |
| Role assignment                  | Membership-role mapping and audit record                          |
| Ticket creation                  | Counter, ticket, history, audit and applicable outbox             |
| Ticket assignment                | Assignment history, current assignment, ticket and audit          |
| Ticket transition                | Ticket status, version, history, audit and applicable outbox      |
| Idempotent creation              | Business data and completed idempotency result                    |

Transactions shall remain short.

External network requests and email delivery shall not run inside critical database transactions.

Retryable database deadlocks shall be handled through bounded whole-operation retries where safe.

---

## 28. Automated Testing Design

### 28.1 Test Directory Structure

```text
tests/
├── unit/
│   ├── Identity/
│   ├── Authorization/
│   ├── Ticket/
│   └── SLA/
├── integration/
│   ├── Organization/
│   ├── Authorization/
│   ├── Ticket/
│   └── Notification/
├── feature/
│   ├── Authentication/
│   ├── Organization/
│   └── Ticket/
├── security/
└── _support/
```

### 28.2 Proposed Test Classes

| Test Class                  | Purpose                                               |
| --------------------------- | ----------------------------------------------------- |
| DatabaseSafetyTest          | Existing testing database configuration and isolation |
| AuthenticationTest          | Valid and invalid authentication                      |
| AccountStatusTest           | Inactive user restrictions                            |
| TenantContextResolverTest   | Valid tenant context resolution                       |
| TenantIsolationTest         | Cross-organization access protection                  |
| PermissionServiceTest       | Role and permission resolution                        |
| PrivilegeEscalationTest     | Unauthorized role changes                             |
| DepartmentServiceTest       | Department business rules                             |
| TicketNumberServiceTest     | Ticket number generation                              |
| TicketNumberConcurrencyTest | Concurrent ticket numbering                           |
| TicketServiceTest           | Ticket creation and modification                      |
| TicketTransactionTest       | Transaction rollback                                  |
| TicketAssignmentTest        | Assignment validation                                 |
| TicketWorkflowTest          | Status transition rules                               |
| TicketOptimisticLockTest    | Conflicting ticket updates                            |
| InternalNoteVisibilityTest  | Internal note authorization                           |
| AttachmentAuthorizationTest | Secure attachment access                              |
| SlaDeadlineServiceTest      | Deadline calculation                                  |
| SlaBreachTest               | Breach detection                                      |
| OutboxProcessorTest         | Event processing and retries                          |
| AuditServiceTest            | Audit persistence and redaction                       |
| IdempotencyTest             | Duplicate request prevention                          |

Tests requiring actual database locking and constraints shall use MariaDB rather than database mocks.

Concurrency tests shall use independent connections or processes.

The existing testing database guard shall be strengthened to prevent explicit development database connections from test processes before destructive integration tests are introduced.

---

## 29. Test-Driven Development Workflow

Each business feature shall follow:

1. Identify the requirement and business rule.
2. Define expected behavior.
3. Write a failing automated test.
4. Implement the minimum required functionality.
5. Verify that the test passes.
6. Refactor the implementation.
7. Add relevant negative and integration tests.
8. Execute the complete quality gate.
9. Review the changes.
10. Commit and push the feature.
11. Verify GitHub Actions CI results.

### Quality Command

```bash
docker compose --env-file .env.docker run --rm test composer quality
```

---

## 30. Requirement Traceability

| Requirement | Design Component                              | Planned Test                |
| ----------- | --------------------------------------------- | --------------------------- |
| FR-AUTH-001 | IdentityService                               | AuthenticationTest          |
| FR-ORG-005  | TenantContextResolver and scoped repositories | TenantIsolationTest         |
| FR-RBAC-005 | PermissionService and resource policies       | PermissionServiceTest       |
| FR-TKT-002  | TicketNumberService                           | TicketNumberConcurrencyTest |
| FR-TKT-008  | Optimistic locking                            | TicketOptimisticLockTest    |
| FR-ASG-003  | TicketAssignmentService                       | TicketAssignmentTest        |
| FR-WF-002   | TicketWorkflowService                         | TicketWorkflowTest          |
| FR-CMT-003  | TicketCommentService and visibility policy    | InternalNoteVisibilityTest  |
| FR-ATT-003  | AttachmentPolicy                              | AttachmentAuthorizationTest |
| FR-SLA-005  | SlaBreachService                              | SlaBreachTest               |
| FR-NOT-006  | Outbox processor                              | OutboxProcessorTest         |
| FR-AUD-005  | AuditService                                  | AuditServiceTest            |
| BR-012      | TransactionManager                            | TicketTransactionTest       |

---

## 31. Implementation Sequence

### Phase 1 — Shared Security Foundation

- Identity and authentication.
- Account status validation.
- Organization membership.
- Tenant context.
- Authorization policies.

### Phase 2 — Organization Operations

- Organization administration.
- Invitations.
- Dynamic roles and permissions.
- Departments.
- Ticket categories.

### Phase 3 — Ticket Operations

- Ticket number generation.
- Ticket creation.
- Ticket retrieval.
- Assignment.
- Workflow.
- Concurrency protection.

### Phase 4 — Supporting Operations

- Comments.
- Attachments.
- SLA.
- Notifications.
- Audit logs.

### Phase 5 — Reporting and Integration

- Dashboard.
- Reports.
- REST APIs.
- OpenAPI documentation.
- Security and performance validation.

---

## 32. Outstanding Technical Decisions

The following decisions require finalization before their corresponding implementations:

- Database primary key and foreign key types.
- Exact database constraints and indexes.
- Shield installation and configuration.
- Permission delegation policy.
- Organization onboarding and invitation expiry.
- Ticket reopening limits.
- SLA pause and reopening rules.
- Attachment restrictions and storage quotas.
- Idempotency key expiration.
- Audit and operational data retention.
- Background processing intervals.
- Production hosting capabilities.

Class names, method signatures and directory layouts may evolve during test-driven implementation.

---

## 33. Definition of Done

A feature shall be considered complete when:

- Related requirements are identified.
- Business rules are implemented.
- Appropriate authorization is enforced.
- Tenant isolation is verified.
- Database integrity constraints are applied.
- Relevant positive and negative tests pass.
- PHPStan analysis passes.
- Coding standards checks pass.
- Documentation is updated.
- GitHub Actions CI succeeds.
- Remaining limitations are documented.

---

## 34. Revision History

| Version | Date             | Description                                                                                              |
| ------- | ---------------- | -------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial proposed component design, service contracts, business algorithms, security and testing strategy |

**End of Document**
