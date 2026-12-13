# ADR-004: Organization-Scoped Dynamic RBAC

## Status
Proposed

## Date
2026-12-13

## Context
A global user may belong to multiple organizations
with different roles and permissions.

## Alternatives
- Hardcoded user roles
- Global role-based permissions
- Organization-scoped dynamic RBAC
- Attribute-based access control

## Decision
Assign roles to organization memberships rather
than directly to global user identities.

Use an approved permission catalog, dynamic roles,
default-deny authorization and resource-level policies.

## Positive Consequences
- Flexible organization-specific permissions.
- Support for multiple organization memberships.
- Separation of platform and tenant authorization.
- Improved access control maintainability.

## Negative Consequences
- More database relationships.
- Additional permission resolution logic.
- Privilege escalation risks require careful testing.

## Review Conditions
Reconsider if authorization requirements exceed
the capabilities of RBAC and resource policies.
