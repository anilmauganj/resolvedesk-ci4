# ADR-007: Optimistic Locking

## Status
Proposed

## Date
2026-12-13

## Context
Multiple authorized users may modify the same ticket
at approximately the same time.

Silent overwrites could result in lost updates.

## Alternatives
- Last-write-wins
- Pessimistic locking
- Optimistic locking

## Decision
Maintain a version field on mutable ticket records.

Require the expected version for conflicting updates
and perform conditional database updates.

Reject stale authorized modifications with HTTP 409.

## Positive Consequences
- Prevents silent lost updates.
- Avoids long-lived record locks.
- Suitable for interactive web and API operations.

## Negative Consequences
- Clients must submit the expected version.
- Conflict handling is required in the user interface.
- Multi-record invariants may still require row locking.

## Review Conditions
Reconsider for operations where frequent conflicts
make pessimistic locking more appropriate.
