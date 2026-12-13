# Security Design Specification

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property         | Details                                                                                       |
| ---------------- | --------------------------------------------------------------------------------------------- |
| Document Version | 1.0                                                                                           |
| Status           | Draft                                                                                         |
| Date             | 13 December 2026                                                                              |
| Architecture     | Modular Monolith                                                                              |
| Authentication   | CodeIgniter Shield                                                                            |
| Authorization    | Organization-Scoped RBAC                                                                      |
| Security Model   | Defense in Depth                                                                              |
| Tenancy          | Shared Database, Shared Schema                                                                |
| References       | requirements.md, high-level-design.md, low-level-design.md, database-design.md, api-design.md |

---

## 1. Purpose

This document defines the proposed security architecture, security controls, access policies, threat mitigation strategies and security testing requirements for ResolveDesk.

Security shall be integrated throughout the software development lifecycle rather than introduced only before production deployment.

All proposed security controls shall be implemented and verified incrementally.

---

## 2. Security Objectives

ResolveDesk shall protect the following fundamental security properties.

### 2.1 Confidentiality

- Prevent unauthorized information disclosure.
- Protect organization-specific data.
- Protect authentication credentials.
- Restrict access to private attachments.
- Prevent disclosure of internal support notes.

### 2.2 Integrity

- Prevent unauthorized data modifications.
- Maintain database consistency.
- Prevent duplicate business operations.
- Preserve historical records.
- Protect audit information.

### 2.3 Availability

- Limit abusive requests.
- Prevent excessive resource consumption.
- Maintain backup and recovery procedures.
- Handle application and infrastructure failures safely.

### 2.4 Accountability

- Identify actors responsible for important operations.
- Maintain security and business audit records.
- Support investigation of unauthorized access attempts.

---

## 3. Security Design Principles

- Defense in depth.
- Least privilege.
- Default-deny authorization.
- Secure defaults.
- Fail-closed access control.
- Explicit trust boundaries.
- Server-side validation.
- Separation of responsibilities.
- Minimum sensitive data exposure.
- Secure software development lifecycle.
- Continuous security testing.

The application shall not assume that an authenticated user is automatically authorized to access every resource.

---

## 4. Protected Assets

| Asset                         | Security Classification |
| ----------------------------- | ----------------------- |
| Password hashes               | Highly confidential     |
| API access tokens             | Highly confidential     |
| Session identifiers           | Highly confidential     |
| Database credentials          | Highly confidential     |
| Password reset credentials    | Highly confidential     |
| Invitation credentials        | Highly confidential     |
| Organization business records | Confidential            |
| Ticket descriptions           | Confidential            |
| Internal support notes        | Restricted              |
| Ticket attachments            | Confidential            |
| Audit logs                    | Restricted              |
| User contact information      | Confidential            |
| Public application assets     | Public                  |

Sensitive information shall be disclosed only to appropriately authorized actors.

---

## 5. Trust Boundaries

The following boundaries shall be explicitly protected:

1. Browser or API client to application server.
2. Unauthenticated request to authenticated application.
3. Authenticated identity to organization membership.
4. Organization membership to authorized business resource.
5. Application to database.
6. Application to private file storage.
7. Application to external email provider.
8. Application to background processing.
9. Source repository to CI environment.
10. CI environment to production deployment.

Client-controlled values shall be treated as untrusted input.

Internal services shall not bypass required authorization solely because they operate within the same application.

---

## 6. Threat Modeling

The project shall use the STRIDE threat classification model to identify potential security risks.

| Threat                 | ResolveDesk Example                       | Mitigation                         |
| ---------------------- | ----------------------------------------- | ---------------------------------- |
| Spoofing               | Impersonating another user                | Secure authentication              |
| Tampering              | Unauthorized ticket modification          | Authorization and integrity checks |
| Repudiation            | Denying responsibility for an action      | Audit logging                      |
| Information Disclosure | Reading another organization's ticket     | Tenant isolation                   |
| Denial of Service      | Excessive API requests                    | Rate and resource limits           |
| Elevation of Privilege | Agent obtaining administrator permissions | Delegation restrictions            |

Threat models shall be reviewed when new modules or external integrations are introduced.

---

## 7. Authentication Security

### 7.1 Authentication Component

CodeIgniter Shield shall be used for established authentication mechanisms.

The project shall avoid unnecessary custom authentication cryptography.

### 7.2 Web Authentication

The web application shall use session-based authentication.

Authentication shall verify:

- User credentials.
- Account status.
- Applicable account verification requirements.
- Authentication rate limits.

Successful authentication shall establish a secure session.

### 7.3 Password Security

Passwords shall:

- Be hashed using supported secure password hashing mechanisms.
- Never be stored in plaintext.
- Never be written to application logs.
- Never be returned through API responses.
- Be transmitted securely in production.

Proposed initial password policy:

- Minimum length of 15 characters for password-only authentication.
- Support passwords of at least 64 characters.
- Permit passphrases.
- Reject commonly used or compromised passwords using an appropriate validation mechanism.
- Avoid mandatory periodic password changes unless compromise is suspected.
- Avoid unnecessary character composition restrictions.

The final policy shall be configured and tested against the installed authentication package.

### 7.4 Password Reset Security

Password recovery shall:

- Use unpredictable reset credentials.
- Enforce credential expiration.
- Prevent credential reuse.
- Apply request rate limiting.
- Avoid unnecessary account enumeration.
- Invalidate existing sessions and access tokens as required by the recovery policy.

Reset credentials shall not be written to ordinary application logs.

### 7.5 Account Status

Inactive, suspended or deleted accounts shall not be permitted to perform protected operations.

Account status shall be checked during protected requests rather than exclusively at login.

### 7.6 Multi-Factor Authentication

Multi-factor authentication is a planned security enhancement.

Priority shall be given to:

- Platform administrators.
- Organization administrators.
- Accounts with sensitive permissions.

Mandatory administrator MFA shall be evaluated before public production deployment.

---

## 8. Session Security

### 8.1 Session Protection

Sessions shall use established framework mechanisms.

Session identifiers shall:

- Be unpredictable.
- Be regenerated after successful authentication.
- Be regenerated when required after privilege changes.
- Be invalidated during logout.
- Not be transmitted through URLs.

### 8.2 Cookie Security

| Cookie Attribute | Proposed Configuration                                    |
| ---------------- | --------------------------------------------------------- |
| HttpOnly         | Enabled for session cookies                               |
| Secure           | Enabled in HTTPS production                               |
| SameSite         | Lax, unless stricter or alternative behavior is justified |
| Domain           | Restricted to required application hosts                  |
| Path             | Appropriate application scope                             |

Production cookie configuration shall be validated through actual HTTP responses.

### 8.3 Session Expiration

Proposed initial limits:

- Idle timeout: 30 minutes.
- Absolute authenticated session lifetime: 12 hours.
- Additional verification for sensitive administrative actions.

These limits shall be implemented explicitly where framework configuration does not provide the required behavior.

### 8.4 Session Invalidation

Session invalidation shall be considered for:

- Logout.
- Password reset.
- Account suspension.
- Suspected account compromise.
- Administrative session revocation.

Organization membership and permissions shall be revalidated during protected operations.

---

## 9. API Token Security

### 9.1 Token Architecture

External API access shall use revocable opaque access tokens through CodeIgniter Shield.

Custom JWT authentication is not required for the initial release.

### 9.2 Token Transmission

Tokens shall be transmitted using the Authorization header.

```http
Authorization: Bearer <access-token>
```

Tokens shall not be transmitted through query strings.

Production token transmission shall require HTTPS.

### 9.3 Token Storage

- Store only protected token representations supported by the authentication package.
- Never persist reusable plaintext access tokens unnecessarily.
- Display newly issued token secrets only when required.
- Do not expose token secrets through token listing endpoints.
- Restrict access to token metadata.

### 9.4 Token Lifecycle

The application shall support:

- Authorized token issuance.
- Token identification.
- Token expiration.
- Individual token revocation.
- Revocation after relevant account security events.

A configurable initial token lifetime of 30 days is proposed.

Expiration enforcement shall be explicitly verified. It shall not be assumed to exist merely because token authentication is enabled.

### 9.5 Token Authorization

Token authentication shall identify the user.

Every organization-scoped request shall still verify:

- Account status.
- Organization status.
- Active membership.
- Effective permissions.
- Resource ownership and visibility.
- Applicable token abilities.

Token abilities shall restrict access and shall not independently grant organization permissions.

---

## 10. Multi-Tenant Security

### 10.1 Tenant Isolation Model

ResolveDesk shall use a shared database and shared schema.

Tenant isolation shall be enforced through multiple application and database controls.

Organization-owned data shall include an organization identifier.

### 10.2 Trusted Tenant Context

Tenant context shall be resolved using:

- Authenticated user identity.
- Requested organization identifier.
- Verified organization status.
- Verified organization membership.
- Membership status.

Client-submitted organization identifiers shall act only as selectors.

They shall never establish authorization independently.

### 10.3 Tenant Context Resolution

1. Authenticate the request.
2. Validate user account status.
3. Resolve the requested organization.
4. Validate organization status.
5. Locate the user's organization membership.
6. Verify active membership.
7. Establish immutable tenant context.
8. Resolve applicable permissions.
9. Reject requests when the required context cannot be established.

### 10.4 Tenant-Scoped Database Queries

Unsafe query:

```sql
SELECT *
FROM tickets
WHERE id = ?;
```

Required tenant-scoped query:

```sql
SELECT *
FROM tickets
WHERE id = ?
AND organization_id = ?;
```

Both parameters shall be safely bound.

The organization identifier shall originate from verified tenant context.

### 10.5 Database Relationship Security

Tenant-owned relationships shall use composite foreign keys where applicable.

```sql
FOREIGN KEY (organization_id, category_id)
REFERENCES ticket_categories (organization_id, id)
```

These constraints shall prevent invalid cross-tenant relationships.

They do not prevent unauthorized SELECT operations. Application authorization remains mandatory.

### 10.6 Isolation Beyond the Database

Tenant isolation shall also apply to:

- File storage.
- Cache entries.
- Reports.
- Search results.
- Pagination counts.
- Notifications.
- Background jobs.
- Exports.
- Audit queries.

### 10.7 Suspended Organizations

Normal operations shall be rejected for suspended organizations.

Any permitted recovery or administrative operation shall use a separately authorized path.

---

## 11. Authorization Architecture

### 11.1 Authorization Layers

ResolveDesk shall enforce:

1. Authentication.
2. Platform-level authorization where applicable.
3. Organization membership validation.
4. Organization-scoped role permissions.
5. Resource-level authorization.
6. Operation-specific business rules.

### 11.2 Role-Based Access Control

Organization permissions shall be assigned through roles associated with organization memberships.

The application shall maintain an approved permission catalog.

Organization administrators may configure role assignments within their delegated authority.

### 11.3 Effective Permissions

Effective permissions shall be calculated from active roles assigned to an active organization membership.

Multiple roles shall initially provide the union of their permitted permissions.

Inactive roles and permissions shall not grant access.

### 11.4 Resource Policies

A valid permission does not automatically authorize access to every resource.

Resource policies shall evaluate:

- Organization ownership.
- Requester ownership.
- Assigned agent.
- Department membership.
- Resource status.
- Requested operation.

### 11.5 Default-Deny Policy

When an authorization decision cannot be established, access shall be denied.

Unrecognized permissions shall not grant access.

Missing tenant context shall not result in unscoped database operations.

---

## 12. Proposed Role and Access Matrix

The following matrix represents initial role templates. Actual access shall depend on configured permissions and resource policies.

| Operation                    | Platform Admin | Org Admin | Manager    | Agent        | Customer          |
| ---------------------------- | -------------- | --------- | ---------- | ------------ | ----------------- |
| Create organization          | Yes            | No        | No         | No           | No                |
| Suspend organization         | Yes            | No        | No         | No           | No                |
| Manage organization settings | No\*           | Yes       | No         | No           | No                |
| Manage organization members  | No\*           | Yes       | No         | No           | No                |
| Manage roles                 | No\*           | Yes       | No         | No           | No                |
| Manage departments           | No\*           | Yes       | Scoped     | No           | No                |
| Create ticket                | No\*           | Yes       | Yes        | Yes          | Yes               |
| View organization tickets    | No\*           | All       | Department | Assigned/own | Own               |
| Assign ticket                | No\*           | Yes       | Scoped     | No           | No                |
| Resolve ticket               | No\*           | Permitted | Scoped     | Assigned     | No                |
| Close ticket                 | No\*           | Permitted | Scoped     | No           | Own, if permitted |
| Reopen ticket                | No\*           | Permitted | Scoped     | Permitted    | Own, if eligible  |
| Add internal notes           | No\*           | Yes       | Scoped     | Scoped       | No                |
| View reports                 | Platform only  | Yes       | Scoped     | Limited      | No                |
| View organization audit logs | No\*           | Permitted | No         | No           | No                |

\*Platform administrators do not receive automatic access to tenant business data.

Any exceptional platform support access shall require a separate authorization policy and audit trail.

---

## 13. Privilege Escalation Prevention

Role and membership management shall prevent users from granting unauthorized privileges.

Required controls:

- Restrict permissions to the supported organization catalog.
- Reject platform permissions in organization role assignments.
- Enforce permission delegation boundaries.
- Prevent unauthorized self-promotion.
- Protect system-defined roles.
- Preserve at least one authorized organization administrator.
- Prevent unauthorized modification of protected memberships.
- Audit sensitive role and permission changes.

Permission changes shall take effect according to a documented authorization freshness policy.

The initial implementation shall favor current database-backed permission checks over long-lived permission snapshots.

---

## 14. IDOR and BOLA Protection

Insecure Direct Object Reference and Broken Object Level Authorization risks shall be addressed across all resource endpoints.

Example:

```http
GET /api/v1/organizations/company-a/tickets/101
```

Changing the ticket identifier shall not allow unauthorized access.

The application shall verify:

1. Authentication.
2. Organization membership.
3. Tenant ownership of the requested ticket.
4. Required viewing permissions.
5. Resource-level visibility.

The same controls shall apply to updates, assignments, comments, downloads, reports and exports.

Cross-tenant resource requests shall normally return a generic 404 response.

Predictable numeric identifiers shall not be considered a substitute for authorization.

---

## 15. SQL Injection Prevention

All externally supplied values shall use safe parameter binding or appropriately configured framework query mechanisms.

Unsafe conceptual example:

```php
$sql = "SELECT * FROM tickets WHERE id = " . $id;
```

Preferred conceptual example:

```php
$query = $db->query(
    'SELECT * FROM tickets WHERE id = ? AND organization_id = ?',
    [$ticketId, $organizationId]
);
```

Dynamic table names, sort columns and query operators shall be explicitly allowlisted.

Parameterized queries shall be combined with tenant scoping.

---

## 16. Cross-Site Scripting Prevention

User-provided content shall be treated as untrusted.

Examples include:

- Ticket subjects.
- Ticket descriptions.
- Comments.
- User display names.
- Organization names.
- Attachment filenames.
- Audit descriptions.

HTML output shall use context-appropriate escaping.

CodeIgniter view example:

```php
<?= esc($ticket['subject']) ?>
```

Additional controls:

- Avoid rendering untrusted raw HTML.
- Use safe DOM manipulation methods.
- Avoid unsafe innerHTML usage.
- Validate URL schemes.
- Configure Content Security Policy.
- Sanitize rich-text content if rich-text support is introduced.

Input validation alone shall not be considered sufficient protection against XSS.

---

## 17. CSRF Protection

State-changing session-authenticated requests shall require CSRF protection.

Applicable operations include:

- Profile updates.
- Organization settings.
- Role changes.
- Ticket creation.
- Ticket updates.
- Assignment.
- Status transitions.
- Comment creation.
- Attachment upload.

GET requests shall not modify application state.

Token-only API routes may use a separate CSRF policy when they exclusively authenticate through explicit bearer credentials and do not accept ambient session cookies.

CSRF exclusions shall be narrowly defined and security-tested.

---

## 18. Input Validation

All external input shall be validated on the server.

Validation shall cover:

- Required fields.
- Data types.
- String lengths.
- Numeric ranges.
- Enum values.
- Date formats.
- File content.
- Tenant-scoped entity references.
- Business-specific restrictions.

Unknown or prohibited fields shall be rejected or safely ignored according to the documented endpoint contract.

Frontend validation shall improve usability but shall not serve as a security boundary.

---

## 19. Mass Assignment Protection

Generic request payloads shall not be directly persisted.

Unsafe conceptual example:

```php
$ticketModel->insert($request->getJSON(true));
```

Preferred approach:

```php
$ticketData = [
    'subject' => $validatedSubject,
    'description' => $validatedDescription,
    'category_id' => $validatedCategoryId,
    'organization_id' => $context->organizationId,
    'requester_member_id' => $context->membershipId,
    'status' => TicketStatus::OPEN->value,
];
```

Sensitive server-controlled fields include:

- organization_id
- requester_member_id
- assigned_member_id
- ticket_number
- status
- version
- role assignments
- account status
- audit actor

CodeIgniter model field protection shall be combined with explicit use-case input allowlists.

---

## 20. File Upload Security

### 20.1 Proposed Initial Restrictions

| Property             | Proposed Value               |
| -------------------- | ---------------------------- |
| Maximum file size    | 10 MB                        |
| Allowed file types   | PDF, JPEG, PNG               |
| Executable files     | Prohibited                   |
| Public direct access | Prohibited                   |
| Storage location     | Outside public document root |
| Storage filename     | Randomly generated           |

These values shall remain configurable.

### 20.2 File Validation

The system shall verify:

- Authentication and authorization.
- Organization ownership.
- Associated ticket or comment access.
- File extension.
- Detected MIME type.
- Applicable file signatures and content.
- File size.
- Upload result.

Client-provided MIME types shall not be trusted independently.

File format validation does not guarantee that an uploaded document is free of malicious content.

Malware scanning and additional content inspection shall be evaluated before production.

### 20.3 Private Storage

Proposed directory:

```text
writable/uploads/tickets/
```

Files may be partitioned using server-controlled organization identifiers.

Stored filenames shall not directly use user-supplied filenames.

Directory naming alone shall not establish authorization.

### 20.4 Secure Download

Downloads shall:

- Verify authentication.
- Resolve trusted tenant context.
- Retrieve tenant-scoped attachment metadata.
- Verify ticket and comment visibility.
- Validate the storage path.
- Return safe download headers.
- Prevent unintended shared caching.

Internal-note attachments shall remain inaccessible to customers.

### 20.5 Filesystem Security

The application shall reject path traversal attempts.

Storage paths shall be constrained to approved private storage directories.

Uploaded files shall not be executable through the web server.

---

## 21. Rate Limiting and Abuse Prevention

Initial proposed limits:

| Operation                  | Proposed Limit            |
| -------------------------- | ------------------------- |
| Login                      | 5 attempts per minute     |
| Password recovery          | 3 requests per 15 minutes |
| General authenticated API  | 120 requests per minute   |
| Attachment upload          | 10 requests per minute    |
| Resource-intensive reports | 10 requests per minute    |

Rate limit policies shall consider identity, IP address, tenant and endpoint category.

Additional controls:

- Request body size restrictions.
- Maximum pagination size.
- File storage quotas.
- Bounded report queries.
- Controlled background processing.
- Tenant-level resource limits where necessary.

Rate limiting shall avoid creating unnecessary account lockout or denial-of-service risks.

The final thresholds shall be validated against expected workloads.

---

## 22. Transport Security

Production deployments shall require HTTPS.

Required controls:

- Valid TLS certificate.
- HTTP-to-HTTPS redirection.
- Secure authentication cookies.
- Secure API token transmission.
- No mixed-content dependencies.
- Appropriate trusted proxy configuration.
- HSTS after HTTPS configuration has been validated.

Development HTTP access shall be restricted to the intended local development environment.

---

## 23. HTTP Security Headers

The following headers shall be evaluated and configured according to application requirements.

| Header                    | Purpose                                           |
| ------------------------- | ------------------------------------------------- |
| Content-Security-Policy   | Restrict executable and embedded content          |
| X-Content-Type-Options    | Prevent unintended MIME interpretation            |
| Referrer-Policy           | Restrict referrer information                     |
| X-Frame-Options           | Reduce clickjacking risk for compatible clients   |
| Permissions-Policy        | Restrict unnecessary browser capabilities         |
| Strict-Transport-Security | Enforce HTTPS in production                       |
| Cache-Control             | Prevent unintended caching of sensitive responses |

Content Security Policy shall be tested against the actual Bootstrap and JavaScript implementation.

The policy shall avoid unnecessary unsafe-inline and unsafe-eval allowances.

Production header values shall be verified using actual HTTP responses.

---

## 24. CORS Security

Same-origin web requests shall be preferred.

Cross-origin API access shall be explicitly configured only when required.

CORS policies shall:

- Allow only approved origins.
- Restrict permitted HTTP methods.
- Restrict permitted headers.
- Avoid unrestricted credentialed cross-origin access.
- Handle preflight requests appropriately.

CORS shall not be treated as authentication or authorization.

---

## 25. Database Security

### 25.1 Environment Isolation

Separate databases shall be maintained for development, testing and production.

Separate database users shall be used.

### 25.2 Least Privilege

Production database credentials shall grant only required runtime privileges.

Schema migration privileges should be separated from ordinary application privileges where hosting capabilities permit.

The application shall not use the database root account.

### 25.3 Testing Safety

The current database safety guard validates the default testing configuration.

Additional test-process isolation shall prevent explicit access to the development database group.

Before destructive integration tests are introduced:

- Remove development database credentials from the test process.
- Ensure test connections use only testing credentials.
- Verify explicit development database access fails.
- Verify migration commands cannot target the development database during automated tests.

### 25.4 Database Integrity

Database-level controls shall include:

- Primary keys.
- Foreign keys.
- Composite tenant constraints.
- Unique constraints.
- Applicable check constraints.
- Transactions.
- Row locking.
- Optimistic concurrency controls.

These controls supplement application security policies.

---

## 26. Concurrency and Business Logic Security

Concurrent requests shall not bypass business rules.

### 26.1 Ticket Number Generation

Organization-scoped counters shall use transaction-safe updates and locking.

Database uniqueness constraints shall prevent duplicate ticket numbers.

### 26.2 Optimistic Locking

Conflicting ticket updates shall require the expected record version.

Stale updates shall be rejected.

### 26.3 Assignment Consistency

Only one active assignment shall be permitted per ticket.

Assignment history and the current ticket assignment shall remain consistent.

### 26.4 Idempotency

Supported operations shall prevent duplicate creation caused by repeated requests using scoped idempotency keys.

Authorization shall be revalidated before replaying previous responses.

### 26.5 Workflow Protection

Ticket status updates shall occur through controlled business operations.

Invalid or unauthorized status transitions shall be rejected.

---

## 27. Secret Management

Secrets shall include:

- Database passwords.
- SMTP credentials.
- Encryption keys.
- API tokens.
- Deployment credentials.
- External integration secrets.

Required controls:

- Store secrets outside source code.
- Exclude real environment files from Git.
- Maintain placeholder-only environment templates.
- Restrict secret file permissions.
- Redact secrets from logs.
- Use temporary credentials for CI.
- Rotate compromised credentials.
- Revoke exposed access tokens.

Secret exposure shall require immediate remediation.

Removing an exposed secret from the latest Git commit alone shall not be considered sufficient.

---

## 28. Cache Security

Any future application cache shall distinguish between global, organization-scoped and user-scoped values.

Example tenant-scoped cache key:

```text
organization:15:member:27:permissions
```

Cache keys shall include all attributes relevant to data visibility.

Authorization shall be verified before protected cached data is returned.

Permission caches shall use safe expiration and invalidation mechanisms.

Membership suspension or permission revocation shall not leave indefinitely accessible cached permissions.

---

## 29. Background Processing Security

Scheduled commands and outbox workers shall:

- Validate event structure.
- Preserve verified tenant scope.
- Use narrowly authorized processing operations.
- Reject invalid tenant relationships.
- Prevent duplicate processing where possible.
- Apply bounded retry policies.
- Prevent concurrent claim conflicts.
- Avoid logging sensitive payloads.

Background processing shall not provide an unrestricted bypass around business authorization.

User-initiated operations and system-initiated operations shall have explicitly defined authority.

Cron commands shall not be exposed through unauthenticated public web endpoints.

---

## 30. Audit Logging and Security Monitoring

### 30.1 Security Events

The application shall record relevant security events, including:

- Successful and failed authentication.
- Account suspension.
- Password recovery completion.
- Token issuance and revocation.
- Organization status changes.
- Membership changes.
- Role and permission changes.
- Suspicious authorization failures.
- Detected cross-tenant access attempts.
- Sensitive administrative operations.

### 30.2 Audit Record Content

Audit records may include:

- Verified actor.
- Actor type.
- Organization identifier.
- Event type.
- Target resource.
- Timestamp.
- Request correlation identifier.
- Sanitized metadata.

### 30.3 Sensitive Data Redaction

Logs shall not contain:

- Passwords.
- Password hashes.
- Session identifiers.
- Access token secrets.
- Reset credentials.
- Invitation credentials.
- Database passwords.
- Complete sensitive request bodies.

### 30.4 Audit Integrity

Ordinary users shall not modify or delete audit records.

Application-level append-only behavior shall be supplemented with database restrictions or protected external audit storage where feasible.

Audit logs shall not be described as tamper-proof unless appropriate infrastructure controls are implemented and verified.

---

## 31. Secure Error Handling

Production errors shall return safe messages.

Example:

```json
{
  "success": false,
  "error": {
    "code": "INTERNAL_SERVER_ERROR",
    "message": "An unexpected error occurred."
  },
  "request_id": "req-example-001"
}
```

Production responses shall not expose:

- Stack traces.
- SQL statements.
- Internal filesystem paths.
- Environment variables.
- Database credentials.
- Debug information.
- Unauthorized resource details.

Detailed diagnostic information shall be restricted to appropriately protected logs.

---

## 32. Dependency and Supply Chain Security

Dependencies shall be managed through Composer.

Required controls:

- Commit composer.lock.
- Review dependency changes.
- Avoid unmaintained or unnecessary packages.
- Monitor known security vulnerabilities.
- Review transitive dependencies.
- Keep supported runtime versions updated.
- Apply security patches according to risk.
- Review dependency licenses.

Proposed security audit command:

```bash
composer audit
```

Dependency vulnerability checks shall be introduced into the automated quality workflow.

Docker base images and GitHub Actions dependencies shall also receive periodic security review.

---

## 33. GitHub Repository and CI Security

The public repository shall not contain:

- Production secrets.
- Actual environment files.
- Private customer information.
- Production database backups.
- Internal company source code.
- Reusable authentication credentials.

CI workflows shall:

- Use minimum required repository permissions.
- Generate temporary database credentials.
- Avoid exposing secrets through logs.
- Use isolated temporary infrastructure.
- Execute automated security and quality checks.
- Clean up temporary resources.

Future improvements:

- Pin external GitHub Actions to reviewed commit identifiers.
- Configure dependency update monitoring.
- Introduce secret scanning.
- Introduce dependency vulnerability scanning.
- Protect the main branch where repository settings permit.

These controls shall not be marked complete until configured and verified.

---

## 34. Production Deployment Hardening

Production deployment shall verify:

- Production environment mode.
- HTTPS configuration.
- Public-only document root.
- Private environment configuration.
- Restricted writable directory access.
- Disabled public debugging.
- No Xdebug.
- No local phpMyAdmin service.
- Production-only Composer dependencies.
- Appropriate filesystem permissions.
- Restricted database credentials.
- Secure session configuration.
- Configured backups.
- Protected application logs.
- Secure scheduled task execution.

The proposed cPanel hosting environment shall be evaluated against these requirements.

---

## 35. Data Protection and Retention

The application shall collect only information required for its intended functionality.

Data protection controls shall include:

- Tenant-scoped access.
- Restricted administrative access.
- Private attachment storage.
- Secure transport.
- Protected backups.
- Approved retention periods.
- Controlled archival and deletion.
- Protection of personal information in exports.

Data retention and deletion policies shall be finalized before production use.

Applicable privacy and regulatory requirements shall be assessed separately.

---

## 36. Backup and Recovery Security

Backups shall:

- Be stored in restricted locations.
- Be protected from public access.
- Be encrypted where supported and appropriate.
- Have documented retention periods.
- Be monitored for failure.
- Be periodically restored in an isolated environment.

Production backups shall not be committed to Git.

Restoration operations shall preserve tenant relationships and security configuration.

Recovery credentials shall be protected independently from ordinary application credentials.

---

## 37. Security Incident Response

The project shall maintain a documented incident response process.

Proposed stages:

1. Identify the security event.
2. Assess the affected systems and organizations.
3. Contain unauthorized access.
4. Revoke or rotate compromised credentials.
5. Preserve relevant diagnostic evidence.
6. Correct the underlying vulnerability.
7. Restore affected services safely.
8. Verify remediation through testing.
9. Document the incident and preventive improvements.

Production notification obligations shall be determined according to applicable requirements.

---

## 38. Security Testing Strategy

### 38.1 Authentication Tests

- Valid login.
- Invalid login.
- Inactive account rejection.
- Session regeneration.
- Logout invalidation.
- Expired token rejection.
- Revoked token rejection.
- Password reset expiration.
- Password reset credential reuse prevention.
- Authentication rate limiting.

### 38.2 Authorization Tests

- Missing permission rejection.
- Unauthorized role modification.
- Unauthorized self-promotion.
- Cross-tenant role assignment.
- Inactive role restrictions.
- Membership suspension.
- Platform permission isolation.
- Resource ownership enforcement.

### 38.3 Tenant Isolation Tests

- Organization A cannot retrieve Organization B tickets.
- Organization A cannot update Organization B tickets.
- Organization A cannot assign Organization B members.
- Organization A cannot access Organization B attachments.
- Organization A cannot view Organization B reports.
- Organization A cannot view Organization B notifications.
- Organization A cannot access Organization B audit logs.
- A suspended organization cannot perform normal operations.

### 38.4 Input Security Tests

- SQL injection resistance.
- XSS output escaping.
- Missing CSRF token rejection.
- Invalid CSRF token rejection.
- Mass assignment protection.
- Invalid enum rejection.
- Excessive request size handling.
- Invalid pagination rejection.

### 38.5 Attachment Security Tests

- Unsupported file type rejection.
- Oversized file rejection.
- Mismatched MIME type rejection.
- Unauthorized download rejection.
- Cross-tenant attachment rejection.
- Internal-note attachment protection.
- Path traversal prevention.
- Direct public file access rejection.

### 38.6 Database Security Tests

- Duplicate constraint enforcement.
- Cross-tenant foreign key rejection.
- Transaction rollback.
- Concurrent ticket number generation.
- Stale version rejection.
- Test database credential isolation.
- Explicit development database access rejection during tests.

---

## 39. Proposed Security Test Classes

| Test Class                 | Responsibility                  |
| -------------------------- | ------------------------------- |
| AuthenticationSecurityTest | Authentication controls         |
| SessionSecurityTest        | Session and cookie protection   |
| TokenSecurityTest          | Token expiration and revocation |
| AccountStatusTest          | Disabled account restrictions   |
| TenantIsolationTest        | Organization isolation          |
| ResourceAuthorizationTest  | Object-level authorization      |
| PrivilegeEscalationTest    | Delegation restrictions         |
| RolePermissionSecurityTest | Dynamic permission enforcement  |
| MassAssignmentTest         | Protected field enforcement     |
| CsrfProtectionTest         | CSRF protection                 |
| XssProtectionTest          | Output escaping                 |
| AttachmentSecurityTest     | Secure upload and download      |
| InternalNoteVisibilityTest | Internal content protection     |
| ApiRateLimitTest           | Request abuse prevention        |
| AuditRedactionTest         | Sensitive log data protection   |
| DatabaseSafetyTest         | Testing database safety         |

Test class names may evolve during implementation.

---

## 40. Security Requirement Traceability

| Security ID | Related Requirement | Planned Control                      |
| ----------- | ------------------- | ------------------------------------ |
| SEC-001     | FR-AUTH-001         | Secure authentication                |
| SEC-002     | FR-AUTH-005         | Account status enforcement           |
| SEC-003     | FR-AUTH-009         | Revocable API tokens                 |
| SEC-004     | FR-ORG-005          | Tenant context and scoped queries    |
| SEC-005     | FR-RBAC-005         | Backend authorization                |
| SEC-006     | FR-RBAC-006         | Organization-scoped permissions      |
| SEC-007     | FR-ASG-003          | Tenant-aware member validation       |
| SEC-008     | FR-CMT-003          | Internal note visibility policy      |
| SEC-009     | FR-ATT-002          | File validation                      |
| SEC-010     | FR-ATT-003          | Authorized download                  |
| SEC-011     | FR-ATT-004          | Private storage                      |
| SEC-012     | FR-AUD-005          | Sensitive data redaction             |
| SEC-013     | FR-TKT-008          | Optimistic locking                   |
| SEC-014     | FR-TKT-009          | Idempotency                          |
| SEC-015     | NFR-003             | SQL injection, XSS and CSRF controls |
| SEC-016     | NFR-004             | Production HTTPS                     |
| SEC-017     | NFR-014             | Positive and negative security tests |
| SEC-018     | FR-RPT-005          | Authorized reporting scope           |

---

## 41. Current Security Implementation Status

### Verified Foundation

- Separate development and testing databases.
- Dedicated database credentials.
- Initial testing database configuration guard.
- Bidirectional database user access restrictions.
- Environment files excluded from Git.
- Placeholder environment templates.
- Temporary CI database credentials.
- Read-only GitHub Actions repository permissions.
- Local Docker services bound to loopback addresses.
- Apache public document root configuration.
- Initial HTTP checks against sensitive file access.
- Successful automated quality pipeline.

### Planned Security Controls

- CodeIgniter Shield authentication.
- Session and token lifecycle management.
- Dynamic organization RBAC.
- Tenant context resolver.
- Resource-level authorization policies.
- Composite business database constraints.
- Secure file attachments.
- Security audit logging.
- Application rate limiting.
- Production security headers.
- Dependency vulnerability scanning.
- Production hardening verification.

The current foundation has not undergone a complete security assessment or penetration test.

---

## 42. Outstanding Security Decisions

- Final password policy configuration.
- Administrator MFA requirements.
- Session timeout enforcement.
- API token expiration implementation.
- Platform support-access policy.
- Permission delegation restrictions.
- File malware scanning.
- Attachment storage quotas.
- Security log retention.
- Audit storage protection.
- Production database privileges.
- Production secret management.
- Backup encryption.
- Security incident notification requirements.

All proposed numerical limits require configuration and testing before production acceptance.

---

## 43. Security Definition of Done

A feature shall satisfy its security acceptance criteria when:

- Required authentication is enforced.
- Tenant context is verified.
- Permissions are evaluated.
- Resource authorization is implemented.
- External input is validated.
- Sensitive fields are protected.
- Database integrity is maintained.
- Required audit records are generated.
- Error responses are safe.
- Positive and negative security tests pass.
- Automated quality checks pass.
- Relevant security documentation is updated.
- Known remaining risks are explicitly documented.

---

## 44. References

- OWASP Cheat Sheet Series: https://cheatsheetseries.owasp.org/
- OWASP Application Security Verification Standard: https://owasp.org/www-project-application-security-verification-standard/
- OWASP API Security Project: https://owasp.org/www-project-api-security/
- CodeIgniter User Guide: https://codeigniter.com/user_guide/
- CodeIgniter Shield: https://shield.codeigniter.com/
- MariaDB Documentation: https://mariadb.com/docs/server/

These references shall guide implementation and security review.

Reference adoption does not imply formal security certification or compliance.

---

## 45. Revision History

| Version | Date             | Description                                                                                                                                           |
| ------- | ---------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial security architecture, threat model, authentication, authorization, tenant isolation, security testing and deployment hardening specification |

**End of Document**
