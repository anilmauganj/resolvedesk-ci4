# ADR-005: Transactional Ticket Number Generation

## Status
Proposed

## Date
2026-12-13

## Context
Ticket numbers must remain unique within an
organization during concurrent ticket creation.

## Alternatives
- COUNT-based generation
- MAX-based generation
- Global auto-increment numbering
- Organization-scoped transactional counters

## Decision
Use organization-year counter records with
transactional row locking and unique constraints.

Generate the ticket number inside the same transaction
as ticket creation and required historical records.

## Positive Consequences
- Concurrency-safe numbering.
- Independent organization numbering.
- Database-level duplicate protection.
- Transactional consistency.

## Negative Consequences
- Concurrent creation within one organization may
  contend for the same counter row.
- Deadlock handling and retry policies are required.

## Review Conditions
Reconsider if measured counter contention affects
ticket creation performance.
