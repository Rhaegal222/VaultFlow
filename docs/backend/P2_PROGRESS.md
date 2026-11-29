# P2 — Financial Reconciliation & Data Reliability

Baseline: 924f89c8f5d2e038ed8ce43143b62afa46e80edc. Canonical scope: six packages; BR-04, BR-05, LMF-04, LMF-05, LMF-06, DOC-08, DOC-09. PostgreSQL 17 only per CON-20 and DATABASE_STANDARD.md. P1 acceptance remains scoped to supported layouts; no production approval.

Owner approvals G-01, CON-02/03/04/10/21 and statement/payroll timing clarifications recorded in CONTRACT_CONSISTENCY_REVIEW.md on 2026-11-29. Policy decisions closed; technical gate verification remains open. No personal data, no ledger mutation, no client changes.

| ID | Task | Package | Status | Implementation | Test | Commit / evidence | Block |
|---|---|---|---|---|---|---|---|
| P2.01 | Domain foundation | P2-C01 | IN_PROGRESS | Typed date, exact amount, state, evidence, salary obligation and posting boundary | ReconciliationFoundationTest authored | This increment; CI not verified | remaining contracts and persistence |
| P2.02 | Statement import | P2-C01 | NOT_STARTED | — | — | — | — |
| P2.03 | Movement identity | P2-C01 | NOT_STARTED | — | — | — | — |
| P2.04 | Transfer matching | P2-C02 | NOT_STARTED | — | — | — | — |
| P2.05 | Atomic decision/reversal | P2-C02 | NOT_STARTED | — | — | — | — |
| P2.06 | Statement coverage | P2-C03 | IN_PROGRESS | Pure inclusive interval union and gaps | StatementCoverageServiceTest authored | This increment; CI not verified | persistent source validity and account scope pending |
| P2.07 | Completeness | P2-C03 | NOT_STARTED | — | — | — | — |
| P2.08 | Salary obligations | P2-C04 | IN_PROGRESS | Shared expected salary obligation DTO | ReconciliationFoundationTest authored | This increment; CI not verified | persistence and employment identity integration pending |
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
