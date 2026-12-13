# ADR-008: Private Attachment Storage

## Status
Proposed

## Date
2026-12-13

## Context
Ticket attachments may contain confidential
organization information and internal support data.

## Alternatives
- Public web directory storage
- Database binary storage
- Private filesystem storage
- External object storage

## Decision
Store attachments outside the public document root
using randomly generated storage filenames.

Maintain attachment metadata in MariaDB and deliver
files through authorized download endpoints.

## Positive Consequences
- Prevents direct public file access.
- Supports ticket and comment authorization.
- Compatible with the initial hosting architecture.
- Avoids storing large binaries in business tables.

## Negative Consequences
- Filesystem and database backups must be coordinated.
- Orphaned file cleanup is required.
- Horizontal scaling may require shared storage.

## Review Conditions
Reconsider when storage volume, infrastructure scaling
or retention requirements justify object storage.
