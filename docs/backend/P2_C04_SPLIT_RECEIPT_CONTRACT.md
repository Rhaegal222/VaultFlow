# P2-C04 / P3-C01 — Reviewed split receipt capacity and persistence boundary

Status: isolated arithmetic candidate, 2026-12-02. Approved CON-08; G-01; LMF-04; DOC-09. No new product policy, migration, API or posting authority. Intake pin dae2270ea8d862d31df7ebf939def206b0795cb6.

## Existing constraints

- SalaryReceiptAllocation cfa44d759ed11084a4fcc94856caab44041f49ca allocates whole positive canonical credits to one obligation; rejects any already active movement. CurrentSalaryReconciliation 23ec30aa requires exact equality of each movement and allocated amount.
- Migration 2026_11_29_200700 blob 4c6020dca0a8a7fd3037f59b3a96219dfed486eb: salary_receipt_active primary key movement_id; allocations keyed decision_id/movement_id. Migration 201500 blob fdc8bcc9df797f67924e6d0eed4f40ac6d144114: allocation trigger enforces whole amount, role reservation keyed by movement and insert/delete per active row. Removing only the uniqueness or equality check would invalidate existing capacity and role guarantees.
- P3 review #6 7323571429 confirms temporal obligation revision affects current salary posting basis and economic qualification without changing posted cash. ST01–07 remain open; require explicit civil observation date and unchanged journal IDs/digest/amount/balance, correction status, replay vs fresh authority, no automatic reversal/reposting.

## Isolated implementation

SalarySplitCapacity at 1eff048e4d9d55a4faed27ee76a813c07af41076 checks known integer minor-unit receipt capacity minus already allocated amount and each explicit positive allocation against the independently supplied obligation residual. Unique normalized UUIDs; at most 100 entries (technical bound chosen to match existing reviewed command, not a financial rule). Deterministic sorted output, exact integer remainder, no automatic tolerance, no implicit distribution or matching. Null, malformed, duplicate or excessive capacity fails closed; no partial output. Inputs are not authoritative merely because this arithmetic accepts them. No database or application binding.

## Required joint design before persistence

| ID | Candidate requirement |
|---|---|
| SP01 | One canonical owned positive credit with exact denomination and current verified lineage; all targets independently verified, current obligation/revision/payroll links and explicit reviewed amounts. Unknown remaining capacity is not zero. |
| SP02 | Preserve one exclusive salary role per economic movement across all active shares, mutual exclusion with transfer and consumed/posted authority; do not release role until last valid active share is reversed. No alias-based duplicate capacity. |
| SP03 | Immutable per-share evidence and operation digest; separate active membership and receipt-level capacity. Aggregate across all active shares under common physical lock, enforce receipt and each obligation capacity in database as well as application; no tolerance. |
| SP04 | Atomic complete multi-target decision; deterministic document/owner/account/credit/obligation lock order subject to P3 review; recheck source identity and all sums; rollback if any target fails. Historical replay separate from fresh authority, reversal targets exact decision/share without deleting history. |
| SP05 | Existing whole allocations migrate as a single full-capacity share only after exact reviewed audit; no inferred backfill, no migration until current guards and consumers reconcile. |
| SP06 | P3 must distinguish one bank cash posting from multiple economic classifications; preserve original reservations, conservation, closed periods and corrections. P5 wire contract must not interpret a partial share as another bank movement. |
| SP07 | Actual PostgreSQL independent-session acceptance: exact split, partial remainder, zero/unknown, duplicate/foreign/alias/stale, concurrent combined over-capacity, transfer vs share, reversal vs allocate, stale payroll/obligation, replay and conflicting digest, rollback and old data migration. No actual production binding until jointly reviewed. |

All SP criteria OPEN for integrated acceptance. Arithmetic unit tests alone do not prove source qualification, authorization, race safety or ledger completeness. P2/P3/P5/P6/P0.11 review required. #6/#29/#48 and #14/#16/B01 gates unchanged.
