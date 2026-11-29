# P1 — Document Ingestion & Financial Document Processing

Scope: backend only. Source mapping: LMF-01–03, DOC-01–05, DOC-07; DOCUMENT_SOURCE_AUDIT.md.
Status is evidence-based; IMPLEMENTED means code exists, not acceptance complete.

| ID | Task | State | Implementation | Test | Commit | Block |
|---|---|---|---|---|---|---|
| P1.01 | Ingestion | IN_PROGRESS | Bounded upload, content MIME, encrypted registry | Feature tests added, not run | Initial foundation commit | Other inputs, API, authorization |
| P1.02 | Registry | IN_PROGRESS | Persistent metadata, explicit state enum, owner-scoped compare-and-swap and atomic transition audit | Feature tests added, CI pending | Foundation + lifecycle commit | Extraction/review version history and integration |
| P1.03 | Detector | IN_PROGRESS | Typed heuristic detector, unknown/ambiguous results, mandatory review | Unit tests added, CI pending | Lifecycle commit | PDF/OCR integration, representative coverage, manual classification |
| P1.04 | Deduplication | IN_PROGRESS | Owner + SHA-256 unique index, createOrFirst | Replay and owner tests added, not run | Initial foundation commit | Concurrent integration and reprocessing |
| P1.05 | PDF extraction | IN_PROGRESS | Existing plain-text service only | Not verified | — | Positioned pages and limits |
| P1.06 | Parser architecture | NOT_STARTED | — | — | — | — |
| P1.07 | Statement validation | NOT_STARTED | Existing reconciliation requires comparison | — | — | — |
| P1.08 | BancoPosta | NOT_STARTED | — | — | — | — |
| P1.09 | Trade Republic | NOT_STARTED | — | — | — | — |
| P1.10 | Payslip extraction | IN_PROGRESS | Existing extraction requires review and strict nullable values | Not verified | — | — |
| P1.11 | OCR | NOT_STARTED | — | — | — | — |
| P1.12 | Review | NOT_STARTED | — | — | — | — |
| P1.13 | Other adapters | NOT_STARTED | — | — | — | — |
| P1.14 | API authorization | NOT_STARTED | — | — | — | — |
| P1.15 | Integration tests | IN_PROGRESS | Initial synthetic feature tests | Not run | Initial foundation commit | CI evidence |

Design choice: bounded encrypted database payloads avoid public URLs and file/DB atomicity mismatch; this is a foundation, not a finalized retention or high-volume storage design. No endpoint or posting path is added. Only authenticated callers with a verified owner may use the service once API integration is implemented. No real financial data or personal repository access.

Second increment: processing transitions are owner-scoped and audited transactionally. Validation is deliberately inaccessible through the generic transition service until evidence-backed review exists. Classification scores are qualitative heuristics and never authorize posting. Foundation CI run 46290901419 was still running when this increment started.
