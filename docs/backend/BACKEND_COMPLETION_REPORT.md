# Backend completion report and operating plan

Date: 2026-11-29. Scope exclusively Laravel backend. Clients are reference specifications; no client development. This report supersedes earlier priority ordering where inconsistent, while preserving historical rule IDs. Goal is complete, validated backend with functional parity against reusable rules, not user-specific goal tracking. Never merge le-mie-finanze wholesale.

## Evidence and current status
- Six branch trees enumerated and deduplicated (1936 blobs). See BRANCH_INVENTORY.md.
- Existing BR-01–BR-15 in ../BUSINESS_RULES.md plus 22 new catalog groups in FEATURE_MATRIX.md. Groups are not a count of individual rules.
- Main Le mie finanze HTML contains 314 named function declarations (including UI and helpers); selected business function bodies inspected. Full body and branch-by-branch semantic census remains open. Do not label complete until coverage ledger closed.
- Laravel source inventory shows existing transaction, payslip, goal projection, statement reconciliation, insight, market/arbitrage, risk and trading services and tests. Do not duplicate them. Verify contracts, behavior, migrations, authorization and API coverage.
- Composer resolver run 46283076200 succeeded after removing optional incompatible packages. Lock artifact has not been committed; CI not yet proven green.
- Next.js branch not merged; use pinned reference for analysis, merge only after content/privacy review if still needed. Le mie finanze contains embedded private values; extract only generalized code/requirements, no branch merge.

## Priority queue (execute in order; record commit and test evidence)
1. P0: acquire resolved lock, validate/install/audit, run PHPUnit, correct failures; verify PostgreSQL integration and privacy safeguards; complete semantic census across all relevant unique source variants. Review .agent standards. Do not claim census complete prematurely.
2. P1: document intake, bank PDF adapters, payslip text/OCR, CU/contracts, typed validation, review and dedup (LMF-01–03). Add synthetic parser fixtures and tests for bad inputs and balanced totals.
3. P2: reconciliation, coverage, provenance (LMF-04–06, BR-04–05). Review existing StatementReconciliationService and TransactionTransferMatchingService first. Persist evidence and atomic decisions.
4. P3: ledger/periods/recurrence, actual cash flow, savings, income, budget, funds, vehicles, debts, credits, interest, employment (BR-01–03,06–11; LMF-07–13). API and database tests.
5. P4: assets/market, PAC, risk, opportunities, scenarios, strategy, backtest, paper trading (BR-09,12–14; LMF-14–16; PL-02). Opportunity-first; goals optional. No execution of real orders.
6. P5: alerts, reporting, assistant, fiscal, sync, auth/entitlements and API contracts (BR-15; LMF-17–19; PL-01,03).
7. P6: production readiness, full regression, audit, backup/restore, performance, API spec and deployment documentation. No deployment without gates.

## Gap review protocol
For each source function: source ref, inputs/outputs, invariants, examples using invented data, edge cases, duplicate variants, target existing Laravel symbols, status (unreviewed/extracted/verified partial/absent/implemented/tested/deferred), commit and CI evidence. Prefer reuse; fix flawed source behavior instead of blindly matching it. Document intentional semantic changes.

## Definition of done
All relevant unique files reviewed or excluded with reason; every rule has traceable implementation or explicit deferral; all critical tests and dependency/security checks pass; tenant boundaries and sensitive processing verified; no personal data copied. No frontend or mobile changes.

P1 incremental scope: bank statements, payslips and medical certificates explicitly prioritized; medical adapter under P1.13. Shared PDF and parser abstractions introduced; full parser coverage and acceptance remain open. See P1_PROGRESS.md.
