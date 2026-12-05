# P1 document API (initial contract)

Base: /api/v1/documents. All routes require Sanctum and the existing full-access two-factor middleware. Owner identity is derived from authentication only. Foreign IDs return 404. Upload is multipart file (5 MiB max); same-owner identical content returns existing document (HTTP 200). List defaults to 20, max 50 per page. Metadata excludes raw bytes and digest. Extraction is explicit authenticated access; never returned in list.

| Method | Path | Purpose |
|---|---|---|
| GET | / | Paginated registry |
| POST | / | Intake only |
| GET | /{id} | Status and metadata |
| POST | /{id}/process | Synchronous processing |
| POST | /{id}/reprocess | New revision subject to state checks |
| GET | /{id}/extractions/{revision} | Structured evidence |
| POST | /{id}/review | revision + confirm/reject |
| DELETE | /{id} | Delete unvalidated, nonprocessing document and cascaded evidence |

Limits: 60 requests/minute, upload 10/minute, processing 3/minute (Laravel throttling). Validated and processing documents cannot be deleted in this initial API. No posting or external provider calls. No raw file download. Existing payslip endpoint unchanged; migration, worker queue, typed corrections, manual classification, policy consolidation and retention/deletion policy remain outstanding. Responses containing sensitive evidence should not be cached by clients or proxies; deployment cache policy still requires verification.

Manual classification: POST /{id}/classification with revision and type (supported enum other than unknown). Requires current requires_review state; returns pending and requires explicit reprocessing. Original evidence remains immutable; subsequent evidence records automatic_type, classification_source and classification_confidence. Manual selection does not bypass parser recognition or review.

Review history: GET /{id}/history (page, per_page up to 50) returns extraction revision, parser metadata, decision and review timestamp only. GET /{id}/extractions/{revision}/review returns decision and encrypted-at-rest correction delta to the owner; 404 if absent. Original extraction remains separate.

Statement corrections: POST /{id}/review with decision confirm and corrections object, allowed top-level openingMinor, closingMinor, declaredCreditsMinor, declaredDebitsMinor, periodStart, periodEnd, movements (list of at most 100 unique zero-based index edits). Movement edits allow bookingDate, valueDate, amountMinor and runningBalanceMinor only; exact integer amounts; no sign reversal, insertion/deletion, provenance or trade-identity edits. Full reconciliation required. OCR statements not supported by this correction contract.

Legacy payroll migration: POST /api/v1/payslips accepts exactly one PDF (max 5 MiB) or text (max 100000 characters), returns 202 with registry id/type/status/revision/validation_status. Legacy AI consent boolean is optional and ignored; no external AI. Process via POST /documents/{id}/process, then review. Existing read/anomaly/settings routes unchanged. No new payslip posting or projection yet; callers relying on 201 or an immediate payslip object must migrate. No client code changed.

Explicit reviewed payroll import: POST /documents/{id}/import-payslip with revision integer. Requires current validated payslip and confirmed extraction, revalidates core fields, returns existing projection on replay. Distinct documents with same employer/month/payment kind (including unknown legacy kind) require manual duplicate resolution. Review alone never imports. Core fields only; optional fields remain in evidence. No transactions created. Source foreign keys cascade deletion to projection; validated document API deletion remains blocked.

Processing retry policy: explicitly requested retries only. After three processing-to-failed events (including expiry), the original document cannot be processed again through the normal API; HTTP 422, original bytes and history preserved. Reupload of identical bytes does not reset the budget. A separate audited administrative reset is not implemented. OCR medical review requires explicit confirmation of both administrative absence dates.

Combined broker review: corrections must contain `cash` (object, may be empty) and `custody` (valuation_date, total_value_minor, complete ordered positions with isin, quantity decimal string and value_minor integer). Every position identity is immutable, all values sum to the declared total, and the cash statement must independently reconcile. No automatic financial posting. OCR combined statements remain unsupported.

Document and payroll route responses passing through PrivateDocumentResponse carry Cache-Control private, no-store, max-age=0 and Pragma no-cache. Successful sensitive reads covered by integration test. Exception-rendered responses require separate verification.

Retention policy: no automatic document expiry. Owner-requested DELETE is transactional and allowed only for non-processing, non-validated documents without any historical confirmed review or linked payroll projection. Original and dependent unapproved evidence are removed from the live database by foreign-key cascade. Prior approvals are retained even if status changes. Backup/WAL expiration and legally required erasure workflows are separate deployment/administrative concerns; no guaranteed physical erasure is claimed.
