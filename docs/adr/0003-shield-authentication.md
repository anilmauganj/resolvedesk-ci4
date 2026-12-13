# ADR-003: CodeIgniter Shield Authentication

## Status
Proposed

## Date
2026-12-13

## Context
ResolveDesk requires secure authentication, session
management, password recovery and external API access.

## Alternatives
- Custom authentication
- Custom JWT authentication
- CodeIgniter Shield
- External identity provider

## Decision
Use CodeIgniter Shield for identity management,
session authentication and revocable opaque API tokens.

Implement organization membership and resource
authorization separately.

## Positive Consequences
- Reduced custom authentication code.
- Framework integration.
- Established authentication mechanisms.
- Token revocation support.

## Negative Consequences
- Dependency on package behavior and compatibility.
- Application-specific security configuration is required.
- Token expiration and account restrictions require testing.

## Review Conditions
Reconsider if enterprise SSO or external identity
integration becomes a mandatory requirement.
