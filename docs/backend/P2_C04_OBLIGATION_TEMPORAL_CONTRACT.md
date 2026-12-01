# P2-C04 / P3-C10 — Salary obligation temporal boundary

Status: review candidate, 2026-12-01. CON-07, approved CON-08, G-01, LMF-04/09, DOC-09. No new business-rule approval, posting authority, migration, API or acceptance. Source pin abace66863898bdb196c908ef7293c2582438e55.

## Observed implementation

- SalaryObligationRegistry 83f36619fd557b190d7c0c0815ded54f5d8422d2 stores immutable version, nullable expected_net_minor/due_date, explicit effective_on and known_at (assigned before commit), exact replay digest. It does not prevent a future effective_on, and does not establish a temporal selection policy by storage alone.
- CurrentSalaryReconciliation 23ec30aafad11c6d2923f562e8598cff24603356 chooses highest version regardless of effective_on or known_at, calculates due_status against current application civil date, returns unknown coverage and false overdue. Current allocation evidence is filtered by latest revision identity. A future-effective declaration can therefore change current expected amount/due or hold prior allocations before its effective date, if the consumer interprets the latest declaration as effective now.
- SalaryReceiptAllocation cfa44d759ed11084a4fcc94856caab44041f49ca uses the highest obligation version inside the document/owner lock scope. Changing the reader alone would make read and write authority disagree. Exact historical replay and current authority are distinct; inspect the full command/reversal contract before any change.
- ReviewedSalaryPayrollLink 7a8f08f2681cfc3285d4bd0a9d66b5660822e343 picks latest association with no stale fallback. Payroll document revision, obligation declaration revision, movement identity and allocation receipt are different axes.
- CON-08 preserves independent matching, due and coverage axes; approved rules include reviewed partial/split allocation, no automatic tolerance, no universal late-evidence cutoff. It does not specify the precedence of future, retroactive or competing effective obligation versions.

## Proposed contract questions for P2/P3/P5 review

| ID | Boundary to resolve before changing authority | Required evidence |
|---|---|---|
| ST01 | Latest declared version (optimistic write token) vs effective business revision (read/decision basis) must be distinct. | First declaration future only; current plus future revision; exact effective day; no effective revision. |
| ST02 | Effective date and recorded/knowledge cutoff are separate; decide precedence for backdated, same-effective-date and future declarations, and whether a superseding declaration can cancel a scheduled one. Do not silently fall back or retroactively qualify. | Deterministic test matrix; identical date with differing versions, later-recorded backdated declaration and out-of-order effective dates. |
| ST03 | Select read and allocation authority consistently under existing lock order; compare declaration CAS version separately from effective decision identity. | Read/allocate/replay/reverse under concurrent amendment; stale/foreign denial; no silent reassignment or duplicate reservation. |
| ST04 | Prior allocations remain immutable evidence even if their current validity changes; no erasure or new payment absence based on revision mismatch. | Partial and full payment before amendment, later review, reversal and no automatic monetary adjustment or posting. |
| ST05 | Null expected amount means unknown, explicit zero means a declared zero expectation, neither establishes received cash or unpaid residual. Payroll net and receipt amounts remain independent. | Actual service/API unknown vs zero with positive confirmed payroll and reviewed receipts; exact null vs nonzero difference. |
| ST06 | Due date, coverage and matching remain independent; do not activate overdue based solely on a date or unallocated movement. | Unknown due/scope, exact due boundary, partial and reversed receipt, closed-period P3 authority. |
| ST07 | Current scope is not historical visibility: stored known_at precedes commit; no inferred historical facts from versions, timestamps or current ownership. | Explicit qualified observation and causal/retention scope; HC02/04 limitations preserved. |

All seven review questions remain open for integrated acceptance. ST05/ST06 have scoped tests; this is not a new historical snapshot design. Until temporal precedence and read/write contract are reconciled, existing latest-version behavior is explicitly a limitation, not approved effective-time semantics. Do not introduce a new public command, change existing reader or allocation authorization independently, or make a claim about a person's financial history. Independent P3/P5/P0.11/P6 review required. Relevant #6, #40, #48 and #29. No source transfer or gate bypass.
