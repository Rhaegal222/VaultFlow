# Functional parity matrix — baseline

Pinned backend: f386c777fa055cf41ca7b8642071597c63c7f221. Existing source audits are preserved; UNREVIEWED means current Laravel behavior has not been independently checked in this matrix. No test execution claimed. Group-level historical mappings are not individual parity evidence.

| Rule ID | Source audit | Phase | Current parity | Source locator / domain |
|---|---|---|---|---|
| BR-01 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | services/finance/balanceEngine.ts |
| BR-02 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | context/FinanceContext.tsx; services/financeService.ts |
| BR-03 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | shared/utils/index.ts |
| BR-04 | docs/BUSINESS_RULES.md | P2 | UNREVIEWED | features/transactions/application/importService.ts |
| BR-05 | docs/BUSINESS_RULES.md | P2 | DIVERGENT | features/transactions/application/transferMatching.ts |
| BR-06 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/budget/domain/logic.ts |
| BR-07 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/funds/domain/logic.ts |
| BR-08 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/garage/domain/logic.ts |
| BR-09 | docs/BUSINESS_RULES.md | P4 | UNREVIEWED | features/assets/domain/logic.ts |
| BR-10 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/debt/application/useDebt.ts |
| BR-11 | docs/BUSINESS_RULES.md | P3 | UNREVIEWED | features/analytics/application/useAnalytics.ts |
| BR-12 | docs/BUSINESS_RULES.md | P4 | UNREVIEWED | features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts |
| BR-13 | docs/BUSINESS_RULES.md | P4 | UNREVIEWED | features/strategy/domain/logic.ts |
| BR-14 | docs/BUSINESS_RULES.md | P5 | UNREVIEWED | features/strategy/domain/alertLogic.ts |
| BR-15 | docs/BUSINESS_RULES.md | P5 | UNREVIEWED | features/tax/application/useTax.ts |
| BR-16 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | UNREVIEWED | features/income/application/useIncome.ts |
| BR-17 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P3 | UNREVIEWED | features/funds/application/useFunds.ts |
| BR-18 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | UNREVIEWED | features/funds/application/useGoals.ts |
| BR-19 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P4 | UNREVIEWED | features/strategy/domain/strategyImport.ts |
| BR-20 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | UNREVIEWED | features/sync/application/syncService.ts |
| BR-21 | docs/backend/SOURCE_REVIEW_INCREMENT.md | P5 | UNREVIEWED | features/subscription/application/subscriptionService.ts |
| DOC-01 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | BP.lines, BP.pages |
| DOC-02 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | BP.parse |
| DOC-03 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | TR.isTR, TR.parse |
| DOC-04 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | TR.trade, TR.cat |
| DOC-05 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | BP.clean, BP.hash, mergeStmts, importBP, importTR |
| DOC-06 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P3 | UNREVIEWED | BP.categorize, BP.plans |
| DOC-07 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P1 | UNREVIEWED | importBusta, renderPdfImages, validateBusta, docPeriod |
| DOC-08 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | UNREVIEWED | reg, incObs, reliab |
| DOC-09 | docs/backend/DOCUMENT_SOURCE_AUDIT.md | P2 | UNREVIEWED | payMatch, reconRow, reconAll |
| LMF-01 | docs/backend/FEATURE_MATRIX.md | P1 | UNREVIEWED | P1 |
| LMF-02 | docs/backend/FEATURE_MATRIX.md | P1 | UNREVIEWED | P1 |
| LMF-03 | docs/backend/FEATURE_MATRIX.md | P1 | UNREVIEWED | P1 |
| LMF-04 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-05 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-06 | docs/backend/FEATURE_MATRIX.md | P2 | UNREVIEWED | P2 |
| LMF-07 | docs/backend/FEATURE_MATRIX.md | P3 | PARTIAL | P3 |
| LMF-08 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-09 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-10 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-11 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-12 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-13 | docs/backend/FEATURE_MATRIX.md | P3 | UNREVIEWED | P3 |
| LMF-14 | docs/backend/FEATURE_MATRIX.md | P4 | UNREVIEWED | P4 |
| LMF-15 | docs/backend/FEATURE_MATRIX.md | P4 | UNREVIEWED | P4 |
| LMF-16 | docs/backend/FEATURE_MATRIX.md | P4 | UNREVIEWED | P4 |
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
| PL-03 | docs/backend/FEATURE_MATRIX.md | P5 | UNREVIEWED | P5 |

Coverage: 65 distinct historical identifiers. Next: attach actual methods, contracts, endpoints, tests, divergences and acceptance criteria per row. P1 medical certificate extension is tracked in P1_PROGRESS.md; no new ID assigned without reconciliation. P0.11 remains partial.

## Reconciliation behavior review
Pinned backend 052f87bd58cb5fb2d7f9b22efda52c0b2255583f.

- BR-05 — DIVERGENT. app/Services/Transactions/TransactionTransferMatchingService.php (blob 0ef42f270248860a8287f9fcdeeadf56b89a8cbb), matchForUser/match/findBestInflow: greedy nearest date, exact decimal amount, distinct asset IDs, atomic two-row save but no explicit row lock/recheck in this method. app/Services/FinancialPlanning/StatementReconciliationService.php (blob 20c05d69ffbc70e19a5bf59b89d7b81a1a411c48), reconcile: reciprocal unique candidate, exact signed cents, same currency, caller-supplied owned accounts. Canonical BR-05 requires unique match and one-cent tolerance; both use exact equality. P2: share matching policy, explicitly resolve tolerance/conservation, require owner/currency evidence and atomic persistence with race/replay checks; do not silently select ambiguous candidates. Feature/TransactionTransferMatchingServiceTest.php asserts nearest candidate wins; Unit/StatementReconciliationServiceTest.php asserts ambiguity stays unmatched. Acceptance: multiple candidates remain for review, cross-currency and cross-owner rejected, same-account rejected, exact and one-cent boundary cases explicitly specified, concurrent replay cannot reuse a leg. Tests inspected, not executed.
- LMF-07 — PARTIAL. StatementReconciliationService::reconcile excludes matched internal transfers and declared special movements from external totals; ambiguous unmatched rows are classified by sign, refund/category precedence not implemented in this method. Existing unit tests cover transfers and third-party loan exclusion; inspect remaining transaction/category services before concluding full gap. P3: accepted categorization precedence, refund handling, explicit actual/expected and ambiguity evidence. Test nominal, refund, ambiguous, trade and missing evidence cases.

No P1 or security code changed. P0.11 remains partial.
