# Canonical business rules catalog

Consolidation snapshot: 8ecaf0cf51acad1c6336d2e54690b82ccf8828c9. 65 existing identifiers, no new IDs. Authoritative implementation sequence: CANONICAL_BACKLOG.md; P1 medical certificate extension remains independently tracked in P1_PROGRESS.md. Source pins and full audit context remain in referenced documents. The parity status is copied from the baseline matrix, not a fresh verification of concurrent backend changes. Requirements combine historical behavior and explicitly proposed corrections; do not treat proposed acceptance criteria as implemented. Historical declaration locators are partial evidence, not proof of exhaustive review. No personal data or raw source copied.

## BR-01 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; services/finance/balanceEngine.ts.

**Canonical requirement (existing source audit):** Deposit/withdraw/set/transfer deltas; propagate corrections to later open months; global balance from latest period; fixed precision; reject same-account transfer; conserve funds.

**Backend inspection and acceptance evidence:**
- TransactionService::create/update/delete; Asset model and AssetService. CRUD and decimal casts exist; create explicitly defers balance update. No balance observer in tree; other event wiring not fully reviewed. P3: atomic delta and reversal, same-account rejection, SET semantics, correction propagation. Test conservation and replay.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed LedgerPostingService; reuse TransactionService CRUD only behind a single posting boundary. Input: authenticated owner, owned accounts, operation DEPOSIT/WITHDRAW/SET/TRANSFER, effective booking date, currency, exact minor-unit amount or target balance, expected revision, idempotency key and source evidence. Output: immutable posting/reversal IDs, affected balances and revision. DEPOSIT adds amount, WITHDRAW subtracts amount, SET posts target minus pre-operation balance, TRANSFER posts equal opposite legs in same currency; cross-currency exchange is a distinct explicit FX operation. Reject nonpositive transfer, identical accounts, unknown currency, closed-period mutation and stale version. Opening balance plus signed postings equals closing balance; transfers conserve same-currency sum. Correction reverses original posting and creates replacement, recomputes affected open-period projections, never rewrites closed history; distinguish statement-import movement links from new postings to prevent duplicate ledger effects. Atomic account locks in stable order, unique owner/request key+payload digest, rollback, 409 conflict/422 invalid. Proposed ledger_entries, posting_groups and account balance projection. Dependencies BR-02, BR-04/05, LMF-06; agree posting contract with P2 before integration. Tests: deposit/withdraw/set, transfer conservation, correction propagation, closed period, replay, same-account/currency/owner rejection, concurrent balances and rollback.

## BR-02 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; context/FinanceContext.tsx; services/financeService.ts.

**Canonical requirement (existing source audit):** Carry prior December into January; initialize periods; finalized periods immutable; interest idempotent; version legacy migration.

**Backend inspection and acceptance evidence:**
- Asset/Transaction models and migrations persist current balances and dates; no accounting period entity or period service found in reviewed backend inventory; FinanceContext historical requirement remains. P3 period closing, prior-year carry, corrections, idempotent interest.

**Additional historical source locators (partial evidence only):** LMF-SRC-011 migrate (L1186).

**Proposed implementation contract (P3):**

Proposed AccountingPeriodService. Input owner/account scope, calendar month, opening observation or prior finalized closing, closing request and expected version. Output OPEN/CLOSED period snapshot, opening/closing exact balances, posting cutoff, coverage and source revision IDs. January carries previous December; any month carries previous period closing if available, otherwise explicit opening evidence or UNKNOWN, not zero. Closing requires reconciled postings and declared completeness policy; unresolved differences block verified closure or require explicitly labelled provisional snapshot (proposed separate state). Closed periods immutable; late correction uses dated adjustment/reversal with original reference, and versioned restatement only through authorized explicit workflow; no silent reopening. Interest posting unique by account/accrual period/rule version; migration dry-run validates historical schema, records source revision and avoids duplicate initialization. Proposed accounting_periods and period_snapshots, unique owner/account/month, transactional lock. Dependencies BR-01, LMF-05/06, LMF-12. Tests: December-January, missing opening, leap month, closed mutation, concurrent close/post, late correction, repeated interest, migration replay.

## BR-03 — P3 — ABSENT

**Source:** docs/BUSINESS_RULES.md; shared/utils/index.ts.

**Canonical requirement (existing source audit):** Normalize weekly 52/12, biweekly 26/12, monthly, quarterly /3, semiannual /6, annual /12, biennial /24; reject unknown frequencies.

**Backend inspection and acceptance evidence:**
- Historical normalizeToMonthly (Next blob 2604370806c8cd23d79a0a9460d8d23499e9f4de) supports seven frequencies, defaults unknown to unchanged. Backend inspected service/contract inventory has monthly-only projection/PAC and yearly vehicle sums, no shared recurrence contract. P3 exact rational monthly equivalents, reject unknown, define rounding; test all seven frequencies and year rollover.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed pure RecurrenceNormalizer plus separate CalendarSchedule contract. Input amount in exact minor units, frequency enum and currency; output rational monthly equivalent and optional annual equivalent, not actual dated payments. Multipliers: weekly 52/12, biweekly 26/12, monthly 1, quarterly 1/3, semiannual 1/6, annual 1/12, biennial 1/24. Multiply before division, aggregate rational values before rounding at currency boundary; proposed half-even rounding subject to common policy. Unknown frequency rejected rather than legacy pass-through; negative values permitted only in explicitly signed adjustment context. Actual recurrence schedule uses anchor date, interval, timezone and explicit month-end policy, not equivalent amount; leap years/53-week calendar do not alter historical planning factors. No persistence for pure calculation; version schedule policy in owning aggregate. Tests synthetic 12000 cents at each frequency (52000,26000,12000,4000,2000,1000,500 monthly respectively), fractional precision, unknown enum, month-end and year rollover, distinction actual cash dates from normalized forecast.

## BR-04 — P2 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/transactions/application/importService.ts.

**Canonical requirement (existing source audit):** Bank profiles, date/value date, decimal separators, signed or debit/credit amounts, categories, duplicates; use proper CSV parser; reject invalid dates and ambiguous amounts; idempotency scoped to account.

**Backend inspection and acceptance evidence:**
- TransactionService::importBatch, TransactionRepository::createMany, ImportTransactionsRequest, TransactionController::import. Owner-scoped asset validation, booking/value date and import references exist; direct per-row create, no explicit batch transaction or dedup in inspected path; CSV profiles not handled here. P2: strict dates, signed normalization, bounded atomic batch, account-scoped replay keys, preserve legitimate identical rows.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P2):**

Contract: StatementImportApplication (proposed), reusing P1 normalized statements and TransactionService only after validation. Input: authenticated owner, owned account, validated document revision, parser profile/version, currency, ordered movement rows, stable request key. Output: import receipt with inserted/reused/review counts and immutable source links. Preconditions: supported profile, strict booking/value dates, exact signed minor units, validated P1 document, bounded rows; reject ambiguous amounts. Invariants: owner/account/currency scope, unique request key plus payload digest; same key/different digest conflict; repeated equal rows within a statement preserve ordinal identity. Across overlapping statements use stable bank reference when trustworthy, otherwise candidate multiplicity and review; never merge solely on amount/date. Atomic posting of ledger, source links and receipt; rollback on failure; lock account or equivalent serialization. Proposed persistence: import_batches, movement_source_links, unique(owner,account,key), unique(document_revision,row_ordinal); API command returns receipt, conflicts 409, invalid 422. Dependencies: P1 validator and review; P3 ledger contract. Tests: identical replay, different payload same key, two equal legitimate rows, overlapping coverage with ambiguous rows, cross-owner, malformed dates, mid-batch failure, concurrent replay. Existing TransactionService::importBatch not accepted as atomic evidence.

## BR-05 — P2 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/transactions/application/transferMatching.ts.

**Canonical requirement (existing source audit):** Opposite directions, distinct owned accounts, default three-day window and one-cent tolerance; unique match; atomically reconcile both legs; exclude from cash flow without double posting. Existing TransactionTransferMatchingService to compare.

**Backend inspection and acceptance evidence:**
- app/Services/Transactions/TransactionTransferMatchingService.php (blob 0ef42f270248860a8287f9fcdeeadf56b89a8cbb), matchForUser/match/findBestInflow: greedy nearest date, exact decimal amount, distinct asset IDs, atomic two-row save but no explicit row lock/recheck in this method. app/Services/FinancialPlanning/StatementReconciliationService.php (blob 20c05d69ffbc70e19a5bf59b89d7b81a1a411c48), reconcile: reciprocal unique candidate, exact signed cents, same currency, caller-supplied owned accounts. Canonical BR-05 requires unique match and one-cent tolerance; both use exact equality. P2: share matching policy, explicitly resolve tolerance/conservation, require owner/currency evidence and atomic persistence with race/replay checks; do not silently select ambiguous candidates. Feature/TransactionTransferMatchingServiceTest.php asserts nearest candidate wins; Unit/StatementReconciliationServiceTest.php asserts ambiguity stays unmatched. Acceptance: multiple candidates remain for review, cross-currency and cross-owner rejected, same-account rejected, exact and one-cent boundary cases explicitly specified, concurrent replay cannot reuse a leg. Tests inspected, not executed.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P2):**

Contract: shared TransferMatchingPolicy and atomic TransferReconciliation command; replace conflicting greedy/reciprocal algorithms behind existing service interfaces. Input: owned movement IDs, signed exact amounts, currency, booking dates, explicit account identity, policy version. Candidates: different owned accounts, opposite signs, same currency, absolute day difference <= configured window (historical default 3), abs(sum signed cents) <= tolerance (historical default 1). Proposed decision: exact reciprocal unique candidates may auto-match; nonzero residual up to tolerance requires review and explicit residual treatment, never silently change ledger values. Ambiguous candidates stay REVIEW_REQUIRED. Output: candidate/reconciled/rejected state, pair ID, residual and evidence. Atomic lock both legs in stable order, recheck versions and unmatched status; unique active assignment per leg; repeated command idempotent. Reversal retains audit. Exclude only confirmed transfer principal from external flow, separately classify residual if approved. Dependencies BR-04, LMF-06; P3 cash-flow classification. Tests: exact, one-cent, two-cent, window boundary, competing candidates, same account/cross-owner/currency, concurrent reuse, reversal. Existing opposing test expectations must be reconciled, not deleted.

## BR-06 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/budget/domain/logic.ts.

**Canonical requirement (existing source audit):** Monthly recurring variable categories and subscriptions; reconcile planned versus actual costs.

**Backend inspection and acceptance evidence:**
- Next budget logic blob 7aa23074a19dac0797e75750e67fce845b46f331 sums normalized categories/subscriptions. CarExpenseRepository yearly sums and ExportDossierService actual categories cover narrow subsets; no generic planned/actual budget contract established. P3 shared recurrence and budget ledger.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed BudgetService. Input owner, versioned plan, period, category IDs, recurring items/subscriptions, amount/currency/frequency, actual classified postings and coverage. Output planned monthly equivalent, observed actual, variance, coverage, category totals; variance = actual expense minus planned expense (positive overrun), ratio null if budget zero. Separate actual dated charges from accrual-style monthly equivalence; deduplicate same subscription/category obligation with stable item identity; refunds reduce expense, transfers/fund allocations not ordinary spending. Missing coverage produces partial actual/unknown final variance. Persist budget_versions, budget_items and period read model, unique stable item ID per version; edits prospective or explicit revision, no historical overwrite. Dependencies BR-03, BR-11, LMF-07/11, LMF-05. Tests annual subscription monthly equivalent, duplicated item, category override, refund, zero plan, incomplete month, mixed currency, effective-date version and owner isolation. CarExpenseService cap reusable for vehicle-specific constraints, not generic budget parity.

## BR-07 — P3 — ABSENT

**Source:** docs/BUSINESS_RULES.md; features/funds/domain/logic.ts.

**Canonical requirement (existing source audit):** Sum allocations; next eligible month; enforce unique fund-period allocation under concurrency.

**Backend inspection and acceptance evidence:**
- Next fund logic blob 78bb4f43b96097a60f2f06de0d3da7b9e2f29aae sums monthly items and computes next eligible period. AssetRepository and TransactionInterface inspected; no fund entity or fund-period allocation contract in backend app/migrations/routes. P3 unique owner/fund/period allocation, explicit calendar, catch-up and concurrency tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed FundScheduleService shared with BR-17 FundAllocationService. Input owner, fund, recurring funding items, start month, effective configuration and allocation ledger. Output required monthly amount, already allocated, next eligible period, due/arrears. Planned amount=sum exact normalized items (BR-03); next eligible period is earliest due unfulfilled month at/after start, subject to explicit catch-up policy; proposed no automatic historical catch-up without approval. Zero target is not an allocation. Enforce unique active allocation per owner/fund/period, repeated command returns existing receipt; corrections version/reverse, not duplicate. No implicit funding account. Persistence fund schedules/version and period allocation unique constraint; concurrency handled by BR-17 transaction. Dependencies BR-03, BR-17, BR-02. Tests start/future month, skipped month, schedule change, replay/concurrent allocation, partial funding review and zero target.

## BR-08 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/garage/domain/logic.ts.

**Canonical requirement (existing source audit):** Annual/monthly vehicle tax, insurance, inspection, maintenance; generate fund items with frequency and essential flag; avoid duplicate cost accounting.

**Backend inspection and acceptance evidence:**
- CarExpenseService::createExpense locks owner, computes yearly budget in decimal/cents and rejects exceedance. Not evidence of recurring tax/insurance/maintenance allocation. P3: verify recurrence and annualized costs, essential flags, no double count; test concurrency and year boundary. CarExpenseTest candidate, not executed.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed VehicleCostPlanService extends existing CarExpenseService without removing yearly cap protection. Input owned vehicle, cost kind tax/insurance/inspection/maintenance/custom, frequency, amount, due date, essential flag, linked fund/item and actual expense evidence. Output dated commitments, monthly/annual equivalent, actual paid, remaining budget. Normalize using BR-03; planned cost and funded reservation are not expense; actual charge counted once by posting/source ID; annual cap uses configured year and currency with explicit rounding, no hardcoded tax/legal due rules. Persist vehicle cost schedule versions and unique vehicle/item/occurrence source link. Owner lock for concurrent cap changes, no double count across vehicle/budget/fund. Dependencies BR-03/06/07/17, BR-11. Tests annual insurance, biennial inspection, essential flag, year transition, duplicate charge, refund/reversal, cap boundary and concurrency; existing car expense tests to inspect, not executed.

## BR-09 — P4 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/assets/domain/logic.ts.

**Canonical requirement (existing source audit):** Simple monthly yield and yearly projection; crypto quantity times price, gain/loss, null percentage for zero basis, unknown price not zero.

**Backend inspection and acceptance evidence:**
- AssetService::getCryptoHoldings, AssetCryptoPriceService::getPrices and PortfolioSnapshotService::summarize. Null price and zero-basis percentage handled; float quantity/cost arithmetic, missing config defaults zero, provider receipt time labelled updated_at; simple yield scope incomplete. P4: explicit precision, unknown quantity/basis, source timestamp and yield convention; test zero and stale.

**Additional historical source locators (partial evidence only):** LMF-SRC-009 catFromName (L1175); LMF-SRC-010 cleanAsset (L1176); LMF-SRC-207 sanitize (L3818); LMF-SRC-208 setPath (L3827); LMF-SRC-209 onBind (L3834).

**Proposed implementation contract (P4):**

Proposed AssetValuationService, consuming DOC-08 and LMF-14, not a second balance ledger. Input owner, owned instrument/account, quantity and cost basis observations, quote and FX revisions, asOf/knownAt, yield convention, currency and precision. Output market value, cost basis, unrealized gain/loss, return percentage, estimated interest and provenance; unknown inputs remain unknown. Value=quantity*price*explicit FX conversion; gain=value-cost basis; return=100*gain/basis only for positive known basis. For simple annual interest estimate use balance*annual decimal rate/12 monthly and balance*rate yearly, labelled simple estimate, not compounded or realized income. Separate cash, custody, receivable and liabilities; do not aggregate currencies without FX. Use decimal arithmetic with instrument-specific scale, round at output boundary; no receipt timestamp substituted for provider time. Persist valuation snapshot/evidence references only, no mutation of ledger balances. Dependencies LMF-06/14, DOC-08, BR-11, LMF-12. Tests fractional quantity, zero basis, missing price/quantity/FX, stale quote, signed liability, tax unknown, owner isolation, historical replay and precision. Existing AssetCryptoPriceService and PortfolioSnapshotService are reusable adapters, subject to gap verification.

## BR-10 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/debt/application/useDebt.ts.

**Canonical requirement (existing source audit):** Initialize remaining debt, record payment and installment count, aggregate active commitments; validate amounts and amortization, idempotent payments.

**Backend inspection and acceptance evidence:**
- FinancialScenarioService::fixedRateMortgage builds amortization, LoanCashFlowBuilder::build consumes signed dated schedule; no verified persistent debt/repayment ledger or installment CRUD. P3 debt lifecycle, atomic idempotent repayments, active commitments; P4 reuse calculation engines.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed DebtLedgerService; reuse FinancialScenarioService and LoanCashFlowBuilder for forecasts, not observed balances. Input owner, debt contract, original principal, explicit opening outstanding, currency, rate convention, installment schedule, payment evidence and allocation to principal/interest/fees. Output remaining principal, paid installments, active commitments and status. Remaining principal=opening principal+drawdowns-principal repayments+explicit capitalized adjustments; interest/fees do not reduce principal unless contract says so. No inferred payment from due date; forecast separate from observed. Reject negative principal, over-allocation, unknown contract/rate or unsupported overpayment; proposed overpayment routed to explicit review/prepayment command. Atomic immutable payment entries, unique external payment reference/idempotency and expected debt version; reverse instead of delete. Proposed debt_contracts, schedule_versions, debt_payment_allocations. Dependencies BR-01/02, P2 source links, LMF-06; P4 amortization engines consume contract. Tests zero-rate, interest-only, partial/prepayment, overpayment, missed installment, replay, reversal, concurrency and owner isolation.

## BR-11 — P3 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/analytics/application/useAnalytics.ts.

**Canonical requirement (existing source audit):** Actual income/expense, category spending, savings rate, net worth, historical snapshots; exclude internal transfers and virtual fund double count; preserve undefined ratios.

**Backend inspection and acceptance evidence:**
- ExportDossierService::buildNetWorthSummary aggregates owner assets, income and expenses, excludes flagged internal transfers, returns null ratio without income; float amounts, rolling window without observed coverage or dated net worth, no debt subtraction. P3 canonical exact analytics with coverage and historical snapshots.

**Additional historical source locators (partial evidence only):** LMF-SRC-016 snap (L1305); LMF-SRC-020 prevSnap (L1334); LMF-SRC-189 histData (L3489); LMF-SRC-190 histChart (L3493); LMF-SRC-223 sumLine (L4144); LMF-SRC-243 parseCSV (L4321); LMF-SRC-248 writeHist (L4370).

**Proposed implementation contract (P3):**

Proposed FinancialAnalyticsService with immutable dated AnalyticsSnapshot. Input owner, account/asset scope, currency, period/asOf, ledger, reconciliation classifications, fund reservations and debt observations. Output income, net expense, savings, ratio, net worth, category totals, coverage and evidence. Savings=actual external income-net ordinary expenses; ratio=100*savings/income when positive verified denominator, otherwise null. Net worth=sum included asset valuations minus liabilities, with receivables only once and virtual fund reservations excluded from additive assets; report available vs reserved liquidity separately. Internal transfers, trades and principal movements distinct from ordinary flows; refunds linked to original category. Missing values and partial coverage explicit; no mixed currency sum without dated FX. Persist versioned snapshot or reproducible evidence cutoff; report consumers reuse same calculation. Dependencies BR-01, LMF-05/06/07/08, DOC-08, BR-10/17. Tests refund, transfer, virtual fund, debt, unknown asset, zero income, FX and historical revision; ExportDossierService must consume canonical results.

## BR-12 — P4 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts.

**Canonical requirement (existing source audit):** Historical trends, scenario month-zero signed costs, monthly cash flow, first target crossing, fund completion and debt payoff. Compare GoalProjectionService; avoid claiming statistical confidence without validated assumptions.

**Backend inspection and acceptance evidence:**
- GoalProjectionService::projectGoal/projectScenario implements signed month-zero costs, monthly cash flow and crossing; direction inferred from starting value; no bounded maximum in inspected service/controller. P4: explicit target direction, upper horizon, historical trend, debt/fund scenarios and exact money; test starting at target with immediate cost and unreachable target.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P4):**

Proposed ScenarioProjectionService using shared LMF-16 projection kernel and existing GoalProjectionService after reconciliation. Input owner, immutable opening valuation, explicit target direction (at least/at most), target amount, bounded horizon, dated signed cash flows, rate convention, recurrence, scenario assumptions and asOf. Output month-zero and subsequent balances, first crossing, optional sustained crossing separately defined, fund completion/debt payoff dates and unreachable state. Apply month-zero adjustments before target check; define monthly ordering explicitly; never infer direction from opening value. Historical trend must report sample period, coverage and method; deterministic scenarios not statistical confidence intervals. Unknown necessary inputs invalidate affected result, no silent zero. Persist scenario version/input digest, not actual postings. Reject invalid rate/horizon/currency; proposed maximum configurable with hard server ceiling. Dependencies BR-18, LMF-16, BR-03/10/11, DOC-08. Tests immediate cost at target, downward target, zero rate, crossing then falling below, unreachable, signed expense, invalid horizon, reproducibility and owner scope.

## BR-13 — P4 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/strategy/domain/logic.ts.

**Canonical requirement (existing source audit):** Standard income, funds, lifestyle, surplus, custom amounts; ordered tasks; monthly and annual progress keyed by actual strategy steps and period.

**Backend inspection and acceptance evidence:**
- StrategyRegistry::evaluate dispatches typed registered financial strategies with duplicate-key rejection; no ordered budget steps or period progress in registry. P4 distinguish analysis strategy from allocation workflow; no automatic execution.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P4):**

Proposed StrategyWorkflowService distinct from StrategyRegistry analysis evaluation. Input owner, versioned strategy definition, ordered stable step IDs, period, amount source (income/funds/lifestyle/surplus/custom), owned resource references, canonical actual and forecast data. Output suggested amounts, step applicability, completion evidence, monthly and annual progress keyed by step/period. Resolve amount source from explicitly scoped snapshots; unknown not zero, negative surplus no automatic allocation. Evaluate ordered dependencies deterministically; distinguish suggested, approved, recorded and externally confirmed states. Checklist completion cannot imply actual trade or transfer. Persist strategy_versions, strategy_steps, strategy_period_progress and evidence links; unique owner/strategy version/step/period, optimistic concurrency and idempotent commands. No arbitrary executable code or automatic order. Dependencies BR-19, LMF-10, BR-11/17, PL-02 risk gate. Tests ordering, missing amount source, version change, annual rollup, duplicate completion, insufficient available balance, owner isolation and reversal. Existing StrategyRegistry remains typed evaluator, not workflow persistence.

## BR-14 — P5 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/strategy/domain/alertLogic.ts.

**Canonical requirement (existing source audit):** Strict above/below thresholds, monthly allocation status, target reached, severity ordering; explicit evaluation year/month.

**Backend inspection and acceptance evidence:**
- PayslipAnomalyService produces threshold anomalies, OpportunityQualificationService blocks insufficient evidence and risk; no verified period-based budget alert producer or severity registry. P5 shared alert workflow.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

AlertRuleEvaluator: input owner, versioned rule, metric observation, operator ABOVE/BELOW, threshold/unit, evaluation period/asOf, severity; output condition TRUE/FALSE/UNKNOWN and evidence. Strict comparisons exclude equality; target reached uses explicit inclusive operator. Missing or stale evidence is UNKNOWN, not resolved. Monthly allocation uses BR-07/17 actual allocation, not checklist alone. Evaluate deterministically, sort by severity then stable ID; persist rule version and evaluation via LMF-17, no duplicate engine. Tests equality, threshold crossing, missing/stale, year boundary, period mismatch, owner isolation, repeat and producer failure.

## BR-15 — P5 — PARTIAL

**Source:** docs/BUSINESS_RULES.md; features/tax/application/useTax.ts.

**Canonical requirement (existing source audit):** Progressive brackets, effective rate, tax deadlines, payment and deductible records; replace blanket credit assumptions with dated jurisdiction rules.

**Backend inspection and acceptance evidence:**
- ReferenceDataService::taxBrackets selects country/year (latest when absent) and maps brackets; no progressive computation, credits or deadlines in inspected service. P5 dated jurisdiction calculation and boundary tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

TaxCalculationService shared with PL-03: input jurisdiction, tax year, income type, taxable base, verified effective rule set, deductions/credits and payment evidence. Output gross tax, permitted adjustments, net liability, effective rate, deadlines and assumptions. Progressive bracket tax=sum(max(0,min(base,upper)-lower)*rate) for contiguous brackets, open top bracket explicit; apply deductions/credits only according to dated eligibility and ordering. Effective rate null for zero denominator; no current-year fallback for historical request, no universal credit assumption. Exact decimals and jurisdiction-specific rounding; unknown rules yield incomplete estimate. Persist calculation and rule version, not tax filing. Tests bracket edges, zero base, missing year, overlapping brackets, ineligible credit, duplicate payment and owner scope.

## BR-16 — P3 — PARTIAL

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/income/application/useIncome.ts.

**Canonical requirement (existing source audit):** Separate competence and payment month; configurable lag and employment validity; actual zero differs from unknown; extra salary schedule only in forecast; monthly receipt state not global. Annual total from 12 explicit periods.

**Backend inspection and acceptance evidence:**
- PayslipService and PayslipAnomalyService provide monthly records/anomalies; no verified separation of competence/payment calendar, multi-employer or forecast schedule. P3 explicit zero versus unknown; P2 reconciliation dependency.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed IncomeScheduleService. Input owner, employment/income contract with validity dates, employer/source, competence month, payment lag, explicit extra-salary schedule, amount/currency and P2 reconciliation status. Output forecast obligations by competence and expected payment month, actual receipts separately, annual 12-period view. Actual zero only from explicit evidence; absence unknown; no global paid flag. Extra salary appears only in forecast until observed; overlapping employments remain separate obligations; annual sums distinguish completeness and basis (competence vs cash). Persist versioned income contracts and unique owner/source/competence/payment-kind obligation; revisions prospective or audited. Dependencies LMF-04/DOC-09, LMF-05/06, LMF-09. Tests December competence paid January, employment boundary, multiple employers, extra pay, partial receipt, unknown vs explicit zero and annual totals.

## BR-17 — P3 — ABSENT

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/funds/application/useFunds.ts.

**Canonical requirement (existing source audit):** Allocation uses explicitly owned source and destination; no implicit first account fallback; fund ledger and asset movement atomic; unique fund-period; deletion preserves accounting history.

**Backend inspection and acceptance evidence:**
- Next useFunds blob 4a7b23900605b36868232b4c396eb7c5d608a39f separately writes transfer, virtual balance and metadata, falls back to first asset, deletes balance on fund removal. Backend generic asset/transaction CRUD does not expose fund allocation transaction. P3 explicit owned accounts, atomic ledger/metadata, preserve history, retry and concurrent allocation tests; do not port fallback.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P3):**

Proposed FundAllocationService command shared with BR-07. Input owner, fund, period, explicit owned source account and destination/reservation account, exact amount, currency, expected version and idempotency key. Output allocation receipt, posting/reservation IDs, remaining available and funded balance. Proposed distinct modes: actual account transfer posts equal opposite legs; virtual reservation changes available/reserved split without creating extra wealth or fictitious cash movement. Reject absent source, same account for real transfer, insufficient eligible available balance, protected reserve breach according to explicit policy, currency mismatch and duplicate period. Atomic fund metadata+ledger/reservation update; stable lock order, unique owner/fund/period active record and request key; reversal retains history, archive fund without deleting accounting. Dependencies BR-01/02/07, DOC-08. Tests both modes, no first-account fallback, race, rollback, reserve, reversal, replay and cross-owner.

## BR-18 — P4 — PARTIAL

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/funds/application/useGoals.ts.

**Canonical requirement (existing source audit):** Suggested starting balance from canonical net worth, explicit scope and as-of date; owner-scoped scenario CRUD and horizon validation.

**Backend inspection and acceptance evidence:**
- FinancialGoalService::currentTrackedBalance/create, GoalScenarioService CRUD, FinancialGoalController and GoalScenarioController owner and parent checks. Sum tracked assets as float, not explicit net worth scope/as-of; query horizon unbounded in inspected path. P4: dated scoped starting balance with evidence, horizon validation, owner tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P4):**

Proposed GoalScenarioApplication extends existing FinancialGoalService/GoalScenarioService and controllers. Input owner, goal, explicit asset/liability inclusion scope, asOf/knownAt, opening snapshot or explicitly labelled manual assumption, target/direction, bounded horizon and scenario version. Output suggested starting balance with evidence, validated scenario and projection reference. Canonical net worth supplied by BR-11/DOC-08; no float sum of all tracked assets or inclusion of protected reserve by default. Manual opening assumption does not overwrite observed balances; missing evidence remains unknown. Validate goal parent ownership and every linked resource; bound dates, rates and horizon at API and domain boundaries. Persist goal/scenario versions, opening snapshot reference and input digest; update with expected version, archive not destructive delete when referenced. Dependencies BR-11/12, LMF-06/16, DOC-08. Tests scoped reserve exclusion, liabilities, foreign goal/asset, stale opening, zero target, excessive horizon, manual assumption and concurrent update.

## BR-19 — P4 — PARTIAL

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/strategy/domain/strategyImport.ts.

**Canonical requirement (existing source audit):** Versioned strategy import/export, validate supported version, bounded JSON, step types and amount sources, fresh IDs, order, no completed state imported; remap owned account/fund identifiers; no automatic execution.

**Backend inspection and acceptance evidence:**
- StrategyRegistry provides keyed evaluation, not versioned import/export, ID remapping or ownership checks. P4 validate bounded import and inert state; test unsupported versions and unknown assets.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P4):**

Proposed StrategyDefinitionImportExportService. Input authenticated owner, bounded JSON document, supported schema version, ordered allowlisted step types and amount sources, explicit mapping of imported resource aliases to owned accounts/funds. Output validation errors or inert draft with fresh internal IDs and preserved order. Reject unsupported schema, unknown keys/types, excessive depth/count/bytes, missing resource mapping, cross-owner references and executable expressions; do not import completion flags, credentials, permissions or execution history. Export portable logical aliases and version, omit private identifiers by default. Validate all before atomic create, unique owner/request key+payload digest, no partial write, no automatic activation or trade. Persist definition revision and import audit; activation separate explicit command and risk evaluation. Dependencies BR-13, PL-02, PL-01 authorization. Tests unsupported version, malicious payload, duplicate logical IDs, unknown account, replay, same key changed payload, ordering, rollback and export/import round trip without completed state.

## BR-20 — P5 — ABSENT

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/sync/application/syncService.ts.

**Canonical requirement (existing source audit):** Authenticated push/pull, durable idempotency, version preconditions, explicit conflicts and retry; truncated base64 is not integrity hash; use canonical SHA-256 if needed.

**Backend inspection and acceptance evidence:**
- Next syncService blob 2db64e090c2b5e795409ab515038ce4ba7f87f4d queues offline pushes, retries, uses truncated base64 checksum, lacks durable server conflict semantics. Backend v1 routes and TransactionCreatedEvent provide no versioned push/pull contract; broadcast is not durable sync. P5 idempotency, version preconditions, explicit conflicts and owner scope.

**Additional historical source locators (partial evidence only):** LMF-SRC-014 loadInitial (L1284); LMF-SRC-017 persist (L1312); LMF-SRC-053 loadImpFolder (L1796); LMF-SRC-132 regLoad (L2774); LMF-SRC-244 loadFolder (L4325); LMF-SRC-247 loadObsFile (L4365).

**Proposed implementation contract (P5):**

SyncApplicationService: authenticated owner/device, bounded batch of typed commands with operation ID, expected aggregate version and canonical payload digest; pull via opaque owner-bound cursor. Output per-operation applied/replayed/conflict/rejected, authoritative version, next cursor and change events. Unique owner/device/operation key; changed digest conflicts; atomic command+idempotency record+outbox; serialize aggregate mutations; never silently last-write-wins financial records. Tombstones preserve deletion history; cursor expiry requires explicit scoped resnapshot. Retry transient errors only; conflict requires user or defined merge policy. No stored bearer headers; reauthorize each command. Dependencies MOB-01/05/06/08, BR-01, LMF-06. Tests duplicate, stale revision, out-of-order, changed payload, cross-owner cursor, partial batch, rollback, concurrent replay and offline deletion.

## BR-21 — P5 — ABSENT

**Source:** docs/backend/SOURCE_REVIEW_INCREMENT.md; features/subscription/application/subscriptionService.ts.

**Canonical requirement (existing source audit):** Server-side entitlement checks by owner, active state and expiry; revoke stale cache on logout/error; subscription/cancel via verified provider events; default deny premium.

**Backend inspection and acceptance evidence:**
- Next subscriptionService blob 81893e8a90b9c1a745376def8c2fb4183c627531 fetches status and caches tier; error/logout returns free without clearing cache and active check ignores expiry. Backend auth routes, policies, User and migration inventory lack subscription/entitlement contract. P5 authoritative owner-scoped expiry/revocation, verified provider events and fail-closed tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

EntitlementService: input authenticated owner, requested feature, server time and verified subscription/provider event; output allowed/denied with reason, expiry and policy version. Default deny premium if missing, expired, revoked or unverifiable; distinguish provider unavailable from confirmed cancellation. Verify webhook signature and event identity, process idempotently and handle out-of-order events using provider sequence or authoritative refresh. Persist subscription versions, unique provider event ID and entitlement projection; no client-supplied tier grants. Cancellation effective date explicit; invalidate cached permission on changes/logout. Dependencies MOB-05, PL-01. Tests expiry boundary, forged/replayed event, delayed cancellation, provider failure, cross-owner and stale cache.

## DOC-01 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.lines, BP.pages.

**Canonical requirement (existing source audit):** Extract positioned text, group by vertical tolerance, sort by horizontal position; preserve page boundaries.

**Backend inspection and acceptance evidence:**
- SmalotPdfExtractor::extract returns page text with size/page/text caps, no coordinates; P1 positioned extraction and isolated bounded execution.

**Additional historical source locators (partial evidence only):** LMF-SRC-036 lines (L1476); LMF-SRC-042 pages (L1594).

**Proposed implementation contract (P1):**

Reuse Poppler positioned extraction and bounded local OCR (P1.05/11), not legacy plain-text extractor as primary. Input bounded PDF/image bytes and processing limits; output page-indexed text/words with coordinates, units, page dimensions, extraction method and warnings. Native PDF points and OCR pixels remain distinct; transform only with explicit geometry. Group by configured vertical tolerance, sort horizontal order, preserve source offsets/pages and ambiguous columns; do not silently concatenate unrelated rows. Reject protected/malformed/oversized inputs safely; fixed subprocess arguments, timeout/resource limits, no network fetch or raw logs; resource limits are not full sandbox. OCR confidence and uncertain page evidence require review. Tests multi-page geometry, wrapped text, empty/mixed pages, protected PDF, timeout/resource rejection, coordinate units and OCR confidence. P1 register reports positioned extraction and Linux prlimit implemented, full isolation/native layout validation pending.

## DOC-02 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.parse.

**Canonical requirement (existing source audit):** Identify opening/closing balances and printed debit/credit totals; detect columns from totals, join wrapped descriptions, preserve booking/value dates; signed cents; validate exact totals and closing balance before accepting.

**Backend inspection and acceptance evidence:**
- StatementValidator::validate supports exact closing, debit/credit totals if supplied, date and provenance; no verified BancoPosta extraction, mandatory printed total presence depends on parser contract. P1 adapter and review.

**Additional historical source locators (partial evidence only):** LMF-SRC-038 parse (L1499).

**Proposed implementation contract (P1):**

BancoPosta adapter contract under P1.08. Input positioned pages and verified issuer/profile; output LMF-02 normalized statement with account/period/currency evidence, opening/closing, printed debit/credit totals, row references and booking/value dates. Detect columns from supported layout and headers, join wrapped descriptions only within unambiguous row context, preserve page boundaries and legitimate repeats. Mandatory totals and exact balance equation independently validated; missing/ambiguous columns or incomplete rows fail closed to review. Intermediate delimited adapter already documented, native positioned PDF support not certified. Version parser profiles; no hardcoded personal identifiers. Tests synthetic representative native layout, wrapped rows across pages, negative opening, year boundary, malformed amount, false totals, repeated legitimate rows and unknown layout. Dependency DOC-01, LMF-02, DOC-05; no posting.

## DOC-03 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; TR.isTR, TR.parse.

**Canonical requirement (existing source audit):** Detect institution and statement sections; extract period and cash summary, locate credit/debit/balance columns per page; parse split dates and descriptions, validate each running balance and aggregate totals; reject incomplete rows.

**Backend inspection and acceptance evidence:**
- StatementValidator checks supplied running balances and aggregate totals; does not extract Trade Republic columns or require a running balance for each row. P1 adapter must establish institution-specific completeness and fail closed.

**Additional historical source locators (partial evidence only):** LMF-SRC-045 parse (L1629).

**Proposed implementation contract (P1):**

Trade Republic adapter contract under P1.09. Input positioned pages, issuer evidence and supported statement section; output normalized cash statement plus separately typed custody/MMF evidence where supported. Extract period, currency, opening/closing, credit/debit/running balance columns per page, split dates and descriptions. Require exact running balance per supported cash layout and declared aggregate totals when mandated; reject missing/ambiguous required rows. Cash movements must not be conflated with securities holdings or MMF assets. Existing delimited cash adapter and fractional metadata are foundations; native layouts/custody/MMF coverage remain open. Tests multi-page column changes, split dates, incorrect intermediate balance despite correct close, fractional trades, cash/custody distinction, unknown sections and repeated rows. Dependencies DOC-01/04/05, LMF-02.

## DOC-04 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; TR.trade, TR.cat.

**Canonical requirement (existing source audit):** Extract instrument identifier and signed decimal quantity, distinguish trades, savings plans, interest, dividends, refunds, taxes and card payments; cash/custody/MMF summaries separate.

**Backend inspection and acceptance evidence:**
- StatementMovement DTO exposes kind, instrumentId, quantity string and reference; StatementValidator checks currency/amount/dates, not trade quantity semantics. No institution trade parser verified. P1 distinguish cash/custody and trade categories.

**Additional historical source locators (partial evidence only):** LMF-SRC-043 cat (L1609); LMF-SRC-044 trade (L1623); LMF-SRC-048 movTrade (L1751); LMF-SRC-058 trHoldings (L1872).

**Proposed implementation contract (P1):**

Typed StatementMovement trade semantics under P1.09 and future valuation interface. Input normalized source row, explicit movement kind, instrument ID, signed exact quantity, currency, signed cash amount and evidence. Output typed trade/contribution/interest/dividend/refund/tax/card/unknown classification with provenance; validate instrument identifier and quantity scale, separate cash effect from security quantity, fees and tax when evidenced. Missing quantity or instrument remains unknown/review; no inference of holdings from incomplete transaction history. Preserve fractional quantities as decimal strings, no float rounding; custody/MMF separate from ordinary cash and no double-count. P1 DTO/delimited adapter support partial metadata; P2/P3 classification and P4 valuation consume reviewed evidence. Tests buy/sell signs, fractional quantity, zero/missing, invalid ID, dividends/fees, custody/MMF, unsupported kind and repeated rows.

## DOC-05 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.clean, BP.hash, mergeStmts, importBP, importTR.

**Canonical requirement (existing source audit):** Owner/account scoped document digest, stable bank reference when available, preserve duplicate identical legitimate rows, reconcile overlapping statement periods; changed statements require review. Redact logs, not canonical evidence; no weak hash or personal name rules.

**Backend inspection and acceptance evidence:**
- DocumentIngestionService owner+content digest and registry exist; TransactionService batch lacks explicit account-scoped movement replay protection. P1/P2 interface: statement lineage, overlap reconciliation and stable reference without collapsing legitimate repeated rows.

**Additional historical source locators (partial evidence only):** LMF-SRC-037 clean (L1483); LMF-SRC-039 hash (L1544); LMF-SRC-049 cleanImp (L1755); LMF-SRC-051 persistImp (L1784); LMF-SRC-052 saveImpFolder (L1789); LMF-SRC-053 loadImpFolder (L1796); LMF-SRC-054 mergeStmts (L1806); LMF-SRC-097 importBP (L2216); LMF-SRC-098 importTR (L2233); LMF-SRC-134 regMark (L2781).

**Proposed implementation contract (P1):**

Document identity and movement lineage contract shared with LMF-01 and BR-04. Input owner, content digest, document revision, validated account/statement scope, row ordinal and stable bank reference when available. Output intake replay or new immutable revision plus candidate source links; owner+SHA-256 document identity, unique revision/row identity, account-scoped movement reconciliation in P2. Never collapse equal legitimate rows solely by date/amount/description; changed content requires review and explicit supersession link when established. Overlap matching is P2 responsibility; preserve evidence from multiple statements and never delete supported movement merely on document removal. Encrypted canonical evidence, redacted logs, audit and atomic constraints. P1.04 register reports concurrent PostgreSQL dedup and revision replay certified; cross-statement movement dedup remains P2. Tests same bytes concurrent upload, different owners, changed content, same-day identical rows, overlapping statements, deletion with other evidence and stale review.

## DOC-06 — P3 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.categorize, BP.plans.

**Canonical requirement (existing source audit):** Rule-based categories with configurable precedence; transfer candidates need ownership evidence; recurring installment grouping by provider, amount and interval; ambiguous group review; unknown remaining balance not zero.

**Backend inspection and acceptance evidence:**
- Transaction model and requests accept category ID; transfer matcher exists. No verified category precedence or installment grouping; P3 extend transaction categorization with stable recurring plan and unknown balances.

**Additional historical source locators (partial evidence only):** LMF-SRC-040 categorize (L1569); LMF-SRC-041 plans (L1576).

**Proposed implementation contract (P3):**

Proposed ClassificationPolicy and InstallmentDetectionService shared with LMF-07/11. Input normalized movement, bank reference, normalized merchant/provider, explicit owned-account evidence, category rules/version, amount/date tolerances and observation coverage. Output classification with source/rule/confidence, candidate installment group and review status. Deterministic rules configurable and versioned; transfer classification requires BR-05 ownership evidence; recurring installment grouping by provider, amount and interval with unique supporting occurrences; multiple plausible groups remain review, never fabricate remaining balance or count. Human decisions preserved, AI only accepted suggestion. Persist classifications/revisions and installment source links with unique movement membership where applicable. Dependencies P1 normalized data, BR-05, LMF-07/11. Tests repeated legitimate payments, ambiguous installments, refund, unknown provider, cross-account transfer candidate and changed rule version.

## DOC-07 — P1 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; importBusta, renderPdfImages, validateBusta, docPeriod.

**Canonical requirement (existing source audit):** Text or bounded OCR, distinguish CU, regular and additional payroll, strict competence and employer, extract gross/net/deductions/rounding, contributions, withholding, leave and hours; unknown values nullable; review before confirmation.

**Backend inspection and acceptance evidence:**
- Same evidence as LMF-03; AI extraction invents missing zero/current month, extra fields allowlist does not preserve structured leave/TFR, no confirmation before persistence. P1 correction; test unknown versus zero, extra salary, strict calendar and multiple employers.

**Additional historical source locators (partial evidence only):** LMF-SRC-050 cleanBusta (L1771); LMF-SRC-082 docPeriod (L2107); LMF-SRC-083 periodBlock (L2119); LMF-SRC-099 renderPdfImages (L2257); LMF-SRC-100 validateBusta (L2267); LMF-SRC-101 importBusta (L2281); LMF-SRC-115 bustaFromForm (L2491); LMF-SRC-154 bustaReview (L3060).

**Proposed implementation contract (P1):**

Payroll extraction/review contract shared with LMF-03; P1.10/11/12/13. Input document revision, local text/positioned/OCR evidence, employer and explicit competence/payment-kind or annual certificate year. Output typed nullable draft with observed and computed amounts distinguished, gross/net/deductions/contributions/withholding, leave/hours and cumulative metrics where supported, provenance and validation warnings. CU is distinct annual document, not monthly payslip. Reject contradictory dates, unknown required fields and unsupported layouts from confirmation; no fabricated net/month, no automatic posting. OCR confidence and typed corrections require review and revision CAS; legacy AI direct persistence must be reconciled by P1 owner without undocumented API break. Medical certificate extension remains separate, administrative absence dates only, no clinical extraction or payroll adjustment. Tests regular/extra/CU distinction, missing and explicit zero, arithmetic discrepancy, conflicting employer/period, OCR uncertain, stale revision, consent and no posting. Existing labelled parsers and review API are partial foundations; native layouts and full acceptance remain in P1 register.

## DOC-08 — P2 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; reg, incObs, reliab.

**Canonical requirement (existing source audit):** Derive valuation from statement balances and linked observations; quantity x quote uses older effective date; select by explicit policy, track source, freshness, discrepancies, pins and supersession; distinguish absent from zero. Keep contractual due, payslip net and actual receipt separate.

**Backend inspection and acceptance evidence:**
- PortfolioSnapshotService::summarize and FinancialScenarioService::snapshot aggregate supplied values; no observation version selection, freshness or source pinning in these methods. P2 observation registry, explicit effective date and ingestion time, discrepancy review.

**Additional historical source locators (partial evidence only):** LMF-SRC-060 reg (L1882); LMF-SRC-063 incObs (L1938); LMF-SRC-071 regSnap (L1993).

**Proposed implementation contract (P2):**

Contract: EvidenceValuationService using LMF-06 registry. Input: selected cash balance observation or quantity and compatible quote, currency/FX observation if conversion required, explicit valuation scope and asOf/knownAt. Output: exact decimal amount or UNKNOWN, currency, effective date=min(component effective dates), source revision IDs, freshness and discrepancy. Cash balance plus subsequent movements only with complete non-overlapping coverage and same account/currency; no double counting balance snapshots. Quantity*price using configured instrument precision, conversion explicit, round once at output minor-unit boundary (rounding convention proposed half-even, subject to accounting policy confirmation). Reliability coverage by absolute known exposure per tier / total absolute known exposure; zero denominator null, unknown exposure reported separately; never claim whole portfolio coverage from known subset. Preserve contractual due, payroll net and actual receipt as separate metrics. Dependencies LMF-06, LMF-05, BR-04; P4 quote adapter. Tests: zero quantity vs unknown, missing FX, stale quote, signed liabilities, conflicting sources, zero denominator, incomplete movements, historical as-of. PortfolioSnapshotService reusable aggregation only after evidence contract.

## DOC-09 — P2 — PARTIAL

**Source:** docs/backend/DOCUMENT_SOURCE_AUDIT.md; payMatch, reconRow, reconAll.

**Canonical requirement (existing source audit):** Unique explicit competence then unique amount/window; no cross-employer or reused payment; preserve manual decisions; distinguish ambiguity, mismatch, missing evidence and overdue with confirmed coverage.

**Backend inspection and acceptance evidence:**
- PayslipInterface and repository only provide create/list/settings, StatementReconciliationService matches opposite owned-account movements, not salary competence. No salary reconciliation contract/model/API in pinned inventory. P2 explicit competence first, reciprocal uniqueness, split payments, employer scope, no reused payment, manual decisions.

**Additional historical source locators (partial evidence only):** LMF-SRC-085 payMatch (L2131); LMF-SRC-086 reconRow (L2145); LMF-SRC-087 reconAll (L2162); LMF-SRC-116 recDetail (L2503); LMF-SRC-117 recBox (L2521).

**Proposed implementation contract (P2):**

Contract: same SalaryReconciliationService as LMF-04; this ID owns document-to-bank evidence and lifecycle, not another matching engine. Input confirmed document revision and obligation key (owner/employer/competence/payment kind), bank candidate allocations and coverage. Output states proposed: MATCHED, PARTIAL, MISMATCH, AMBIGUOUS, UNKNOWN_COVERAGE, NOT_DUE, OVERDUE; use explicit due date and evaluated asOf. Exact allocated minor units vs confirmed net, configurable tolerance only with recorded residual; no cross-currency comparison without explicit policy. OVERDUE only after due date with required coverage and no sufficient eligible receipt; incomplete coverage UNKNOWN_COVERAGE; explicit contradiction MISMATCH retained. Persist reconciliation revision, allocation links and manual decisions; correction/reversal opens new revision, preserves old evidence. Atomic allocation capacity and version checks. Tests: due boundary, no coverage vs covered missing, amount mismatch, ambiguous, multiple employers, extra pay, partial/split receipt, duplicate import, corrected document and concurrent allocation. Dependencies LMF-04/05/06 and BR-04; P3 calendar consumes status, does not recreate matching.

## LMF-01 — P1 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; docKind, docDetect, docImport, docStatus, regMark.

**Canonical requirement (existing source audit):** Single ingestion entry; type from trusted content/metadata; content hash scoped to owner; version/reimport changed files; review unknown types; no path-only dedup.

**Backend inspection and acceptance evidence:**
- DocumentIngestionService::ingest verifies size and content MIME, owner+SHA256 createOrFirst; DocumentLifecycleService::transition uses owner CAS and atomic events; parser registry selects unique supported version. Changed-file lineage, review and API integration remain P1; see P1_PROGRESS.

**Additional historical source locators (partial evidence only):** LMF-SRC-091 addScript (L2189); LMF-SRC-092 pdfLib (L2190); LMF-SRC-093 openPdf (L2200); LMF-SRC-094 b64bytes (L2201); LMF-SRC-095 deskBytes (L2202); LMF-SRC-127 docKind (L2737); LMF-SRC-128 docStatus (L2741); LMF-SRC-129 docDetect (L2750); LMF-SRC-130 docImport (L2758); LMF-SRC-131 regLoadLocal (L2772); LMF-SRC-132 regLoad (L2774); LMF-SRC-133 regSave (L2775); LMF-SRC-134 regMark (L2781); LMF-SRC-135 scanDocs (L2782); LMF-SRC-153 scanBox (L3043); LMF-SRC-155 importBox (L3079); LMF-SRC-156 archiveBox (L3087).

**Proposed implementation contract (P1):**

Reuse DocumentIngestionService, DocumentLifecycleService, detector, registry and review API under P1.01–04/06/12/14. Input authenticated owner, bounded original bytes, optional type hint and request correlation. Output owner-scoped document ID, digest, classification evidence, processing state and extraction revision. Content MIME and type evidence are authoritative over filenames; unknown/competing types require review; manual classification cannot bypass parser support. Preserve encrypted originals, immutable revisions and audited state transitions; owner+SHA-256 unique intake, same bytes replay returns existing document without resetting review. Changed bytes separate document with explicit lineage when established. Processing never posts financial movements. Bound inputs and pagination, sanitize errors, use CAS for late results and recovery. Tests same-owner concurrent replay, cross-owner, misleading filename, unknown/ambiguous type, unsupported format, stale processing result and unauthorized access. P1 register reports intake/registry/detection/dedup completed; remaining acceptance is tracked there, not reopened by this specification.

## LMF-02 — P1 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; BP.parse, TR.parse, pages, lines, mergeStmts.

**Canonical requirement (existing source audit):** Separate adapters; accounting/value dates, signed movements, opening/closing balances and printed debit/credit totals; exact reconciliation before posting; overlaps dedup without deleting legitimate repeats.

**Backend inspection and acceptance evidence:**
- StatementValidator::validate checks exact minor-unit totals, opening/closing and supplied running balances, strict dates and row provenance. SmalotPdfExtractor preserves page text only; institution adapters and overlapping import not verified. P1 acceptance: malformed columns, missing mandatory printed totals, legitimate duplicates.

**Additional historical source locators (partial evidence only):** LMF-SRC-001 parseIt (L985).

**Proposed implementation contract (P1):**

Use P1 normalized statement contract and StatementValidator with institution-specific adapters. Input accepted extraction revision, institution/account evidence, statement period, currency, ordered source rows, opening/closing and required printed totals. Output normalized statement or typed incomplete/invalid/review result. Exact signed minor units: closing=opening+sum movements; credits=sum positive, debits=sum absolute negative; compare declared totals independently, validate each supplied running balance and require fields mandated by adapter. Preserve booking/value dates, page/row provenance and repeated legitimate rows; explicit normalization for reverse chronology. No posting on extraction or validation failure; hand validated revision to BR-04/P2 only through approved integration. P1.07 has exact validator; P1.08/09 intermediate delimited adapters do not prove native PDF compatibility. Tests missing opening, false totals with correct closing, wrong intermediate balance, invalid dates, bounds overflow, repeated rows, unsupported layouts and multi-page provenance.

## LMF-03 — P1 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; importBusta, renderPdfImages, validateBusta, docPeriod, confirmBusta.

**Canonical requirement (existing source audit):** Text and bounded OCR/image fallback; employer + competence + payment kind incl extra salary; gross, deductions, adjustments, net, hours, leave, cumulative fields; review unconfirmed extraction; no real records in tests.

**Backend inspection and acceptance evidence:**
- PayslipExtractionService::extractAndStore instructs AI to substitute unknown required amounts with zero, defaults invalid/absent competence to current month via resolveMonth, casts to float and persists immediately. P1: nullable unknowns, strict competence, evidence review, no posting before confirmation.

**Additional historical source locators (partial evidence only):** LMF-SRC-050 cleanBusta (L1771); LMF-SRC-090 confirmBusta (L2181); LMF-SRC-115 bustaFromForm (L2491); LMF-SRC-154 bustaReview (L3060).

**Proposed implementation contract (P1):**

Use P1.10 local labelled payroll parser and P1.12 immutable extraction review; input owner, document revision, bounded local text/OCR evidence, explicit employer, competence and payment kind. Output nullable typed payroll draft, gross/net/deductions/contributions/withholding/hours/leave/cumulative fields where supported, page evidence and warnings. Separate observed net from computed net; unknown never zero/current month; regular/additional pay and annual certificates separate. Review checks calendar, contradictory period, identity and arithmetic; typed corrections create new revision and revalidate, stale confirmation rejected. Confirmation is document evidence, not bank receipt or ledger posting; P2 handles matching. External processing only with explicit authorization if separately supported. Legacy direct-persistence AI route remains a documented integration gap. Tests zero vs missing, extra salary, multiple employers, conflicting period, gross/net discrepancy, OCR uncertainty, stale correction and owner isolation. P1 register owns actual implementation and acceptance.

## LMF-04 — P2 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; explicitComp, compFromDesc, payMatch, reconRow, reconAll.

**Canonical requirement (existing source audit):** Explicit competence first, then unique amount/date candidate in configurable window; ambiguous requires human review; no reuse across periods; support split payments and multiple employers; compare confirmed slip, bank credit and contractual expectation.

**Backend inspection and acceptance evidence:**
- Same gap as DOC-09; reuse one salary matching service. P2 test multiple employers, extra salary, ambiguous amount/window, missing coverage and corrections.

**Additional historical source locators (partial evidence only):** LMF-SRC-063 incObs (L1938); LMF-SRC-074 compFromDesc (L2019); LMF-SRC-075 stipList (L2025); LMF-SRC-084 explicitComp (L2128); LMF-SRC-116 recDetail (L2503); LMF-SRC-117 recBox (L2521).

**Proposed implementation contract (P2):**

Contract: shared SalaryReconciliationService with DOC-09; one implementation, two traceability IDs. Input: confirmed payslip revision, employer identity, competence, payment kind, expected net, owned bank movements, coverage and matching policy. Output: proposed links and allocated amounts, evidence, status, residual. Priority explicit reliable competence and employer, then unique eligible amount/date combination; inferred competence is candidate only. Support split receipts by explicit allocations, never allocate beyond movement capacity or reuse funds across obligations. Proposed automatic split matching only when unique combination within bounded search, otherwise review. Compare contractual expectation separately from payslip net and receipt. Preserve manual decisions with version precondition and audit. Dependencies P1 confirmed payroll, BR-04, LMF-05/06. Tests: regular/extra payment same month, two employers, equal competing credits, split receipts, reversed credit, corrected slip, missing coverage, stale review, cross-owner. No invented due date or net.

## LMF-05 — P2 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; fullMonths, bpGaps, docCoverage, periodBlock.

**Canonical requirement (existing source audit):** Distinguish uncovered period from missing payment; union intervals without gaps; configurable statement cadence; no inference of zero from missing data.

**Backend inspection and acceptance evidence:**
- NormalizedStatement exposes period bounds and StatementValidator checks booking dates within bounds; no persisted coverage interval union or coverage-aware missing receipt status in inspected contracts. P2 union inclusive intervals, gaps and unknown vs zero.

**Additional historical source locators (partial evidence only):** LMF-SRC-056 fullMonths (L1829); LMF-SRC-078 dataEnd (L2063); LMF-SRC-083 periodBlock (L2119); LMF-SRC-088 invciv (L2168); LMF-SRC-089 bpGaps (L2174); LMF-SRC-104 docCoverage (L2373); LMF-SRC-105 covBox (L2375).

**Proposed implementation contract (P2):**

Contract: CoverageService computes inclusive date interval union per owner/account/document class and confirmed revision as-of. Input: requested date interval and required accounts, accepted statement coverage intervals, revision status. Sort by start, merge if next.start <= current.end + one calendar day, clip to requested interval; gaps are complement. Output per-account covered intervals, gaps, FULL/PARTIAL/NONE, source revision IDs; overall FULL only if all required accounts fully covered. Complete month = every calendar day covered; current partial month not complete unless entire requested month verified. Coverage is not proof of payment absence if required account set unknown or import incomplete. No inference zero from missing. Proposed persisted source coverage links, computed projections; timezone/calendar explicit, no timestamps as date substitutes. Dependencies P1 validated statements and BR-04 source links. Tests: adjacent, overlap, one-day gap, leap February, year boundary, revoked revision, unknown required accounts, cross-owner. NormalizedStatement period bounds alone insufficient.

## LMF-06 — P2 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; cleanObs, reg, reliab, addObservation, confirmValue, useVerified, linkSource.

**Canonical requirement (existing source audit):** Version observations by entity, source, effective date and ingestion time; confidence, verification, freshness, discrepancy acknowledgement; preserve audit trail; derive current values reproducibly.

**Backend inspection and acceptance evidence:**
- Same evidence as DOC-08; no verified versioned observations in inspected valuation services. P2 shared registry and reproducible as-of queries.

**Additional historical source locators (partial evidence only):** LMF-SRC-005 cleanObs (L1126); LMF-SRC-010 cleanAsset (L1176); LMF-SRC-011 migrate (L1186); LMF-SRC-012 defLink (L1235); LMF-SRC-013 toV10 (L1243); LMF-SRC-014 loadInitial (L1284); LMF-SRC-017 persist (L1312); LMF-SRC-046 srcDesc (L1713); LMF-SRC-047 fc (L1731); LMF-SRC-051 persistImp (L1784); LMF-SRC-060 reg (L1882); LMF-SRC-061 qtyOf (L1933); LMF-SRC-062 bindAssets (L1935); LMF-SRC-063 incObs (L1938); LMF-SRC-064 reliab (L1958); LMF-SRC-065 regTodo (L1965); LMF-SRC-066 addObservation (L1975); LMF-SRC-067 confirmValue (L1984); LMF-SRC-068 useVerified (L1985); LMF-SRC-069 linkSource (L1986); LMF-SRC-070 openSourceDetail (L1989); LMF-SRC-071 regSnap (L1993); LMF-SRC-072 chgBegin (L2001); LMF-SRC-073 chgEnd (L2002); LMF-SRC-160 chgLink (L3138); LMF-SRC-217 relBar (L4075); LMF-SRC-218 relBox (L4080); LMF-SRC-219 chgBox (L4086); LMF-SRC-220 obsTable (L4098); LMF-SRC-221 updForm (L4104); LMF-SRC-222 voceDetail (L4113); LMF-SRC-224 vFonti (L4145); LMF-SRC-225 lvLegend (L4184); LMF-SRC-226 voceEdit (L4186); LMF-SRC-227 fonteSubmit (L4210); LMF-SRC-246 writeObsFile (L4353); LMF-SRC-247 loadObsFile (L4365).

**Proposed implementation contract (P2):**

Contract: ObservationRegistry with immutable revisions and deterministic selection; shared with DOC-08. Input: owner, entity, metric, typed value/unit/currency, source revision ID, effective date, ingestion timestamp, verification status, confidence (nullable), actor and policy version. Output: selected observation or UNKNOWN, candidates, freshness, discrepancy and explanation. Query effective<=asOf and ingested<=knownAt; no future leakage; filter invalid/superseded records using as-of revision history. Proposed precedence: explicit valid reviewed pin, verified evidence, confirmed manual, estimate; within tier use effective date then ingestion time then stable ID. Pin expires on qualifying new evidence per policy; unresolved disagreement surfaced even when selected. Freshness uses effective date, not ingestion; thresholds configurable by metric. Acknowledgement binds exact conflicting revision pair and actor, new revision reopens conflict. Append corrections, never overwrite. Proposed tables observations, observation_revisions, source_links, selection_pins, discrepancy_acknowledgements; owner-scoped constraints and optimistic version checks. Tests: historical replay, unknown vs zero, stale high-tier vs fresh lower-tier (policy explicit), ties, changed revision, pin expiry, concurrent confirmation, cross-owner. Selection precedence is proposed, not fully certified historical formula.

## LMF-07 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; movs, monthStats, merchant, aiCategorize.

**Canonical requirement (existing source audit):** Manual override > accepted AI > deterministic rules; exclude internal transfers and trades from ordinary cash flow, refunds reduce expenses; actual vs expected distinct.

**Backend inspection and acceptance evidence:**
- StatementReconciliationService::reconcile excludes matched internal transfers and declared special movements from external totals; ambiguous unmatched rows are classified by sign, refund/category precedence not implemented in this method. Existing unit tests cover transfers and third-party loan exclusion; inspect remaining transaction/category services before concluding full gap. P3: accepted categorization precedence, refund handling, explicit actual/expected and ambiguity evidence. Test nominal, refund, ambiguous, trade and missing evidence cases.

**Additional historical source locators (partial evidence only):** LMF-SRC-049 cleanImp (L1755); LMF-SRC-055 movs (L1815); LMF-SRC-057 monthStats (L1841); LMF-SRC-102 aiCategorize (L2304); LMF-SRC-106 c1Box (L2383); LMF-SRC-107 merchant (L2410); LMF-SRC-111 mvBox (L2449); LMF-SRC-112 mvListHtml (L2462); LMF-SRC-212 bindEvents (L3868).

**Proposed implementation contract (P3):**

Proposed CashFlowClassificationService. Input owner movement ID, signed exact amount, type/category, source links, human overrides, AI draft and policy version. Output accepted category, provenance, ordinary income/expense vs transfer/trade/principal/refund/unclassified type. Precedence explicit manual decision > accepted AI > deterministic rule; pending AI never overrides accepted state, bulk accept requires version check. Refund reduces linked expense (or review if unlinked); confirmed internal transfer excluded; ambiguous transfer surfaced separately rather than silently treated as known ordinary flow. Actual and forecast stored/read separately. Atomic immutable classification revision with actor, reason and expected version; recalculate affected open-period read models. Dependencies BR-05, DOC-06, BR-01, LMF-06. Tests manual vs AI, stale bulk accept, partial refund, trade, loan principal, unmatched candidate, replay, correction and owner isolation.

## LMF-08 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; measuredSaving, monthStats.

**Canonical requirement (existing source audit):** Average complete observed months, configurable sample and horizon; fallback only explicitly labeled estimate; savings ratio null without income.

**Backend inspection and acceptance evidence:**
- WealthProjectionService::project accepts supplied monthly savings; does not measure observed complete months. P3: coverage-aware observed average, explicit estimate fallback, undefined ratio without income; test partial month and missing income. Other analytics paths not exhausted.

**Additional historical source locators (partial evidence only):** LMF-SRC-057 monthStats (L1841); LMF-SRC-081 measuredSaving (L2084); LMF-SRC-103 vCash (L2329); LMF-SRC-110 c6Box (L2441); LMF-SRC-114 rateChart (L2480).

**Proposed implementation contract (P3):**

Proposed SavingsMeasurementService. Input owner, required accounts, explicit sample window/max complete months, accepted monthly actual analytics and coverage. Output measured monthly saving, weighted ratio, sample month IDs/count, coverage, optional separately labelled estimate. Use only fully covered eligible months: sum monthly savings / count; weighted ratio=100*sum savings/sum positive-period aggregate income when aggregate income positive, otherwise null. No complete months => measured unknown, not zero; optional user-provided estimate separately identified. Preserve negative savings; no silent clamping to zero or hardcoded fallback. Round once at output, retain sample and evidence revisions. Dependencies BR-11, LMF-05/07. Tests partial month exclusion, no sample, explicit zero, negative savings, unequal incomes (weighted not mean ratios), zero denominator, changed evidence and sample cutoff.

## LMF-09 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; salary, salaryLate, incomeCal, payday.

**Canonical requirement (existing source audit):** Expected vs paid, cumulative differences, observed payment-day average; configurable deadlines, exceptional payments and recurring income; late only when due and evidence supports it.

**Backend inspection and acceptance evidence:**
- PayslipAnomalyService::detect analyzes historical net deviations and target shortfall; no verified contractual due date, actual receipt or coverage-aware late status here. P3 income calendar depends on P2 salary reconciliation.

**Additional historical source locators (partial evidence only):** LMF-SRC-075 stipList (L2025); LMF-SRC-076 salary (L2037); LMF-SRC-077 salaryLate (L2057); LMF-SRC-079 incomeCal (L2064); LMF-SRC-088 invciv (L2168); LMF-SRC-113 salChart (L2473); LMF-SRC-126 payday (L2662).

**Proposed implementation contract (P3):**

Proposed IncomeCalendarService consumes BR-16 obligations and P2 SalaryReconciliationService, not a second matcher. Input owner, period, due dates/configured calendar, expected amounts, actual allocated receipts, coverage, asOf and checklist definitions. Output expected/received/residual, payment dates, status, cumulative gap and observed payment-day statistic. Gap=expected minus confirmed allocated amount only when both known; preserve partial receipt and exceptional payment kind. Late only after due date and confirmed coverage; otherwise unknown/not due; average payment day from observed sample with explicit definition (proposed day-of-month within comparable payment periods), sample count and no fallback. Checklist per owner/period/step, applicable vs done, never implies transfer executed; idempotent change. Dependencies BR-16, LMF-04/05, DOC-09, LMF-10. Tests due boundary, multiple/split receipts, missed covered vs uncovered, exceptional payment, checklist reset/version, no sample and year rollover.

## LMF-10 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; protocol, payday.

**Canonical requirement (existing source audit):** Configurable allocations, residual transfer target, tolerance bands, checklist; no hardcoded personal limits; distinguish expected and actual.

**Backend inspection and acceptance evidence:**
- CarExpenseService enforces one yearly cap; financial scenario inputs support planned expenses, but no verified configurable allocation/checklist/residual transfer protocol. P3 explicit plan vs actual, tolerance, owned accounts and no personal defaults.

**Additional historical source locators (partial evidence only):** LMF-SRC-080 protocol (L2077); LMF-SRC-108 c2Box (L2419); LMF-SRC-126 payday (L2662); LMF-SRC-146 payBox (L2944); LMF-SRC-149 cashBox (L2983); LMF-SRC-212 bindEvents (L3868).

**Proposed implementation contract (P3):**

Proposed FinancialProtocolService. Input owner, versioned allocations and priority/order, ordinary expenses, debt commitments, protected reserve, transfer destination, tolerance and period coverage. Output plan/actual by step, residual transfer target, status and applicable checklist. Proposed residual target=max(0, eligible actual income - explicit planned priority outflows - required reserve top-up); missing input yields unknown target, not zero; distinguish forecast from executable funds, cap suggestion by available unreserved liquidity. Tolerance configurable absolute/percentage, exact boundary documented; no automatic transfer or personal default. Persist protocol version, step identity and period checklist revision, owned account IDs. Dependencies BR-06/11/17, LMF-08/09, DOC-08. Tests budget equality/tolerance edge, negative residual, insufficient liquidity, unknown income, protected reserve, skipped step, replay and manual confirmation.

## LMF-11 — P3 — ABSENT

**Source:** docs/backend/FEATURE_MATRIX.md; merchKey, subs, cashWeeks, newPlans, BP.plans.

**Canonical requirement (existing source audit):** Normalize merchant; recurring amount/gap tolerances; annualize recurring costs; coverage-aware possible cancellation; weekly cash monitoring; new installment detection.

**Backend inspection and acceptance evidence:**
- TransactionInterface offers CRUD, date filters, unmatched transfer candidates only; no recurring merchant/instalment detector contract in app/routes/migrations. P3 normalize merchant, configurable gap/amount tolerance, coverage-aware cessation, annualization and ambiguous grouping review.

**Additional historical source locators (partial evidence only):** LMF-SRC-041 plans (L1576); LMF-SRC-109 c3Box (L2431); LMF-SRC-118 merchKey (L2584); LMF-SRC-119 subs (L2589); LMF-SRC-120 cashWeeks (L2611); LMF-SRC-125 newPlans (L2659); LMF-SRC-148 subsBox (L2969).

**Proposed implementation contract (P3):**

Proposed RecurringExpenseDetector shared with DOC-06. Input owner, observed movements, merchant normalization, amount and interval tolerance, minimum occurrence count, coverage and evaluation date. Output candidate subscription/installment group, evidence IDs, estimated frequency/annual equivalent, status ACTIVE/POSSIBLY_CEASED/UNKNOWN/REVIEW, weekly cash totals. Normalize merchant with configurable rules, preserve original provenance; require sufficient distinct observations, do not collapse equal legitimate charges. Annual equivalent via BR-03; missing expected occurrence indicates possible cessation only with confirmed coverage. Cash withdrawals grouped by explicit week boundary/timezone (proposed ISO Monday), not assumed ordinary purchases. Persist detector policy version and reviewed groups; avoid duplicate group membership and re-detection alerts. Dependencies LMF-05/07, DOC-06, BR-03. Tests irregular intervals, amount change, sparse coverage, overlapping plans, partial week, canceled subscription, duplicate import and correction.

## LMF-12 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; credStats, interest.

**Canonical requirement (existing source audit):** Outstanding receivable minus repayments; compare ledger valuation; daily balance weighted interest, realized vs estimated gross/net, configurable rates/tax; avoid double count.

**Backend inspection and acceptance evidence:**
- FinancialScenarioService::snapshot includes supplied receivable balances; CostAndTaxEngine handles configured coupon and custody taxes; no verified repayment history or daily weighted interest. P3 exact ledger and realized vs accrued return.

**Additional historical source locators (partial evidence only):** LMF-SRC-013 toV10 (L1243); LMF-SRC-122 credStats (L2633); LMF-SRC-123 interest (L2636); LMF-SRC-151 d4Box (L3011); LMF-SRC-152 credBox (L3023); LMF-SRC-166 credEdit (L3178).

**Proposed implementation contract (P3):**

Proposed ReceivableLedgerService and AccruedInterestService (one shared rule, two responsibilities). Input owned receivable/account, principal/repayment evidence, dated balance intervals, annual rate schedule, day-count convention, tax rule and actual interest credits. Output outstanding principal, realized receipts, estimated gross/net accrued interest and discrepancies. Outstanding=principal advanced minus allocated principal repayments plus explicit adjustments; overpayment review, no destructive history. Proposed simple accrual=sum daily eligible balance * annual decimal rate / configured day-count denominator; split on balance/rate change, define inclusive/exclusive boundaries (proposed [start,end)), round at settlement, tax applied according to dated configured rule, not assumed universal. Actual credited interest separate from estimated, never count both as realized. Immutable repayment entries, unique receipt allocations, source links and versioned estimates. Dependencies BR-01/02/10, LMF-06, DOC-08, PL-03 fiscal interface. Tests partial/full/overpayment, rate change, leap-year convention, negative/zero balance policy, tax unknown, actual-vs-estimate, replay and cross-owner.

## LMF-13 — P3 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; leave, validateBusta.

**Canonical requirement (existing source audit):** Latest verified leave/permission balance, separate units, yearly usage and illness, manual override provenance; extend for severance and annual certificates.

**Backend inspection and acceptance evidence:**
- PayslipExtractionService stores only allowlisted gross/net/hours/contributions/withholding; leave/TFR requested in prompt but extra excluded from persisted JSON. P3 typed employment balances with units and provenance; P1 extraction prerequisite.

**Additional historical source locators (partial evidence only):** LMF-SRC-124 leave (L2649); LMF-SRC-147 leaveBox (L2953).

**Proposed implementation contract (P3):**

Proposed EmploymentBalanceService. Input owner/employer, confirmed payroll revision, competence, metric (leave, permission, illness absence, TFR where supported), exact quantity/unit, contractual conversion schedule and manual observation. Output latest selected verified balance, annual usage when supported, provenance and unknown values. Separate HOURS/DAYS/MONEY metrics; conversion only with explicit contractual hours/day, no fixed personal factor. Distinguish period usage, cumulative usage and closing balance; do not sum cumulative values as monthly usage. Corrections immutable, manual override with reason and version; new evidence may reopen discrepancy. Medical certificate contributes only approved minimal administrative absence dates through P1 contract, no clinical data or automatic payroll adjustment. Proposed typed employment observations using LMF-06 registry; no duplicate employer/period/metric revision. Dependencies P1 reviewed payroll, LMF-06, BR-16. Tests unknown vs zero, hours/day conversion, multiple employers, cumulative vs periodic, year transition, corrected payroll, restricted medical data and owner isolation.

## LMF-14 — P4 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; getQuote, fetchYahoo, fetchTradegate, fetchTwelve, fetchFx, cached, quoteEur.

**Canonical requirement (existing source audit):** Provider adapters, instrument identifiers, quote time/currency, FX conversion, stale and error states; do not infer real-time from cache alone; 52-week high and drawdown.

**Backend inspection and acceptance evidence:**
- AssetCryptoPriceService::getPrices/fetchFromApi uses EUR spot, bounded HTTP timeout, cache and null/stale miss; receipt timestamp not provider quote time. No FX, 52-week high or drawdown in inspected adapter. P4: provider timestamp, source currency, stale policy, instrument registry and FX; test cache expiry and provider omission.

**Additional historical source locators (partial evidence only):** LMF-SRC-015 saveMkt (L1303); LMF-SRC-024 liveDD (L1349); LMF-SRC-059 quoteEur (L1881); LMF-SRC-061 qtyOf (L1933); LMF-SRC-191 xetraState (L3506); LMF-SRC-192 srcLine (L3514); LMF-SRC-194 vMkt (L3525); LMF-SRC-195 etfCard (L3545); LMF-SRC-196 ddBlock (L3572); LMF-SRC-197 sparkChart (L3577); LMF-SRC-222 voceDetail (L4113); LMF-SRC-231 curlErr (L4243); LMF-SRC-232 curlJSON (L4244); LMF-SRC-233 cached (L4252); LMF-SRC-234 tgNum (L4259); LMF-SRC-235 fetchYahoo (L4261); LMF-SRC-236 fetchTradegate (L4274); LMF-SRC-237 fetchTwelve (L4282); LMF-SRC-238 fetchFx (L4289); LMF-SRC-239 toEur (L4290); LMF-SRC-240 getQuote (L4291); LMF-SRC-241 applyQuotes (L4303); LMF-SRC-242 refreshMarket (L4304); LMF-SRC-312 startAuto (L5197).

**Proposed implementation contract (P4):**

Proposed InstrumentRegistry, MarketQuoteProvider and FxRateProvider contracts with MarketDataService orchestration. Input canonical instrument/venue/quote currency, provider policy, asOf, requested interval and freshness threshold. Output quote, provider observation timestamp, received timestamp, source, currency, market session, stale/error status, compatible FX and historical series. Validate instrument mapping, positive prices/rates where appropriate, chronological series and provider response bounds. Preserve last valid observation when refresh fails; do not advance quote timestamp on failure. FX conversion states quote convention explicitly (e.g. EUR/USD quoted USD per EUR: USD amount/rate); missing or stale incompatible FX follows explicit policy, no invented parity. Drawdown=100*(price/high52-1), high from comparable adjusted observations over defined trailing 52-week window, unknown if coverage insufficient; no mixed adjusted/unadjusted series. Provider fallback and cache keyed by instrument/venue/currency, bounded HTTP, retry only transient, quota and allowlisted destinations, no shell execution. Persist immutable quote/FX observations and refresh diagnostics separately; use exchange timezone and holiday calendar, not weekday heuristic. Dependencies LMF-06, DOC-08; consumers BR-09, LMF-15, PL-02. Tests missing provider timestamp, stale cache, partial refresh failure, missing FX, inverse convention, drawdown boundary, corporate action, rate limit, concurrent refresh and historical asOf.

## LMF-15 — P4 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; pacStats, nextPac, next15, triggerState, effDD.

**Canonical requirement (existing source audit):** Scheduled contributions, overdue status, allocation totals, extras; configurable drawdown threshold, budget cap, monthly frequency, eligibility, no automatic orders.

**Backend inspection and acceptance evidence:**
- PortfolioSnapshotService::summarize validates monthly EUR plans and aggregates contribution amounts, no schedule/drawdown/eligibility in this service. P4: scheduled due/overdue, budget and drawdown gates, no auto orders; remaining opportunity services need review.

**Additional historical source locators (partial evidence only):** LMF-SRC-021 pacStats (L1335); LMF-SRC-022 nextPac (L1343); LMF-SRC-023 next15 (L1348); LMF-SRC-025 effDD (L1350); LMF-SRC-026 triggerState (L1352); LMF-SRC-188 nextPacHtml (L3478); LMF-SRC-193 vInv (L3520); LMF-SRC-198 trigBox (L3588); LMF-SRC-199 budgetBox (L3600); LMF-SRC-200 vPac (L3631); LMF-SRC-201 pacBars (L3694); LMF-SRC-212 bindEvents (L3868); LMF-SRC-216 receiptRata (L3953).

**Proposed implementation contract (P4):**

Proposed ContributionPlanService and OpportunisticContributionPolicy. Input owner, versioned schedule of planned contributions, instrument allocations, observed/confirmed contribution evidence, evaluation date, drawdown threshold, budget cap, per-period frequency, eligible instruments and available unreserved liquidity. Output next due, overdue, planned/recorded/confirmed totals, remaining budget, eligibility reasons and proposed extra amount. Budget remaining=cap minus active committed extras in configured budget window; proposed extra <= min(configured amount, remaining budget, eligible available liquidity). Drawdown threshold comparison inclusive when configured; require fresh comparable market evidence, explicit eligible instrument and risk approval; deterministic tie policy proposed, ambiguity remains review. Historical one-extra-per-month represented as configurable policy, not hardcoded date or amount. Distinguish recorded plan from broker execution; no automatic orders. Atomic lock budget/period, unique active frequency slot and idempotency key, explicit cancellation/reversal preserves history. Allocation by market value vs invested cost labelled separately, no fallback as equivalent measure. Dependencies LMF-14, BR-09/11/13, BR-17, PL-02. Tests threshold equality, stale/unknown high, exhausted budget, reserve breach, competing candidates, concurrent extras, future vs overdue, cancellation, replay and unconfirmed receipt.

## LMF-16 — P4 — DIVERGENT

**Source:** docs/backend/FEATURE_MATRIX.md; simulate, projectAll, goalStatus, carFund, totals.

**Canonical requirement (existing source audit):** Effective monthly return, signed dated costs, scenario thresholds, reserve exclusions, assets/credits inclusion explicit; projection not guarantee; no personal parameters.

**Backend inspection and acceptance evidence:**
- WealthProjectionService::project uses nominal annual rate /12, opening balance interest, end-month contributions, explicit reserve and bounded horizon; historical effective monthly rate differs. GoalProjectionService handles signed costs but uses floats; PortfolioSnapshotService separates cash/investments and monthly PAC. P4: distinguish effective vs nominal, explicit dated cash flows and inclusion scope, precise arithmetic; test zero rate, reserve breach, month-zero costs, rate conversions. WealthProjectionServiceTest and PortfolioSnapshotServiceTest paths exist; execution unverified.

**Additional historical source locators (partial evidence only):** LMF-SRC-016 snap (L1305); LMF-SRC-019 totals (L1323); LMF-SRC-027 carIdx (L1358); LMF-SRC-028 simulate (L1359); LMF-SRC-029 projectAll (L1364); LMF-SRC-121 carFund (L2624); LMF-SRC-150 carBox (L2996); LMF-SRC-183 crossDate (L3359); LMF-SRC-184 vHome (L3360); LMF-SRC-185 roadNotes (L3424); LMF-SRC-186 drawRoad (L3430); LMF-SRC-187 goalsHtml (L3454); LMF-SRC-203 vGoal (L3735); LMF-SRC-204 savePanel (L3771); LMF-SRC-205 paintGoal (L3785); LMF-SRC-209 onBind (L3834); LMF-SRC-210 onSlider (L3855); LMF-SRC-248 writeHist (L4370); LMF-SRC-274 goalStatus (L4685).

**Proposed implementation contract (P4):**

Proposed shared ProjectionKernel for WealthProjectionService and GoalProjectionService. Input scoped opening assets/liabilities and reserve, dated signed contributions/expenses, rate value and convention, compounding frequency, taxes/cost assumptions, horizon and scenario label. Output balances by period, reserve breach, target crossing and assumptions; no guarantee or probability implied. Effective annual decimal r maps to monthly (1+r)^(1/12)-1; nominal annual convertible monthly maps to r/12; effective r must exceed -1; reject unsupported convention. Proposed default timing only when explicitly selected: month-zero signed flows first, then opening balance return, then end-month signed flows: B0=opening+F0; Bt=B(t-1)*(1+rm)+Ft. Explicit dated flows or alternative timing require declared convention, not silent approximation. Protected reserve excluded from investable base unless explicitly modelled as separate account; signed scheduled costs included exactly once. Use high precision decimal intermediate arithmetic, documented rounding at currency output, no false precision in forecasts. Persist immutable inputs and engine version; no actual ledger changes. Dependencies BR-11/12/18, DOC-08, BR-03, LMF-12. Tests effective versus nominal at 12 months, zero/negative rate, immediate cost, reserve breach, unreachable, multiple costs, monthly contribution timing, invalid rate and cross-service equality. Existing divergence must be resolved through explicit convention rather than replacing one formula silently.

## LMF-17 — P5 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; Alert.list, Alert.deliver, newPlans, salaryLate.

**Canonical requirement (existing source audit):** Single producer registry, deterministic IDs, severity, delivery dedup, preference, resolution and audit.

**Backend inspection and acceptance evidence:**
- SendTransactionPushNotification::handle sends SmartCapture event only; InsightService::sendWeeklyDigest handles opted-in digest. No canonical alert registry, resolution or delivery dedup in inspected methods. P5 deterministic IDs and preferences, no sensitive default push.

**Additional historical source locators (partial evidence only):** LMF-SRC-011 migrate (L1186); LMF-SRC-065 regTodo (L1965); LMF-SRC-077 salaryLate (L2057); LMF-SRC-125 newPlans (L2659); LMF-SRC-126 payday (L2662); LMF-SRC-139 todoBox (L2882); LMF-SRC-140 vAlerts (L2888); LMF-SRC-141 sheetHtml (L2901); LMF-SRC-145 ntfList (L2941); LMF-SRC-212 bindEvents (L3868); LMF-SRC-254 notify (L4417); LMF-SRC-255 checkNotify (L4418); LMF-SRC-312 startAuto (L5197); LMF-SRC-313 requestPermissions (L5210); LMF-SRC-314 deactivate (L5221).

**Proposed implementation contract (P5):**

AlertRegistry and DeliveryApplication: input owner, registered producer, subject/period, typed evidence, severity, evaluation time, preferences. Output occurrence OPEN/RESOLVED with independent delivery state and explanation. Stable identity owner+producer+subject+period; version condition transitions, reopen on new qualifying evidence; producer failure retains prior status and records error. Atomic upsert, delivery outbox unique occurrence revision/channel/device; provider uncertain outcome explicitly recorded, no guarantee of exactly-once external delivery. Recheck opt-out before send, bounded transient retry, minimal payload via MOB-11; no automatic financial action. Dependencies BR-14, MOB-09/10/11, P2/P3/P4 read models. Tests concurrent producers, duplicates, resolution/reopen, stale evidence, failure, opt-out race, retry and isolation.

## LMF-18 — P5 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; rpOpts, rpModel, rpMd, rpDoc, rpTables, rpJson.

**Canonical requirement (existing source audit):** One typed report model, complete/month/status presets, period filtering, source labels, explicit inclusion of sensitive fields; default redaction; all formats same values.

**Backend inspection and acceptance evidence:**
- ExportDossierService builds shared payload and PDF renderer; includes identity by default, rolling period and unverified totals, no evidenced cross-format equality or field inclusion controls. P5 typed report with redaction, evidence status, bounded periods, equivalent outputs.

**Additional historical source locators (partial evidence only):** LMF-SRC-018 exportState (L1318); LMF-SRC-136 e1Months (L2813); LMF-SRC-157 reportBox (L3101); LMF-SRC-158 filesBox (L3111); LMF-SRC-159 dataBox (L3122); LMF-SRC-161 vDocs (L3140); LMF-SRC-245 listReports (L4338); LMF-SRC-249 saveFolder (L4376); LMF-SRC-268 rpOpts (L4617); LMF-SRC-269 rpKeep (L4630); LMF-SRC-270 rpPeriod (L4639); LMF-SRC-271 rpBars (L4648); LMF-SRC-272 rpLines (L4663); LMF-SRC-273 rpProg (L4676); LMF-SRC-274 goalStatus (L4685); LMF-SRC-275 rpSecPat (L4700); LMF-SRC-276 rpSecObj (L4725); LMF-SRC-277 rpSecPac (L4736); LMF-SRC-278 rpSecMkt (L4751); LMF-SRC-279 rpSecInc (L4762); LMF-SRC-280 rpSecExp (L4792); LMF-SRC-281 rpSecSav (L4835); LMF-SRC-282 rpSecCar (L4851); LMF-SRC-283 rpSecCred (L4858); LMF-SRC-284 rpSecInt (L4864); LMF-SRC-285 rpSecPay (L4871); LMF-SRC-286 rpSecMov (L4876); LMF-SRC-287 rpModel (L4885); LMF-SRC-288 rpTag (L4924); LMF-SRC-289 rpCellH (L4925); LMF-SRC-290 rpBlockH (L4926); LMF-SRC-291 rpBody (L4939); LMF-SRC-292 rpDoc (L4951); LMF-SRC-293 rpMd (L4957); LMF-SRC-294 rpTables (L4982); LMF-SRC-295 rpJson (L5000); LMF-SRC-296 crc32 (L5010); LMF-SRC-297 zipStore (L5011); LMF-SRC-298 u8b64 (L5029); LMF-SRC-299 rpFile (L5031); LMF-SRC-300 rpStep (L5052); LMF-SRC-301 rpHtml (L5055); LMF-SRC-302 rpPaint (L5103); LMF-SRC-303 rpOpen (L5108); LMF-SRC-304 rpClose (L5116); LMF-SRC-305 rpMsg (L5121); LMF-SRC-306 rpUnprint (L5122); LMF-SRC-307 rpCssOnce (L5123); LMF-SRC-308 rpDownload (L5124); LMF-SRC-309 rpFree (L5135); LMF-SRC-310 rpWrite (L5136); LMF-SRC-311 rpBind (L5175).

**Proposed implementation contract (P5):**

ReportSnapshotApplication: input owner, preset complete/month/status, selected sections, explicit historical period and current asOf/knownAt, format, authorized detail flags. Output immutable typed snapshot with exact money, currency, coverage, source revisions and generated time; PDF/HTML/Markdown/CSV/JSON/ZIP render same model without fresh reads. Default omit identity, raw movements, payroll and counterparties unless explicitly authorized; enforce allowlisted fields, escape HTML/Markdown, neutralize CSV formulas, bounded safe ZIP paths. Persist private snapshot/artifact manifest and digest; atomic publication, authorized expiring retrieval, retention policy and cleanup on failure. Reuse ExportDossierService renderer after adapting data model. Tests cross-format equality, source revision changes, missing vs zero, partial coverage, mixed currency, unauthorized detail, formula injection, concurrent export, failed storage and cross-owner download.

## LMF-19 — P5 — DIVERGENT

**Source:** docs/backend/FEATURE_MATRIX.md; askTools, askSend.

**Canonical requirement (existing source audit):** Read-only typed tools, owner scope, evidence labels, bounded queries, no hidden writes, no external processing without authorization.

**Backend inspection and acceptance evidence:**
- SmartCaptureService::process calls AI and creates transaction immediately, not a read-only evidence tool. InsightService::ingestFeeds stores public suggestions, not personalized evidence queries. P5 separate capture review from read-only assistant; no hidden writes; owner-scoped bounded evidence tools.

**Additional historical source locators (partial evidence only):** LMF-SRC-096 sampleLimits (L2209); LMF-SRC-137 askTools (L2825); LMF-SRC-138 askSend (L2853); LMF-SRC-162 vChat (L3148); LMF-SRC-163 askBox (L3153).

**Proposed implementation contract (P5):**

ReadOnlyAssistantApplication: input owner, bounded question/history, explicit provider-processing authorization, typed allowlisted tool arguments and evidence cutoff. Output answer with source references, unknowns and tool errors; six tool families portfolio, income, expenses, movement search, payroll, projections. Server enforces owner and field scope at each query, row/time limits, redaction and no write capabilities; model text cannot authorize actions or override policy. No external processing without valid authorization; minimize transmitted fields, exclude secrets and unnecessary identifiers, separate SmartCapture draft flow. Rate limits, cancellation and bounded tool iterations; persist minimal audit metadata under retention policy, not raw sensitive prompts by default. Dependencies MOB-05/06, LMF-06/18, P3/P4 read models. Tests prompt injection, foreign ID, unbounded range, no consent, write request, cancellation, provider failure and fabricated evidence.

## MOB-01 — P5 — PARTIAL

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Device-scoped session identity and expiry

**Backend inspection and acceptance evidence:**
- AuthService::createFullTokens names access and refresh by device label and sets expiry; verifyTwoFactor/refresh do not preserve explicit stable device identity. P5 device session entity and lifecycle; test multiple devices.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

DeviceSessionService shared with MOB-02: input verified authentication, stable server session ID, device metadata and configured expiry; output scoped access/refresh credentials and session metadata, never raw credential in logs. Device label not identity; limited pre-2FA token cannot access financial APIs. Persist owner/session, token hashes or references, expiry/revocation, last activity; rotate session credentials through MOB-02. Explicit device list/revoke with owner policy. Tests two devices same label, expired/limited token, 2FA transition, forged device ID, owner isolation and log redaction; coordinate current AuthService changes with security session.

## MOB-02 — P5 — DEFECTIVE

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Revoke access and associated refresh credentials; local logout cannot guarantee server revocation

**Backend inspection and acceptance evidence:**
- AuthService::logout deletes current token only; refresh creates new access token without rotation or paired revocation in inspected method. P5 and security coordination: revoke paired session tokens, replay and logout tests. No security code changes.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

SessionCredentialLifecycle: input valid session-bound refresh credential or authenticated revocation command; output rotated pair or revoked session state. Atomic compare-and-consume refresh, invalidate previous credential, detect replay and revoke affected session according to proposed policy; access credentials tied to session revocation. Logout server-side invalidates session, local cleanup alone not proof; distinguish revoke current/all devices. Expiry checked server-side; never store/log plaintext. Tests concurrent refresh, replay, logout then refresh, expired token, separate devices, revoke-all, rollback. Security implementation belongs to P0.06/P5 coordination; historical DEFECTIVE state not refreshed here.

## MOB-03 — P5 — ABSENT

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance

**Backend inspection and acceptance evidence:**
- Pinned full untruncated backend app/routes/migration path inventory and auth controller/service/routes inspected: login, password reset, OTP, refresh, logout and me only; no desktop QR challenge or approval contract. P5 implement one-use expiring authenticated challenge and replay tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

DesktopAuthorizationChallengeService: input desktop-generated request with ephemeral binding, server-issued high-entropy challenge, authenticated fully verified approving session and explicit approval. Output pending/approved/denied/expired/consumed; redeem once only by bound desktop, issue normal scoped session. QR contains opaque challenge not access token; short configurable expiry, rate limits, atomic consume, no simulated acceptance or approval from unverified session. Persist hashed challenge and binding, expiry and audit without secrets. Tests wrong binding, replay, expiry, cancellation, concurrent redemption and cross-owner approval. Dependencies MOB-01/02/05.

## MOB-04 — P5 — PARTIAL

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Password recovery contract, verify reset code if supported; never disclose OTP

**Backend inspection and acceptance evidence:**
- AuthService::forgotPassword/resetPassword delegates to Laravel password broker; reset code contract and session invalidation not established in inspected methods. P5 coordinate security verification; test reset expiry and revocation.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

PasswordRecoveryApplication: reuse Laravel broker with explicit request/confirmation contracts; input account identifier, bounded one-use reset proof and valid replacement password. Generic request response avoids enumeration; proof expiry, rate limits and atomic consumption; never return OTP/reset secret in API or logs. On successful reset revoke affected credentials per coordinated security policy and notify through minimal authorized channel. No changes to OTP implementation here. Tests unknown account response equivalence, expired/reused proof, throttling, password policy, session revocation and no secret disclosure.

## MOB-05 — P5 — PARTIAL

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Server-side authorization, permission response contract

**Backend inspection and acceptance evidence:**
- AssetPolicy and TransactionPolicy enforce owner equality; EnsureTwoFactorVerified requires full ability; goal controllers enforce parent ownership. Permission/entitlement response contract not demonstrated. P5 maintain server-side enforcement; P0.06 security review separate.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

AuthorizationPolicy contract: every resource command/query derives owner from authenticated principal, enforces full session ability, resource ownership and explicit role/entitlement where required. Input principal, action, resource and context; output allow/deny and safe reason; default deny. Client permission response is informational, never authorization. Nested resources and bulk IDs individually checked; prevent enumeration by consistent forbidden/not-found policy. Reuse existing AssetPolicy/TransactionPolicy and middleware; staff access limited to explicit support scope, no blanket financial access. Tests foreign parent/child, limited token, bulk mixed owner, expired entitlement and staff role boundary.

## MOB-06 — P5 — PARTIAL

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Consistent response envelopes, versioned paths, bounded pagination and owner scope

**Backend inspection and acceptance evidence:**
- routes/api.php v1 grouping, ResultResponse/ErrorResponse envelopes and TransactionController pagination present; limit passed from request without explicit clamp in inspected method. P5 bounded pagination and consistent errors with owner-scoped contract tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

Versioned API contract: retain v1 ResultResponse/ErrorResponse compatibility where possible; input validated DTO, bounded pagination/filter/sort allowlist, authenticated owner. Output typed envelope, stable error code, request correlation ID and pagination metadata; no raw exception/provider payload. Proposed 422 validation, 409 conflict, 401 unauthenticated, 403 forbidden (or consistent scoped 404), 429 rate limit. Cursor tied to owner/filter/order, deterministic tie-breaker, hard server ceiling; monetary strings/minor units and ISO dates explicit. Tests envelopes, oversized limit, invalid cursor, cross-owner, empty list, validation and redaction.

## MOB-07 — P5 — DIVERGENT

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Smart capture language option, structured validation and review

**Backend inspection and acceptance evidence:**
- SmartCaptureService::process immediately persists extracted fields and broadcasts; no explicit review step, language option not passed to prompt. P5 typed draft, validation, explicit confirmation and language contract; P1 remains document processing.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

SmartCaptureDraftApplication: input authorized owner, bounded capture payload, optional supported language and explicit external processing permission; output typed draft with nullable fields, confidence, provenance and validation warnings. AI output untrusted, no default expense or confidence=1, no posting/broadcast of financial transaction before explicit confirmation. Confirmation validates owner/account/category, exact signed amount/currency/date and expected draft version, posts via BR-01 idempotently; rejected/expired draft retained only per policy. Separate from P1 document ingestion and LMF-19 read-only assistant. Tests unknown fields, malicious output, no consent, language, review rejection, duplicate confirmation and foreign account.

## MOB-08 — P5 — PARTIAL

**Source:** docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md.

**Canonical requirement (existing source audit):** Offline access is local only, never grants server privileges; sync conflict and replay controls

**Backend inspection and acceptance evidence:**
- EnsureTwoFactorVerified and Sanctum route groups require authenticated full token; no verified durable offline sync conflict/replay contract. P5 sync integration.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

OfflineSyncPolicy: local cached data and queued commands do not grant server authority. Input device session, pending typed command, version and operation key; output BR-20 result after fresh authorization. On expiry/revocation require reauthentication, do not replay stale bearer; queue owner/device bound, no credential headers, explicit conflict and retry classification. Logout clears or securely quarantines local owner data per client contract; backend only here. Tests offline expiry, account switch, revoked session, replay, conflict, transient vs permanent error and cross-owner queue.

## MOB-09 — P5 — PARTIAL

**Source:** docs/backend/CANONICAL_BACKLOG.md; core/notifications/data/datasources/push_remote_datasource.dart.

**Canonical requirement (existing source audit):** Owner/device scoped push token registration and revocation

**Backend inspection and acceptance evidence:**
- SendTransactionPushNotification uses single user fcm_token; FcmHttpProvider sends to supplied token. Device-scoped registration and revocation not demonstrated. P5 per-device lifecycle and cross-owner tests.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

PushEndpointRegistry: input owner/full session, device ID, provider token and platform; output registration/revocation receipt. Validate session-device ownership, bound token metadata, encrypted/private token storage and uniqueness policy; token reassignment must atomically invalidate former association without disclosure. Multiple devices supported, logout/revoke disables affected endpoint, invalid provider token retired. No token in logs. Dependencies MOB-01/02/10/11. Tests multi-device, rotation, duplicate registration, cross-owner, revoked device and concurrent reassignment.

## MOB-10 — P5 — PARTIAL

**Source:** docs/backend/CANONICAL_BACKLOG.md; core/notifications/domain/models/notification_preferences.dart.

**Canonical requirement (existing source audit):** Category preferences and delivery opt-out

**Backend inspection and acceptance evidence:**
- InsightService::sendWeeklyDigest has opt-in recipient contract; SmartCapture push listener checks token only. P5 category preferences and delivery opt-out enforcement.

**Additional historical source locators (partial evidence only):** LMF-SRC-145 ntfList (L2941).

**Proposed implementation contract (P5):**

NotificationPreferenceService: input owner, category/channel, enabled state, optional device/local presentation preference and expected version. Output effective server delivery preference; explicit global opt-out dominates category preference, mandatory security communications separately classified under policy. Sound/vibration local presentation not server authority. Persist versioned owner/category/channel choices; recheck immediately before delivery, queued notifications cannot bypass opt-out. Tests global/category override, missing preference default, concurrent update, opt-out race, owner isolation and security-category separation.

## MOB-11 — P5 — DEFECTIVE

**Source:** docs/backend/CANONICAL_BACKLOG.md; core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart.

**Canonical requirement (existing source audit):** Real ownership validation, minimal allowlisted payloads; do not port placeholder always-true validation

**Backend inspection and acceptance evidence:**
- SendTransactionPushNotification includes amount/category in notification body and FcmHttpProvider forwards arbitrary data; no minimal payload allowlist in inspected methods. P5 sanitized payload and ownership validation, coordinate security session.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

NotificationPayloadPolicy: input authorized occurrence, owner, active device and event type; output minimal allowlisted payload (opaque event reference/type and generic message), no default amounts, categories, account identifiers, raw descriptions or nested arbitrary metadata. Verify event and endpoint owner at send boundary, never trust client scope placeholder. Reject unknown keys/types, bound sizes; provider errors sanitized; detailed data retrieved only via authenticated API. Tests nested sensitive fields, foreign token, stale session, unexpected event, payload limits and logs. Coordinate security fixes separately.

## MOB-12 — P5 — PARTIAL

**Source:** docs/backend/CANONICAL_BACKLOG.md; features/profile/data/datasources/profile_remote_datasource.dart.

**Canonical requirement (existing source audit):** Profile and avatar operations currently unimplemented; private validated uploads

**Backend inspection and acceptance evidence:**
- AuthController::me returns current user; no profile/avatar update endpoint in inspected auth route/controller; P5 explicit owner update, private upload and validation.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

ProfileApplication: input authenticated owner, allowlisted profile attributes and optional validated avatar upload; output own profile revision and authorized avatar reference. Reject privilege/role/tier mutation, foreign IDs, unexpected fields. Verify actual image type, size/dimensions; decode/reencode and strip metadata, private storage, no executable content or arbitrary remote URL. Atomic metadata update with cleanup on failure, optimistic version; deletion removes active reference with retention policy. Tests mass assignment, malformed/oversized image, metadata, foreign download, concurrent update and rollback.

## MOB-13 — P5 — ABSENT

**Source:** docs/backend/CANONICAL_BACKLOG.md; features/support/data/datasources/support_remote_datasource.dart.

**Canonical requirement (existing source audit):** Own issues, authorized staff management, filters, bounded cursor pagination and status transitions

**Backend inspection and acceptance evidence:**
- Pinned full untruncated app/routes/migration inventory and API route registration show no support ticket model/controller/API or staff workflow; P5 owner/staff access and bounded cursor, state transitions.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

SupportTicketApplication: input owner or explicitly authorized support staff, bounded issue content/category, optional private attachment, filters/cursor and transition command. Output own ticket or staff-scoped result, status history and revision. Proposed OPEN/IN_PROGRESS/RESOLVED/CLOSED transitions with explicit permitted actor and reopen policy; no unrestricted financial access for staff. Persist tickets, messages, state events and attachment ownership; optimistic lock, audit, bounded cursor, redaction and retention. Tests foreign ticket, unauthorized staff, invalid transition, cursor tampering, attachment authorization and concurrent update.

## PL-01 — P5 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; React/Next sync, subscription, auth; Flutter domain.

**Canonical requirement (existing source audit):** Versioned sync conflicts, idempotency, entitlements, authorization, token lifecycle and notification preferences; verify client contract requirements, no UI work.

**Backend inspection and acceptance evidence:**
- AuthService limited token abilities and expiry, push/digest components present; stable device session, paired revocation, conflict sync and entitlement not certified. P5 shared platform workstream.

**Additional historical source locators (partial evidence only):** LMF-SRC-018 exportState (L1318); LMF-SRC-052 saveImpFolder (L1789); LMF-SRC-144 sheetBind (L2934); LMF-SRC-169 go (L3243); LMF-SRC-173 applyView (L3277); LMF-SRC-177 cfgSummary (L3312); LMF-SRC-180 render (L3329); LMF-SRC-206 syncText (L3813); LMF-SRC-207 sanitize (L3818); LMF-SRC-208 setPath (L3827); LMF-SRC-211 routeClick (L3862); LMF-SRC-228 normPerm (L4225); LMF-SRC-229 sh (L4232); LMF-SRC-230 resolveFolder (L4233); LMF-SRC-244 loadFolder (L4325); LMF-SRC-249 saveFolder (L4376); LMF-SRC-250 saveFolderSoon (L4390); LMF-SRC-253 updateDesk (L4408); LMF-SRC-256 cfgSteps (L4435); LMF-SRC-258 cfSum (L4454); LMF-SRC-260 cfTestTable (L4460); LMF-SRC-261 cfgHtml (L4471); LMF-SRC-265 cfgOpen (L4552); LMF-SRC-267 cfgClose (L4565); LMF-SRC-313 requestPermissions (L5210); LMF-SRC-314 deactivate (L5221); LMF-SRC-315 boot (L5227).

**Proposed implementation contract (P5):**

Platform integration contract: compose session lifecycle, policy, entitlement, sync, notifications, private backup/export and audit. Input authenticated principal, device/session, typed command, capability and policy versions; output consistent MOB-06 envelope, durable receipt and scoped events. Shared owner boundary, idempotency, exact version preconditions, transactional outbox, default-deny entitlement, no client authority. Backup restore staged with schema validation, manifest/checksum, explicit scope/dry-run and rollback; never restore credentials or silently replace newer revisions. Dependencies BR-20/21, MOB-01–13, LMF-17/18/19; no duplicate implementation. Tests end-to-end session revoke then sync/push, entitlement expiry, corrupted restore, concurrent replay, cross-owner and dual database compatibility.

## PL-02 — P4 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; Laravel FinancialPlanning, Trading.

**Canonical requirement (existing source audit):** Preserve dated bond/loan cashflows, taxes/costs, discounting, stress tests, eligibility, portfolio, risk gates, FOMO, strategy registry and backtest; verify API and paper execution gaps.

**Backend inspection and acceptance evidence:**
- DecisionDisciplineGate::assess enforces thesis/research, concentration and cooling-off; OpportunityMonitor::screen rejects stale/unverified/non-binding offers; DebtCarryCoverageService::evaluate distinguishes cash distribution and debt service. Other arbitrage engines and backtester not fully reviewed in this slice. P4 integration, paper execution, dated evidence and explicit approval; no live orders.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P4):**

Proposed OpportunityEvaluationPipeline integrates existing FinancialPlanning, Arbitrage, MarketData, Strategies and Trading services. Input owner-approved risk profile and constraints, dated verified instrument/loan offer revisions, currency, cash-flow schedule, taxes/fees, liquidity and liabilities, benchmark/discount convention, scenario assumptions and strategy version. Output candidate opportunity with evidence, eligibility, gross/net dated flows, NPV, coverage, stress outcomes, risk reasons, decision state and expiry. Compare baseline and alternative on identical horizon/currency/scope; incremental NPV=sum(delta cashflow_t/(1+d)^tau_t) with explicit day-count and effective discount convention, include terminal debt/asset value and all fees/taxes, no double count principal or coupons. Positive NPV alone is not arbitrage proof; distinguish expected return, cash-flow affordability, capital risk and binding offer eligibility. Reject stale, unverified, nonbinding or incompatible offers as executable candidates; missing assumptions yield insufficient evidence. Apply reserve, concentration, leverage, research/thesis, cooling-off and affordability gates; stress rates, prices, costs, income and liquidity with explicit scenarios. Reuse BondCashFlowBuilder, LoanCashFlowBuilder, CostAndTaxEngine, DatedArbitrageComparator, DiscountedCashFlow, StressTestEngine, DebtCarryCoverageService, OpportunityMonitor, DecisionDisciplineGate and StrategyRegistry only after method/test verification; no claim of current integration. Backtest uses point-in-time data, fees/slippage, no lookahead, explicit execution assumptions and reproducible strategy/data versions; paper execution separated from real transactions. Persist evaluation snapshot, evidence revisions, risk decision and expiry; user approval bound to exact version, re-evaluate if evidence changes; no live orders or automatic financing. Dependencies BR-09/11/12/13/19, LMF-06/14/15/16, PL-03 fiscal interface and debt ledger. Tests positive NPV with negative affordability, unmatched horizon, stale offer, tax/fee sensitivity, reserve breach, concentration, cooling-off, terminal liability, missing evidence, replay, expired approval, lookahead and paper/live isolation. Proposed architecture, not implemented or executable certification.

## PL-03 — P5 — PARTIAL

**Source:** docs/backend/FEATURE_MATRIX.md; Next useTax; Laravel TaxBracket, ReferenceDataService.

**Canonical requirement (existing source audit):** Version jurisdiction/year, bracket calculation, eligible credits, deadlines and annual document aggregation; never use hardcoded stale personal tax assumptions.

**Backend inspection and acceptance evidence:**
- ReferenceDataService::taxBrackets provides reference lookup, not statutory computation or annual aggregation. P5 shared implementation with BR-15; test historical year, unknown jurisdiction, bracket boundaries.

**Additional historical source locators (partial evidence only):** None linked in declaration register.

**Proposed implementation contract (P5):**

FiscalRuleRegistry shared with BR-15: input jurisdiction/year, effective date, income/instrument type, versioned official rule references, eligible evidence and annual document aggregates. Output applicable rule set, calculation eligibility, provenance and incomplete-data warnings. No latest-year substitution, personal defaults or universal tax assumption; separate realized income, estimated accrual and withholding; avoid double counting cumulative payroll/annual certificates. Persist immutable rule versions and calculation references, approval/review for updates; proposed reference adapter to ReferenceDataService, not statutory verification. Tests historical year, unsupported jurisdiction, effective date boundary, withholding vs liability, duplicated cumulative documents and unknown eligibility.

## Shared acceptance gates (proposed)
Exact money and explicit currency, date and coverage, owner scope, immutable evidence revisions, deterministic idempotency, concurrency and rollback, missing versus zero, privacy by default. Synthetic nominal, boundary, error, regression and cross-owner tests; SQLite and PostgreSQL CI evidence at tested commit. No rule is certified complete merely by this consolidation.

## Remaining evidence
LMF_SYMBOL_COVERAGE.md contains 315 classified declaration occurrences (275 partial, 40 excluded), plus grouped non-declaration locators. Syntax-aware count and complete body review remain outstanding. SOURCE_COVERAGE_MATRIX.md and FUNCTIONAL_PARITY_MATRIX.md remain the coverage and parity authorities. Full per-rule pre/postconditions, schema/API/policy and test links still need completion.

## P2 integration order (proposed)
BR-04 validated import/source links -> LMF-05 coverage and LMF-06 observation registry (parallel after source identity) -> BR-05 transfer matching and LMF-04/DOC-09 salary reconciliation -> DOC-08 evidence valuation and read models. P3 ledger contract and P4 provider interfaces are dependencies to agree, not prerequisites to implement full later phases. All seven contracts drafted; no application or test changes. Policy choices requiring confirmation: one-cent transfer residual, selection precedence and pin expiry, rounding, employer/payment windows, coverage account scope. Existing P1 numbering unchanged.

## P3 integration order (proposed)
Agree BR-01 posting and BR-02 period contracts with P2 before building import integration. BR-03 normalization and BR-01/02 ledger foundation -> DOC-06/LMF-07 classification and BR-10/LMF-12 debt/receivable contracts -> BR-07/17 funds, BR-06/08 budgets/vehicle schedules -> BR-16/LMF-09 income and LMF-13 employment -> BR-11/LMF-08 analytics and LMF-11 recurrence detection -> LMF-10 protocol. Dependency cycles are interface-level, not a requirement to implement later phases first. Proposed policy choices: rounding, restatement, cash vs virtual reservation, catch-up, week boundary, overpayment, day-count, tolerance and reserve eligibility. All 18 contracts drafted; no application or test changes.

## P4 integration order (proposed)
LMF-14 instrument/quote/FX contracts -> BR-09 valuation and LMF-16 shared projection kernel -> BR-12/18 scenario and goal applications -> BR-19 inert strategy definitions and BR-13 ordered workflow -> LMF-15 contribution eligibility and PL-02 integrated opportunity/risk pipeline. Dependencies on P2 provenance and P3 ledger are contracts, not permission to change their implementation in this session. Risk policy, rounding, rate convention, drawdown coverage, tie policy, budget window and approval expiry require explicit validation. All nine contracts drafted. No application changes or test execution.

## P5 integration order (proposed)
MOB-01/02/04/05/06 session and API boundaries, coordinated with security -> MOB-03/12/13 and BR-21 -> BR-20/MOB-08 sync -> MOB-09/10/11 and BR-14/LMF-17 alerts -> LMF-18 reports, MOB-07 capture drafts and LMF-19 read-only assistant; BR-15/PL-03 fiscal registry in parallel. PL-01 integrates these contracts, not a second implementation. Policy decisions remain proposed: refresh replay response, QR expiry, notification defaults, retention, support transitions, tax rounding and provider event ordering. No application or test changes. Historical parity states not refreshed.

## P1 reconciliation and database acceptance update
P1_PROGRESS.md inspected at blob 08548f82e4aa3a8951b999c921fc2b001808d184. P1.01–04 COMPLETED per dedicated session; P1.05–07 IMPLEMENTED; P1.08–15 IN_PROGRESS at that snapshot. Poppler geometry, local OCR, tagged parser registry, immutable review revisions and authenticated API supersede earlier foundation-only descriptions, but native bank layouts and legacy payroll integration remain open. Historical parity labels retained pending independent current body/assertion audit. User-approved PostgreSQL 17-only architecture supersedes earlier dual-database future acceptance statements throughout this catalog: SQLite results are historical evidence only, new tests/CI target PostgreSQL. P1 numbering and scope unchanged. All 65 canonical contracts now drafted, not certified. No code or test execution.


## Cycle 43 — classification reconciliation
DOC-07 and LMF-03 headings aligned to the latest reviewed classification PARTIAL in FUNCTIONAL_PARITY_MATRIX.md cycle 36. Historical defective behavior/evidence retained as history, not current implementation. This heading update does not reverify source bodies or certify parity. Current backend delta still pending.

## Cycle 47 — source-derived contract refinements (no new canonical IDs)

Source pin for Next, React and Flutter comparisons: b8450b7395399d600e5b696bb321bdf8ed6b7f59. Exact SHA and source path in SOURCE_COVERAGE_MATRIX.md; historical LMF v10 source c82a6aec510ccc15d42938a7028278fb06f065d9 at e74ea0b34fc29bbdd104f487553561bd1290413c. The following refine existing rules, not implementation or policy approval. Existing 65 IDs and phases retained. Money uses signed minor units and explicit currency; rates/quantities use exact decimals, explicit scale and approved rounding; unknown distinct from observed zero. Test examples are independent synthetic behavior cases.

| Existing rule / target | Evidence / observed behavior | Required contract refinement and acceptance |
|---|---|---|
| BR-01, BR-13 — P3-C01/P4-C03 | Next useStrategy, 74–199, blob bda50280; React 1f5ef90b. Transfer with destination only falls back to deposit; undo recomputes amount; task state toggled separately. | Input authenticated owner, strategy version, step/period, operation key, owned accounts, immutable original posting ID for reversal; output posting group and task revision atomically. Transfer must have two distinct accounts and exact equal-opposite legs; missing source => 422, stale/duplicate conflict => 409 except same idempotent replay. Undo reverses original signed amounts, not recalculated forecast. Reject nonpositive amount, missing predecessor or step. Synthetic: change forecast after execution, undo must restore original balance; retry/concurrency produce one effect, rollback task on posting failure. Dependencies BR-02/05, G-01/G-02. |
| BR-06, BR-10, LMF-10 — P3-C05/C08/C12 | useBudget 90–204, b8497269; React 2cbe167e. Fixed/percentage expected-income target; allocated less spent and debt commitments. | Input explicit period, income evidence/forecast basis, owned allocation, settled outflows and outstanding commitments; output target, actual spent, remaining and completeness. Percentage is a configured policy, not hardcoded owner values. Available = allocated minus distinct spent minus outstanding nonoverlapping commitments; never deduct same paid installment twice. Missing input => unknown, invalid period/currency => reject. Synthetic: commitment already posted as spend; assert once-only deduction; zero/negative remaining allowed and labelled; rounding policy explicit. BR-01/03/07, CON-05/12. |
| BR-08, BR-17 — P3-C07/C06 | useGarage 23–132, 048a1e1f; React 8f82ff6d. Vehicle fund upsert and annualization; deletion removes linked fund balances. | Input owned vehicle/fund IDs, version, normalized recurring cost lines and operation key; output linked fund revision or archived relationship. Annual target = sum of normalized annual expenses, currency minor units rounded at declared boundary; unique active link, no duplicate costs. Archive/release reservation via canonical command, preserve past balances and postings; 409 on stale revision; 422 on invalid unit/frequency. Synthetic: delete a funded vehicle, ledger history and owned wealth conserved; repeat sync no duplicate allocation. BR-03/07/01, CON-04/05. |
| BR-09, LMF-14 — P4-C01 | useAssets e782e5fa, useCryptoPrices 4994ce32; historic absent values coerced by asset hook. | Input instrument identity, exact quantity, dated quote/FX and evidence scope; output nullable value, timestamp, currency and staleness. Quantity times price times dated FX; no zero placeholder or live label without quote evidence; reject incompatible units and expired data for qualification. Synthetic missing quote, stale FX, genuine zero, duplicate instrument request; preserve last verified data and error. DOC-08/LMF-06. |
| BR-20, PL-01 — P5-C05/C13, prerequisite to writes | SyncContext 159–310, ef16e2ad, React 0c50725b. Dirty flag and timestamps choose whole snapshot; conflict override and restore lack staged validation. | Input authenticated owner/device, schema version, manifest/digest, expected server revision, operation key; output staged diff or durable revision/conflict. Never treat client clock as authority; same timestamp/different digest conflict; no implicit overwrite or cross-owner import. 409 conflict, 422 invalid schema, 403 unauthorized; atomic rollback. Synthetic out-of-order clocks, revoked device, corrupt archive, concurrent local/cloud edits; no partial apply. BR-01/02, CON-17. |
| MOB-01/02/04/05/06 — P5-C01/C02 and G-04 before exposed consumer | useAuth 52ce02b7, React 81c843b0, apiClient b5ce6813, config 982e4e10. Mock login/OTP and client-held token; versioned path mismatch. | Input server-validated credential/challenge, device and scope; output server-issued expiring token or generic error; deny local/mock credential as authority; no OTP disclosure or unauthorized replay. Explicit versioned routes and response contract; 401/403 appropriately, safe bounded error. Synthetic expired/revoked credential, mock challenge, foreign object, limited token, non-JSON download error. No live auth bypass. |
| MOB-07 — P5-C09, G-04 | useSmartCapture f69a14c5 / React 015ba0c. Legacy process expects an already-created transaction. | Input owner, bounded text, explicit provider consent, operation key; output nullable typed draft, source and validation, never posted transaction. Confirm exact draft revision through canonical ledger command. Invalid/unknown fields => review or 422; unauthorized => deny before external call. Synthetic no consent, malformed extraction, replay and stale confirmation; no direct posting. CON-16. |
| MOB-09/10/11, LMF-17 — P5-C06/C07, G-04 | Flutter channel, permission and registration sources 7e748070, bb93bfc2, 72fec069, 4c6fc74e; Next NotificationContext f88eab5d; v10 alerts/todo/activate. | Input authenticated owner/device/allowed channel, minimal token metadata, preference and occurrence ID; output authorized subscription/registration/delivery or denial. OS permission and server consent independent; channel set is intent not success; acknowledge/clear inbox display does not erase alert history. Scope server-derived, recheck preferences on delivery, redact logs. Synthetic foreign tenant/support channel, revoked device, opted out, duplicate notification and read/clear; no payload leak or duplicate effect. CON-18. |
| MOB-13, MOB-06 — P5-C11/C02 | Flutter support 813c920f, assets 17dec983, transactions d7a7c9ad, circuit 68a3b095. | Input owner/staff role, scoped ID, transition and version; output typed paginated resource/error. Bound page/filter, sanitize errors including stack traces, retry only safe operations with idempotent commands; invalid state => 409/422, unauthorized => 403. Synthetic unauthorized status change, cross-owner list, ambiguous timeout after mutation; no duplicate. |
| LMF-01/DOC-05/07, LMF-15/16, LMF-18 — P1 owner / P2-C01/C05 / P4-C02/C04 / P5-C08 | v10 importScanItem/listDocs, rpGoalsCalc, e1Save. | Preserve explicit pending review vs success, per-source failure, bounded listing, no implicit confirmation. Pure scenario input/outputs; changes to saving/return/cost are isolated assumptions, not durable state; report publish atomically with authorized snapshot and no overwrite. Synthetic pending payroll review, listing failure, repeated scenario computation with unchanged state, concurrent same-name report; exact reviewed evidence required before reuse. Existing P1 scope remains closed; change requests only with P1 owner. |

No new source-derived standalone rule was established in this increment; do not infer none exist in the residuals. P0.11 must re-evaluate these findings before affected packages, preserve existing classifications until implementation and assertions are verified. No personal data or raw source copied.

## Cycle 47 — known domain representation (18/18)

Representation is not completeness of all possible rules, verified policy or implementation. All known requested domains have canonical rule anchors; newly discovered rules must extend this index and the backlog. Opportunity-first support and risk discipline remain primary; financial goal tracking is optional, no automatic live execution.

| Domain | Existing canonical anchors | Phase |
|---|---|---|
| Document acquisition | LMF-01/02/03 DOC-01–05,07 | P1 owner / P2 |
| Reconciliation | BR-04/05 LMF-04/05 DOC-09 | P2 |
| Evidence and provenance | LMF-06 DOC-08 | P2 |
| Accounting | BR-01/02/03 LMF-07 | P3 |
| Wealth / assets | BR-09/11 DOC-08 LMF-16 | P2/P3/P4 |
| Budget and sinking funds | BR-06/07/08/17 LMF-10/11 | P3 |
| Income and savings | BR-16 LMF-08/09 | P3 |
| Debt and credit | BR-10 LMF-12 | P3 |
| Employment competencies | LMF-13 DOC-07 | P1/P3 |
| Tax | BR-15 PL-03 | P5 |
| Financial markets | LMF-14 BR-09 | P4 |
| Strategy and arbitrage | BR-13/19 LMF-15 PL-02 | P4 |
| Projections | BR-12/18 LMF-16 | P4 |
| Risk | PL-02 LMF-15 | P4 |
| Alerts | BR-14 LMF-17 MOB-09/10/11 | P5 |
| Reporting | LMF-18 | P5 |
| AI assistant | LMF-19 MOB-07 | P5 |
| Platform | PL-01 BR-20/21 MOB-01–13 | P5 |

## Cycle 47 — concurrent P2 source/decision reconciliation

Publication-time source delta at 79022e8c004c2d1f64da3ba61445008d846c5569: 11 added/changed scoped backend paths compared with 924f89c8f5d2e038ed8ce43143b62afa46e80edc, 11 new distinct residual SHA not already in the cycle snapshot register. Earlier 1539/8358 selected scope and 1715 residual blob counts refer to 0797032 snapshot, not this publication HEAD. Updated total open distinct blob IDs: 1726. No body or test review inferred from new path inventory.

Concurrent owner approvals preserved from CONTRACT_CONSISTENCY_REVIEW.md at publication HEAD: CON-02/03/04/10/20/21 are approved product policies (six of 22); G-01/G-02 policy approved; technical gates and remaining 16 entries not closed. P2 evidence only, P3 sole definitive posting authority; actual inclusive statement intervals, acquisition/known time distinct from competence, missing document not proof of unpaid salary, unknown due date not overdue. Owner decisions supersede prior proposal language; no implementation or parity acceptance claimed. See P2_PROGRESS.md and P0_PROGRESS.md for independent implementation/CI evidence.

P2 has already begun foundation work; apply the P0.10 intake gate now before accepting affected packages or reusing the new interfaces. The gate is not retroactive invalidation of independently recorded implementation/CI evidence. P0.11 and P2 owner coordinate review; no unrelated work blocked.

## Cycle 59 — current QA classification transition

At 3a32c9b3cb8d049cca109288a7214598a292bc73, BR-05 DIVERGENT -> PARTIAL, DOC-09 ABSENT -> PARTIAL, LMF-04 ABSENT -> PARTIAL. The owner's instruction to proceed with the C59 reconciliation of these three proposed changes is taken as authorization for updating QA classifications only; no owner milestone, package acceptance, product policy or deployment gate changed. Historical findings remain pinned and not erased. Current counts {"PARTIAL":52,"ABSENT":8,"DIVERGENT":3,"DEFECTIVE":2}; 65 IDs unchanged. No IMPLEMENTED_TESTED promotion.

C59 evidence pin 3a32c9b3cb8d049cca109288a7214598a292bc73, [CI 46310500476](https://github.com/Rhaegal222/VaultFlow/actions/runs/46310500476), job 141495571052: 270 passed, 1190 assertions, one notice, PostgreSQL 17.12. Exact test bodies reviewed and observed passing: ReviewedSalaryPayrollLinkTest f531fbbccd55c4aba827c7268afccce6ee079ba3 (late link, wrong competence/foreign owner, replay, current source invalidation); SalaryReceiptAllocationTest b89ee0936fcdbdee0d5a623f81a5993abfa386f4 (partial/full, capacity, replay/reverse, source invalidation, no ledger, mutual role exclusion); ObservationRegistryTest bd4b9fc4b12205c95a38eb6c82aa33f96710d996 (effective/known cutoffs, unknown/zero, withdrawal, conflicting replay, foreign asset). Legacy ambiguous-candidate test still PASS. No new tests executed by QA.

- BR-05: C54–57 shared reciprocal policy and staged/legacy matching; nearest-wins replaced and ambiguity test observed PASS. Historical legacy flags, mutable writers, policy scope and reversal remain.
- DOC-09: C58–59 salary kernel, declared obligation registry, confirmed payroll link, explicit whole-credit allocation and current projection observed PASS; historical cutoff, automated authoritative qualification, multi-obligation split and concurrency remain.
- LMF-04: C58–59 independent expected/documented/allocated values, explicit partial and full allocation, replay/reversal, current invalidation and cross-role exclusion observed PASS; historical and coverage integration remain.

C59-01: current salary projection (23ec30aafad11c6d2923f562e8598cff24603356) labels reviewed allocations only, unknown coverage and overdue=false, invalid active evidence => requires_review/null amounts. It does not measure all actual receipts or provide historical reconstruction; C58-01 remains open and C58-02 partially mitigated by separate reviewed allocation basis. Zero payroll target has residual zero but current matching_status unmatched (pure policy matched); explicit zero-settlement convention and consistent tests needed, no invented receipt. C59-02: allocation writer (cfa44d759ed11084a4fcc94856caab44041f49ca) allows whole positive current canonical credits, owner/document locks, operation digest, capacity, unique active movement, append-only reversal; current payroll link and expectation required. Migration 4c6020dca0a8a7fd3037f59b3a96219dfed486eb uses simple FKs for obligation revision, payroll link and movement; service enforces lineage, not full composite database enforcement. Cross-role mutual exclusion verified sequentially; concurrent competing role, owner/revision FK, forced rollback, post-confirm stale evidence and multi-obligation reviewed split require tests. C59-03: ObservationRegistry 1f7c1cb870ef688213e5a317935184520775aee2 with migration 046029fa667fa5036e6efc8f4b99ba586b6bc966 implements declared asset observations and dual cutoff, exact decimal normalization, append-only revisions/withdrawal, no fabricated verified_at. Source UUID is caller declared; currency format only, no source registry, verified/provider authority, ranking, freshness, discrepancy, pin, FX or valuation. Strict qualification consumers must reject unverified assumptions. Historical selection after withdrawal is per stream, not source-wide selection. C59-04: payroll link migration e475ee14103055b8237cb7849bd01cf002552026 composite owner/document/extraction FKs and unique extraction/version; retention service 133b8ca85b988a71ab82666eddcf0a8c7c5d32d5 blocks deletion of historical confirmed documents. Actual downstream retention/owner deletion, corrected-revision replay and concurrency not tested here. These are scoped static gaps, not confirmed failures or exploits.
