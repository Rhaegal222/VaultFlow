# C64 — P3 accounting authority and concurrent P2 API checkpoint

2026-11-29. Primary evidence pin a00922af5ae783c80374dd784f12ac25be8e4fed; salary controller pin 4adafac249d3af7f730ea667adfc182f15928ba2. Later HEAD 5a34329bd407bec720c0bc8c1a08bd2e23bbad68 (declared observation review/preview APIs) observed but not certified. AGENTS.md reviewed. Independent QA, no product changes or personal data access.

## P3 package-level traceability

Paths relative to vaultflow_backend. Direct body evidence where specified; supporting/gap associations elsewhere are not certified implementation. Existing catalog/backlog IDs preserved.

| Package / rules | Current evidence | Delegated acceptance |
|---|---|---|
| P3-C01 BR-01 | app/Services/TransactionService.php @ 9d70108e19c9efdf5eb1631f64f074f89d43257c create/importBatch/update/delete; app/Repositories/TransactionRepository.php @ bc6717b83f8a03a605c3f3e26b43ddf08c0babce create/createMany/update/delete; app/Data/Transactions/TransactionData.php @ 63fd3a3163998f81e14d84615cc9784b0c920e32; transactions migration @ 88a5b34220b64d622fb40e9435c1b8e32695f83a. Legacy CRUD. | Atomic ledger, exact input, SET, reversal, idempotency, same-account rejection. |
| P3-C02 BR-02 | Mutable CRUD supporting only; no dedicated period service identified in scoped tree. | Immutable closed periods, carry, adjustment, interest replay. |
| P3-C03 BR-03 | No dedicated recurrence normalizer identified; retained ABSENT. | Seven rational frequencies, unknown rejection, date schedules, rounding. |
| P3-C04 DOC-06 LMF-07 | TransactionRepository::getPaginated/getSince and ExportDossierService filters supporting only. | Classification precedence, refunds, trades, transfers, ambiguous installments. |
| P3-C05 BR-06 | Vehicle cap is not general budget authority. | Versioned plans/actuals, subscriptions, coverage, duplicate obligations. |
| P3-C06 BR-07 BR-17 | No dedicated fund allocation path identified; retained ABSENT. | Owned accounts, unique fund-period, virtual vs real reservation, atomic entries. |
| P3-C07 BR-08 | app/Services/CarExpenseService.php @ c95bfb67f8669770cfb2c7554de05bfa9b7c574c createExpense; app/Data/CarExpenseData.php @ 2e1837d51944fefac75db0fe02206ae549d1ab7d. Owner lock, annual cap. | Exact input, cap race, year crossover, recurrence, fund linkage. |
| P3-C08 BR-10 LMF-12 | app/Services/FinancialPlanning/DebtCarryCoverageService.php @ a4562d10a27c43be8360ffad2f157823e96be101 evaluate is planning only. | Principal/payment/reversal, receivables, realized vs estimated interest, day count. |
| P3-C09 BR-11 / P3-C11 LMF-08 | app/Services/Export/ExportDossierService.php @ 0b9e31e4a95853ca6679785b3441343adda19455 buildNetWorthSummary, transactionsByCategorySection, savingsRateSection; app/Services/FinancialPlanning/PortfolioSnapshotService.php @ e65bd33f2780a0adc828c6ffd67dc6404ea5b947 summarize. Limited summaries. | Coverage, as-of cutoff, FX, liabilities, no duplication, exact arithmetic, complete months, null vs zero. |
| P3-C10 BR-16 LMF-09 | C63 DOC-09/LMF-04 salary chain and new P2 command controller. | Competence/payment, multiple employers, due date, exceptional payments, actual receipt. |
| P3-C12 LMF-10 | PortfolioSnapshotService reserve test is supporting only. | Priority/checklist, reserve once, expected vs actual. |
| P3-C13 LMF-11 | No dedicated recurring detector identified; retained ABSENT. | Merchant, interval/amount tolerance, sparse data and cessation coverage. |
| P3-C14 LMF-13 | P1 DOC-07/LMF-03 upstream payroll evidence only. | Typed hours/days, latest verified revision, annual/cumulative semantics. |

## Findings

- C64-01 P3-C01/C02: TransactionService::create explicitly defers balance update. Repository createMany inserts sequentially without an enclosing transaction at that boundary, importBatch then runs matching separately. update/delete mutate/remove records, not immutable reversal. Legacy DTO is float. Require single exact posting authority, rollback, replay, concurrency and closed-period tests. CRUD PASS is not ledger certification.
- C64-02 P3-C09/C11/P5-C08: ExportDossierService sums asset/flow values as float, renders EUR, excludes flagged internal transfers but lacks FX/coverage/liability handling or upper date bound (getSince uses >= only). PortfolioSnapshotService validates supplied EUR values but uses floating-point interest and has no duplicate exposure identity or liability coverage. Test future transactions, mixed currency, incomplete periods, refunds, no-income and no duplication.
- C64-03 P3-C07: vehicle owner lock and BCMath cap are real support, but CarExpenseData is float and createExpense formats to two decimals after conversion. No recurrence/fund linkage in this service. Require exact request/DTO validation and race/year boundary tests.
- C64-04 P2: ReconciliationController @ fcfb28417248024049c66c2e74de5e890d1fb503 imports/rows/submit/runStatus/reviewOverlap/confirmTransfer/reverseTransfer/completeness/salary and routes/api/v1/documents.php @ e11d0f4570d0ac6f78ebfc7f6684f275f3751c10 reviewed under private auth:sanctum, two-factor and throttle boundary. Owner pagination, prohibited caller transfer window. StatementProcessingRuns @ d54d9e7ae6569df045303677c7b56cc095753d54 submit/status/execute/finish and ProcessStatementReconciliation @ 662fb3ae2f7d57fb1a91854ed901a5ca5395ed2b use encryption, operation replay, after-commit dispatch, leases and token-conditioned completion. Require independent queue recovery after dispatch failure/worker death, overlapping lease and underlying side-effect idempotency tests, retention and foreign-ID/full-token route coverage. No queue failure reproduced.
- C64-05 P2 salary: SalaryReconciliationController @ c402721f30d7ab9889e99fbde120812f3d1ca13f at salary pin declares owner identity, versioned obligation, explicit EUR payroll link, whole-movement allocation and reversal; caller amount prohibited. No verified employer authority inferred. Current route delta/test bodies not independently certified at salary pin.

## Runtime evidence

Backend CI 46314839142, job 141509255188, pin 2cb20e8256ac5abeea7b8db51645ed53bba162e6: 291 passed, 1381 assertions, one notice, PostgreSQL 17.12. Eight observed PASS names: TransactionRepositoryTest @ fbc130b40be48cde241b1ffae8e1b1fb1dceac test_create_update_and_delete, test_get_since_filters_by_date_and_optional_types, test_get_paginated_filters_by_type_and_excludes_transfers, test_the_container_resolves_transaction_interface_to_transaction_repository, test_find_unmatched_transfer_candidates_excludes_transfers_and_matched_rows; CarExpenseTest @ 46fae3646df4873217de30eabe013e262d5ad197 test_it_stores_car_expense_via_api_v1, test_it_prevents_budget_overflow, test_other_users_and_unassigned_legacy_expenses_do_not_consume_budget. Bodies reviewed at primary evidence pin; no independent concurrency or canonical posting evidence.

Backend CI 46315044875 job 141509913121 at primary pin: 293 passed, 1428 assertions, one notice; log shows exact transfer API requires full token and preserves history; reconciliation run and history API is private bounded and replayable. New API test bodies not yet independently reviewed; execution evidence only. Privacy prevention 46315045502 success at primary pin. No certification of later salary/observation API changes.

## State and handoff

Static findings/acceptance obligations, not reproduced bugs. No changes to parity states or official milestones. C63 baseline retained: 65 rules, 38 packages; 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE. P0.11.01/.03/.08 completed known scope; BASELINE PARTIAL, CONTINUOUS active. C63 detailed 16-rule chain count preserved until all cross-register links and updated counts reconciled. Salary pin untruncated tree 383 scoped paths (prior 381); inventory not reindexed here. 1726 historical residual IDs/349 gates remain. No tests newly executed by QA.

Publish standalone checkpoint to avoid concurrent overwrite; multi-register write failed. Next reconcile P0_PROGRESS, traceability, inventory, acceptance and contract registers; verify latest P2 salary and observation APIs, queue/schema/test blobs and runtime. Continue P3 exact route/schema/assertion traceability. No new application changes, deployment or policy approval.
