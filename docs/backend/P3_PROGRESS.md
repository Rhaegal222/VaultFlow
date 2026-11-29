# P3 — Accounting & Financial Management

2026-11-29. Initial implementation on features/backend-p3-accounting, based on eab8ce5593a6e8a8278e7fd5bc6c4fa372f5c453. Canonical backlog and C64 reviewed. G-01/G-02 policy approved; implementation gates remain open. No personal repository or data accessed.

| Package | Subtask | Status | Implementation | Test | Commit | Block |
|---|---|---|---|---|---|---|
| P3-C01 | Exact delta arithmetic | TESTED | LedgerDelta, shared MinorAmount; deposit/withdraw/SET/reversal, same-currency transfer, overflow checks | AccountingFoundationTest passed, CI 46317378905 | Initial P3 commit (Git history) | Not a posting implementation |
| P3-C01 | Persistence, P2 port, authority migration | IN_PROGRESS | Existing FinancialPostingPort, PostingRequest, PostingReceipt retained | No new integration evidence | — | Reauthorize and lock current P2 revisions and both transfer legs; period guard, immutable journal, idempotency, legacy ownership and migration |
| P3-C01 | Isolated persistent manual journal | IMPLEMENTED | Owned account enrollment, immutable posting groups, exact derived balances, replay and transaction locks | LedgerJournalTest authored; initial CI failed; corrective run pending | Journal increment (Git history) | Not exposed; period guard, P2 source identity, legacy migration and CI acceptance pending |
| P3-C01 | Immutable reversal and concurrent manual journal | IMPLEMENTED | Exact inverse, encrypted reason, source reference, DB uniqueness and trigger | Three feature tests and independent-process race authored; corrective CI pending | c6ef1f3963f4e67ae99d2147a67c23d01c32b772 | Period guard and P2 evidence integration pending |
| P3-C01 | P2 exact same-day transfer posting | IMPLEMENTED | Real FinancialPostingPort binding, source identity registry and revalidation under locks | ReconciledLedgerPostingTest authored, CI pending | Current increment (Git history) | Different dates, residuals, standalone flows, corrections, periods, legacy and acceptance open |
| P3-C02 | Periods | NOT_STARTED | — | — | — | C01 |
| P3-C03 | Exact normalization and dated schedule | TESTED | Seven enum frequencies, RationalMinorAmount, RecurrenceNormalizer, CalendarSchedule with explicit month-day policy | AccountingFoundationTest passed, CI 46317378905 | Initial P3 commit (Git history) | CON-12 defaults not assumed; schedule revisions, pauses and integration pending |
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

## Journal foundation increment

Prior CI 46317378905/job 141517273373 on 97f43e70dba1235ddeac8a874fabe9ba72db8520: PostgreSQL 17.12, 321 passed, 1740 assertions, one notice, no dependency advisories. Prior privacy runs 46317392138 and 46317378975 succeeded. This does not certify the new commit.

New internal LedgerJournal has explicit opening (including observed zero, never legacy balance inference), deposit/withdrawal, SET with expected current balance, same-currency transfer, owner lock followed by ordered asset locks, payload digest computed server-side, immutable database rows, composite ownership and denomination FKs, and exact SUM projection. Two legs are stored in one atomic group row, and exposed relationally through ledger_entries view; the second leg is structurally constrained for transfers. No materialized second balance authority. Current and as-of reads are scoped and return null before opening/knowledge. No P2 posting or API binding, no automatic import or legacy write. Internal manual command only: caller must supply authorized User context; this is not an endpoint or policy authorization. Opening is an explicit declared input, not verified evidence. First slice rejects dates before latest posting on any affected account, future UTC calendar dates, and stale SET balance; these conservative temporary restrictions are not approved product defaults. Overdraft policy is not assumed. Historical backdating, period close lock, evidence IDs/aliases, authoritative classification, legacy migration, retention/deletion policy and independent-process acceptance remain open. Database restricts deletion of enrolled accounts/assets/users until retention policy is defined; down migration refuses populated journal. No data migration. All test fixtures synthetic. Latest shared branch checked at 2a0d30bda0a8f5c35e60f11e2d42d7eff5f469a1; no overlapping paths in reviewed delta; integration via existing draft PR.

## Reversal and migration correction

CI 46317761452/job 141518497387 on 5d359e55f786d551c5d433dd637789d52415e484: 311 passed, 17 failed, 1576 assertions, one notice. Root cause SQLSTATE 42723: ledger_reject_mutation function survives migrate:fresh; subsequent migrations fail and tables absent (42P01). Corrected CREATE OR REPLACE FUNCTION (and view) without disabling triggers or weakening tests. Draft-only journal migration revised before integration; no production migration performed. Push privacy 46317761473 succeeded; PR privacy 46317766215 failed closed on prevention_pr_parent_mismatch due to advancing target, not a content finding. Recheck merge candidate when branch stable.

P3-C01 reversal: append exact opposite deltas, unique original reference scoped by owner, relational FK and PostgreSQL insert trigger verifying original kind, account identities, denomination, exact inverse and original effective date; replay reauthorizes and checks digest, changed payload or another reversal key conflicts. Reasons encrypted, no raw reason in logs. Original opening and reversal cannot themselves be reversed in this first slice; correction of opening and reversal-of-reversal policy not assumed. Reversal booking date stays monotonic and separate from original effective date. Three additional feature tests and one independent-process test (replay, competing SET, competing reversal) authored. Test-only worker requires testing/pgsql/vaultflow_test, cleanup only committed synthetic fixtures. CI pending. No P2 posting adapter or period close authority yet. Packages completed 0/14.

## Shared branch integration

Merge of shared backend pin c219cc26361a393177c8ec59316e3385f9f28c4c into P3 branch after comparing both descendants of eab8ce5593a6e8a8278e7fd5bc6c4fa372f5c453: 24 shared changed paths and 15 P3 added paths, no overlapping paths. Shared tree retained verbatim outside P3 paths. This merge does not integrate P3 into the shared branch or close PR #5. New acceptance required on merge commit. Prior corrective CI 46318081495 pending at this checkpoint.

## P2 posting boundary — limited exact same-day transfer slice

Inspected integrated HEAD e444f2dfde22eaf4fd0578f0da8a380ce7099153. Both prior backend runs still pending when inspected; fixed malformed single-dollar PL/pgSQL delimiter identified in draft migration (no deployed migration). Internal FinancialPostingPort now bound to ReconciledLedgerPostingService delegating to the sole LedgerJournal persistence method. Preparation binds canonical movement, its extraction ID, pair, current policy/window version, exact command and sorted source identities to a SHA-256 digest; post reauthorizes owner and all related accounts, locks documents then owner then accounts, revalidates CurrentTransferDecision and canonical projection, checks digest and source identities on replay. Same-day exact confirmed/reviewed-exact transfers only; no inferred cash-in-transit date, fees, standalone flows or salary posting. Unique reconciliation ID and source row IDs, all known aliases persist with extraction identity in the same transaction. Database validates owned pair/amount/date/currency and source relationships; service checks current evidence and all source insertions, no independent DB deferred completeness constraint yet. Existing reversed reconciliation or stale posted source fails closed for future postings; no automatic historical mutation. Manual reversal of P2-linked posting forbidden until coordinated reversal policy. New aliases require review rather than replaying a changed digest. Manual account opening remains declared, not verified or inferred from legacy. No HTTP or automatic P2 call, no legacy cutover. Four synthetic integration tests authored; CI pending. No new product default; date limitation is technical scope. P3-C01 remains IN_PROGRESS, 0/14 completed.
