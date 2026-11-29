# Backend-only implementation standards

Scope: Laravel 13 / PHP 8.4. This document supersedes frontend-first sequencing in legacy .agent workflows for the backend work branch. Clients remain reference specifications.

- HTTP request validation and authorization, typed DTO, controller orchestration, application services, repository contracts, pure deterministic domain logic, provider adapters for external calls.
- All finance resources are owner-scoped; explicitly reject limited tokens; scope related identifiers on writes; derive owner from authentication, never input. Test cross-user reads/writes and exports.
- Integer minor units or explicit decimal arithmetic, currency and dates; atomic writes, idempotency, concurrency protection and immutable evidence.
- Document parsing is untrusted input: bounded size/time, private storage, hash dedup, no raw logs, review before posting, authorization before external AI processing.
- Synthetic data only. No personal submodule or personal repository in generic builds.
- PostgreSQL 17 only (runtime, local development and CI); locked dependency install and audit; no deployment with failed gates.
- Version API contracts and migrations. Document source rule IDs, behavior changes, acceptance tests and commit evidence. No frontend or mobile implementation.
