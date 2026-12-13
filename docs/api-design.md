# REST API Design Specification

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property       | Details                                                                        |
| -------------- | ------------------------------------------------------------------------------ |
| Version        | 1.0                                                                            |
| Status         | Draft                                                                          |
| Date           | 13 December 2026                                                               |
| API Version    | v1                                                                             |
| Architecture   | REST                                                                           |
| Data Format    | JSON                                                                           |
| Authentication | CodeIgniter Shield                                                             |
| References     | requirements.md, high-level-design.md, low-level-design.md, database-design.md |

---

## 1. Purpose

This document defines the proposed REST API architecture, endpoint conventions, authentication, authorization, request and response formats, validation, error handling, pagination, concurrency controls and integration contracts for ResolveDesk.

The API shall support the web application, future mobile applications and authorized external integrations.

All endpoints described in this specification are planned until implemented and verified through automated tests.

---

## 2. API Design Principles

- Resource-oriented URLs.
- Consistent HTTP methods and status codes.
- Explicit API versioning.
- Predictable request and response formats.
- Stateless token-authenticated API requests.
- Server-side validation.
- Default-deny authorization.
- Strict tenant isolation.
- Backward compatibility within supported API versions.
- Secure error handling.
- Documented request and response contracts.

---

## 3. Base URLs

### Local Development

```text
http://localhost:8080/api/v1
```

### Production

```text
https://{application-domain}/api/v1
```

### Organization-Scoped Resources

```text
/api/v1/organizations/{slug}
```

Example:

```text
/api/v1/organizations/demo-company/tickets
```

The organization slug identifies the requested organization but does not establish authorization.

The authenticated user's membership and permissions shall be independently verified.

---

## 4. HTTP Method Conventions

| Method | Purpose                                                 |
| ------ | ------------------------------------------------------- |
| GET    | Retrieve resources                                      |
| POST   | Create resources or execute business actions            |
| PATCH  | Update permitted resource fields                        |
| PUT    | Replace a resource where explicitly supported           |
| DELETE | Remove an authorized association or disposable resource |

Ticket status transitions shall use dedicated business-action endpoints rather than unrestricted generic updates.

Historical business records shall not be permanently deleted through ordinary API operations.

---

## 5. Authentication

### 5.1 Web Authentication

The web application shall use secure session-based authentication.

Session-authenticated state-changing requests shall require appropriate CSRF protection.

### 5.2 API Authentication

External API requests shall use revocable opaque access tokens.

Example:

```http
Authorization: Bearer <access-token>
Accept: application/json
Content-Type: application/json
```

Access tokens shall be transmitted only over HTTPS in production.

Tokens shall never be transmitted through URL query parameters.

### 5.3 Authentication Endpoints

All paths are relative to `/api/v1`.

| Method | Endpoint              | Purpose                                     |
| ------ | --------------------- | ------------------------------------------- |
| POST   | /auth/login           | Authenticate and issue authorized API token |
| POST   | /auth/logout          | Revoke the current API token                |
| POST   | /auth/forgot-password | Request password recovery                   |
| POST   | /auth/reset-password  | Complete password recovery                  |
| GET    | /auth/me              | Retrieve authenticated user                 |
| PATCH  | /auth/profile         | Update permitted profile information        |
| GET    | /auth/tokens          | List authorized personal tokens             |
| DELETE | /auth/tokens/{id}     | Revoke a personal token                     |

The authentication endpoint contracts shall be finalized against the installed CodeIgniter Shield version.

Token metadata responses shall not contain reusable token secrets.

### 5.4 Token Security

- Tokens shall support expiration and revocation.
- Plaintext tokens shall not be stored or logged.
- Token abilities shall restrict access where applicable.
- Revoked tokens shall not authorize new requests.
- Inactive accounts shall not access protected operations.
- Tokens shall not bypass organization membership validation.

---

## 6. Multi-Tenant Request Processing

Every organization-scoped request shall perform the following checks:

1. Authenticate the request.
2. Validate the account status.
3. Resolve the requested organization.
4. Validate organization status.
5. Validate active organization membership.
6. Resolve effective permissions.
7. Retrieve resources using tenant-scoped queries.
8. Evaluate resource-level access policies.
9. Execute the authorized operation.

The organization identifier and requester identity shall be obtained from trusted server-side context.

Client-submitted organization identifiers shall not override the verified tenant context.

---

## 7. Standard Response Format

### 7.1 Successful Response

```json
{
  "success": true,
  "message": "Ticket created successfully.",
  "data": {
    "id": 101,
    "ticket_number": "TKT-2026-000001",
    "status": "OPEN",
    "version": 1
  }
}
```

HTTP status: 201 Created.

Where appropriate, creation responses shall include a Location header identifying the created resource.

### 7.2 Successful List Response

```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "ticket_number": "TKT-2026-000001",
      "subject": "Laptop is not starting",
      "priority": "HIGH",
      "status": "OPEN",
      "version": 1
    }
  ],
  "meta": {
    "pagination": {
      "page": 1,
      "per_page": 20,
      "total": 1,
      "total_pages": 1
    }
  }
}
```

### 7.3 Empty List Response

```json
{
  "success": true,
  "data": [],
  "meta": {
    "pagination": {
      "page": 1,
      "per_page": 20,
      "total": 0,
      "total_pages": 0
    }
  }
}
```

An empty authorized collection shall return HTTP 200 rather than HTTP 404.

### 7.4 No Content Response

HTTP 204 responses shall not contain a JSON response body.

---

## 8. Standard Error Format

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The submitted data is invalid.",
    "details": {
      "subject": ["The subject field is required."]
    }
  },
  "request_id": "req-example-001"
}
```

### 8.1 HTTP Status Codes

| HTTP Status | Purpose                                    |
| ----------- | ------------------------------------------ |
| 200         | Successful operation                       |
| 201         | Resource created                           |
| 204         | Successful operation without response body |
| 400         | Malformed request                          |
| 401         | Authentication required or invalid         |
| 403         | Operation not permitted                    |
| 404         | Resource not found or not visible          |
| 405         | HTTP method not supported                  |
| 409         | Resource or concurrency conflict           |
| 413         | Request or attachment too large            |
| 415         | Unsupported media type                     |
| 422         | Validation or business rule failure        |
| 429         | Rate limit exceeded                        |
| 500         | Unexpected server failure                  |
| 503         | Service temporarily unavailable            |

### 8.2 Application Error Codes

| Code                      | HTTP Status |
| ------------------------- | ----------: |
| AUTHENTICATION_REQUIRED   |         401 |
| INVALID_ACCESS_TOKEN      |         401 |
| ACCESS_DENIED             |         403 |
| ACCOUNT_INACTIVE          |         403 |
| ORGANIZATION_UNAVAILABLE  |         403 |
| RESOURCE_NOT_FOUND        |         404 |
| DUPLICATE_RESOURCE        |         409 |
| VERSION_CONFLICT          |         409 |
| IDEMPOTENCY_CONFLICT      |         409 |
| REQUEST_IN_PROGRESS       |         409 |
| VALIDATION_ERROR          |         422 |
| INVALID_STATUS_TRANSITION |         422 |
| INVALID_ASSIGNMENT        |         422 |
| RATE_LIMIT_EXCEEDED       |         429 |
| INTERNAL_SERVER_ERROR     |         500 |

Cross-tenant resource identifiers shall normally return 404 without disclosing whether the resource exists in another organization.

Production error responses shall not expose SQL statements, credentials, stack traces or internal file paths.

---

## 9. Pagination, Search and Filtering

### 9.1 Pagination Parameters

| Parameter  | Default    | Validation        |
| ---------- | ---------- | ----------------- |
| page       | 1          | Positive integer  |
| per_page   | 20         | Between 1 and 100 |
| search     | Empty      | Validated string  |
| sort_by    | created_at | Allowlisted field |
| sort_order | desc       | asc or desc       |

Example:

```http
GET /api/v1/organizations/demo-company/tickets?page=1&per_page=20&status=OPEN&priority=HIGH
```

### 9.2 Supported Ticket Filters

- Status
- Priority
- Category
- Department
- Assigned member
- Requester
- Created date range

### 9.3 Searchable Fields

- Ticket number
- Subject
- Description, where permitted

### 9.4 Pagination Rules

- Pagination shall be performed by the database.
- Counts shall respect tenant and resource authorization.
- Sorting shall use allowlisted columns.
- Results shall use deterministic ordering with an identifier as a tie-breaker.
- Invalid filters and pagination values shall return validation errors.
- Cursor-based pagination may be introduced for large datasets when justified.

---

## 10. Platform Administration APIs

Required permissions shall belong to the platform authorization scope.

| Method | Endpoint                              | Purpose                |
| ------ | ------------------------------------- | ---------------------- |
| GET    | /platform/organizations               | List organizations     |
| POST   | /platform/organizations               | Create organization    |
| GET    | /platform/organizations/{id}          | View organization      |
| PATCH  | /platform/organizations/{id}          | Update organization    |
| POST   | /platform/organizations/{id}/activate | Activate organization  |
| POST   | /platform/organizations/{id}/suspend  | Suspend organization   |
| GET    | /platform/dashboard                   | Platform statistics    |
| GET    | /platform/audit-logs                  | Platform audit history |

Platform administration shall not automatically provide access to organization-specific ticket data.

---

## 11. Organization APIs

| Method | Endpoint                       | Purpose                       |
| ------ | ------------------------------ | ----------------------------- |
| GET    | /organizations                 | List accessible organizations |
| GET    | /organizations/{slug}          | View organization             |
| PATCH  | /organizations/{slug}          | Update organization           |
| GET    | /organizations/{slug}/settings | Retrieve settings             |
| PATCH  | /organizations/{slug}/settings | Update settings               |

In token-authenticated APIs, the organization is selected by the requested URL.

Web applications may maintain an authorized active organization in the session.

---

## 12. Organization Membership APIs

Paths are relative to `/api/v1/organizations/{slug}`.

| Method | Endpoint                 | Purpose                             |
| ------ | ------------------------ | ----------------------------------- |
| GET    | /members                 | List organization members           |
| GET    | /members/{id}            | View member                         |
| PATCH  | /members/{id}            | Update permitted member information |
| POST   | /members/{id}/activate   | Activate membership                 |
| POST   | /members/{id}/deactivate | Deactivate membership               |
| GET    | /members/{id}/roles      | Retrieve assigned roles             |
| PUT    | /members/{id}/roles      | Replace authorized role assignments |
| GET    | /invitations             | List invitations                    |
| POST   | /invitations             | Invite member                       |
| POST   | /invitations/{id}/revoke | Revoke invitation                   |

Invitation acceptance shall use a separate identity-bound endpoint:

```http
POST /api/v1/invitations/accept
```

Invitation acceptance must verify the token, intended identity, expiration and invitation state.

### Example Invitation Request

```json
{
  "email": "agent@example.com",
  "role_id": 3
}
```

Required permission: member.invite.

---

## 13. Roles and Permissions APIs

| Method | Endpoint                | Purpose                    |
| ------ | ----------------------- | -------------------------- |
| GET    | /roles                  | List organization roles    |
| POST   | /roles                  | Create custom role         |
| GET    | /roles/{id}             | Retrieve role              |
| PATCH  | /roles/{id}             | Update role                |
| POST   | /roles/{id}/deactivate  | Deactivate role            |
| GET    | /permissions            | List supported permissions |
| GET    | /roles/{id}/permissions | Retrieve role permissions  |
| PUT    | /roles/{id}/permissions | Replace role permissions   |

### Example Role Creation

```json
{
  "name": "Senior Support Agent",
  "code": "senior_support_agent",
  "description": "Handles authorized advanced support requests."
}
```

### Example Permission Assignment

```json
{
  "permission_codes": [
    "ticket.view_assigned",
    "ticket.update",
    "ticket.resolve",
    "comment.create"
  ]
}
```

Role and permission updates shall enforce delegation restrictions and prevent privilege escalation.

---

## 14. Department APIs

| Method | Endpoint                             | Purpose                 |
| ------ | ------------------------------------ | ----------------------- |
| GET    | /departments                         | List departments        |
| POST   | /departments                         | Create department       |
| GET    | /departments/{id}                    | View department         |
| PATCH  | /departments/{id}                    | Update department       |
| POST   | /departments/{id}/deactivate         | Deactivate department   |
| GET    | /departments/{id}/members            | List department members |
| POST   | /departments/{id}/members            | Add department member   |
| DELETE | /departments/{id}/members/{memberId} | Remove membership       |

### Example Department Creation

```json
{
  "name": "IT Support",
  "code": "IT",
  "description": "Hardware and software support."
}
```

---

## 15. Ticket Category APIs

| Method | Endpoint                           | Purpose             |
| ------ | ---------------------------------- | ------------------- |
| GET    | /ticket-categories                 | List categories     |
| POST   | /ticket-categories                 | Create category     |
| GET    | /ticket-categories/{id}            | View category       |
| PATCH  | /ticket-categories/{id}            | Update category     |
| POST   | /ticket-categories/{id}/deactivate | Deactivate category |

### Example Category Creation

```json
{
  "name": "Hardware",
  "code": "HARDWARE",
  "department_id": 10
}
```

The selected department must belong to the active organization.

---

## 16. Ticket Management APIs

| API ID      | Method | Endpoint                     |
| ----------- | ------ | ---------------------------- |
| API-TKT-001 | GET    | /tickets                     |
| API-TKT-002 | POST   | /tickets                     |
| API-TKT-003 | GET    | /tickets/{id}                |
| API-TKT-004 | PATCH  | /tickets/{id}                |
| API-TKT-005 | POST   | /tickets/{id}/assign         |
| API-TKT-006 | POST   | /tickets/{id}/reassign       |
| API-TKT-007 | POST   | /tickets/{id}/transition     |
| API-TKT-008 | GET    | /tickets/{id}/assignments    |
| API-TKT-009 | GET    | /tickets/{id}/status-history |

All endpoints are organization-scoped.

### 16.1 Create Ticket

```http
POST /api/v1/organizations/demo-company/tickets
```

Required permission: ticket.create.

Request:

```json
{
  "subject": "Laptop is not starting",
  "description": "The laptop does not start after pressing the power button.",
  "category_id": 12,
  "priority": "HIGH"
}
```

Validation:

| Field       | Rules                                    |
| ----------- | ---------------------------------------- |
| subject     | Required, maximum 200 characters         |
| description | Required, maximum 10,000 characters      |
| category_id | Required, active category within tenant  |
| priority    | Optional, supported enum, default MEDIUM |

Response: HTTP 201 Created.

```json
{
  "success": true,
  "message": "Ticket created successfully.",
  "data": {
    "id": 101,
    "ticket_number": "TKT-2026-000001",
    "subject": "Laptop is not starting",
    "description": "The laptop does not start after pressing the power button.",
    "category_id": 12,
    "priority": "HIGH",
    "status": "OPEN",
    "assigned_member_id": null,
    "version": 1,
    "created_at": "2026-12-13T08:30:00Z"
  }
}
```

Server-managed fields include:

- organization_id
- requester_member_id
- ticket_number
- status
- version
- created_at

These fields shall not be freely writable through the creation request.

### 16.2 Retrieve Ticket

```http
GET /api/v1/organizations/demo-company/tickets/101
```

Access shall require an applicable ticket viewing permission and a successful resource policy evaluation.

Possible viewing scopes:

- Own tickets
- Assigned tickets
- Department tickets
- All authorized organization tickets

### 16.3 Update Ticket

```http
PATCH /api/v1/organizations/demo-company/tickets/101
```

Request:

```json
{
  "subject": "Laptop not starting after system update",
  "priority": "URGENT",
  "version": 1
}
```

Response:

```json
{
  "success": true,
  "message": "Ticket updated successfully.",
  "data": {
    "id": 101,
    "priority": "URGENT",
    "version": 2
  }
}
```

The expected version is mandatory.

Only permitted fields may be updated.

Generic ticket updates shall not modify ticket ownership, assignment or workflow status.

---

## 17. Ticket Assignment API

```http
POST /api/v1/organizations/demo-company/tickets/101/assign
```

Required permission: ticket.assign.

Request:

```json
{
  "assigned_member_id": 25,
  "remarks": "Assigned to the hardware support agent.",
  "version": 2
}
```

Response:

```json
{
  "success": true,
  "message": "Ticket assigned successfully.",
  "data": {
    "id": 101,
    "assigned_member_id": 25,
    "status": "ASSIGNED",
    "version": 3
  }
}
```

Validation:

- The ticket must belong to the active organization.
- The agent must have active organization membership.
- The agent must satisfy applicable department eligibility.
- The operation must satisfy the ticket assignment policy.
- The submitted version must match the current version.

Reassignment shall preserve previous assignment history.

---

## 18. Ticket Workflow API

```http
POST /api/v1/organizations/demo-company/tickets/101/transition
```

### Start Work

```json
{
  "target_status": "IN_PROGRESS",
  "remarks": "Started troubleshooting.",
  "version": 3
}
```

### Resolve Ticket

```json
{
  "target_status": "RESOLVED",
  "resolution_summary": "Replaced the faulty power adapter.",
  "remarks": "Laptop tested successfully.",
  "version": 4
}
```

### Reopen Ticket

```json
{
  "target_status": "REOPENED",
  "reason": "The problem occurred again.",
  "version": 5
}
```

These examples illustrate independent valid requests. The required current status and version must be checked for each actual operation.

### Allowed Transitions

| Current Status | Target Status                          |
| -------------- | -------------------------------------- |
| OPEN           | ASSIGNED, through assignment operation |
| ASSIGNED       | IN_PROGRESS                            |
| IN_PROGRESS    | ON_HOLD, RESOLVED                      |
| ON_HOLD        | IN_PROGRESS                            |
| RESOLVED       | CLOSED, REOPENED                       |
| CLOSED         | REOPENED                               |
| REOPENED       | IN_PROGRESS                            |

Invalid transitions shall return HTTP 422.

Stale versions shall return HTTP 409.

All successful transitions shall generate required status history and audit records.

---

## 19. Ticket Comments API

| Method | Endpoint               | Purpose                  |
| ------ | ---------------------- | ------------------------ |
| GET    | /tickets/{id}/comments | List authorized comments |
| POST   | /tickets/{id}/comments | Create comment           |

### Public Reply

```json
{
  "body": "The replacement adapter is ready.",
  "visibility": "PUBLIC"
}
```

### Internal Note

```json
{
  "body": "Verify the replacement part with the supplier.",
  "visibility": "INTERNAL"
}
```

Internal notes shall require additional authorization.

Customer-facing responses, counts, exports and notifications shall exclude unauthorized internal notes.

---

## 20. Attachment APIs

| Method | Endpoint                   | Purpose                     |
| ------ | -------------------------- | --------------------------- |
| GET    | /tickets/{id}/attachments  | List authorized attachments |
| POST   | /tickets/{id}/attachments  | Upload attachment           |
| GET    | /attachments/{id}/download | Download authorized file    |

Upload format:

```http
Content-Type: multipart/form-data; boundary=<boundary>
```

Fields:

| Field      | Type                        |
| ---------- | --------------------------- |
| file       | Binary file                 |
| comment_id | Optional comment identifier |

The proposed initial maximum file size is 10 MB.

Proposed allowed file types:

- PDF
- JPEG
- PNG

Files shall be validated by content and stored outside the public document root.

Download operations shall verify tenant, ticket and comment visibility.

Attachment downloads are binary responses rather than standard JSON responses.

---

## 21. SLA Management APIs

| Method | Endpoint                       | Purpose                      |
| ------ | ------------------------------ | ---------------------------- |
| GET    | /sla-policies                  | List SLA policies            |
| POST   | /sla-policies                  | Create SLA policy            |
| GET    | /sla-policies/{id}             | View SLA policy              |
| PATCH  | /sla-policies/{id}             | Update SLA policy            |
| GET    | /sla-breaches                  | List authorized SLA breaches |
| POST   | /sla-breaches/{id}/acknowledge | Acknowledge breach           |

### Example SLA Policy

```json
{
  "name": "High Priority Support",
  "priority": "HIGH",
  "first_response_minutes": 120,
  "resolution_minutes": 1440
}
```

SLA calculation rules shall be finalized before implementation.

Changes to policies shall not silently modify historical ticket deadlines.

---

## 22. Notification APIs

| Method | Endpoint                    | Purpose                               |
| ------ | --------------------------- | ------------------------------------- |
| GET    | /notifications              | List personal notifications           |
| GET    | /notifications/unread-count | Retrieve unread count                 |
| POST   | /notifications/{id}/read    | Mark notification as read             |
| POST   | /notifications/read-all     | Mark authorized notifications as read |

Notifications shall be scoped to the authenticated organization membership.

---

## 23. Audit APIs

| Method | Endpoint         | Purpose                       |
| ------ | ---------------- | ----------------------------- |
| GET    | /audit-logs      | List authorized audit records |
| GET    | /audit-logs/{id} | View authorized audit details |

Supported filters:

- Actor
- Action
- Entity type
- Entity identifier
- Date range

Ordinary application APIs shall not provide audit record modification or deletion endpoints.

---

## 24. Dashboard and Reporting APIs

| Method | Endpoint                 | Purpose                    |
| ------ | ------------------------ | -------------------------- |
| GET    | /dashboard/summary       | Ticket summary             |
| GET    | /reports/tickets         | Ticket statistics          |
| GET    | /reports/agent-workload  | Agent workload             |
| GET    | /reports/sla             | SLA performance            |
| GET    | /reports/resolution-time | Resolution time statistics |

Example dashboard response:

```json
{
  "success": true,
  "data": {
    "total_tickets": 150,
    "open": 20,
    "assigned": 10,
    "in_progress": 35,
    "on_hold": 10,
    "resolved": 45,
    "closed": 25,
    "reopened": 5
  }
}
```

All statistics shall respect the authenticated user's authorized data scope.

---

## 25. Optimistic Locking

Mutable ticket operations shall require an expected record version.

Example:

```json
{
  "subject": "Updated ticket subject",
  "version": 5
}
```

If the actual version is 6, the operation shall return HTTP 409.

```json
{
  "success": false,
  "error": {
    "code": "VERSION_CONFLICT",
    "message": "The ticket has been modified. Refresh and try again."
  }
}
```

The application shall not silently overwrite newer data.

Conflict information shall only be returned after resource authorization has succeeded.

---

## 26. API Idempotency

Supported creation endpoints shall accept an Idempotency-Key header.

```http
POST /api/v1/organizations/demo-company/tickets
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

### Processing Rules

- Scope keys to organization, actor and operation.
- Store a hash of the key and normalized request.
- Replay the original successful response for an identical completed request.
- Reject key reuse with a different payload.
- Handle concurrent requests safely.
- Persist the successful business result and idempotency record transactionally.
- Revalidate current authorization before replaying stored information.

Proposed initial retention: 24 hours.

After expiration, the same key may be treated as a new request according to the documented retention policy.

---

## 27. API Rate Limiting

Rate limits shall be configurable by endpoint category.

Initial proposed limits:

| Endpoint Category          | Proposed Limit                                   |
| -------------------------- | ------------------------------------------------ |
| Login                      | 5 attempts per minute per identity and IP policy |
| Password recovery          | 3 requests per 15 minutes                        |
| General API                | 120 requests per minute per authenticated actor  |
| Attachment upload          | 10 requests per minute                           |
| Resource-intensive reports | 10 requests per minute                           |

Rate limiting shall account for trusted proxy configuration and shared client IP addresses.

Rate limit violations shall return HTTP 429 and an appropriate Retry-After header when available.

These values are initial proposals and shall be validated before production use.

---

## 28. API Security Requirements

- Require HTTPS in production.
- Validate authentication and account status.
- Validate active organization membership.
- Enforce route-level and resource-level authorization.
- Reject cross-tenant references.
- Validate all external input.
- Protect against mass assignment.
- Apply CSRF protection to session-authenticated mutations.
- Use explicit CORS allowlists where cross-origin access is required.
- Use parameterized database queries.
- Protect internal notes and private attachments.
- Redact credentials from application logs.
- Apply appropriate rate limits.
- Prevent unrestricted role and permission changes.
- Limit request and response sizes.

Client-side authorization shall not be considered a security boundary.

---

## 29. Date, Time and Identifier Formats

API timestamps shall use ISO 8601 UTC format.

Example:

```text
2026-12-13T08:30:00Z
```

Organization-local date presentation shall be handled using the configured timezone.

Date-only report filters shall be interpreted using a documented organization timezone and converted into UTC query boundaries.

Example identifier:

```json
{
  "id": 101
}
```

The initial design uses numeric identifiers. The supported identifier range shall remain safe for PHP and JavaScript clients, or the contract shall explicitly introduce string identifiers before larger values are exposed.

---

## 30. API Logging and Observability

Each request shall have a correlation identifier.

Application logs may include:

- Request identifier
- HTTP method
- Route
- Authorized organization identifier
- Actor identifier
- HTTP status
- Execution duration
- Sanitized error details

Logs shall not contain:

- Passwords
- Access tokens
- Authorization headers
- Session identifiers
- Password reset tokens
- Invitation tokens
- Unnecessary sensitive request bodies

---

## 31. API Versioning

The initial API version is:

```text
/api/v1
```

Backward-compatible additions may include:

- New optional response fields.
- New endpoints.
- New optional request parameters.

Breaking changes include:

- Removing supported fields.
- Changing existing field types.
- Changing established response semantics.
- Introducing incompatible authentication requirements.

Breaking changes shall require a documented migration strategy or a new API version.

---

## 32. OpenAPI Documentation

The proposed machine-readable API specification shall be maintained at:

```text
docs/openapi/v1.yaml
```

The specification shall contain:

- Server URLs
- Authentication schemes
- Endpoint descriptions
- Request schemas
- Response schemas
- Validation constraints
- Error responses
- Pagination definitions
- Reusable components
- Security requirements
- Operation identifiers

OpenAPI documentation shall be updated alongside implemented endpoints.

Unimplemented endpoints shall be clearly marked as planned.

---

## 33. Automated API Testing

Every implemented endpoint shall include applicable positive and negative tests.

| Test Category        | Expected Verification                   |
| -------------------- | --------------------------------------- |
| Authentication       | Invalid and revoked tokens rejected     |
| Tenant Isolation     | Cross-organization access rejected      |
| Authorization        | Missing permissions rejected            |
| Validation           | Invalid inputs return validation errors |
| Resource Policy      | Unauthorized ticket access rejected     |
| Pagination           | Correct authorized counts and results   |
| Assignment           | Cross-tenant agent rejected             |
| Workflow             | Invalid transitions rejected            |
| Optimistic Locking   | Stale updates rejected                  |
| Idempotency          | Duplicate creation safely handled       |
| Attachments          | Unauthorized downloads rejected         |
| Internal Notes       | Customer data exposure prevented        |
| Rate Limiting        | Excessive requests restricted           |
| Error Handling       | Sensitive internal details not exposed  |
| Transaction Rollback | Partial business changes prevented      |

Database-dependent tests shall use the isolated MariaDB testing database.

---

## 34. Requirement Traceability

| Requirement | API / Component                    | Planned Test                |
| ----------- | ---------------------------------- | --------------------------- |
| FR-AUTH-001 | POST /auth/login                   | AuthenticationTest          |
| FR-ORG-005  | Organization-scoped APIs           | TenantIsolationTest         |
| FR-RBAC-005 | Permission and resource policies   | ApiAuthorizationTest        |
| FR-TKT-001  | POST /tickets                      | CreateTicketTest            |
| FR-TKT-006  | GET /tickets                       | TicketPaginationTest        |
| FR-TKT-008  | PATCH /tickets/{id}                | TicketOptimisticLockTest    |
| FR-TKT-009  | Idempotency middleware and service | IdempotencyTest             |
| FR-ASG-003  | POST /tickets/{id}/assign          | TicketAssignmentTest        |
| FR-WF-002   | POST /tickets/{id}/transition      | TicketWorkflowTest          |
| FR-CMT-003  | GET /tickets/{id}/comments         | InternalNoteVisibilityTest  |
| FR-ATT-003  | GET /attachments/{id}/download     | AttachmentAuthorizationTest |
| FR-RPT-005  | Reporting APIs                     | ReportScopeTest             |

---

## 35. Implementation Strategy

APIs shall be implemented incrementally alongside their associated business modules.

Recommended sequence:

1. Authentication.
2. Organizations and memberships.
3. Roles and permissions.
4. Departments and categories.
5. Ticket creation and retrieval.
6. Ticket assignment and workflow.
7. Comments and attachments.
8. SLA and notifications.
9. Audit logs.
10. Dashboard and reports.

Each implemented API shall include request validation, authorization, business logic, response serialization, automated tests and corresponding OpenAPI documentation.

---

## 36. Outstanding Decisions

- Final Shield authentication and token issuance configuration.
- Password recovery implementation.
- Account activation and invitation acceptance policy.
- Token expiration period.
- Exact rate limiting configuration.
- Attachment limits.
- Idempotency retention period.
- SLA behavior.
- Production API domain.
- Complete OpenAPI schema definitions.

---

## 37. Definition of Done

An API endpoint shall be considered complete when:

- Related requirements are identified.
- Request and response contracts are documented.
- Authentication and authorization are enforced.
- Tenant isolation is verified.
- Input validation is implemented.
- Required business rules are enforced.
- Success and failure responses are tested.
- Required audit records are generated.
- OpenAPI documentation is updated.
- Automated quality checks pass.
- GitHub Actions CI succeeds.

---

## 38. Revision History

| Version | Date             | Description                                                                                                  |
| ------- | ---------------- | ------------------------------------------------------------------------------------------------------------ |
| 1.0     | 13 December 2026 | Initial REST API contracts, endpoint inventory, security requirements, validation rules and testing strategy |

**End of Document**
