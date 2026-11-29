# P1 acceptance gates

This is a closure checklist, not a completion certificate. All fixtures must be synthetic. CI must pass on PostgreSQL 17, the sole supported backend database. Historical SQLite results remain evidence of prior runs only. Do not copy private documents.

| Task | Remaining acceptance gate |
|---|---|
| P1.01 | Validate text/CSV/images/PDF intake and rejected uploads through authenticated API; enforce input bounds. |
| P1.02 | Consolidate transitions, revisions, processing failures, competence metadata and recovery. |
| P1.03 | Manual classification, ambiguous and unknown fixtures, bank/broker distinction. |
| P1.04 | Concurrent same-owner replay, distinct owners, changed versions and explicit reprocessing. |
| P1.05 | Native positioned words, rows, multipage, malformed/encrypted/scanned PDF, isolated timeout. |
| P1.06 | Extensible injected registry, parser metadata, recognition, typed results and ambiguity tests. |
| P1.07 | Exact statement arithmetic, chronological order rules, required totals and native adapter integration. |
| P1.08 | Native BancoPosta column layout, wrapped descriptions, printed totals and multipage synthetic PDF. |
| P1.09 | Native Trade Republic cash/custody distinction, trades, PAC, fractional quantities and running balances. |
| P1.10 | Payroll fields, explicit competence and employer, legacy review migration, no invented values. |
| P1.11 | Mixed/scanned PDF tests, local OCR evidence, bounded retry and worker isolation. |
| P1.12 | Typed corrections and revalidation, manual classification, stale revisions and no unapproved posting. |
| P1.13 | Representative contract, CU, fiscal, loan and medical layouts; administrative medical data only. |
| P1.14 | Full-access token and owner isolation, cache prevention, deletion/retention, pagination and throttling. |
| P1.15 | End-to-end and negative tests with CI evidence; all remaining gates covered. |

The initial end-to-end PDF suite tests generated medical, payroll and **intermediate delimited** bank PDFs, malformed input, encryption and no automatic posting. It does not certify native bank PDFs. No task is marked COMPLETED merely because its initial unit tests pass.
