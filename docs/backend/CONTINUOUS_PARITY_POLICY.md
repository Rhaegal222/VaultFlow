# Continuous functional parity and backend QA policy

Effective 2026-11-29. Scope: generic VaultFlow Laravel backend, branch `features/backend-development`. This policy formalizes the owner's P0.11 mandate. It does not change official milestone acceptance or certify deployment.

## Two independent tracks

- **P0.11 — BASELINE**: initial known-scope register consolidation. Close only when all known rules are classified; implementations/gaps and residual acceptance obligations are traceable; responsibilities and dependencies assigned; registers consistent at a pinned commit. An absent or deferred implementation does not block baseline closure if its gap, owner and acceptance obligations are explicit. Unknown or unresolved material audit gaps must remain visible. New discoveries extend the known scope without invalidating earlier evidence automatically.
- **P0.11 — CONTINUOUS**: permanent independent review across P1–P6, including incremental verification, regression analysis and milestone-specific certificates. Remains CONTINUOUS while development continues; at P6 supplies evidence, not a substitute for security/deployment gates.

P0.10 owns semantic census and residual source registry; P0.06 owns security remediation; P1–P6 own implementations and fixes. P0.11 records findings and test obligations and avoids competing changes. No unilateral policy decisions, history rewrite, deployment, personal repository access or live financial orders.

## Incremental review procedure

1. Pin HEAD, read AGENTS.md and standards, compare with last verified snapshot. Check PRs, CI and canonical register changes. Recheck HEAD and file blob SHAs immediately before publishing; use non-force writes, avoid overwriting concurrent changes.
2. Compare scoped backend paths and blob hashes; preserve unchanged evidence, reindex only added/changed paths and remove superseded references. Also inspect lock, workflows, runtime/sandbox and schema changes outside indexed roots. A changed dependency or environment can invalidate runtime evidence without changed source blobs.
3. Identify affected rule IDs, including shared authority and downstream dependencies. Trace source locators, services/methods, DTOs/interfaces, models/repositories, migrations and PostgreSQL constraints, routes/requests/controllers, policies/middleware, events/jobs and tests as applicable. Mark candidate vs body-reviewed vs executed evidence distinctly.
4. Check exact monetary/decimal arithmetic, rounding, FX, rates, chronology, recurrence, taxes/fees, deduplication, reconciliation, concurrency, atomicity, authorization, error handling and provenance as relevant. Review nominal, boundary, rejection, regression and isolation scenarios. Do not copy defective historical behavior.
5. Record test path/method, blob and tested commit, actual assertion and result, environment/database, CI run/job, residual limitations. Reuse unchanged evidence only where dependencies remain compatible. Green CI alone is not functional certification.
6. Maintain FUNCTIONAL_PARITY_MATRIX, RULE_IMPLEMENTATION_TRACEABILITY, ACCEPTANCE_TEST_MATRIX, BUSINESS_RULES_CATALOG, BACKEND_IMPLEMENTATION_INVENTORY, CONTRACT_CONSISTENCY_REVIEW, CANONICAL_BACKLOG, P0_PROGRESS and BACKEND_COMPLETION_REPORT. Preserve existing IDs, 38 package IDs and P1 numbering. For new source rules, deduplicate, cite immutable source locator, assign phase and acceptance obligations; coordinate with P0.10. For conflicts record consequences, proposed/approved decision, owner and regression test.
7. Validate cross-register IDs, phase, state, links and dependency DAG when materially changed. No redundant whole-tree census if no delta. Publish meaningful evidence only, with cycle report and residual obligations.

## Parity states and transitions

UNREVIEWED = not independently assessed; ABSENT = required behavior missing; PARTIAL = some required behavior present but material gaps remain; IMPLEMENTED_UNVERIFIED = implementation appears complete but acceptance evidence incomplete; IMPLEMENTED_TESTED = full scoped contract traced and relevant assertions observed passing, with limits explicitly documented; DIVERGENT = material difference from intended behavior; DEFECTIVE = known incorrect implementation; DEFERRED = explicitly assigned to future approved scope; OUT_OF_SCOPE = excluded with documented reason. No promotion on code presence, generic tests or milestone labels alone. Record old/new state, rationale, evidence and owner. Reopen on regression or changed requirements.

## Measures and reporting

Report separately known source coverage, candidate and verified traceability, reviewed/executed acceptance assertions, parity states, milestone status, CI, defects, divergences, absent rules and regressions. No single combined percentage. Each cycle records meaningful delta, rules, tests, findings, changes, commit, blockers and next check. Use synthetic fixtures only; Laravel 13, PHP 8.4, PostgreSQL 17 only; composer locked install, PHPUnit and GitHub Actions. Never copy or read personal source documents or initialize personal submodules. Keep deployment blocked until its own gates pass.

## Cycle 46 — initial policy checkpoint

Pinned HEAD: `0797032c668922b38d03662314bf97ce662aeea4`. Compared untruncated Git tree against inventory blob `89b12b416849c54fa1c26d4d740849931ab628e1`: 303 indexed paths, 303 unique, exact path/blob matches; zero added/changed/removed. No reindex needed. Scope app/routes/config/database/migrations/tests under vaultflow_backend; not a runtime or dependency inventory.

Catalog (439a114f), parity (67ac2aee), traceability (e54d4cca), acceptance (90c4c8a): 65 unique IDs each, matching phase and recorded state; all IDs appear in backlog (3ae6e3dc). Backlog check here is ID presence only; previous DAG validation retained. Historical states 49 PARTIAL, 10 ABSENT, 4 DIVERGENT, 2 DEFECTIVE, 0 IMPLEMENTED_TESTED. No promotion. No residual P0.10 registry found in docs/backend at pinned HEAD; coordinate once published. Large registers examined by programmatic extraction for the structural checks, not a new exhaustive semantic reread.

Latest observed Backend CI [46302835606](https://github.com/Rhaegal222/VaultFlow/actions/runs/46302835606), job 141471413292, same HEAD, success: 209 passed, 819 assertions, 1 unclassified notice. Logs show PostgreSQL 17.12 x86-64, workflow uses PHP 8.4 and composer locked install/audit. Node.js 20 checkout deprecation warning observed; separate from PHPUnit notice. Earlier P1 container [46302358879](https://github.com/Rhaegal222/VaultFlow/actions/runs/46302358879) job 141469910320 success at 2ab6c94f175f8ee80b538c2420de9eff48d9e0a4; build and unprivileged smoke succeeded; not proof of actual production host or all layouts. P1 owner ledger records 15/15 completed within supported scope.

### Independently reviewed P1 assertion subset

All test paths relative to vaultflow_backend/tests; source blobs at pinned HEAD and corresponding tests observed passing in job 141471413292. Evidence is partial per canonical rule, not full parity.

| Rules | Test / method | Blob | Assertion / residual |
|---|---|---|---|
| DOC-01, LMF-01 | Feature/DocumentOcrIntegrationTest.php::test_raster_pdf_preserves_minimal_ocr_evidence_and_requires_review | 9e8f72ba1204dc711293dea61b57a3fbccc754df | OCR pixel geometry, confidence, no raw box text, confirm rejected, no transaction/payroll; native geometry and resource limits separately review. |
| DOC-02, LMF-02 | Unit/BancoPostaPositionedTest.php::test_positioned_multipage_statement_balances_and_preserves_wrapped_description; test_wrong_printed_total_prevents_validation | ba89746c67202cb4f38e9c98f5dcfb422d5eb3c4 | Signed cents, page and source row references, wrapped text, total mismatch rejection; remaining canonical boundary cases review. |
| DOC-03, DOC-04, LMF-02 | Unit/TradeRepublicPositionedTest.php::test_positioned_broker_cash_preserves_trade_action_and_fractional_quantity; test_running_balance_mismatch_requires_review; test_custody_is_not_silently_treated_as_cash | 311039db384dbee43ece1add7602b167bf39b0da | Exact fractional string, PAC, MMF action, running balance failure, custody rejection; separate custody-layout and full category coverage pending review. |
| DOC-05, LMF-01 | Feature/DocumentDeduplicationConcurrencyTest.php::test_simultaneous_uploads_return_one_document_per_owner; test_replay_does_not_reset_revision_and_reprocess_preserves_original | bf4f08a9e2edf5b3f75b260c6913fd308c166d9b | Concurrent owner-scoped identity, revision preservation, no posting; cross-statement overlap/account movement lineage belongs to P2. |
| LMF-02, DOC-02, DOC-03 | Unit/StatementValidatorTest.php::test_exact_balancing_preserves_identical_legitimate_rows; test_correct_closing_does_not_hide_wrong_declared_total_or_running_balance; test_missing_opening_is_not_zero; test_booking_dates_must_not_regress_even_if_balance_matches | c9496a8ae2e0f1f2402dc675cd67149d442e875d | Identical legitimate rows preserved, false totals/running balances rejected, missing opening not zero, chronological rejection; exact parser and adapter boundary coverage requires further review. |
| DOC-07, LMF-03 | Feature/ReviewedPayslipImportTest.php::test_explicit_import_requires_confirmed_revision_and_is_idempotent | f151ef8480cb165d91368f6186a82730b75d4553 | Confirmation before explicit import, stale and foreign revision rejected, idempotent import, no transaction; review payroll field completeness, nullable/zero semantics, OCR and annual/extra-pay variants. |

### Residual baseline work

BASELINE remains PARTIAL; CONTINUOUS established as operating policy, no claim of automatic monitoring unless scheduler separately confirms. P0.11.08 planning already completed for known scope. P0.11.01 structural deliverable revalidated, body-level links pending. P0.11.10 ID/phase/state alignment verified, deeper links/DAG refresh only if changed. P0.11.02–07/09: reconcile exact source-to-method/schema/route/policy/assertion links, revise stale historical narratives, explicitly delegate uncovered scenarios and 22 unresolved contract findings; integrate P0.10 residual/new IDs once published. First prioritize nine P1 canonical rules, with evidence above; keep overlap/posting/production dependencies in responsible milestones. No new application changes or test execution; only existing CI observed. Do not infer universal functional coverage from P1 completion.
