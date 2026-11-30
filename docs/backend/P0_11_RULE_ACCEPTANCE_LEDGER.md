# P0.11 — Rule-level acceptance ledger (C84)

2026-11-30 Europe/Rome. Canonical baseline [FUNCTIONAL_PARITY_MATRIX.md](FUNCTIONAL_PARITY_MATRIX.md) at bd5e31bd791ff2aa1b8c93a525d6bbd4a02437ac, blob b93c25f6d264cea02ef454de6b34a56a9684ea39. Additive independent QA overlay, not a new backlog, rule or owner policy. All 65 canonical IDs indexed; 21 first scoped dossiers, 44 indexed only. A passing scoped test never promotes the full rule. Canonical protocol, AGENTS, C73, C83, current P0, matrix, backlog, business/feature/document/client rule registers, open/recent issues and applicable latest comments reviewed.

## Evidence pins

| Evidence | Exact commit / CI job | Observed outcome |
|---|---|---|
| E1 shared | bd5e31bd791ff2aa1b8c93a525d6bbd4a02437ac; 46327891341 / 141550789115 | 481 passed / 3558 assertions |
| E2 P3 | 065317aff46f963f3b9bfe5170dce590e9c2c425; 46327920410 / 141550879522 | 492 / 3992 |
| E3 P3 prior | 30e7aa1248cbd954b86d61b2ac939761ccb2ddf9; 46327489375 / 141549530762 | 490 / 3817 |
| E4 earlier scoped | C79–C83 reports, exact pins/jobs recorded there | Prior scoped evidence, not automatically identical to new HEAD |
| E5 P5 | 4a289a16a10f90440175dc1476ac952a14ee486b; 46327808465 / 141550522291 | 507 / 4119 |
| E6 P4 | ec90100a6d0d65e5c24770e3bc8dcccc8e9942dc; 46327904353 / 141550829696 | 522 / 3789 |

All listed jobs SUCCESS, one notice per latest suite; counts overlap, not additive. Shared privacy 46327891351 SUCCESS, P5 push/PR 46327808377/46327814837 SUCCESS; P3 push 46327920379 SUCCESS and PR 46327928005 failure (producer confirms parent mismatch). P4 push 46327904352 SUCCESS, PR 46327910543 failure, exact cause not independently inspected. #14/#16 open. Existing CI inspected, no new QA execution.

### New evidence scope
- E2 FinancialActualsTest.php blob 8cf842fc21815ab014663f28c27c3ec0938276e4, test_cold_start_reacquisition_is_order_independent_and_preserves_distinct_equal_debits full method/helper reviewed, named PASS. Empty financial tables, two owners in same isolated test DB, three months, two document acquisition orders, duplicate upload/import/post/classification/verification replay, distinct same-day equal debits, independent monthly balance/expense and average oracle, missing month closure refusal then acquisition, trailing missing period excluded, no legacy transactions. Posting ordered by month (not arbitrary posting order), manually declared opening, synthetic text not full PDF/OCR, no isolated two-deployment or object/queue release proof. Scoped C73 candidate evidence only.
- E2/E3 LedgerConcurrencyTest.php aa8f18f71d3a1eefdccbb0ac2eadead540f73696 identical at both pins. Selected method assertions and named PASS for economic revision competition and exact replay; refund cap, reaffirmation and closure serialization; one winning competing command, duplicate replay same receipt, immutable journal counts, exact balances and closing snapshot. No general concurrency or API acceptance.
- E5 DeviceSessionConcurrencyTest.php 553a2bb5254b0473e5c89cde1b892d7d06462300 and DeviceSessionServiceTest.php b912c0c38d1591929b7e665d305d3d6b5397c438 selected assertions inspected, named PASS for binding/independent family races, rotation/expiry, explicit family revocation and foreign/wrong-role denial. One refresh race winner; rotate-vs-revoke outcome depends on lock winner, no logout priority guarantee. No HTTP issuance/refresh/logout activation, approved all-device policy, persistent replay tombstone or complete direct-SQL lifecycle guard; P0.06 review mandatory.
- E6 ProviderTransportStoreTest.php 183665f438601c85384e33765aa3718d42a71dd9 selected assertions, named durable binding/quota PASS: inactive/unregistered/revoked/limited denied, explicit activation, conservative cross-version quota and terminal revocation. MarketQuoteCandidateRepositoryTest b692d6e5b84447575395bd5db85c41fa6ff3b1f4 and ProviderQuotaConcurrencyTest f9fa91006756174aeb987e7ff257ae2f31751ea7 CI PASS only; not full body reviewed. No real network, wire or provider activation. P0.06 gate remains.
- E1 verifies exact shared CI counts; rule-specific earlier bodies remain pinned to C79–C83. No new body review for all shared code.

## Prioritized acceptance dossiers (21)
| Rule | Producer / consumer or review owner | Evidence | Demonstrated scope (not full acceptance) | Outstanding closure requirements |
|---|---|---|---|---|
| BR-01 | P3-C01; P2-C01/P5-C02 | E2 E3 E4 | Exact ledger, replay, independent races, historical balances. | All write consumers through canonical port, replacement authority, integration; #6 #9 #29 |
| BR-04 | P2-C01; P1/P3-C01 | E2 E4 | Reviewed staging, exact replay, distinct equal rows, two acquisition orders. | Full CSV/profile/date/amount matrix and approved revision activation; #29 #28 |
| BR-05 | P2-C02; P3-C01/C09 | E2 E4 | Reciprocal exact transfers, transit, lineage, no reuse in scoped tests. | Full candidate tolerance and residual acceptance, canonical legacy cutover; #6 #9 |
| DOC-05 | P1/P2-C01/P3-C01 | E2 E4 | Owner digest, repeat rows, overlap and immutable receipt. | Changed-source activation, remaining formats and isolated cold-start; #29 #21 |
| LMF-04 | P2-C04; P3-C04/C09 | E2 E4 | Late split salary, payroll allocation, correction, cash vs competence. | Full multi-employer and extra-pay coverage, due/receipt semantics; #6 |
| DOC-09 | P2-C04; P3-C04 | E2 E4 | Partial, missing evidence and allocation invalidation tested. | Complete due/overdue/ambiguity and multi-employer scenarios, stable API; #6 |
| LMF-05 | P2-C03; P3-C09/C11 | E2 E4 | Coverage layers, missing month refusal then acquisition, trailing gap excluded. | All cadences, revoked evidence and whole-scope posted status; #6 #8 |
| LMF-06 | P2-C05; P3-C09/P4-C01 | E4 | Original observations/receipt preserved, cutoffs, stale/missing separate. | Authoritative source selection, full provenance and consumer; #8 #25 |
| DOC-08 | P2-C06; P3-C09/P4-C01 | E4 | Exact FX, reviewed closing receipt, zero/missing/signed, overlap suppression. | Verified exposure identity, principal/interest, current validity and historical reviewed-cash authority; #8 |
| BR-11 | P3-C09; P2-C03/C05/P5-C08 | E2 E3 E4 | Mixed salary/expense/refund/transfer, refund reaffirmation, exact scoped actuals. | Owner-wide liabilities/net worth, reserve dedup, category/FX and canonical API; #6 #8 #9 |
| LMF-08 | P3-C11; P3-C09/P4-C02 | E2 E4 | Observed months, excluded gap, exact average, undefined no-income ratio. | Approved estimate fallback and consumer contract; #6 #8 |
| LMF-18 | P5-C08; P3-C09/P2-C05 | E2 E4 | Producer scoped actuals and valuation estimates, not report acceptance. | Typed immutable dossier, redaction, cross-format equivalence, CSV safety; #8 #24 #27 |
| MOB-01 | P5-C01; P0.06/P5-C02 | E5 | Family rotation, expiry, refresh race and SQL binding. | HTTP activation, state/replay history, middleware and transition; #26 |
| MOB-02 | P5-C01; P0.06/P5-C02 | E5 | Explicit family revoke, other family remains valid; serialized race. | Legacy logout/reset policy, replay tombstone, SQL lifecycle and HTTP denial after activation; #26 |
| MOB-05 | P5-C02; P0.06/client | E4 E5 | Prior API authorization before binding, foreign denial, private channels. | Client guard repair, session authority and independent security review; #22 #26 |
| MOB-06 | P5-C02; P2/P3/mobile | E4 | Server authorization and receipts; client pagination drops continuation, logs raw payloads. | Typed pagination, sanitized diagnostics, versioned routes, replay-safe client; #23 #24 #27 #28 |
| MOB-08 | P5-C05; P2/P3/P0.06 | E2 E3 E4 | Specific producer receipts, concurrent replay; no generic retry authority. | Offline scope, lost-response receipt lookup, device revocation; #28 #26 |
| BR-15 | P5-C12; P3-C14/P4-C05 | E4 | Nonqualifying fiscal estimates, mandatory costs, calendar, expiry and invalidation. | Authoritative jurisdiction/eligibility, annual aggregation, payments/deadlines and signed costs; #12 |
| PL-03 | P5-C12; P4-C05 | E4 | Fiscal candidate temporal contract, no verified qualification. | Persistent rules/evidence, jurisdiction, annual dedup and consumer qualification; #12 |
| LMF-14 | P4-C01; P0.06/P2-C06 | E6 | Manifest lifecycle, quota across versions, quote candidate and transport CI. | Native HTTPS/egress, credential rotation/deployment authority, trusted timestamps, FX/drawdown; #25 |
| PL-02 | P4-C05; P4-C01/C02/C03/C04/P5-C12 | E4 E6 | Provider/fiscal prerequisites only, not pipeline acceptance. | Signed dated flows, terminal liabilities, IRR ambiguity, stress, risk, point-in-time, no live orders; #12 #25 |

## Complete canonical rule index (65)
| Rule | Canonical owner | Formal status retained | Legacy locator / requirement | C84 dossier |
|---|---|---|---|---|
| BR-01 | P3 | PARTIAL | services/finance/balanceEngine.ts | SCOPED_DOSSIER |
| BR-02 | P3 | PARTIAL | context/FinanceContext.tsx; services/financeService.ts | INDEXED_ONLY |
| BR-03 | P3 | ABSENT | shared/utils/index.ts | INDEXED_ONLY |
| BR-04 | P2 | PARTIAL | features/transactions/application/importService.ts | SCOPED_DOSSIER |
| BR-05 | P2 | PARTIAL | features/transactions/application/transferMatching.ts | SCOPED_DOSSIER |
| BR-06 | P3 | PARTIAL | features/budget/domain/logic.ts | INDEXED_ONLY |
| BR-07 | P3 | ABSENT | features/funds/domain/logic.ts | INDEXED_ONLY |
| BR-08 | P3 | PARTIAL | features/garage/domain/logic.ts | INDEXED_ONLY |
| BR-09 | P4 | PARTIAL | features/assets/domain/logic.ts | INDEXED_ONLY |
| BR-10 | P3 | PARTIAL | features/debt/application/useDebt.ts | INDEXED_ONLY |
| BR-11 | P3 | PARTIAL | features/analytics/application/useAnalytics.ts | SCOPED_DOSSIER |
| BR-12 | P4 | PARTIAL | features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts | INDEXED_ONLY |
| BR-13 | P4 | PARTIAL | features/strategy/domain/logic.ts | INDEXED_ONLY |
| BR-14 | P5 | PARTIAL | features/strategy/domain/alertLogic.ts | INDEXED_ONLY |
| BR-15 | P5 | PARTIAL | features/tax/application/useTax.ts | SCOPED_DOSSIER |
| BR-16 | P3 | PARTIAL | features/income/application/useIncome.ts | INDEXED_ONLY |
| BR-17 | P3 | ABSENT | features/funds/application/useFunds.ts | INDEXED_ONLY |
| BR-18 | P4 | PARTIAL | features/funds/application/useGoals.ts | INDEXED_ONLY |
| BR-19 | P4 | PARTIAL | features/strategy/domain/strategyImport.ts | INDEXED_ONLY |
| BR-20 | P5 | ABSENT | features/sync/application/syncService.ts | INDEXED_ONLY |
| BR-21 | P5 | ABSENT | features/subscription/application/subscriptionService.ts | INDEXED_ONLY |
| DOC-01 | P1 | PARTIAL | BP.lines, BP.pages | INDEXED_ONLY |
| DOC-02 | P1 | PARTIAL | BP.parse | INDEXED_ONLY |
| DOC-03 | P1 | PARTIAL | TR.isTR, TR.parse | INDEXED_ONLY |
| DOC-04 | P1 | PARTIAL | TR.trade, TR.cat | INDEXED_ONLY |
| DOC-05 | P1 | PARTIAL | BP.clean, BP.hash, mergeStmts, importBP, importTR | SCOPED_DOSSIER |
| DOC-06 | P3 | PARTIAL | BP.categorize, BP.plans | INDEXED_ONLY |
| DOC-07 | P1 | PARTIAL | importBusta, renderPdfImages, validateBusta, docPeriod | INDEXED_ONLY |
| DOC-08 | P2 | PARTIAL | reg, incObs, reliab | SCOPED_DOSSIER |
| DOC-09 | P2 | PARTIAL | payMatch, reconRow, reconAll | SCOPED_DOSSIER |
| LMF-01 | P1 | PARTIAL | P1 | INDEXED_ONLY |
| LMF-02 | P1 | PARTIAL | P1 | INDEXED_ONLY |
| LMF-03 | P1 | PARTIAL | P1 | INDEXED_ONLY |
| LMF-04 | P2 | PARTIAL | P2 | SCOPED_DOSSIER |
| LMF-05 | P2 | PARTIAL | P2 | SCOPED_DOSSIER |
| LMF-06 | P2 | PARTIAL | P2 | SCOPED_DOSSIER |
| LMF-07 | P3 | PARTIAL | P3 | INDEXED_ONLY |
| LMF-08 | P3 | PARTIAL | P3 | SCOPED_DOSSIER |
| LMF-09 | P3 | PARTIAL | P3 | INDEXED_ONLY |
| LMF-10 | P3 | PARTIAL | P3 | INDEXED_ONLY |
| LMF-11 | P3 | ABSENT | P3 | INDEXED_ONLY |
| LMF-12 | P3 | PARTIAL | P3 | INDEXED_ONLY |
| LMF-13 | P3 | PARTIAL | P3 | INDEXED_ONLY |
| LMF-14 | P4 | PARTIAL | P4 | SCOPED_DOSSIER |
| LMF-15 | P4 | PARTIAL | P4 | INDEXED_ONLY |
| LMF-16 | P4 | DIVERGENT | P4 | INDEXED_ONLY |
| LMF-17 | P5 | PARTIAL | P5 | INDEXED_ONLY |
| LMF-18 | P5 | PARTIAL | P5 | SCOPED_DOSSIER |
| LMF-19 | P5 | DIVERGENT | P5 | INDEXED_ONLY |
| MOB-01 | P5 | PARTIAL | Device-scoped session identity and expiry | SCOPED_DOSSIER |
| MOB-02 | P5 | DEFECTIVE | Revoke access and associated refresh credentials; local logout cannot guarantee server revocation | SCOPED_DOSSIER |
| MOB-03 | P5 | ABSENT | Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance | INDEXED_ONLY |
| MOB-04 | P5 | PARTIAL | Password recovery contract, verify reset code if supported; never disclose OTP | INDEXED_ONLY |
| MOB-05 | P5 | PARTIAL | Server-side authorization, permission response contract | SCOPED_DOSSIER |
| MOB-06 | P5 | PARTIAL | Consistent response envelopes, versioned paths, bounded pagination and owner scope | SCOPED_DOSSIER |
| MOB-07 | P5 | DIVERGENT | Smart capture language option, structured validation and review | INDEXED_ONLY |
| MOB-08 | P5 | PARTIAL | Offline access is local only, never grants server privileges; sync conflict and replay controls | SCOPED_DOSSIER |
| MOB-09 | P5 | PARTIAL | core/notifications/data/datasources/push_remote_datasource.dart | INDEXED_ONLY |
| MOB-10 | P5 | PARTIAL | core/notifications/domain/models/notification_preferences.dart | INDEXED_ONLY |
| MOB-11 | P5 | DEFECTIVE | core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart | INDEXED_ONLY |
| MOB-12 | P5 | PARTIAL | features/profile/data/datasources/profile_remote_datasource.dart | INDEXED_ONLY |
| MOB-13 | P5 | ABSENT | features/support/data/datasources/support_remote_datasource.dart | INDEXED_ONLY |
| PL-01 | P5 | PARTIAL | P5 | INDEXED_ONLY |
| PL-02 | P4 | PARTIAL | P4 | SCOPED_DOSSIER |
| PL-03 | P5 | PARTIAL | P5 | SCOPED_DOSSIER |

Baseline counts: {"PARTIAL":52,"ABSENT":8,"DIVERGENT":3,"DEFECTIVE":2}; 38 packages / 325 scenario groups, 1726 residual IDs / 349 conditional gates retained; P0.11 baseline 3/10, continuous active. No gate or rule closed, no inferred acceptance. Source register links in canonical matrix unchanged. Next C85: populate dossiers for BR-02/03/06/07/08/10/16/17, LMF-07/09/10/11/12/13 and DOC-06, exact scenario evidence and blockers first, plus #29 activation and security gates if new evidence arrives. No application edits, merge, deployment, personal access or owner policy.
