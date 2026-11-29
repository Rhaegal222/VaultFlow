# P3 — Accounting & Financial Management

2026-11-29. Initial implementation on features/backend-p3-accounting, based on eab8ce5593a6e8a8278e7fd5bc6c4fa372f5c453. Canonical backlog and C64 reviewed. G-01/G-02 policy approved; implementation gates remain open. No personal repository or data accessed.

| Package | Subtask | Status | Implementation | Test | Commit | Block |
|---|---|---|---|---|---|---|
| P3-C01 | Exact delta arithmetic | IMPLEMENTED | LedgerDelta, shared MinorAmount; deposit/withdraw/SET/reversal, same-currency transfer, overflow checks | AccountingFoundationTest authored, CI pending | Initial P3 commit (Git history) | Not a posting implementation |
| P3-C01 | Persistence, P2 port, authority migration | NOT_STARTED | Existing FinancialPostingPort, PostingRequest, PostingReceipt retained | No new integration evidence | — | Reauthorize and lock current P2 revisions and both transfer legs; period guard, immutable journal, idempotency, legacy ownership and migration |
| P3-C02 | Periods | NOT_STARTED | — | — | — | C01 |
| P3-C03 | Exact normalization and dated schedule | IMPLEMENTED | Seven enum frequencies, RationalMinorAmount, RecurrenceNormalizer, CalendarSchedule with explicit month-day policy | AccountingFoundationTest authored, CI pending | Initial P3 commit (Git history) | CON-12 defaults not assumed; schedule revisions, pauses and integration pending |
| P3-C04 | Classification | NOT_STARTED | — | — | — | C01 / P2 |
| P3-C05 | Budget | NOT_STARTED | — | — | — | C03 / C04 |
| P3-C06 | Funds | NOT_STARTED | — | — | — | C01 / C03 / G-02 |
| P3-C07 | Vehicles | NOT_STARTED | — | — | — | C03 / C05 / C06 |
| P3-C08 | Debt / receivable / interest | NOT_STARTED | — | — | — | C01 / G-02 |
| P3-C09 | Analytics | NOT_STARTED | — | — | — | Canonical dependencies |
| P3-C10 | Income | NOT_STARTED | — | — | — | P2 salary contract |
| P3-C11 | Savings | NOT_STARTED | — | — | — | C09 |
| P3-C12 | Protocol | NOT_STARTED | — | — | — | Canonical dependencies |
| P3-C13 | Recurring expense detection | NOT_STARTED | — | — | — | C03 / C04 / P2 coverage |
| P3-C14 | Employment | NOT_STARTED | — | — | — | P1/P2 employment evidence |

Completed packages: 0/14. No acceptance or deployment claim.

## Authority handoff

The existing port is deliberately not bound until real atomic persistence and evidence authorization exist. C64 findings remain current for TransactionService create/importBatch/update/delete, TransactionRepository and AssetService create/update/delete. Smart Capture and transfer matching paths require direct review before migration. CanonicalStatementMovements supplies current evidence, not postings. Its projection includes source aliases and unresolved overlaps; CurrentTransferDecision revalidates current decisions with document locks then owner lock. Posting must preserve this lock order, recheck all source identities, prevent single-leg duplication and retain reconciliation provenance. No source amount may be changed. Do not invent historical opening balances. Legacy paths remain ungoverned; C01 is not complete.

## Decisions and technical bounds

No new product defaults. Recurrence date-only schedules explicitly select clamp/skip/reject for absent calendar days, with no holiday adjustment. Anchor is stable; computation limited to 10,000 steps and failure is explicit. Exact planning factors are independent of actual payment dates; estimates round only at an explicit half-even boundary; settlement uses the existing MinorAmount contract. Negative planned amounts require explicitly signed adjustments. LedgerDelta is an internal pure calculator, does not impose an overdraft policy, create a second balance authority, or bypass ownership.

Next: inventory legacy writers and migrations, define persistent immutable posting group/entry structure and source uniqueness, period/lock contract, synthetic PostgreSQL rollback and independent-process tests. Integrate with P2 owners without fake adapters. Keep all other packages open pending acceptance.
