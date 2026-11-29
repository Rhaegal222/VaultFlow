# Functional parity matrix — baseline

Pinned backend: f386c777fa055cf41ca7b8642071597c63c7f221. Existing source audits are preserved; UNREVIEWED means current Laravel behavior has not been independently checked in this matrix. No test execution claimed. Group-level historical mappings are not individual parity evidence.

| Rule ID | Source audit | Phase | Current parity | Source locator / domain |
|---|---|---|---|---|
| BR-01 | docs/BUSINESS_RULES.md | P3 | PARTIAL | services/finance/balanceEngine.ts |
| BR-02 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | context/FinanceContext.tsx; services/financeService.ts |
| BR-03 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | shared/utils/index.ts |
| BR-04 | docs/BUSINESS_RULES.md | P2 | PARTIAL | features/transactions/application/importService.ts |
| BR-05 | docs/BUSINESS_RULES.md | P2 | DIVERGENT | features/transactions/application/transferMatching.ts |
| BR-06 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/budget/domain/logic.ts |
| BR-07 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/funds/domain/logic.ts |
| BR-08 | docs/BUSINESS_RULES.md | P3 | PARTIAL | features/garage/domain/logic.ts |
| BR-09 | docs/BUSINESS_RULES.md | P4 | PARTIAL | features/assets/domain/logic.ts |
| BR-10 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/debt/application/useDebt.ts |
| BR-11 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/analytics/application/useAnalytics.ts |
| BR-12 | docs/BUSINESS_RULES.md | P4 | PARTIAL | features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts |
| BR-13 | docs/BUSINESS_RULES.md | P4 | UNREVIEWED | features/strategy/domain/logic.ts |
| BR-14 | docs/BUSINESS_RULES.md | P5 | UNREVIEWED | features/strategy/domain/alertLogic.ts |
| BR-15 | docs/BUSINESS_RULES.md | P5 | PARTIAL | features/tax/application/useTax.ts |
| BR-16 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | UNREVIEWED | features/income/application/useIncome.ts |
| BR-17 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | UNREVIEWED | features/funds/application/useFunds.ts |
| BR-18 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | PARTIAL | features/funds/application/useGoals.ts |
| BR-19 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | UNREVIEWED | features/strategy/domain/strategyImport.ts |
| BR-20 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | UNREVIEWED | features/sync/application/syncService.ts |
| BR-21 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | UNREVIEWED | features/subscription/application/subscriptionService.ts |
| DOC-01 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.lines, BP.pages |
| DOC-02 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.parse |
| DOC-03 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | TR.isTR, TR.parse |
| DOC-04 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | TR.trade, TR.cat |
| DOC-05 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.clean, BP.hash, mergeStmts, importBP, importTR |
| DOC-06 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P3 | UNREVIEWED | BP.categorize, BP.plans |
| DOC-07 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | DEFECTIVE | importBusta, renderPdfImages, validateBusta, docPeriod |
| DOC-08 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | UNREVIEWED | reg, incObs, reliab |
| DOC-09 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | UNREVIEWED | payMatch, reconRow, reconAll |
| LMF-01 | docs/backend/FEATURE_MATRIX.md | P1 | PARTIAL | P1 |
| LMF-02 | docs/backend/FEATURE_MATRIX.md | P1 | PARTIAL | P1 |
| LMF-03 | docs/backend/FEATURE_MATRIX.md | P1 | DEFECTIVE | P1 |
| LMF-04 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-05 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-06 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-07 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-08 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-09 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-10 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-11 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-12 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-13 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-14 | docs/backend/FEATURE_MATRIX.md | P4 | PARTIAL | P4 |
| LMF-15 | docs/backend/FEATURE_MATRIX.md | P4 | PARTIAL | P4 |
| LMF-16 | docs/backend/FEATURE_MATRIX.md | P4 | DIVERGENT | P4 |
| LMF-17 | docs/backend/FEATURE_MATRIX.md | P5 | UNREVIEWED | P5 |
| LMF-18 | docs/backend/FEATURE_MATRIX.md | P5 | UNREVIEWED | P5 |
| LMF-19 | docs/backend/FEATURE_MATRIX.md | P5 | UNREVIEWED | P5 |
| MOB-01 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Device-scoped session identity and expiry |
| MOB-02 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Revoke access and associated refresh credentials; local logout cannot guarantee server revocation |
| MOB-03 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance |
| MOB-04 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Password recovery contract, verify reset code if supported; never disclose OTP |
| MOB-05 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Server-side authorization, permission response contract |
| MOB-06 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Consistent response envelopes, versioned paths, bounded pagination and owner scope |
| MOB-07 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Smart capture language option, structured validation and review |
| MOB-08 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | UNREVIEWED | Offline access is local only, never grants server privileges; sync conflict and replay controls |
| MOB-09 | docs/backend/CANONICAL_BACKLOG.md | P5 | UNREVIEWED | core/notifications/data/datasources/push_remote_datasource.dart |
| MOB-10 | docs/backend/CANONICAL_BACKLOG.md | P5 | UNREVIEWED | core/notifications/domain/models/notification_preferences.dart |
| MOB-11 | docs/backend/CANONICAL_BACKLOG.md | P5 | UNREVIEWED | core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart |
| MOB-12 | docs/backend/CANONICAL_BACKLOG.md | P5 | UNREVIEWED | features/profile/data/datasources/profile_remote_datasource.dart |
| MOB-13 | docs/backend/CANONICAL_BACKLOG.md | P5 | UNREVIEWED | features/support/data/datasources/support_remote_datasource.dart |
| PL-01 | docs/backend/FEATURE_MATRIX.md | P5 | UNREVIEWED | P5 |
| PL-02 | docs/backend/FEATURE_MATRIX.md | P4 | UNREVIEWED | P4 |
| PL-03 | docs/backend/FEATURE_MATRIX.md | P5 | PARTIAL | P5 |

Coverage: 65 distinct historical identifiers. Next: attach actual methods, contracts, endpoints, tests, divergences and acceptance criteria per row. P1 medical certificate extension is tracked in P1_PROGRESS.md; no new ID assigned without reconciliation. P0.11 remains partial.

## Reconciliation behavior review
Pinned backend 052f87bd58cb5fb2d7f9b22efda52c0b2255583f.

- BR-05 — DIVERGENT. app/Services/Transactions/TransactionTransferMatchingService.php (blob 0ef42f270248860a8287f9fcdeeadf56b89a8cbb), matchForUser/match/findBestInflow: greedy nearest date, exact decimal amount, distinct asset IDs, atomic two-row save but no explicit row lock/recheck in this method. app/Services/FinancialPlanning/StatementReconciliationService.php (blob 20c05d69ffbc70e19a5bf59b89d7b81a1a411c48), reconcile: reciprocal unique candidate, exact signed cents, same currency, caller-supplied owned accounts. Canonical BR-05 requires unique match and one-cent tolerance; both use exact equality. P2: share matching policy, explicitly resolve tolerance/conservation, require owner/currency evidence and atomic persistence with race/replay checks; do not silently select ambiguous candidates. Feature/TransactionTransferMatchingServiceTest.php asserts nearest candidate wins; Unit/StatementReconciliationServiceTest.php asserts ambiguity stays unmatched. Acceptance: multiple candidates remain for review, cross-currency and cross-owner rejected, same-account rejected, exact and one-cent boundary cases explicitly specified, concurrent replay cannot reuse a leg. Tests inspected, not executed.
- LMF-07 — PARTIAL. StatementReconciliationService::reconcile excludes matched internal transfers and declared special movements from external totals; ambiguous unmatched rows are classified by sign, refund/category precedence not implemented in this method. Existing unit tests cover transfers and third-party loan exclusion; inspect remaining transaction/category services before concluding full gap. P3: accepted categorization precedence, refund handling, explicit actual/expected and ambiguity evidence. Test nominal, refund, ambiguous, trade and missing evidence cases.

No P1 or security code changed. P0.11 remains partial.

## Accounting, valuation and projection review
Pinned backend df23185acabb5055b13d843938e16ce470fb36da. Paths relative to vaultflow_backend. Static behavior inspection, not executable acceptance. Findings scoped to inspected methods; unverified other paths are not presumed absent.

- BR-01 — PARTIAL. TransactionService::create/update/delete; Asset model and AssetService. CRUD and decimal casts exist; create explicitly defers balance update. No balance observer in tree; other event wiring not fully reviewed. P3: atomic delta and reversal, same-account rejection, SET semantics, correction propagation. Test conservation and replay.
- BR-04 — PARTIAL. TransactionService::importBatch, TransactionRepository::createMany, ImportTransactionsRequest, TransactionController::import. Owner-scoped asset validation, booking/value date and import references exist; direct per-row create, no explicit batch transaction or dedup in inspected path; CSV profiles not handled here. P2: strict dates, signed normalization, bounded atomic batch, account-scoped replay keys, preserve legitimate identical rows.
- BR-08 — PARTIAL. CarExpenseService::createExpense locks owner, computes yearly budget in decimal/cents and rejects exceedance. Not evidence of recurring tax/insurance/maintenance allocation. P3: verify recurrence and annualized costs, essential flags, no double count; test concurrency and year boundary. CarExpenseTest candidate, not executed.
- BR-09 — PARTIAL. AssetService::getCryptoHoldings, AssetCryptoPriceService::getPrices and PortfolioSnapshotService::summarize. Null price and zero-basis percentage handled; float quantity/cost arithmetic, missing config defaults zero, provider receipt time labelled updated_at; simple yield scope incomplete. P4: explicit precision, unknown quantity/basis, source timestamp and yield convention; test zero and stale.
- BR-12 — PARTIAL. GoalProjectionService::projectGoal/projectScenario implements signed month-zero costs, monthly cash flow and crossing; direction inferred from starting value; no bounded maximum in inspected service/controller. P4: explicit target direction, upper horizon, historical trend, debt/fund scenarios and exact money; test starting at target with immediate cost and unreachable target.
- BR-18 — PARTIAL. FinancialGoalService::currentTrackedBalance/create, GoalScenarioService CRUD, FinancialGoalController and GoalScenarioController owner and parent checks. Sum tracked assets as float, not explicit net worth scope/as-of; query horizon unbounded in inspected path. P4: dated scoped starting balance with evidence, horizon validation, owner tests.
- LMF-16 — DIVERGENT. WealthProjectionService::project uses nominal annual rate /12, opening balance interest, end-month contributions, explicit reserve and bounded horizon; historical effective monthly rate differs. GoalProjectionService handles signed costs but uses floats; PortfolioSnapshotService separates cash/investments and monthly PAC. P4: distinguish effective vs nominal, explicit dated cash flows and inclusion scope, precise arithmetic; test zero rate, reserve breach, month-zero costs, rate conversions. WealthProjectionServiceTest and PortfolioSnapshotServiceTest paths exist; execution unverified.
- LMF-14 — PARTIAL. AssetCryptoPriceService::getPrices/fetchFromApi uses EUR spot, bounded HTTP timeout, cache and null/stale miss; receipt timestamp not provider quote time. No FX, 52-week high or drawdown in inspected adapter. P4: provider timestamp, source currency, stale policy, instrument registry and FX; test cache expiry and provider omission.
- LMF-08 — PARTIAL. WealthProjectionService::project accepts supplied monthly savings; does not measure observed complete months. P3: coverage-aware observed average, explicit estimate fallback, undefined ratio without income; test partial month and missing income. Other analytics paths not exhausted.
- LMF-15 — PARTIAL. PortfolioSnapshotService::summarize validates monthly EUR plans and aggregates contribution amounts, no schedule/drawdown/eligibility in this service. P4: scheduled due/overdue, budget and drawdown gates, no auto orders; remaining opportunity services need review.

## Document and payroll review
Pinned backend 7c3426c86337b354d12f25015fe45a7cae9acb28. Static inspection only; P1 owns implementation and its task numbering remains unchanged.

- LMF-01 — PARTIAL. DocumentIngestionService::ingest verifies size and content MIME, owner+SHA256 createOrFirst; DocumentLifecycleService::transition uses owner CAS and atomic events; parser registry selects unique supported version. Changed-file lineage, review and API integration remain P1; see P1_PROGRESS.
- LMF-02 — PARTIAL. StatementValidator::validate checks exact minor-unit totals, opening/closing and supplied running balances, strict dates and row provenance. SmalotPdfExtractor preserves page text only; institution adapters and overlapping import not verified. P1 acceptance: malformed columns, missing mandatory printed totals, legitimate duplicates.
- LMF-03 — DEFECTIVE. PayslipExtractionService::extractAndStore instructs AI to substitute unknown required amounts with zero, defaults invalid/absent competence to current month via resolveMonth, casts to float and persists immediately. P1: nullable unknowns, strict competence, evidence review, no posting before confirmation.
- DOC-01 — PARTIAL. SmalotPdfExtractor::extract returns page text with size/page/text caps, no coordinates; P1 positioned extraction and isolated bounded execution.
- DOC-02 — PARTIAL. StatementValidator::validate supports exact closing, debit/credit totals if supplied, date and provenance; no verified BancoPosta extraction, mandatory printed total presence depends on parser contract. P1 adapter and review.
- DOC-03 — PARTIAL. StatementValidator checks supplied running balances and aggregate totals; does not extract Trade Republic columns or require a running balance for each row. P1 adapter must establish institution-specific completeness and fail closed.
- DOC-05 — PARTIAL. DocumentIngestionService owner+content digest and registry exist; TransactionService batch lacks explicit account-scoped movement replay protection. P1/P2 interface: statement lineage, overlap reconciliation and stable reference without collapsing legitimate repeated rows.
- DOC-07 — DEFECTIVE. Same evidence as LMF-03; AI extraction invents missing zero/current month, extra fields allowlist does not preserve structured leave/TFR, no confirmation before persistence. P1 correction; test unknown versus zero, extra salary, strict calendar and multiple employers.
- LMF-09 — PARTIAL. PayslipAnomalyService::detect analyzes historical net deviations and target shortfall; no verified contractual due date, actual receipt or coverage-aware late status here. P3 income calendar depends on P2 salary reconciliation.
- LMF-13 — PARTIAL. PayslipExtractionService stores only allowlisted gross/net/hours/contributions/withholding; leave/TFR requested in prompt but extra excluded from persisted JSON. P3 typed employment balances with units and provenance; P1 extraction prerequisite.
- BR-15 — PARTIAL. ReferenceDataService::taxBrackets selects country/year (latest when absent) and maps brackets; no progressive computation, credits or deadlines in inspected service. P5 dated jurisdiction calculation and boundary tests.
- PL-03 — PARTIAL. ReferenceDataService::taxBrackets provides reference lookup, not statutory computation or annual aggregation. P5 shared implementation with BR-15; test historical year, unknown jurisdiction, bracket boundaries.
