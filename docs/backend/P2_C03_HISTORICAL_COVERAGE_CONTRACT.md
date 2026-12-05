# P2-C03 — Historical source lifecycle and coverage contract

Status: review candidate, 2026-12-01. CON-09, LMF-05, DOC-08, CON-10; issues #6 and #29. No new product policy, migration, activation, API, ledger authority or package acceptance. Source pin fb83832520831002cd60e00d1fdfd69666741346.

## Existing evidence and limits

| Source (exact blob) | What it establishes | What it cannot establish |
|---|---|---|
| RecordedStatementIntervals 6a2ef03d8b137d7daee745f7b4356e2f4ef7338a | Current authorized account, retained import metadata, inclusive stored-second cutoff, bounded interval union | Historical account scope, commit visibility, source qualification, missing history or posted coverage |
| StatementImportApplication ae11b7e8eb164b4dec890c6b3402177cb5d5ef43; staging schema 13a985beec19041953caf44c66f9c900a3b5d5b6 | Owned import and extraction binding; known_at assigned before commit | Actual visibility at that instant; ordering of same-second imports |
| Document lifecycle writer 5fc6cdf7591759724571ccf5f0f5c2b91bec9373; event schema 689d66b79e226c19b2cc89a1a301f695c2f60315 | From/to status and event ID written with state transition | Revision and validation state at every transition; commit ordering across transactions; completeness across deletions |
| Extraction/review schema 51b9d50312083198bc05ad09aa3565efe29d150c; review service b79d543e24094dd9fa770c322ada71bdb790aa52 | Retained revision and review decision with creation metadata | Historical validity after reprocess, exact commit visibility or full retention |
| Processing 59aefb67f138587845d11f505c22834b2104d62d | Revision advances at processing claim before extraction is created; claim and completion are separate transactions | Reconstruction by extraction revision alone, especially failed or interrupted attempts |
| Retention 133b8ca85b988a71ab82666eddcf0a8c7c5d32d5 | Locked owner-requested deletion denies current processing/validated and any retained historical confirmation or linked payslip; permitted unapproved evidence can be deleted | Universal historical completeness, administrative erasure disposition, backup/WAL retention |
| CanonicalStatementMovements 6c2df1c4a2ea21b70cdaa7a1d79d21daae4e0999; StatementRevisionReview f44f63a7f783542c91a04d047946e9bc4e6069fc | Current revision eligibility and held correspondence | Historical canonical identity, historical posting or active replacement |

## Distinct questions and proposed evidence boundary

1. Civil requested period: Gregorian date-only inclusive range; independent of application timezone. Not a timestamp.
2. Stored recorded-time inventory: existing service; receipt metadata retained today with stored known_at at or before cutoff, whole-second precision. Its complete status refers only to the union of those intervals. UUID ordering is deterministic output, never a chronology.
3. Historical source qualification: needs complete revision-specific document transitions, validation, review/extraction identities, import identity, explicit invalidation and retention bounds, all under owner scope. A processing claim can invalidate current eligibility before another extraction exists.
4. Historical resolved movements: also needs accepted overlap/revision/transfer decisions and their invalidations as known at the qualified boundary. Do not equate imported or reviewed correspondence with active identity.
5. Historical posted coverage: P3 alone can establish postings, corrections, closed-period scope and completeness. Do not infer it from source evidence or a current ledger query.
6. Required account scope: an explicit versioned account requirement for the requested period, independently known at the cutoff; current ownership authorizes the read, not historical membership. Missing scope stays unknown.

For a future journal, candidate minimum fields are owner/document identity, revision before/after, status and validation before/after, event kind, extraction/review/import references when applicable, causal predecessor, recorded timestamp and explicit precision, immutable event identity and coverage/retention boundary. Record alongside the state change in the same transaction. This gives atomic state/event consistency, not commit-time visibility: application clocks, SQL statement time, sequences, UUIDs, transaction IDs and higher timestamp precision are not proof of commit ordering. A snapshot-based attestation or separately qualified durable publication/commit evidence design must define exactly which history is observable. No enabling PostgreSQL commit timestamp tracking, WAL reading or external journal without separate architecture/security review. Do not label a reconstructed recorded-time timeline as historical transaction visibility.

A future read result must describe its basis, knowledge cutoff and precision, account scope, covered history boundary and unresolved provenance. Unknown/partial must stay distinguishable from observed gaps and zero. Keep current authorization and historical eligibility separate; no bypass through archived IDs or a prior receipt. Do not backfill invented events for pre-journal history. A later source or policy version must not silently overwrite an earlier observation. Retention and legally required erasure rules need explicit cross-session/privacy disposition; do not retain deleted private evidence by inventing tombstones or raw content. Existing P1 deletion policy is unchanged. No general historical replay guarantee is inferred.

## Acceptance matrix — all open, proposed integrated tests

| ID | Synthetic schedule | Required observable |
|---|---|---|
| HC01 | Import late relative to civil period; cutoff before and at stored time | Existing recorded inventory excludes later stored receipts, never claims actual past visibility |
| HC02 | Same-second commit and rollback; independent observer before and after commit; deliberately delayed commit | Stored timestamp and ID alone cannot distinguish visibility; qualified snapshot evidence must distinguish committed/rolled-back state |
| HC03 | Validated revision then processing claim, failed/interrupted extraction, later confirm/reject | History includes claim even without extraction; old receipt remains separate from eligibility |
| HC04 | Two same-second transitions and overlapping concurrent operations | Causal chain and atomic change, no ambiguous ordering promoted |
| HC05 | Previously approved document now pending; deletion denied; unapproved document deleted | Existing retention behavior preserved; missing/deleted history never treated as proof of absence |
| HC06 | Owner mismatch, missing historical account requirements, changed scope | Foreign denial; missing scope unknown; no historical authorization grant |
| HC07 | Missing/altered event, incomplete retention boundary, legacy pre-journal history | Fail closed qualification; retained metadata may remain diagnostic only |
| HC08 | Historical overlapping and held revision with later resolution/correction | P2 historical identity distinct from active revision and P3 ledger correction |
| HC09 | Source interval complete with missing posting coverage or closed period | Posted completeness/actuals unknown until P3 attestation; no rewriting closed history |
| HC10 | 10000 intersecting retained imports, 10001, outside-range and after-cutoff controls | Exact boundary returns full bounded set; overflow typed rejection without partial result |

Existing executed tests cover only portions of HC01 and owner denial (20864c46 Backend 46715519794, 549/5332); civil date tests at 6d87a121 Backend 46716258815, 551/5357. New test candidate 241690eee738fe9161a2186f7795705d24a8e2ea extends same recorded second and actual P1 retention service deletion/refusal after simulated current invalidation; not actual reprocessing or independent commit visibility. HC02–HC10 not accepted. No PostgreSQL execution of new test at authoring.

## Ownership and next gates

P1 owns source lifecycle and retention write contract. P2 owns statement receipt/coverage and qualified source adapters. P3 owns ledger/closed-period scope. P5 must preserve basis and unknowns in any eventual consumer; P6 and P0.11 review exact integrated evidence, P0.06 reviews retention/security boundaries. No authority to change another package's writer, activate a runner or bypass #14/#16/B01. Before implementing authoritative historical reads, agree on observation semantics and minimum event/retention contract, verify independent actual PostgreSQL 17 schedules, decide any new retention or temporal policy explicitly. Until then all four historical axes in RecordedStatementIntervals remain null.
