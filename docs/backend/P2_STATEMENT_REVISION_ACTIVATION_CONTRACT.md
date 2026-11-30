# P2/P3 — Proposed statement revision activation boundary v1

Issue #29; BR-04/05, DOC-05, CON-02/09/20, C73/C77. **Proposal, not approved activation policy.**

The historical review receipt is immutable correspondence, not active identity. The internal P2 activationPrerequisites report is always held and grants neither posting nor activation authority. It replays the authenticated complete mapping under document/owner locks, checks current validated revision and latest imported predecessor, exact dates/amount/account/currency/scale, returns counts of retained exact, unmatched new and unmatched retired rows, and counts bounded direct historical overlap edges. A stale revision yields no current correspondence assessment. No new receipt or ledger mutation is intended; this is not a public endpoint or replay-safe mutation command. A zero direct edge count does not prove absence of transitive aliases, transfer dependencies or prior consumed IDs. The predecessor may itself have been held: latest imported does not mean latest active.

## Proposed policy requiring explicit owner approval and joint P3 review

- Exact retained correspondence is only a candidate for preserving economic identity; no automatic alias promotion even where dates and amounts match.
- Changed amount or either date cannot be a retained exact alias. Treat new and retired unmatched rows as separately unresolved; no inferred replacement pairing.
- Never release consumed source IDs or silently repost. P3 must retain original journal entries and closed-period attestations and specify explicit correction/replacement operations in an authorized open period.
- A later revision must invalidate any unexecuted activation candidate. A final versioned activation command would require expected revision, exact reviewed receipt, explicit disposition of unmatched rows, complete authenticated transitive overlap and transfer dependency set, P3 correction/consumption evidence and atomic locking/replay. No such command exists yet.
- Revision gaps and predecessor chains require explicit review; no skipped activation assumption. Concurrent reprocess, overlap and correction must be covered by integrated PostgreSQL 17 tests.
- P0.11 independent QA and P6 cold-start acceptance remain separate gates. Until approved and implemented, canonical movements continue to hold every replacement.

## Remaining work

Transitive dependency and transfer impact, consumed source IDs, multi-revision policy, changed row disposition, concurrent reprocess proof, stable command receipt and P3 ledger correction authority. Direct edge count is diagnostic only; no completeness or qualification claim. No new data retention or deployment permission.
