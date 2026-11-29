# Canonical backend implementation backlog

Pinned at ecda5e66e4cc6854f101701853ae671b17a994bd. Consolidates 60 previously recorded IDs without deleting source traceability. Additional platform scope below. Status partial is not proof of implementation parity. This register is authoritative for implementation sequencing; source audits retain detailed acceptance requirements.

| Phase | Workstream | Source IDs | Existing Laravel symbols | Gap |
|---|---|---|---|---|
| P1 | Document intake and bank/payroll parsing | LMF-01 LMF-02 LMF-03 DOC-01 DOC-02 DOC-03 DOC-04 DOC-05 DOC-07 | PdfTextExtractionService; PayslipExtractionService | Partial canonical parity; positioned extraction, registry, exact balancing, review and dedup implemented for supported scope; current P1_PROGRESS.md owns task acceptance |
| P2 | Reconciliation, coverage and provenance | BR-04 BR-05 LMF-04 LMF-05 LMF-06 DOC-08 DOC-09 | TransactionTransferMatchingService; StatementReconciliationService | Partial; canonical matching, coverage and evidence registry missing |
| P3 | Ledger, periods and recurrence | BR-01 BR-02 BR-03 | TransactionService; AssetService | Partial; canonical period closing and recurrence not verified |
| P3 | Budget, funds and vehicles | BR-06 BR-07 BR-08 BR-17 LMF-10 | CarExpenseService | Partial; atomic fund allocation and budgets missing |
| P3 | Income, savings and expenses | BR-11 BR-16 LMF-07 LMF-08 LMF-09 LMF-11 DOC-06 | TransactionService; PayslipAnomalyService; ExportDossierService | Partial; complete-month evidence, calendar, recurring expenses and categorization |
| P3 | Debts, credits and employment | BR-10 LMF-12 LMF-13 | DebtCarryCoverageService; Payslip model | Partial; repayment ledger, accrued/realized interest and employment balances |
| P4 | Valuation and market data | BR-09 LMF-14 | AssetCryptoPriceService; PortfolioSnapshotService | Partial; provider timestamps, FX, securities, instrument registry and provenance |
| P4 | Projections and reserve scenarios | BR-12 BR-18 LMF-16 | GoalProjectionService; WealthProjectionService; PortfolioSnapshotService | Partial; explicit rate semantics, exact money, horizon limits, historical observations |
| P4 | Strategies and opportunity execution safeguards | BR-13 BR-19 LMF-15 PL-02 | StrategyRegistry; OpportunityMonitor; trading domain | Partial; versioned import, PAC and paper execution; no live orders |
| P5 | Alerts, reporting and assistant | BR-14 LMF-17 LMF-18 LMF-19 MOB-07 | ExportDossierService; SmartCaptureService; FcmHttpProvider | Partial; canonical producers, review-only extraction and reporting privacy |
| P5 | Fiscal rules | BR-15 PL-03 | ReferenceDataService; TaxBracket | Partial; dated statutory computation missing |
| P5 | Platform, device auth, sync and entitlements | BR-20 BR-21 PL-01 MOB-01 MOB-02 MOB-03 MOB-04 MOB-05 MOB-06 MOB-08 | AuthService; TwoFactorService; API controllers | Partial; device lifecycle, QR challenge, sync, entitlements and contracts |

## Additional platform contracts

| ID | Source (Flutter) | Requirement | Phase |
|---|---|---|---|
| MOB-09 | core/notifications/data/datasources/push_remote_datasource.dart | Owner/device scoped push token registration and revocation | P5 |
| MOB-10 | core/notifications/domain/models/notification_preferences.dart | Category preferences and delivery opt-out | P5 |
| MOB-11 | core/notifications/security/notification_scope_validator.dart; notification_payload_sanitizer.dart | Real ownership validation, minimal allowlisted payloads; do not port placeholder always-true validation | P5 |
| MOB-12 | features/profile/data/datasources/profile_remote_datasource.dart | Profile and avatar operations currently unimplemented; private validated uploads | P5 |
| MOB-13 | features/support/data/datasources/support_remote_datasource.dart | Own issues, authorized staff management, filters, bounded cursor pagination and status transitions | P5 |

## Source traceability index

| Rule ID | Detailed source audit |
|---|---|
| BR-01 | docs/BUSINESS_RULES.md |
| BR-02 | docs/BUSINESS_RULES.md |
| BR-03 | docs/BUSINESS_RULES.md |
| BR-04 | docs/BUSINESS_RULES.md |
| BR-05 | docs/BUSINESS_RULES.md |
| BR-06 | docs/BUSINESS_RULES.md |
| BR-07 | docs/BUSINESS_RULES.md |
| BR-08 | docs/BUSINESS_RULES.md |
| BR-09 | docs/BUSINESS_RULES.md |
| BR-10 | docs/BUSINESS_RULES.md |
| BR-11 | docs/BUSINESS_RULES.md |
| BR-12 | docs/BUSINESS_RULES.md |
| BR-13 | docs/BUSINESS_RULES.md |
| BR-14 | docs/BUSINESS_RULES.md |
| BR-15 | docs/BUSINESS_RULES.md |
| LMF-01 | docs/backend/FEATURE_MATRIX.md |
| LMF-02 | docs/backend/FEATURE_MATRIX.md |
| LMF-03 | docs/backend/FEATURE_MATRIX.md |
| LMF-04 | docs/backend/FEATURE_MATRIX.md |
| LMF-05 | docs/backend/FEATURE_MATRIX.md |
| LMF-06 | docs/backend/FEATURE_MATRIX.md |
| LMF-07 | docs/backend/FEATURE_MATRIX.md |
| LMF-08 | docs/backend/FEATURE_MATRIX.md |
| LMF-09 | docs/backend/FEATURE_MATRIX.md |
| LMF-10 | docs/backend/FEATURE_MATRIX.md |
| LMF-11 | docs/backend/FEATURE_MATRIX.md |
| LMF-12 | docs/backend/FEATURE_MATRIX.md |
| LMF-13 | docs/backend/FEATURE_MATRIX.md |
| LMF-14 | docs/backend/FEATURE_MATRIX.md |
| LMF-15 | docs/backend/FEATURE_MATRIX.md |
| LMF-16 | docs/backend/FEATURE_MATRIX.md |
| LMF-17 | docs/backend/FEATURE_MATRIX.md |
| LMF-18 | docs/backend/FEATURE_MATRIX.md |
| LMF-19 | docs/backend/FEATURE_MATRIX.md |
| PL-01 | docs/backend/FEATURE_MATRIX.md |
| PL-02 | docs/backend/FEATURE_MATRIX.md |
| PL-03 | docs/backend/FEATURE_MATRIX.md |
| BR-16 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| BR-17 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| BR-18 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| BR-19 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| BR-20 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| BR-21 | docs/backend/SOURCE_REVIEW_INCREMENT.md |
| DOC-01 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-02 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-03 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-04 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-05 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-06 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-07 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-08 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| DOC-09 | docs/backend/DOCUMENT_SOURCE_AUDIT.md |
| MOB-01 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-02 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-03 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-04 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-05 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-06 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-07 | docs/backend/CLIENT_VARIANT_REVIEW.md |
| MOB-08 | docs/backend/CLIENT_VARIANT_REVIEW.md |

## Outstanding coverage
UI-embedded logic and historical unique variants are not exhaustively reviewed. The canonical backlog is usable for independent P1 work; append newly verified rules rather than restart the census. P0.10 remains open until file-level coverage is established; P0.11 remains open until every mapping has reviewed behavior and acceptance evidence. Historical privacy remediation is explicitly deferred by user as a deployment gate, not erased or marked complete. No client work or personal repository access.

P1 scope extension (2026-11-29): medical certificates as distinct document type under P1.13, minimal administrative absence dates only; local processing, unknown/ambiguous layouts reviewed. No clinical extraction or automatic payroll adjustment. Extensible document parser registry supports future types. See P1_PROGRESS.md for implementation evidence.


## Cycle 41 — operational implementation packages (proposed)

This section supersedes earlier coarse gap descriptions for sequencing. All 65 canonical IDs assigned exactly once as primary scope; P1's existing 15 task identifiers remain authoritative, no replacement numbering. P2-Cxx–P5-Cxx are proposed package IDs, not approved milestone renumbering. Priority is proposed impact, not an assertion of implementation completion. Evidence: FUNCTIONAL_PARITY_MATRIX.md cycles 36–40 (blob 67ac2aee48af0146e40132f9c800d6283d139a9b), BUSINESS_RULES_CATALOG.md, CONTRACT_CONSISTENCY_REVIEW.md. All packages OPEN until their owners verify acceptance. Existing P1 register records 11 completed, 2 tested, 2 in progress at inspection. Existing successful CI run 46300650345 is not all-rule acceptance.

### Shared interface gates (not extra canonical rules)

| Gate | Deliverable | Acceptance |
|---|---|---|
| G-01 | Posting port and expected salary obligation DTO, agreed before P2/P3 | P2 can stage evidence without posting; P3 implements port; no fake balance mutation; obligation distinct from observed receipt |
| G-02 | Versioned money/date/rounding/evidence/reservation conventions and policy decisions CON-02/03/04/10/21 | Explicit currency, exact settlement, known/effective cutoff, no duplicate reserve; approval of unresolved policies |
| G-03 | Fiscal quote/result port before P4 | Unknown required tax/cost blocks qualification; explicitly labelled assumptions only; P5 provides dated authoritative rules |
| G-04 | Coordination with P0.06 security owner | Reconcile existing fixes and avoid duplicate work; session, push, AI and error redaction issues linked to security ledger; deployment gates remain |

P1 dependency means relevant document contract accepted by P1 owner, not blanket permission to deploy. P2 import staging may precede P3-C01; actual posting requires P3-C01, preventing circular implementation dependencies. P4 qualification using authoritative fiscal results waits for P5-C12 where needed; G-03 supports development without pretending tax evidence exists. Security-critical remediation may be advanced independently with P0.06 owner.

### P1 — existing plan only

Primary rule IDs: DOC-01 DOC-02 DOC-03 DOC-04 DOC-05 DOC-07 LMF-01 LMF-02 LMF-03. Refer to P1_PROGRESS.md and P1_ACCEPTANCE.md; no duplicate implementation packages. Unsupported native layout and OCR cases fail closed. Medical certificates and other adapters retain existing P1.13 scope.

### P2–P5 packages

| Package | Phase | Proposed priority | Primary rule IDs | Prerequisites | Responsible component | Deliverable | Minimum acceptance tests |
|---|---|---|---|---|---|---|---|
| P2-C01 | P2 | critical | BR-04 | G-01 P1 | StatementImportApplication | Atomic bounded import, exact currency/amount, unique replay digest; preserve repeated rows and evidence; no posting before ledger port. | Replay, rollback, overlap, foreign account, repeated legitimate rows |
| P2-C02 | P2 | critical | BR-05 | P2-C01 G-01 G-02 | TransferMatchingPolicy | Unify reciprocal unique matching; explicit review for ambiguity/residual; lock and recheck both legs, no reuse. | Ambiguous candidates, currency, scoped IDs, concurrency, reversal |
| P2-C03 | P2 | high | LMF-05 | P1 | StatementCoverageService | Union accepted intervals per account; distinguish document availability from posted completeness. | Adjacent/gapped intervals, leap dates, revoked source, missing account |
| P2-C04 | P2 | high | DOC-09 LMF-04 | P2-C03 G-01 P1 | SalaryReconciliationService | Employer/competence/payment-kind allocations, split receipts, due and coverage independent; no reused bank movement. | Multi-employer, extra pay, partial receipt, unknown due, duplicate |
| P2-C05 | P2 | high | LMF-06 | P1 G-02 | ObservationRegistry | Immutable effective/known-at revisions, provenance, selection, stale/pin and discrepancy acknowledgment. | Unknown vs zero, conflicting revision, cutoff, ownership, stale pin |
| P2-C06 | P2 | high | DOC-08 | P2-C05 G-01 | EvidenceValuationService | Quantity/quote/FX evidence and reliability; separate contractual and received income. | Missing FX, stale quote, zero denominator, duplicate exposure |
| P3-C01 | P3 | critical | BR-01 | G-01 | LedgerPostingService | Atomic posting and balance update, exact currency, reversal, SET delta, idempotency; route all financial writes through port. | Conservation, same-account rejection, replay, locks, rollback |
| P3-C02 | P3 | high | BR-02 | P3-C01 G-02 | AccountingPeriodService | Opening/carry, immutable closing, authorized adjustments, idempotent interest. | Year rollover, late correction, restatement, concurrency |
| P3-C03 | P3 | high | BR-03 | G-02 | RecurrenceNormalizer | Seven rational frequencies and separate dated schedule; reject unknown. | All frequencies, calendar rollover, rounding |
| P3-C04 | P3 | high | DOC-06 LMF-07 | P2-C02 P3-C01 | CashFlowClassificationService | Manual > accepted AI > rules; refunds, trades, transfers, ambiguous installments. | Refund, precedence, trade exclusion, unknown balance |
| P3-C05 | P3 | high | BR-06 | P3-C03 P3-C04 | BudgetService | Versioned planned/actual budgets with coverage and subscriptions. | Partial month, duplicate obligation, variance |
| P3-C06 | P3 | high | BR-07 BR-17 | P3-C01 P3-C03 G-02 | FundAllocationService | Unique fund-period aggregate, explicit account ownership, real transfer vs virtual reservation, atomic entries. | Replay, concurrent allocation, insufficient reserve, archive |
| P3-C07 | P3 | medium | BR-08 | P3-C03 P3-C05 P3-C06 | VehicleCostPlanService | Exact annual cap and recurring vehicle costs; avoid double counting. | Year boundary, cap race, essential flag, subcent rejection |
| P3-C08 | P3 | high | BR-10 LMF-12 | P3-C01 G-02 | DebtLedgerService / ReceivableLedgerService / AccruedInterestService | Persistent principal/payment allocation, daily weighted interest, realized vs estimated, explicit day count. | Prepayment, reversal, replay, partial repayment, gross/net |
| P3-C09 | P3 | high | BR-11 | P3-C01 P3-C04 P3-C06 P3-C08 P2-C03 P2-C05 | FinancialAnalyticsService | Exact observed monthly primitives, net assets less liabilities, no double reservation, cutoff and coverage. | Future date, missing period, refund, FX, liability, reserve |
| P3-C10 | P3 | high | BR-16 LMF-09 | P2-C04 G-01 | IncomeScheduleService / IncomeCalendarService | Separate competence/payment, employer/kind, observed vs expected, due and anomalies. | Multiple employers, extras, year rollover, zero threshold |
| P3-C11 | P3 | high | LMF-08 | P3-C09 | SavingsMeasurementService | Complete observed months, weighted ratio, explicitly labelled fallback estimate. | Incomplete period, no income, zero vs unknown |
| P3-C12 | P3 | high | LMF-10 | P3-C05 P3-C06 P3-C09 P3-C10 | FinancialProtocolService | Priority allocations, checklist and residual target; protected reserve once. | Forecast vs actual, reserve cap, tolerance |
| P3-C13 | P3 | medium | LMF-11 | P3-C03 P3-C04 P2-C03 | RecurringExpenseDetector | Merchant normalization, recurring grouping, coverage-aware cessation and weekly monitoring. | Sparse data, amount/date tolerance, installment ambiguity |
| P3-C14 | P3 | high | LMF-13 | P1 P2-C05 | EmploymentBalanceService | Latest verified typed units, cumulative vs periodic, employer and administrative absence evidence. | Hours vs days, revision, cumulative fields, no diagnosis |
| P4-C01 | P4 | high | BR-09 LMF-14 | P2-C06 G-02 | MarketDataService / AssetValuationService | Instrument registry, provider timestamp, FX, exact quantity and basis, stale last-good evidence, comparable highs. | Missing basis, stale/invalid quote, FX, adjusted history |
| P4-C02 | P4 | high | BR-12 BR-18 LMF-16 | P3-C09 P4-C01 G-02 | ProjectionKernel / GoalScenarioApplication | Explicit target direction, month-zero flows, bounded horizon, effective vs nominal rate, evidence scope. | P4-G01; equality after debit, unreachable target, rate conversion, reserve |
| P4-C03 | P4 | high | BR-13 BR-19 | P3-C12 G-02 | StrategyWorkflowService / StrategyDefinitionImportExportService | Ordered versioned workflow and inert bounded import with fresh owned IDs; no auto-execution. | Invalid schema, foreign reference, imported completion, replay |
| P4-C04 | P4 | high | LMF-15 | P4-C01 P3-C06 P3-C12 | ContributionPlanService / OpportunisticContributionPolicy | Dated contribution status, budget and drawdown evidence, explicit extra frequency and reserve. | Overdue, stale quote, cap, duplicate extra |
| P4-C05 | P4 | critical | PL-02 | P4-C01 P4-C02 P4-C03 P4-C04 G-03 | OpportunityEvaluationPipeline | Integrate verified dated cashflows, terminal liabilities/assets, unique IRR or ambiguity, chronological stress, point-in-time backtest, independent risk and approval; no live orders. | P4-G02–06: omitted repayment, ambiguous IRR, sparse shocks, signal cutoff, expiry, reserve and no live order |
| P5-C01 | P5 | critical | MOB-01 MOB-02 MOB-04 | G-04 | DeviceSessionService / SessionCredentialLifecycle | Stable session binding, rotate and revoke credential family, password recovery and safe responses; coordinate security owner. | Replay, concurrent refresh, logout/reset, enumeration, separate devices |
| P5-C02 | P5 | high | MOB-05 MOB-06 | P5-C01 G-04 | AuthorizationPolicy / API contract | Owner scope and typed bounded API, safe error codes, consistent authorization, pagination. | Foreign IDs, limited token, error redaction, invalid cursor |
| P5-C03 | P5 | medium | MOB-03 | P5-C01 P5-C02 | DesktopAuthorizationChallengeService | Bound short-lived one-use challenge, explicit full-session approval. | Replay, expiry, foreign approval, concurrent consume |
| P5-C04 | P5 | high | BR-21 | P5-C02 | EntitlementService | Verified provider events, default deny, expiry and event ordering. | Forged event, replay, expiry, provider outage |
| P5-C05 | P5 | high | BR-20 MOB-08 | P5-C01 P5-C02 P3-C01 | SyncApplicationService | Owner/device-bound idempotent typed commands, versions, cursor and tombstones; no stale credentials. | Replay, conflict, logout, cursor scope, partial batch |
| P5-C06 | P5 | critical | MOB-09 MOB-10 MOB-11 | P5-C01 P5-C02 G-04 | PushEndpointRegistry / NotificationPreferenceService / NotificationPayloadPolicy | Device rotation, effective opt-out, minimal allowlisted payload, ownership recheck, safe provider logs. | Foreign token, opt-out race, nested sensitive payload, revoke |
| P5-C07 | P5 | high | BR-14 LMF-17 | P5-C06 P3-C09 P4-C05 | AlertRuleEvaluator / AlertRegistry | Deterministic condition states and delivery outbox, UNKNOWN distinct, dedup and resolution. | Equality, missing evidence, replay, producer failure |
| P5-C08 | P5 | high | LMF-18 | P3-C09 P2-C05 P5-C02 | ReportSnapshotApplication | Immutable typed report snapshot, exact cross-format totals, authorization and default redaction. | Cross-format, source mutation, CSV injection, unauthorized detail |
| P5-C09 | P5 | high | MOB-07 | P3-C01 P3-C04 P5-C02 G-04 | SmartCaptureDraftApplication | Nullable typed AI draft, consent, explicit versioned confirm, canonical posting, schema compatibility. | Missing confidence/date, invalid fields, no consent, replay |
| P5-C10 | P5 | high | LMF-19 | P3-C09 P4-C02 P5-C02 | ReadOnlyAssistantApplication | Scoped evidence queries, bounded tools and external consent; no write capability. | Injection, foreign IDs, no consent, unsupported tool |
| P5-C11 | P5 | medium | MOB-12 MOB-13 | P5-C02 | ProfileApplication / SupportTicketApplication | Allowlisted profile/private avatar, owner/staff support scope and versioned transitions. | Mass assignment, invalid image, foreign ticket, transition race |
| P5-C12 | P5 | high | BR-15 PL-03 | G-03 P3-C14 | FiscalRuleRegistry / TaxCalculationService | Dated verified jurisdiction rules, brackets, eligibility and annual aggregation. | Wrong year, bracket edges, missing eligibility, cumulative duplication |
| P5-C13 | P5 | high | PL-01 | P5-C03 P5-C04 P5-C05 P5-C06 P5-C07 P5-C08 P5-C09 P5-C10 P5-C11 P5-C12 | Platform integration | Compose canonical contracts; staged private restore with manifest, scope and rollback. | Corrupt restore, revoked session, expired entitlement, cross-owner |

### P6 — integration and production gate

No additional canonical IDs assigned. Require approved P0 security/semantic/parity gates, PostgreSQL 17 migration and rollback verification, full regression suite and requirement-level assertions, worker sandbox/retention, backup/restore, deployment and operational monitoring. No live trading activation. P6 is not a substitute for missing P2–P5 functionality.

### Structural validation
65/65 IDs assigned once (9 existing P1; 56 across 38 proposed packages). Phase alignment validated; no unknown package prerequisites or cycles in explicit package graph; cross-phase interface gates as described. Package counts {"P2":6,"P3":14,"P4":5,"P5":13}; priorities {"critical":6,"high":28,"medium":4}. Detailed catalog acceptance and evidence take precedence over abbreviated minimum cases. No new code/test execution. Historical semantic census remains incomplete; append newly discovered rules and reconcile package scope rather than declaring exhaustive backlog.

### P1 closure (2026-11-29)

P1.01–P1.15 are COMPLETED for supported backend document-processing scope, as recorded in `P1_PROGRESS.md` and `P1_FINAL_AUDIT.md`. Backend CI 46302358916 and container CI 46302358879 succeeded on 2ab6c94. This update does not alter any P0 or other milestone status.

## Cycle 47 — mandatory P0.10 residual intake (no additional package IDs)

The 65 canonical IDs, 38 P2–P5 packages and four shared gates remain unchanged. [P0_10_RESIDUAL_REGISTER.md](P0_10_RESIDUAL_REGISTER.md) assigns each registered source SHA/symbol to a risk, destination and accountable role. P0.11 BASELINE/CONTINUOUS independently tracks evidence, while consuming milestone leads own corrections. At P2 intake, triage X/VAR for affected domains before accepting P2 interfaces; record exact package assignment for all unknown cross-domain sources. Every package must review its applicable residuals and new/refined rules before first affected design acceptance, implementation/reuse, exposure or release, whichever is earlier. Do not defer AUTH/AI/SYNC/LED/REPORT/ALERT/STRAT critical gates to later phases if an earlier phase consumes them. Cross-rule hints override a narrower path-based group; all affected package leads sign off their own scope. Unknown material applicability blocks the possible consumer, not unrelated work. New P1 layout/contract delta routes as a change request to P1 owner; existing supported-scope 15/15 remains unchanged. P6 validates no unresolved applicable material gates. 22 prior contract findings remain tracked; owner-approved policies supersede historical proposals; financial rounding, fiscal and security policies not decided by this document. No code/tests or implementation acceptance changes.

## Cycle 47 — concurrent P2 source/decision reconciliation

Publication-time source delta at 79022e8c004c2d1f64da3ba61445008d846c5569: 11 added/changed scoped backend paths compared with 924f89c8f5d2e038ed8ce43143b62afa46e80edc, 11 new distinct residual SHA not already in the cycle snapshot register. Earlier 1539/8358 selected scope and 1715 residual blob counts refer to 0797032 snapshot, not this publication HEAD. Updated total open distinct blob IDs: 1726. No body or test review inferred from new path inventory.

Concurrent owner approvals preserved from CONTRACT_CONSISTENCY_REVIEW.md at publication HEAD: CON-02/03/04/10/20/21 are approved product policies (six of 22); G-01/G-02 policy approved; technical gates and remaining 16 entries not closed. P2 evidence only, P3 sole definitive posting authority; actual inclusive statement intervals, acquisition/known time distinct from competence, missing document not proof of unpaid salary, unknown due date not overdue. Owner decisions supersede prior proposal language; no implementation or parity acceptance claimed. See P2_PROGRESS.md and P0_PROGRESS.md for independent implementation/CI evidence.

P2 has already begun foundation work; apply the P0.10 intake gate now before accepting affected packages or reusing the new interfaces. The gate is not retroactive invalidation of independently recorded implementation/CI evidence. P0.11 and P2 owner coordinate review; no unrelated work blocked.

## Cross-package cold-start acceptance — owner clarification C73

Owner clarification recorded in [C73_COLD_START_REACQUISITION_ACCEPTANCE.md](C73_COLD_START_REACQUISITION_ACCEPTANCE.md), commit f4326939658d882a5213b4cb98001213f3c2ca3f: final platform must start independently of development uploads and demonstrate historical reacquisition from newly supplied past-period evidence. Clean isolated PostgreSQL 17, generic reference seeds only, synthetic historical files, overlap/replay/correction, coverage and exact reconstruction once P3 exists; P1/P2/P3/P6 responsible, P5 restore/export as applicable. Release acceptance overlay, not executed test or permission to delete current data or history. Git privacy remediation, historical source parity, normal runtime retention decisions and all security gates remain. No new rule ID or scenario-group count change.

## Cross-session issue coordination — owner directive (C74)

[Cross-session issue coordination protocol](CROSS_SESSION_ISSUE_PROTOCOL.md), commit ec9729d69a8740d20359917b41aff635947b582e, is binding for all dedicated sessions. AGENTS.md commit 729fecc74b0b13eac725c3e27c893397a7591924 requires repository-wide open/recent issue intake before every cycle, explicit acknowledgment, deduplicated findings, package/branch routing, exact evidence, acceptance criteria, independent verification and synchronized status. Template .github/ISSUE_TEMPLATE/cross_session_handoff.md commit 84f1d8040b67484097fbabb09733efaedaced0fd. [Issue #7](https://github.com/Rhaegal222/VaultFlow/issues/7) tracks adoption. Read canonical protocol by ref even on older/dedicated branches; no automatic chat notification, no presumed receipt. Issues are operational queue, not replacements for canonical contracts or progress registers. No financial policy or milestone renumbering.

Operational dependencies: [#6](https://github.com/Rhaegal222/VaultFlow/issues/6) P3 canonical cash flow/cold start; [#8](https://github.com/Rhaegal222/VaultFlow/issues/8) P5-C08 export adaptation depends on #6. No new package IDs.
