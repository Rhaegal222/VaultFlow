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

## Historical dependency inventory (additive v1 report)

Under sorted locks for the complete bounded imported-document scope, then the owner lock and scope recheck, the report now scans up to 10,000 owned batches/rows/reviews/edges per collection. It authenticates every indexed overlap review against its original encrypted mapping, rejects incomplete/unindexed reviews or invalid endpoints, and follows both inbound and outbound edges at whole-batch granularity from **all** historical imports of the revised document. This intentionally over-approximates affected rows because a batch review is atomic; the counts are not canonical economic aliases. The report counts stale imports, missing or nonsequential predecessor links and historical transfer pair/rejection references touching the affected rows. It does not authenticate older revision receipts or transfer snapshots in this increment, classify current transfer validity, expand across transfer counterparties, or inspect P3 consumed identities. Posting consumption is explicitly null. Scope overflow or invalid overlap evidence produces unresolved diagnostics, never activation. No new public endpoint or mutation. P3 and owner policy remain mandatory.

## Authenticated historical chains and transfer impact

Additive report: historical receipts of the revised document are authenticated against encrypted payload, digest, predecessor identity and full exact retained/new/retired row partition without invoking the current revision command. Revision gaps/missing receipts remain explicitly counted. Historical transfer and rejection endpoints extend the conservative whole-batch graph across accounts, including reversed decisions; affected captured snapshots use TransferDecisionEvidence::forDecision to authenticate original decision identity and binding, never infer present validity. Missing legacy snapshots are unresolved, not reconstructed. This does not independently rehash all original source ciphertext or authenticate chains of every connected document; no salary/ledger consumption or current authority. No activation or posting; owner policy and P3 gates unchanged.

## Connected revision chains and original source membership

Every graph-connected historical import now implicates all imported revisions of its document; all connected chains are checked for exact authenticated predecessor receipts and missing/gapped links. The original affected transfer snapshots additionally verify complete captured source membership against immutable owner rows and import identity, signed minor amounts, dates, currency/scale and original ciphertext SHA-256, with bounded total validation work. A missing, altered or duplicated source or inconsistent captured row count fails closed. This does not re-run historical matching policy, decrypt/reparse raw documents, authenticate unimported revisions, or establish posting consumption. Existing public historical receipt read behavior is unchanged; the stronger verification is internal to the locked prerequisite inventory. No activation or posting.

## Concurrent prerequisite regression candidate

Three independent-process PostgreSQL regressions exercise identical review replay and competing complete dispositions, review versus actual reprocess/confirm/import, and transfer confirmation versus actual reprocess. The synthetic worker holds a document lock while simulating the permitted pending transition and running real P1/P2 services in a single transaction; this tests admissible serialized outcomes, not production reprocess atomicity outside that harness or deterministic proof of both schedules. Historical receipt and reservation counts remain original, new rows remain held, no posting. Only test infrastructure changes; execution and independent QA pending.
