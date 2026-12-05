# VaultFlow — Project Feature Catalog

GUARD-04 initial product index, 2026-11-30. Source pin 44a44fe91c7a2b2637d0531596e35624db90d570. This index consolidates existing IDs rather than replacing their definitions. 65/65 unique IDs, all have source and requirement; 56 assigned to explicit P2–P5 packages and nine assigned to P1 existing plan. Primary domain grouping is Guardian navigation, not a change in package ownership. Cross-domain references below are intentional. The historical catalog parity label is not a new verification or a statement of current implementation. Design status for canonical rows is SPECIFIED (mixed historical behavior and proposed corrections; explicit approval only where canonical decision records establish it). No blanket approval of historical behavior, no new IDs.

Sources: [docs/backend/BUSINESS_RULES_CATALOG.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/BUSINESS_RULES_CATALOG.md) (blob b7d35b53db5cbcb2b3d31bdc65185279fec91006); [docs/backend/CANONICAL_BACKLOG.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/CANONICAL_BACKLOG.md) (blob 1adb9750d0cdb296d2238e72c4e1d2f781692ecb); [docs/backend/CONTRACT_CONSISTENCY_REVIEW.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/CONTRACT_CONSISTENCY_REVIEW.md); [docs/backend/P0_11_RULE_ACCEPTANCE_LEDGER.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/P0_11_RULE_ACCEPTANCE_LEDGER.md). Detailed proposed contracts and source locators remain in the canonical catalog. Full QA/API/client availability mapping belongs to GUARD-05.

## 1. Canonical requirement index by product domain

### A — Document acquisition

P1.13 owner-approved medical administrative-only extension and labelled contract/CU/fiscal/loan adapters separately indexed below; no universal layout claim.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| DOC-01 | P1 existing plan | Extract positioned text, group by vertical tolerance, sort by horizontal position; preserve page boundaries. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.lines, BP.pages. |
| DOC-02 | P1 existing plan | Identify opening/closing balances and printed debit/credit totals; detect columns from totals, join wrapped descriptions, preserve booking/value dates; signed cents; validate exact totals and closing balance before accepting. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.parse. |
| DOC-03 | P1 existing plan | Detect institution and statement sections; extract period and cash summary, locate credit/debit/balance columns per page; parse split dates and descriptions, validate each running balance and aggregate totals; reject incomplete rows. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; TR.isTR, TR.parse. |
| DOC-04 | P1 existing plan | Extract instrument identifier and signed decimal quantity, distinguish trades, savings plans, interest, dividends, refunds, taxes and card payments; cash/custody/MMF summaries separate. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; TR.trade, TR.cat. |
| DOC-05 | P1 existing plan | Owner/account scoped document digest, stable bank reference when available, preserve duplicate identical legitimate rows, reconcile overlapping statement periods; changed statements require review. Redact logs, not canonical evidence; no weak hash or personal name rules. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.clean, BP.hash, mergeStmts, importBP, importTR. |
| DOC-07 | P1 existing plan | Text or bounded OCR, distinguish CU, regular and additional payroll, strict competence and employer, extract gross/net/deductions/rounding, contributions, withholding, leave and hours; unknown values nullable; review before confirmation. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; importBusta, renderPdfImages, validateBusta, docPeriod. |
| LMF-01 | P1 existing plan | Single ingestion entry; type from trusted content/metadata; content hash scoped to owner; version/reimport changed files; review unknown types; no path-only dedup. | PARTIAL | docs/backend/FEATURE_MATRIX.md; docKind, docDetect, docImport, docStatus, regMark. |
| LMF-02 | P1 existing plan | Separate adapters; accounting/value dates, signed movements, opening/closing balances and printed debit/credit totals; exact reconciliation before posting; overlaps dedup without deleting legitimate repeats. | PARTIAL | docs/backend/FEATURE_MATRIX.md; BP.parse, TR.parse, pages, lines, mergeStmts. |
| LMF-03 | P1 existing plan | Text and bounded OCR/image fallback; employer + competence + payment kind incl extra salary; gross, deductions, adjustments, net, hours, leave, cumulative fields; review unconfirmed extraction; no real records in tests. | PARTIAL | docs/backend/FEATURE_MATRIX.md; importBusta, renderPdfImages, validateBusta, docPeriod, confirmBusta. |

### B — Reconciliation and reliability

Cross-reference E payroll and F valuation; G-01 P2 evidence vs P3 posting.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-04 | P2-C01 | Bank profiles, date/value date, decimal separators, signed or debit/credit amounts, categories, duplicates; use proper CSV parser; reject invalid dates and ambiguous amounts; idempotency scoped to account. | PARTIAL | docs/BUSINESS_RULES.md; features/transactions/application/importService.ts. |
| BR-05 | P2-C02 | Opposite directions, distinct owned accounts, default three-day window and one-cent tolerance; unique match; atomically reconcile both legs; exclude from cash flow without double posting. Existing TransactionTransferMatchingService to compare. | PARTIAL | docs/BUSINESS_RULES.md; features/transactions/application/transferMatching.ts. |
| DOC-08 | P2-C06 | Derive valuation from statement balances and linked observations; quantity x quote uses older effective date; select by explicit policy, track source, freshness, discrepancies, pins and supersession; distinguish absent from zero. Keep contractual due, payslip net and actual receipt separate. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; reg, incObs, reliab. |
| DOC-09 | P2-C04 | Unique explicit competence then unique amount/window; no cross-employer or reused payment; preserve manual decisions; distinguish ambiguity, mismatch, missing evidence and overdue with confirmed coverage. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; payMatch, reconRow, reconAll. |
| LMF-04 | P2-C04 | Explicit competence first, then unique amount/date candidate in configurable window; ambiguous requires human review; no reuse across periods; support split payments and multiple employers; compare confirmed slip, bank credit and contractual expectation. | PARTIAL | docs/backend/FEATURE_MATRIX.md; explicitComp, compFromDesc, payMatch, reconRow, reconAll. |
| LMF-05 | P2-C03 | Distinguish uncovered period from missing payment; union intervals without gaps; configurable statement cadence; no inference of zero from missing data. | PARTIAL | docs/backend/FEATURE_MATRIX.md; fullMonths, bpGaps, docCoverage, periodBlock. |
| LMF-06 | P2-C05 | Version observations by entity, source, effective date and ingestion time; confidence, verification, freshness, discrepancy acknowledgement; preserve audit trail; derive current values reproducibly. | PARTIAL | docs/backend/FEATURE_MATRIX.md; cleanObs, reg, reliab, addObservation, confirmValue, useVerified, linkSource. |

### C — Accounting and wealth

Cross-reference B, D; liabilities and reserves not double-counted.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-01 | P3-C01 | Deposit/withdraw/set/transfer deltas; propagate corrections to later open months; global balance from latest period; fixed precision; reject same-account transfer; conserve funds. | PARTIAL | docs/BUSINESS_RULES.md; services/finance/balanceEngine.ts. |
| BR-02 | P3-C02 | Carry prior December into January; initialize periods; finalized periods immutable; interest idempotent; version legacy migration. | PARTIAL | docs/BUSINESS_RULES.md; context/FinanceContext.tsx; services/financeService.ts. |
| BR-11 | P3-C09 | Actual income/expense, category spending, savings rate, net worth, historical snapshots; exclude internal transfers and virtual fund double count; preserve undefined ratios. | PARTIAL | docs/BUSINESS_RULES.md; features/analytics/application/useAnalytics.ts. |
| BR-10 | P3-C08 | Initialize remaining debt, record payment and installment count, aggregate active commitments; validate amounts and amortization, idempotent payments. | PARTIAL | docs/BUSINESS_RULES.md; features/debt/application/useDebt.ts. |
| LMF-12 | P3-C08 | Outstanding receivable minus repayments; compare ledger valuation; daily balance weighted interest, realized vs estimated gross/net, configurable rates/tax; avoid double count. | PARTIAL | docs/backend/FEATURE_MATRIX.md; credStats, interest. |

### D — Financial management

Cross-reference H strategy workflow and E income; no goal prerequisite.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-03 | P3-C03 | Normalize weekly 52/12, biweekly 26/12, monthly, quarterly /3, semiannual /6, annual /12, biennial /24; reject unknown frequencies. | ABSENT | docs/BUSINESS_RULES.md; shared/utils/index.ts. |
| BR-06 | P3-C05 | Monthly recurring variable categories and subscriptions; reconcile planned versus actual costs. | PARTIAL | docs/BUSINESS_RULES.md; features/budget/domain/logic.ts. |
| BR-07 | P3-C06 | Sum allocations; next eligible month; enforce unique fund-period allocation under concurrency. | ABSENT | docs/BUSINESS_RULES.md; features/funds/domain/logic.ts. |
| BR-08 | P3-C07 | Annual/monthly vehicle tax, insurance, inspection, maintenance; generate fund items with frequency and essential flag; avoid duplicate cost accounting. | PARTIAL | docs/BUSINESS_RULES.md; features/garage/domain/logic.ts. |
| BR-17 | P3-C06 | Allocation uses explicitly owned source and destination; no implicit first account fallback; fund ledger and asset movement atomic; unique fund-period; deletion preserves accounting history. | ABSENT | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/funds/application/useFunds.ts. |
| DOC-06 | P3-C04 | Rule-based categories with configurable precedence; transfer candidates need ownership evidence; recurring installment grouping by provider, amount and interval; ambiguous group review; unknown remaining balance not zero. | PARTIAL | docs/backend/DOCUMENT_SOURCE_AUDIT.md; BP.categorize, BP.plans. |
| LMF-07 | P3-C04 | Manual override > accepted AI > deterministic rules; exclude internal transfers and trades from ordinary cash flow, refunds reduce expenses; actual vs expected distinct. | PARTIAL | docs/backend/FEATURE_MATRIX.md; movs, monthStats, merchant, aiCategorize. |
| LMF-08 | P3-C11 | Average complete observed months, configurable sample and horizon; fallback only explicitly labeled estimate; savings ratio null without income. | PARTIAL | docs/backend/FEATURE_MATRIX.md; measuredSaving, monthStats. |
| LMF-10 | P3-C12 | Configurable allocations, residual transfer target, tolerance bands, checklist; no hardcoded personal limits; distinguish expected and actual. | PARTIAL | docs/backend/FEATURE_MATRIX.md; protocol, payday. |
| LMF-11 | P3-C13 | Normalize merchant; recurring amount/gap tolerances; annualize recurring costs; coverage-aware possible cancellation; weekly cash monitoring; new installment detection. | ABSENT | docs/backend/FEATURE_MATRIX.md; merchKey, subs, cashWeeks, newPlans, BP.plans. |

### E — Employment and pay

Cross-reference DOC-07, DOC-09, LMF-03/04 and P1.13; distinct competence/due/receipt.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-16 | P3-C10 | Separate competence and payment month; configurable lag and employment validity; actual zero differs from unknown; extra salary schedule only in forecast; monthly receipt state not global. Annual total from 12 explicit periods. | PARTIAL | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/income/application/useIncome.ts. |
| LMF-09 | P3-C10 | Expected vs paid, cumulative differences, observed payment-day average; configurable deadlines, exceptional payments and recurring income; late only when due and evidence supports it. | PARTIAL | docs/backend/FEATURE_MATRIX.md; salary, salaryLate, incomeCal, payday. |
| LMF-13 | P3-C14 | Latest verified leave/permission balance, separate units, yearly usage and illness, manual override provenance; extend for severance and annual certificates. | PARTIAL | docs/backend/FEATURE_MATRIX.md; leave, validateBusta. |

### F — Markets and instruments

Cross-reference DOC-08, PL-02; provider evidence and FX authority remain separate.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-09 | P4-C01 | Simple monthly yield and yearly projection; crypto quantity times price, gain/loss, null percentage for zero basis, unknown price not zero. | PARTIAL | docs/BUSINESS_RULES.md; features/assets/domain/logic.ts. |
| LMF-14 | P4-C01 | Provider adapters, instrument identifiers, quote time/currency, FX conversion, stale and error states; do not infer real-time from cache alone; 52-week high and drawdown. | PARTIAL | docs/backend/FEATURE_MATRIX.md; getQuote, fetchYahoo, fetchTradegate, fetchTwelve, fetchFx, cached, quoteEur. |

### G — Planning and financing

Cross-reference PL-02, BR-10, LMF-12; loan and bond cashflow, discount and arbitrage are not certified by projection helpers.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-12 | P4-C02 | Historical trends, scenario month-zero signed costs, monthly cash flow, first target crossing, fund completion and debt payoff. Compare GoalProjectionService; avoid claiming statistical confidence without validated assumptions. | PARTIAL | docs/BUSINESS_RULES.md; features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts. |
| BR-18 | P4-C02 | Suggested starting balance from canonical net worth, explicit scope and as-of date; owner-scoped scenario CRUD and horizon validation. | PARTIAL | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/funds/application/useGoals.ts. |
| LMF-16 | P4-C02 | Effective monthly return, signed dated costs, scenario thresholds, reserve exclusions, assets/credits inclusion explicit; projection not guarantee; no personal parameters. | DIVERGENT | docs/backend/FEATURE_MATRIX.md; simulate, projectAll, goalStatus, carFund, totals. |

### H — Strategies and investing

Cross-reference PL-02 for backtest, portfolio, risk and execution; strategy family scope below.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-13 | P4-C03 | Standard income, funds, lifestyle, surplus, custom amounts; ordered tasks; monthly and annual progress keyed by actual strategy steps and period. | PARTIAL | docs/BUSINESS_RULES.md; features/strategy/domain/logic.ts. |
| BR-19 | P4-C03 | Versioned strategy import/export, validate supported version, bounded JSON, step types and amount sources, fresh IDs, order, no completed state imported; remap owned account/fund identifiers; no automatic execution. | PARTIAL | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/strategy/domain/strategyImport.ts. |
| LMF-15 | P4-C04 | Scheduled contributions, overdue status, allocation totals, extras; configurable drawdown threshold, budget cap, monthly frequency, eligibility, no automatic orders. | PARTIAL | docs/backend/FEATURE_MATRIX.md; pacStats, nextPac, next15, triggerState, effDD. |

### I — Opportunity intelligence

PL-02 anchors P4-C05; universal extensibility is additionally specified in architectural contracts below.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| PL-02 | P4-C05 | Preserve dated bond/loan cashflows, taxes/costs, discounting, stress tests, eligibility, portfolio, risk gates, FOMO, strategy registry and backtest; verify API and paper execution gaps. | PARTIAL | docs/backend/FEATURE_MATRIX.md; Laravel FinancialPlanning, Trading. |

### J — Risk management

Cross-cutting: PL-02 / P4-C05, LMF-15, BR-12, LMF-16; risk gate, decision discipline, liquidity and stress. No independent new rule ID assigned.

### K — Tax

G-03 authoritative fiscal result, not a generic rate assumption.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-15 | P5-C12 | Progressive brackets, effective rate, tax deadlines, payment and deductible records; replace blanket credit assumptions with dated jurisdiction rules. | PARTIAL | docs/BUSINESS_RULES.md; features/tax/application/useTax.ts. |
| PL-03 | P5-C12 | Version jurisdiction/year, bracket calculation, eligible credits, deadlines and annual document aggregation; never use hardcoded stale personal tax assumptions. | PARTIAL | docs/backend/FEATURE_MATRIX.md; Next useTax; Laravel TaxBracket, ReferenceDataService. |

### L — AI

Separate draft/review/post and read-only assistant; CON-16; no unauthorized external processing.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| MOB-07 | P5-C09 | Smart capture language option, structured validation and review | DIVERGENT | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| LMF-19 | P5-C10 | Read-only typed tools, owner scope, evidence labels, bounded queries, no hidden writes, no external processing without authorization. | DIVERGENT | docs/backend/FEATURE_MATRIX.md; askTools, askSend. |

### M — Reports, alerts, notifications

Cross-reference P3-C09, P4-C05; unknown evidence not zero, delivery separate from condition.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-14 | P5-C07 | Strict above/below thresholds, monthly allocation status, target reached, severity ordering; explicit evaluation year/month. | PARTIAL | docs/BUSINESS_RULES.md; features/strategy/domain/alertLogic.ts. |
| LMF-17 | P5-C07 | Single producer registry, deterministic IDs, severity, delivery dedup, preference, resolution and audit. | PARTIAL | docs/backend/FEATURE_MATRIX.md; Alert.list, Alert.deliver, newPlans, salaryLate. |
| LMF-18 | P5-C08 | One typed report model, complete/month/status presets, period filtering, source labels, explicit inclusion of sensitive fields; default redaction; all formats same values. | PARTIAL | docs/backend/FEATURE_MATRIX.md; rpOpts, rpModel, rpMd, rpDoc, rpTables, rpJson. |
| MOB-09 | P5-C06 | Owner/device scoped push token registration and revocation | PARTIAL | docs/backend/CANONICAL_BACKLOG.md; core/notifications/data/datasources/push_remote_datasource.dart. |
| MOB-10 | P5-C06 | Category preferences and delivery opt-out | PARTIAL | docs/backend/CANONICAL_BACKLOG.md; core/notifications/domain/models/notification_preferences.dart. |
| MOB-11 | P5-C06 | Real ownership validation, minimal allowlisted payloads; do not port placeholder always-true validation | DEFECTIVE | docs/backend/CANONICAL_BACKLOG.md; core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart. |

### N — Platform

G-04; cross-reference MOB-09–11 and client phase; device credentials and scope.

| ID | Owner | Canonical requirement (existing source audit) | Historical parity | Source locator |
|---|---|---|---|---|
| BR-20 | P5-C05 | Authenticated push/pull, durable idempotency, version preconditions, explicit conflicts and retry; truncated base64 is not integrity hash; use canonical SHA-256 if needed. | ABSENT | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/sync/application/syncService.ts. |
| BR-21 | P5-C04 | Server-side entitlement checks by owner, active state and expiry; revoke stale cache on logout/error; subscription/cancel via verified provider events; default deny premium. | ABSENT | docs/backend/SOURCE_REVIEW_INCREMENT.md; features/subscription/application/subscriptionService.ts. |
| MOB-01 | P5-C01 | Device-scoped session identity and expiry | PARTIAL | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-02 | P5-C01 | Revoke access and associated refresh credentials; local logout cannot guarantee server revocation | DEFECTIVE | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-03 | P5-C03 | Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance | ABSENT | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-04 | P5-C01 | Password recovery contract, verify reset code if supported; never disclose OTP | PARTIAL | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-05 | P5-C02 | Server-side authorization, permission response contract | PARTIAL | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-06 | P5-C02 | Consistent response envelopes, versioned paths, bounded pagination and owner scope | PARTIAL | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-08 | P5-C05 | Offline access is local only, never grants server privileges; sync conflict and replay controls | PARTIAL | docs/backend/CLIENT_VARIANT_REVIEW.md; Flutter contracts in docs/backend/CLIENT_VARIANT_REVIEW.md. |
| MOB-12 | P5-C11 | Profile and avatar operations currently unimplemented; private validated uploads | PARTIAL | docs/backend/CANONICAL_BACKLOG.md; features/profile/data/datasources/profile_remote_datasource.dart. |
| MOB-13 | P5-C11 | Own issues, authorized staff management, filters, bounded cursor pagination and status transitions | ABSENT | docs/backend/CANONICAL_BACKLOG.md; features/support/data/datasources/support_remote_datasource.dart. |
| PL-01 | P5-C13 | Versioned sync conflicts, idempotency, entitlements, authorization, token lifecycle and notification preferences; verify client contract requirements, no UI work. | PARTIAL | docs/backend/FEATURE_MATRIX.md; React/Next sync, subscription, auth; Flutter domain. |

### O — Clients and UX

Cross-cutting client requirements from BR/LMF/MOB/PL and historical source audits; no client phase approval inferred. UX acceptance remains separate.

### P — Operational reliability

Cross-cutting P0/P6 acceptance, C73, G-01–04, security, migration, restore, CI and release gates; not additional financial rule IDs.

## 2. Product scope outside or broader than individual rule rows

These are navigational scope records, not invented rule IDs, not approved implementation packages. SPECIFIED indicates documented design; APPROVED indicates explicit owner decision in cited source; HISTORICAL_CANDIDATE and PROPOSED do not authorize development automatically. All are UNVERIFIED by this cycle; no new tests or parity promotions.

| Capability / obligation | Design classification | Existing anchor / source | Remaining catalog work |
|---|---|---|---|
| Medical certificate ingestion, administrative absence dates, local processing, review; no diagnosis or automatic payroll adjustment | APPROVED | P1.13, P1_PROGRESS, backlog scope extension | P3-C14 consumption and C73; no new ID |
| Other labelled document adapters: employment contract, CU, fiscal and loan | SPECIFIED / supported scope recorded | P1.13, P1_PROGRESS | Layout variant, extraction/review integration; do not imply universal official-form compatibility |
| Generic opportunity discovery without goals | SPECIFIED architectural invariant | Universal Opportunity Model, Opportunity First, PL-02 / P4-C05 | Audit explicit discovery-without-goal tests and provider registry |
| Extensible domain adapters, baseline counterfactual, typed incremental streams, evidence, uncertainty, costs, risks, eligibility, timing, reversibility | SPECIFIED architectural contract | Universal Opportunity Model, PL-02 / P4-C05 | Audit whether package acceptance covers extensibility and comparison across domains |
| Normalize, verify, compare, qualify, alert, prepare, approve, execute, reconcile, learn; expiry and measurement | SPECIFIED architectural contract; execution restricted | Universal Opportunity Model, PL-02 / P4-C05, LMF-17, G-04 | Trace durable lifecycle and end-to-end coverage; no live activation |
| Licensed data adapters and immutable point-in-time snapshots; asset-specific opportunity evaluation | SPECIFIED future slices | Opportunity First; BR-09, LMF-14, PL-02 | Verify actual supported providers and data entitlement |
| Paper execution, independent risk/eligibility and controlled live authorization | SPECIFIED future slices; live operation not authorized | Opportunity First, PL-02 | Distinguish implemented, paper and proposed; live requires separate gates and explicit authorization |
| Trend following, momentum, swing, mean reversion, pairs, options/futures/funding, cash-and-carry, market making, HFT | PROPOSED / scope to verify, not automatically mandatory | Guardian mandate domain H; PL-02 broad anchor only | Find dedicated strategy specifications and approval evidence before assigning support or scope |
| Cold start and historical reacquisition without development dataset | APPROVED | C73, P6-C06, #6, #31 | End-to-end verification, not real data deletion |
| Platform operational reliability: backup/restore, migration, monitoring, performance, worker/scheduler, release | SPECIFIED | backend goal, completion report, P6 progress/release gate, PL-01 | Link exact gate and acceptance tests; no production readiness inference |
| Web/mobile/desktop UX, accessibility, localization, offline behavior | HISTORICAL_CANDIDATE / phase-specific scope to verify | client variant audit, historical branches, Guardian mandate O | Recover approved client roadmap and UI acceptance; no premature client implementation |
| README commercial model, Expert Link, professional export, named plans/ads | HISTORICAL_CANDIDATE except existing report/export anchors | README; LMF-18, BR-21, PL-01 | Verify current approved monetization/feature policy; no price or plan approval inferred |

Sources: [docs/backend/P1_PROGRESS.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/P1_PROGRESS.md); [docs/UNIVERSAL_OPPORTUNITY_MODEL.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/UNIVERSAL_OPPORTUNITY_MODEL.md); [docs/OPPORTUNITY_FIRST_ARCHITECTURE.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/OPPORTUNITY_FIRST_ARCHITECTURE.md); [docs/backend/C73_COLD_START_REACQUISITION_ACCEPTANCE.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/C73_COLD_START_REACQUISITION_ACCEPTANCE.md); [docs/backend/BACKEND_COMPLETION_REPORT.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/docs/backend/BACKEND_COMPLETION_REPORT.md); [README.md](https://github.com/Rhaegal222/VaultFlow/blob/44a44fe91c7a2b2637d0531596e35624db90d570/README.md).

## 3. Review queue (not confirmed omissions)
- PL-02 is broad; compare full universal opportunity lifecycle and extensible domain contract against P4-C05 acceptance, exact implementation and tests. The package row explicitly covers dated cashflows, backtesting, risk, approval and no live orders, but does not individually enumerate every universal lifecycle stage. This is a traceability question, not proof of missing implementation.
- P1.13 approved extension must remain visible outside the 65-ID denominator.
- Client scope and distinct strategy family approvals need dedicated source discovery; do not invent requirements or treat future candidates as approved.
- GUARD-05 to add independent design, implementation, verification, integration, API/client availability and blockers; no inference from historical parity.
- GUARD-11 remains gated; see [consolidation register](PROJECT_GUARDIAN_GUARD02.md). No merge, test execution, private access, new policy or duplicate issue in this catalog cycle.
