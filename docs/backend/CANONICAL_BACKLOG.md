# Canonical backend implementation backlog

Pinned at ecda5e66e4cc6854f101701853ae671b17a994bd. Consolidates 60 previously recorded IDs without deleting source traceability. Additional platform scope below. Status partial is not proof of implementation parity. This register is authoritative for implementation sequencing; source audits retain detailed acceptance requirements.

| Phase | Workstream | Source IDs | Existing Laravel symbols | Gap |
|---|---|---|---|---|
| P1 | Document intake and bank/payroll parsing | LMF-01 LMF-02 LMF-03 DOC-01 DOC-02 DOC-03 DOC-04 DOC-05 DOC-07 | PdfTextExtractionService; PayslipExtractionService | Partial; positioned extraction, registry, exact balancing, review and dedup missing |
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
