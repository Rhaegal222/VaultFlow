# P0.06 — Consolidated acceptance ledger
Date: 2026-11-29. Scope: security remediation, backend only. Deployment remains blocked.

## Independently actionable work
| Item | Disposition | Evidence |
|---|---|---|
| Binary inventory and owner classification | Complete within inventoried NUL-detected scope | 46296044031; OWNER_VALIDATION.md; 194 objects, 130 approved removal, 64 retained |
| Retained asset decoding | Verified on earlier revision | 46297993667; 54 images, 10 fonts, no decode errors |
| Metadata candidate transformations | Prepared, not applied to remote history | 46297993667; 25 PNG replacements, 30 chunks; failed rehearsal 46299687092 reached preparation |
| Latest asset/backend/content/prevention CI | Owner reports success; exact runs not supplied | BINARY_DISPOSITION.md |
| Gitleaks quantitative reconciliation | Verified for earlier rehearsal | GITLEAKS_RECONCILIATION.md; 22 original, 9 residual |
| Reverb source hardening and tests | Implemented | REVERB_RECONFIGURATION.md |
| Preventive path coverage | Implemented; owner reports workflow success | a4e476a; source review below |
| Independent verification preparation | Implemented, not final certification | fce28a7, e586179, 2d313f7, 1d04b07 |
| External exposure inventory | Partial | RESIDUAL_EXPOSURE_REGISTER.md |

## Read-only prevention policy comparison
Inspection of current prevent_private_paths.py and selective_rehearsal.py confirms that all explicitly enumerated obsolete path/mode classes in the latter are covered by the former: personal gitlink, .env, legacy export/signing extensions, classified generated document/image directories, exact financial paths, additional Apple paths, strategy instance, Fastlane Italian image paths and Python cache. The prevention policy is intentionally broader for .env variants, generated data extensions and cache paths. This is static policy coverage, not execution evidence or an exhaustive content scan. It does not prevent sensitive values in otherwise permitted source files. Existing unchanged risky paths are not checked by the incremental gate. Branch enforcement remains unverified.

## Deferred acceptance
P0.06.07: inventory/classification subcriteria satisfied within recorded scope; detailed latest metadata residual counters and exact run evidence missing. Do not equate owner-reported CI success with complete metadata acceptance.
P0.06.11: exact reconstruction blocked; failed run 46299687092. No actual backup, freeze, remote rewrite or approved final ref manifest.
P0.06.12: final fresh mirror, exact finding reconciliation, server retention, branch protection, PostgreSQL 17 on final candidate and staging runtime remain open.

## Owner-side evidence required where connector does not expose it
- Exact latest retained-asset run URL and residual review counters.
- Branch rules and required-check configuration evidence; do not activate destructive changes based on this ledger.
- Release/package/fork/cache inventory and external backup custody.
- Staging Reverb origin, TLS, token authorization and secret rotation disposition, without copying actual secrets.

Working conversation count 9/12 remains provisional; original twelve-item acceptance mapping has not been independently recovered in this increment. No new task closure, remote mutation or deployment approval.

## Latest owner CI attestation and scope closure — 2026-11-29
The owner reports all pipelines checked are succeeded, following the retained-asset acceptance hardening (3b48754, d826257), prevention range changes (427b6bf, 1c9ca44, 9b1d7a5, 3d50baa, a8f5fce), shared classifier fix (85c038c, 7342469), and backend resolver change (0797032). This supersedes earlier pending-CI notes for owner acceptance, but does not independently bind each result to a run ID or tested SHA. The latest commit-associated PR-run and combined-status queries return no entries. Earlier independently verified selective rehearsal failure 46299687092 remains the latest directly identified result of that workflow; no assumption about a newer rehearsal or remote erasure.

P0.06.07: accept the inventory/classification and candidate metadata validation deliverable on owner attestation (194/194 inventoried binary objects classified; eight owner dispositions; 130 removal candidates, 64 retained assets; strengthened asset CI requires 54 validated image candidates and zero unresolved metadata/trial counters under its defined heuristic rules). Exact latest CI counters have not been independently retrieved. Generic strategy semantics are preserved in STRATEGY_DATA_SEPARATION.md and canonical backlog; implementation parity is not asserted. Exact residual Gitleaks identity reconciliation belongs to P0.06.12 per GITLEAKS_RECONCILIATION.md and stays open. This is a scope-limited owner-attested acceptance, not independent technical certification, and must be reopened if later evidence contradicts it. Working task count: 10/12 on this basis; independently certified overall count not established. P0.06.11 and P0.06.12 remain open; final checklist unchanged.

External checks in this increment: release collection returned zero visible releases (first page, up to 100); forks endpoint unavailable. Rulesets endpoint returned HTTP 403 with GitHub's plan restriction; main/develop branch protection endpoints returned HTTP 403 inaccessible to integration. No inference of absent protections or forks. Keep repository private. No merge, force push, deletion, backup, remote history rewrite or deployment approval. Stop speculative scope expansion; next work depends on actual rehearsal and final acceptance evidence.

## Published rehearsal correction — 2026-11-29
Verified remote commit f73f2c90a971eace8bc24205ed5ab8fd84b94afc on features/security-remediation: one changed file versus 1fdc3fb, scripts/security/selective_rehearsal.py (blob 67dd96190f7ec78ff4cf2703df68fb05cca59ac4). Read-only source review confirms temporary mirror configuration and isolated worktree environment described in the owner's report. The reported 25/25 local unit tests are owner-supplied evidence, not independently executed in this session. Earlier verified failure run 46302452420 and owner-provided update-index exit 128 diagnostics remain historical evidence. Commit-associated workflow and combined-status queries return no entries; the corrected push run has not been independently retrieved. Implementation published, rehearsal acceptance pending.

At comparison before this ledger update, backend branch has 139 exclusive commits and security branch 88, common ancestor 89a7a324fcb2aef1498f11239fc48464a58eb7d0. Any future integration/freeze must use newly pinned heads, not these moving snapshots. No merge or remote rewrite performed.

Next acceptance evidence: exact corrected rehearsal run ID, tested SHA and successful job, zero unexpected history/tree/source/parent/ref discrepancies, review of aggregate residual findings; then backup custody and recovery evidence, coordinated freeze and separate approval of final scope. Post-remediation independent verification remains conditional on actual remediation. Do not equate unit suite success or a preliminary rehearsal with final certification. Working count 10/12 unchanged. Deployment remains blocked.

## Successful isolated rehearsal — 2026-11-29
Directly verified GitHub Actions run 46307444101, job 141485922536: success, including isolated reconstruction and independent rescan. Logs contain the correction commit SHA. Aggregate evidence: verified_commits=422, unmapped_commits=0, historical_expected_removals=1968, historical_unexpected_changes=0, historical_source_removals=0, historical_parent_mismatches=0, obsolete_history_paths_remaining=0, unexpected_removed_paths=0, source_paths_removed=0, modified_paths=0, added_paths=0, refs_preserved=12. Image candidate transformations: 25 blobs, 30 chunks, 0 JPEG segments, 27 ref-level replacement occurrences. Historical signature headers removed=10; backend paths removed=4; review these authorized scope effects before final acceptance. Priority candidate counts and residual_candidate_blobs=0 after rehearsal. Independent Gitleaks findings=9; exact identity reconciliation still required. rehearsal_only=1. This satisfies the preliminary isolated reconstruction gate for the observed snapshot, not remote remediation or final certification. Actual protected backup and restore, coordination/freeze, final scope approval, independent final verification and deployment gates remain pending. Working task count 10/12 unchanged. No remote history mutation authorized or performed by this increment.

## Scope impact and residual reconciliation — 2026-11-29
Read-only GitHub tree metadata check at backend commit f58246637434d0bcd5962a0f0781cf19c9251ae3: recursive tree not truncated, 1650 non-tree entries inspected. Four paths match explicit obsolete-path predicates: one legacy financial artifact, two obsolete export/signing format paths, one personal strategy instance. No private artifact contents or personal repository inspected. This agrees numerically with backend_paths_removed=4 in run 46307444101; the backend head used in that rehearsal was not independently pinned to this tree. Whole selected-blob effects and exact snapshot correspondence require final candidate review. Source-loss counters in rehearsal were zero under the implemented checks.

Gitleaks reconciliation updated in db93ee2: latest 9 findings agree by category with the earlier rehearsal and owner dispositions; individual identities remain unresolved. Historical signature headers removed=10 in the successful rehearsal. Rewriting signed commit contents or ancestry invalidates original cryptographic signatures; do not claim signature continuity. Record this consequence explicitly in final owner scope acceptance; protected original evidence custody and applicable signed-tag/ref review remain pending. No approval inferred for irreversible updates. No new task closure, backup, remote history modification or deployment approval.
