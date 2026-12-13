# Software Testing Strategy

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property                | Details                                                                                                           |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Document Version        | 1.0                                                                                                               |
| Status                  | Draft                                                                                                             |
| Date                    | 13 December 2026                                                                                                  |
| Development Methodology | Test-Driven Development                                                                                           |
| Testing Framework       | PHPUnit                                                                                                           |
| Code Coverage           | Xdebug                                                                                                            |
| Static Analysis         | PHPStan                                                                                                           |
| Coding Standards        | PSR-12                                                                                                            |
| Continuous Integration  | GitHub Actions                                                                                                    |
| References              | requirements.md, high-level-design.md, low-level-design.md, database-design.md, api-design.md, security-design.md |

---

## 1. Purpose

This document defines the testing methodology, test architecture, testing environments, test data management, quality gates, acceptance criteria and continuous integration strategy for ResolveDesk.

The objective is to ensure that application functionality, security, database integrity and business rules remain reliable throughout development and future enhancements.

---

## 2. Testing Objectives

- Verify functional requirements.
- Validate business rules.
- Prevent cross-tenant data leakage.
- Verify authentication and authorization.
- Maintain database integrity.
- Prevent duplicate business operations.
- Detect concurrency-related failures.
- Prevent regression defects.
- Improve application maintainability.
- Verify production readiness.
- Provide traceability between requirements and tests.

---

## 3. Testing Principles

ResolveDesk shall follow these principles:

- Test important behavior rather than implementation details.
- Write tests before implementing new business behavior.
- Maintain independent and repeatable tests.
- Include positive and negative scenarios.
- Avoid dependencies between test execution order.
- Use real databases for database-specific behavior.
- Mock external systems where appropriate.
- Prevent automated tests from modifying development or production data.
- Treat security testing as an essential development activity.
- Maintain automated quality gates.

A passing test suite does not guarantee the absence of all defects.

---

## 4. Test-Driven Development

### 4.1 Red Phase

- Identify the requirement.
- Define expected behavior.
- Write an automated test.
- Execute the test.
- Verify that it fails for the expected reason.

A test failing because of incorrect environment configuration shall not be considered a successful business-rule Red phase.

### 4.2 Green Phase

- Implement the minimum required functionality.
- Execute the relevant tests.
- Verify the expected behavior.
- Avoid unnecessary functionality.

### 4.3 Refactor Phase

- Improve code structure.
- Remove unnecessary duplication.
- Improve naming.
- Simplify business logic.
- Improve maintainability.
- Execute the relevant test suite again.

### 4.4 Completion Phase

- Add boundary and negative tests.
- Execute integration and security tests where applicable.
- Run the complete quality gate.
- Update documentation.
- Commit the completed feature.
- Verify GitHub Actions results.

---

## 5. Testing Pyramid

The testing architecture shall prioritize fast and focused automated tests.

| Test Level  | Purpose                                    |
| ----------- | ------------------------------------------ |
| Unit        | Verify isolated business behavior          |
| Integration | Verify database and component interactions |
| Feature     | Verify complete HTTP operations            |
| End-to-End  | Verify critical application workflows      |

Security, regression and concurrency scenarios may be implemented at multiple test levels.

No mandatory percentage distribution between test categories is defined.

The distribution shall depend on application behavior and associated risks.

---

## 6. Testing Tools

| Tool                          | Responsibility                     |
| ----------------------------- | ---------------------------------- |
| PHPUnit                       | Automated PHP testing              |
| CodeIgniter Testing Utilities | Framework and HTTP feature testing |
| MariaDB                       | Real database integration tests    |
| Xdebug                        | Code coverage measurement          |
| PHPStan                       | Static analysis                    |
| PHP CS Fixer                  | Coding standards verification      |
| Composer Scripts              | Automated quality commands         |
| GitHub Actions                | Continuous integration             |
| Docker Compose                | Reproducible testing environment   |

Future tools may include:

- Browser automation.
- API contract validation.
- Dependency vulnerability scanning.
- Performance testing tools.
- Security scanning tools.

Additional tools shall be introduced only when justified by testing requirements.

---

## 7. Test Environment

### 7.1 Development Database

Database: resolvedesk_dev

Database user: resolvedesk_dev_user

Used for local development and manual application testing.

### 7.2 Testing Database

Database: resolvedesk_test

Database user: resolvedesk_test_user

Used exclusively for automated testing.

### 7.3 Continuous Integration Environment

GitHub Actions shall create temporary infrastructure using Docker Compose.

The CI environment shall use:

- Temporary database credentials.
- Dedicated testing databases.
- Locked Composer dependencies.
- Reproducible application configuration.
- Temporary containers and volumes.

All temporary infrastructure shall be cleaned up after execution.

### 7.4 Production Environment

Destructive automated tests shall never run against production databases.

Production verification shall use approved non-destructive smoke tests.

---

## 8. Database Testing Safety

The existing DatabaseSafetyTest verifies the initial testing configuration and database credential restrictions.

Before introducing destructive migration or integration tests, the following controls shall be implemented:

- Automated tests shall receive only testing database credentials.
- Development and production credentials shall not be available to test processes.
- Explicit database connections shall be restricted to safe testing configurations.
- Testing commands shall reject unauthorized database targets.
- Test database identity shall be verified before destructive operations.
- Testing credentials shall have no privileges on development databases.

The safety guard shall verify the actual connection where appropriate, not merely the configured database name.

The current default-group safety guard alone is insufficient to guarantee complete test-process isolation.

---

## 9. Proposed Test Directory Structure

```text
tests/
├── unit/
│   ├── Identity/
│   ├── Organization/
│   ├── Authorization/
│   ├── Department/
│   ├── Ticket/
│   ├── SLA/
│   └── Notification/
├── integration/
│   ├── Database/
│   ├── Organization/
│   ├── Authorization/
│   ├── Ticket/
│   ├── SLA/
│   └── Notification/
├── feature/
│   ├── Authentication/
│   ├── Organization/
│   ├── Ticket/
│   └── Reporting/
├── security/
├── concurrency/
└── _support/
    ├── Factories/
    ├── Fixtures/
    └── Helpers/
```

Directories shall be introduced incrementally.

PHPUnit configuration shall explicitly discover all intended test suites.

Creating a test directory alone shall not be considered sufficient to register its tests.

Existing framework and foundation tests shall be preserved.

---

## 10. Test Naming Conventions

Test classes shall use descriptive names ending in Test.

Examples:

- TenantIsolationTest
- PermissionServiceTest
- TicketWorkflowTest
- TicketNumberConcurrencyTest
- AttachmentAuthorizationTest

Test methods shall describe expected behavior.

Examples:

```php
public function testCustomerCanCreateTicket(): void
```

```php
public function testCustomerCannotViewAnotherOrganizationsTicket(): void
```

```php
public function testResolvedTicketCannotBeAssignedDirectly(): void
```

Test names shall communicate the behavior being verified.

---

## 11. Arrange, Act and Assert Pattern

Tests shall generally follow the AAA pattern.

### Arrange

Prepare required inputs, dependencies, actors and test records.

### Act

Execute the operation being tested.

### Assert

Verify the expected result and applicable side effects.

Example conceptual unit test:

```php
public function testOpenTicketCanBeAssigned(): void
{
    // Arrange
    $workflow = new TicketWorkflowService();

    // Act
    $result = $workflow->canTransition(
        TicketStatus::OPEN,
        TicketStatus::ASSIGNED
    );

    // Assert
    self::assertTrue($result);
}
```

This example represents a planned component and is not an existing executable test.

---

## 12. Unit Testing

Unit tests shall verify isolated business behavior without unnecessary database or network dependencies.

Target components:

- Ticket status transition rules.
- Ticket priority validation.
- Permission evaluation.
- SLA deadline calculations.
- Pagination validation.
- DTO validation.
- Ticket number formatting.
- Resource policy decisions.
- Notification retry calculations.
- Sensitive data redaction.

Unit tests shall cover:

- Expected behavior.
- Invalid input.
- Boundary conditions.
- Exceptional conditions.

Dependencies shall be mocked or replaced only when necessary.

---

## 13. Integration Testing

Integration tests shall verify interactions between application components and real infrastructure.

Target scenarios:

- Database migrations.
- Foreign key enforcement.
- Composite tenant constraints.
- Unique constraints.
- Repository operations.
- Database transactions.
- Organization membership.
- Role-permission relationships.
- Ticket creation.
- Ticket assignment.
- Audit persistence.
- Outbox persistence.
- Idempotency records.

Integration tests involving database-specific behavior shall use MariaDB.

SQLite shall not be used as a substitute for verifying MariaDB locking, generated columns or transaction-specific behavior.

---

## 14. HTTP Feature Testing

Feature tests shall verify complete application requests.

Applicable checks:

- Route availability.
- Authentication filters.
- Tenant context resolution.
- Authorization filters.
- Input validation.
- Controller responses.
- Business service execution.
- Database side effects.
- HTTP status codes.
- Response serialization.

Example planned scenarios:

| Scenario                   | Expected Result |
| -------------------------- | --------------- |
| Valid ticket creation      | HTTP 201        |
| Unauthenticated request    | HTTP 401        |
| Missing permission         | HTTP 403        |
| Cross-tenant ticket access | HTTP 404        |
| Stale record version       | HTTP 409        |
| Invalid request data       | HTTP 422        |
| Rate limit exceeded        | HTTP 429        |

Tests intended to verify security filters shall ensure that the actual filters are enabled.

Mocked authentication alone shall not be considered sufficient for testing authentication mechanisms.

---

## 15. Authentication Testing

Authentication tests shall verify:

- Successful login.
- Invalid credentials.
- Inactive account rejection.
- Session regeneration.
- Logout invalidation.
- Account enumeration resistance.
- Password reset expiration.
- Password reset credential reuse prevention.
- Authentication rate limiting.
- API token issuance.
- API token expiration.
- API token revocation.

Web-session authentication and bearer-token authentication shall be tested separately.

---

## 16. Multi-Tenant Isolation Testing

Tenant isolation is a mandatory security acceptance criterion.

### 16.1 Standard Test Setup

Create two independent organizations:

- Organization A
- Organization B

Create separate active members and business records for each organization.

Additional fixtures shall include a user belonging to both organizations with different permissions.

### 16.2 Isolation Scenarios

| Scenario                                           | Expected Behavior             |
| -------------------------------------------------- | ----------------------------- |
| Organization A reads its ticket                    | Allowed when authorized       |
| Organization A reads Organization B ticket         | Rejected                      |
| Organization A modifies Organization B ticket      | Rejected                      |
| Organization A assigns Organization B agent        | Rejected                      |
| Organization A uses Organization B category        | Rejected                      |
| Organization A downloads Organization B attachment | Rejected                      |
| Organization A reads Organization B reports        | Rejected                      |
| Organization A reads Organization B audit records  | Rejected                      |
| User switches to authorized organization           | Allowed                       |
| User switches to unauthorized organization         | Rejected                      |
| Membership becomes inactive                        | Protected operations rejected |

### 16.3 Additional Isolation Checks

Tests shall verify:

- Pagination totals.
- Search results.
- Aggregate reports.
- Notification recipients.
- Cache keys.
- File metadata.
- Background processing.
- Exported records.

Cross-tenant rejection tests shall verify that unauthorized records remain unchanged.

---

## 17. Authorization Testing

Authorization tests shall verify:

- Default-deny behavior.
- Required permissions.
- Multiple role permission resolution.
- Inactive role restrictions.
- Organization-scoped role assignments.
- Resource ownership.
- Assigned-agent access.
- Department-scoped access.
- Organization-wide authorized access.
- Platform permission separation.
- Privilege delegation restrictions.
- Prevention of unauthorized self-promotion.

Permission resolution and resource authorization shall be tested independently and together.

Frontend menu visibility tests shall not replace backend authorization tests.

---

## 18. Ticket Management Testing

### 18.1 Ticket Creation

Verify:

- Valid ticket creation.
- Required subject.
- Required description.
- Valid active category.
- Supported priority.
- Default priority.
- Server-controlled requester.
- Server-controlled organization.
- Initial OPEN status.
- Unique ticket number.
- Initial status history.
- Required audit records.
- Applicable outbox events.

### 18.2 Ticket Retrieval

Verify:

- Requester access.
- Assigned-agent access.
- Department-scoped access.
- Authorized organization-wide access.
- Unauthorized ticket rejection.
- Cross-tenant access rejection.

### 18.3 Ticket Updates

Verify:

- Permitted field modification.
- Invalid field rejection.
- Protected field restrictions.
- Stale version rejection.
- Version increment.
- Audit record creation.

---

## 19. Ticket Workflow Testing

### 19.1 Valid Transitions

| Current Status | Expected Target |
| -------------- | --------------- |
| OPEN           | ASSIGNED        |
| ASSIGNED       | IN_PROGRESS     |
| IN_PROGRESS    | ON_HOLD         |
| ON_HOLD        | IN_PROGRESS     |
| IN_PROGRESS    | RESOLVED        |
| RESOLVED       | CLOSED          |
| RESOLVED       | REOPENED        |
| CLOSED         | REOPENED        |
| REOPENED       | IN_PROGRESS     |

Valid transitions shall also satisfy assignment, authorization and operation-specific conditions.

### 19.2 Invalid Transitions

Examples:

- OPEN to CLOSED.
- OPEN to RESOLVED.
- CLOSED to ASSIGNED.
- RESOLVED to ON_HOLD.
- Direct status modification through generic update operations.

### 19.3 Additional Workflow Tests

- Resolution summary is mandatory.
- Reopening reason is mandatory.
- Reopening policy is enforced.
- Required assignment exists.
- Status history is generated.
- Audit history is generated.
- Stale versions are rejected.
- Failed operations do not modify ticket state.

Data providers may be used to verify multiple transition combinations.

---

## 20. Ticket Assignment Testing

Verify:

- Authorized ticket assignment.
- Assignment to an eligible agent.
- Inactive member rejection.
- Cross-tenant member rejection.
- Department eligibility.
- Unauthorized assignment rejection.
- Reassignment history.
- Single active assignment constraint.
- Consistency between current ticket assignment and assignment history.
- Correct status changes.
- Concurrent assignment protection.

---

## 21. Database Constraint Testing

| Constraint                   | Expected Verification                |
| ---------------------------- | ------------------------------------ |
| Unique organization slug     | Duplicate slug rejected              |
| Unique membership            | Duplicate membership rejected        |
| Tenant-aware role FK         | Cross-tenant role rejected           |
| Tenant-aware category FK     | Cross-tenant category rejected       |
| Tenant-aware ticket FK       | Cross-tenant child record rejected   |
| Unique ticket number         | Duplicate number rejected            |
| Active assignment constraint | Multiple active assignments rejected |
| Status check constraint      | Invalid status rejected              |
| Attachment comment FK        | Cross-ticket comment rejected        |
| SLA breach uniqueness        | Duplicate breach rejected            |

Constraint tests shall inspect actual database behavior.

Expected database failures shall be handled without leaving the test environment in an inconsistent transaction state.

---

## 22. Transaction Testing

Critical operations shall be tested for atomicity.

### 22.1 Ticket Creation Transaction

Required records may include:

- Ticket counter.
- Ticket.
- Initial status history.
- Audit log.
- Applicable outbox event.

### 22.2 Failure Scenario

Simulate failure after ticket insertion but before all required records are persisted.

Expected behavior:

- Ticket insertion is rolled back.
- Counter update is rolled back.
- Required history records are rolled back.
- Audit and outbox records are rolled back.
- No partial business operation remains.

### 22.3 Additional Transactions

- Organization creation.
- Invitation acceptance.
- Role assignment.
- Ticket assignment.
- Status transition.
- SLA breach creation.
- Idempotent ticket creation.

Tests shall verify that database errors cannot result in falsely successful service responses.

---

## 23. Concurrency Testing

Concurrency tests shall use independent database connections or processes.

Sequential calls on the same database connection shall not be considered sufficient concurrency testing.

### 23.1 Ticket Number Generation

Execute multiple simultaneous ticket creation requests within the same organization.

Verify:

- All successful requests have unique ticket numbers.
- Counter initialization is concurrency-safe.
- Final counter values remain consistent.
- No duplicate records are created.
- Retryable database errors are handled correctly.

### 23.2 Optimistic Locking

Two actors read ticket version 5.

Actor A updates successfully, producing version 6.

Actor B submits an update using version 5.

Expected result:

- Actor A succeeds.
- Actor B receives a conflict.
- Actor A's changes remain preserved.

### 23.3 Concurrent Assignment

Simultaneous assignment operations shall not create multiple active assignments.

### 23.4 Concurrent Idempotency

Repeated creation requests with the same idempotency key shall not create duplicate tickets.

### 23.5 Execution Controls

Concurrency tests shall use bounded timeouts, deterministic coordination where practical and reliable cleanup procedures.

---

## 24. Idempotency Testing

Verify:

- First request creates the resource.
- Identical completed requests replay the expected result.
- Different payload with the same key returns a conflict.
- Keys are isolated by organization.
- Keys are isolated by actor and operation.
- Concurrent requests do not create duplicate resources.
- Authorization is revalidated before response replay.
- Expired keys follow the documented retention policy.
- Failed transactions do not leave misleading completed records.

---

## 25. Comments and Attachment Testing

### 25.1 Comments

Verify:

- Authorized public replies.
- Authorized internal notes.
- Customer access to public replies.
- Customer rejection from internal notes.
- Cross-tenant comment rejection.
- Correct pagination counts.

### 25.2 Attachments

Verify:

- Authorized file upload.
- Allowed file formats.
- Invalid file format rejection.
- Oversized file rejection.
- MIME type mismatch rejection.
- Safe generated storage names.
- Unauthorized download rejection.
- Cross-tenant download rejection.
- Internal-note attachment protection.
- Path traversal rejection.
- Orphaned file cleanup.

Temporary test files shall be isolated from real application uploads.

---

## 26. SLA Testing

SLA tests shall use a controllable clock where practical.

Tests shall not depend on waiting for real deadlines to expire.

### 26.1 Deadline Calculation

Verify:

- Priority-specific policies.
- First-response deadline.
- Resolution deadline.
- Exact deadline boundary.
- UTC timestamp handling.
- Organization-local display.
- Historical deadline preservation.

### 26.2 Breach Detection

Verify:

- Overdue obligations are detected.
- Completed obligations are handled correctly.
- Duplicate breach records are prevented.
- Applicable notifications are generated.
- Tenant relationships are preserved.

Business hours, pause conditions and reopening behavior shall be tested after their requirements are finalized.

---

## 27. Notification and Outbox Testing

Verify:

- Outbox event creation within business transactions.
- Event rollback when business transactions fail.
- Pending event retrieval.
- Atomic event claiming.
- Successful event processing.
- Retry scheduling.
- Maximum attempt enforcement.
- Permanent failure handling.
- Expired claim recovery.
- Duplicate notification prevention.
- Stale worker completion rejection.
- Tenant-aware notification delivery.

External email delivery shall normally use a fake or controlled test adapter.

Automated tests shall not send real customer emails.

Exactly-once external email delivery shall not be assumed.

---

## 28. Audit Testing

Verify:

- Required business actions create audit records.
- Actor information is correct.
- Organization scope is correct.
- Event information is correct.
- Sensitive information is redacted.
- Unauthorized users cannot view restricted audit logs.
- Ordinary users cannot modify audit records.
- Transactional audit records roll back when required.

Passwords, access tokens and reusable authentication credentials shall never appear in audit test outputs.

---

## 29. Security Testing

Security tests shall cover:

- SQL injection resistance.
- Cross-site scripting protection.
- CSRF protection.
- Broken object-level authorization.
- Mass assignment protection.
- Privilege escalation prevention.
- Authentication bypass prevention.
- Session invalidation.
- Token revocation.
- Rate limiting.
- Private attachment access.
- Sensitive error response protection.
- Production security headers.

Automated security tests shall be supplemented by manual review before public production deployment.

Testing shall be performed only against authorized environments.

---

## 30. Test Data Management

### 30.1 Factories

Factories shall generate valid test entities with configurable attributes.

Proposed factories:

- UserFactory
- OrganizationFactory
- MembershipFactory
- RoleFactory
- DepartmentFactory
- TicketCategoryFactory
- TicketFactory
- SlaPolicyFactory

### 30.2 Fixtures

Fixtures shall provide reusable deterministic test scenarios.

Examples:

- Two independent organizations.
- Customer and support agent.
- Active and inactive memberships.
- Authorized and unauthorized roles.
- Tickets in different lifecycle states.

### 30.3 Data Rules

- Use synthetic test information.
- Do not use real customer data.
- Avoid unnecessary random test behavior.
- Seed random generators where reproducibility is required.
- Avoid hardcoded record identifiers when possible.
- Clean up test records after execution.

---

## 31. Database Reset Strategy

Database-dependent tests shall start from a known state.

Possible approaches:

- Transaction-based isolation for compatible tests.
- Controlled fixture cleanup.
- Test-specific database migrations.
- Isolated databases for concurrency suites.

A single rollback strategy shall not be assumed to work for all tests.

Migration tests and tests using independent connections may require different isolation strategies.

MariaDB schema-changing statements may implicitly commit transactions.

Destructive reset commands shall run only after test database safety verification.

---

## 32. Mocking Strategy

Mocks and fakes may be used for:

- Email providers.
- External APIs.
- System clocks.
- File storage adapters.
- Notification delivery.
- Fault injection.

Real implementations shall be preferred when testing:

- Database constraints.
- Database transactions.
- Row locking.
- Authentication integration.
- Tenant-scoped database queries.

Mocks shall not be used to claim verification of behavior that only real infrastructure can demonstrate.

---

## 33. Code Coverage Strategy

Code coverage shall help identify untested code.

Coverage categories include:

- Line coverage.
- Method coverage.
- Class coverage.

High coverage alone shall not be considered proof of correctness.

Critical security and business rules shall have meaningful positive and negative tests regardless of overall coverage percentage.

### Proposed Coverage Targets

| Scope                 | Proposed Target                    |
| --------------------- | ---------------------------------- |
| Initial foundation    | Record baseline                    |
| Critical domain rules | At least 90% line coverage         |
| Application services  | At least 80% line coverage         |
| Overall application   | Progressive improvement toward 80% |

These targets are initial proposals.

Mandatory coverage thresholds shall be introduced only after the baseline and coverage scope have been reviewed.

---

## 34. Performance Testing

Performance testing shall validate the proposed SRS workload targets.

Initial design workload:

- 100 organizations.
- 100,000 total tickets.
- 50 concurrent active users.

Proposed response targets:

- Ticket listing p95 below 500 milliseconds.
- Ticket creation p95 below 1 second, excluding attachment upload.

Performance scenarios:

- Paginated ticket listing.
- Ticket search and filtering.
- Concurrent ticket creation.
- Dashboard aggregation.
- SLA monitoring.
- Background event processing.

Results shall record hardware, dataset characteristics, concurrency, request mix and runtime configuration.

Targets shall not be marked achieved until measured.

---

## 35. End-to-End Testing

Critical end-to-end scenarios shall include:

### Scenario 1 — Organization Onboarding

Platform administrator creates an organization.

Organization administrator activates the required membership and configures operational roles.

### Scenario 2 — Complete Ticket Lifecycle

1. Customer logs in.
2. Customer creates a ticket.
3. Manager assigns the ticket.
4. Agent starts work.
5. Agent adds a public response.
6. Agent resolves the ticket.
7. Authorized user closes the ticket.
8. Audit and reporting records are verified.

### Scenario 3 — Tenant Isolation

A user attempts to access a ticket belonging to an unauthorized organization.

The application rejects access without exposing protected information.

Browser automation tools may be introduced after the initial web interfaces are implemented.

---

## 36. Test Execution Commands

### Execute All Configured Tests

```bash
docker compose --env-file .env.docker run --rm test composer test
```

### Execute a Specific Test Class

```bash
docker compose --env-file .env.docker run --rm test \
    php vendor/bin/phpunit --filter DatabaseSafetyTest --no-coverage
```

### Generate Code Coverage

```bash
docker compose --env-file .env.docker run --rm test \
    composer coverage
```

### Execute Static Analysis

```bash
docker compose --env-file .env.docker run --rm test composer analyse
```

### Verify Coding Standards

```bash
docker compose --env-file .env.docker run --rm test composer lint
```

### Apply Code Formatting

```bash
docker compose --env-file .env.docker exec app composer format
```

### Execute Complete Quality Gate

```bash
docker compose --env-file .env.docker run --rm test composer quality
```

Multiline examples using backslash continuation are intended for Bash-compatible shells.

Windows PowerShell users may execute the commands on a single line.

---

## 37. Test Reporting

The current testing configuration supports:

- PHPUnit console output.
- TestDox reporting.
- JUnit XML.
- Clover coverage XML.
- HTML coverage reports.
- Serialized coverage data.

Existing report directory:

```text
build/logs/
```

Generated testing artifacts shall not be committed to Git.

Uploading CI test reports and coverage artifacts to GitHub Actions remains a planned improvement.

---

## 38. Continuous Integration Quality Gate

The verified GitHub Actions workflow performs:

1. Repository checkout.
2. Temporary environment configuration.
3. Docker Compose validation.
4. Container build and startup.
5. Composer dependency installation.
6. Composer configuration validation.
7. Coding standards verification.
8. Static analysis.
9. Automated tests.
10. Coverage generation.
11. Temporary infrastructure cleanup.

Any mandatory quality-check failure shall result in an unsuccessful CI workflow.

Branch protection and mandatory status-check enforcement remain separate repository configuration tasks.

---

## 39. Regression Testing

Every confirmed defect shall receive an automated regression test where practical.

Regression workflow:

1. Reproduce the defect.
2. Identify the expected behavior.
3. Write a failing test.
4. Implement the correction.
5. Verify the test passes.
6. Execute the complete quality suite.
7. Document the correction.

Existing regression tests shall be preserved unless the associated requirement is intentionally changed.

---

## 40. Defect Classification

| Severity | Definition                                                           |
| -------- | -------------------------------------------------------------------- |
| Critical | Security breach, cross-tenant disclosure or serious data corruption  |
| High     | Major functionality unavailable or significant business-rule failure |
| Medium   | Incorrect behavior with a reasonable workaround                      |
| Low      | Minor usability, formatting or non-critical issue                    |

Critical and high-severity defects shall receive appropriate priority before release.

Defect severity and implementation priority shall be tracked separately where necessary.

---

## 41. Requirement Traceability Matrix

| Requirement | Planned Test                        |
| ----------- | ----------------------------------- |
| FR-AUTH-001 | AuthenticationTest                  |
| FR-AUTH-005 | AccountStatusTest                   |
| FR-ORG-005  | TenantIsolationTest                 |
| FR-RBAC-005 | PermissionServiceTest               |
| FR-TKT-001  | CreateTicketTest                    |
| FR-TKT-002  | TicketNumberConcurrencyTest         |
| FR-TKT-008  | TicketOptimisticLockTest            |
| FR-TKT-009  | IdempotencyTest                     |
| FR-ASG-003  | TicketAssignmentTest                |
| FR-WF-002   | TicketWorkflowTest                  |
| FR-WF-004   | TicketResolutionTest                |
| FR-CMT-003  | InternalNoteVisibilityTest          |
| FR-ATT-003  | AttachmentAuthorizationTest         |
| FR-SLA-005  | SlaBreachTest                       |
| FR-NOT-006  | OutboxProcessorTest                 |
| FR-AUD-005  | AuditRedactionTest                  |
| FR-RPT-005  | ReportScopeTest                     |
| BR-012      | TicketTransactionTest               |
| NFR-013     | Continuous Integration Quality Gate |

This matrix shall be extended alongside implementation.

---

## 42. Feature Definition of Done

A feature shall be considered complete when:

- Requirements are identified.
- Acceptance criteria are defined.
- Relevant failing tests are written before implementation.
- Required functionality is implemented.
- Positive tests pass.
- Negative tests pass.
- Security tests pass where applicable.
- Database constraints are verified.
- Transaction behavior is verified.
- No unintended regressions are detected.
- PHPStan analysis passes.
- Coding standards checks pass.
- Documentation is updated.
- GitHub Actions succeeds.
- Known limitations are documented.

---

## 43. Current Testing Baseline

The initial project foundation has the following verified local baseline:

| Component                     | Result                         |
| ----------------------------- | ------------------------------ |
| PHPUnit                       | 21 tests passed                |
| Assertions                    | 41                             |
| PHPStan                       | Level 5, no reported errors    |
| PHP CS Fixer                  | No required formatting changes |
| Initial line coverage         | 16.19%                         |
| Config Database line coverage | 100%                           |
| GitHub Actions                | Initial CI workflow passed     |

The coverage baseline represents the initial application foundation, not completed business functionality.

Current test coverage and test counts shall be recalculated as new modules are introduced.

---

## 44. Outstanding Testing Improvements

- Complete test-process credential isolation.
- Explicit development database connection rejection.
- Module-specific PHPUnit suites.
- Reusable entity factories.
- Deterministic test fixtures.
- Concurrency testing infrastructure.
- Authentication integration tests.
- Security regression suites.
- CI test artifact uploads.
- Coverage threshold configuration.
- Dependency vulnerability checks.
- Browser automation.
- Performance testing.
- Production smoke tests.

---

## 45. Revision History

| Version | Date             | Description                                                                                                             |
| ------- | ---------------- | ----------------------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial testing methodology, TDD workflow, database safety, testing architecture, quality gates and acceptance strategy |

**End of Document**
