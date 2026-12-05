# P1 final acceptance audit

Audit snapshot: c9b8e3c3842b6316d14a7ae4edc483253e73fae5. Scope: backend document processing only; synthetic fixtures, PostgreSQL 17. This report does not certify deployment or universal issuer layouts.

## Evidence matrix

| Gate | Evidence (test classes under vaultflow_backend/tests) | Status |
|---|---|---|
| P1.01 | DocumentIngestionTest, DocumentIntakeAcceptanceTest, DocumentApiTest | Verified |
| P1.02 | DocumentRegistryAcceptanceTest, DocumentLifecycleTest, DocumentRecoveryCommandTest | Verified |
| P1.03 | DocumentTypeDetectorTest, DocumentClassificationTest | Verified |
| P1.04 | DocumentDeduplicationConcurrencyTest, DocumentIngestionTest | Verified |
| P1.05 | PopplerPdfExtractorTest, PdfExtractionTest, DocumentProcessResourceTest | Verified on Linux CI |
| P1.06 | DocumentParserRegistryIntegrationTest | Verified |
| P1.07 | StatementValidatorTest, DelimitedStatementParserTest | Verified |
| P1.08 | BancoPostaPositionedTest | Verified supported synthetic positioned layout |
| P1.09 | TradeRepublicPositionedTest, TradeRepublicCustodyLayoutTest, CustodyReviewTest | Verified supported synthetic cash and custody layouts |
| P1.10 | PayslipDocumentParserTest, PayslipUploadTest, ReviewedPayslipImportTest, AIPrivacyTest | Verified supported labelled layouts |
| P1.11 | LocalOcrTest, DocumentOcrIntegrationTest, DocumentRetryLimitTest, DocumentProcessResourceTest, container smoke | Verified on Linux CI and unprivileged production-image smoke |
| P1.12 | DocumentTypedReviewTest, StatementCorrectionReviewTest, LabelledDocumentReviewTest, DocumentReviewHistoryTest, DocumentReviewWorkflowTest | Verified |
| P1.13 | LabelledFinancialDocumentParserTest, DocumentPdfIntegrationTest, LabelledDocumentReviewTest | Verified supported labelled layouts |
| P1.14 | DocumentApiTest, DocumentReviewHistoryTest | Verified |
| P1.15 | Full backend regression and production-image smoke | Acceptance gates satisfied for supported scope |

## CI evidence

- Backend run 46302152590: success; 209 passed, 819 assertions, 1 notice.
- Container run 46302010942: image build, isolation and native PDF extraction passed; OCR rasterization failed.
- Backend run 46302358916 on font fix: success.
- Container run 46302358879 on font fix: success; image built and smoke passed native process isolation, original file unchanged, native PDF extraction and local OCR.

## Boundaries

- No automatic financial posting; reviewed payroll import is explicit. No real personal documents used.
- Unsupported issuer layouts, OCR statements and mixed-custody OCR remain fail-closed; representative synthetic layouts are not proof of every real template.
- Mandatory Linux sandbox requires Landlock ABI >=3; x86-64 CI evidence does not certify ARM64 or the actual production host.
- Backup expiration, physical erasure, deployment validation and scheduler activation remain outside this acceptance.
- One PHPUnit notice remains unclassified; do not claim a warning-free suite.

## Closure

P1 closure certified for supported backend scope: 15/15 COMPLETED. Both backend and container checks succeeded on commit 2ab6c94f175f8ee80b538c2420de9eff48d9e0a4. Backend: 209 passed, 819 assertions, 1 notice. Container: all four smoke checks passed. No production deployment certification; boundaries above remain in force.
