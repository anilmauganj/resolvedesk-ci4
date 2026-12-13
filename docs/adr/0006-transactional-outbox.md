# ADR-006: Transactional Outbox Pattern

## Status
Proposed

## Date
2026-12-13

## Context
Ticket operations may require notifications and
other asynchronous processing.

Business transactions must not depend directly on
successful external email delivery.

## Alternatives
- Synchronous email delivery
- Direct external message queue publishing
- Database-backed transactional outbox

## Decision
Persist outbox events in the same database transaction
as their associated business operations.

Process committed events using scheduled Spark commands
with atomic claiming, bounded retries and safe recovery.

## Positive Consequences
- Reliable persistence of pending business events.
- Reduced dependency on external services.
- Compatibility with cron-based shared hosting.
- Recoverable notification failures.

## Negative Consequences
- Additional processing infrastructure.
- Eventual notification delivery.
- Duplicate processing remains possible.
- Idempotent handlers are required.

## Review Conditions
Reconsider when processing volume requires
dedicated workers or external message brokers.
