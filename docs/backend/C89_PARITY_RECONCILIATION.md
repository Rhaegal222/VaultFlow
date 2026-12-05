# C89 — Canonical parity reconciliation and integration gate checkpoint

2026-11-30 Europe/Rome. Independent P0.11, no policy or implementation authority. Shared intake 74d05aea2f1e8b0b45018f979181837ea7f43657. AGENTS, canonical protocol, P0 progress, current issue/PR queue and recent specialist handoffs read; no private data. All checks below refer to immutable pins, not later branch state.

## Register consistency

Parsed canonical primary rows/headings (not historical appended evidence tables):
| Register | Exact blob at shared intake | Unique IDs | Current owner/state result |
|---|---|---:|---|
| P0_11_RULE_ACCEPTANCE_LEDGER.md | 2feaaa1ed2783c31e93c4d444063ee4005726da5 | 65 | 65 scoped dossiers |
| ACCEPTANCE_TEST_MATRIX.md | 033ab73b255fb2098fe4a337f9aa23a7f840ce95 | 65 | 65/65 agree |
| FUNCTIONAL_PARITY_MATRIX.md | 4ced5dcff6e24c1b33ca3fef48bb92c8a478b932 | 65 | 65/65 agree |
| BUSINESS_RULES_CATALOG.md | b7d35b53db5cbcb2b3d31bdc65185279fec91006 | 65 | 65/65 agree |
| RULE_IMPLEMENTATION_TRACEABILITY.md | da885b98fe2476213ba3d34cbfd986317e754e4d | 65 | 62 same historical state, 3 explicitly historical differences |

Historical heading differences BR-05 DIVERGENT, DOC-09 and LMF-04 ABSENT versus current PARTIAL in all four current registers. Preserve historical headings, append explicit current overlay rather than rewrite audit history. All owners agree. No missing/duplicate rule in these primary tables/headings. CANONICAL_BACKLOG.md 1adb9750d0cdb296d2238e72c4e1d2f781692ecb: 38 P2–P5 packages assign 56 rules exactly once, P1 nine rules; no missing or duplicate assignment. G-01..04 retained; prior DAG evidence not independently rerun. 325 scenario groups retained (not fresh assertion count).

| Owner | PARTIAL | ABSENT | DIVERGENT | DEFECTIVE | Total |
|---|---:|---:|---:|---:|---:|
| P1 | 9 | 0 | 0 | 0 | 9 |
| P2 | 7 | 0 | 0 | 0 | 7 |
| P3 | 14 | 4 | 0 | 0 | 18 |
| P4 | 8 | 0 | 1 | 0 | 9 |
| P5 | 14 | 4 | 2 | 2 | 22 |
| Total | 52 | 8 | 3 | 2 | 65 |

## Shared versus specialist tree and CI

Untruncated tree comparison of all blob paths under vaultflow_backend (includes configuration/lock; not a new semantic inventory). Counts relative to shared, not merge delta or deletion authorization.
| Pin | Blobs | Only specialist | Different shared path | Only shared | Backend CI |
|---|---:|---:|---:|---:|---:|
| Shared 74d05aea2f1e8b0b45018f979181837ea7f43657 | 549 | 0 | 0 | 0 | 46330658558 pending at observation |
| P3 ba631f6019070f03aaeab3f21bb6cd3e34bc9613 | 559 | 15 | 17 | 5 | 46330649250/job 141559436857 FAILURE 504 passed/2 failed/4251 assertions/one notice |
| P4 65eb5673529dcf69d7f6078416f9deeaad5f7009 | 604 | 55 | 11 | 0 | 46330560457/job 141559157536 FAILURE 530 passed/19 failed/3813 assertions/one notice |
| P5 af8cb6e3b7639cb957d1b15ac919ac2c344a22b2 | 581 | 32 | 10 | 0 | 46330583047/job 141559229566 FAILURE 515 passed/19 failed/4230 assertions/one notice |

Logs inspected for failure classes and counts; previous green runs retained as historical scoped evidence. Push privacy SUCCESS at all four pins; PR privacy P3 46330657537 and P4 46330565346 FAILURE, P5 46330587867 SUCCESS. Cause not independently re-read for these exact runs. #14/#16 remain blocked; no bypass or leak inference.

## Priority 0: integration regressions already assigned

- #30 P4/P5 failure logs: DocumentDeduplicationConcurrencyTest, LedgerConcurrencyTest, PublicFxComparisonReceiptTest, ReconciliationConcurrencyTest, StatementImportConcurrencyTest; SQLSTATE 42723 and 42P01. Shared correction 74d05aea changes migration database/migrations/2026_11_30_233000_create_public_fx_comparison_receipts.php from specialist blob 58ba34d26daebc66be79888e2171c01fc9afd800 to 7ec35e6c610abe6fd68bfb73c515a52595f32c8e; PublicFxComparisonReceiptTest from 15d82b92cdfd4ec3deb60c8770d448ee66efdc45 to a636b1f83e8ee6cd7908c39895097382e857aba5. P2 reports CREATE OR REPLACE function and preserved guards; correction execution pending, require exact full CI after synchronization and test rebuild. Receipt source e0d20425f060a89e1e509583a3d9bfcffc453542 unchanged in P4 and shared; no new authority or statutory rate. No duplicate issue.
- #29 P3 two failures ReconciledLedgerPostingTest and StandaloneLedgerPostingTest: ValidationException 'Valid owned held revision and bounded source scope required.' Exact root cause not independently established; specialist previously reported lock-order concern and incomplete source graph. Return to P3/P2 for diagnosis, preserve held authority and original postings, no weakening.
- #32/#33 P4 branch-only correction: GoalProjectionService 0ffcd37f70ac6e6b9e0213f08f63a7da37b95d89, FinancialGoalController baa9a8679e92872130620654f41adfc893e8ea4a, GoalProjectionBoundaryTest e119cc68a900dd1cfb0b376c457dfa109f47e02d. Selected source/test assertions reviewed: post-month-zero explicit at_least/at_most, omitted direction unknown, exact minor-unit strings, HTTP horizon and malformed array denial, service horizon/scenario/flow bounds. Named class PASS on failed E11 P4 run, not full CI acceptance; technical bounds not owner-approved defaults; exact corrected integrated rerun and P0.06 review #33, write-path and UI compatibility still required.
- #39 P3 FinancialAlertEvidence 1149c725aa686fa1c547bcbab728de8459b37bc5 branch-only; named test alert evidence distinguishes known zero unknown stale and producer errors PASS in failed P3 run. Producer-only evidence, no complete consumer alert lifecycle or outbox; body review next.
- #26 P5 DeviceSessionAuthentication f4961c24fc97a3888648e5afbd6fad5502029c9f branch-only, named class PASS in failed P5 run. No route activation or full security acceptance inferred.

## Prioritized disposition queue

Operational ordering proposed, not new owner approval. Do not block unrelated safe work.
| Priority | Issues | Closure condition |
|---|---|---|
| Integration/release hold | #14 #16 #30 #29 | Exact corrected CI, joint lock/revision contract and security disposition; no #15 merge |
| Financial integrity | #6 #9 #36 #39 #31 #32 | Reviewed canonical posting, coverage and unknown semantics, explicit dates/target direction; no automatic promotion |
| Security/authorization | #26 #27 #34 #35 #37 #33 #21 #22 #25 #38 | Fail closed, device/owner isolation, safe transport/logs, no mock or stale entitlement, resource bounds |
| Consumer and release contracts | #8 #12 #20 #23 #24 #28 | Immutable report, fiscal provenance, civil dates, trusted release, bounded pagination and replay |
| Coordination | #7, PRs #11/#18/#19 | Exact pins, acknowledgments, independent review |

## Rule-transition disposition and baseline

Every rule retains its current formal state. P1 supported-scope 15/15 does not close universal layout or full historical intake; P2 seven rules retain revision and provenance gates; P3 recurrence/actual/alert primitives are not complete integrated posting or every consumer; P4 FX/goal subset not full valuation/projection or strategy, current CI red; P5 session/recovery subset not public activation, native/security or platform parity. No rule meets IMPLEMENTED_TESTED or IMPLEMENTED_UNVERIFIED full-contract transition at this checkpoint. The 65 dossiers include gap-only records. No combined implementation percentage. Reconcile detailed remaining semantic conditions before baseline closure, do not require all future implementation to be complete.

CON-08 explicitly approved overlay retained; current 22 dispositions: 7 APPROVED, 3 DERIVED, 6 TECHNICAL, 5 OWNER_INPUT (CON-05 reservation overlap/priority/release; CON-12 calendar anchor/fallback/holiday; CON-13 contribution timing and sustained crossing; CON-16 provider consent/retention/fields; CON-19 offline grace/outage), 1 EVIDENCE. No new defaults chosen. P0.11.01/.03/.08 remain completed known scope; .02/.04/.05/.06/.07/.09/.10 remain partial, 3/10 baseline and continuous active; .06 explicit owner acceptance still pending. P0.10 1726 residual IDs/349 conditional gates retained; no blanket semantic closure. Earlier completion report contains dated pre-lock evidence, not current CI status; this checkpoint is current overlay.

Next C90: recheck shared 74d05ae migration correction CI, exact synchronized P3/P4/P5 regressions, independently review #29 source graph/lock contract and #30 receipt admission and no authority, then #32/#33 and #39 focused acceptance. Preserve prior evidence and no promotion until exact gates met.
