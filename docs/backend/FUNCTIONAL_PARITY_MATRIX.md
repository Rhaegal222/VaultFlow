# Functional parity matrix — baseline

Pinned backend: f386c777fa055cf41ca7b8642071597c63c7f221. Existing source audits are preserved; UNREVIEWED means current Laravel behavior has not been independently checked in this matrix. No test execution claimed. Group-level historical mappings are not individual parity evidence.

| Rule ID | Source audit | Phase | Current parity | Source locator / domain |
|---|---|---|---|---|
| BR-01 | docs/BUSINESS_RULES.md | P3 | PARTIAL | services/finance/balanceEngine.ts |
| BR-02 | docs/BUSINESS_RULES.md | P3 | PARTIAL | context/FinanceContext.tsx; services/financeService.ts |
| BR-03 | docs/BUSINESS_RULES.md | P3 | ABSENT | shared/utils/index.ts |
| BR-04 | docs/BUSINESS_RULES.md | P2 | PARTIAL | features/transactions/application/importService.ts |
| BR-05 | docs/BUSINESS_RULES.md | P2 | DIVERGENT | features/transactions/application/transferMatching.ts |
| BR-06 | docs/BUSINESS_RULES.md | P3 | PARTIAL | features/budget/domain/logic.ts |
| BR-07 | docs/BUSINESS_RULES.md | P3 | ABSENT | features/funds/domain/logic.ts |
| BR-08 | docs/BUSINESS_RULES.md | P3 | PARTIAL | features/garage/domain/logic.ts |
| BR-09 | docs/BUSINESS_RULES.md | P4 | PARTIAL | features/assets/domain/logic.ts |
| BR-10 | docs/BUSINESS_RULES.md | P3 | PARTIAL | features/debt/application/useDebt.ts |
| BR-11 | docs/BUSINESS_RULES.md | P3 | PARTIAL | features/analytics/application/useAnalytics.ts |
| BR-12 | docs/BUSINESS_RULES.md | P4 | PARTIAL | features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts |
| BR-13 | docs/BUSINESS_RULES.md | P4 | PARTIAL | features/strategy/domain/logic.ts |
| BR-14 | docs/BUSINESS_RULES.md | P5 | PARTIAL | features/strategy/domain/alertLogic.ts |
| BR-15 | docs/BUSINESS_RULES.md | P5 | PARTIAL | features/tax/application/useTax.ts |
| BR-16 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | PARTIAL | features/income/application/useIncome.ts |
| BR-17 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | ABSENT | features/funds/application/useFunds.ts |
| BR-18 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | PARTIAL | features/funds/application/useGoals.ts |
| BR-19 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | PARTIAL | features/strategy/domain/strategyImport.ts |
| BR-20 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | ABSENT | features/sync/application/syncService.ts |
| BR-21 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | ABSENT | features/subscription/application/subscriptionService.ts |
| DOC-01 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.lines, BP.pages |
| DOC-02 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.parse |
| DOC-03 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | TR.isTR, TR.parse |
| DOC-04 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | TR.trade, TR.cat |
| DOC-05 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | BP.clean, BP.hash, mergeStmts, importBP, importTR |
| DOC-06 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P3 | PARTIAL | BP.categorize, BP.plans |
| DOC-07 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | PARTIAL | importBusta, renderPdfImages, validateBusta, docPeriod |
| DOC-08 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | PARTIAL | reg, incObs, reliab |
| DOC-09 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | ABSENT | payMatch, reconRow, reconAll |
| LMF-01 | docs/backend/FEATURE_MATRIX.md | P1 | PARTIAL | P1 |
| LMF-02 | docs/backend/FEATURE_MATRIX.md | P1 | PARTIAL | P1 |
| LMF-03 | docs/backend/FEATURE_MATRIX.md | P1 | PARTIAL | P1 |
| LMF-04 | docs/backend/FEATURE_MATRIX.md | P2 | ABSENT | P2 |
| LMF-05 | docs/backend/FEATURE_MATRIX.md | P2 | PARTIAL | P2 |
| LMF-06 | docs/backend/FEATURE_MATRIX.md | P2 | PARTIAL | P2 |
| LMF-07 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-08 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-09 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-10 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-11 | docs/backend/FEATURE_MATRIX.md | P3 | ABSENT | P3 |
| LMF-12 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-13 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-14 | docs/backend/FEATURE_MATRIX.md | P4 | PARTIAL | P4 |
| LMF-15 | docs/backend/FEATURE_MATRIX.md | P4 | PARTIAL | P4 |
| LMF-16 | docs/backend/FEATURE_MATRIX.md | P4 | DIVERGENT | P4 |
| LMF-17 | docs/backend/FEATURE_MATRIX.md | P5 | PARTIAL | P5 |
| LMF-18 | docs/backend/FEATURE_MATRIX.md | P5 | PARTIAL | P5 |
| LMF-19 | docs/backend/FEATURE_MATRIX.md | P5 | DIVERGENT | P5 |
| MOB-01 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | PARTIAL | Device-scoped session identity and expiry |
| MOB-02 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | DEFECTIVE | Revoke access and associated refresh credentials; local logout cannot guarantee server revocation |
| MOB-03 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | ABSENT | Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance |
| MOB-04 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | PARTIAL | Password recovery contract, verify reset code if supported; never disclose OTP |
| MOB-05 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | PARTIAL | Server-side authorization, permission response contract |
| MOB-06 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | PARTIAL | Consistent response envelopes, versioned paths, bounded pagination and owner scope |
| MOB-07 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | DIVERGENT | Smart capture language option, structured validation and review |
| MOB-08 | docs/backend/CLIENT_VARIANT_REVIEW.md | P5 | PARTIAL | Offline access is local only, never grants server privileges; sync conflict and replay controls |
| MOB-09 | docs/backend/CANONICAL_BACKLOG.md | P5 | PARTIAL | core/notifications/data/datasources/push_remote_datasource.dart |
| MOB-10 | docs/backend/CANONICAL_BACKLOG.md | P5 | PARTIAL | core/notifications/domain/models/notification_preferences.dart |
| MOB-11 | docs/backend/CANONICAL_BACKLOG.md | P5 | DEFECTIVE | core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart |
| MOB-12 | docs/backend/CANONICAL_BACKLOG.md | P5 | PARTIAL | features/profile/data/datasources/profile_remote_datasource.dart |
| MOB-13 | docs/backend/CANONICAL_BACKLOG.md | P5 | ABSENT | features/support/data/datasources/support_remote_datasource.dart |
| PL-01 | docs/backend/FEATURE_MATRIX.md | P5 | PARTIAL | P5 |
| PL-02 | docs/backend/FEATURE_MATRIX.md | P4 | PARTIAL | P4 |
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

## Platform, reporting and strategy review
Pinned backend 20c88049d02372e4046a1615c09ebfc95443eff1. Static inspection only; all implementation corrections assigned to later phases and security concerns coordinated with P0.06.

- BR-11 — PARTIAL. ExportDossierService::buildNetWorthSummary aggregates owner assets, income and expenses, excludes flagged internal transfers, returns null ratio without income; float amounts, rolling window without observed coverage or dated net worth, no debt subtraction. P3 canonical exact analytics with coverage and historical snapshots.
- LMF-18 — PARTIAL. ExportDossierService builds shared payload and PDF renderer; includes identity by default, rolling period and unverified totals, no evidenced cross-format equality or field inclusion controls. P5 typed report with redaction, evidence status, bounded periods, equivalent outputs.
- LMF-17 — PARTIAL. SendTransactionPushNotification::handle sends SmartCapture event only; InsightService::sendWeeklyDigest handles opted-in digest. No canonical alert registry, resolution or delivery dedup in inspected methods. P5 deterministic IDs and preferences, no sensitive default push.
- LMF-19 — DIVERGENT. SmartCaptureService::process calls AI and creates transaction immediately, not a read-only evidence tool. InsightService::ingestFeeds stores public suggestions, not personalized evidence queries. P5 separate capture review from read-only assistant; no hidden writes; owner-scoped bounded evidence tools.
- MOB-01 — PARTIAL. AuthService::createFullTokens names access and refresh by device label and sets expiry; verifyTwoFactor/refresh do not preserve explicit stable device identity. P5 device session entity and lifecycle; test multiple devices.
- MOB-02 — DEFECTIVE. AuthService::logout deletes current token only; refresh creates new access token without rotation or paired revocation in inspected method. P5 and security coordination: revoke paired session tokens, replay and logout tests. No security code changes.
- MOB-04 — PARTIAL. AuthService::forgotPassword/resetPassword delegates to Laravel password broker; reset code contract and session invalidation not established in inspected methods. P5 coordinate security verification; test reset expiry and revocation.
- MOB-07 — DIVERGENT. SmartCaptureService::process immediately persists extracted fields and broadcasts; no explicit review step, language option not passed to prompt. P5 typed draft, validation, explicit confirmation and language contract; P1 remains document processing.
- MOB-09 — PARTIAL. SendTransactionPushNotification uses single user fcm_token; FcmHttpProvider sends to supplied token. Device-scoped registration and revocation not demonstrated. P5 per-device lifecycle and cross-owner tests.
- MOB-10 — PARTIAL. InsightService::sendWeeklyDigest has opt-in recipient contract; SmartCapture push listener checks token only. P5 category preferences and delivery opt-out enforcement.
- MOB-11 — DEFECTIVE. SendTransactionPushNotification includes amount/category in notification body and FcmHttpProvider forwards arbitrary data; no minimal payload allowlist in inspected methods. P5 sanitized payload and ownership validation, coordinate security session.
- PL-01 — PARTIAL. AuthService limited token abilities and expiry, push/digest components present; stable device session, paired revocation, conflict sync and entitlement not certified. P5 shared platform workstream.
- BR-13 — PARTIAL. StrategyRegistry::evaluate dispatches typed registered financial strategies with duplicate-key rejection; no ordered budget steps or period progress in registry. P4 distinguish analysis strategy from allocation workflow; no automatic execution.
- BR-19 — PARTIAL. StrategyRegistry provides keyed evaluation, not versioned import/export, ID remapping or ownership checks. P4 validate bounded import and inert state; test unsupported versions and unknown assets.
- PL-02 — PARTIAL. DecisionDisciplineGate::assess enforces thesis/research, concentration and cooling-off; OpportunityMonitor::screen rejects stale/unverified/non-binding offers; DebtCarryCoverageService::evaluate distinguishes cash distribution and debt service. Other arbitrage engines and backtester not fully reviewed in this slice. P4 integration, paper execution, dated evidence and explicit approval; no live orders.

## Debt, provenance and API review
Pinned backend 19354839feb8b81652eea9a38fa4bcda34026e71. Static inspection only.

- BR-10 — PARTIAL. FinancialScenarioService::fixedRateMortgage builds amortization, LoanCashFlowBuilder::build consumes signed dated schedule; no verified persistent debt/repayment ledger or installment CRUD. P3 debt lifecycle, atomic idempotent repayments, active commitments; P4 reuse calculation engines.
- LMF-12 — PARTIAL. FinancialScenarioService::snapshot includes supplied receivable balances; CostAndTaxEngine handles configured coupon and custody taxes; no verified repayment history or daily weighted interest. P3 exact ledger and realized vs accrued return.
- MOB-05 — PARTIAL. AssetPolicy and TransactionPolicy enforce owner equality; EnsureTwoFactorVerified requires full ability; goal controllers enforce parent ownership. Permission/entitlement response contract not demonstrated. P5 maintain server-side enforcement; P0.06 security review separate.
- MOB-06 — PARTIAL. routes/api.php v1 grouping, ResultResponse/ErrorResponse envelopes and TransactionController pagination present; limit passed from request without explicit clamp in inspected method. P5 bounded pagination and consistent errors with owner-scoped contract tests.
- BR-14 — PARTIAL. PayslipAnomalyService produces threshold anomalies, OpportunityQualificationService blocks insufficient evidence and risk; no verified period-based budget alert producer or severity registry. P5 shared alert workflow.
- DOC-08 — PARTIAL. PortfolioSnapshotService::summarize and FinancialScenarioService::snapshot aggregate supplied values; no observation version selection, freshness or source pinning in these methods. P2 observation registry, explicit effective date and ingestion time, discrepancy review.
- LMF-06 — PARTIAL. Same evidence as DOC-08; no verified versioned observations in inspected valuation services. P2 shared registry and reproducible as-of queries.
- BR-16 — PARTIAL. PayslipService and PayslipAnomalyService provide monthly records/anomalies; no verified separation of competence/payment calendar, multi-employer or forecast schedule. P3 explicit zero versus unknown; P2 reconciliation dependency.

## Residual contract inventory and targeted review
Pinned backend bb31b5a791332bb744ca512670cd83f3509f5c0f. Full untruncated tree: 209 app/routes/migration/config blobs. ABSENT is limited to the required exposed contract and persistence at this snapshot; UNREVIEWED retains explicit negative-evidence leads without claiming exhaustive body inspection.

- BR-02 — PARTIAL. Asset/Transaction models and migrations persist current balances and dates; no accounting period entity or period service found in reviewed backend inventory; FinanceContext historical requirement remains. P3 period closing, prior-year carry, corrections, idempotent interest.
- BR-03 — UNREVIEWED. No dedicated general recurrence engine identified by path; selected services use monthly-only schedules. Need inspect shared helpers/config and all relevant bodies before ABSENT; P3 frequency normalization.
- BR-06 — UNREVIEWED. CarExpenseService has yearly cap; general planned vs actual budget engine not established by reviewed sources. Need examine remaining helpers before ABSENT.
- BR-07 — UNREVIEWED. No fund allocation entity/service in app and migration inventory; confirm remaining generic transaction/asset contract and config before ABSENT.
- BR-17 — UNREVIEWED. No fund ledger or allocation workflow found by path; generic asset transactions do not establish atomic fund allocation. P3 verify before ABSENT.
- BR-20 — UNREVIEWED. No sync route/controller or versioned conflict service identified in route/app inventory; broadcast is not evidence of durable sync. Confirm remaining code before ABSENT.
- BR-21 — UNREVIEWED. No subscription/entitlement route or entity identified; full access token is not premium entitlement. Confirm remaining policy and integration code before ABSENT.
- DOC-04 — PARTIAL. StatementMovement DTO exposes kind, instrumentId, quantity string and reference; StatementValidator checks currency/amount/dates, not trade quantity semantics. No institution trade parser verified. P1 distinguish cash/custody and trade categories.
- DOC-06 — PARTIAL. Transaction model and requests accept category ID; transfer matcher exists. No verified category precedence or installment grouping; P3 extend transaction categorization with stable recurring plan and unknown balances.
- DOC-09 — UNREVIEWED. PayslipRepository stores owner-scoped records; PayslipAnomalyService not bank matching. No dedicated salary matching path identified. Verify remaining generic reconciliation code before ABSENT.
- LMF-04 — UNREVIEWED. Same as DOC-09; need evidence of unique competence matching, split payments, employer scope and preserved review decisions.
- LMF-05 — UNREVIEWED. NormalizedStatement has period start/end but coverage union and missing receipt distinction not established. Verify remaining document/reconciliation code.
- LMF-10 — UNREVIEWED. CarExpenseService cap does not establish generic budget protocol. Verify other generic helpers before ABSENT.
- LMF-11 — UNREVIEWED. No verified recurring expense detector in inspected services; verify remaining generic analytics before ABSENT.
- MOB-03 — ABSENT. Pinned full untruncated backend app/routes/migration path inventory and auth controller/service/routes inspected: login, password reset, OTP, refresh, logout and me only; no desktop QR challenge or approval contract. P5 implement one-use expiring authenticated challenge and replay tests.
- MOB-08 — PARTIAL. EnsureTwoFactorVerified and Sanctum route groups require authenticated full token; no verified durable offline sync conflict/replay contract. P5 sync integration.
- MOB-12 — PARTIAL. AuthController::me returns current user; no profile/avatar update endpoint in inspected auth route/controller; P5 explicit owner update, private upload and validation.
- MOB-13 — ABSENT. Pinned full untruncated app/routes/migration inventory and API route registration show no support ticket model/controller/API or staff workflow; P5 owner/staff access and bounded cursor, state transitions.

## Residual canonical contract review
Pinned backend e8352c0dfefac5ddaf3c18373f5ac998aba41b1c; Next source b8450b7395399d600e5b696bb321bdf8ed6b7f59. ABSENT refers to missing required backend contract, not proof no isolated helper exists. Static inspection only.

- BR-03 — ABSENT. Historical normalizeToMonthly (Next blob 2604370806c8cd23d79a0a9460d8d23499e9f4de) supports seven frequencies, defaults unknown to unchanged. Backend inspected service/contract inventory has monthly-only projection/PAC and yearly vehicle sums, no shared recurrence contract. P3 exact rational monthly equivalents, reject unknown, define rounding; test all seven frequencies and year rollover.
- BR-06 — PARTIAL. Next budget logic blob 7aa23074a19dac0797e75750e67fce845b46f331 sums normalized categories/subscriptions. CarExpenseRepository yearly sums and ExportDossierService actual categories cover narrow subsets; no generic planned/actual budget contract established. P3 shared recurrence and budget ledger.
- BR-07 — ABSENT. Next fund logic blob 78bb4f43b96097a60f2f06de0d3da7b9e2f29aae sums monthly items and computes next eligible period. AssetRepository and TransactionInterface inspected; no fund entity or fund-period allocation contract in backend app/migrations/routes. P3 unique owner/fund/period allocation, explicit calendar, catch-up and concurrency tests.
- BR-17 — ABSENT. Next useFunds blob 4a7b23900605b36868232b4c396eb7c5d608a39f separately writes transfer, virtual balance and metadata, falls back to first asset, deletes balance on fund removal. Backend generic asset/transaction CRUD does not expose fund allocation transaction. P3 explicit owned accounts, atomic ledger/metadata, preserve history, retry and concurrent allocation tests; do not port fallback.
- BR-20 — ABSENT. Next syncService blob 2db64e090c2b5e795409ab515038ce4ba7f87f4d queues offline pushes, retries, uses truncated base64 checksum, lacks durable server conflict semantics. Backend v1 routes and TransactionCreatedEvent provide no versioned push/pull contract; broadcast is not durable sync. P5 idempotency, version preconditions, explicit conflicts and owner scope.
- BR-21 — ABSENT. Next subscriptionService blob 81893e8a90b9c1a745376def8c2fb4183c627531 fetches status and caches tier; error/logout returns free without clearing cache and active check ignores expiry. Backend auth routes, policies, User and migration inventory lack subscription/entitlement contract. P5 authoritative owner-scoped expiry/revocation, verified provider events and fail-closed tests.
- DOC-09 — ABSENT. PayslipInterface and repository only provide create/list/settings, StatementReconciliationService matches opposite owned-account movements, not salary competence. No salary reconciliation contract/model/API in pinned inventory. P2 explicit competence first, reciprocal uniqueness, split payments, employer scope, no reused payment, manual decisions.
- LMF-04 — ABSENT. Same gap as DOC-09; reuse one salary matching service. P2 test multiple employers, extra salary, ambiguous amount/window, missing coverage and corrections.
- LMF-05 — PARTIAL. NormalizedStatement exposes period bounds and StatementValidator checks booking dates within bounds; no persisted coverage interval union or coverage-aware missing receipt status in inspected contracts. P2 union inclusive intervals, gaps and unknown vs zero.
- LMF-10 — PARTIAL. CarExpenseService enforces one yearly cap; financial scenario inputs support planned expenses, but no verified configurable allocation/checklist/residual transfer protocol. P3 explicit plan vs actual, tolerance, owned accounts and no personal defaults.
- LMF-11 — ABSENT. TransactionInterface offers CRUD, date filters, unmatched transfer candidates only; no recurring merchant/instalment detector contract in app/routes/migrations. P3 normalize merchant, configurable gap/amount tolerance, coverage-aware cessation, annualization and ambiguous grouping review.

## CI and concurrent P1 evidence refresh
Pinned 78a9baa9873b6e8fbc78b71f51f183b36f7a67f8. Backend CI run 46292482906 succeeded at e8352c0dfefac5ddaf3c18373f5ac998aba41b1c; runs 46292461869 (bank adapters) and 46292093415 (statement validator) succeeded. These are historical workflow outcomes, not a certificate of complete rule parity. Current P1 work adds delimited bank adapters and local labelled payroll extraction; see P1_PROGRESS.md. LMF-02/DOC-02/03/04 remain PARTIAL because native positioned layout support is missing; LMF-03/DOC-07 legacy persistence remains DEFECTIVE despite the new separate review-only parser. No changes to P1 task numbering.

| Rules | Inspected test methods / files | Remaining acceptance |
|---|---|---|
| LMF-01 DOC-05 | DocumentIngestionTest: identical owner-scoped replay, changed content, empty rejection; DocumentLifecycleTest: audited stale-state rejection, cross-owner rejection, blocked validation | Overlap, reprocessing, concurrent upload and posting |
| LMF-02 DOC-02 DOC-03 | StatementValidatorTest: exact balancing, legitimate repeated rows, wrong declared/running totals, missing opening, invalid dates/currency; DelimitedStatementParserTest: repeated rows and unsupported layout | Native layouts, positioned extraction, completeness and review integration |
| DOC-04 | DelimitedStatementParserTest: fractional trade not ordinary expense | Custody/MMF and native layout |
| LMF-03 DOC-07 | PayslipDocumentParserTest: explicit vs computed net, missing/conflicting fields, explicit zero | Legacy path integration, extra salary, actual layouts, employer and leave |
| LMF-16 BR-12 | WealthProjectionServiceTest: independent monthly formula, tax/cost, opening floor, zero rate, invalid tax | Effective vs nominal, dated costs, cross-service agreement |
| BR-09 LMF-15 LMF-16 | PortfolioSnapshotServiceTest: liquidity/PAC separation, reserve, mixed currency rejection | Freshness, FX evidence, schedules and drawdown |
| MOB-05 MOB-06 BR-04 BR-18 | FinancialAuthorizationTest: limited token, foreign asset/goal/transaction, OTP restrictions, document/export restriction | Complete API envelope, bounded pagination and role matrix |

Test method names inspected; assertions and per-rule coverage are not exhaustively audited. New payroll CI was pending at time of review. No rule promoted to IMPLEMENTED_TESTED.

## LMF-18 — report engine detailed comparison
Backend pinned at 0b63434297beb0757367d582dc50008c10550a18, ExportDossierService.php blob 0b9e31e4a95853ca6679785b3441343adda19455, methods buildNetWorthSummary, assetsSection, transactionsByCategorySection, savingsRateSection, renderPdf. Historical source: LMF_SYMBOL_COVERAGE.md report increment, monolith lines 4617–5196. State remains PARTIAL. Existing owner-scoped repository queries, internal-transfer exclusion, null savings ratio without income and shared PDF rendering are reusable. Gaps: floating-point aggregates; rolling dates instead of explicit complete-month coverage; current asset snapshot not separately dated; identity included by default; no source-level provenance, typed section options or demonstrated equivalent multi-format exports in inspected service. P5 proposed acceptance: immutable owner-scoped ReportSnapshot with separate history period/as-of time, exact money and currency scope, selected sections, evidence and coverage, explicit movement/payroll detail authorization, default identity/counterparty redaction; all renderers consume same snapshot; CSV formula safety, bounded ZIP entries and atomic private publication. Synthetic test matrix: no income, missing vs zero, partial coverage, mixed currencies, excluded transfers, source changes between rendering formats, unauthorized detail, cross-owner access, formula injection, concurrent export, failed storage. No implementation or test execution claimed.

## Cycle 36 — P1 current evidence and CI reconciliation
Pinned 7372d88cebabc01898bb20c068a5522d641c8b7d; P1_PROGRESS blob a14c7f740d5aa9d1c2481a3c7632270758136adb. Current PostgreSQL CI run 46299637688, job 141461333763: 187 passed, 1 failed, 1 notice, 645 assertions; Tests step failed. AIPrivacyTest line 27 expects 422 from local payslip intake, actual 202. Body inspection confirms provider mock shouldNotReceive(chat), same test also checks SmartCapture; preserve that denial assertion and split local intake expectation. Coordinate P1/security owners, no test changes in this audit. Do not certify full CI green.

- LMF-03 and DOC-07: DEFECTIVE -> PARTIAL. PayslipExtractionService::extractAndStore (5a320252e59b) throws; PayslipService::submit (bd4396cecc40) routes bytes to intake, controller returns 202. ReviewedPayslipImportService::import (b08c9e339bde) locks owner document, requires current validated confirmed extraction and supported parser, revalidates corrections, idempotently returns same record, locks user and checks potential employer/month/payment-kind duplicate; exact cents converted to decimal string. Migration f33a1af1341c adds unique document/extraction FKs and payment_kind. ReviewedPayslipImportTest and PayslipUploadTest bodies checked: no payslip before review/import, no transactions, stale/foreign/replay rejection, no AI. Full CI failed separately; no complete promotion. PayslipDocumentParser::parse (5bd1240f290d) explicit nullable gross/net, separate computed net, employer, period, payment-kind, optional hours/days, leave and cumulative fields. Import currently writes core fields and null hours/contributions/withholding; typed correction allowlist excludes optional employment metrics. Remaining: native layouts, correction completeness, optional metric projection and source deletion/revision lifecycle. Temp text file in submit is cleaned in finally; retention/crash handling requires review.
- DOC-02/DOC-03: PARTIAL retained. BancoPostaPositionedLayout::normalize (9f95da1f2b1b) and TradeRepublicPositionedLayout::normalize (fda4ee7f2a24) implement fixed native header geometry, wrapped descriptions, strict ambiguous/incomplete rejection. Broker cash kind allowlist including MMF actions, custody rejected for separate adapter; no general issuer-layout compatibility. P1 register records TESTED synthetic positioned adapters. Physical original row provenance and broader layouts remain pending.
- DOC-04/LMF-02: PARTIAL retained; positioned broker normalizer maps actions and passes quantity/ISIN to downstream parser; not full custody/MMF valuation. StatementCorrectionValidator::validate (1745cb6afb5c) allows bounded existing-row edits, requires same sign, exact totals and balances, rejects OCR and row insertion/deletion. No account posting.
- LMF-01/DOC-05: PARTIAL retained; DocumentController (1280f5cb326c) owner queries, bounded page size 50, review/history/import routes under Sanctum and two-factor (60860fbdb29b). DocumentReviewService::decide (ed643924cf66) preserves extraction and correction records, CAS status/revision and audit; no posting by confirmation. OCR explicit core corrections supported for medical/payroll; statement OCR not accepted by correction validator. Broader typed schemas, changed-document lineage and P2 overlap remain open.
- DOC-01: PARTIAL retained pending independent full OCR/geometry/resource body and assertion review; P1 register reports P1.05 completed, P1.11 in progress. No new test execution.

Historical parity count after two promotions: 49 PARTIAL, 10 ABSENT, 4 DIVERGENT, 2 DEFECTIVE. Historical evidence paragraphs preserved, superseded only for specified current paths. P1 task states not edited.


## Cycle 37 — P2 method, schema and assertion audit

Pinned backend c052846847faeb1f9e2ea073d1418cb6fc83bcd4; untruncated tree. All seven P2 rules rechecked; states unchanged (4 PARTIAL, 2 ABSENT, 1 DIVERGENT). No implementation or test changes.

| Rule | Current evidence | Remaining gap / required acceptance |
|---|---|---|
| BR-04 | TransactionService::importBatch 9d70108e19c9; TransactionRepository::createMany bc6717b83f8a; ImportTransactionsRequest e53be6d9653b; TransactionData f225e39aeeaf; migration 88a5b34220b6; routes 7d09bfce7f5d | Request checks owner asset references but allows nullable both, generic date/numeric rules, no batch upper bound, nonnegative float DTO; no currency field, import_ref not unique; per-row create then separate matcher. No atomic validated-document import or source linkage. |
| BR-05 | TransactionTransferMatchingService::match/findBestInflow 0ef42f270248; StatementReconciliationService::reconcile 20c05d69ffbc; migration 81573dc823ad | Persisted matcher selects closest date, amount exact to 2 decimals, no explicit type/currency/owner check in public match, no row-lock/recheck. Self-FK not unique; deleting matched leg nulls FK without resetting flag at schema level. Pure matcher reciprocal uniqueness/same currency but fixed 3-day window, exact amount, no review state and aggregate totals mix currencies. |
| LMF-04 | PayslipRepository::getAllForUser/create 6cbf6d824b1d; reviewed import evidence from cycle 36 | Reviewed payroll evidence now available, no bank receipt allocation or employer-aware matching contract found. Keep ABSENT for salary reconciliation, not payroll extraction. |
| DOC-09 | Same salary gap; pure reconciliation matches account transfers, not salary competence | Single shared salary matcher; explicit competence, split receipts, no reused allocation, separate due/coverage/receipt states. |
| LMF-05 | NormalizedStatement cfeef86bd0cc; StatementValidator::validate 82b6cf1775a0 | Period and strict booking chronology validated; normalized statement lacks account identity and persistent interval union. Valid statement does not prove complete posted account coverage. |
| LMF-06 | PortfolioSnapshotService::summarize e65bd33f2780; FinancialScenarioService::snapshot 9e1eac65e491 | Supplied values only; no source revision/effective/known cutoff, pin, discrepancy acknowledgement or selection policy in methods. Rejects unknown inputs rather than representing unknown observation. |
| DOC-08 | Same snapshot methods; PortfolioSnapshotService accepts EUR exact cent positions, estimates remuneration; FinancialScenarioService separates available/locked/receivables | No observation-backed valuation, quantity/quote/FX provenance or reliability weighting. Keep contractual due, confirmed payroll and bank receipt separate. |

### P2 assertion evidence and regression obligations

- TransactionTransferMatchingServiceTest (5525f2cc5036): actual assertions confirm reciprocal links for simple exact pair, reject outside-window/different amount, and deliberately select nearest among multiple candidates. StatementReconciliationServiceTest (fba0f57c53ae): actual assertions confirm external income/expense exclusion, reject unknown account and duplicate account/id, and require zero auto-matches for ambiguity. The two ambiguity policies conflict; keep BR-05 DIVERGENT. Existing tests must be reconciled with explicit approved policy, not deleted to obtain green CI.
- Pure matcher accepts account/id uniqueness but returns bare matched ID, which is not unambiguous if identical IDs occur across distinct accounts. It matches before evaluating special movement kinds; candidate eligibility needs explicit evidence/type policy. Unmatched ambiguous movements are later classified by sign, potentially contaminating ordinary cash flow. Multi-currency summary is unqualified; require per-currency totals or verified FX, never sum raw minor units.
- Proposed P2 acceptance cases: BR-04 replay, changed digest, equal legitimate rows, batch rollback, account/currency mismatch, bounded strict amount/date, overlapping statement review; BR-05 reciprocal ambiguity, one-cent residual review, same account/cross-owner/currency, type eligibility, scoped ID, concurrent reuse and reversal; LMF-04/DOC-09 employer/competence, multiple and split receipts, no reuse, due/coverage distinction; LMF-05 adjacent/gapped/leap intervals, revoked revisions, missing account, source-vs-posted coverage; LMF-06/DOC-08 as-of/known-at selection, zero vs unknown, stale pin, conflicting revisions, FX, zero denominator and no duplicated exposure.
- PostgreSQL 17 acceptance only. This cycle inspected source and assertions; no new run or full acceptance claim. P1 current reviewed payroll integration is prerequisite evidence, not proof of P2 completion. All seven rules retain their prior parity classification. The catalog and candidate traceability remain supporting documentation; this section is the current audited evidence for P2.


## Cycle 38 — P3 accounting, income and analytics audit

Pinned backend 4914d86ae908dcab81826a03a7bd7576a587a524; untruncated tree. All 18 P3 rule classifications rechecked against current source/structural evidence, with prior P2 method review reused where identified. No parity promotion; 14 PARTIAL, 4 ABSENT. No changes to application/tests.

| Rule | State | Evidence (blob prefixes) | Gap / proposed acceptance |
|---|---|---|---|
| BR-01 | PARTIAL | TransactionService::create/update/delete 9d70108e19c9; AssetService::update dc3e4c31447f; Asset ee568d3993e9; Transaction 333814ab8952; Store/UpdateTransactionRequest f0a029f115e5/4c928c13898e | Independent balance and transaction mutations; no posting/reversal boundary. Both account IDs nullable; no type-specific account shape or distinct-account rule in requests. Test balance conservation, SET delta, reversal and concurrent posting. |
| BR-02 | PARTIAL | Asset/Transaction models and current migration inventory; AppServiceProvider::boot 74d33d80e2d4 empty | No dedicated period close/carry/restatement or interest-posting contract. Explicit opening evidence, month/year rollover, immutable closed periods and replay tests. |
| BR-03 | ABSENT | No dedicated recurrence engine in untruncated app/route/migration tree; WealthProjectionService b7babe8c26da monthly-only | Seven rational planning multipliers, separate dated schedule, rounding and unknown frequency tests. |
| BR-06 | PARTIAL | CarExpenseService c95bfb67f8669; ExportDossierService::transactionsByCategorySection 0b9e31e4a958 | Annual cap and actual category aggregates only; no versioned planned monthly budget/subscription reconciliation. Test refund, coverage, duplicate obligations and variance. |
| BR-07 | ABSENT | Generic AssetRepository b19d5ce7764b and TransactionService; no dedicated fund aggregate in tree | Unique fund-period aggregate and explicit catch-up, recurrence, partial allocation and concurrency rules. |
| BR-08 | PARTIAL | CarExpenseService::createExpense c95bfb67f8669; CarExpenseRepository bd2f94741727; CarExpenseData 2e1837d51944; CarExpenseTest 46fae3646df4 | Owner row lock and owner-year cap verified statically; DTO float before decimal formatting; no vehicle-specific recurrence, essential flag, fund link or shared posting identity. Test exact amount boundaries, year and concurrent cap. |
| BR-10 | PARTIAL | FinancialScenarioService::fixedRateMortgage 9e1eac65e491; LoanCashFlowBuilder::build 9c2c4a94d27d; FinancialScenarioServiceTest 3fd08564d3d7 | Forecast separates principal/interest, final installment clears balance; no durable contract/payment ledger or evidence of actual repayments. Test partial/prepayment, replay, reversal, allocation and active commitments. |
| BR-11 | PARTIAL | ExportDossierService::buildNetWorthSummary 0b9e31e4a958; Asset/Transaction repositories and FinancialScenarioService::snapshot | Owner-scoped rolling income/expense, internal-transfer flag exclusion, null ratio without income; current assets not net worth net of liabilities. Float aggregates, no explicit end cutoff in getSince, coverage or historical valuation. Test future-dated exclusion, FX, liability, refund and reserve. |
| BR-16 | PARTIAL | ReviewedPayslipImportService::import b08c9e339bde; Payslip d786b79ef746; PayslipAnomalyService eaf0ea574110 | Competence and payment kind now stored with reviewed document linkage. No actual receipt calendar, contract validity, payment lag or forecast obligation. Anomaly service mixes employers and extra pay in one list. Test multiple sources, ordinary/extra, December/January and missing vs zero. |
| BR-17 | ABSENT | No dedicated fund allocation service/schema/route; generic asset and transaction writes separate | Atomic explicit source/destination or virtual reservation, unique period aggregate, audit/reversal and reserve isolation. |
| DOC-06 | PARTIAL | Transaction model category_id; SmartCaptureService::process d351329c8787; SmartCaptureRepository 108e4f06e86a | AI writes category/payment_method/source not matching model fillable/schema category_id/import_source; type uses lowercase expense/income unlike canonical uppercase. Static mismatch, runtime behavior not tested. No category precedence or installment grouping; test accepted override, unknown balances and recurring group. |
| LMF-07 | PARTIAL | StatementReconciliationService::reconcile 20c05d69ffbc (cycle 37); ExportDossierService; SmartCaptureService/Repository | Inconsistent refund semantics (AI prompt calls refund income), ambiguous candidate sign classification, no versioned precedence. SmartCapture direct persistence bypasses canonical posting/classification. Test refund netting, manual precedence, ambiguity and trade exclusion. |
| LMF-08 | PARTIAL | ExportDossierService::savingsRateSection 0b9e31e4a958; WealthProjectionService::project b7babe8c26da | Ratio null when no income, forecast accepts supplied monthly savings; no complete-month measured sample or explicit estimate fallback. Test incomplete period, positive denominator and weighted aggregate. |
| LMF-09 | PARTIAL | PayslipAnomalyService::detect/detectDeviationFromAverage/detectTargetShortfall eaf0ea574110; reviewed import | Trailing six rows, not necessarily six complete months; regular/extra and employers not grouped; zero thresholds fall back to defaults. No bank receipt/date or coverage-aware late status. Test missing receipt, multiple employers, extra pay, explicit zero threshold and calendar. |
| LMF-10 | PARTIAL | FinancialScenarioService::assess 9e1eac65e491; CarExpenseService c95bfb67f8669 | Scenario checks reserve at opening and each month, annual vehicle cap; no actual allocation/checklist or residual protocol. Test reserve-tagged reservations, forecast versus confirmed, tolerance and no double count. |
| LMF-11 | ABSENT | No dedicated recurring merchant/installation detection contract in tree; existing category grouping only | Coverage-aware recurrence and cessation, merchant normalization, weekly monitoring, amount/gap tolerance and installment ambiguity. |
| LMF-12 | PARTIAL | FinancialScenarioService::snapshot 9e1eac65e491; CostAndTaxEngine 12a2f76f4f7f | Supplied receivables separate from liquidity; no repayment history, weighted daily balance or realized vs accrued interest. Tax engine default bps not statutory registry; test day count, repayment, interest and withholding separately. |
| LMF-13 | PARTIAL | PayslipDocumentParser::parse 5bd1240f290d; ReviewedPayslipImportService b08c9e339bde; Payslip d786b79ef746 | Updated parser has nullable typed leave/hour/day, cumulative and TFR evidence. Imported projection still writes null hours/contributions/withholding; no canonical employment-balance service or latest verified selection. Test units, cumulative vs periodic, employer, absence dates and provenance. |

### Assertion evidence
- TransactionRepositoryTest fbc130b40be4 asserts repository binding, date/type filters and flagged-transfer exclusion, CRUD deletion; it does not assert posting balance invariants. Its fixture marks a transfer explicitly rather than proving type-only exclusion.
- CarExpenseTest 46fae3646df4 asserts API storage, over-budget rejection and isolation from other/unassigned legacy expenses; no concurrent cap or exact subcent acceptance assertion in inspected class.
- FinancialScenarioServiceTest 3fd08564d3d7 asserts reserve at month zero and later breach, separate receivable and locked liquidity, zero-rate and fixed-rate principal/interest closure. These are forecasts/supplied balances, not observed ledger proof.
- Current payroll evidence from cycle 36: explicit import requires confirmed current review, replay and owner protection. Does not verify calendar or employment balance projection.

### Additional divergences to carry into P3/P5
1. SmartCaptureRepository uses category/payment_method/source while Transaction fillable and schema use category_id/import_source; its getRecentByUser queries source, absent in inspected transaction migration. Lowercase AI type conflicts with uppercase report/API filters. Static contract mismatch, not a new executed failure; P5 MOB-07 remediation must use P3 posting/classification port.
2. Payslip anomaly trailing list uses rows not months and does not partition by employer/payment kind. Zero configured thresholds treated as unset. Keep anomalies distinct from verified salary reconciliation and payroll compliance.
3. Current asset balances may be edited independently from transaction history; no closing-period or atomic balance effect in inspected transaction service. Prior P2 import/matching defects remain prerequisites.
4. Reporting rolling start-only date filter can include future transactions; distinguish current asset sum from net worth and actual from forecast.

Future acceptance: PostgreSQL 17 only. Exact minor units/decimal DTOs, stable owner-scoped revisions, synthetic test cases. Proposed P3 implementation remains out of scope for this cycle. Current snapshot classification unchanged; full semantic verification of historical sources remains open.
