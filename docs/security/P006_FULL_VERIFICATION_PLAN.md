# P0.06 — Full verification plan
Date: 2026-11-29. Status: proposed audit structure, not final certification. Deployment remains blocked.

## Provenance and scope
SEC-01 through SEC-14 in SECURITY_AUDIT_PLAN.md are the canonical audit workstreams. The working 12-task count is historical and provisional: the full original P0.06.01–12 titles and acceptance mapping have not been recovered. P0.06.07 (document/binary analysis), P0.06.11 (history remediation), and P0.06.12 (independent post-remediation verification) are identifiable in existing records. V01–V12 below are **new verification control IDs**, not reconstructed historical task IDs. Do not equate 10/12 owner-attested progress with independent certification. Preserve all ten FINAL_ACCEPTANCE_CHECKLIST.md gates.

## Evidence matrix
| Control | Scope and canonical workstreams | Current evidence / disposition | Pass criteria and remaining evidence |
|---|---|---|---|
| V01 | Inventory and incident scope (SEC-01) | Partial; seven visible branches, twelve refs in rehearsal 46307444101; tag listing unavailable | Complete pinned visible refs and documented external gaps; repeat inventory at freeze |
| V02 | Confidential historical/current content scan (SEC-02/03) | Prior scan 46290696804; successful rehearsal priority counters zero | Independent scans of final candidate and final state; no unresolved high-priority candidates, coverage limitations recorded |
| V03 | Individual finding classification (SEC-04) | Original 22 and residual 9; owner dispositions recorded, identity not established | Nine residual identities reconciled privately; zero unresolved/ambiguous findings; no raw data exported |
| V04 | Containment and data boundaries (SEC-05) | AGENTS.md and prevention policy; current and historical scopes differ | No private submodule initialization or private data transfer; generic target branches comply; deployment remains gated |
| V05 | Credential disposition (SEC-06) | Owner attestation in CREDENTIAL_ROTATION_CHECKLIST.md; Reverb tracked separately | All relevant credentials have reviewed owner/service disposition; revocation/rotation where authorized and applicable; no actual values recorded |
| V06 | Synthetic fixtures and generic rule preservation (SEC-07) | STRATEGY_DATA_SEPARATION.md; BR-13/19 planned P4; rehearsal zero counted source losses | Verify source and contracts preserved, synthetic tests pass; no claim of full backend parity or P4 completion |
| V07 | Document/binary analysis (historical P0.06.07; SEC-03/04/07) | 194 historical objects classified; 64 retained assets; owner-attested scope closure; 25 image transformations in successful rehearsal | Bind exact asset CI to tested SHA; confirm approved dispositions, preserved visual/font semantics and no unresolved metadata flags on final candidate |
| V08 | Prevention and target integration (SEC-12) | Scripts and CI implemented; all seven branch protection flags false at last check | Review overlapping branch changes without losing backend work; required checks enforced or formal blocker; verify all target branches |
| V09 | Runtime authorization and Reverb (SEC-13) | Source hardening and tests implemented; staging unverified | PostgreSQL 17 backend tests, runtime privacy/access checks and staging Reverb authorization evidence; approved configuration |
| V10 | Readiness, protected recovery and authorization (SEC-08/10) | Synthetic recovery validated; real backup, freeze, full manifest and final approval pending | Owner-controlled backup and recovery proof, coordinated freeze, confirmed ref scope and explicit approval including signature effects; no irreversible actions before gates |
| V11 | History remediation (historical P0.06.11; SEC-08/09/10) | 46307444101 success: 422 commits, 12 refs, zero unexpected history/tree/source/parent discrepancies; rehearsal only | Final snapshot independently validated; all readiness gates satisfied; authorized remediation and verified intended refs, retention effects reviewed |
| V12 | Independent certification (historical P0.06.12; SEC-11/14) | Verifiers implemented; final state does not yet exist | Fresh independent scans and ref checks, individual reconciliation, residual external-surface dispositions, PostgreSQL 17 and runtime verification, prevention enforcement, checklist signoff and deployment decision |

## Review sequence and owners (roles proposed, not assigned)
A. Security reviewer: V01–V09 read-only evidence review; bind test results to actual revisions. Do not reopen passed criteria absent new evidence or scope drift. Maintain unknown status where APIs are unavailable.
B. Owner and authorized local custodian: resolve private finding identities, real protected recovery, external service and administrative gaps. Provide sanitized totals and evidence references only.
C. Branch owners: coordinate freeze and final integration scope. Require explicit owner approval for irreversible actions; do not treat this plan as approval.
D. Authorized security operator: V11 only after readiness and separate approval; existing runbook and policy govern.
E. Independent reviewer: repeat V01–V09 on final state where applicable and perform V12; no self-certification from rehearsal output.

## New synthetic recovery verification
Executed in this session on disposable synthetic repository only: Git 2.47.3, GnuPG 2.4.7; bundle verified, AES-256 encryption succeeded, incorrect password rejected, decrypted bytes identical, strict fsck passed, three refs matched and two branch trees matched. Temporary directory cleanup configured. No actual VaultFlow backup or private data accessed. This is newly independently executed evidence; earlier local-test claims in the ledger/runbook should not be treated as independently established without execution records.

## Evidence format and exit conditions
For each control record result (PASS / PARTIAL / BLOCKED / NOT RUN), scope and tested SHA, run or local evidence ID, reviewer role, date, limitations, and outstanding actions. Separate owner attestations, source inspection, synthetic tests, CI and final-state validation. Do not publish secret values, raw matches, private reports, or backup material. If scope changes, rerun affected controls before signoff. No final P0.06 closure or deployment authorization until every mandatory canonical checklist gate is met. Where the original twelve-item mapping remains unavailable, report verification controls separately from the provisional historical count.
