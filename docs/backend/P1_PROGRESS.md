# P1 — Document Ingestion & Financial Document Processing

Scope: backend only. Source mapping: LMF-01–03, DOC-01–05, DOC-07; DOCUMENT_SOURCE_AUDIT.md.
Status is evidence-based; IMPLEMENTED means code exists, not acceptance complete.

| ID | Task | State | Implementation | Test | Commit | Block |
|---|---|---|---|---|---|---|
| P1.01 | Ingestion | IN_PROGRESS | Bounded upload, content MIME, encrypted registry | Feature tests; CI 46290901419 passed | Initial foundation commit | Other inputs, API, authorization |
| P1.02 | Registry | IN_PROGRESS | Persistent metadata, explicit state enum, owner-scoped compare-and-swap and atomic transition audit | Feature tests; CI 46291064487 passed | Foundation + lifecycle commit | Extraction/review version history and integration |
| P1.03 | Detector | IN_PROGRESS | Typed heuristic detector, unknown/ambiguous results, mandatory review | Unit tests; CI 46291064487 passed for original types; medical increment pending | Lifecycle commit | PDF/OCR integration, representative coverage, manual classification |
| P1.04 | Deduplication | IN_PROGRESS | Owner + SHA-256 unique index, createOrFirst | Replay and owner tests added, not run | Initial foundation commit | Concurrent integration and reprocessing |
| P1.05 | PDF extraction | IN_PROGRESS | Shared page-aware PDF extractor, legacy facade | Synthetic multipage PDF test added | PDF/parser increment | Position coordinates, OCR, parser process isolation and hard timeout |
| P1.06 | Parser architecture | IN_PROGRESS | Generic document parser contract and registry; typed StatementParser specialization | Registry tests added | PDF/parser increment | Normalized bank statement contract and adapters |
| P1.07 | Statement validation | TESTED | Typed normalized statements and exact minor-unit validation: declared totals, running balances, dates, currency, provenance, limits | 5 synthetic unit tests; CI 46292093415 passed | Statement validation increment | Adapter integration and CI evidence |
| P1.08 | BancoPosta | IN_PROGRESS | Strict delimited-layout adapter with exact debit/credit and page provenance | Synthetic unit tests; CI 46292461869 passed | Bank adapter increment | Realistic positioned layout extraction and representative fixtures |
| P1.09 | Trade Republic | IN_PROGRESS | Strict delimited-layout cash adapter; fractional trade metadata and running balance | Synthetic unit tests; CI 46292461869 passed | Bank adapter increment | Actual layouts, custody/MMF and representative fixtures |
| P1.10 | Payslip extraction | IN_PROGRESS | Local labelled-text parser, nullable values, exact minor units, explicit competence and payment kind, separate computed net | 3 synthetic unit tests; CI 46292660934 passed | Payslip parser increment | Legacy AI upload still persists directly; review integration and representative layouts pending |
| P1.11 | OCR | IN_PROGRESS | Local Tesseract provider with TSV confidence and coordinates, Poppler missing-page fallback, bounded processes | Real synthetic OCR test and 3 other tests; CI 46292880041 passed | OCR increment | Workflow wiring, scanned/mixed fixtures, sandbox and retry policy |
| P1.12 | Review | IN_PROGRESS | Integrated processing, encrypted immutable extraction revisions, owner-scoped confirm/reject, stale revision protection | 3 synthetic feature tests; CI 46293088285 passed | Review increment | Typed corrections, manual classification, OCR review, API and legacy migration |
| P1.13 | Other adapters | IN_PROGRESS | Medical certificate and labelled employment contract, CU, tax and loan adapters registered in processing workflow | 5 additional synthetic unit tests; CI pending | Additional adapters increment | Native layouts, field coverage, per-type review validation and representative fixtures |
| P1.14 | API authorization | NOT_STARTED | — | — | — | — |
| P1.15 | Integration tests | IN_PROGRESS | Initial synthetic feature tests | Not run | Initial foundation commit | CI evidence |

Design choice: bounded encrypted database payloads avoid public URLs and file/DB atomicity mismatch; this is a foundation, not a finalized retention or high-volume storage design. No endpoint or posting path is added. Only authenticated callers with a verified owner may use the service once API integration is implemented. No real financial data or personal repository access.

Second increment: processing transitions are owner-scoped and audited transactionally. Validation is deliberately inaccessible through the generic transition service until evidence-backed review exists. Classification scores are qualitative heuristics and never authorize posting. Foundation CI run 46290901419 was still running when this increment started.

User scope extension: medical certificates are a distinct document class with minimal administrative metadata (absence dates), no diagnosis extraction and no external processing by default. Existing bank/payroll classes remain mandatory. New adapter registration is extensible; ambiguous matches or missing page text must be reviewed. Shared PDF extraction preserves pages; no position or hard runtime-limit claim. CI 46290901419 and 46291064487 succeeded. This increment's CI remains unverified.

P1.07 increment: statement balancing is separate from existing cross-account reconciliation (P2). No posting; missing opening/closing or period remains incomplete. Currency scale is explicit in the money parser, and adapter-specific required printed totals remain to be enforced by each adapter. HEAD f2f1288 CI 46291764434 succeeded before this change. Synthetic fixtures only.

Bank increment: adapters intentionally accept an explicitly delimited intermediate layout only. This is not a claim of native institution PDF support; positioned extraction and native layout translation remain required. Unsupported or incomplete layouts fail closed. EUR only in this increment; no posting.

P1.10: new local parser is unverified evidence only; it does not call AI or persist payroll. Legacy API is deliberately unchanged in this increment to avoid an undocumented contract break; its direct-persistence behavior is still a P1.10/P1.12 blocker. Only explicit labelled Italian text is supported; hours, leave, cumulative fields and representative payroll layouts remain open. No personal fixtures.

P1.11: local OCR only, Italian and English languages; no external provider enabled. Input via stdin, no document temp files created by application. Fixed command arrays, per-process timeout, page/pixel/output limits, sanitized errors. CI installs tesseract-ocr, tesseract-ocr-ita, tesseract-ocr-eng and poppler-utils. Production workers must install these dependencies and use OS-level resource isolation; process timeout is not a full sandbox. Fallback is explicit and not yet wired to registry/API; no automatic posting. OCR coordinates are image pixels, not native PDF coordinates. No retries on malformed inputs.

P1.12: processing links registry to PDF/text/image extraction, local OCR and existing adapters. No database transaction spans parsing/OCR. Evidence revisions and decisions are preserved; unknown or unresolved warnings cannot be confirmed. Initial confirmation excludes OCR and does not post financial records. Generic correction payload column is reserved, not exposed: typed correction and revalidation remain required. Processing is synchronous for now; worker isolation, stuck-job recovery and state-machine consolidation remain open. No personal data fixtures.

P1.13: four schema-specific labelled-text adapters use exact minor units, explicit tax years and dates, exact loan rate basis points, nullable optional fields and page evidence. They are initial deterministic adapters, not claims of full CU/730/contract/loan PDF compatibility. Medical certificate remains limited to administrative dates. No clinical data extraction or external providers. No automatic financial posting. CI 46293088285 passed for the preceding review increment.
