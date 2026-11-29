# Goal: complete the VaultFlow backend

Status: active. Branch: features/backend-development.
The generic Laravel backend is the authoritative domain implementation for all clients. No personal records, fixtures, logs or credentials may enter this repository. Do not initialize personal submodules.

## Ordered milestones and acceptance criteria
- P0: resolve Laravel 13/PHP 8.4 dependencies; reproducible composer.lock; green CI; security audit; privacy and tenant isolation review. Removed incompatible optional l5-swagger 9 and tinker 2; rerun resolver and verify. Preserve API annotations for future OpenAPI tooling. Do not downgrade framework or bypass platform checks.
- P1: audit and integrate Next.js reference branch into develop and feature branch; exhaustive source-to-backend rule registry with parity tests and status per rule.
- P2: accounting ledger, balance propagation, period closing, recurrence, imports and atomic internal transfer reconciliation; idempotency and fixed-precision money.
- P3: budget, income, funds, garage, assets, debts, analytics and projections; compare existing services before implementing.
- P4: strategy and alerts, instrument registry, market data, risk, opportunities, decision discipline, backtesting and paper execution. No live trading without explicit authorization.
- P5: fiscal rules versioned by jurisdiction and year; sync, subscriptions, API documentation, authorization and contract tests.
- P6: production readiness: PostgreSQL integration, migrations, backup/restore, performance, observability with redaction, operational documentation. No deployment until acceptance gates pass.

Definition of done: all inventoried rules either implemented and tested or explicitly deferred with reason; API contracts documented; no known critical/high security blockers; isolated synthetic tests pass; no personal repository access during builds. Track evidence, not estimated completion percentages.
