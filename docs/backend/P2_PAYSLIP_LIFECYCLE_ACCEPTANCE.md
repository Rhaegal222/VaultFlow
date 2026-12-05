# P2 — Payslip document lifecycle acceptance handoff (#48)

Date: 2026-12-01. Status: P1 residual/P2-C04 producer evidence READY_FOR_QA, scoped only. Not independent acceptance, client implementation, posting authorization or release approval. P5-C02 owns versioned client-facing contract; P6-C19/R06 owns integration acceptance. See #48, #6, #28, #26, #29, #40, #14, #16.

## Evidence pin

Exact backend source tested: dfe933c4a87417a382f493316cfe8772a964aa17; Backend CI 46533889309/job 142254623941 actual checkout, 531 passed, 4400 assertions, one notice, no failures, PostgreSQL 17.12, Composer audit clean. Privacy 46533889336/job 142254624226 actual same checkout, push_range zero risky paths and content flags. This evidence does not certify later commits, real user files or production operation. ReviewedPayslipImportTest blob 07e90e6f7d6315bf125cff4b1e26ee3d7be35aad. Five named methods passed; complementary tests below also observed in actual job logs.

## Current producer wire boundary (not a newly versioned DTO)

| Action | Current observable behavior | Recovery / consumer requirement |
|---|---|---|
| POST /api/v1/payslips | Exactly one PDF file or bounded text; 202 data.id/type/status/revision/validation_status; same bytes per owner deduplicate. Initial type may be unknown. | Keep document ID and revision. 202 is neither extraction nor import; replay may return processing, requires_review, validated, rejected or failed. |
| GET /api/v1/documents/{id} | Owner-scoped metadata; 404 for foreign/missing. No original bytes. | Reconcile server state after uncertain response before attempting another mutation. |
| POST /api/v1/documents/{id}/process or /reprocess | Explicit processing; success creates new revision requiring review. Failure 422, document failed; process/reprocess share 3/min throttle. | NOT automatically replay-safe. 429 is throttling, not evidence that permanent failure budget is exhausted. Query current status; do not loop. |
| GET /api/v1/documents/{id}/extractions/{revision}, /history | Extraction and paginated revision history. Missing extraction 404. | Do not assume latest extraction is approved; preserve provenance. |
| POST /api/v1/documents/{id}/review | Explicit revision and confirm/reject, optional typed corrections. Missing revision 404, stale existing revision or unresolved evidence 422. | Not blindly retryable. After lost response, read metadata and GET /extractions/{revision}/review for exact decision/corrections. Conflicting evidence requires review. |
| POST /api/v1/documents/{id}/import-payslip | Current validated payslip extraction and confirmed review required; 200 existing same-owner same-current-extraction result on exact replay. Potential duplicate employer/month/payment kind or stale revision refused. | Validated status alone is not imported; obtain explicit result. Import does not allocate actual salary cash or post transactions. |
| GET /api/v1/payslips | Imported payroll list, not document processing queue. | Do not infer completion from document submission or absence of list entry; keep receipt and explicit evidence. |

Source routes/api/v1/documents.php blob 56f70d24942cefbf0815842f1070bfeac5149714; PayslipController 2dda105793be9f439fb400527213ac1cda3aefd9; DocumentController 4caf3e9f1bbc325d6033b31fcd13441e024e6b31. Current metadata does not expose a typed error code distinguishing expired vs extraction_failed; internal processing_error is not public contract. P5 must not infer cause from generic 422 or invent a new status from HTTP success. Review GET paths relative to /api/v1/documents/{id}. No new API introduced here.

## Criterion matrix (executed producer assertions, not full issue acceptance)

| ID | Criterion | Executed evidence on exact pin | Disposition / limits |
|---|---|---|---|
| PS-01 | PDF/text accepted without automatic AI or posting; ambiguous inputs denied | PayslipUploadTest::test_pdf_upload_enters_registry_without_ai_or_posting; test_text_upload_is_idempotent_and_does_not_require_ai_consent; test_missing_or_ambiguous_input_is_rejected | PASS scoped producer; actual client file selection not tested. |
| PS-02 | Unsupported/rejected remains unimported, duplicate returns current receipt | ReviewedPayslipImportTest::test_unsupported_upload_receipt_is_not_a_completed_payslip | PASS scoped API. |
| PS-03 | Correction, original extraction retained, explicit import, stale/foreign denial and replay | ReviewedPayslipImportTest::test_corrected_review_recovery_and_explicit_import_keep_payroll_and_cash_separate; test_explicit_import_requires_confirmed_revision_and_is_idempotent | PASS scoped API; no actual transport interruption. |
| PS-04 | Processing failure is not completion; same ID and failed revision, no raw input in tested response | ReviewedPayslipImportTest::test_failed_pdf_submission_remains_recoverable_without_automatic_retry_or_import; DocumentRetryLimitTest::test_three_failed_attempts_exhaust_document_budget | PASS actual corrupt synthetic PDF; fourth attempt proven at service boundary, not API throttle. |
| PS-05 | Expired attempt, recovery command idempotency, explicit new revision and import | ReviewedPayslipImportTest::test_expired_payslip_attempt_resumes_explicitly_on_new_revision | PASS synthetic durable interrupted claim, real recovery/processing; not actual killed worker or concurrent recovery race. |
| PS-06 | Owner-scoped replay and concurrent upload dedup | DocumentDeduplicationConcurrencyTest::test_simultaneous_uploads_return_one_document_per_owner; test_replay_does_not_reset_revision_and_reprocess_preserves_original | PASS actual peer upload service test; not integrated client concurrency. |
| PS-07 | Review evidence can be recovered, no cache of sensitive response | DocumentReviewHistoryTest::test_history_and_review_delta_are_owner_scoped; DocumentApiTest::test_document_and_payroll_responses_are_not_cacheable; test_sensitive_error_responses_are_not_cacheable | PASS generic document evidence/no-cache; history fixture medical not payroll; no blanket log audit. |
| PS-08 | Payroll evidence distinct from bank receipt and ledger | P2SalaryColdStartReacquisitionTest::test_late_split_salary_and_corrected_payroll_reacquired_without_development_data; ReviewedPayslipImportTest | PASS staged synthetic evidence, not P3 posting or integrated C73. |
| PS-09 | Versioned receipt/status/error, strict client decoder, safe recovery | P5 ACK #48 7294742165 / 7294796242 | OPEN, P5-C02; validate current wire without silently weakening auth or idempotency. |
| PS-10 | Web/mobile bounded upload, resume and real client state transitions | Guardian #48 initial criteria | OPEN, future authorized client owner; P5/P6 specify scope; #21/#28 dependencies. |
| PS-11 | Integrated cold-start, report parity, safe diagnostics, actual independent review | P6 scenario A at 71f018278eacbacff0f5e150fb8cb8b1d436a3f5 A1/A3/A4/A6/A7 | OPEN, P6 R06 with P3/P5/P2, #6/#8/#14/#16. No independent review inferred. |

## Handoff / closure rules

P2 offers PS-01–PS-08 for scoped independent review; this is not a claim that every producer failure, concurrency or security path is tested. P5 must publish versioned typed receipt/error/resumption contract, explicitly handle status/revision and owner/authorization scope, preserve current exact replay semantics, fail closed for unknown types/statuses and never infer imported payroll from 202. P3 confirms separation of imported evidence, salary allocation, and canonical posting. P6 validates A1 receipt/revision, A3 unknown vs zero, A4 replay/overlap, A6 client/report scope and A7 exact integrated candidate; actual client owner authorization remains required. Request exact scoped QA evidence or concrete rejection on #48; preserve all open residuals there, not a duplicate issue.

No client edits, cross-ref merge, new route, policy change, posting/activation, or personal data. Do not close #48 based solely on producer CI. Retain #14/#16 until resolved through authorized coordination.
