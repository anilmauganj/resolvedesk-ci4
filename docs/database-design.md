# Database Design Specification

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property       | Details                                                    |
| -------------- | ---------------------------------------------------------- |
| Version        | 1.0                                                        |
| Status         | Draft                                                      |
| Date           | 13 December 2026                                           |
| Database       | MariaDB 11.4                                               |
| Storage Engine | InnoDB                                                     |
| Character Set  | utf8mb4                                                    |
| Collation      | utf8mb4_unicode_ci                                         |
| Tenancy        | Shared Database, Shared Schema                             |
| References     | requirements.md, high-level-design.md, low-level-design.md |

---

## 1. Purpose

This document defines the proposed relational database architecture, entities, column definitions, relationships, constraints, indexing strategy, transaction boundaries and migration strategy for ResolveDesk.

The database shall support secure multi-tenancy, transactional consistency, historical data preservation and efficient application operations.

This document is a design specification. Business tables shall be introduced incrementally through version-controlled migrations and automated tests.

---

## 2. Database Design Principles

- Use InnoDB transactional tables.
- Apply appropriate normalization.
- Enforce referential integrity.
- Maintain explicit tenant ownership.
- Use tenant-aware composite foreign keys.
- Apply database-level uniqueness constraints.
- Preserve important historical records.
- Store timestamps in UTC.
- Use parameterized database queries.
- Apply indexes based on application query patterns.
- Avoid unnecessary duplication.
- Use transactions for critical business operations.
- Do not rely exclusively on application validation for data integrity.

---

## 3. Database Environments

| Environment | Database                  | Username                     |
| ----------- | ------------------------- | ---------------------------- |
| Development | resolvedesk_dev           | resolvedesk_dev_user         |
| Testing     | resolvedesk_test          | resolvedesk_test_user        |
| Production  | Hosting-specific database | Dedicated production account |

Development and testing databases shall use separate credentials.

Production credentials shall not be shared with development or testing environments.

The existing testing database safety guard shall be strengthened before destructive migration and integration tests are introduced.

---

## 4. Naming and Data Type Conventions

### 4.1 Naming Conventions

- Table names: plural snake_case.
- Column names: snake_case.
- Primary key: id.
- Foreign keys: referenced entity followed by \_id.
- Boolean columns: is* or has* prefix where appropriate.
- Unique constraints: uq\_ prefix.
- Foreign key constraints: fk\_ prefix.
- Indexes: idx\_ prefix.
- Check constraints: chk\_ prefix.

Constraint names shall be unique within the MariaDB 11.4 database.

### 4.2 Common Data Types

| Purpose                     | Type                                                      |
| --------------------------- | --------------------------------------------------------- |
| Business entity primary key | BIGINT UNSIGNED                                           |
| Shield user reference       | INT UNSIGNED, subject to installed migration verification |
| Counter sequence            | BIGINT UNSIGNED                                           |
| Version number              | INT UNSIGNED                                              |
| Short text                  | VARCHAR                                                   |
| Description                 | TEXT                                                      |
| Long message                | MEDIUMTEXT                                                |
| Date and time               | DATETIME(6)                                               |
| Boolean                     | TINYINT(1)                                                |
| Structured metadata         | JSON                                                      |
| Hash value                  | BINARY(32) for SHA-256                                    |

Application identifiers shall remain within the supported signed integer range of the verified PHP runtime.

### 4.3 Data Dictionary Notation

The following abbreviations are used throughout this specification:

- PK: Primary key
- FK: Foreign key
- UQ: Unique constraint
- NN: NOT NULL
- NULL: Nullable column
- AI: AUTO_INCREMENT

Unless otherwise stated, listed business columns are NOT NULL.

Mutable entities shall include created_at and updated_at timestamps where applicable.

Historical records shall include their applicable creation or event timestamp.

---

## 5. Multi-Tenant Database Architecture

Organization-owned tables shall contain organization_id.

All applicable organization references shall use a foreign key to organizations.id.

Tenant-owned parent tables that are referenced through composite foreign keys shall provide:

```sql
UNIQUE (organization_id, id)
```

Child tables shall reference the tenant identifier together with the related entity identifier.

Example:

```sql
FOREIGN KEY (organization_id, ticket_id)
REFERENCES tickets (organization_id, id)
```

This constraint prevents a child record belonging to one organization from referencing a ticket belonging to another organization.

Tenant isolation shall also be enforced by application queries and resource authorization.

Database foreign keys do not replace authorization checks.

---

## 6. Database Entity Inventory

### 6.1 Identity and Authentication

Authentication tables shall be managed through CodeIgniter Shield migrations.

### 6.2 Organization and Authorization

| No. | Table                    |
| --- | ------------------------ |
| 1   | organizations            |
| 2   | organization_settings    |
| 3   | organization_members     |
| 4   | organization_invitations |
| 5   | roles                    |
| 6   | permissions              |
| 7   | role_permissions         |
| 8   | member_roles             |
| 9   | departments              |
| 10  | department_members       |

### 6.3 Ticket Management

| No. | Table                 |
| --- | --------------------- |
| 11  | ticket_categories     |
| 12  | ticket_counters       |
| 13  | tickets               |
| 14  | ticket_assignments    |
| 15  | ticket_status_history |
| 16  | ticket_comments       |
| 17  | ticket_attachments    |

### 6.4 Operational Management

| No. | Table            |
| --- | ---------------- |
| 18  | sla_policies     |
| 19  | sla_breaches     |
| 20  | notifications    |
| 21  | outbox_events    |
| 22  | audit_logs       |
| 23  | idempotency_keys |

Total proposed custom business tables: 23.

Shield authentication tables and framework migration tracking tables are additional.

---

## 7. Identity and Authentication Tables

CodeIgniter Shield shall manage authentication-related tables.

Expected responsibilities include:

- Global user accounts.
- Authentication identities.
- Password hashes.
- Access tokens.
- Authentication attempt logs.
- Remember-me authentication.
- Platform-level groups and permissions.

The exact authentication table inventory and column types shall be verified against the installed Shield migration files.

ResolveDesk shall not duplicate passwords or authentication tokens in its organization membership tables.

Global users and organization members shall remain separate entities.

---

## 8. Organization Management

### 8.1 organizations

Purpose: Maintain independent tenant organizations.

| Column             | Data Type       | Constraint / Default |
| ------------------ | --------------- | -------------------- |
| id                 | BIGINT UNSIGNED | PK, AI               |
| name               | VARCHAR(150)    | NN                   |
| slug               | VARCHAR(100)    | UQ                   |
| email              | VARCHAR(254)    | NULL                 |
| phone              | VARCHAR(30)     | NULL                 |
| status             | VARCHAR(20)     | ACTIVE               |
| created_by_user_id | INT UNSIGNED    | FK users             |
| created_at         | DATETIME(6)     | NN                   |
| updated_at         | DATETIME(6)     | NN                   |

Allowed statuses:

- ACTIVE
- INACTIVE
- SUSPENDED

Indexes:

- UNIQUE (slug)
- INDEX (status, id)

Organizations containing historical business records shall not be physically deleted through ordinary operations.

### 8.2 organization_settings

Purpose: Maintain organization-specific application settings.

| Column               | Data Type       | Constraint / Default |
| -------------------- | --------------- | -------------------- |
| organization_id      | BIGINT UNSIGNED | PK, FK organizations |
| timezone             | VARCHAR(64)     | UTC                  |
| locale               | VARCHAR(15)     | en                   |
| allow_ticket_reopen  | TINYINT(1)      | 1                    |
| reopen_window_hours  | INT UNSIGNED    | NULL                 |
| attachment_max_bytes | BIGINT UNSIGNED | Configurable         |
| created_at           | DATETIME(6)     | NN                   |
| updated_at           | DATETIME(6)     | NN                   |

Relationship: One organization has one settings record.

A null reopening window represents no time limit, subject to approved organization policy.

### 8.3 organization_members

Purpose: Map global user identities to organizations.

| Column          | Data Type       | Constraint / Default |
| --------------- | --------------- | -------------------- |
| id              | BIGINT UNSIGNED | PK, AI               |
| organization_id | BIGINT UNSIGNED | FK organizations     |
| user_id         | INT UNSIGNED    | FK users             |
| status          | VARCHAR(20)     | ACTIVE               |
| display_name    | VARCHAR(150)    | NULL                 |
| joined_at       | DATETIME(6)     | NN                   |
| created_at      | DATETIME(6)     | NN                   |
| updated_at      | DATETIME(6)     | NN                   |

Constraints:

- UNIQUE (organization_id, user_id)
- UNIQUE (organization_id, id)
- CHECK status belongs to ACTIVE, INACTIVE or SUSPENDED.

Indexes:

- INDEX (user_id, status, organization_id)
- INDEX (organization_id, status)

A single user may belong to multiple organizations.

Role assignments shall reference organization membership rather than the global user identity.

### 8.4 organization_invitations

Purpose: Manage secure organization invitations.

| Column               | Data Type       | Constraint / Default |
| -------------------- | --------------- | -------------------- |
| id                   | BIGINT UNSIGNED | PK, AI               |
| organization_id      | BIGINT UNSIGNED | FK organizations     |
| email                | VARCHAR(254)    | NN                   |
| token_hash           | BINARY(32)      | UQ                   |
| initial_role_id      | BIGINT UNSIGNED | Tenant FK roles      |
| invited_by_member_id | BIGINT UNSIGNED | Tenant FK members    |
| status               | VARCHAR(20)     | PENDING              |
| expires_at           | DATETIME(6)     | NN                   |
| accepted_at          | DATETIME(6)     | NULL                 |
| accepted_by_user_id  | INT UNSIGNED    | NULL, FK users       |
| created_at           | DATETIME(6)     | NN                   |
| updated_at           | DATETIME(6)     | NN                   |

Allowed statuses:

- PENDING
- ACCEPTED
- EXPIRED
- REVOKED

Indexes:

- UNIQUE (token_hash)
- INDEX (organization_id, email, status)
- INDEX (status, expires_at)

Invitation tokens shall be stored as hashes.

Acceptance shall lock the invitation, verify expiration and intended identity, create or reactivate membership according to policy, assign the permitted role and consume the invitation transactionally.

---

## 9. Role-Based Access Control

### 9.1 roles

| Column          | Data Type       | Constraint / Default |
| --------------- | --------------- | -------------------- |
| id              | BIGINT UNSIGNED | PK, AI               |
| organization_id | BIGINT UNSIGNED | FK organizations     |
| name            | VARCHAR(100)    | NN                   |
| code            | VARCHAR(80)     | NN                   |
| description     | VARCHAR(255)    | NULL                 |
| is_system       | TINYINT(1)      | 0                    |
| is_active       | TINYINT(1)      | 1                    |
| created_at      | DATETIME(6)     | NN                   |
| updated_at      | DATETIME(6)     | NN                   |

Constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, code)

Predefined organization roles:

- Organization Admin
- Support Manager
- Support Agent
- Customer

Platform administration shall be managed separately from organization roles.

### 9.2 permissions

Purpose: Maintain the global catalog of supported organization permissions.

| Column      | Data Type       | Constraint |
| ----------- | --------------- | ---------- |
| id          | BIGINT UNSIGNED | PK, AI     |
| code        | VARCHAR(120)    | UQ         |
| module      | VARCHAR(80)     | NN         |
| description | VARCHAR(255)    | NULL       |
| is_active   | TINYINT(1)      | Default 1  |
| created_at  | DATETIME(6)     | NN         |
| updated_at  | DATETIME(6)     | NN         |

Example permission codes:

- organization.manage
- member.invite
- role.manage
- ticket.create
- ticket.view_own
- ticket.view_assigned
- ticket.view_department
- ticket.view_all
- ticket.assign
- ticket.resolve

Organization administrators shall configure roles using the supported permission catalog, not create arbitrary executable permission identifiers.

### 9.3 role_permissions

| Column          | Data Type       | Constraint       |
| --------------- | --------------- | ---------------- |
| organization_id | BIGINT UNSIGNED | FK organizations |
| role_id         | BIGINT UNSIGNED | Tenant FK roles  |
| permission_id   | BIGINT UNSIGNED | FK permissions   |
| created_at      | DATETIME(6)     | NN               |

Primary key:

```sql
PRIMARY KEY (organization_id, role_id, permission_id)
```

Additional index:

- INDEX (permission_id)

### 9.4 member_roles

| Column                | Data Type       | Constraint              |
| --------------------- | --------------- | ----------------------- |
| organization_id       | BIGINT UNSIGNED | FK organizations        |
| member_id             | BIGINT UNSIGNED | Tenant FK members       |
| role_id               | BIGINT UNSIGNED | Tenant FK roles         |
| assigned_by_member_id | BIGINT UNSIGNED | NULL, tenant FK members |
| created_at            | DATETIME(6)     | NN                      |

Primary key:

```sql
PRIMARY KEY (organization_id, member_id, role_id)
```

Additional index:

- INDEX (organization_id, role_id)

Composite foreign keys shall ensure that membership and role belong to the same organization.

---

## 10. Department Management

### 10.1 departments

| Column          | Data Type       | Constraint / Default |
| --------------- | --------------- | -------------------- |
| id              | BIGINT UNSIGNED | PK, AI               |
| organization_id | BIGINT UNSIGNED | FK organizations     |
| name            | VARCHAR(120)    | NN                   |
| code            | VARCHAR(50)     | NN                   |
| description     | TEXT            | NULL                 |
| is_active       | TINYINT(1)      | 1                    |
| created_at      | DATETIME(6)     | NN                   |
| updated_at      | DATETIME(6)     | NN                   |

Constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, code)

### 10.2 department_members

| Column          | Data Type       | Constraint            |
| --------------- | --------------- | --------------------- |
| organization_id | BIGINT UNSIGNED | FK organizations      |
| department_id   | BIGINT UNSIGNED | Tenant FK departments |
| member_id       | BIGINT UNSIGNED | Tenant FK members     |
| is_manager      | TINYINT(1)      | Default 0             |
| created_at      | DATETIME(6)     | NN                    |

Primary key:

```sql
PRIMARY KEY (organization_id, department_id, member_id)
```

Additional index:

- INDEX (organization_id, member_id)

Department management authority shall also require applicable RBAC permissions.

---

## 11. Ticket Category Management

### 11.1 ticket_categories

| Column          | Data Type       | Constraint / Default        |
| --------------- | --------------- | --------------------------- |
| id              | BIGINT UNSIGNED | PK, AI                      |
| organization_id | BIGINT UNSIGNED | FK organizations            |
| department_id   | BIGINT UNSIGNED | NULL, tenant FK departments |
| name            | VARCHAR(120)    | NN                          |
| code            | VARCHAR(50)     | NN                          |
| description     | TEXT            | NULL                        |
| is_active       | TINYINT(1)      | 1                           |
| created_at      | DATETIME(6)     | NN                          |
| updated_at      | DATETIME(6)     | NN                          |

Constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, code)

An inactive category shall not be available for new ticket creation.

Existing ticket relationships shall remain valid.

---

## 12. Ticket Number Management

### 12.1 ticket_counters

| Column          | Data Type         | Constraint       |
| --------------- | ----------------- | ---------------- |
| organization_id | BIGINT UNSIGNED   | FK organizations |
| counter_year    | SMALLINT UNSIGNED | NN               |
| last_number     | BIGINT UNSIGNED   | Default 0        |
| created_at      | DATETIME(6)       | NN               |
| updated_at      | DATETIME(6)       | NN               |

Primary key:

```sql
PRIMARY KEY (organization_id, counter_year)
```

Example records:

| Organization | Year | Last Number |
| -----------: | ---: | ----------: |
|            1 | 2026 |         105 |
|            2 | 2026 |          47 |
|            1 | 2027 |          12 |

Ticket number format:

```text
TKT-2026-000106
```

The numeric portion shall use a minimum width of six digits.

### 12.2 Concurrency-Safe Generation

Within the ticket creation transaction:

1. Ensure the counter row exists using a concurrency-safe operation.
2. Lock the organization-year counter row.
3. Increment the sequence.
4. Persist the incremented sequence.
5. Format the ticket number.
6. Insert the ticket.
7. Commit all required business records together.

Example conceptual SQL:

```sql
INSERT INTO ticket_counters
    (organization_id, counter_year, last_number,
     created_at, updated_at)
VALUES
    (?, ?, 0, UTC_TIMESTAMP(6), UTC_TIMESTAMP(6))
ON DUPLICATE KEY UPDATE
    last_number = last_number;
```

```sql
SELECT last_number
FROM ticket_counters
WHERE organization_id = ?
AND counter_year = ?
FOR UPDATE;
```

The application shall use the same database connection and transaction for counter updates and ticket creation.

Ticket numbers shall not be generated using COUNT or an unprotected MAX query.

---

## 13. Ticket Management

### 13.1 tickets

| Column                | Data Type       | Constraint / Default         |
| --------------------- | --------------- | ---------------------------- |
| id                    | BIGINT UNSIGNED | PK, AI                       |
| organization_id       | BIGINT UNSIGNED | FK organizations             |
| ticket_number         | VARCHAR(40)     | NN                           |
| requester_member_id   | BIGINT UNSIGNED | Tenant FK members            |
| category_id           | BIGINT UNSIGNED | Tenant FK categories         |
| department_id         | BIGINT UNSIGNED | NULL, tenant FK departments  |
| assigned_member_id    | BIGINT UNSIGNED | NULL, tenant FK members      |
| subject               | VARCHAR(200)    | NN                           |
| description           | TEXT            | NN                           |
| priority              | VARCHAR(15)     | MEDIUM                       |
| status                | VARCHAR(20)     | OPEN                         |
| version               | INT UNSIGNED    | Default 1                    |
| sla_policy_id         | BIGINT UNSIGNED | NULL, tenant FK SLA policies |
| first_response_due_at | DATETIME(6)     | NULL                         |
| resolution_due_at     | DATETIME(6)     | NULL                         |
| first_responded_at    | DATETIME(6)     | NULL                         |
| resolved_at           | DATETIME(6)     | NULL                         |
| closed_at             | DATETIME(6)     | NULL                         |
| resolution_summary    | TEXT            | NULL                         |
| created_at            | DATETIME(6)     | NN                           |
| updated_at            | DATETIME(6)     | NN                           |

Unique constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, ticket_number)

Allowed priorities:

- LOW
- MEDIUM
- HIGH
- URGENT

Allowed statuses:

- OPEN
- ASSIGNED
- IN_PROGRESS
- ON_HOLD
- RESOLVED
- CLOSED
- REOPENED

Initial indexes:

- INDEX (organization_id, created_at, id)
- INDEX (organization_id, status, created_at, id)
- INDEX (organization_id, assigned_member_id, status, id)
- INDEX (organization_id, requester_member_id, created_at, id)
- INDEX (organization_id, department_id, status, id)
- INDEX (organization_id, resolution_due_at)
- INDEX (organization_id, first_response_due_at)

All member references shall enforce tenant membership through composite foreign keys.

The current assignment and status history shall be updated transactionally.

The ticket version shall be incremented on conflicting mutable operations.

---

## 14. Ticket Assignment History

### 14.1 ticket_assignments

| Column                | Data Type       | Constraint        |
| --------------------- | --------------- | ----------------- |
| id                    | BIGINT UNSIGNED | PK, AI            |
| organization_id       | BIGINT UNSIGNED | FK organizations  |
| ticket_id             | BIGINT UNSIGNED | Tenant FK tickets |
| assigned_member_id    | BIGINT UNSIGNED | Tenant FK members |
| assigned_by_member_id | BIGINT UNSIGNED | Tenant FK members |
| remarks               | TEXT            | NULL              |
| assigned_at           | DATETIME(6)     | NN                |
| ended_at              | DATETIME(6)     | NULL              |

A null ended_at indicates an active assignment.

To enforce one active assignment per ticket, the proposed design uses a nullable generated column:

```sql
active_ticket_id BIGINT UNSIGNED
GENERATED ALWAYS AS (
    CASE
        WHEN ended_at IS NULL THEN ticket_id
        ELSE NULL
    END
) PERSISTENT
```

Unique constraint:

```sql
UNIQUE (organization_id, active_ticket_id)
```

Historical ended assignments may coexist because their generated value is NULL.

Indexes:

- INDEX (organization_id, ticket_id, assigned_at, id)
- INDEX (organization_id, assigned_member_id, ended_at)

Ticket reassignment shall close the previous active assignment and create the new assignment within a single transaction.

The current tickets.assigned_member_id shall match the active assignment.

This consistency requirement shall be verified through service-level integration tests.

---

## 15. Ticket Status History

### 15.1 ticket_status_history

| Column               | Data Type       | Constraint        |
| -------------------- | --------------- | ----------------- |
| id                   | BIGINT UNSIGNED | PK, AI            |
| organization_id      | BIGINT UNSIGNED | FK organizations  |
| ticket_id            | BIGINT UNSIGNED | Tenant FK tickets |
| previous_status      | VARCHAR(20)     | NULL              |
| new_status           | VARCHAR(20)     | NN                |
| changed_by_member_id | BIGINT UNSIGNED | Tenant FK members |
| remarks              | TEXT            | NULL              |
| ticket_version       | INT UNSIGNED    | NN                |
| created_at           | DATETIME(6)     | NN                |

Constraints:

- UNIQUE (organization_id, ticket_id, ticket_version)

Indexes:

- INDEX (organization_id, ticket_id, created_at, id)

The initial ticket creation history may have a null previous_status.

Status history shall not be modified by ordinary application operations.

---

## 16. Ticket Comments

### 16.1 ticket_comments

| Column           | Data Type       | Constraint / Default |
| ---------------- | --------------- | -------------------- |
| id               | BIGINT UNSIGNED | PK, AI               |
| organization_id  | BIGINT UNSIGNED | FK organizations     |
| ticket_id        | BIGINT UNSIGNED | Tenant FK tickets    |
| author_member_id | BIGINT UNSIGNED | Tenant FK members    |
| visibility       | VARCHAR(15)     | PUBLIC               |
| body             | MEDIUMTEXT      | NN                   |
| created_at       | DATETIME(6)     | NN                   |

Visibility:

- PUBLIC
- INTERNAL

Constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, ticket_id, id)

Indexes:

- INDEX (organization_id, ticket_id, created_at, id)
- INDEX (organization_id, ticket_id, visibility, created_at)

Internal notes shall be excluded from customer-facing queries and serializers.

---

## 17. Ticket Attachments

### 17.1 ticket_attachments

| Column                | Data Type       | Constraint        |
| --------------------- | --------------- | ----------------- |
| id                    | BIGINT UNSIGNED | PK, AI            |
| organization_id       | BIGINT UNSIGNED | FK organizations  |
| ticket_id             | BIGINT UNSIGNED | Tenant FK tickets |
| comment_id            | BIGINT UNSIGNED | NULL              |
| uploaded_by_member_id | BIGINT UNSIGNED | Tenant FK members |
| original_name         | VARCHAR(255)    | NN                |
| storage_key           | VARCHAR(255)    | UQ                |
| mime_type             | VARCHAR(120)    | NN                |
| size_bytes            | BIGINT UNSIGNED | NN                |
| sha256                | BINARY(32)      | NULL              |
| created_at            | DATETIME(6)     | NN                |

Required comment relationship:

```sql
FOREIGN KEY (organization_id, ticket_id, comment_id)
REFERENCES ticket_comments (organization_id, ticket_id, id)
```

This ensures an attachment cannot reference a comment from another tenant or another ticket.

Indexes:

- INDEX (organization_id, ticket_id)
- INDEX (organization_id, ticket_id, comment_id)

Files shall be stored outside the public web root.

Attachment visibility shall inherit applicable ticket and comment permissions.

---

## 18. SLA Management

### 18.1 sla_policies

| Column                 | Data Type       | Constraint / Default |
| ---------------------- | --------------- | -------------------- |
| id                     | BIGINT UNSIGNED | PK, AI               |
| organization_id        | BIGINT UNSIGNED | FK organizations     |
| name                   | VARCHAR(120)    | NN                   |
| priority               | VARCHAR(15)     | NN                   |
| first_response_minutes | INT UNSIGNED    | Positive             |
| resolution_minutes     | INT UNSIGNED    | Positive             |
| is_active              | TINYINT(1)      | 1                    |
| created_at             | DATETIME(6)     | NN                   |
| updated_at             | DATETIME(6)     | NN                   |

Constraints:

- UNIQUE (organization_id, id)
- UNIQUE (organization_id, priority)

The initial design supports one current policy per organization and priority.

Ticket deadlines shall be persisted when the policy is applied.

Existing ticket deadlines shall not automatically change when the current policy is edited.

Policy versioning and reopening behavior shall be finalized before SLA implementation.

### 18.2 sla_breaches

| Column                    | Data Type       | Constraint              |
| ------------------------- | --------------- | ----------------------- |
| id                        | BIGINT UNSIGNED | PK, AI                  |
| organization_id           | BIGINT UNSIGNED | FK organizations        |
| ticket_id                 | BIGINT UNSIGNED | Tenant FK tickets       |
| breach_type               | VARCHAR(30)     | NN                      |
| deadline_at               | DATETIME(6)     | NN                      |
| detected_at               | DATETIME(6)     | NN                      |
| acknowledged_at           | DATETIME(6)     | NULL                    |
| acknowledged_by_member_id | BIGINT UNSIGNED | NULL, tenant FK members |

Breach types:

- FIRST_RESPONSE
- RESOLUTION

Constraints:

- UNIQUE (organization_id, ticket_id, breach_type, deadline_at)

Indexes:

- INDEX (organization_id, detected_at)
- INDEX (organization_id, breach_type, detected_at)

The unique constraint prevents repeated monitoring operations from recording the same deadline breach multiple times.

---

## 19. Notification Management

### 19.1 notifications

| Column              | Data Type       | Constraint              |
| ------------------- | --------------- | ----------------------- |
| id                  | BIGINT UNSIGNED | PK, AI                  |
| organization_id     | BIGINT UNSIGNED | FK organizations        |
| recipient_member_id | BIGINT UNSIGNED | Tenant FK members       |
| event_key           | VARCHAR(120)    | NN                      |
| type                | VARCHAR(80)     | NN                      |
| title               | VARCHAR(200)    | NN                      |
| message             | TEXT            | NN                      |
| related_ticket_id   | BIGINT UNSIGNED | NULL, tenant FK tickets |
| read_at             | DATETIME(6)     | NULL                    |
| created_at          | DATETIME(6)     | NN                      |

Constraints:

- UNIQUE (organization_id, recipient_member_id, event_key)

Indexes:

- INDEX (organization_id, recipient_member_id, read_at, created_at)
- INDEX (organization_id, recipient_member_id, created_at, id)

The event key shall support idempotent in-application notification processing.

### 19.2 outbox_events

| Column          | Data Type       | Constraint / Default   |
| --------------- | --------------- | ---------------------- |
| id              | BIGINT UNSIGNED | PK, AI                 |
| organization_id | BIGINT UNSIGNED | NULL, FK organizations |
| event_type      | VARCHAR(120)    | NN                     |
| entity_type     | VARCHAR(80)     | NN                     |
| entity_id       | VARCHAR(80)     | NN                     |
| payload         | JSON            | NN                     |
| status          | VARCHAR(20)     | PENDING                |
| attempts        | INT UNSIGNED    | 0                      |
| available_at    | DATETIME(6)     | NN                     |
| claim_token     | VARCHAR(100)    | NULL                   |
| locked_until    | DATETIME(6)     | NULL                   |
| processed_at    | DATETIME(6)     | NULL                   |
| last_error      | TEXT            | NULL                   |
| created_at      | DATETIME(6)     | NN                     |
| updated_at      | DATETIME(6)     | NN                     |

Allowed statuses:

- PENDING
- PROCESSING
- PROCESSED
- FAILED

Indexes:

- INDEX (status, available_at, id)
- INDEX (status, locked_until)
- INDEX (organization_id, created_at)

A null organization_id shall be permitted only for explicitly platform-level events.

An event shall be claimed atomically before processing.

Completion updates shall verify the current claim token to prevent stale workers from overwriting a newer claim.

Outbox payloads shall exclude raw passwords, access tokens and reusable authentication secrets.

---

## 20. Audit Management

### 20.1 audit_logs

| Column          | Data Type       | Constraint             |
| --------------- | --------------- | ---------------------- |
| id              | BIGINT UNSIGNED | PK, AI                 |
| organization_id | BIGINT UNSIGNED | NULL, FK organizations |
| actor_user_id   | INT UNSIGNED    | NULL, FK users         |
| actor_type      | VARCHAR(20)     | NN                     |
| action          | VARCHAR(120)    | NN                     |
| entity_type     | VARCHAR(80)     | NN                     |
| entity_id       | VARCHAR(80)     | NULL                   |
| before_values   | JSON            | NULL                   |
| after_values    | JSON            | NULL                   |
| metadata        | JSON            | NULL                   |
| request_id      | VARCHAR(100)    | NULL                   |
| created_at      | DATETIME(6)     | NN                     |

Actor types may include USER, PLATFORM_ADMIN and SYSTEM.

Indexes:

- INDEX (organization_id, created_at, id)
- INDEX (organization_id, entity_type, entity_id, created_at)
- INDEX (actor_user_id, created_at)
- INDEX (request_id)

Platform-level events may have a null organization_id.

System-generated operations may have a null actor_user_id.

Audit records shall be append-only through ordinary application operations.

Sensitive fields shall be redacted before persistence.

---

## 21. API Idempotency

### 21.1 idempotency_keys

| Column          | Data Type         | Constraint        |
| --------------- | ----------------- | ----------------- |
| id              | BIGINT UNSIGNED   | PK, AI            |
| organization_id | BIGINT UNSIGNED   | FK organizations  |
| actor_member_id | BIGINT UNSIGNED   | Tenant FK members |
| operation       | VARCHAR(100)      | NN                |
| key_hash        | BINARY(32)        | NN                |
| request_hash    | BINARY(32)        | NN                |
| status          | VARCHAR(20)       | NN                |
| resource_id     | BIGINT UNSIGNED   | NULL              |
| response_status | SMALLINT UNSIGNED | NULL              |
| response_body   | JSON              | NULL              |
| expires_at      | DATETIME(6)       | NN                |
| created_at      | DATETIME(6)       | NN                |
| updated_at      | DATETIME(6)       | NN                |

Constraints:

```sql
UNIQUE (
    organization_id,
    actor_member_id,
    operation,
    key_hash
)
```

Indexes:

- INDEX (expires_at)

Supported states shall initially include PROCESSING and COMPLETED.

For transactional creation endpoints, concurrent requests shall coordinate using the unique key and database transaction.

An identical completed request may replay the previous result only after current authorization is verified.

Reuse of the same key with a different request hash shall be rejected.

Stored responses shall not include reusable credentials or unauthorized information.

---

## 22. Entity Relationship Diagram

### 22.1 Organization and Authorization

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERS : joins
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : contains
    ORGANIZATIONS ||--|| ORGANIZATION_SETTINGS : configures
    ORGANIZATIONS ||--o{ ORGANIZATION_INVITATIONS : creates
    ORGANIZATIONS ||--o{ ROLES : defines
    ORGANIZATION_MEMBERS ||--o{ MEMBER_ROLES : receives
    ROLES ||--o{ MEMBER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : includes
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : grants
    ORGANIZATIONS ||--o{ DEPARTMENTS : owns
    DEPARTMENTS ||--o{ DEPARTMENT_MEMBERS : contains
    ORGANIZATION_MEMBERS ||--o{ DEPARTMENT_MEMBERS : joins
```

### 22.2 Ticket Management

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ TICKETS : owns
    ORGANIZATIONS ||--o{ TICKET_COUNTERS : maintains
    ORGANIZATIONS ||--o{ TICKET_CATEGORIES : defines
    TICKET_CATEGORIES ||--o{ TICKETS : classifies
    ORGANIZATION_MEMBERS ||--o{ TICKETS : requests
    TICKETS ||--o{ TICKET_ASSIGNMENTS : assigned
    TICKETS ||--o{ TICKET_STATUS_HISTORY : tracks
    TICKETS ||--o{ TICKET_COMMENTS : contains
    TICKETS ||--o{ TICKET_ATTACHMENTS : contains
    TICKET_COMMENTS o|--o{ TICKET_ATTACHMENTS : includes
    SLA_POLICIES o|--o{ TICKETS : governs
    TICKETS ||--o{ SLA_BREACHES : records
```

### 22.3 Operational Management

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ SLA_POLICIES : configures
    ORGANIZATION_MEMBERS ||--o{ NOTIFICATIONS : receives
    ORGANIZATIONS o|--o{ OUTBOX_EVENTS : produces
    ORGANIZATIONS o|--o{ AUDIT_LOGS : records
    USERS o|--o{ AUDIT_LOGS : performs
    ORGANIZATIONS ||--o{ IDEMPOTENCY_KEYS : scopes
    ORGANIZATION_MEMBERS ||--o{ IDEMPOTENCY_KEYS : submits
```

---

## 23. Database-Level Tenant Isolation Example

Consider two independent organizations.

| Organization | Category ID | Category |
| ------------ | ----------: | -------- |
| Company A    |         101 | Hardware |
| Company B    |         202 | Software |

The following composite foreign key shall be applied to the tickets table:

```sql
CONSTRAINT fk_tickets_tenant_category
FOREIGN KEY (organization_id, category_id)
REFERENCES ticket_categories (organization_id, id)
ON DELETE RESTRICT
ON UPDATE RESTRICT
```

An organization A ticket attempting to reference organization B category ID 202 shall be rejected by the database.

The same principle shall apply to:

- Membership and role relationships.
- Department membership.
- Ticket requester and assignee relationships.
- Ticket assignments.
- Status history.
- Comments.
- Attachments.
- SLA breaches.
- Notification recipients.

---

## 24. Optimistic Locking

Ticket updates shall require the expected record version.

```sql
UPDATE tickets
SET
    subject = ?,
    version = version + 1,
    updated_at = UTC_TIMESTAMP(6)
WHERE id = ?
AND organization_id = ?
AND version = ?;
```

If the submitted version is stale, the update shall fail without overwriting newer information.

Resource authorization shall occur before revealing conflict information.

The same concurrency strategy shall apply to relevant assignment and status transition operations.

---

## 25. Transaction Strategy

| Operation                  | Transaction Scope                                                    |
| -------------------------- | -------------------------------------------------------------------- |
| Organization creation      | Organization, settings, roles and initial admin membership           |
| Invitation acceptance      | Invitation, membership, initial role and audit                       |
| Role assignment            | Membership-role relationship and audit                               |
| Ticket creation            | Counter, ticket, status history, audit and applicable outbox         |
| Ticket assignment          | Assignment history, ticket version, status changes, audit and outbox |
| Ticket resolution          | Ticket, status history, SLA updates, audit and outbox                |
| SLA breach detection       | Breach record and applicable outbox                                  |
| Idempotent ticket creation | Idempotency record and all ticket creation changes                   |

All participating database operations shall use the same connection.

Transactions shall remain short.

External email delivery and filesystem writes shall not be treated as atomic database operations.

---

## 26. Foreign Key and Deletion Strategy

Default business relationship behavior:

```sql
ON DELETE RESTRICT
ON UPDATE RESTRICT
```

Exceptions shall require explicit documentation.

Business records containing operational history shall be retained.

Organizations, memberships, categories and departments shall normally be deactivated rather than deleted.

Association records may be removed through authorized operations with appropriate audit logging.

Retention-related physical deletion shall be performed only through an approved maintenance or privacy procedure.

Foreign key checks shall not be disabled during ordinary application operations.

---

## 27. Indexing Strategy

Indexes shall be selected according to actual query patterns.

Primary query categories:

- Tenant-scoped ticket listings.
- Requester ticket history.
- Assigned agent ticket queues.
- Department-based filtering.
- Status and priority filtering.
- SLA deadline monitoring.
- Unread notification retrieval.
- Pending outbox processing.
- Audit record filtering.

Example:

```sql
CREATE INDEX idx_tickets_org_status_created
ON tickets (
    organization_id,
    status,
    created_at,
    id
);
```

Query execution plans shall be reviewed using EXPLAIN.

Additional indexes shall be introduced only when justified by database query patterns or measured performance.

All foreign key columns shall have compatible supporting indexes.

---

## 28. Database Migration Strategy

Migrations shall be version-controlled and introduced incrementally.

### Migration Group 1 — Authentication

- Install CodeIgniter Shield.
- Verify the installed authentication schema.
- Execute required authentication migrations.

### Migration Group 2 — Organization and RBAC

1. organizations
2. organization_settings
3. organization_members
4. permissions
5. roles
6. role_permissions
7. member_roles
8. organization_invitations

### Migration Group 3 — Departments

1. departments
2. department_members
3. ticket_categories

### Migration Group 4 — SLA Configuration and Tickets

1. sla_policies
2. ticket_counters
3. tickets
4. ticket_assignments
5. ticket_status_history

The basic SLA policy table is created before tickets because tickets reference it. SLA processing functionality may be implemented later.

### Migration Group 5 — Supporting Ticket Operations

1. ticket_comments
2. ticket_attachments
3. sla_breaches

### Migration Group 6 — Operational Infrastructure

1. notifications
2. outbox_events
3. audit_logs
4. idempotency_keys

Audit and outbox tables shall be introduced before the first business operations that depend on them. The listed groups represent schema dependencies rather than a mandatory feature delivery order.

Migrations shall not silently modify existing production data.

Destructive migrations shall require backup and recovery planning.

Rollback procedures shall account for the fact that MariaDB schema-changing statements may implicitly commit transactions.

---

## 29. Database Seeding Strategy

Seeders shall support:

- Platform administration setup.
- Permission catalog.
- Default organization role templates.
- Development organizations.
- Development users.
- Example departments.
- Example ticket categories.
- Example SLA policies.

Production seeders shall not create predictable passwords.

Demo data seeders shall be restricted to authorized development and testing environments.

Reference data seeders shall be repeatable where appropriate.

---

## 30. Database Testing Strategy

The database test suite shall verify:

| Test                                   | Expected Behavior             |
| -------------------------------------- | ----------------------------- |
| Duplicate organization slug            | Rejected                      |
| Duplicate organization membership      | Rejected                      |
| Cross-tenant role assignment           | Rejected                      |
| Cross-tenant department membership     | Rejected                      |
| Cross-tenant ticket category           | Rejected                      |
| Cross-tenant assignment                | Rejected                      |
| Cross-ticket attachment comment        | Rejected                      |
| Duplicate ticket number                | Rejected                      |
| Concurrent ticket generation           | Unique ticket numbers         |
| Multiple active assignments            | Rejected                      |
| Invalid ticket status                  | Rejected                      |
| Invalid ticket priority                | Rejected                      |
| Failed ticket transaction              | Complete rollback             |
| Stale ticket version                   | Update rejected               |
| Duplicate SLA breach                   | Rejected                      |
| Duplicate idempotency key              | Controlled replay or conflict |
| Development database access from tests | Rejected                      |

Tests involving database constraints, row locks and concurrent writes shall run against MariaDB.

Before destructive tests are introduced, test-process credential isolation shall be strengthened and independently verified.

---

## 31. Backup and Recovery

The production database shall support:

- Scheduled backups.
- Secure backup storage.
- Restricted backup access.
- Documented restoration procedures.
- Periodic restore verification.
- Monitoring of failed backup operations.

Initial proposed recovery targets:

- Recovery Point Objective: 24 hours.
- Recovery Time Objective: 4 hours.

These targets require validation against the selected hosting environment.

---

## 32. Outstanding Decisions

The following items require confirmation before implementation:

- Final Shield authentication schema.
- Invitation expiration and account activation rules.
- Organization administrator delegation rules.
- Ticket reopening and assignment policies.
- SLA policy versioning and reopened ticket deadlines.
- Attachment storage quotas.
- Notification retention periods.
- Audit retention periods.
- Idempotency key expiration.
- Production database privileges.
- Exact index selection based on performance testing.

The proposed constraints, data types, generated columns and migration dependencies shall be validated against the actual MariaDB environment.

---

## 33. References

- ResolveDesk Software Requirements Specification.
- ResolveDesk High-Level Design.
- ResolveDesk Low-Level Design.
- MariaDB documentation: https://mariadb.com/docs/server/
- CodeIgniter Shield: https://github.com/codeigniter4/shield

---

## 34. Revision History

| Version | Date             | Description                                                                                                                         |
| ------- | ---------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial database schema, 23 proposed business tables, entity relationships, constraints, transaction strategy and migration design. |

**End of Document**
