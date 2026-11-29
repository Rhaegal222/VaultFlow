# P2-C02 — Transfer Matching acceptance checkpoint

Status: IN_PROGRESS / NOT ACCEPTED. Baseline: d04168bead11c6f80055dab1413afcbf417075c8; legacy alignment 8fd8bb294ad489d5df6af68b5245e75da491220d. Scope: generic backend only, P2.04/P2.05 and relevant P2.18/P2.19; BR-05, CON-02, CON-21, G-01. P3 retains exclusive accounting authority.

Sources: CANONICAL_BACKLOG.md, BUSINESS_RULES_CATALOG.md, CONTRACT_CONSISTENCY_REVIEW.md, ACCEPTANCE_TEST_MATRIX.md (including C68–C70), and P2 implementation prompt sections 14–15. This checkpoint does not replace independent P0.11 acceptance or reclassify unreconciled historical sources.

## Verified baseline

- 46317173785 / 141516629872: 310 passed, 1699 assertions (corrected concurrent review test).
- 46317302762 / 141517026941: 311 passed, 1720 assertions (pair registry and reopening).
- 46317589112 / 141517938801: 311 passed, 1720 assertions (window registry).
- 46317639394 / 141518105006: 312 passed, 1745 assertions (window API and regression).
- One PHPUnit notice in each; no dependency advisories. Legacy alignment CI 46317945297/job 141519109421 passed 315/1760; privacy 46317945278 passed. No deployment.

## Criteria

| Criterion | Evidence and scope | Status |
|---|---|---|
| Opposite signs, distinct owned accounts, currency/scale and exact amount | TransferMatchingPolicyTest; StagedTransferReconciliationTest; SQL guards | Verified in synthetic staged scope |
| Reciprocal uniqueness; no nearest-wins; one minor unit candidate only | TransferMatchingPolicyTest; explicit residual and ambiguous exact tests | Verified in supported scope |
| Configurable three-day default | Versioned owner registry, window API, historical policy mismatch requires review | Verified staged and legacy configured-window tests |
| Unmatched declared transfer not external cash flow | StatementReconciliationService simulation regression | Verified simulation test |
| Stable movement identity, duplicate alias | CanonicalStatementMovements and overlap tests | Partial: complete lineage validation, supersession and multiple overlap chains depend on C01 |
| Atomic decision and reversal; owner isolation; no double role | Independent process races, shared active movement registry and direct SQL rejection tests | Verified cooperative/service and tested SQL paths |
| Reviewed residual, explicit reason, original cents | Reviewed residual test; declared fee is not verified fee | Verified one-unit residual; larger differences not approved for matching |
| Rejection and explicit reconsideration | Pair registry, reopening API, historical rejected/superseded state | Verified single cycle; repeated rejection/reclassification and reuse of reversed legs not supported |
| Decision evidence, method, policy, operator and reliability | Owner, row IDs, policy/version, exact vs reviewed kind, timestamp, encrypted reason | Partial: explicit operator identity/authority for automated vs delegated review, reliability and stable snapshot of full evidence scope missing |
| Current source validity and historical state | CurrentTransferDecision tests; source revision invalidation, new competitor, reversal | Partial: historical as-of reconstruction, reviewed invalidation and stale states beyond tested cases |
| Authorization and private responses | Existing exact/reversal tests; new full-token and foreign-owner manual command matrix | Verified manual route matrix in CI 46318128784 |
| No balance or transaction mutation | Staged tests and independent workers assert unchanged balance and zero transactions | Verified supported staged workflows |
| Legacy mutation safety | TransactionService update/delete and importBatch, legacy flag adapter | PARTIAL: guard and atomic batch implemented, CI pending; optional keyed replay implemented (CI pending), unkeyed clients, review intake and encrypted historical receipt implemented (CI pending); linked-row SQL and asset-delete tests passed in 46319043613; actual unlink, quarantine, reclassification and unguarded insert paths remain open |
| Historical parity and release gates | P0.10 residual intake, P0.11, P0.06 | OPEN: consuming package semantic review must establish applicable VAR/X sources; no personal history access; release security gate separate |

## Required before acceptance

1. Confirm new CI results, review actual named regressions and close remaining legacy mutation/orphan and atomic import issues without adding P3 posting authority.
2. Complete current projection coverage, explicit reclassification lifecycle and documented authority/lineage. Do not invent wider tolerance or treat declared fee as verified.
3. Check all affected historical parity obligations with independent P0.11 and record exclusions/dependencies. Do not access private sources or use unsafe history.
4. Address bounded owner-wide scope/lock contention, direct SQL invariants for remaining lifecycle transitions, and acceptance evidence on PostgreSQL 17.
5. Update the canonical backlog and P2 acceptance record only after all applicable gates pass. No package completion claimed here.

This checkpoint uses synthetic test evidence only. P2.20 initiated, not complete.

CI 46318128784/job 141519714820: 317 passed/1797, one notice, no dependency advisories. Manual authorization and reviewed residual invalidation tests passed.

Operational hold implemented for reviewed flag-only and reciprocal legacy links; unresolved scope refuses mutation. Quarantine is not unlink or accounting classification. CI pending; atomic unlink and explicit reclassification remain open.

PostgreSQL quarantine lifecycle safeguards authored: immutable review and hold rows, complete pair validation, inbound link prevention, historical structural validation. CI pending. Encrypted snapshot authority remains application-scoped; no unlink/release or P3 posting.

Read-only legacy unresolved cash-flow preview authored, exact EUR candidate subtotals and explicit unknown complete totals. This is a new non-authoritative projection, not a migration of existing consumers; actual unlink remains gated on consumer integration and reviewed lifecycle. CI pending.

Legacy dossier now consumes the same bounded candidate projection, exact category subtotals and explicit unknown completeness; legacy list/client consumers remain unverified. P5-C08 full snapshot/format parity not claimed. Actual unlink remains gated. CI pending.

Shared current legacy state expression authored for paginated list and period preview. List transfer exclusion is broader than legacy flag-only filter, with unknown currency preserved and explicitly labeled. CI pending; client-side adoption, direct detail/import semantics and actual unlink remain open.

Current detail/write/import response state alignment authored; fix HTTP query limit TypeError observed in CI 46320338538. CI pending. Cross-session dependencies #6 (P3 canonical consumer) and #9 (P5 web/mobile integration) explicitly gate actual unlink/reclassification; independent P2 lineage/decision evidence tasks remain actionable.

Mandatory protocol intake recorded in #7 (comment 7264101815), dependencies #6/#8/#9 checked. Exact encrypted-reviewed mapping versus relational index validation authored for current movement projection and replay; equal-value target substitution and encrypted mismatch regressions added. CI pending. No new authority, repair, chain inference or acceptance claim.

Multiple explicit overlap dependencies authored: authenticated dependency graph, stable roots, one root per reviewed batch, fail-closed cycles and transitive invalidation, bounded document locks. CI pending. Source supersession and historical as-of remain open; #6/#9 unlink dependencies unchanged.

Revision replacement intake authored: same-document later revisions remain unresolved, ordinary overlap cannot bypass, explicit complete proposed correspondence stored encrypted, no identity promotion. CI pending; activation, historical as-of and dependent decision reconciliation open; #6/#9 unchanged.

Revision receipt owner constraints, SQL lifecycle guard and private GET/POST receipt API authored. CI pending; no source identity promotion, no historical reconstruction, privileged-role bypass and source metadata lifecycle remain open.

Decision-time transfer snapshots authored for new confirmations and rejections, encrypted bounded scope, immutable UPDATE and private historical metadata API. No backfill or current/posting authority. CI pending; lifecycle reconstruction as-of and deletion safeguards still open.

Temporal lifecycle read authored, inclusive timestamp cutoff, no future events, explicit null source/coverage validity and no posting authority. Snapshot CI tests passed individually but guarded rollback caused two concurrency failures; scoped synthetic fixture cleanup authored. CI pending. Complete historical source reconstruction and retention remain open.

Transfer decision/event history UPDATE/DELETE and causal chronology safeguards authored, existing history validation and synthetic owner cascade regression; full CI pending. Recorded timeline remains non-authoritative; no full source validity reconstruction or privileged SQL guarantees. #13 producer correction verified at 1ad5130, independent QA pending.

C73 P2 synthetic historical acquisition scenario authored: clean financial tables, two owner scopes/order permutations, exact movement oracle, gap and overlap resolution, transfer replay and later source invalidation. CI pending. Full P2-C04 salary and correction scenarios remain separate; no release acceptance.

C73 historical statement test verified 619bb1c CI 46323229430 (351/2399). P2-C04 historical salary subset authored: missing competence evidence, out-of-order receipts/payroll, split late receipts, replay, correction/reversal/reallocation, exact cents and no posting. CI pending; overdue/coverage policy remains separate, no independent acceptance.

C73 payroll subset verified at 83c6567 CI 46323540019 (352/2502). Explicit #10/#13 migration lifecycle tests authored, actual migration methods on isolated synthetic transaction: populated refusal, non-destructive guard reapply, retained function, empty down/up. CI pending; no full migration-batch rollback or release acceptance.

#10/#13 migration lifecycle producer tests verified at 1d64cbc CI 46323833758 (356/2569), READY_FOR_QA comments 7264560690/7264561149. C73 invalid/unsupported/incomplete and corrected-amount source scenarios authored, no posting or automatic identity promotion. CI pending; independent residual QA and C73 release acceptance remain open.
