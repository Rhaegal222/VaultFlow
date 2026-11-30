# VaultFlow — backend quantitative progress register (GUARD-12)

Baseline 2026-12-01. Operational Guardian measure, not owner-approved acceptance or estimated effort. This replaces the informal ~45% estimate with a repeatable evidence-maturity index. P0 is reported separately, not silently counted as zero or complete. No new business rule or canonical ID. Sources are observed moving-ref blobs, not an atomic repository snapshot. 

## Method v1

Denominator = 15 P1 tasks + 38 canonical P2–P5 packages + 20 P6 packages = 73. P2.01–20 and other subtask evidence roll into canonical packages; no double counting cross-cutting work. P0 gates, 65 business rules, issues, commits, tests and 1726 historical residuals are separate metrics, not additive units. Equal unit weights intentionally approximate evidence maturity only; package complexity varies greatly. Do not equate score with percent code written, feature availability, labor remaining, release readiness or full parity.

Levels (cumulative reporting proxy): 0 = no qualifying evidence located (unknown, not assertion absent); 1 = scoped implementation evidenced; 2 = scoped executed passing tests evidenced; 3 = independent scoped QA accepted at exact pin; 4 = whole unit formally completed in its documented supported scope. A 4 supersedes lower stages for this scoring proxy but does not assert individual independent QA for every subtask. A 3 never means whole unit accepted. A design-only proposal or passing unrelated suite cannot advance a unit. Retain prior scoped successes when successors fail, flag regression separately and remove credit if evidence invalidated. Guardian technical tests are not formal delegated P0.11 acceptance. Record independent source pin/blob, test/job, scope, limitations, reviewer and residual as applicable. Never promote based on counts alone. Missing evidence is a review action. On denominator change version the methodology and publish old/new baselines separately.

Index = sum(level) / (4 × count) × 100. Separate counts for level ≥1, ≥2, ≥3 (scoped QA OR formal closure), and level 4. Integration is tracked independently: P1 supported work exists on shared backend, but whole-unit develop integration not established for baseline, no numeric claim. Release is fail-closed #14/#16, regardless of score.

## Baseline (computed from companion JSON)

| Phase | Units | Implementation evidenced | Tested scope | Scoped QA or closed | Formal closure | Maturity index |
|---|---:|---:|---:|---:|---:|---:|
| P1 | 15 | 15 | 15 | 15 | 15 | 100.00% |
| P2 | 6 | 6 | 6 | 3 | 0 | 62.50% |
| P3 | 14 | 8 | 8 | 2 | 0 | 32.14% |
| P4 | 5 | 3 | 3 | 2 | 0 | 40.00% |
| P5 | 13 | 6 | 6 | 2 | 0 | 26.92% |
| P6 | 20 | 4 | 4 | 3 | 0 | 13.75% |
| Total | 73 | 42 | 42 | 27 | 15 | 43.15% |

Formal closure 15/73 = 20.55%; tested scope 42/73 = 57.53%; scoped QA or closure 27/73 = 36.99%. Score 126/292 points. P0 administrative closure does not eliminate residual semantic/security gates. No formal certification or deploy authorization.

## Unit-by-unit baseline

| ID | Unit | Level | Evidence / residual |
|---|---|---:|---|
| P1.01 | Ingestion | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.02 | Registry | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.03 | Detector | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.04 | Deduplication | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.05 | PDF extraction | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.06 | Parser architecture | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.07 | Statement validation | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.08 | BancoPosta | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.09 | Trade Republic | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.10 | Payslip extraction | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.11 | OCR | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.12 | Review | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.13 | Other adapters | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.14 | API authorization | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P1.15 | Integration tests | 4 | P1_PROGRESS final closure: 15/15; CI 46302358916, container 46302358879, supported scope only |
| P2-C01 | Statement import and identity | 3 | #6 7294983791, bank staged test 43cce53 accepted; revision activation held #29 |
| P2-C02 | Transfer reconciliation | 2 | P2.04/.05; CI 46316516730 staged decisions; full C02 open |
| P2-C03 | Coverage and completeness | 3 | #6 7294983791 scoped source/April gap, not posted coverage |
| P2-C04 | Payroll reconciliation | 3 | #6 7295033400 corrected 651a1a3, P6 scoped salary-stage QA; no posting |
| P2-C05 | Observation registry | 2 | P2.11–15, CI 46310848075/46311024556, declared evidence |
| P2-C06 | Evidence valuation | 2 | P2.16 CI 46314170808; FX authority #30 held |
| P3-C01 | Canonical ledger | 3 | #36 7293650320 P3 five schedules accepted; public issuer #26/#45 held |
| P3-C02 | Periods | 2 | AccountingPeriodVerificationTest CI 46320505370 |
| P3-C03 | Recurrence | 2 | RecurrencePlanPreviewTest CI 46328772942 |
| P3-C04 | Economic classification | 2 | EconomicClassificationTest CI 46321755119 |
| P3-C05 | Budget | 2 | Budget candidate baf49ac CI 46329308315; scoped |
| P3-C06 | Funds | 0 | No qualifying package increment identified in sampled register |
| P3-C07 | Vehicle costs | 2 | VehicleCostPlanServiceTest CI 46535084095; #46 actual/fund authority open |
| P3-C08 | Debt/receivable/interest | 0 | No qualifying package increment identified in sampled register |
| P3-C09 | Financial analytics | 3 | C85 #8 7265268300 scoped dossier producer, 2d23931 |
| P3-C10 | Income | 0 | Separate C10 package evidence not established; salary slices elsewhere not promoted |
| P3-C11 | Savings | 2 | FinancialActualsTest CI 46323670123 |
| P3-C12 | Protocol | 0 | No qualifying package increment identified |
| P3-C13 | Recurring expense detection | 0 | No qualifying package increment identified |
| P3-C14 | Employment | 0 | No qualifying package increment identified |
| P4-C01 | Market evidence | 3 | #25 7292209337 scoped quota QA; #47 10df4a5 CI 46535392182; authority held |
| P4-C02 | Projections | 3 | #33 7292410995, 7292715458 scoped independent QA; runtime gate open |
| P4-C03 | Strategies | 0 | No current qualifying C03 increment established; legacy helpers not promoted |
| P4-C04 | Contributions | 0 | No current qualifying C04 increment established |
| P4-C05 | Universal opportunities/backtest | 2 | #43 CI 46525596974, #44 CI 46533242124; Guardian technical review not formal substitution |
| P5-C01 | Device/session credentials | 2 | #26 0f54eea CI 46535644844; independent formal guard acceptance pending |
| P5-C02 | API authorization | 3 | #22 C83 7265089352 scoped backend QA |
| P5-C03 | Desktop challenge | 0 | #35 acknowledged; no qualifying tested increment identified |
| P5-C04 | Entitlements | 0 | #38 acknowledged; no qualifying increment identified |
| P5-C05 | Sync | 0 | #37 acknowledged; no qualifying increment identified |
| P5-C06 | Notifications | 2 | #34 c0a0c56 CI 46534577987; 13 schedules, no delivery |
| P5-C07 | Alerts | 2 | #39 P5 e7aa760/ c65f470 CI 46526414042/46526663580; real producer held |
| P5-C08 | Reporting | 0 | #8 producer P3 accepted, not P5 snapshot/rendering evidence |
| P5-C09 | Smart Capture | 2 | c572e5a CI 46502131210 draft/review tests; #36 joint binding held |
| P5-C10 | Assistant | 0 | No qualifying increment identified |
| P5-C11 | Profile/support | 0 | No qualifying increment identified |
| P5-C12 | Fiscal | 3 | #12 C81 7264808919 scoped omission test, G-03 not qualified |
| P5-C13 | Platform integration | 0 | No qualifying whole or scoped C13 increment identified |
| P6-C01 | Integration governance | 2 | #14 diagnostic scoped tests/CI, exact PR mismatch unresolved |
| P6-C02 | Requirement closure/traceability | 0 | Planning only not scored as implemented evidence |
| P6-C03 | Cross-milestone contracts | 0 | No separately identified qualifying C03 evidence |
| P6-C04 | Financial authority verification | 0 | No separately identified qualifying C04 evidence |
| P6-C05 | End-to-end regression | 0 | Full C05 scope not evidenced; C73 slices counted C06 |
| P6-C06 | Cold start | 3 | P6_PROGRESS C06 broker scoped P2 QA; collector 15c9743 CI 46534822088; two installs not proven |
| P6-C07 | PG schema certification | 0 | No distinct C07 certification increment established |
| P6-C08 | Database integrity/concurrency | 0 | Domain concurrency counted in owning package; no separate C08 evidence |
| P6-C09 | Security/privacy integration | 3 | #16 7295038376 P5 delegated synthetic model acceptance only, R04 blocked |
| P6-C10 | API certification | 0 | No separately identified qualifying C10 evidence |
| P6-C11 | Build reproducibility | 0 | No separately identified qualifying C11 evidence |
| P6-C12 | Worker reliability | 0 | No separately identified qualifying C12 evidence |
| P6-C13 | Provider resilience | 0 | No separately identified qualifying C13 evidence |
| P6-C14 | Performance/capacity | 3 | #33 7293899489 scoped P5 ORM adapter QA; route/worker qualification open |
| P6-C15 | Observability | 0 | No qualifying increment identified |
| P6-C16 | Backup/restore | 0 | No qualifying increment identified |
| P6-C17 | Retention | 0 | No qualifying increment identified |
| P6-C18 | Deployment readiness | 0 | No qualifying increment identified |
| P6-C19 | Client handoff | 0 | #48 producer evidence counted P2, P6 C19 handoff not accepted |
| P6-C20 | Final certification | 0 | No final certification; #14/#16 gates blocked |

## Source manifest

- [P0_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-development/docs/backend/P0_PROGRESS.md), observed blob `d0aec299ace6f247cd7d41eb6ffb71b05078a43f`.
- [P1_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-development/docs/backend/P1_PROGRESS.md), observed blob `3f7ff7a8a47ad2c76b4818a59996bc536a11c969`.
- [P2_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-development/docs/backend/P2_PROGRESS.md), observed blob `ce94429ccaa62d8f7863f7a28a0df267d2e60bdc`.
- [P3_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-p3-accounting/docs/backend/P3_PROGRESS.md), observed blob `ed6b2b79cdd8167930d99ea8529d53ab79af970e`.
- [P4_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-p4-financial-intelligence/docs/backend/P4_PROGRESS.md), observed blob `e0e60f0dd7099ff8e0e9bccd2d9724e55d3d0492`.
- [P5_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-p5-platform-services/docs/backend/P5_PROGRESS.md), observed blob `60bc0448d40b7494a047e75b9bc029206f906791`.
- [P6_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-p6-integration/docs/backend/P6_PROGRESS.md), observed blob `85e4c2e0fa36417dc0b6e5ffaed228eae904181e`.
- [Canonical backlog](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-development/docs/backend/CANONICAL_BACKLOG.md), blob 1adb9750d0cdb296d2238e72c4e1d2f781692ecb.
- [Issue closure register](PROJECT_ISSUE_CLOSURE_REGISTER.md) and #40 for independent-review and integration obligations. 32 open issues, five open PRs at intake. No native state changes.

## Update procedure

At each Guardian cycle, read canonical protocol, current owning progress and applicable issues. Inspect only changed units; preserve stable IDs and append dated evidence/level deltas in this register; update current JSON rows and recompute. Review all level-0 items with owners to distinguish missing evidence from actual unstarted work. Separately report integrated source/target pins, exact candidate CI, unresolved gates, formal closure and scope changes. Never require new Issues solely to increase measured progress. Owners may challenge classification with exact evidence in #40. Prior snapshot remains in Git history. Do not edit specialist progress files.

## Limits

Initial conservative manual evidence mapping from registers and selected issue excerpts, not exhaustive source audit. The 0–4 scale and equal weighting are Guardian reporting choices, not effort estimates or owner policy. No new application test executed, no private access, no merge or release. P2/P3/P4/P5/P6 package-level formal closures not identified in sampled records. Data companion: [backend-progress-baseline.json](backend-progress-baseline.json).
