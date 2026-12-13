# ADR-002: Shared Database Multi-Tenancy

## Status
Proposed

## Date
2026-12-13

## Context
ResolveDesk must support multiple independent
organizations while controlling infrastructure costs.

## Alternatives
- Database per tenant
- Schema per tenant
- Shared database and shared schema

## Decision
Use a shared database and shared schema with
organization_id on organization-owned records.

Enforce tenant isolation through trusted tenant context,
scoped queries, resource policies and composite
foreign keys.

## Positive Consequences
- Lower operational cost.
- Centralized migrations.
- Simplified database maintenance.
- Efficient infrastructure utilization.

## Negative Consequences
- Higher risk from missing tenant filters.
- Tenant-specific restoration is more complex.
- Shared database resource contention is possible.

## Review Conditions
Reconsider when regulatory, contractual or scaling
requirements demand stronger infrastructure isolation.
