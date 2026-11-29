# P2 — Financial Reconciliation & Data Reliability

Baseline: 924f89c8f5d2e038ed8ce43143b62afa46e80edc. Canonical scope: six packages; BR-04, BR-05, LMF-04, LMF-05, LMF-06, DOC-08, DOC-09. PostgreSQL 17 only per CON-20 and DATABASE_STANDARD.md. P1 acceptance remains scoped to supported layouts; no production approval.

Owner approvals G-01, CON-02/03/04/10/21 and statement/payroll timing clarifications recorded in CONTRACT_CONSISTENCY_REVIEW.md on 2026-11-29. Policy decisions closed; technical gate verification remains open. No personal data, no ledger mutation, no client changes.

| ID | Task | Package | Status | Implementation | Test | Commit / evidence | Block |
|---|---|---|---|---|---|---|---|
| P2.01 | Domain foundation | P2-C01 | IN_PROGRESS | Typed date, exact amount, state, evidence, salary obligation and posting boundary | ReconciliationFoundationTest passed (4 tests) | 0c7b6c4; Backend CI 46303866109 passed (partial scope) | remaining contracts and persistence |
| P2.02 | Statement import | P2-C01 | NOT_STARTED | — | — | — | — |
| P2.03 | Movement identity | P2-C01 | NOT_STARTED | — | — | — | — |
| P2.04 | Transfer matching | P2-C02 | NOT_STARTED | — | — | — | — |
| P2.05 | Atomic decision/reversal | P2-C02 | NOT_STARTED | — | — | — | — |
| P2.06 | Statement coverage | P2-C03 | IN_PROGRESS | Pure inclusive interval union and gaps | StatementCoverageServiceTest passed (4 tests) | 0c7b6c4; Backend CI 46303866109 passed (partial scope) | persistent source validity and account scope pending |
| P2.07 | Completeness | P2-C03 | NOT_STARTED | — | — | — | — |
| P2.08 | Salary obligations | P2-C04 | IN_PROGRESS | Shared expected salary obligation DTO | ReconciliationFoundationTest passed (4 tests) | 0c7b6c4; Backend CI 46303866109 passed (partial scope) | persistence and employment identity integration pending |
| P2.09 | Salary reconciliation | P2-C04 | NOT_STARTED | — | — | — | — |
| P2.10 | Salary discrepancies | P2-C04 | NOT_STARTED | — | — | — | — |
| P2.11 | Observation registry | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.12 | Observation revisions | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.13 | Source reliability | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.14 | Freshness | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.15 | Discrepancy/override | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.16 | Evidence valuation | P2-C06 | NOT_STARTED | — | — | — | — |
| P2.17 | Orchestration | Cross-cutting | NOT_STARTED | — | — | — | — |
| P2.18 | API/authorization | Cross-cutting | NOT_STARTED | — | — | — | — |
| P2.19 | Integration/concurrency | Cross-cutting | NOT_STARTED | — | — | — | — |
| P2.20 | Final acceptance | Cross-cutting | NOT_STARTED | — | — | — | — |

All six packages OPEN; no task accepted yet. Coverage kernel consumes already scoped accepted intervals, does not certify ingestion or posting. Posting port intentionally has no production implementation/binding before P3. Next: current reviewed P1 extraction staging and exact movement identity; explicit overlap review.


## Cross-session reconciliation — 2026-11-29

Reviewed shared HEAD 13c071dba246ef0434a6d8ade864d9788e78afd3; independent P0.11 cycle 51 evidence at 13c071dba246ef0434a6d8ade864d9788e78afd3. P2 retains implementation ownership. P0.10 is COMPLETED_WITH_RESIDUALS (administrative baseline only); applicable residual intake in P0_10_RESIDUAL_REGISTER.md and P0_11_RESIDUAL_INTAKE.md is mandatory before affected design acceptance, implementation/reuse or release. P0.11 continuous QA is independent. P0.06 historical remediation remains outside P2 and a release gate. P1 supported-scope 15/15 remains accepted. P3 owns ledger posting, period accounting and calendar generation; P2 supplies staged evidence and typed interfaces.

Verified foundation CI: 46303866109 / job 141474689573 at 0c7b6c41dfc9eec157f40a208f076a5363223d4b: PostgreSQL 17 backend, 217 passed, 838 assertions, one notice, locked dependency audit no advisories. Independent later CI 46305759905 at ff08fa94ffc23980a4ce9046f845b64fcab5e0ef also reported 217 passed/838 assertions/one notice per C51. No task or package promoted on partial tests.

| Independent QA finding | P2 consuming tasks | Required implementation / acceptance |
|---|---|---|
| C51-01 legacy import atomicity/replay | P2.02/.03/.19 | No legacy float/direct transaction import reuse; current approved P1 revision, owner/account authorization, bounded transaction, immutable row identity, replay uniqueness and rollback. |
| C51-02 orphaned/changed transfer legs | P2.04/.05/.19 | Reciprocal exact unique match, residual review, immutable decision history, atomic reversal and active membership uniqueness. |
| C51-03 owner defense in depth | P2.02/.05/.18/.19 | Owner-scoped requery under lock plus database constraints or equivalent verified invariants; direct caller and concurrent tests. |
| C51-04 precision/provenance | P2-C01/C02/C05 | Explicit currency/scale, no float, server-derived review/receipt states, bounded commands. Legacy reconciliation flag is not verified evidence. |
| C51-05 source lineage/retention | P2-C01/C03/C04/C05 | Exact document/extraction/review lineage, retention guard, revocation and replay; superseded evidence cannot qualify as current. |
| C51-06 cache/error boundary | P2.18/.19 | Full-token and resource ownership, no-store on sensitive success/error/replay; sanitized errors. Coordinate shared follow-up with P0.06. |

CON-08 residual owner input identified by independent QA: automatic split/partial salary matching and tolerance. Proposed for approval: automatic allocation only with an exact, uniquely evidenced, bounded combination of eligible receipts; partial receipt automatic only when explicit verified obligation linkage removes ambiguity; no silent monetary tolerance; multiple obligations per credit require explicit reviewed allocation; unknown due/coverage remain separate. This is a proposal, not approved policy. It gates affected P2-C04 behavior only, not bank staging or independent coverage work.

Next: triage applicable residual source candidates for P2-C01 and implement reviewed-statement staging and exact row identity. No personal repository access, client changes, ledger posting, security-history rewrite or production deployment.
