# VaultFlow — develop convergence and branch cleanup plan (COORD-13)

2026-12-01 — Owner directs coordination toward merges into develop, cleanup, and a single common restart point. This plan is a coordination execution order, NOT a waiver of D16-D, #14/#16, independent QA or permission to delete refs/history. P6 is sole operational integration lead; Orchestrator coordinates, Guardian audits coverage. No new issue or reference required to prepare the plan.

## Exact observed branch inventory

These are moving-ref observations; refresh at window entry. Ahead/behind values are Git ancestry counts, not additive work estimates.

| Ref | Observed SHA | Ahead/behind develop | Ahead/behind shared | Disposition |
|---|---|---|---|---|
| develop | de46499dd59db5dd1a8b5c1b11b530365ba45311 | 0/0 | — | eventual reviewed baseline |
| features/backend-development | 24b3835305cc5fdd28a3cd773351adca8a78de1d | 577/0 | 0/0 | current canonical shared staging |
| features/backend-p3-accounting | 79a1dce33dfa6ca4ab11d32790ce9a4a44cc3d0a | 640/0 | 149/86 | PR19, preserve unique contributions |
| features/backend-p4-financial-intelligence | e7c3a16a3243954b628e3329ef1ac33a2a838729 | 614/0 | 123/86 | PR11, preserve unique contributions |
| features/backend-p5-platform-services | 39226c45c6e6ea1e467bb104eff79b5ba0117eff | 587/0 | 96/86 | PR18, preserve unique contributions |
| features/backend-p6-integration | fb92d270074320535e3ac9a7b8172dce4d38add1 | 568/0 | 80/89 | integration evidence/tooling, selective review |
| features/cross-session-coordination | 229c13f940a12e631ef62145bbef0df0c3b13458 | 475/0 | 13/115 | own docs review and preserve |
| features/project-guardian | d33acc39f622a2ecf0352bb6f632e4d3443c89a9 | 561/0 | 51/67 | canonical review docs/evidence |
| features/backend-integration-c79-selective | 0ba31481910da17da77806277785d068e8e853ca | — | 0/174 | ancestor of shared; proposed archival candidate after evidence review |
| features/backend-integration-c79 | 50350b367d8995dec99bfb19f1ea43cc62cb95a9 | — | — | PR15 quarantine, do not merge |
| features/backend-p6-verify-merge-a8beab5 | a8beab5fc7f1f2be2cc5b3e8893268746a9bdd7e | — | 68/86 | diagnostic evidence, not merge target |
| features/backend-p6-verify-pr11-d89d8cc | 42c3dd00099f927c58817504cfe188b511a29ca1 | — | 67/93 | diagnostic evidence, not merge target |
| features/security-remediation | 1c9544d912338b74edb2526e39aca29d519527f4 | — | — | retain for #16 authorized disposition |
| feature/vaultflow-next | b8450b7395399d600e5b696bb321bdf8ed6b7f59 | — | — | historical parity inventory, do not blindly merge |
| le-mie-finanze | e74ea0b34fc29bbdd104f487553561bd1290413c | — | — | legacy source, semantic traceability only until reviewed |
| claude/optimistic-hamilton-q1ldsg | f3a6bfaeb32d35e0b3e9df81b00c1c66ac39f7d0 | — | — | PR2 targets main; reconcile STD-008 scope with current implementation, not direct main merge |
| main | 73df44520d7abde564d48a0964f6b14c87ba6fd7 | 0/62 | — | unchanged; no release/deploy |

All seven active work refs are descendants of develop. PR11/18/19 REST base metadata d89d8cc differs from current shared; PR15 base 7c24b044; not proof of eligible merge. PR2 mergeable flag alone insufficient. No historical content fetched for legacy/quarantine classification.

## Execution phases and ownership

0. Convergence priority immediately: defer discretionary feature expansion in favor of correcting failures, reviewing existing candidates, manifesting unique contributions and gate resolution. No blanket indefinite freeze; P6 proposes bounded window only at eligible exact pins, all writers acknowledge, including P2 shared branch. Each session returns pinned branch, reviewed/unreviewed scope, necessary dependencies, migration order, unique paths, held work, safe subset, outstanding CI/QA and explicit exit conditions. Do not fetch/pull/merge just to read docs.
1. P5/P6 disposition #14/#16. D16-D permits existing-ref development only within scope; no new references/history transfer/guard edits under unresolved applicable gates. Obtain owner support case or approved evidenced alternative, custodian diagnostic disposition. Never treat a clean tree or squash/cherry-pick as historical clearance. P6 can prepare exact metadata/allowlist and reviewed route now; activate only under approved gates. Keep PR15 isolated. If scope-specific eligibility is possible, document why with independent reviewer and owner disposition rather than assume exemption.
2. First eligible pilot B01: reuse existing 17-row manifest, re-pin and validate current sources/target, resolve dependency closure, inspect final selected diff and migration ordering, exact independent QA and unchanged privacy checks. No implicit admission of successor generation/deadline files. P6 determines sequencing with existing shared canonical staging, not retargeting to develop to avoid failures.
3. Incremental integration waves to shared: P2 canonical shared baseline; P3 accounting/identity and P5 retained authorization as coordinated joint contract where required; P4 valuation/projection and other independent safe subsets when producer prerequisites proven; P5 consumer/platform; P6 certification/tooling; Guardian/Orchestrator accepted docs. Topological ordering, not rigid all-or-nothing milestone merges: safely held/unbound scopes can be admitted only when exact acceptance and gates allow, unfinished scopes remain explicit residuals. Every batch: source and target SHA, exact selected commit/blob list, dependency/migration conflict disposition, actual combined PG17 clean-install/rebuild and regression CI, both applicable privacy checks, non-author review, no new user-facing authority. Stop on failure; no later batch on failed base.
4. Reviewed shared->develop integration via PR once combined candidate eligible. Keep current develop intact until successful reviewed integration; record exact final develop SHA, test/QA/held-feature matrix, no release claim. Do not move main. No force push or reset. No direct writes to develop to bypass PR.
5. Common restart: all agents acknowledge exact new develop baseline; P6/owner agree short-lived task branch policy, transfer only residual unique work via reviewed path, no new long-lived parallel branches or concurrent publishers. A clean checkout is not a real-data reset. Continue canonical shared staging until explicit workflow change approved/recorded.
6. Cleanup separately: classify each of 17 refs as retained, integrated, superseded or quarantine; verify no unique untransferred work, open PR, evidence or historical investigation depends on it. Ancestor selective C79 is candidate, diagnostics have distinct proof pins, legacy/security/quarantine not delete candidates by default. Preserve immutable evidence links and recovery plan; closing redundant PRs or deleting refs requires separate explicit disposition/approval, no history rewrite or sensitive content copying. P6 reports branch-by-branch readiness; Guardian verifies traceability. Keep active coordination until all agent baseline ACKs.

## Latest exact candidate evidence at inventory

Actual push Backend log summaries all green: shared 24b38353 46539364100/142273700210 539/4726; P3 79a1dce3 46539425288/142273900606 637/6990 incl FundConfigurationRegistryTest and LedgerConcurrencyTest; P4 e7c3a16a 46539500478/142274160260 644/9537; P5 39226c45 46539348670/142273651263 597/5634; P6 fb92d270 46539147386/142272956685 529/4364. One notice each. Exact privacy push run metadata success for all; PR failures persist P3/P4. Distinct candidates, no integrated CI. P3 previous 43-failure configuration candidate recovered in successor CI, independent fixture/constraint review pending. No new tests executed by Orchestrator.

## Definition of done

One reviewed develop baseline, exact SHA acknowledged by all active sessions, all carried contributions mapped, outstanding issues kept with named owners and held scope, no lost unique commits, branch cleanup decisions explicitly recorded, no weakening of privacy or financial safety. No claim that all 32 issues must close before a safe incremental integration, or that successful integration closes them automatically.
