# Rule-to-backend implementation traceability — cycle 35

Pinned source inventory: 0cf28f2ee758bbcb00a1b2d49fbd657b753db9da; inventory blob 6900c0130e0a6d7351b120616d6119f21da791da; catalog blob c5bf0bb19ed89db288c63ede2a2b2901e8a4d0ed. Links are candidate associations to actual indexed paths and declarations, not fresh body/assertion or route authorization evidence. Historical parity states deliberately retained. Group-level associations may include supporting components rather than direct implementations. No code change or test run. PostgreSQL 17 only for future acceptance.

## BR-01 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-01; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/TransactionService.php` @ `9d70108e19c9`: TransactionService; __construct; getPaginated; create; importBatch; update; delete |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Data/Transactions/TransactionData.php` @ `f225e39aeeaf`: TransactionData; __construct |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Http/Controllers/Api/V1/TransactionController.php` @ `b2e5a4009519`: TransactionController; __construct; index; import; store; show; update; destroy |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/TransactionRepositoryTest.php

**Gap to verify:** Atomic ledger, revision and closing contracts not established

## BR-02 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-02; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/TransactionService.php` @ `9d70108e19c9`: TransactionService; __construct; getPaginated; create; importBatch; update; delete |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Data/Transactions/TransactionData.php` @ `f225e39aeeaf`: TransactionData; __construct |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Http/Controllers/Api/V1/TransactionController.php` @ `b2e5a4009519`: TransactionController; __construct; index; import; store; show; update; destroy |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Atomic ledger, revision and closing contracts not established

## BR-03 — P3 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#br-03; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- No dedicated candidate identified in snapshot.

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Dedicated implementation not identified; confirm actual contract absence and acceptance tests.

## BR-04 — P2 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-04; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/TransactionService.php` @ `9d70108e19c9`: TransactionService; __construct; getPaginated; create; importBatch; update; delete |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Http/Requests/Transactions/ImportTransactionsRequest.php` @ `e53be6d9653b`: ImportTransactionsRequest; authorize; rules; toDtos |
- `app/Http/Controllers/Api/V1/TransactionController.php` @ `b2e5a4009519`: TransactionController; __construct; index; import; store; show; update; destroy |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/FinancialAuthorizationTest.php; tests/Feature/TransactionRepositoryTest.php

**Gap to verify:** Account-scoped posting idempotency, source links and overlap review

## BR-05 — P2 — historical DIVERGENT

Catalog: BUSINESS_RULES_CATALOG.md#br-05; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Transactions/TransactionTransferMatchingService.php` @ `0ef42f270248`: TransactionTransferMatchingService; __construct; matchForUser; match; findBestInflow; sameAmount |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/TransactionRepositoryTest.php; tests/Feature/TransactionTransferMatchingServiceTest.php; tests/Unit/StatementReconciliationServiceTest.php

**Gap to verify:** Greedy vs unique match, currency/tolerance, atomic locks and reuse

## BR-06 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-06; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/CarExpenseService.php` @ `c95bfb67f866`: CarExpenseService; __construct; createExpense |
- `app/Repositories/CarExpenseRepository.php` @ `bd2f94741727`: CarExpenseRepository; create; getYearlyTotal; getYearlyTotalByType |
- `app/Models/CarExpense.php` @ `6965bc50c16f`: CarExpense |
- `app/Data/CarExpenseData.php` @ `2e1837d51944`: CarExpenseData; __construct |
- `app/Http/Controllers/Api/V1/CarExpenseController.php` @ `0b67eef11433`: CarExpenseController; store |
- `app/Http/Requests/StoreCarExpenseRequest.php` @ `f7f8d07a7a52`: StoreCarExpenseRequest; authorize; rules; toDto |
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2025_12_28_133312_create_car_expenses_table.php; database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/expenses.php: prefix expenses; post /car-expenses |; routes/api/v1/exports.php: get dossier |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** General recurrence, fund linkage and budget plan not established; Canonical coverage-aware analytics, liabilities and classification

## BR-07 — P3 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#br-07; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- No dedicated candidate identified in snapshot.

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Dedicated implementation not identified; confirm actual contract absence and acceptance tests.

## BR-08 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-08; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/CarExpenseService.php` @ `c95bfb67f866`: CarExpenseService; __construct; createExpense |
- `app/Repositories/CarExpenseRepository.php` @ `bd2f94741727`: CarExpenseRepository; create; getYearlyTotal; getYearlyTotalByType |
- `app/Models/CarExpense.php` @ `6965bc50c16f`: CarExpense |
- `app/Data/CarExpenseData.php` @ `2e1837d51944`: CarExpenseData; __construct |
- `app/Http/Controllers/Api/V1/CarExpenseController.php` @ `0b67eef11433`: CarExpenseController; store |
- `app/Http/Requests/StoreCarExpenseRequest.php` @ `f7f8d07a7a52`: StoreCarExpenseRequest; authorize; rules; toDto |

**Migration candidates:** database/migrations/2025_12_28_133312_create_car_expenses_table.php; database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php

**Route fragments:** routes/api/v1/expenses.php: prefix expenses; post /car-expenses |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/CarExpenseTest.php

**Gap to verify:** General recurrence, fund linkage and budget plan not established

## BR-09 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-09; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/AssetCryptoSearchTest.php; tests/Unit/AssetCryptoPriceServiceTest.php; tests/Unit/PortfolioSnapshotServiceTest.php

**Gap to verify:** Dated provenance, exact precision, FX and scoped valuation

## BR-10 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-10; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/FinancialPlanning/Arbitrage/LoanCashFlowBuilder.php` @ `9c2c4a94d27d`: LoanCashFlowBuilder; build; date |
- `app/Services/FinancialPlanning/DebtCarryCoverageService.php` @ `a4562d10a27c`: DebtCarryCoverageService; evaluate |
- `app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php` @ `12a2f76f4f7f`: CostAndTaxEngine; afterTaxCoupon; capitalGainAfterTax; annualCustodyCost; validate |

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/DatedArbitrageComparatorTest.php; tests/Unit/DebtCarryCoverageServiceTest.php; tests/Unit/FinancialScenarioServiceTest.php

**Gap to verify:** Persistent debt/receivable ledger and payment allocation not established

## BR-11 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-11; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/exports.php: get dossier |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/FinancialScenarioServiceTest.php; tests/Unit/PortfolioSnapshotServiceTest.php

**Gap to verify:** Canonical coverage-aware analytics, liabilities and classification

## BR-12 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-12; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialGoalService.php` @ `e250b56ad017`: FinancialGoalService; __construct; getAll; create; update; delete; currentTrackedBalance |
- `app/Services/GoalScenarioService.php` @ `bfa6a5a5c358`: GoalScenarioService; __construct; create; update; delete |
- `app/Services/GoalProjectionService.php` @ `ead9da48a9e3`: GoalProjectionService; projectGoal; projectScenario; hasCrossedTarget; groupOneTimeCostsByMonth; sumCostsForMonth |
- `app/Services/FinancialPlanning/WealthProjectionService.php` @ `b7babe8c26da`: WealthProjectionService; project |
- `app/Contracts/Goal/FinancialGoalInterface.php` @ `f0df797214c6`: FinancialGoalInterface; getAll; create; update; delete |
- `app/Contracts/Goal/GoalScenarioInterface.php` @ `a05c6afd5cdc`: GoalScenarioInterface; create; update; delete |
- `app/Data/Goals/FinancialGoalData.php` @ `9cc711c906be`: FinancialGoalData; __construct |
- `app/Data/Goals/GoalScenarioData.php` @ `2daa176a441f`: GoalScenarioData; __construct |
- `app/Models/FinancialGoal.php` @ `8ddb5fd52592`: FinancialGoal; user; scenarios |
- `app/Models/GoalScenario.php` @ `d7894799971a`: GoalScenario; goal |
- `app/Repositories/FinancialGoalRepository.php` @ `9175bb8d9bef`: FinancialGoalRepository; getAll; create; update; delete |
- `app/Repositories/GoalScenarioRepository.php` @ `e6ec6455c211`: GoalScenarioRepository; create; update; delete |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |

**Migration candidates:** database/migrations/2026_09_23_000005_create_financial_goals_table.php; database/migrations/2026_09_23_000006_create_goal_scenarios_table.php

**Route fragments:** routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/WealthProjectionServiceTest.php

**Gap to verify:** Shared exact projection kernel, scope and rate convention

## BR-13 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-13; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/Strategies/StrategyRegistry.php` @ `7982f65b08ce`: StrategyRegistry; __construct; evaluate; keys |
- `app/Services/FinancialPlanning/Strategies/FinancialStrategy.php` @ `e4da5532fecd`: FinancialStrategy; key; evaluate |
- `app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php` @ `daa97365896d`: FinancingInvestmentArbitrageStrategy; key; evaluate; nonnegative; cashflows |
- `app/Trading/Domain/Risk/DecisionDisciplineGate.php` @ `ddb048c960f9`: DecisionDisciplineGate; assess; date |
- `app/Trading/Domain/Risk/RiskGate.php` @ `2a149f5acf6f`: RiskGate; assess |
- `app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php` @ `f487270abbc9`: OpportunityMonitor; screen |

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/FinancingInvestmentArbitrageStrategyTest.php

**Gap to verify:** Ordered workflow, versioned import and progress persistence not established

## BR-14 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-14; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Payslips/PayslipAnomalyService.php` @ `eaf0ea574110`: PayslipAnomalyService; __construct; detect; detectFlatNet; isConsecutiveMonth; flushFlatRun; detectDeviationFromAverage; detectTargetShortfall |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php; database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Device registry, preferences, allowlist and durable alert delivery; Competence/payment separation, employer scope and salary matching

## BR-15 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-15; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/ReferenceData/ReferenceDataService.php` @ `00da08c224a6`: ReferenceDataService; __construct; taxBrackets; bankProfiles |
- `app/Contracts/ReferenceData/ReferenceDataInterface.php` @ `bf61127c21b5`: ReferenceDataInterface; findBrackets; latestYear |
- `app/Repositories/ReferenceData/ReferenceDataRepository.php` @ `c66bd14cc240`: ReferenceDataRepository; findBrackets; latestYear |
- `app/Http/Controllers/Api/V1/ReferenceDataController.php` @ `1bd3fd6875d4`: ReferenceDataController; __construct; taxBrackets; bankProfiles |
- `app/Models/TaxBracket.php` @ `b61c8a5d0e77`: TaxBracket; casts |
- `app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php` @ `12a2f76f4f7f`: CostAndTaxEngine; afterTaxCoupon; capitalGainAfterTax; annualCustodyCost; validate |

**Migration candidates:** database/migrations/2026_09_23_000001_create_tax_brackets_table.php

**Route fragments:** routes/api/v1/reference.php: prefix reference; get /tax-brackets; get /bank-profiles; get /insights |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/FinancialArbitrageEnginesTest.php

**Gap to verify:** Dated statutory calculation and eligibility registry

## BR-16 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-16; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Payslips/PayslipAnomalyService.php` @ `eaf0ea574110`: PayslipAnomalyService; __construct; detect; detectFlatNet; isConsecutiveMonth; flushFlatRun; detectDeviationFromAverage; detectTargetShortfall |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Competence/payment separation, employer scope and salary matching

## BR-17 — P3 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#br-17; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- No dedicated candidate identified in snapshot.

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Dedicated implementation not identified; confirm actual contract absence and acceptance tests.

## BR-18 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-18; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialGoalService.php` @ `e250b56ad017`: FinancialGoalService; __construct; getAll; create; update; delete; currentTrackedBalance |
- `app/Services/GoalScenarioService.php` @ `bfa6a5a5c358`: GoalScenarioService; __construct; create; update; delete |
- `app/Services/GoalProjectionService.php` @ `ead9da48a9e3`: GoalProjectionService; projectGoal; projectScenario; hasCrossedTarget; groupOneTimeCostsByMonth; sumCostsForMonth |
- `app/Services/FinancialPlanning/WealthProjectionService.php` @ `b7babe8c26da`: WealthProjectionService; project |
- `app/Contracts/Goal/FinancialGoalInterface.php` @ `f0df797214c6`: FinancialGoalInterface; getAll; create; update; delete |
- `app/Contracts/Goal/GoalScenarioInterface.php` @ `a05c6afd5cdc`: GoalScenarioInterface; create; update; delete |
- `app/Data/Goals/FinancialGoalData.php` @ `9cc711c906be`: FinancialGoalData; __construct |
- `app/Data/Goals/GoalScenarioData.php` @ `2daa176a441f`: GoalScenarioData; __construct |
- `app/Models/FinancialGoal.php` @ `8ddb5fd52592`: FinancialGoal; user; scenarios |
- `app/Models/GoalScenario.php` @ `d7894799971a`: GoalScenario; goal |
- `app/Repositories/FinancialGoalRepository.php` @ `9175bb8d9bef`: FinancialGoalRepository; getAll; create; update; delete |
- `app/Repositories/GoalScenarioRepository.php` @ `e6ec6455c211`: GoalScenarioRepository; create; update; delete |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_09_23_000005_create_financial_goals_table.php; database/migrations/2026_09_23_000006_create_goal_scenarios_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/FinancialAuthorizationTest.php

**Gap to verify:** Shared exact projection kernel, scope and rate convention; Dated provenance, exact precision, FX and scoped valuation

## BR-19 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#br-19; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/Strategies/StrategyRegistry.php` @ `7982f65b08ce`: StrategyRegistry; __construct; evaluate; keys |
- `app/Services/FinancialPlanning/Strategies/FinancialStrategy.php` @ `e4da5532fecd`: FinancialStrategy; key; evaluate |
- `app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php` @ `daa97365896d`: FinancingInvestmentArbitrageStrategy; key; evaluate; nonnegative; cashflows |
- `app/Trading/Domain/Risk/DecisionDisciplineGate.php` @ `ddb048c960f9`: DecisionDisciplineGate; assess; date |
- `app/Trading/Domain/Risk/RiskGate.php` @ `2a149f5acf6f`: RiskGate; assess |
- `app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php` @ `f487270abbc9`: OpportunityMonitor; screen |

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Ordered workflow, versioned import and progress persistence not established

## BR-20 — P5 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#br-20; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Services/AppControl/AppVersionService.php` @ `f89b77520f68`: AppVersionService; check; update |
- `app/Http/Controllers/Api/V1/VersionController.php` @ `48392ed997e8`: VersionController; check; update |
- `app/Models/AppConfig.php` @ `cb2339df4f80`: AppConfig |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |

**Migration candidates:** database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2026_01_10_043800_create_app_configs_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/system.php: prefix system; get /version/check |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Sync, entitlement and device lifecycle integration

## BR-21 — P5 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#br-21; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Full owner/role/entitlement matrix and bounded API contract

## DOC-01 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-01; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Contracts/Documents/PdfExtractor.php` @ `ead099dedf32`: PdfExtractor; extract |
- `app/Services/Documents/PopplerPdfExtractor.php` @ `620297cadff0`: PopplerPdfExtractor; __construct; extract; number |
- `app/Services/Documents/SmalotPdfExtractor.php` @ `6cb132e1fd35`: SmalotPdfExtractor; extract |
- `app/Data/Documents/PdfExtraction.php` @ `795fb9fedf3c`: PdfExtraction; __construct; text; pagesWithoutText |
- `app/Services/Documents/PdfLayoutRows.php` @ `834e31f1fa0f`: PdfLayoutRows; rows |
- `app/Services/Documents/BoundedDocumentProcess.php` @ `c658920acfc1`: BoundedDocumentProcess; run |
- `app/Contracts/Documents/OcrProvider.php` @ `a1fed3e48b5d`: OcrProvider; id; isLocal; recognize |
- `app/Services/Documents/TesseractOcrProvider.php` @ `59d808d8d5bd`: TesseractOcrProvider; __construct; id; isLocal; recognize |
- `app/Services/Documents/LocalPdfOcrFallback.php` @ `f359eda06555`: LocalPdfOcrFallback; __construct; fill |

**Migration candidates:** database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/DocumentPdfIntegrationTest.php; tests/Unit/BancoPostaPositionedTest.php; tests/Unit/DocumentProcessResourceTest.php; tests/Unit/LocalOcrTest.php; tests/Unit/PdfExtractionTest.php; tests/Unit/PdfTextExtractionServiceTest.php; tests/Unit/PopplerPdfExtractorTest.php

**Gap to verify:** Layout ambiguity, OCR integration and full isolation

## DOC-02 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-02; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/BancoPostaStatementParser.php` @ `c1194934f4f4`: BancoPostaStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/BancoPostaPositionedLayout.php` @ `9f95da1f2b1b`: BancoPostaPositionedLayout; normalize; header |
- `app/Services/Documents/TradeRepublicStatementParser.php` @ `aa3f0921be8d`: TradeRepublicStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/TradeRepublicPositionedLayout.php` @ `fda4ee7f2a24`: TradeRepublicPositionedLayout; normalize |
- `app/Services/Documents/DelimitedStatementParser.php` @ `f6c5d5b675e4`: DelimitedStatementParser; institution; separator; movement; version; supports; date; money; parseStatement; parse |
- `app/Contracts/Documents/StatementParser.php` @ `f87ab75bf11a`: StatementParser; parseStatement |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Data/Documents/StatementValidation.php` @ `7b062ff7bc96`: StatementValidation; __construct; balances |
- `app/Services/Documents/ExactMoney.php` @ `411b287090d4`: ExactMoney; parse |

**Migration candidates:** database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/BancoPostaPositionedTest.php; tests/Unit/DelimitedStatementParserTest.php; tests/Unit/StatementValidatorTest.php

**Gap to verify:** Native layout representative evidence, required totals and custody/MMF completeness

## DOC-03 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-03; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/BancoPostaStatementParser.php` @ `c1194934f4f4`: BancoPostaStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/BancoPostaPositionedLayout.php` @ `9f95da1f2b1b`: BancoPostaPositionedLayout; normalize; header |
- `app/Services/Documents/TradeRepublicStatementParser.php` @ `aa3f0921be8d`: TradeRepublicStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/TradeRepublicPositionedLayout.php` @ `fda4ee7f2a24`: TradeRepublicPositionedLayout; normalize |
- `app/Services/Documents/DelimitedStatementParser.php` @ `f6c5d5b675e4`: DelimitedStatementParser; institution; separator; movement; version; supports; date; money; parseStatement; parse |
- `app/Contracts/Documents/StatementParser.php` @ `f87ab75bf11a`: StatementParser; parseStatement |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Data/Documents/StatementValidation.php` @ `7b062ff7bc96`: StatementValidation; __construct; balances |
- `app/Services/Documents/ExactMoney.php` @ `411b287090d4`: ExactMoney; parse |

**Migration candidates:** database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/DelimitedStatementParserTest.php; tests/Unit/StatementValidatorTest.php; tests/Unit/TradeRepublicPositionedTest.php

**Gap to verify:** Native layout representative evidence, required totals and custody/MMF completeness

## DOC-04 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-04; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/BancoPostaStatementParser.php` @ `c1194934f4f4`: BancoPostaStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/BancoPostaPositionedLayout.php` @ `9f95da1f2b1b`: BancoPostaPositionedLayout; normalize; header |
- `app/Services/Documents/TradeRepublicStatementParser.php` @ `aa3f0921be8d`: TradeRepublicStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/TradeRepublicPositionedLayout.php` @ `fda4ee7f2a24`: TradeRepublicPositionedLayout; normalize |
- `app/Services/Documents/DelimitedStatementParser.php` @ `f6c5d5b675e4`: DelimitedStatementParser; institution; separator; movement; version; supports; date; money; parseStatement; parse |
- `app/Contracts/Documents/StatementParser.php` @ `f87ab75bf11a`: StatementParser; parseStatement |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Data/Documents/StatementValidation.php` @ `7b062ff7bc96`: StatementValidation; __construct; balances |
- `app/Services/Documents/ExactMoney.php` @ `411b287090d4`: ExactMoney; parse |

**Migration candidates:** database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/DelimitedStatementParserTest.php; tests/Unit/TradeRepublicPositionedTest.php

**Gap to verify:** Native layout representative evidence, required totals and custody/MMF completeness

## DOC-05 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-05; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/DocumentIngestionService.php` @ `447b68d7c16f`: DocumentIngestionService; ingest |
- `app/Services/Documents/DocumentLifecycleService.php` @ `95e5ae43ac5b`: DocumentLifecycleService; transition; record |
- `app/Services/Documents/DocumentTypeDetector.php` @ `feccedbdedab`: DocumentTypeDetector; detect |
- `app/Services/Documents/DocumentClassificationService.php` @ `901782ad7096`: DocumentClassificationService; classify |
- `app/Services/Documents/DocumentParserRegistry.php` @ `15b32613145c`: DocumentParserRegistry; __construct; catalog; register; select |
- `app/Services/Documents/DocumentProcessingService.php` @ `5c9d4dc8633b`: DocumentProcessingService; __construct; process; competence; event |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/DocumentRecoveryService.php` @ `db48b5e502bc`: DocumentRecoveryService; expire |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |
- `app/Models/DocumentReview.php` @ `af363a698a25`: DocumentReview |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Enums/DocumentStatus.php` @ `1deffdb79f99`: DocumentStatus; Received; Pending; Processing; Extracted; RequiresReview; Validated; Rejected; Failed; permits |
- `app/Enums/FinancialDocumentType.php` @ `bbe459889439`: FinancialDocumentType; Payslip; BankStatement; BrokerStatement; EmploymentContract; TaxCertificate; TaxDocument; LoanDocument; MedicalCertificate; Unknown |
- `app/Contracts/Documents/DocumentParser.php` @ `5b3c0e4d1a29`: DocumentParser; id; version; type; supports; parse |
- `app/Data/Documents/DocumentParseResult.php` @ `418aa55c4cfa`: DocumentParseResult; __construct |
- `app/Services/TransactionService.php` @ `9d70108e19c9`: TransactionService; __construct; getPaginated; create; importBatch; update; delete |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Http/Requests/Transactions/ImportTransactionsRequest.php` @ `e53be6d9653b`: ImportTransactionsRequest; authorize; rules; toDtos |
- `app/Http/Controllers/Api/V1/TransactionController.php` @ `b2e5a4009519`: TransactionController; __construct; index; import; store; show; update; destroy |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |

**Migration candidates:** database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190100_create_document_state_events_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php; database/migrations/2026_11_29_190300_add_document_processing_metadata.php; database/migrations/2026_11_29_190400_create_document_classifications_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/DocumentApiTest.php; tests/Feature/DocumentDeduplicationConcurrencyTest.php; tests/Feature/DocumentIngestionTest.php; tests/Feature/DocumentRegistryAcceptanceTest.php; tests/Unit/DelimitedStatementParserTest.php; tests/Unit/StatementValidatorTest.php

**Gap to verify:** Full end-to-end typed review and current acceptance per P1 ledger; Account-scoped posting idempotency, source links and overlap review

## DOC-06 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-06; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Transactions/TransactionTransferMatchingService.php` @ `0ef42f270248`: TransactionTransferMatchingService; __construct; matchForUser; match; findBestInflow; sameAmount |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/exports.php: get dossier |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Greedy vs unique match, currency/tolerance, atomic locks and reuse; Canonical coverage-aware analytics, liabilities and classification

## DOC-07 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-07; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/PayslipDocumentParser.php` @ `c4cffe85c7e9`: PayslipDocumentParser; id; version; type; supports; parse; field |
- `app/Services/Payslips/PayslipExtractionService.php` @ `a865e96b7169`: PayslipExtractionService; __construct; extractAndStore; parseAIResponse; resolveMonth |
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Data/Payslips/PayslipData.php` @ `816f6a8a1441`: PayslipData; __construct |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Http/Controllers/Api/V1/PayslipController.php` @ `3da18fc9fb48`: PayslipController; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/LabelledFinancialDocumentParser.php` @ `5fbfe07a10eb`: LabelledFinancialDocumentParser; __construct; id; version; type; supports; schema; parse; normalize; date |
- `app/Services/Documents/MedicalCertificateParser.php` @ `7a737aaf7d06`: MedicalCertificateParser; id; version; type; supports; parse |
- `app/Contracts/Documents/PdfExtractor.php` @ `ead099dedf32`: PdfExtractor; extract |
- `app/Services/Documents/PopplerPdfExtractor.php` @ `620297cadff0`: PopplerPdfExtractor; __construct; extract; number |
- `app/Services/Documents/SmalotPdfExtractor.php` @ `6cb132e1fd35`: SmalotPdfExtractor; extract |
- `app/Data/Documents/PdfExtraction.php` @ `795fb9fedf3c`: PdfExtraction; __construct; text; pagesWithoutText |
- `app/Services/Documents/PdfLayoutRows.php` @ `834e31f1fa0f`: PdfLayoutRows; rows |
- `app/Services/Documents/BoundedDocumentProcess.php` @ `c658920acfc1`: BoundedDocumentProcess; run |
- `app/Contracts/Documents/OcrProvider.php` @ `a1fed3e48b5d`: OcrProvider; id; isLocal; recognize |
- `app/Services/Documents/TesseractOcrProvider.php` @ `59d808d8d5bd`: TesseractOcrProvider; __construct; id; isLocal; recognize |
- `app/Services/Documents/LocalPdfOcrFallback.php` @ `f359eda06555`: LocalPdfOcrFallback; __construct; fill |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/DocumentPdfIntegrationTest.php; tests/Feature/DocumentReviewWorkflowTest.php; tests/Feature/PayslipUploadTest.php; tests/Unit/LocalOcrTest.php; tests/Unit/PayslipDocumentParserTest.php; tests/Unit/PdfTextExtractionServiceTest.php

**Gap to verify:** Legacy direct persistence, nullable typed review and full employment fields; Layout ambiguity, OCR integration and full isolation

## DOC-08 — P2 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#doc-08; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** No established coverage union or observation registry; Dated provenance, exact precision, FX and scoped valuation

## DOC-09 — P2 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#doc-09; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Payslips/PayslipAnomalyService.php` @ `eaf0ea574110`: PayslipAnomalyService; __construct; detect; detectFlatNet; isConsecutiveMonth; flushFlatRun; detectDeviationFromAverage; detectTargetShortfall |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Services/Transactions/TransactionTransferMatchingService.php` @ `0ef42f270248`: TransactionTransferMatchingService; __construct; matchForUser; match; findBestInflow; sameAmount |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Competence/payment separation, employer scope and salary matching; Greedy vs unique match, currency/tolerance, atomic locks and reuse

## LMF-01 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-01; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/DocumentIngestionService.php` @ `447b68d7c16f`: DocumentIngestionService; ingest |
- `app/Services/Documents/DocumentLifecycleService.php` @ `95e5ae43ac5b`: DocumentLifecycleService; transition; record |
- `app/Services/Documents/DocumentTypeDetector.php` @ `feccedbdedab`: DocumentTypeDetector; detect |
- `app/Services/Documents/DocumentClassificationService.php` @ `901782ad7096`: DocumentClassificationService; classify |
- `app/Services/Documents/DocumentParserRegistry.php` @ `15b32613145c`: DocumentParserRegistry; __construct; catalog; register; select |
- `app/Services/Documents/DocumentProcessingService.php` @ `5c9d4dc8633b`: DocumentProcessingService; __construct; process; competence; event |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/DocumentRecoveryService.php` @ `db48b5e502bc`: DocumentRecoveryService; expire |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |
- `app/Models/DocumentReview.php` @ `af363a698a25`: DocumentReview |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Enums/DocumentStatus.php` @ `1deffdb79f99`: DocumentStatus; Received; Pending; Processing; Extracted; RequiresReview; Validated; Rejected; Failed; permits |
- `app/Enums/FinancialDocumentType.php` @ `bbe459889439`: FinancialDocumentType; Payslip; BankStatement; BrokerStatement; EmploymentContract; TaxCertificate; TaxDocument; LoanDocument; MedicalCertificate; Unknown |
- `app/Contracts/Documents/DocumentParser.php` @ `5b3c0e4d1a29`: DocumentParser; id; version; type; supports; parse |
- `app/Data/Documents/DocumentParseResult.php` @ `418aa55c4cfa`: DocumentParseResult; __construct |

**Migration candidates:** database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190100_create_document_state_events_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php; database/migrations/2026_11_29_190300_add_document_processing_metadata.php; database/migrations/2026_11_29_190400_create_document_classifications_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/DocumentApiTest.php; tests/Feature/DocumentClassificationTest.php; tests/Feature/DocumentDeduplicationConcurrencyTest.php; tests/Feature/DocumentIngestionTest.php; tests/Feature/DocumentIntakeAcceptanceTest.php; tests/Feature/DocumentLifecycleTest.php; tests/Feature/DocumentParserRegistryIntegrationTest.php; tests/Feature/DocumentPdfIntegrationTest.php; tests/Feature/DocumentRecoveryCommandTest.php; tests/Feature/DocumentRegistryAcceptanceTest.php; tests/Feature/DocumentReviewWorkflowTest.php; tests/Unit/DocumentTypeDetectorTest.php; tests/Unit/LabelledFinancialDocumentParserTest.php; tests/Unit/MedicalCertificateParserTest.php

**Gap to verify:** Full end-to-end typed review and current acceptance per P1 ledger

## LMF-02 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-02; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/BancoPostaStatementParser.php` @ `c1194934f4f4`: BancoPostaStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/BancoPostaPositionedLayout.php` @ `9f95da1f2b1b`: BancoPostaPositionedLayout; normalize; header |
- `app/Services/Documents/TradeRepublicStatementParser.php` @ `aa3f0921be8d`: TradeRepublicStatementParser; version; parseStatement; id; type; institution; separator; movement |
- `app/Services/Documents/TradeRepublicPositionedLayout.php` @ `fda4ee7f2a24`: TradeRepublicPositionedLayout; normalize |
- `app/Services/Documents/DelimitedStatementParser.php` @ `f6c5d5b675e4`: DelimitedStatementParser; institution; separator; movement; version; supports; date; money; parseStatement; parse |
- `app/Contracts/Documents/StatementParser.php` @ `f87ab75bf11a`: StatementParser; parseStatement |
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Data/Documents/StatementMovement.php` @ `6124eab19299`: StatementMovement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Data/Documents/StatementValidation.php` @ `7b062ff7bc96`: StatementValidation; __construct; balances |
- `app/Services/Documents/ExactMoney.php` @ `411b287090d4`: ExactMoney; parse |
- `app/Contracts/Documents/PdfExtractor.php` @ `ead099dedf32`: PdfExtractor; extract |
- `app/Services/Documents/PopplerPdfExtractor.php` @ `620297cadff0`: PopplerPdfExtractor; __construct; extract; number |
- `app/Services/Documents/SmalotPdfExtractor.php` @ `6cb132e1fd35`: SmalotPdfExtractor; extract |
- `app/Data/Documents/PdfExtraction.php` @ `795fb9fedf3c`: PdfExtraction; __construct; text; pagesWithoutText |
- `app/Services/Documents/PdfLayoutRows.php` @ `834e31f1fa0f`: PdfLayoutRows; rows |
- `app/Services/Documents/BoundedDocumentProcess.php` @ `c658920acfc1`: BoundedDocumentProcess; run |
- `app/Contracts/Documents/OcrProvider.php` @ `a1fed3e48b5d`: OcrProvider; id; isLocal; recognize |
- `app/Services/Documents/TesseractOcrProvider.php` @ `59d808d8d5bd`: TesseractOcrProvider; __construct; id; isLocal; recognize |
- `app/Services/Documents/LocalPdfOcrFallback.php` @ `f359eda06555`: LocalPdfOcrFallback; __construct; fill |

**Migration candidates:** database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/DocumentParserRegistryIntegrationTest.php; tests/Unit/BancoPostaPositionedTest.php; tests/Unit/DelimitedStatementParserTest.php; tests/Unit/StatementValidatorTest.php; tests/Unit/TradeRepublicPositionedTest.php

**Gap to verify:** Native layout representative evidence, required totals and custody/MMF completeness; Layout ambiguity, OCR integration and full isolation

## LMF-03 — P1 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-03; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/PayslipDocumentParser.php` @ `c4cffe85c7e9`: PayslipDocumentParser; id; version; type; supports; parse; field |
- `app/Services/Payslips/PayslipExtractionService.php` @ `a865e96b7169`: PayslipExtractionService; __construct; extractAndStore; parseAIResponse; resolveMonth |
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Data/Payslips/PayslipData.php` @ `816f6a8a1441`: PayslipData; __construct |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Http/Controllers/Api/V1/PayslipController.php` @ `3da18fc9fb48`: PayslipController; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/LabelledFinancialDocumentParser.php` @ `5fbfe07a10eb`: LabelledFinancialDocumentParser; __construct; id; version; type; supports; schema; parse; normalize; date |
- `app/Services/Documents/MedicalCertificateParser.php` @ `7a737aaf7d06`: MedicalCertificateParser; id; version; type; supports; parse |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/PayslipUploadTest.php; tests/Unit/PayslipDocumentParserTest.php

**Gap to verify:** Legacy direct persistence, nullable typed review and full employment fields

## LMF-04 — P2 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#lmf-04; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Payslips/PayslipAnomalyService.php` @ `eaf0ea574110`: PayslipAnomalyService; __construct; detect; detectFlatNet; isConsecutiveMonth; flushFlatRun; detectDeviationFromAverage; detectTargetShortfall |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Services/Transactions/TransactionTransferMatchingService.php` @ `0ef42f270248`: TransactionTransferMatchingService; __construct; matchForUser; match; findBestInflow; sameAmount |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Competence/payment separation, employer scope and salary matching; Greedy vs unique match, currency/tolerance, atomic locks and reuse

## LMF-05 — P2 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-05; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |

**Migration candidates:** database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** No established coverage union or observation registry

## LMF-06 — P2 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-06; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Data/Documents/NormalizedStatement.php` @ `cfeef86bd0cc`: NormalizedStatement; __construct |
- `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a0`: StatementValidator; validate; validDate |
- `app/Models/FinancialDocument.php` @ `9dd0b10562cf`: FinancialDocument; user |
- `app/Models/DocumentExtraction.php` @ `605a77ee0a5e`: DocumentExtraction |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_11_29_190000_create_financial_documents_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** No established coverage union or observation registry; Dated provenance, exact precision, FX and scoped valuation

## LMF-07 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-07; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Transactions/TransactionTransferMatchingService.php` @ `0ef42f270248`: TransactionTransferMatchingService; __construct; matchForUser; match; findBestInflow; sameAmount |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php; database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php; database/migrations/2026_01_11_193000_create_assets_table.php

**Route fragments:** routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/exports.php: get dossier |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/TransactionRepositoryTest.php; tests/Unit/StatementReconciliationServiceTest.php

**Gap to verify:** Greedy vs unique match, currency/tolerance, atomic locks and reuse; Canonical coverage-aware analytics, liabilities and classification

## LMF-08 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-08; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/exports.php: get dossier |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Canonical coverage-aware analytics, liabilities and classification

## LMF-09 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-09; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Payslips/PayslipAnomalyService.php` @ `eaf0ea574110`: PayslipAnomalyService; __construct; detect; detectFlatNet; isConsecutiveMonth; flushFlatRun; detectDeviationFromAverage; detectTargetShortfall |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Competence/payment separation, employer scope and salary matching

## LMF-10 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-10; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/CarExpenseService.php` @ `c95bfb67f866`: CarExpenseService; __construct; createExpense |
- `app/Repositories/CarExpenseRepository.php` @ `bd2f94741727`: CarExpenseRepository; create; getYearlyTotal; getYearlyTotalByType |
- `app/Models/CarExpense.php` @ `6965bc50c16f`: CarExpense |
- `app/Data/CarExpenseData.php` @ `2e1837d51944`: CarExpenseData; __construct |
- `app/Http/Controllers/Api/V1/CarExpenseController.php` @ `0b67eef11433`: CarExpenseController; store |
- `app/Http/Requests/StoreCarExpenseRequest.php` @ `f7f8d07a7a52`: StoreCarExpenseRequest; authorize; rules; toDto |
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2025_12_28_133312_create_car_expenses_table.php; database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/expenses.php: prefix expenses; post /car-expenses |; routes/api/v1/exports.php: get dossier |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** General recurrence, fund linkage and budget plan not established; Canonical coverage-aware analytics, liabilities and classification

## LMF-11 — P3 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#lmf-11; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/StatementReconciliationService.php` @ `20c05d69ffbc`: StatementReconciliationService; reconcile |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Contracts/Transaction/TransactionInterface.php` @ `aeb7c4a6a988`: TransactionInterface; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Models/Transaction.php` @ `333814ab8952`: Transaction; user; fromAsset; toAsset; matchedTransfer |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/exports.php: get dossier |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Canonical coverage-aware analytics, liabilities and classification

## LMF-12 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-12; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/FinancialPlanning/Arbitrage/LoanCashFlowBuilder.php` @ `9c2c4a94d27d`: LoanCashFlowBuilder; build; date |
- `app/Services/FinancialPlanning/DebtCarryCoverageService.php` @ `a4562d10a27c`: DebtCarryCoverageService; evaluate |
- `app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php` @ `12a2f76f4f7f`: CostAndTaxEngine; afterTaxCoupon; capitalGainAfterTax; annualCustodyCost; validate |

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Persistent debt/receivable ledger and payment allocation not established

## LMF-13 — P3 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-13; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Documents/PayslipDocumentParser.php` @ `c4cffe85c7e9`: PayslipDocumentParser; id; version; type; supports; parse; field |
- `app/Services/Payslips/PayslipExtractionService.php` @ `a865e96b7169`: PayslipExtractionService; __construct; extractAndStore; parseAIResponse; resolveMonth |
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Data/Payslips/PayslipData.php` @ `816f6a8a1441`: PayslipData; __construct |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Http/Controllers/Api/V1/PayslipController.php` @ `3da18fc9fb48`: PayslipController; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/LabelledFinancialDocumentParser.php` @ `5fbfe07a10eb`: LabelledFinancialDocumentParser; __construct; id; version; type; supports; schema; parse; normalize; date |
- `app/Services/Documents/MedicalCertificateParser.php` @ `7a737aaf7d06`: MedicalCertificateParser; id; version; type; supports; parse |

**Migration candidates:** database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/LabelledFinancialDocumentParserTest.php; tests/Unit/MedicalCertificateParserTest.php

**Gap to verify:** Legacy direct persistence, nullable typed review and full employment fields

## LMF-14 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-14; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/AssetCryptoSearchTest.php; tests/Unit/AssetCryptoPriceServiceTest.php; tests/Unit/BondOpportunityScreenServiceTest.php

**Gap to verify:** Dated provenance, exact precision, FX and scoped valuation

## LMF-15 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-15; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Services/FinancialPlanning/Strategies/StrategyRegistry.php` @ `7982f65b08ce`: StrategyRegistry; __construct; evaluate; keys |
- `app/Services/FinancialPlanning/Strategies/FinancialStrategy.php` @ `e4da5532fecd`: FinancialStrategy; key; evaluate |
- `app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php` @ `daa97365896d`: FinancingInvestmentArbitrageStrategy; key; evaluate; nonnegative; cashflows |
- `app/Trading/Domain/Risk/DecisionDisciplineGate.php` @ `ddb048c960f9`: DecisionDisciplineGate; assess; date |
- `app/Trading/Domain/Risk/RiskGate.php` @ `2a149f5acf6f`: RiskGate; assess |
- `app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php` @ `f487270abbc9`: OpportunityMonitor; screen |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/PortfolioSnapshotServiceTest.php

**Gap to verify:** Dated provenance, exact precision, FX and scoped valuation; Ordered workflow, versioned import and progress persistence not established

## LMF-16 — P4 — historical DIVERGENT

Catalog: BUSINESS_RULES_CATALOG.md#lmf-16; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialGoalService.php` @ `e250b56ad017`: FinancialGoalService; __construct; getAll; create; update; delete; currentTrackedBalance |
- `app/Services/GoalScenarioService.php` @ `bfa6a5a5c358`: GoalScenarioService; __construct; create; update; delete |
- `app/Services/GoalProjectionService.php` @ `ead9da48a9e3`: GoalProjectionService; projectGoal; projectScenario; hasCrossedTarget; groupOneTimeCostsByMonth; sumCostsForMonth |
- `app/Services/FinancialPlanning/WealthProjectionService.php` @ `b7babe8c26da`: WealthProjectionService; project |
- `app/Contracts/Goal/FinancialGoalInterface.php` @ `f0df797214c6`: FinancialGoalInterface; getAll; create; update; delete |
- `app/Contracts/Goal/GoalScenarioInterface.php` @ `a05c6afd5cdc`: GoalScenarioInterface; create; update; delete |
- `app/Data/Goals/FinancialGoalData.php` @ `9cc711c906be`: FinancialGoalData; __construct |
- `app/Data/Goals/GoalScenarioData.php` @ `2daa176a441f`: GoalScenarioData; __construct |
- `app/Models/FinancialGoal.php` @ `8ddb5fd52592`: FinancialGoal; user; scenarios |
- `app/Models/GoalScenario.php` @ `d7894799971a`: GoalScenario; goal |
- `app/Repositories/FinancialGoalRepository.php` @ `9175bb8d9bef`: FinancialGoalRepository; getAll; create; update; delete |
- `app/Repositories/GoalScenarioRepository.php` @ `e6ec6455c211`: GoalScenarioRepository; create; update; delete |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |
- `app/Services/FinancialPlanning/PortfolioSnapshotService.php` @ `e65bd33f2780`: PortfolioSnapshotService; summarize |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/Asset/AssetCryptoPriceService.php` @ `965c24aed5fc`: AssetCryptoPriceService; getPrices; getPrice; fetchFromApi; cacheKey; searchCoins |
- `app/Services/AssetService.php` @ `dc3e4c31447f`: AssetService; __construct; getAll; create; update; delete; getCryptoHoldings; searchCryptoCoins |
- `app/Models/Asset.php` @ `ee568d3993e9`: Asset; user |
- `app/Data/Assets/AssetData.php` @ `d8fc41f383e5`: AssetData; __construct |
- `app/Contracts/Asset/AssetInterface.php` @ `2771253e6a7c`: AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_09_23_000005_create_financial_goals_table.php; database/migrations/2026_09_23_000006_create_goal_scenarios_table.php; database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php

**Route fragments:** routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/FinancialScenarioServiceTest.php; tests/Unit/PortfolioSnapshotServiceTest.php; tests/Unit/WealthProjectionServiceTest.php

**Gap to verify:** Shared exact projection kernel, scope and rate convention; Dated provenance, exact precision, FX and scoped valuation

## LMF-17 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-17; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Device registry, preferences, allowlist and durable alert delivery

## LMF-18 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#lmf-18; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Export/ExportDossierService.php` @ `0b9e31e4a958`: ExportDossierService; __construct; buildNetWorthSummary; renderPdf; netWorthSummaryPdf; assetsSection; transactionsByCategorySection; savingsRateSection; humanize; formatCurrency |
- `app/Http/Controllers/Api/V1/ExportController.php` @ `dd0ccb1af456`: ExportController; __construct; dossier |
- `app/Repositories/TransactionRepository.php` @ `bc6717b83f8a`: TransactionRepository; getPaginated; getSince; create; createMany; update; delete; findUnmatchedTransferCandidates |
- `app/Repositories/AssetRepository.php` @ `b19d5ce7764b`: AssetRepository; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |

**Migration candidates:** database/migrations/2026_01_11_193000_create_assets_table.php; database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/exports.php: get dossier |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Immutable report snapshot, privacy and cross-format equality

## LMF-19 — P5 — historical DIVERGENT

Catalog: BUSINESS_RULES_CATALOG.md#lmf-19; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AI/SmartCaptureService.php` @ `d351329c8787`: SmartCaptureService; __construct; process; parseAIResponse |
- `app/Repositories/SmartCaptureRepository.php` @ `108e4f06e86a`: SmartCaptureRepository; createTransaction; getRecentByUser |
- `app/Http/Controllers/Api/V1/SmartCaptureController.php` @ `16cf38a9904c`: SmartCaptureController; __construct; process |
- `app/Http/Requests/AI/SmartCaptureRequest.php` @ `172c1f47e279`: SmartCaptureRequest; authorize; rules; messages |
- `app/Data/AI/SmartCaptureInputData.php` @ `fa1a20d4c710`: SmartCaptureInputData; __construct |
- `app/Data/AI/SmartCaptureResultData.php` @ `dff6405f05d8`: SmartCaptureResultData; __construct; fromAIResponse |
- `app/Contracts/AIProviderInterface.php` @ `f535bc571ac2`: AIProviderInterface; chat; isAvailable |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/ai.php: post smart-capture |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/AIPrivacyTest.php

**Gap to verify:** Read-only assistant and review-first draft boundaries

## MOB-01 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-01; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Services/TwoFactorService.php` @ `4a096783029b`: TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Requests/Auth/LoginRequest.php` @ `80d5ee883cad`: LoginRequest; authorize; rules; toDto |
- `app/Http/Requests/Auth/TwoFactorRequest.php` @ `d1cb0e96f9af`: TwoFactorRequest; authorize; rules; toDto |
- `app/Data/Auth/LoginData.php` @ `8b70eea1f4bb`: LoginData; __construct |
- `app/Data/Auth/LoginResponseData.php` @ `86e5eb0de757`: LoginResponseData; __construct; twoFactorRequired; success |
- `app/Data/Auth/TwoFactorData.php` @ `10e52deba22d`: TwoFactorData; __construct |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Repositories/UserRepository.php` @ `a3725f9c23bf`: UserRepository; findByEmail |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/AuthTest.php

**Gap to verify:** Stable device binding, rotation and revocation verification

## MOB-02 — P5 — historical DEFECTIVE

Catalog: BUSINESS_RULES_CATALOG.md#mob-02; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Services/TwoFactorService.php` @ `4a096783029b`: TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Requests/Auth/LoginRequest.php` @ `80d5ee883cad`: LoginRequest; authorize; rules; toDto |
- `app/Http/Requests/Auth/TwoFactorRequest.php` @ `d1cb0e96f9af`: TwoFactorRequest; authorize; rules; toDto |
- `app/Data/Auth/LoginData.php` @ `8b70eea1f4bb`: LoginData; __construct |
- `app/Data/Auth/LoginResponseData.php` @ `86e5eb0de757`: LoginResponseData; __construct; twoFactorRequired; success |
- `app/Data/Auth/TwoFactorData.php` @ `10e52deba22d`: TwoFactorData; __construct |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Repositories/UserRepository.php` @ `a3725f9c23bf`: UserRepository; findByEmail |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/AuthTest.php

**Gap to verify:** Stable device binding, rotation and revocation verification

## MOB-03 — P5 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#mob-03; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Services/TwoFactorService.php` @ `4a096783029b`: TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Requests/Auth/LoginRequest.php` @ `80d5ee883cad`: LoginRequest; authorize; rules; toDto |
- `app/Http/Requests/Auth/TwoFactorRequest.php` @ `d1cb0e96f9af`: TwoFactorRequest; authorize; rules; toDto |
- `app/Data/Auth/LoginData.php` @ `8b70eea1f4bb`: LoginData; __construct |
- `app/Data/Auth/LoginResponseData.php` @ `86e5eb0de757`: LoginResponseData; __construct; twoFactorRequired; success |
- `app/Data/Auth/TwoFactorData.php` @ `10e52deba22d`: TwoFactorData; __construct |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Repositories/UserRepository.php` @ `a3725f9c23bf`: UserRepository; findByEmail |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Stable device binding, rotation and revocation verification

## MOB-04 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-04; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Services/TwoFactorService.php` @ `4a096783029b`: TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Requests/Auth/LoginRequest.php` @ `80d5ee883cad`: LoginRequest; authorize; rules; toDto |
- `app/Http/Requests/Auth/TwoFactorRequest.php` @ `d1cb0e96f9af`: TwoFactorRequest; authorize; rules; toDto |
- `app/Data/Auth/LoginData.php` @ `8b70eea1f4bb`: LoginData; __construct |
- `app/Data/Auth/LoginResponseData.php` @ `86e5eb0de757`: LoginResponseData; __construct; twoFactorRequired; success |
- `app/Data/Auth/TwoFactorData.php` @ `10e52deba22d`: TwoFactorData; __construct |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Repositories/UserRepository.php` @ `a3725f9c23bf`: UserRepository; findByEmail |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/AuthTest.php

**Gap to verify:** Stable device binding, rotation and revocation verification

## MOB-05 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-05; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/AssetCryptoSearchTest.php; tests/Feature/AuthTest.php; tests/Feature/DocumentApiTest.php; tests/Feature/FinancialAuthorizationTest.php; tests/Feature/SystemSecurityTest.php

**Gap to verify:** Full owner/role/entitlement matrix and bounded API contract

## MOB-06 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-06; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/DocumentApiTest.php; tests/Feature/FinancialAuthorizationTest.php

**Gap to verify:** Full owner/role/entitlement matrix and bounded API contract

## MOB-07 — P5 — historical DIVERGENT

Catalog: BUSINESS_RULES_CATALOG.md#mob-07; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AI/SmartCaptureService.php` @ `d351329c8787`: SmartCaptureService; __construct; process; parseAIResponse |
- `app/Repositories/SmartCaptureRepository.php` @ `108e4f06e86a`: SmartCaptureRepository; createTransaction; getRecentByUser |
- `app/Http/Controllers/Api/V1/SmartCaptureController.php` @ `16cf38a9904c`: SmartCaptureController; __construct; process |
- `app/Http/Requests/AI/SmartCaptureRequest.php` @ `172c1f47e279`: SmartCaptureRequest; authorize; rules; messages |
- `app/Data/AI/SmartCaptureInputData.php` @ `fa1a20d4c710`: SmartCaptureInputData; __construct |
- `app/Data/AI/SmartCaptureResultData.php` @ `dff6405f05d8`: SmartCaptureResultData; __construct; fromAIResponse |
- `app/Contracts/AIProviderInterface.php` @ `f535bc571ac2`: AIProviderInterface; chat; isAvailable |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |

**Migration candidates:** database/migrations/2026_01_11_194500_create_transactions_table.php

**Route fragments:** routes/api/v1/ai.php: post smart-capture |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Feature/AIPrivacyTest.php

**Gap to verify:** Read-only assistant and review-first draft boundaries

## MOB-08 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-08; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Services/AppControl/AppVersionService.php` @ `f89b77520f68`: AppVersionService; check; update |
- `app/Http/Controllers/Api/V1/VersionController.php` @ `48392ed997e8`: VersionController; check; update |
- `app/Models/AppConfig.php` @ `cb2339df4f80`: AppConfig |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |

**Migration candidates:** database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2026_01_10_043800_create_app_configs_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/system.php: prefix system; get /version/check |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Sync, entitlement and device lifecycle integration

## MOB-09 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-09; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Device registry, preferences, allowlist and durable alert delivery

## MOB-10 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-10; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Device registry, preferences, allowlist and durable alert delivery

## MOB-11 — P5 — historical DEFECTIVE

Catalog: BUSINESS_RULES_CATALOG.md#mob-11; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Device registry, preferences, allowlist and durable alert delivery

## MOB-12 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#mob-12; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Services/TwoFactorService.php` @ `4a096783029b`: TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Requests/Auth/LoginRequest.php` @ `80d5ee883cad`: LoginRequest; authorize; rules; toDto |
- `app/Http/Requests/Auth/TwoFactorRequest.php` @ `d1cb0e96f9af`: TwoFactorRequest; authorize; rules; toDto |
- `app/Data/Auth/LoginData.php` @ `8b70eea1f4bb`: LoginData; __construct |
- `app/Data/Auth/LoginResponseData.php` @ `86e5eb0de757`: LoginResponseData; __construct; twoFactorRequired; success |
- `app/Data/Auth/TwoFactorData.php` @ `10e52deba22d`: TwoFactorData; __construct |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |
- `app/Repositories/UserRepository.php` @ `a3725f9c23bf`: UserRepository; findByEmail |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |

**Migration candidates:** database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Stable device binding, rotation and revocation verification

## MOB-13 — P5 — historical ABSENT

Catalog: BUSINESS_RULES_CATALOG.md#mob-13; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- No dedicated candidate identified in snapshot.

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** No direct candidate link in inventory.

**Gap to verify:** Dedicated implementation not identified; confirm actual contract absence and acceptance tests.

## PL-01 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#pl-01; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/AuthService.php` @ `4092232c101f`: AuthService; __construct; login; initiateTwoFactorFlow; verifyTwoFactor; createFullTokens; refresh; resendTwoFactorCode; forgotPassword; resetPassword; logout |
- `app/Http/Middleware/EnsureTwoFactorVerified.php` @ `e960146a1176`: EnsureTwoFactorVerified; handle |
- `app/Services/AppControl/AppVersionService.php` @ `f89b77520f68`: AppVersionService; check; update |
- `app/Http/Controllers/Api/V1/VersionController.php` @ `48392ed997e8`: VersionController; check; update |
- `app/Models/AppConfig.php` @ `cb2339df4f80`: AppConfig |
- `app/Responses/ResultResponse.php` @ `17f071de7e96`: ResultResponse; __construct |
- `app/Responses/ErrorResponse.php` @ `c5a81a5506c4`: ErrorResponse; __construct; resolveStatus |
- `app/Events/TransactionCreatedEvent.php` @ `e22cc61b0347`: TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
- `app/Policies/AssetPolicy.php` @ `c0b63fd114bb`: AssetPolicy; view; update; delete |
- `app/Policies/TransactionPolicy.php` @ `2cd4155f34cd`: TransactionPolicy; view; update; delete |
- `app/Http/Controllers/Api/V1/AuthController.php` @ `0a3af3896722`: AuthController; __construct; login; verifyTwoFactor; resendTwoFactor; refresh; logout; me; forgotPassword; resetPassword |
- `app/Http/Controllers/Api/V1/DocumentController.php` @ `fe8d81269946`: DocumentController; owned; metadata; index; store; show; process; extraction; review; classify; destroy |
- `app/Http/Controllers/Api/V1/FinancialGoalController.php` @ `522e465f0c9f`: FinancialGoalController; __construct; suggestedStartingBalance; index; store; show; update; destroy; projection; authorizeOwner |
- `app/Http/Controllers/Api/V1/GoalScenarioController.php` @ `ff7fd2d5e49a`: GoalScenarioController; __construct; store; update; destroy; authorizeGoalOwner; authorizeScenarioBelongsToGoal |
- `app/Services/Notifications/FcmHttpProvider.php` @ `0dc5938609f4`: FcmHttpProvider; __construct; sendPush; getAccessToken |
- `app/Contracts/NotificationProviderInterface.php` @ `df4f2621ccec`: NotificationProviderInterface; sendPush |
- `app/Listeners/SendTransactionPushNotification.php` @ `fe4671be3b39`: SendTransactionPushNotification; __construct; handle |
- `app/Events/NewNotificationEvent.php` @ `168244de9d15`: NewNotificationEvent; __construct; broadcastOn; broadcastAs |
- `app/Services/Insight/InsightService.php` @ `127faaa5908a`: InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
- `app/Models/User.php` @ `2ea093b76c18`: User; casts; assets; transactions; goals |

**Migration candidates:** database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php; database/migrations/2026_01_10_043800_create_app_configs_table.php; database/migrations/0001_01_01_000000_create_users_table.php; database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php

**Route fragments:** routes/api/v1/auth.php: prefix auth; post /login; post /forgot-password; post /reset-password; middleware auth:sanctum; post /2fa/verify; post /2fa/resend; post /refresh; middleware two-factor; post /logout; get /me |; routes/api/v1/system.php: prefix system; get /version/check |; routes/api/v1/assets.php: get assets/crypto/holdings; get assets/crypto/search; apiResource assets |; routes/api/v1/transactions.php: post transactions/import; apiResource transactions |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |; routes/api/v1/goals.php: get goals/suggested-starting-balance; get goals/{goal}/projection; apiResource goals; post goals/{goal}/scenarios; put goals/{goal}/scenarios/{scenario}; delete goals/{goal}/scenarios/{scenario} |

**Authorization:** See indexed auth/policy/middleware candidates; actual enforcement must be inspected.

**Test candidates:** tests/Feature/SystemSecurityTest.php

**Gap to verify:** Sync, entitlement and device lifecycle integration; Full owner/role/entitlement matrix and bounded API contract; Device registry, preferences, allowlist and durable alert delivery

## PL-02 — P4 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#pl-02; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/FinancialPlanning/Arbitrage/BondCashFlowBuilder.php` @ `432ca52fe2e5`: BondCashFlowBuilder; build; date |
- `app/Services/FinancialPlanning/Arbitrage/LoanCashFlowBuilder.php` @ `9c2c4a94d27d`: LoanCashFlowBuilder; build; date |
- `app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php` @ `12a2f76f4f7f`: CostAndTaxEngine; afterTaxCoupon; capitalGainAfterTax; annualCustodyCost; validate |
- `app/Services/FinancialPlanning/Arbitrage/DatedArbitrageComparator.php` @ `2676a096a303`: DatedArbitrageComparator; compare; aggregate |
- `app/Services/FinancialPlanning/Arbitrage/DiscountedCashFlow.php` @ `a2599e933735`: DiscountedCashFlow; npv; xirr; date |
- `app/Services/FinancialPlanning/Arbitrage/StressTestEngine.php` @ `9420838e41ef`: StressTestEngine; evaluate |
- `app/Services/FinancialPlanning/BondOpportunityScreenService.php` @ `72d805b602ea`: BondOpportunityScreenService; screen; date |
- `app/Services/FinancialPlanning/DebtCarryCoverageService.php` @ `a4562d10a27c`: DebtCarryCoverageService; evaluate |
- `app/Services/FinancialPlanning/FinancialScenarioService.php` @ `9e1eac65e491`: FinancialScenarioService; snapshot; assess; fixedRateMortgage; nonNegativeCents |
- `app/Services/FinancialPlanning/MarketData/MortgageOfferNormalizer.php` @ `05f1ecd6dfb9`: MortgageOfferNormalizer; normalize |
- `app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php` @ `f487270abbc9`: OpportunityMonitor; screen |
- `app/Services/FinancialPlanning/MarketData/OpportunityQualificationService.php` @ `1d1ec8366c9d`: OpportunityQualificationService; qualify; date |
- `app/Services/FinancialPlanning/Strategies/StrategyRegistry.php` @ `7982f65b08ce`: StrategyRegistry; __construct; evaluate; keys |
- `app/Services/FinancialPlanning/Strategies/FinancialStrategy.php` @ `e4da5532fecd`: FinancialStrategy; key; evaluate |
- `app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php` @ `daa97365896d`: FinancingInvestmentArbitrageStrategy; key; evaluate; nonnegative; cashflows |
- `app/Trading/Application/Backtesting/DailyBarBacktester.php` @ `f7020069156d`: DailyBarBacktester; run |
- `app/Trading/Domain/Risk/DecisionDisciplineGate.php` @ `ddb048c960f9`: DecisionDisciplineGate; assess; date |
- `app/Trading/Domain/Risk/RiskGate.php` @ `2a149f5acf6f`: RiskGate; assess |
- `app/Trading/Domain/Strategies/MovingAverageTrendStrategy.php` @ `6dcde2fe9990`: MovingAverageTrendStrategy; generate |

**Migration candidates:** None dedicated identified.

**Route fragments:** None dedicated identified; internal services may exist.

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/BondOpportunityScreenServiceTest.php; tests/Unit/DatedArbitrageComparatorTest.php; tests/Unit/DebtCarryCoverageServiceTest.php; tests/Unit/DecisionDisciplineGateTest.php; tests/Unit/FinancialArbitrageEnginesTest.php; tests/Unit/FinancialScenarioServiceTest.php; tests/Unit/FinancingInvestmentArbitrageStrategyTest.php; tests/Unit/OpportunityQualificationServiceTest.php; tests/Unit/TradingFoundationTest.php

**Gap to verify:** Integrated evidence, risk, paper execution, persistent evaluation/API acceptance

## PL-03 — P5 — historical PARTIAL

Catalog: BUSINESS_RULES_CATALOG.md#pl-03; authoritative detailed requirement and tests remain in that document. Current links are candidate scope, not implementation acceptance.

**Indexed component candidates:**
- `app/Services/ReferenceData/ReferenceDataService.php` @ `00da08c224a6`: ReferenceDataService; __construct; taxBrackets; bankProfiles |
- `app/Contracts/ReferenceData/ReferenceDataInterface.php` @ `bf61127c21b5`: ReferenceDataInterface; findBrackets; latestYear |
- `app/Repositories/ReferenceData/ReferenceDataRepository.php` @ `c66bd14cc240`: ReferenceDataRepository; findBrackets; latestYear |
- `app/Http/Controllers/Api/V1/ReferenceDataController.php` @ `1bd3fd6875d4`: ReferenceDataController; __construct; taxBrackets; bankProfiles |
- `app/Models/TaxBracket.php` @ `b61c8a5d0e77`: TaxBracket; casts |
- `app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php` @ `12a2f76f4f7f`: CostAndTaxEngine; afterTaxCoupon; capitalGainAfterTax; annualCustodyCost; validate |
- `app/Services/Documents/PayslipDocumentParser.php` @ `c4cffe85c7e9`: PayslipDocumentParser; id; version; type; supports; parse; field |
- `app/Services/Payslips/PayslipExtractionService.php` @ `a865e96b7169`: PayslipExtractionService; __construct; extractAndStore; parseAIResponse; resolveMonth |
- `app/Services/Payslips/PayslipService.php` @ `c712cf08d296`: PayslipService; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Repositories/PayslipRepository.php` @ `6cbf6d824b1d`: PayslipRepository; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Contracts/Payslip/PayslipInterface.php` @ `1ffafa3dcd48`: PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
- `app/Data/Payslips/PayslipData.php` @ `816f6a8a1441`: PayslipData; __construct |
- `app/Models/Payslip.php` @ `bab74fb7e8ce`: Payslip; user |
- `app/Models/PayslipSetting.php` @ `3effe6e6f5d9`: PayslipSetting; user |
- `app/Http/Controllers/Api/V1/PayslipController.php` @ `3da18fc9fb48`: PayslipController; __construct; index; store; anomalies; showSettings; updateSettings |
- `app/Services/Documents/DocumentReviewService.php` @ `4c01b62cdce0`: DocumentReviewService; evidence; decide |
- `app/Services/Documents/LabelledFinancialDocumentParser.php` @ `5fbfe07a10eb`: LabelledFinancialDocumentParser; __construct; id; version; type; supports; schema; parse; normalize; date |
- `app/Services/Documents/MedicalCertificateParser.php` @ `7a737aaf7d06`: MedicalCertificateParser; id; version; type; supports; parse |

**Migration candidates:** database/migrations/2026_09_23_000001_create_tax_brackets_table.php; database/migrations/2026_09_23_100000_create_payslips_table.php; database/migrations/2026_09_23_100100_create_payslip_settings_table.php; database/migrations/2026_11_29_190200_create_document_extractions_table.php

**Route fragments:** routes/api/v1/reference.php: prefix reference; get /tax-brackets; get /bank-profiles; get /insights |; routes/api/v1/payslips.php: prefix payslips; get /; post /; get /anomalies; get /settings; put /settings |; routes/api/v1/documents.php: prefix documents; get /; post /; get /{id}; post /{id}/process; post /{id}/reprocess; get /{id}/extractions/{revision}; post /{id}/classification; post /{id}/review; delete /{id} |

**Authorization:** Owner scope and full-session policy required; exact route/command enforcement pending verification.

**Test candidates:** tests/Unit/LabelledFinancialDocumentParserTest.php

**Gap to verify:** Dated statutory calculation and eligibility registry; Legacy direct persistence, nullable typed review and full employment fields

## Validation
65 rule rows; 61 with indexed component candidates, 4 without dedicated candidates; 35 with direct candidate test links. Unresolved named components: []. Next: exact per-rule method/body, schema constraints, route middleware, assertions and current HEAD delta.


## Cycle 43 — classification reconciliation
DOC-07 and LMF-03 headings aligned to the latest reviewed classification PARTIAL in FUNCTIONAL_PARITY_MATRIX.md cycle 36. Historical defective behavior/evidence retained as history, not current implementation. This heading update does not reverify source bodies or certify parity. Current backend delta still pending.

## Cycle 49 — P2 exact incremental evidence and source obligations

Pinned backend 46cdc001b207cc703c0abb3397b737205a5c834e; 11 new foundation blobs identical at publication pin 77ab7b6. [P0_11_RESIDUAL_INTAKE.md](P0_11_RESIDUAL_INTAKE.md) overlays original residual IDs, not semantic closure. See P0_PROGRESS cycles 47–49 for immutable blob and CI details. Existing rule headings and parity states preserved.

| Rule | Exact reviewed implementation / source | Remaining contract or dependency |
|---|---|---|
| BR-04 | FinancialPostingPort::post, PostingRequest::__construct, PostingReceipt::__construct; legacy importService.ts 1b4997cab002e68fb6b9e731bc04d15fcf271969 parseCSV/parseDate/parseAmount | P2 stage only, P3 authoritative posting; stable account/revision/row identity, quoted CSV, strict parse, overlap, transactional import, authorization and replay; never copy legacy weak dedup. |
| BR-05 | TransactionTransferMatchingService::match/findBestInflow/sameAmount (0ef42f270248860a8287f9fcdeeadf56b89a8cbb); StatementReconciliationService::reconcile (20c05d69ffbc70e19a5bf59b89d7b81a1a411c48); historical client transferMatching.ts cac70e9c67bba743b06d6070a576e78c2a74bba3 detectTransferMatches/applyTransferMatches | DIVERGENT: closest-match and reciprocal uniqueness opposing tests both pass; legacy tolerance confirmation and single-sided rewrite unsafe to reuse. CON-02 canonical matching/review, owner, currency, lock/recheck/reversal and no duplicate posting. |
| LMF-04 / DOC-09 | ExpectedSalaryObligation::__construct; EvidenceReference::availableAt/verifiedAtCutoff; ReviewedPayslipImportService::import at b08c9e339bde242b4d3c7ac55cc8035236a1de32 | DTO and approved document lineage only, canonical salary matching remains ABSENT; stable employment key, documented vs expected vs received, allocation, independent status axes and CON-08 owner decision. |
| LMF-05 | DateRange::__construct/date; StatementCoverageService::calculate (4026e4e6b75a0667e2ce4d80b4fa63e087e99f45) | PARTIAL: inclusive kernel; per-owner/account/document revision validity, four coverage dimensions and unknown scope remain; no inference of zero or completeness. |
| LMF-06 | EvidenceReference::__construct/availableAt/verifiedAtCutoff (90a54b6d3d32dd83a9fe1541c74bfb32c664983d); historical currencyService.ts bd86ece9bd3eb17e4e587e8959ae2959d4274513 fetchExchangeRates/convertCurrency | PARTIAL: cutoffs only; source selection, verification/freshness/discrepancies, overrides, provider time and base-keyed FX cache. Historical fallback rate and timestamp are not authoritative. |
| DOC-08 | MinorAmount::__construct/compatibleWith (231fb19e39785b59bdcb2093faff3b9f250bdf4f); historical FX source above; StatementReconciliationService::reconcile mixed-currency defect | PARTIAL: DTO only, no direct valuation assertion; exact rate/quantity, dated conversion, unknown/stale, nonduplicated exposure, per-currency aggregation, no ledger mutation. |

No P2 schema, API or policy certification from DTOs or pure kernels. The remaining cross-domain body reviews, P2-relevant VAR, DOC/LED/INC/REPORT/AUTH gates remain open before affected package acceptance. No new standalone canonical IDs.

## Cycle 50 — shared contracts, P2 handoff and consumer boundaries

Pinned 4f3a7a9f94cdb440c41152a1aa74f1dd71414aed. Exact body evidence for 19 X and 11 additional current dependencies; individual residual SHA rows in P0_11_RESIDUAL_INTAKE.md. No canonical state change. Current source locators below are relative to vaultflow_backend; static body findings unless matching CI assertion explicitly identified.

| Rule / gate | Reviewed component and blob | Required boundary and residual |
|---|---|---|
| BR-04, LMF-02/05, G-02, CON-21 | app/Services/Documents/ExactMoney.php 411b287090d4d863776f59624dd85f000ab08011; StatementMovement 4332a4583f65b60115c58d98fdbe8526d8656755; NormalizedStatement cfeef86bd0cc837fee76c382c56cdf74b95da83b; StatementValidator 82b6cf1775a071b6a932885aed6e5e82b6fb80b3; MinorAmount 231fb19e39785b59bdcb2093faff3b9f250bdf4f | ExactMoney parser scale 0–3 and bounded minor amount; MinorAmount permits scale 0–18 and broader integer range. Different scopes are not necessarily defects; normalized statement lacks explicit scale, so adapter must prove currency/scale and bound, reject unsupported precision, checked sum and no implicit rounding; booking/value date distinct; preserve page/row/sourceRows/reference and revision. P2-C01/C03/C06, P1 owner for parser scope changes. |
| BR-04, DOC-05, LMF-05/06 | app/Services/Documents/StatementCorrectionValidator.php 009aea1bd40068d08ae51c7cf07e411568242efa; DocumentReviewService b79d543e24094dd9fa770c322ada71bdb790aa52; DocumentCorrectionValidator eab382661de996522f28d74411901bca0fffa791; DocumentParserRegistry 15b32613145c50b62c335ee4e188a3214ad17e01 | Correction revalidates entire statement, retains original source; bounded edits no insertion/deletion/sign reversal; review atomic current-revision/status conditional update and historical evidence owner check. Parser registry selects only unique supported parser/version. P2 import must materialize exact confirmed correction and source revision, reject revoked/stale and unconfirmed, not trust DTO or document status alone. Persist parser/profile version and digest. Verify race and same revision/different digest, no posting. |
| BR-04/05, G-01 | app/Contracts/Transaction/TransactionInterface.php aeb7c4a6a988ac4da3d17ad9f83106b4dda9506a; current repository/provider bindings 798c704190d58beb2cd6bd6217ed5ce2fd20e011, 74d33d80e2d4dac91692a6c9c48b91df07718a76 | Repository create/createMany/update/delete signatures are not atomic posting authority; P2 stages evidence only, P3 implements port. Check all bindings/call sites, authorization, idempotency, ledger and lock order next cycle. Historical providers differ materially. |
| LMF-04/05/06, DOC-09, BR-03, CON-07/09/12 | X DateTimeUtils, DatePicker pair, legacy schema and domain types; current DateRange and EvidenceReference reviewed C49 | Distinguish date-only calendar interval, competence, value/booking dates, effective/known/verified instants and due date. No 30-day calendar-month substitution, implicit day overflow, current client time authority, or blank-date default. Server enforce valid bounds and explicit timezone policy for instants; CON-12 defaults remain owner input. |
| DOC-08, LMF-06/14, BR-15, PL-03, G-03 | ReferenceData interface/repository/service and historical client sync (X rows); TaxBracket b61c8a5d0e775633714684b049edbd9b0d70a30a; ReferenceDataController 1bd3fd6875d463c32387bff98d16c9b104aa0247 | Exact requested year retrieval available; omitted year selects latest, API row lacks effective-date/version/provenance, rate cast float; legacy offline client silently keeps defaults and omits tax year. Permissible display reference, not qualified fiscal evidence. Validate explicit jurisdiction/year/revision/rate decimal or labelled estimate; no implicit defaults in qualified result. Bank profile version and immutable source lineage required for P2-C01. P4-C05/G-03 and P5-C12 own fiscal registry. |
| MOB-06, BR-04, G-04 | ResultResponse 17f071de7e9673048b436ccc2bfa01bd49971de2; ErrorResponse c5a81a5506c4c7965b0307be15188a9d137f4717 | HTTP success envelope is not reconciliation or posting state; Throwable message/code may be forwarded. P2.18 and security owner verify actual callers, safe allowlisted error codes, authorization and no sensitive payload before exposure. No confirmed disclosure. |

No new source-derived standalone rule; 65 IDs/38 packages unchanged. No P2 package accepted. Shared contract boundaries now recorded; remaining P2-applicable X/VAR and security/persistence gates not closed.

## Cycle 51 — independent P2 security/persistence boundary review

Pinned ff08fa94ffc23980a4ce9046f845b64fcab5e0ef; 39 current indexed bodies and bootstrap/app.php reviewed, plus two historical X variants. Exact component locators in BACKEND_IMPLEMENTATION_INVENTORY.md. Existing P1 positive evidence: scoped document controller, full-token middleware, encryption casts, owner/hash unique, per-revision unique, review unique, processing claim/finalize CAS and transaction-coupled state events, retention row lock and approved evidence guard. These are scoped guarantees; not P2 persistence or production certification. Transaction policies and API validation provide existing owner checks; do not infer database or internal-caller isolation from API tests alone.


| QA obligation | Static evidence | Responsible gate |
|---|---|---|
| C51-01 — legacy import atomicity/replay | TransactionService::importBatch 9d70108e19c9efdf5eb1631f64f074f89d43257c calls createMany then matching; TransactionRepository::createMany bc6717b83f8a03a605c3f3e26b43ddf08c0babce maps individual creates, without encompassing transaction or operation key. Migration 88a5b34220b64d622fb40e9435c1b8e32695f83a has nullable nonunique import_ref. Failure after one create or matching may leave a partial batch; replay may duplicate. Static risk, not executed. | BR-04; P2-C01/P2.19, P3-C01; stage exact source/revision, transactional operation/digest uniqueness, no definitive posting by P2. |
| C51-02 — orphaned/changed transfer legs | TransactionRepository::delete/update directly mutate record; migration 81573dc823adfdbce044bdbd9586baaa95c4317c nulls matched_transfer_id on deletion but leaves independent is_internal_transfer flag; no unique-leg or reciprocal constraint in inspected migration. Candidate query excludes flagged leg, totals can exclude it after counterpart deletion. Edits can also invalidate prior match. | BR-05/CON-02; P2-C02/P3-C04; immutable decision history, atomic reversal/reclassification, lock/recheck, unique reciprocal active pairing. |
| C51-03 — authorization defense in depth | API form requests scope asset exists to authenticated user and transaction policies compare owner. Database asset and matched-transaction links use single-column FKs, not composite owner constraints in inspected migrations. Public service/repository contracts accept records/DTOs without independently reauthorizing asset links; matcher public match(Collection) trusts caller per C48. No cross-owner API bypass established. | G-04, BR-04/05, P2.18/P2.19/P3-C01; owner-scoped requery under lock, DB composite constraints or equivalent verified invariant; direct service and concurrent tests. |
| C51-04 — money and evidence provenance | TransactionData f225e39aeeafb61c8dfb6bb99bc6cf52081bc10b float amount, request numeric min:0 without explicit scale, transaction decimal:2 and no currency field; requests allow client is_reconciled, import_source/ref, not evidence-linked authorization. No explicit max batch length, list limit or import_ref length in reviewed controller/request. | G-02, BR-04/05, LMF-06; P2-C01/C02/C05 and P3-C01; strict exact amounts and currency, bounded commands, server-derived review/receipt states. Do not equate manual legacy flag with confirmed evidence. |
| C51-05 — P1 lineage/retention integration | FinancialDocument unique owner/hash; extraction unique document/revision, review unique extraction; encrypted fields; retention owner lock checks all confirmed reviews and linked payroll. Payroll FKs separately unique nullable, no composite same-document/owner constraint; current reviewed import checks lineage in service (C49). P2 dependency retention not implemented; cascades must not erase approved evidence or posted audit. | DOC-05/LMF-01/05/06/DOC-09; P1 owner and P2-C01/C03/C04/C05, P3-C01; enforce exact lineage and dependency retention/lock order, revocation/replay tests. |
| C51-06 — API error/cache boundary | bootstrap/app.php 3ddaa0f19772fe0caae3590cdc2b507177a87e1d maps >=500 errors to generic string; explicit validation/auth/4xx messages passed; no-store exception responder covers documents/payslips. DocumentController::process uses fixed 422 message. Reviewed transaction routes only auth/two-factor, no explicit no-store middleware. Global ErrorResponse(Throwable) call-site inventory not completed; no disclosure established. | G-04, P0.06/P2.18/P5-C02; verify direct Throwable callers and safe error allowlist, response headers for all sensitive API success/fail/replay. |


CI [46305759905](https://github.com/Rhaegal222/VaultFlow/actions/runs/46305759905), job 141480598997 at pinned HEAD, 217 passed/838 assertions/one notice, PostgreSQL 17.12. Reviewed exact test bodies and observed pass: FinancialAuthorizationTest faf7bb193f70a42020847ed1c4bd43d5e22466a4 (limited tokens, foreign asset read/store/import, foreign transaction read/delete and retained record); DocumentApiTest 34d1d0c50c1c2ecc977ae794f3db4316ed7075b2 (foreign doc read/process/review/delete, no-store success/error, historical approval blocks deletion); TransactionRepositoryTest fbc130b40be48cde241b1ffae8e8e1b1dceac (candidate filter, CRUD/binding, not atomicity/replay). Prior C48–50 evidence retained. No new tests executed, no canonical states promoted, no security incident confirmed. P2 gates pending. No open PR targeting branch at check.

## Cycle 52 — Le Mie Finanze P2 semantic handoff

Code pin 13c071dba246ef0434a6d8ade864d9788e78afd3, publication parent 428c4ed2324ad09e1f5292ed08e5bf3905c28da3, concurrent P2 ledger-only change retained. Source basis: prior literal-redacted LMF_SYMBOL_COVERAGE notes (historical blob 3ae108a72d2bf4b0cd4589c89771e352304803b0), DOCUMENT_SOURCE_AUDIT.md f4fc380f03f87a793630b3fb444e23b047184536 and approved contracts. 52 explicit P2 locators individually routed in LMF_SYMBOL_COVERAGE C52; no historical body reinspection, no source closure. Current generic code inspected independently.

| Rule/gate | Current evidence | Gap and responsible owner |
|---|---|---|
| LMF-04/DOC-09/LMF-09, CON-07/08 | ExpectedSalaryObligation 8e8ff1256a5f72e6506f378d81ef81926512a2fd contains owner, employmentId/employerId, competence, paymentKind, nullable net/due and source; payment kind nonblank only. ReconciliationStatus 1bc85aa57d44aaa1a8ee10ee6c2c7a5cb55d75f4 is lifecycle only. ReviewedPayslipImportService b08c9e339bde242b4d3c7ac55cc8035236a1de32 requires current confirmed revision, owner lock, exact decimal net and explicit import; duplicate guard on employer text/month/kind not stable employment identity. | Single P2-C04 matcher remains ABSENT, allocation capacity, explicit vs inferred competence, missing document vs actual receipt, due/coverage dimensions; no automated split/tolerance approval inferred. P3-C10 consumes matcher, not anomaly service. |
| LMF-09 / LMF-04 | PayslipRepository::getAllForUser 6cbf6d824b1d5a35118a8c80253f1816ca8e54b4 orders all user slips by month without employment/payment kind or confirmed-source filter. PayslipAnomalyService::detectFlatNet/detectDeviationFromAverage/detectTargetShortfall eaf0ea574110d4bffe6caa2457f94d531b487cde uses float, preceding six rows (not necessarily months), and user-wide configured target. Adjacent months across different employers can join a run; extra or duplicate same-month records can affect average or break run; no bank receipt evidence. | C52-01 static semantic mismatch if reused as reconciliation or employment-specific anomaly qualification. P3-C10/P2-C04: separate employer/employment/payment kind, comparable verified sample, exact threshold convention, actual receipt and due/coverage. Actual erroneous output not executed. PayslipService bd4396cecc405a1118d0de7d7089258d1ff8b2ad now sends uploads to registry, not historical AI extraction; stale docblock not runtime behavior. |
| LMF-05/CON-09 | StatementCoverageService::calculate 4026e4e6b75a0667e2ce4d80b4fa63e087e99f45 clips/merges inclusive dates, gaps and unobserved, caller filters revisions and owner. | P2-C03: four dimensions (document available, validated extraction, accepted import, definitive posting), explicit required accounts and source identities, unknown account scope, revocation/as-of; complete pure range insufficient for missing receipt. |
| LMF-06/DOC-08/CON-10 | EvidenceReference 90a54b6d3d32dd83a9fe1541c74bfb32c664983d owner, source/revision, effective/known/verified cutoffs, no value, confidence, policy, expiry or discrepancy storage. | P2-C05/C06: registry, reproducible ranking and freshness independently of verification, pair-specific ack, scoped reasoned time-bounded pin, value/quote/FX lineage and unknown exposure. Do not copy unverified fixed thresholds. |
| BR-04/BR-05/DOC-05 | Prior sanitized mergeStmts/import notes and docs/financial-planning/STATEMENT_RECONCILIATION.md a122b39369e7d5bb9d47fc838e619a0b57729f0a describe scoped IDs, provisional classification and reciprocal transfer uniqueness. | C48/C51 legacy matcher/atomicity/replay defects retained. Owner CON-02: configurable default window, one minor unit candidate only, exact mutual unique automatic match. P2 stage only, P3 posts. Historical specification not current implementation evidence. |

No new standalone rule or parity promotion. CI 46306392288 job 141482590332 at 13c071dba246ef0434a6d8ade864d9788e78afd3: 217 tests/838 assertions/one notice, PostgreSQL 17.12. Reviewed foundation and coverage tests plus ReviewedPayslipImportTest; late cutoff, foreign evidence, exact zero/scale, inclusive intervals, unobserved and explicit idempotent import with zero ledger rows observed PASS. No execution of new tests or historical monolith. C52-01 requires synthetic regression reproduction in owning milestone.

## Cycle 53 — qualified evidence boundaries and concurrent P2 delta

Pinned f79b1a245b7dbd5016ad7b5a1669b9536e252313; exact paths/blobs in inventory C53. Static findings, not executed failures.

| QA finding | Static code evidence | Required consumer gate |
|---|---|---|
| C53-01 | AssetCryptoPriceService::fetchFromApi sets updated_at=now and stale=false for any nonnull EUR response, casts float without explicit positive/finite decimal check; cached entry carries same state. RefreshCryptoPrices::handle returns success even if all prices unavailable. Missing quote correctly returned null/stale. | LMF-14/LMF-06, P4-C01/P2-C05: effective vs acquisition time, timestamp/price validation, versioned freshness, provider failure/partial outcome and stale last good distinct. |
| C53-02 | AssetService::getCryptoHoldings defaults missing quantity/cost_basis to 0, casts float, rounds value and gain; quote null correctly propagates. | DOC-08/CON-21 P2-C06/P4-C01: explicit unknown vs observed zero, quantity/basis evidence, exact decimal price/quantity/FX, effective min component, no accounting mutation. |
| C53-03 | PortfolioSnapshotService::summarize sums positions without identity/revision/freshness, rejects non-EUR; no available/locked flag for cash category; estimate round default, unchecked accumulation. FinancialScenarioService::snapshot separates available/receivables but lacks identity, currency field or completeness. | BR-11/DOC-08/CON-11/21, P2-C06/P3-C09/P4-C02: reject duplicate exposure, explicit scope and liquidity restrictions, checked sums, unknown/partial coverage and explicit estimate rounding. |
| C53-04 | OpportunityQualificationService::qualify requires HTTPS URL, dates and supplied evidence_verified/execution_available flags, accepts caller max_age_days without explicit bounds, no known/verified cutoff, revision or fiscal/risk gate digest. BondOpportunityScreenService trusts cashflows_verified and other supplied flags. Both explicitly require review/no purchase signal. | CON-10/14/15 G-03, P4-C05: typed independently verified source/selection and risk/fiscal versions, policy-owned freshness, block missing/expired/revoked/contradictory inputs; no live orders. No unauthorized execution found. |
| C53-05 | MortgageOfferNormalizer normalizes observed_on, status, amounts and conditions but no expiry/revision; OpportunityMonitor::screen checks age, binding and eligibility but not explicit offer expiry. | P4-C01/C05/P2-C05: validity interval, binding scope, source revision, effective/known cutoffs, expired short-lived offer blocked even within max age. |
| C53-06 | CostAndTaxEngine uses optional default tax/custody rates and default round of division, lacks jurisdiction/year/instrument eligibility or revision evidence. | G-03/CON-21, BR-15/PL-03, P4-C05/P5-C12: explicit versioned inputs, exact arithmetic/rounding regime, no default universal tax qualification; label estimates. |

Concurrent P2 delta: owner approved CON-08 in contract/ledger at fb1021b; exact uniquely evidenced split, verified explicit partial linkage, no automatic tolerance, multi-obligation allocation reviewed, late receipt not excluded universally, due/coverage/availability separate. Residual owner-input gate resolved, implementation open. Staging: StatementImportApplication locks document/owner/asset, current confirmed EUR cash statement, reviewed corrections, digest replay, encrypted row evidence, overlap review, no transactions/balance mutation. Composite FK and bounds migration inspected. CurrentStatementCoverage filters current confirmed linked revisions, per-account and bounded query, source/staged/review_required interval unions, posted=null. API uses full-token and private document middleware. CI 46307300022 job 141485473826 at f79b1a245b7dbd5016ad7b5a1669b9536e252313: 225 passed/945 assertions/one notice, PostgreSQL 17.12. Eight new tests from C52 observed passing: four original staging, two API, rollback on second row failure and independent concurrent replay/overlap. Exact test blobs in inventory; rollback test verifies no partial import and successful retry, concurrent test uses advisory barrier on named test DB, verifies two batches/two rows, same replay ID, overlap review, no posting and owner cleanup. Unconfirmed/stale test exercises unconfirmed document with two revision inputs; confirmed stale revision, changed digest and corrected source-specific replay still need direct proof. Account binding selected by owner not independent bank-account proof; no final dedup or posting. Coverage source means linked confirmed imports only, not all available documents or independent extraction stage; staged does not establish accepted final movements. Required accounts, accepted/posted coverage, historical as-of, explicit source IDs and additional races remain open. No P2 task or package accepted by QA.

Observed existing test evidence at fb1021b CI 46306985375: AssetCryptoPriceServiceTest cache/unknown null stale; PortfolioSnapshotServiceTest liquidity separation and mixed-currency rejection; OpportunityQualificationServiceTest expiry/stale/unverified/risk/capital; BondOpportunityScreenServiceTest maturity/stale/unverified/spread. Fake provider tests not live quote validation. No new standalone rules; 65 IDs/38 packages unchanged.

## Cycle 54 — presentation boundary and transfer delta

BR-05/CON-02: TransferMatchingPolicy evaluates exact reciprocal unique within configurable default 3 calendar days; candidate-only +/- one minor unit, distinct accounts, currency/scale, eligibility, scope and duplicate ID checks; at most two representative candidates; pure DTO owner is not database authorization. StatementReconciliationService now delegates, excludes ambiguous/residual legs from confirmed external totals and uses per-currency totals with null combined sums for mixed currency. Legacy compatibility adapter hardcodes scale 2 and synthetic owner, so not general ISO currency or persisted authorization. Unmatched explicitly marked transfer may still fall back to income/expense; empty input totals zero not evidence of coverage; callers must preserve unknown and review distinctions. Existing persisted TransactionTransferMatchingService still nearest-wins; both opposing legacy tests continue PASS. C48/49 conflict and C51-02 remain open for persisted policy migration, complete eligible scope under lock, active membership uniqueness, reversal/replay and audit. No parity promotion.

CI [46307685735](https://github.com/Rhaegal222/VaultFlow/actions/runs/46307685735), job 141486696813 at 986e4f8c50980dcb5c8bbd51f9b8c9ad6fa15aec: 230 passed, 968 assertions, one notice, PostgreSQL 17.12. TransferMatchingPolicyTest blob 963646c6c0b17a7a2260e071efc10fd7e1a52511: exact reciprocal pair and configurable leap-calendar window; residual requires review and exact does not win ambiguity/order independence; currency/scale/account/eligibility and two-minor exclusion; foreign owner rejected; pure adapter mixed currency and review totals. All five observed PASS. Both old ambiguous-transfer and closest-date tests still PASS. No new tests executed by QA. Previous QA doc CI 46307628739 succeeded.

Presentation intake: 23 X bodies reviewed and individually classified in P0_11_RESIDUAL_INTAKE.md C54. Generic visual or barrel bodies excluded from backend extraction only, four React/Next pairs retained for display/command/validation obligations. No new canonical rule discovered. ProgressBar visual rounding/zero/cap does not establish BR-11 or goal/fund completion. Button/Card/Input supplied callbacks/props remain subject to G-02/G-04; no client validation or loading guard replaces server checks. No application changes or new policy decisions.

## Cycle 55 — overlap review, persisted matching, and client variant evidence

C55 independent overlap/transfer review at 4edb723b04d025c791ab3c3f90d4f42c4d9b22d4. StatementOverlapReview::review requires complete row mapping, one target per source batch, same owner/asset/currency/scale/date/signed amount, nonempty reason, stable document/owner locks and current approved lineage, encrypted payload and digest idempotency; quarantined status deliberately unchanged. Target IDs only encrypted in mapping, no relational target FK or separate append-only supersession/reversal/read projection; source/target deletion and changed revision must be addressed before canonical identity. StagedTransferReconciliation::confirmExact locks current owner document scope then owner, rejects scope expansion/any current quarantined batch, checks current confirmed source, complete bounded legs, exact reciprocal uniqueness; unique active row PK; reverse atomically removes two active legs and appends encrypted reason, historical pair remains. No ledger/balance mutation. Pair FKs reference row ID only, same-owner and sign enforced by service, not composite DB constraints; independent writer and concurrent races not yet tested. Existing persistent legacy nearest-wins matcher unchanged, C48/51 conflict remains for legacy. C55-01: caller-provided windowDays can change candidate scope; persist policy version and window already done but authorization/config source and complete eligible scope must be authoritative before API; no silent narrowing. C55-02: current quarantined overlap stays blocked even after review; no canonical projection or overlap resolution yet, intentional conservative scope. C55-03: test named stale/foreign/overlap combines foreign and ambiguous then stale competing source plus overlap; does not independently prove selected stale leg/replay rejection. Add isolated stale source, post-confirm new ambiguity, concurrent competing confirm/reverse, changed window/digest, direct constraint and owner deletion/retention tests; no actual failed behavior reproduced. Historical source and raw private files not accessed.

CI [46308132962](https://github.com/Rhaegal222/VaultFlow/actions/runs/46308132962), job 141488109226 at 4edb723b04d025c791ab3c3f90d4f42c4d9b22d4: observed log 234 passed, 1000 assertions, one notice, PostgreSQL 17.12. Four new tests observed passing: StatementOverlapReviewTest::test_explicit_mapping_preserves_distinct_rows_and_is_idempotent, ::test_incomplete_reused_foreign_and_stale_targets_are_rejected; StagedTransferReconciliationTest::test_exact_pair_replay_and_reversal_preserve_source_and_balance, ::test_ambiguous_stale_foreign_and_overlapping_evidence_cannot_confirm. Exact test blobs in inventory. No new tests executed by QA.

Eight additional exact normalized React/Next pairs recorded individually in P0_11_RESIDUAL_INTAKE. No new standalone canonical ID or parity promotion.

## Cycle 58 — canonical current reference overlay

Inventory pin f0c9443e573b88c82aa9b9fcacd5c2a681b3a0a6, published e479acdaa486c2a383863b0fe216aa2ec481137b. The 651 historical references above remain historical; 123 superseded references reconciled to exact current path/blob identities below, none missing. Current association does not establish semantic relevance. Use this overlay and C57 readiness priority direct/supporting table instead of stale SHA for current review. No silent rewrite of historical evidence.

| Rule | Path | Historical prefix | Current SHA | Current inventory evidence |
|---|---|---|---|---|
| BR-01 | app/Data/Transactions/TransactionData.php | f225e39aeeaf | 63fd3a3163998f81e14d84615cc9784b0c920e32 | TREE_INDEXED |
| BR-01 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| BR-02 | app/Data/Transactions/TransactionData.php | f225e39aeeaf | 63fd3a3163998f81e14d84615cc9784b0c920e32 | TREE_INDEXED |
| BR-02 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| BR-04 | app/Http/Requests/Transactions/ImportTransactionsRequest.php | e53be6d9653b | 3dc2553bdb88e0a82fed6bc2af773ba6cae9087e | TREE_INDEXED |
| BR-04 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| BR-05 | app/Services/Transactions/TransactionTransferMatchingService.php | 0ef42f270248 | c61561f20d7a1653632f0d93161cb7fa0e42ee9f | BODY_REVIEWED |
| BR-05 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| BR-05 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| BR-06 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| BR-06 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| BR-11 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| BR-11 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| BR-14 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| BR-14 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| BR-14 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| BR-16 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| BR-16 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| BR-16 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| BR-21 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| DOC-01 | app/Data/Documents/PdfExtraction.php | 795fb9fedf3c | 4ba0f8a96e8a8de3fff8129071e6a1d42c11ae88 | SYMBOL_INDEXED |
| DOC-01 | app/Services/Documents/BoundedDocumentProcess.php | c658920acfc1 | 3dff88e0b9c7dea7c5a6408d2f4232c040be29b7 | SYMBOL_INDEXED |
| DOC-01 | app/Services/Documents/TesseractOcrProvider.php | 59d808d8d5bd | 04273686c9ec1903a13cbcd55af82c7e42b0c53e | SYMBOL_INDEXED |
| DOC-01 | app/Services/Documents/LocalPdfOcrFallback.php | f359eda06555 | 568ff181f64139af3cb1f01224e2ce86199b4e5c | SYMBOL_INDEXED |
| DOC-02 | app/Services/Documents/BancoPostaPositionedLayout.php | 9f95da1f2b1b | a1cada476885d4897cba30051a73a26cd7df0ef9 | SYMBOL_INDEXED |
| DOC-02 | app/Services/Documents/TradeRepublicStatementParser.php | aa3f0921be8d | eba07db2658f9ce276a1ceaec7548ee81f2058be | SYMBOL_INDEXED |
| DOC-02 | app/Services/Documents/TradeRepublicPositionedLayout.php | fda4ee7f2a24 | cae886819b34c412758914ad9baacede37f247ea | SYMBOL_INDEXED |
| DOC-02 | app/Services/Documents/DelimitedStatementParser.php | f6c5d5b675e4 | df2f548e318e6fc7217e3155f7a5c754d1739641 | SYMBOL_INDEXED |
| DOC-02 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| DOC-03 | app/Services/Documents/BancoPostaPositionedLayout.php | 9f95da1f2b1b | a1cada476885d4897cba30051a73a26cd7df0ef9 | SYMBOL_INDEXED |
| DOC-03 | app/Services/Documents/TradeRepublicStatementParser.php | aa3f0921be8d | eba07db2658f9ce276a1ceaec7548ee81f2058be | SYMBOL_INDEXED |
| DOC-03 | app/Services/Documents/TradeRepublicPositionedLayout.php | fda4ee7f2a24 | cae886819b34c412758914ad9baacede37f247ea | SYMBOL_INDEXED |
| DOC-03 | app/Services/Documents/DelimitedStatementParser.php | f6c5d5b675e4 | df2f548e318e6fc7217e3155f7a5c754d1739641 | SYMBOL_INDEXED |
| DOC-03 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| DOC-04 | app/Services/Documents/BancoPostaPositionedLayout.php | 9f95da1f2b1b | a1cada476885d4897cba30051a73a26cd7df0ef9 | SYMBOL_INDEXED |
| DOC-04 | app/Services/Documents/TradeRepublicStatementParser.php | aa3f0921be8d | eba07db2658f9ce276a1ceaec7548ee81f2058be | SYMBOL_INDEXED |
| DOC-04 | app/Services/Documents/TradeRepublicPositionedLayout.php | fda4ee7f2a24 | cae886819b34c412758914ad9baacede37f247ea | SYMBOL_INDEXED |
| DOC-04 | app/Services/Documents/DelimitedStatementParser.php | f6c5d5b675e4 | df2f548e318e6fc7217e3155f7a5c754d1739641 | SYMBOL_INDEXED |
| DOC-04 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| DOC-05 | app/Services/Documents/DocumentLifecycleService.php | 95e5ae43ac5b | 5fc6cdf7591759724571ccf5f0f5c2b91bec9373 | BODY_REVIEWED |
| DOC-05 | app/Services/Documents/DocumentTypeDetector.php | feccedbdedab | 2482f739b233ad4159917e8f4ac437cfe72b2503 | SYMBOL_INDEXED |
| DOC-05 | app/Services/Documents/DocumentProcessingService.php | 5c9d4dc8633b | 59aefb67f138587845d11f505c22834b2104d62d | BODY_REVIEWED |
| DOC-05 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| DOC-05 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| DOC-05 | app/Http/Requests/Transactions/ImportTransactionsRequest.php | e53be6d9653b | 3dc2553bdb88e0a82fed6bc2af773ba6cae9087e | TREE_INDEXED |
| DOC-05 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| DOC-06 | app/Services/Transactions/TransactionTransferMatchingService.php | 0ef42f270248 | c61561f20d7a1653632f0d93161cb7fa0e42ee9f | BODY_REVIEWED |
| DOC-06 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| DOC-06 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| DOC-07 | app/Services/Documents/PayslipDocumentParser.php | c4cffe85c7e9 | 5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | SYMBOL_INDEXED |
| DOC-07 | app/Services/Payslips/PayslipExtractionService.php | a865e96b7169 | 5a320252e59baf9746ed5d47fc56d2294511532a | SYMBOL_INDEXED |
| DOC-07 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| DOC-07 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| DOC-07 | app/Http/Controllers/Api/V1/PayslipController.php | 3da18fc9fb48 | 2dda105793be9f439fb400527213ac1cda3aefd9 | SYMBOL_INDEXED |
| DOC-07 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| DOC-07 | app/Services/Documents/LabelledFinancialDocumentParser.php | 5fbfe07a10eb | b93faaeda112cc84e98dba6054f7bb05d6d4668c | SYMBOL_INDEXED |
| DOC-07 | app/Data/Documents/PdfExtraction.php | 795fb9fedf3c | 4ba0f8a96e8a8de3fff8129071e6a1d42c11ae88 | SYMBOL_INDEXED |
| DOC-07 | app/Services/Documents/BoundedDocumentProcess.php | c658920acfc1 | 3dff88e0b9c7dea7c5a6408d2f4232c040be29b7 | SYMBOL_INDEXED |
| DOC-07 | app/Services/Documents/TesseractOcrProvider.php | 59d808d8d5bd | 04273686c9ec1903a13cbcd55af82c7e42b0c53e | SYMBOL_INDEXED |
| DOC-07 | app/Services/Documents/LocalPdfOcrFallback.php | f359eda06555 | 568ff181f64139af3cb1f01224e2ce86199b4e5c | SYMBOL_INDEXED |
| DOC-08 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| DOC-09 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| DOC-09 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| DOC-09 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| DOC-09 | app/Services/Transactions/TransactionTransferMatchingService.php | 0ef42f270248 | c61561f20d7a1653632f0d93161cb7fa0e42ee9f | BODY_REVIEWED |
| DOC-09 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-01 | app/Services/Documents/DocumentLifecycleService.php | 95e5ae43ac5b | 5fc6cdf7591759724571ccf5f0f5c2b91bec9373 | BODY_REVIEWED |
| LMF-01 | app/Services/Documents/DocumentTypeDetector.php | feccedbdedab | 2482f739b233ad4159917e8f4ac437cfe72b2503 | SYMBOL_INDEXED |
| LMF-01 | app/Services/Documents/DocumentProcessingService.php | 5c9d4dc8633b | 59aefb67f138587845d11f505c22834b2104d62d | BODY_REVIEWED |
| LMF-01 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| LMF-01 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| LMF-02 | app/Services/Documents/BancoPostaPositionedLayout.php | 9f95da1f2b1b | a1cada476885d4897cba30051a73a26cd7df0ef9 | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/TradeRepublicStatementParser.php | aa3f0921be8d | eba07db2658f9ce276a1ceaec7548ee81f2058be | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/TradeRepublicPositionedLayout.php | fda4ee7f2a24 | cae886819b34c412758914ad9baacede37f247ea | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/DelimitedStatementParser.php | f6c5d5b675e4 | df2f548e318e6fc7217e3155f7a5c754d1739641 | SYMBOL_INDEXED |
| LMF-02 | app/Data/Documents/StatementMovement.php | 6124eab19299 | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED |
| LMF-02 | app/Data/Documents/PdfExtraction.php | 795fb9fedf3c | 4ba0f8a96e8a8de3fff8129071e6a1d42c11ae88 | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/BoundedDocumentProcess.php | c658920acfc1 | 3dff88e0b9c7dea7c5a6408d2f4232c040be29b7 | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/TesseractOcrProvider.php | 59d808d8d5bd | 04273686c9ec1903a13cbcd55af82c7e42b0c53e | SYMBOL_INDEXED |
| LMF-02 | app/Services/Documents/LocalPdfOcrFallback.php | f359eda06555 | 568ff181f64139af3cb1f01224e2ce86199b4e5c | SYMBOL_INDEXED |
| LMF-03 | app/Services/Documents/PayslipDocumentParser.php | c4cffe85c7e9 | 5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | SYMBOL_INDEXED |
| LMF-03 | app/Services/Payslips/PayslipExtractionService.php | a865e96b7169 | 5a320252e59baf9746ed5d47fc56d2294511532a | SYMBOL_INDEXED |
| LMF-03 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| LMF-03 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| LMF-03 | app/Http/Controllers/Api/V1/PayslipController.php | 3da18fc9fb48 | 2dda105793be9f439fb400527213ac1cda3aefd9 | SYMBOL_INDEXED |
| LMF-03 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| LMF-03 | app/Services/Documents/LabelledFinancialDocumentParser.php | 5fbfe07a10eb | b93faaeda112cc84e98dba6054f7bb05d6d4668c | SYMBOL_INDEXED |
| LMF-04 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| LMF-04 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| LMF-04 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-04 | app/Services/Transactions/TransactionTransferMatchingService.php | 0ef42f270248 | c61561f20d7a1653632f0d93161cb7fa0e42ee9f | BODY_REVIEWED |
| LMF-04 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-05 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-06 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-07 | app/Services/Transactions/TransactionTransferMatchingService.php | 0ef42f270248 | c61561f20d7a1653632f0d93161cb7fa0e42ee9f | BODY_REVIEWED |
| LMF-07 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-07 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-08 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-08 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-09 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| LMF-09 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| LMF-09 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-10 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-10 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-11 | app/Services/FinancialPlanning/StatementReconciliationService.php | 20c05d69ffbc | 4b2e9967e09a5c1b53a919ae11e0188edc071503 | BODY_REVIEWED |
| LMF-11 | app/Models/Transaction.php | 333814ab8952 | eb4c051818894440abdb50b02b57500d18314d7d | TREE_INDEXED |
| LMF-13 | app/Services/Documents/PayslipDocumentParser.php | c4cffe85c7e9 | 5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | SYMBOL_INDEXED |
| LMF-13 | app/Services/Payslips/PayslipExtractionService.php | a865e96b7169 | 5a320252e59baf9746ed5d47fc56d2294511532a | SYMBOL_INDEXED |
| LMF-13 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| LMF-13 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| LMF-13 | app/Http/Controllers/Api/V1/PayslipController.php | 3da18fc9fb48 | 2dda105793be9f439fb400527213ac1cda3aefd9 | SYMBOL_INDEXED |
| LMF-13 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| LMF-13 | app/Services/Documents/LabelledFinancialDocumentParser.php | 5fbfe07a10eb | b93faaeda112cc84e98dba6054f7bb05d6d4668c | SYMBOL_INDEXED |
| MOB-05 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| MOB-06 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| PL-01 | app/Http/Controllers/Api/V1/DocumentController.php | fe8d81269946 | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED |
| PL-03 | app/Services/Documents/PayslipDocumentParser.php | c4cffe85c7e9 | 5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | SYMBOL_INDEXED |
| PL-03 | app/Services/Payslips/PayslipExtractionService.php | a865e96b7169 | 5a320252e59baf9746ed5d47fc56d2294511532a | SYMBOL_INDEXED |
| PL-03 | app/Services/Payslips/PayslipService.php | c712cf08d296 | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED |
| PL-03 | app/Models/Payslip.php | bab74fb7e8ce | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED |
| PL-03 | app/Http/Controllers/Api/V1/PayslipController.php | 3da18fc9fb48 | 2dda105793be9f439fb400527213ac1cda3aefd9 | SYMBOL_INDEXED |
| PL-03 | app/Services/Documents/DocumentReviewService.php | 4c01b62cdce0 | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED |
| PL-03 | app/Services/Documents/LabelledFinancialDocumentParser.php | 5fbfe07a10eb | b93faaeda112cc84e98dba6054f7bb05d6d4668c | SYMBOL_INDEXED |

### Priority current rule implementation evidence

C57 priority association table remains valid at its pin; all 16 rule entries in P0_11_BASELINE_READINESS.md. For BR-05 use C57 canonical policy + legacy adapter; for LMF-05 use StatementCompletenessService; for DOC-09/LMF-04 direct partial scope now SalaryObligationRegistry (83f36619fd557b190d7c0c0815ded54f5d8422d2) and SalaryReconciliationService (a23d04b5c8092f3fb3cdb9949f8e266e10599d1f), supporting SalaryReconciliationInput/SalaryReceiptCandidate/EvidenceReference. Exact bodies and scope at 854ea4c3bdc6b3e0a2ea28b30985994c12cb1a5d. CI 46309652931 job 141492930265: 264 passed, 1124 assertions, one notice, PostgreSQL 17.12. Seven salary policy tests, two registry tests and Reverb callback/HTTP authorization tests observed PASS. C58-01 historical cutoff requires authoritative effective/known/verified and acquisition evidence, not merely booking date; C58-02 preserve actual receipt separately from allocated amount in mismatch. ReviewedSalaryPayrollLink static body reviewed at 02701682f3763d7c35f8dab254953ae2ed1af1df; current confirmed payroll association, owner-declared employment/currency, latest stale unavailable; migration/test not independently certified. See ACCEPTANCE_TEST_MATRIX.md C58 for full obligations. Proposed coordinated parity corrections BR-05 DIVERGENT->PARTIAL and DOC-09/LMF-04 ABSENT->PARTIAL not applied. No full rule or package acceptance. Newer concurrent increments indexed only where not inspected.

## Cycle 59 — current QA classification transition

At 3a32c9b3cb8d049cca109288a7214598a292bc73, BR-05 DIVERGENT -> PARTIAL, DOC-09 ABSENT -> PARTIAL, LMF-04 ABSENT -> PARTIAL. The owner's instruction to proceed with the C59 reconciliation of these three proposed changes is taken as authorization for updating QA classifications only; no owner milestone, package acceptance, product policy or deployment gate changed. Historical findings remain pinned and not erased. Current counts {"PARTIAL":52,"ABSENT":8,"DIVERGENT":3,"DEFECTIVE":2}; 65 IDs unchanged. No IMPLEMENTED_TESTED promotion.

C59 evidence pin 3a32c9b3cb8d049cca109288a7214598a292bc73, [CI 46310500476](https://github.com/Rhaegal222/VaultFlow/actions/runs/46310500476), job 141495571052: 270 passed, 1190 assertions, one notice, PostgreSQL 17.12. Exact test bodies reviewed and observed passing: ReviewedSalaryPayrollLinkTest f531fbbccd55c4aba827c7268afccce6ee079ba3 (late link, wrong competence/foreign owner, replay, current source invalidation); SalaryReceiptAllocationTest b89ee0936fcdbdee0d5a623f81a5993abfa386f4 (partial/full, capacity, replay/reverse, source invalidation, no ledger, mutual role exclusion); ObservationRegistryTest bd4b9fc4b12205c95a38eb6c82aa33f96710d996 (effective/known cutoffs, unknown/zero, withdrawal, conflicting replay, foreign asset). Legacy ambiguous-candidate test still PASS. No new tests executed by QA.

- BR-05: C54–57 shared reciprocal policy and staged/legacy matching; nearest-wins replaced and ambiguity test observed PASS. Historical legacy flags, mutable writers, policy scope and reversal remain.
- DOC-09: C58–59 salary kernel, declared obligation registry, confirmed payroll link, explicit whole-credit allocation and current projection observed PASS; historical cutoff, automated authoritative qualification, multi-obligation split and concurrency remain.
- LMF-04: C58–59 independent expected/documented/allocated values, explicit partial and full allocation, replay/reversal, current invalidation and cross-role exclusion observed PASS; historical and coverage integration remain.

C59-01: current salary projection (23ec30aafad11c6d2923f562e8598cff24603356) labels reviewed allocations only, unknown coverage and overdue=false, invalid active evidence => requires_review/null amounts. It does not measure all actual receipts or provide historical reconstruction; C58-01 remains open and C58-02 partially mitigated by separate reviewed allocation basis. Zero payroll target has residual zero but current matching_status unmatched (pure policy matched); explicit zero-settlement convention and consistent tests needed, no invented receipt. C59-02: allocation writer (cfa44d759ed11084a4fcc94856caab44041f49ca) allows whole positive current canonical credits, owner/document locks, operation digest, capacity, unique active movement, append-only reversal; current payroll link and expectation required. Migration 4c6020dca0a8a7fd3037f59b3a96219dfed486eb uses simple FKs for obligation revision, payroll link and movement; service enforces lineage, not full composite database enforcement. Cross-role mutual exclusion verified sequentially; concurrent competing role, owner/revision FK, forced rollback, post-confirm stale evidence and multi-obligation reviewed split require tests. C59-03: ObservationRegistry 1f7c1cb870ef688213e5a317935184520775aee2 with migration 046029fa667fa5036e6efc8f4b99ba586b6bc966 implements declared asset observations and dual cutoff, exact decimal normalization, append-only revisions/withdrawal, no fabricated verified_at. Source UUID is caller declared; currency format only, no source registry, verified/provider authority, ranking, freshness, discrepancy, pin, FX or valuation. Strict qualification consumers must reject unverified assumptions. Historical selection after withdrawal is per stream, not source-wide selection. C59-04: payroll link migration e475ee14103055b8237cb7849bd01cf002552026 composite owner/document/extraction FKs and unique extraction/version; retention service 133b8ca85b988a71ab82666eddcf0a8c7c5d32d5 blocks deletion of historical confirmed documents. Actual downstream retention/owner deletion, corrected-revision replay and concurrency not tested here. These are scoped static gaps, not confirmed failures or exploits.

### Current canonical state index (supersedes historical section labels)

Historical section headings and candidate pins intentionally retained. This table is the authoritative current state overlay for this register, matching the catalog, parity matrix and acceptance matrix.

| Rule | Phase | Current QA state |
|---|---|---|
| BR-01 | P3 | PARTIAL |
| BR-02 | P3 | PARTIAL |
| BR-03 | P3 | ABSENT |
| BR-04 | P2 | PARTIAL |
| BR-05 | P2 | PARTIAL |
| BR-06 | P3 | PARTIAL |
| BR-07 | P3 | ABSENT |
| BR-08 | P3 | PARTIAL |
| BR-09 | P4 | PARTIAL |
| BR-10 | P3 | PARTIAL |
| BR-11 | P3 | PARTIAL |
| BR-12 | P4 | PARTIAL |
| BR-13 | P4 | PARTIAL |
| BR-14 | P5 | PARTIAL |
| BR-15 | P5 | PARTIAL |
| BR-16 | P3 | PARTIAL |
| BR-17 | P3 | ABSENT |
| BR-18 | P4 | PARTIAL |
| BR-19 | P4 | PARTIAL |
| BR-20 | P5 | ABSENT |
| BR-21 | P5 | ABSENT |
| DOC-01 | P1 | PARTIAL |
| DOC-02 | P1 | PARTIAL |
| DOC-03 | P1 | PARTIAL |
| DOC-04 | P1 | PARTIAL |
| DOC-05 | P1 | PARTIAL |
| DOC-06 | P3 | PARTIAL |
| DOC-07 | P1 | PARTIAL |
| DOC-08 | P2 | PARTIAL |
| DOC-09 | P2 | PARTIAL |
| LMF-01 | P1 | PARTIAL |
| LMF-02 | P1 | PARTIAL |
| LMF-03 | P1 | PARTIAL |
| LMF-04 | P2 | PARTIAL |
| LMF-05 | P2 | PARTIAL |
| LMF-06 | P2 | PARTIAL |
| LMF-07 | P3 | PARTIAL |
| LMF-08 | P3 | PARTIAL |
| LMF-09 | P3 | PARTIAL |
| LMF-10 | P3 | PARTIAL |
| LMF-11 | P3 | ABSENT |
| LMF-12 | P3 | PARTIAL |
| LMF-13 | P3 | PARTIAL |
| LMF-14 | P4 | PARTIAL |
| LMF-15 | P4 | PARTIAL |
| LMF-16 | P4 | DIVERGENT |
| LMF-17 | P5 | PARTIAL |
| LMF-18 | P5 | PARTIAL |
| LMF-19 | P5 | DIVERGENT |
| MOB-01 | P5 | PARTIAL |
| MOB-02 | P5 | DEFECTIVE |
| MOB-03 | P5 | ABSENT |
| MOB-04 | P5 | PARTIAL |
| MOB-05 | P5 | PARTIAL |
| MOB-06 | P5 | PARTIAL |
| MOB-07 | P5 | DIVERGENT |
| MOB-08 | P5 | PARTIAL |
| MOB-09 | P5 | PARTIAL |
| MOB-10 | P5 | PARTIAL |
| MOB-11 | P5 | DEFECTIVE |
| MOB-12 | P5 | PARTIAL |
| MOB-13 | P5 | ABSENT |
| PL-01 | P5 | PARTIAL |
| PL-02 | P4 | PARTIAL |
| PL-03 | P5 | PARTIAL |

## Cycle 60 — CON-10/21 direct scoped evidence

LMF-06 direct partial implementation: ObservationRegistry (1f7c1cb870ef688213e5a317935184520775aee2), ObservationSelectionPolicyRegistry::record/knownPolicy (6cf76dbededf4867b7427f1e2e74120da40307bc), ObservationSelection::select (0eba3ddd0755663d5b8b057bd38dab0d81d57730), ObservationReview::pin/acknowledge/activePin/markAcknowledged (289b0822cde2ac29ba1f88a3c70304ff8dd298fb). Migration/test exact identities in current inventory. DOC-08 direct partial estimate-only scope: EvidenceValuationService c0f1cce16e5a646a0b47867df9f2c1e25fcc9eab cashPreview/positionPreview at ca39d86c904600be7de32c97f4eac7a7aa39b29d: owner lock, declared selected cash or quantity*quote, exact BCMath product scale 36, half-even estimate boundary, string minor result, min effective component, stale and discrepancy propagation, source/report currency mismatch returns unknown/missing fx, qualified=false/qualified_amount=null/posting_authority=false. No ledger writes. EvidenceValuationServiceTest c89e04e0adb938f3c444e3fa21cb061ef4dd62cc bodies inspect exact half-even, old date, missing FX, historical quote revision, signed balance, zero vs missing quote, no mutation. Runtime not yet verified.

CI [46311047005](https://github.com/Rhaegal222/VaultFlow/actions/runs/46311047005), job 141497272643 at 1e913f989a1f25787cfec4269e8f4466e995ef26: 276 passed, 1224 assertions, one notice, PostgreSQL 17.12. Six tests reviewed and observed PASS: ObservationSelectionTest (0d59b2cec322f68160a386b427f783fbf4ffcd40) test_explicit_versioned_freshness_priority_and_currency_scope, test_comparable_conflict_and_latest_unknown_are_not_silently_discarded, test_foreign_policy_is_rejected; ObservationReviewTest (51e2137174d3546a978643016b694cfc9d12ab5f) test_pin_is_time_bounded_stale_and_invalidated_by_new_evidence, test_acknowledgement_binds_exact_pair_and_does_not_hide_conflict, test_foreign_pin_is_rejected. Privacy prevention 46311047030 and 46311213557 success, no historical erasure inferred. Preview CI 46311213634 job 141497792583 in progress at review. Two preview tests reviewed but no PASS asserted yet. No tests newly executed by QA.

C60-01 (P2-C05 / CON-10): registry filters withdrawn streams before selection collapses by source. If a latest-effective stream is withdrawn, an older effective stream from the same declared source can become selected. This may be intentional stream-only withdrawal; source-wide revocation and no-silent-fallback semantics need explicit scope and regression. No new product policy inferred. C60-02 (P2-C05): ObservationSelection::select performs separate reads for policy, candidates, pin and acknowledgements without a common transaction/owner lock. Current standalone reads may see interleaved writes; historical replay uses fixed cutoffs but no committed snapshot guarantee. EvidenceValuationService does use an owner lock, which protects cooperative writers. Test concurrent selection/record/review and consistent snapshot; no failure reproduced. C60-03 (P2-C05/G-04): review schema constrains owned asset and policy, but revision FK is simple and policy metric/currency agreement enforced in service, not composite relational scope. Pin/ack replay returns existing metadata before rechecking current candidate, no public API; need authorization/revocation lifecycle, direct constraint tests and explicit historical receipt vs active decision semantics. C60-04 (P2-C05/C06/P4-C01): discrepancy set only selected-relative, equal rank and exact effective date; unknown selected suppresses conflicts, lower-rank and other dates not compared. Define comparable observations and scope of independent source identity; no trust inference from caller UUID or manual/estimate rank. Source-wide verification/provider ingestion, qualified confidence and explicit pin revocation remain missing. C60-05 (P2-C06/CON-21): preview accepts caller currency scale 0–18 and currency syntax; exact output strings not bounded canonical settlement minor amounts, no authoritative currency scale/instrument precision. Preserve estimate-only output, explicit conversion convention, overflow/range policy before posting or aggregation. Missing FX correctly returns unknown; no FX adapter, exposure reliability or portfolio deduplication implemented. No live market or historical private data accessed.

## Cycle 61 — valuation preview runtime evidence and inventory readiness

Evidence pin db02cbd8cf2b6a5f4293f2851f3d955d9f10ff64; publication parent ae5b9fa85913df90d6ac6050daf1334e0c1d08da. CI [46311213634](https://github.com/Rhaegal222/VaultFlow/actions/runs/46311213634) job 141497792583 at ca39d86c904600be7de32c97f4eac7a7aa39b29d: 278 passed, 1247 assertions, one notice, PostgreSQL 17.12. EvidenceValuationServiceTest c89e04e0adb938f3c444e3fa21cb061ef4dd62cc::test_exact_quantity_quote_half_even_oldest_date_and_missing_fx and ::test_zero_unknown_signed_cash_and_discrepancy_remain_distinct both observed PASS. Exact multiplication, half-even ties, oldest component, missing FX unknown, historical known-cutoff replay, zero vs unknown, signed cash, conflicts and no ledger mutation in tested cases. C60 document CI 46311462831 and 46311462823 success. No new tests executed by QA.

C61-01 (P2-C01/C02, P3-C01/C04, CON-21/G-02): legacy TransactionData still float, request rules numeric/min:0 without explicit scale, nullable EUR and caller is_reconciled; model decimal:2 and mutable matches. Nullable currency migration intentionally does not invent historic currency. Preserve distinction from exact canonical MinorAmount and posting port. Import request has no explicit maximum array size; outer HTTP limits not checked in this cycle. Require server-side batch bounds, exact subscale rejection/rounding policy, authority and replay, correction/reversal and currency tests before legacy writer reuse; no actual failure or exploit reproduced. C61-02 (P2-C01/C03/C04): CanonicalStatementMovements now validates each import row_count before projecting, returns document_extraction_id; CurrentStatementCoverage includes source_revision_ids. Current bounded projection is not historical/posted coverage, helper trusts owner-authorized projection. StagedTransferReconciliation now rejects salary active movement, current exact pair/replay checks and reversal remain. Sequential role tests previously verified; concurrency and authoritative window unresolved. C61-03 (P0.06/P5/P6): config/reverb.php filters wildcard origins and defaults to loopback; ReverbConfigurationTest checks explicit list and empty list. This cycle body review only for that named assertion; live TLS, reverse proxy, origin enforcement, connection revocation remain owner gates. No claim of production security or historical privacy erasure. C60-01–05 remain open; valuation preview cannot qualify exposure.

P0.11.01 structural inventory deliverable READY_FOR_OWNER_ACCEPTANCE for known scoped tree: 371 exact unique current paths, {"SYMBOL_INDEXED":218,"BODY_REVIEWED":146,"TREE_INDEXED":7}, no missing/extra/hash mismatches. At reviewed db02cbd8cf2b6a5f4293f2851f3d955d9f10ff64 all eleven path-only bodies inspected; 151 BODY_REVIEWED and 218 SYMBOL_INDEXED, zero TREE_INDEXED at that pin after review. 7 subsequent changed/new paths indexed only if present at publication parent. Scope app/routes/config/database/migrations/tests; no runtime/dependency certification. Complete symbol-level scope and explicit semantic gaps permit separate structural inventory acceptance, but not full semantic verification of 218 symbol-only files. P0.11.01 formal state PARTIAL pending owner acceptance of scoped closure; .02 and .10 remain PARTIAL because exact current rule-to-method/schema/route/policy/assertion relevance unresolved. .03/.08 remain completed. No owner task state change inferred from instruction to reassess.

No new source IDs, 65 current canonical classifications unchanged: 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE. Acceptance 34 partial-reviewed, 9 candidate-only, 22 no direct candidate. 1726 original residual IDs/349 conditional gates retained; historical provider VAR bodies remain blocked pending safe sanitized evidence, no provider verification or live quotes. BASELINE PARTIAL, CONTINUOUS active. No application changes, personal repository access, new product policy or deployment. Next C62: owner acceptance of scoped inventory deliverable, targeted direct rule/method traceability and residual gate applicability, inspect new P2 increments.

## Cycle 62 — structural inventory acceptance and direct rule traceability

Owner response "Procedi" to immediately preceding explicit proposal to accept structural P0.11.01 and authorize C62 recorded as acceptance of scoped structural inventory only. P0.11.01 COMPLETED (structural known scope); current exact scope 374 paths, {"SYMBOL_INDEXED":218,"BODY_REVIEWED":152,"TREE_INDEXED":4}, missing/extra/hash mismatch zero at publication parent 8969d7d32c632e6d023b0eca7a26283354808bf3. Semantic body verification of symbol-only paths and subsequent changes remains mandatory through .02/.05/.06/.10 and affected-consumer gates. No full code, runtime or privacy certification. P0.11.03/.08 remain completed; 3/10 baseline tasks formally completed, seven partial.

CI [46313873903](https://github.com/Rhaegal222/VaultFlow/actions/runs/46313873903), job 141506183016, exact tested commit 996f89050ab07d01bf1319a7b966282f5e066107: 282 passed, 1300 assertions, one notice, PostgreSQL 17.12. ObservationSelectionTest ac225b901a309c1a087de7c57ede65437f1097e8::test_latest_withdrawn_stream_does_not_resurrect_older_source_values and StatementImportApplicationTest 4afc2b28a9a22a84627f420db829053bd5d5193c::test_reviewed_closing_balance_is_current_only_and_does_not_change_account_balance, ::test_existing_import_can_capture_missing_balance_only_through_current_validated_replay, ::test_reviewed_snapshot_preview_does_not_add_overlaps_or_hide_conflicting_closing_balances observed PASS. Prior C61 QA commit CI 46313816329 job 141505998677: 281/1279; privacy run 46313816332 success. Latest privacy run 46313873933 success. No new tests executed by QA.

C60-01 addressed in same-source/asset/metric/currency cutoff scope: withdrawal tombstone prevents older value resurrection; prior known cutoff still returns prior revision. Not source-wide revocation. C60-02 implementation addressed by owner lock spanning selection, compatible cooperative writers and nested previews; independent-process concurrency still unverified. C60-03/04/05 remain open. C62-01 (P2-C01/C06): closing observation FK binds import/extraction and review/extraction; unique import and signed minor bound; actual confirmed review and amount consistency enforced by application. Direct database writes can bypass semantic amount/review invariants; require explicit writer authority, constraint/integrity and rollback test specifically at closing snapshot insertion, not just row insert. C62-02 (P2-C06): reviewedCashPreview uses current-only latest effective date, no historical known cutoff or roll-forward. It reports overlap status and owner-declared binding; agreeing values count once and disagreements yield requires_review/null. Must not treat documented snapshot as verified balance or aggregate with movement totals. EUR scale 2 follows staging constraint, output scale remains caller-provided, missing FX unknown. Unified verified source policy, account identity, FX, exposure denominator, aggregation and freshness authority remain open. C62-03 (P2-C05/C06): no provider adapter or source verification added; historical provider VAR gates remain, no raw historical sensitive source fetched. These are scoped static acceptance obligations, not reproduced bugs.

Four priority rule chains BR-04, LMF-05, LMF-06 and DOC-08 explicitly mapped to methods, persistence/constraints, authorization/endpoint and named evidence with remaining gaps in RULE_IMPLEMENTATION_TRACEABILITY.md C62. Inventory refreshed 7 inspected matching current bodies, 2 changed and 3 added since prior inventory, 4 concurrent path-only delta. Historical source locators cited from existing sanitized catalog; no raw sensitive bodies read. 65 rule IDs/38 packages; parity 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE; acceptance 34 partial-reviewed, 9 candidate-only, 22 no direct candidate; 325 original scenario groups. No rule promotion. .02 remains PARTIAL, .10 remains PARTIAL. Baseline PARTIAL, continuous active. No application changes, new test execution, personal repository or deployment. Next C63: direct P1 intake/parser/review/retention and P2 transfer/salary chains, explicit owner/gate for unresolved obligations; continue independent incremental CI checks.


### C62 direct rule-to-method, schema, endpoint and assertion links

Each association below is scoped to reviewed code and named prior or current runtime evidence, not whole-rule acceptance. Current identities pinned to 996f89050ab07d01bf1319a7b966282f5e066107; unchanged earlier reviewed paths retain their original evidence pins. Historical candidate sections remain as chronology.

| Rule / source anchor | Direct implementation (method + exact blob) | Database / API / authority | Assertion and residual |
|---|---|---|---|
| BR-04 — docs/BUSINESS_RULES.md; historical importService.ts | `app/Services/Reconciliation/StatementImportApplication.php` @ `5124c2f00546ecc08173bd5cde3b0f68d6ffdf00` ::import/recordClosingBalance; DocumentCorrectionValidator revalidates reviewed payload | `database/migrations/2026_11_29_200000_create_statement_staging_tables.php` @ `13a985beec19041953caf44c66f9c900a3b5d5b6` ::up: owner/account/document/extraction FKs, unique extraction and source row, EUR scale 2/bounds; `database/migrations/2026_11_29_201100_create_statement_balance_observations.php` @ `cdef02bf09d90441abb0c2ab6e5c50879b838e92` ::up: composite extraction FKs, unique import. POST /api/v1/documents/{id}/import-statement -> `app/Http/Controllers/Api/V1/StatementImportController.php` @ `d7781702b20d5d122444821bc2d65106ad24c789` ::store -> `app/Http/Requests/Reconciliation/StoreStatementImportRequest.php` @ `e52185211f47a10903af068a9d2be7800805c7d6` ::authorize/rules full token, UUID and bounded revision; auth:sanctum, two-factor, throttle, PrivateDocumentResponse. Document/owner/asset locks. | StatementImportApplicationTest ::test_confirmed_quarter_is_staged_once_and_repeated_rows_are_preserved, ::test_existing_import_can_capture_missing_balance_only_through_current_validated_replay; prior concurrent and rollback evidence C53. No ledger posting, canonical overlap resolution and historical supersession remain. |
| LMF-05 — fullMonths LMF-SRC-056; bpGaps LMF-SRC-089; docCoverage LMF-SRC-104 | `app/Services/Reconciliation/CurrentStatementCoverage.php` @ `bde7f3e981638369e74ae466ba939787ba7e428f` ::forAccount/fromProjection; `app/Services/Reconciliation/CanonicalStatementMovements.php` @ `e7a5b1442836ec8da7ffde93c7248d3353ea8a69` ::forOwner; StatementCoverageService::calculate and StatementCompletenessService::evaluate prior scoped evidence | GET /api/v1/documents/statement-coverage/{assetId} -> StatementImportController::coverage -> `app/Http/Requests/Reconciliation/StatementCoverageRequest.php` @ `5239cbdb22a657e02d67e4ada90d7dcf98a4e23d` ::authorize/rules full token and ordered ISO dates. Owner-scoped asset and reviewed current imports; staging FKs above; `routes/api/v1/documents.php` @ `0b4da40b3db9bfff1824ed0ef353f32cff2d86d5` auth/two-factor/throttle; `app/Http/Middleware/PrivateDocumentResponse.php` @ `0963df1224a291bce2bae754c02136edb85cf7f6` ::handle/protect no-store. | C49/C53/C56/C57 StatementCoverageServiceTest, StatementImportApiTest, StatementCompletenessServiceTest scoped assertions. Current source revision IDs; posted null; historical/independent extraction/accepted/posted coverage remains. |
| LMF-06 — reg LMF-SRC-060, reliab LMF-SRC-064, addObservation LMF-SRC-066, useVerified LMF-SRC-068 | `app/Services/Reconciliation/ObservationRegistry.php` @ `060a386180bfe95ef9c493a27e170ff0699742ea` ::record/candidates; `app/Services/Reconciliation/ObservationSelection.php` @ `3ec35835bb01922792d00a39cf78d368007fe355` ::select/selectLocked; ObservationSelectionPolicyRegistry::record/knownPolicy and ObservationReview::pin/acknowledge/activePin/markAcknowledged C60 | observation registry, selection policies and review migrations C59/C60; owner/asset lock and scope, optimistic revisions; no dedicated public observation endpoint certified. Declared source IDs not independent verification. | ObservationSelectionTest ::test_latest_withdrawn_stream_does_not_resurrect_older_source_values (C62 PASS, exact blob above); other policy/review and registry assertions C59/C60. C60-03/04, independent concurrency, source revocation and verified source ingestion open. |
| DOC-08 — DOCUMENT_SOURCE_AUDIT; reg/incObs/regSnap LMF-SRC-060/063/071 | `app/Services/Reconciliation/ReviewedStatementBalances.php` @ `e0b00758ea359036578f6bcad1c65ed552620c6b` ::currentCandidates; `app/Services/Reconciliation/EvidenceValuationService.php` @ `c11782d4500860fd8262eb948073ff11c974f95b` ::reviewedCashPreview/cashPreview/positionPreview/preview | StatementImportApplication::recordClosingBalance; closing observation migration above; exact review/extraction/import provenance, current owner account, declared binding. No dedicated public valuation endpoint certified. PortfolioSnapshotService::summarize remains supporting only. | StatementImportApplicationTest ::test_reviewed_closing_balance_is_current_only_and_does_not_change_account_balance, ::test_reviewed_snapshot_preview_does_not_add_overlaps_or_hide_conflicting_closing_balances (C62 PASS); C61 valuation preview assertions remain pinned to their reviewed version. C62-01/02/03; no qualified valuation, FX, historical reviewed replay or no-double-count portfolio guarantee. |

## Cycle 63 — document/reconciliation method links and directional FX/portfolio preview

Evidence pin e0560241e8eeaf4542478bb1c30a092486bbf59f; publication parent 17e860267cc3f3716aa90fb31b35771dd635c8ee. CI [46314328907](https://github.com/Rhaegal222/VaultFlow/actions/runs/46314328907), job 141507622051 at e0560241e8eeaf4542478bb1c30a092486bbf59f: 288 passed, 1335 assertions, one notice, PostgreSQL 17.12. FxEvidenceRegistryTest (6e8ec6accd3b82c8bd48410517ec3b3aa830af2c) direction scope/historical withdrawal, position conversion round once/oldest date, zero rate rejection; PortfolioEvidencePreviewTest (537bd1b6452f1d16b952385bb2b278bb140ddc05) exact aggregation/unknown/signed exposure, empty/zero/duplicate scope, exact ratio just above tie. All six named tests observed PASS. Privacy prevention 46314328792 success; prior QA runs 46314243494 and 46314243492 success. No tests newly executed by QA.

C63-01 (P2-C06/P4-C01): FX now explicit directional revision with dual cutoffs, no inverse or implicit one, exact multiplication and declared-only provenance. Reviewed closing statement preview still does not convert. Independent provider authority, source-wide ranking/conflict, authoritative scale/freshness and source identity remain gates; stale declared FX still produces labelled estimate. C63-02 (P2-C06/P3-C09/CON-11): portfolio rejects duplicate asset UUID, not duplicate economic exposure across distinct IDs (cash/custody/receivables); caller scope is not authoritative, qualified and portfolio_complete explicitly false. Known-subset reliability must not be presented as complete coverage; explicit tests of conflict-tier precedence, mixed basis, foreign asset, exact tie and scale/range bounds remain. C63-03 (P1 DOC-01/02/03/04): Poppler checks finite, ordered bounded coordinates but does not explicitly compare each word box to its own page bounds; require representative boundary/fail-closed tests before extending supported layouts. Native geometry and OCR pixel evidence remain separate. Custody split is a dedicated dated EUR snapshot, not cash; verify supported custody tests and unknown mixed layouts independently, no inference from parser presence. C63-04 (P2-C04/C02): explicit transfer and salary allocation use common owner/document locks and service lineage checks; no new independent concurrency or historical reconstruction evidence. Existing C55/C58/C59 obligations remain. Findings are static acceptance obligations, not reproduced bugs.

12 additional direct scoped rule chains (nine P1, BR-05/DOC-09/LMF-04 P2), supplement C62 four chains: 16/65 detailed chains recorded, not rule completion. DOC-08 extension recorded. Eight newly inspected P1 bodies, six FX/portfolio source/migration/test bodies; other previously reviewed chains reuse pinned evidence, some method signatures cross-checked, not exhaustive new audit. Inventory 378 exact current paths, {"SYMBOL_INDEXED":210,"BODY_REVIEWED":164,"TREE_INDEXED":4}, 14 entries refreshed, 3 changed, 4 added, 4 concurrent path-only delta. Historical source locators from catalog; no raw sensitive history retrieved. 65 IDs/38 packages unchanged, 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE; acceptance 34 partial-reviewed, 9 candidate-only, 22 no direct candidate. 1726 original residual IDs/349 conditional gates retained; no semantic residual removal. P0.11.01/.03/.08 completed known scope; .02 remains PARTIAL, 3/10 baseline complete; CONTINUOUS active. No application changes, new tests, deployment or new product decisions. Next C64: trace P3 ledger/period/recurrence/budget/debt and analytics authority, identify absent vs supporting implementations and explicitly assign acceptance gaps; review concurrent P2 increment.

### C63 document and reconciliation chains — 12 additional rules

All paths relative to vaultflow_backend; exact bodies already reviewed or newly reviewed as stated. Prior CI assertions are retained at their original pins, not silently re-certified on altered dependencies. Common document boundary: `routes/api/v1/documents.php` @ `0b4da40b3db9bfff1824ed0ef353f32cff2d86d5`: auth:sanctum, two-factor, throttle, PrivateDocumentResponse; `app/Http/Controllers/Api/V1/DocumentController.php` @ `4caf3e9f1bbc325d6033b31fcd13441e024e6b31` ::owned/process/review/importPayslip/destroy, owner-scoped. Controller authorization and lifecycle evidence C51; individual endpoint acceptance remains scoped. `database/migrations/2026_11_29_190000_create_financial_documents_table.php` @ `8e20d210d45dda30287c9d79885b8388b2e1db50` owner/content unique; `database/migrations/2026_11_29_190200_create_document_extractions_table.php` @ `51b9d50312083198bc05ad09aa3565efe29d150c` document/revision unique, review per extraction.

| Rule | Direct method links | Persistence / authority / route | Tested evidence and open owner gate |
|---|---|---|---|
| DOC-01 | `app/Services/Documents/PopplerPdfExtractor.php` @ `620297cadff090b0f1f3002a6df42a3346c8a7ab` ::extract/number; `app/Services/Documents/LocalPdfOcrFallback.php` @ `568ff181f64139af3cb1f01224e2ce86199b4e5c` ::fill; BoundedDocumentProcess::run supporting | POST documents/{id}/process via common document boundary; extraction revision schema | C46 DocumentOcrIntegrationTest::test_raster_pdf_preserves_minimal_ocr_evidence_and_requires_review @ 9e8f72ba1204dc711293dea61b57a3fbccc754df; native geometry limits and page bounds C63-03. P1 supported scope only; production sandbox P6. |
| DOC-02 | `app/Services/Documents/BancoPostaPositionedLayout.php` @ `a1cada476885d4897cba30051a73a26cd7df0ef9` ::normalize/header; `app/Services/Documents/BancoPostaStatementParser.php` @ `c1194934f4f45a3cf11d3b6b11ca76ac3a09bb9b` ::parseStatement/movement; StatementValidator::validate | Common process/review and extraction schema; no ledger writes | C46 BancoPostaPositionedTest::test_positioned_multipage_statement_balances_and_preserves_wrapped_description / test_wrong_printed_total_prevents_validation @ ba89746c67202cb4f38e9c98f5dcfb422d5eb3c4; arbitrary issuer layouts and malformed geometry open. |
| DOC-03 | `app/Services/Documents/TradeRepublicPositionedLayout.php` @ `cae886819b34c412758914ad9baacede37f247ea` ::normalize; `app/Services/Documents/TradeRepublicStatementParser.php` @ `eba07db2658f9ce276a1ceaec7548ee81f2058be` ::parseStatement/movement; StatementValidator::validate | Common process/review and extraction schema; cash running balance not posting | C46 TradeRepublicPositionedTest::test_positioned_broker_cash_preserves_trade_action_and_fractional_quantity / test_running_balance_mismatch_requires_review @ 311039db384dbee43ece1add7602b167bf39b0da; additional cash layouts/categories and custody boundary. |
| DOC-04 | `app/Services/Documents/TradeRepublicStatementParser.php` @ `eba07db2658f9ce276a1ceaec7548ee81f2058be` ::parse/movement; `app/Services/Documents/TradeRepublicCustodyLayout.php` @ `fe2e1a8927814bd34d4e08cddab97d59bba34ca4` ::split | Separate dated custody payload, exact value total and page/row provenance; common document boundary | C46 TradeRepublicPositionedTest named fractional/PAC/custody rejection tests; C63 custody body reviewed but dedicated mixed-layout assertions not independently inspected. P2/P4 classification and duplicate exposure remain. |
| DOC-05 | `app/Services/Documents/DocumentIngestionService.php` @ `447b68d7c16fe1705b42d21574d318c3c4e34fa1` ::ingest; `app/Services/Documents/DocumentReviewService.php` @ `b79d543e24094dd9fa770c322ada71bdb790aa52` ::decide; `app/Services/Documents/DocumentRetentionService.php` @ `133b8ca85b988a71ab82666eddcf0a8c7c5d32d5` ::delete; C62 BR-04 for staged movement identity | Common owner/hash and revision/review unique; POST documents and review, DELETE documents/{id}; owner-scoped retention | C46 DocumentDeduplicationConcurrencyTest::test_simultaneous_uploads_return_one_document_per_owner / test_replay_does_not_reset_revision_and_reprocess_preserves_original @ bf4f08a9e2edf5b3f75b260c6913fd308c166d9b; C51 retention scoped; changed source lineage/history and P2/P3 overlap/posting open. |
| DOC-07 | `app/Services/Documents/PayslipDocumentParser.php` @ `5bd1240f290d5a2b80a1dbdb3c8213f3d715790a` ::parse/field; `app/Services/Payslips/ReviewedPayslipImportService.php` @ `b08c9e339bde242b4d3c7ac55cc8035236a1de32` ::import | Common review then POST documents/{id}/import-payslip, owner/current confirmed revision; payslip persistence and no posting | C46/C52 ReviewedPayslipImportTest::test_explicit_import_requires_confirmed_revision_and_is_idempotent @ f151ef8480cb165d91368f6186a82730b75d4553; nullable fields body inspected, issuer layout/OCR/extra pay assertion completeness open. |
| LMF-01 | `app/Services/Documents/DocumentIngestionService.php` @ `447b68d7c16fe1705b42d21574d318c3c4e34fa1` ::ingest; `app/Services/Documents/DocumentLifecycleService.php` @ `5fc6cdf7591759724571ccf5f0f5c2b91bec9373` ::transition/record; `app/Services/Documents/DocumentProcessingService.php` @ `59aefb67f138587845d11f505c22834b2104d62d` ::process; DocumentParserRegistry::register/select/catalog; DocumentReviewService::decide | Common document schema and API including reprocess, history, review, classification and retention; owner/hash CAS and audit | C46/C51 scoped OCR, concurrent dedup, revision and authorization evidence; encrypted original, typed review and unknown layouts require remaining scope evidence; backup/physical erasure P6. |
| LMF-02 | `app/Services/Documents/StatementValidator.php` @ `82b6cf1775a071b6a932885aed6e5e82b6fb80b3` ::validate/validDate; DOC-02/03 direct adapters and C62 staging boundary | Common extraction schema; validated statement only, no automatic posting | C46 StatementValidatorTest::test_exact_balancing_preserves_identical_legitimate_rows / test_correct_closing_does_not_hide_wrong_declared_total_or_running_balance / test_missing_opening_is_not_zero / test_booking_dates_must_not_regress_even_if_balance_matches @ c9496a8ae2e0f1f2402dc675cd67149d442e875d; adapter/currency/layout boundaries open. |
| LMF-03 | `app/Services/Documents/PayslipDocumentParser.php` @ `5bd1240f290d5a2b80a1dbdb3c8213f3d715790a` ::parse/field; ReviewedPayslipImportService::import as DOC-07 | Common confirmed review/import-payslip path; competence/employer/payment kind explicit, unknown fields null; no bank receipt inference | C46/C52 ReviewedPayslipImportTest same exact blob; optional gross/deductions/annual/hours fields not all assertions certified, P2 employer identity/receipt link separate. |
| BR-05 | `app/Services/Reconciliation/TransferMatchingPolicy.php` @ `20e1e00df135128cbb7e4fc3af529a8ba4f23e96` ::evaluate/candidates; `app/Services/Reconciliation/StagedTransferReconciliation.php` @ `2d7c8c5334cb88707c231986ee07f7c171bbd8a0` ::confirmExact/reverse; legacy TransactionTransferMatchingService::matchForUser/match C57 | `database/migrations/2026_11_29_200200_create_staged_transfer_reconciliations.php` @ `ff560d33a0b1bbca68fb3512909df9838f3dc05a` ::up active movement PK, pair/reversal uniqueness, simple row FKs; document then owner lock. Dedicated public staged transfer endpoint not certified. | C54 TransferMatchingPolicyTest @ 963646c6c0b17a7a2260e071efc10fd7e1a52511; C55–56 StagedTransferReconciliationTest @ 04556dfca03da5172363b25316ee9cd2abc5d65c; C57 legacy ambiguity regression. Policy-owned window, post-confirm invalidation, independent concurrency, historical flags and P3 ledger remain. |
| DOC-09 | `app/Services/Reconciliation/SalaryReconciliationService.php` @ `a23d04b5c8092f3fb3cdb9949f8e266e10599d1f` ::evaluate/resolve/exactSubsets; SalaryObligationRegistry and ReviewedSalaryPayrollLink; `app/Services/Reconciliation/SalaryReceiptAllocation.php` @ `cfa44d759ed11084a4fcc94856caab44041f49ca` ::allocate/reverse | `database/migrations/2026_11_29_200500_create_salary_obligation_registry.php` @ `7b183e9c0b7970059f2897956ea1888e1810b885`; `database/migrations/2026_11_29_200600_create_salary_payroll_links.php` @ `e475ee14103055b8237cb7849bd01cf002552026`; `database/migrations/2026_11_29_200700_create_salary_receipt_allocations.php` @ `4c6020dca0a8a7fd3037f59b3a96219dfed486eb`; owner/doc locks and active movement uniqueness. Dedicated allocation API not certified. | C58 pure matcher and registry; C59 ReviewedSalaryPayrollLinkTest @ f531fbbccd55c4aba827c7268afccce6ee079ba3 and SalaryReceiptAllocationTest @ b89ee0936fcdbdee0d5a623f81a5993abfa386f4. Current whole-credit allocation only; historical cutoff, independent qualification, explicit multi-obligation split and concurrent role exclusion remain. |
| LMF-04 | `app/Services/Reconciliation/CurrentSalaryReconciliation.php` @ `23ec30aafad11c6d2923f562e8598cff24603356` ::forObligation; DOC-09 chain; separate expectation/documented/reviewed allocations | Same salary schema/authorization, current owner and document locks; no posted receipt inference or dedicated public API certification | C59 SalaryReceiptAllocationTest same reviewed blob; current nulls invalid evidence, zero-target convention C59-01, coverage/actual receipt/historical reconciliation remain. |

### C63 DOC-08 extension

`app/Services/Reconciliation/FxEvidenceRegistry.php` @ `15b1fb15a9b7a566f9eac19746437efa8b36aa58` ::record/resolve; `database/migrations/2026_11_29_201200_create_fx_evidence_registry.php` @ `c7532fb4878dd46cc13a6433599537aa3fa01a3a` ::up unique owner/source/directional pair/effective date, revision and positive-rate CHECK; `app/Services/Reconciliation/EvidenceValuationService.php` @ `c9fccb387fefbfeeb8ccb4b609a30f776a650974` ::cashPreview/positionPreview/preview and `app/Services/Reconciliation/PortfolioEvidencePreview.php` @ `993e36b9de7cdc68ab0441235341708b3d75e6e6` ::evaluate/percentage. Shared owner lock, estimate-only, no public API or posting authority certified. P2-C06/P4-C01/P3-C09 remaining gates in C63-01/02.

### C63 concurrent publication checkpoint

Prepared QA commit 3b9bbeb07332f89686dd8c62d2fd130ee3d54b66, evidence pin e0560241e8eeaf4542478bb1c30a092486bbf59f; publication parent 45aa16e9fd4467e3815cadc6053f8d05b6da5e06. Current inventory 381 exact path/blob pairs, {"SYMBOL_INDEXED":210,"BODY_REVIEWED":164,"TREE_INDEXED":7}; 1 changed and 3 added since prepared inventory, indexed only. Historical tested versions and 16 scoped rule chains retained; new versions not semantically or runtime certified. No other session documents overwritten.

## Cycle 65 — C64 integration and protected reconciliation API evidence

Evidence pin defb010212acef78d0f22d8c20b8a572449b8a1f. C64 report: [C64_P3_AUTHORITY_REVIEW.md](C64_P3_AUTHORITY_REVIEW.md), commit 722d82c457757b5a08420b152024ae89e3ac159a. Backend CI [46315408810](https://github.com/Rhaegal222/VaultFlow/actions/runs/46315408810), job 141511052509, success: 295 tests, 1482 assertions, one notice; PHP 8.4.28, PostgreSQL 17.12, composer audit no advisories. Privacy prevention 46315408843 success, not historical erasure. Named assertions below observed PASS at exact evidence pin; no tests newly run by QA.

All reconciliation routes under /api/v1/documents/reconciliation; routes/api/v1/documents.php @ d9977de3379deff636b5cce172dff2bc3f37a26c applies PrivateDocumentResponse, auth:sanctum, two-factor and bounded throttle. app/Http/Middleware/PrivateDocumentResponse.php @ 0963df1224a291bce2bae754c02136edb85cf7f6 handle/protect applies private/no-store; tested exception subset, not exhaustive error coverage.

| Rule | Current public endpoint -> direct controller/service evidence |
|---|---|
| BR-04, LMF-05 | ReconciliationController @ fcfb28417248024049c66c2e74de5e890d1fb503 imports/rows/submit/runStatus/reviewOverlap/completeness; GET imports, GET imports/{id}/rows, POST runs, GET runs/{id}, POST imports/{id}/review-overlap, POST coverage. StatementProcessingRuns @ d54d9e7ae6569df045303677c7b56cc095753d54 submit/status/execute/finish; migration database/migrations/2026_11_29_201300_create_statement_processing_runs.php @ 533990181cbb554a5cb97381c773b4c4131494dc up: composite owned doc/asset FKs, owner-operation unique, status/attempt/lease/result CHECK. Historical receipt, not posting authority. |
| BR-05 | POST transfers/confirm-exact, POST transfers/{id}/reverse -> same controller confirmTransfer/reverseTransfer -> StagedTransferReconciliation C63; prohibits window override. |
| DOC-09, LMF-04 | POST salary/employments, salary/obligations, salary/{id}/link-payroll, salary/{id}/allocate, salary/allocations/{id}/reverse -> SalaryReconciliationController @ c402721f30d7ab9889e99fbde120812f3d1ca13f declareEmployment/recordObligation/linkPayroll/allocate/reverse -> C63 salary registry/link/allocation; GET salary/{id} -> ReconciliationController::salary. |
| LMF-06, DOC-08 | POST observations, observation-policies, observations/select, observations/pin, observations/acknowledge, fx, valuation-preview -> ObservationReconciliationController @ 1022e2fd47311048f6fc243b5a48f10c924d8f9d record/policy/select/pin/acknowledge/recordFx/preview -> C62/C63 registry, selection, review, FX and valuation services. ObservationSelection @ 3ec35835bb01922792d00a39cf78d368007fe355 select/selectLocked locks owner and retains tombstone. No independent provider authority. |

C64 P3-C01..C14 associations and findings C64-01..05 are linked as scoped body/supporting/gap evidence, not fourteen completed implementations. Keep detailed 16-rule chain baseline unchanged until remaining exact source/schema/route/assertion obligations are reconciled.

| Rule/package | Exact test blob and method | Reviewed assertion scope / remaining gate |
|---|---|---|
| BR-04, LMF-05 / P2-C01/C03 | tests/Feature/StatementImportApiTest.php @ ba84eea4cf6ff6aaff4249252a24372c1463e1af ::test_private_import_replay_and_current_revision_coverage; ::test_reconciliation_run_and_history_api_is_private_bounded_and_replayable | 202 operation replay, historical run succeeds via direct handle with Queue::fake, source coordinates/amount without encrypted evidence, page limit, coverage, invalidation, foreign owner 404, limited token 403, no-store, no ledger writes. Queue delivery/real concurrency not demonstrated. |
| BR-05 / P2-C02 | tests/Feature/StagedTransferReconciliationTest.php @ a78cadbfa35addf045ae0d9060df7d280b1b7d61 ::test_exact_transfer_api_requires_full_token_and_preserves_history | restricted token denied, caller window override rejected, confirm/replay, foreign reversal denied, reasoned reversal clears active legs but preserves event, zero transactions. Configurable policy and explicit ambiguity/residual review remain. |
| DOC-09, LMF-04 / P2-C04 | tests/Feature/SalaryReceiptAllocationTest.php @ 4d574e4f98e11ff82b06f5bf8a004ab833e564c7 ::test_private_salary_commands_preserve_unknowns_and_require_reviewed_receipts | null expected/due, reviewed payroll, exact partial receipt and residual, replay, foreign/limited token denial, no-store, reversal, allocation retained, zero transactions. No full coverage of approved CON-08 multi-obligation split and independent verification. |
| LMF-06, DOC-08 / P2-C05/C06 | tests/Feature/ObservationReconciliationApiTest.php @ 7a6ebc6674785abff55cafca15840c2ca177b8da ::test_private_declared_observations_selection_review_and_fx_preview | numeric JSON instead of exact string and verification flag rejected, declared policy/pin and acknowledgement, candidate count without full candidate list, missing FX -> null, explicit direction conversion, qualified=false/qualified_amount=null, foreign and limited token rejection, no-store, no asset or ledger mutation. Position API branch, withdrawal/revocation API and scope-wide error matrix not established by this test. |
| LMF-06 / P2-C05 | tests/Feature/ObservationSelectionTest.php @ ac225b901a309c1a087de7c57ede65437f1097e8 ::test_latest_withdrawn_stream_does_not_resurrect_older_source_values | prior cutoff returns latest valid value, later cutoff returns withdrawn tombstone/unknown, one source candidate. C62 correction of C60-01 revalidated; C60-02 owner lock is in source, not a new independent concurrency test. |

Six named methods reviewed and observed PASS (five API methods plus withdrawal regression). Test-coverage classes and canonical parity labels unchanged pending complete per-rule reconciliation. C64 earlier eight legacy repository/vehicle tests remain scoped evidence only. No package acceptance inferred.

- C65-01 (P2-C01/C03, P2.18): run migration enforces owned doc/asset, operation uniqueness and lease/result state; test executes handle directly using Queue::fake, not asynchronous delivery. After-commit dispatch failure, exhausted worker retries and recovery sweep require actual queue integration/fault tests; operation replay is not a general recovery mechanism. Composite owner FKs lack revision FK; service checks current evidence at execution. Retention and deletion interaction require review. No reproduced defect.
- C65-02 (P2-C05/C06, CON-10/11/21): declared-only API preserves unqualified previews; select omits candidate list but returns discrepancy list and selected record. No explicit response bound on discrepancy count at controller boundary; assess size/load limits, pin/revocation and historical source scope. Currency scale and FX freshness provided by caller; no authoritative scale/provider qualification implied. Cash API exercised; position path still requires API assertions.
- C65-03 (P2-C04, CON-08): explicit whole-movement reviewed allocation and null semantics observed; multi-obligation split/partial verified-link requirements, identity verification and late evidence lifecycle remain obligations. No automatic monetary adjustment or posting.
- C60-01 source fallback fix revalidated (already recorded C62); C60-02 owner-lock implementation confirmed; no independent concurrency test added. Preserve remaining C60-03/04, C63-01/02.
- C64-01/02/03 assigned to existing P3-C01/C02/C07/C09/C11 and P5-C08; CRUD, float summaries and vehicle cap are not canonical ledger, analytics or planning authority. C64-04/05 assigned to P2, superseded only for exact reviewed API assertions above. No new policy or conflict ID, no official milestone change.

## Cycle 66 — independent PostgreSQL races and operational recovery

Evidence pin 7a9aec97ec882b5b7257a627c9e0cab096e30d4c. Backend CI [46315874460](https://github.com/Rhaegal222/VaultFlow/actions/runs/46315874460), job 141512500117: 301 passed, 1584 assertions, one notice, PHP 8.4.28/PostgreSQL 17.12, Composer audit no advisories. Privacy prevention 46315874461 success; no historical erasure inferred. Seven named test methods independently reviewed and observed PASS in existing CI; no new tests executed by QA.

Recovery chain (BR-04, LMF-05, P2-C01/C03, P2.17/19): app/Console/Commands/RecoverStatementRuns.php @ 80d588fa84ddb36d83d06219b8a7af682887387e handle -> app/Services/Reconciliation/RecoverStatementProcessingRuns.php @ f26c098338d2a247dc7ea256048eff7abe4fe0b7 recover -> ProcessStatementReconciliation/StatementProcessingRuns (C64/C65). database/migrations/2026_11_29_201400_add_statement_run_recovery_cooldown.php @ 2beddcc974f4888a27ba714b1c9dab5f416f5315 up/down adds cooldown timestamp and scan index. routes/console.php @ cd5289fd50123b8a977fa8962b629ef085c4797e schedules every five minutes withoutOverlapping(10). Bounded SKIP LOCKED transaction, 100-row limit, 120s cooldown, expired tokens invalidated, attempt limit retained, dispatch outside transaction, bounded non-sensitive counters. Existing claim token protects final receipt, not independent proof all downstream effects are fenced. No posting authority.

| Rules / packages | Exact test and reviewed assertions | Residual |
|---|---|---|
| BR-05 / P2-C02 | tests/Feature/ReconciliationConcurrencyTest.php @ 773098794ee170e42f959835d3d139c115c5ed2e ::test_transfer_confirmation_and_reversal_are_serialized_across_processes: two confirmations same immutable ID, replay differs, two active legs; two reversals same ID, one reversal, zero active legs, zero transactions | Different competing pairs, revision invalidation, ambiguity and configurable policy still require evidence. |
| BR-05, DOC-09, LMF-04 / P2-C02/C04 | same blob ::test_transfer_and_salary_compete_for_one_credit: one OK and one rejected; exactly one active role, zero transactions | Cross-role direct DB constraint separately reviewed below. |
| DOC-09, LMF-04 / P2-C04 | same blob ::test_concurrent_salary_allocations_cannot_exceed_payroll: one OK, one rejected, one decision/allocation/active row, sum within capacity, zero transactions | Split across obligations and wider concurrent invalidation remain. |
| LMF-06 / P2-C05 | same blob ::test_conflicting_observation_versions_are_not_lost_updates: exactly one version-2 correction wins, original retained | Does not exercise concurrent selection vs write/pin/ack or independent provider verification. |
| BR-04, LMF-05 / P2-C01/C03 | same blob ::test_concurrent_run_claim_produces_one_durable_receipt: two subprocess calls, one attempt, one run/import/row, zero transactions | Direct execute, not actual queue transport. |
| BR-04, LMF-05 / P2-C01/C03 | tests/Feature/StatementImportApplicationTest.php @ c04080e7592fcd5381b7b5198db128f9a3b4ef04 ::test_durable_run_replays_and_keeps_historical_result_without_posting; ::test_recovery_sweep_redispatches_abandoned_runs_only_and_enforces_cooldown: stable run/one import, foreign denied; two eligible redispatches, live lease preserved, exhausted failed, cooldown prevents repeat, expired run completes on next attempt, zero transactions | Queue::fake/direct job invocation; no thrown transport fault, stale-token completion interleaving, 100-row bound or scheduler deployment test in named assertions. |

Independent subprocess runner tests/Support/concurrent_reconciliation.php @ 33cef2865a63a480ab32e1d604e108a1f2ca7d96 guards testing/pgsql/vaultflow_test/no DB URL, outputs bounded IDs/status, synchronizes via shared PostgreSQL advisory lock after READY; parent uses DatabaseMigrations, committed fixtures and bounded processes. Real separate database connections verified by test structure, not guaranteed overlap at every internal critical section.

C66-01: C65-01 recovery sweep and application-level race subset now demonstrated; real queue dispatch failure, scheduler/worker operation, old-worker interleaving, concurrent sweep and cap/fairness remain acceptance obligations. Queue fake proves selection/redispatch intent, not transport resilience. P2.17/19 and production P6 gates remain.
C66-02: prior cross-role and salary capacity concurrency obligations (C55/C58/C59/C63) partially satisfied for tested exact cases. C60-02 selection-vs-writes consistency not established by conflicting writer test. No rule promotion.
C66-03: concurrent relationship migration at 002564485cd23083558eef968666f4865de92a3b: database/migrations/2026_11_29_201500_enforce_reconciliation_relationships.php @ 26720006b738f93699e22de1699ddb09629a1369 adds composite salary obligation/revision/payroll link FKs, transfer owner/asset/sign/amount/currency/date guards, exact whole salary amount and shared movement-role reservation PK/triggers. Static reviewed test bodies tests/Feature/SalaryReceiptAllocationTest.php @ 87780c66985afc8ae561e16c5c871dfce1389e36 ::test_database_rejects_foreign_amount_and_conflicting_active_role and tests/Feature/StagedTransferReconciliationTest.php @ 3bf2f4ebe039ff515edca8643a980105fa399f5e ::test_database_rejects_foreign_or_reversed_direction_and_unrelated_active_leg assert direct SQL rejection and reservation cleanup. CI 46316104306 in progress at review; no PASS asserted. Require migration against existing inconsistent data, direct reversal/partial membership and aggregate capacity invariants, race and rollback; trigger presence is not all invariant acceptance. No new defect reproduced or policy approved.
Concurrent HEAD f9246dff553cc407de173d56b55d2670ae81061c adds a worker support file and changes concurrency test; index only for unreviewed blobs. Next verify actual queue worker evidence rather than treating historical direct-execute result as latest.

## Cycle 67 — PostgreSQL regression recovery, actual queue transport and P4 projections

Evidence pin efd8314f1c049a9ab0699264792e0dc7e0b019b7. CI 46316104306/job 141513221914 at 002564485cd23083558eef968666f4865de92a3b failed: 293 passed, 10 failed, 1459 assertions, one notice. Eight SQLSTATE 42723 duplicate trigger function failures during migrate:fresh; two direct-write rejection tests failed with Invalid direct write accepted; their causal dependency on refresh failure is not independently established. P2 correction efd8314 changes all three owned trigger declarations to CREATE OR REPLACE; migration body inspected, constraints preserved. CI [46316377894](https://github.com/Rhaegal222/VaultFlow/actions/runs/46316377894), job 141514088337 at corrected pin: 304 passed, 1622 assertions, one notice, PHP 8.4.28/PostgreSQL 17.12, Composer audit no advisories. Both direct-write tests, five concurrent race methods, recovery sweep and actual database queue test observed PASS. Privacy prevention 46316377814 success. Regression resolved for this pin; no production migration rehearsal or later HEAD certification.

P4-C02 direct chains (three scoped rule associations; historical source locators from catalog):
- BR-12 (features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts) and LMF-16 (simulate/projectAll/goalStatus/carFund/totals): app/Services/GoalProjectionService.php @ ead9da48a9e31422d2969e796f5e928064109c42 projectGoal/projectScenario/hasCrossedTarget/groupOneTimeCostsByMonth; app/Services/FinancialPlanning/WealthProjectionService.php @ b7babe8c26da9ca1cab5624ce8889b5d5f82847c project. Legacy monthly signed flows vs separately nominal rate forecast; not a unified ProjectionKernel. GoalProjection has no upper horizon bound and infers direction from pre-debit starting value; equality branch returns true even if month-zero debit takes balance below a minimum target. WealthProjection explicitly nominal annual, monthly compounding, end-of-month deposits; nonnegative savings only, no signed scenario cashflows. Preserve as separate limited helpers until canonical authority, not duplicate financial engines.
- BR-18 (features/funds/application/useGoals.ts): app/Http/Controllers/Api/V1/FinancialGoalController.php @ 522e465f0c9f1b62c021c2bfb5d276e5ec256c21 suggestedStartingBalance/projection/authorizeOwner; app/Http/Controllers/Api/V1/GoalScenarioController.php @ ff7fd2d5e49a25f51eaeee39e320451939799ae2 store/update/destroy with owner and scenario-parent checks -> app/Services/GoalScenarioService.php @ bfa6a5a5c3581551d0b8986df66427ce067632d1 -> app/Repositories/GoalScenarioRepository.php @ e6ec6455c211fc72e7723a2c10c10662a3e7ed52 create/update/delete. app/Http/Requests/Goals/StoreGoalScenarioRequest.php @ a31d54808f59e6807423406d906677eb9d1d6c3a rules/toDto accepts numeric cashflows and nonnegative offsets, no upper offset bound. routes/api/v1/goals.php @ 0c56f36e701d9e663e8ce16b78d91f6fba5ae5eb auth:sanctum/two-factor, GET goals/suggested-starting-balance and goals/{goal}/projection, goals CRUD and nested scenario POST/PUT/DELETE. Migrations 2026_09_23_000005_create_financial_goals_table.php @ 3bedd08f7167cf786af4c44c311e5228386e4530 and 2026_09_23_000006_create_goal_scenarios_table.php @ 0ba9af004828493a8b18f365197402af3b5512f9 owner FK/goal FK, decimal values, JSON one-off costs, no target direction/as-of scope. Suggested balance delegates to FinancialGoalService; its calculation not independently reread here. No dedicated scenario route runtime assertion certified in this cycle. P4-G01 and P3-C09 dependencies remain.

| Rules | Exact tested blob/method | Scoped acceptance and remaining limitations |
|---|---|---|
| BR-05 / P2-C02 | tests/Feature/StagedTransferReconciliationTest.php @ 3bf2f4ebe039ff515edca8643a980105fa399f5e ::test_database_rejects_foreign_or_reversed_direction_and_unrelated_active_leg | PostgreSQL 23514 rejects foreign and wrong-direction pair and unrelated active leg; reservation created/released, history retained. Current evidence validity, configurable policy, reciprocal ambiguity and privileged writes remain outside this subset. |
| DOC-09, LMF-04 / P2-C04 | tests/Feature/SalaryReceiptAllocationTest.php @ 87780c66985afc8ae561e16c5c871dfce1389e36 ::test_database_rejects_foreign_amount_and_conflicting_active_role | 23514 for foreign/sign/amount, 23505 for competing active role; reservation release after reversal. Aggregate payroll capacity and multi-obligation split still service/policy obligations. |
| BR-04, LMF-05 / P2-C01/C03 | tests/Feature/ReconciliationConcurrencyTest.php @ d2ae1c7a0688ac2f2a5eb787a949ec1b586a07d3 ::test_database_queue_transports_encrypted_recovered_and_duplicate_jobs | Actual database driver: encrypted payload does not contain run/doc UUID or label; message deleted to simulate loss, sweep redispatch and replay create two messages; two independent sequential queue:work --once invocations consume both, one attempt, one receipt/import/row, zero failed jobs or transactions, asset balance unchanged. Not an actual worker crash or simultaneous transport execution test. |
| BR-12, LMF-16 / P4-C02 | tests/Unit/WealthProjectionServiceTest.php @ 3b22407c1cf253e92f715a0ac0c8a9e41598ba4e ::test_matches_independent_monthly_compounding_formula; ::test_tax_and_expense_reduction_are_separate; ::test_floor_is_checked_at_opening; ::test_zero_interest_is_just_deposits; ::test_tax_rate_over_100_percent_fails | Five PASS methods: nominal annual monthly compounding comparison with tolerance, separate tax/cost savings, opening reserve breach, zero interest, invalid tax. Does not verify effective-rate conversion, explicit direction, signed month-zero flows, bounded route, or canonical net-worth scope. |

Queue support tests/Support/statement_queue_worker.php @ bfc1da5d0cd45ed9dc65d3cfdb42e014b84dc831 guards testing/pgsql/vaultflow_test, no DB URL, dedicated database queue/table and retry_after=90; actual queue:work --once, timeout 60. C66 race test source was earlier version; current log revalidates the five named methods, not an exhaustive fresh body audit of all changes.

C67-01 (P2.05/.09/.19): migration lifecycle regression verified and corrected at exact CI pin. Repeated fresh migration and direct rejection tests now pass. Keep historical failed run and both failed direct-write assertions in evidence; no claim of independently established cause for the latter. Deployment migration/backfill rehearsal, privileged writes and aggregate capacity/complete membership audit remain.
C67-02 (P2.17/.19/P6): actual database queue transport/lost-message recovery/duplicate sequential consumption now demonstrated. C65-01/C66-01 narrowed; production scheduler/worker configuration, thrown dispatch exception, actual kill/restart mid-execution, overlapping expired token and side-effects, simultaneous sweeps/cap/fairness still unverified.
C67-03 (P4-C02/P4-G01): static concrete equality-direction counterexample: starting balance equals target, a negative month-zero flow drops it below target, yet hasCrossedTarget returns true unconditionally. Explicit target direction, post-flow crossing, effective vs nominal conversion, rounding and signed dated flows require regression assertions. No code change or new test execution. Preserve LMF-16 DIVERGENT.
C67-04 (P4-C02/BR-18): projection endpoint casts user query months to int; service clamps only lower bound, no upper bound, resulting loop potentially unbounded. Store scenario accepts numeric float paths and unbounded offset/array. Require explicit validated horizon/ranges, bounded payload and money contract, owner/parent denial and as-of/coverage assertions. Static finding, no resource exhaustion experiment. Preserve BR-12/BR-18 PARTIAL.

## Cycle 68 — reviewed transfer decisions and valuation/opportunity authority

P2 evidence pins c2416a57d57341fa6cce77babf4eff89a1442d6a (residual slice) and fa987a571ad9071078e14c7e99d7f62430315193 (explicit choice/rejection). CI 46316516730/job 141514525346: 305 passed, 1637 assertions, one notice, PHP 8.4.28/PostgreSQL 17.12, Composer audit no advisories. CI [46316822025](https://github.com/Rhaegal222/VaultFlow/actions/runs/46316822025)/job 141515496805: 307 passed, 1659 assertions, one notice; all three named transfer review methods observed PASS. Privacy prevention 46316822032 success, not historical erasure. No tests newly executed by QA.

BR-05 / P2-C02 / CON-02: StagedTransferReconciliation @ 529d27710d18a9804be9abfd03b3d65961b1f0d1 at fa987a5 confirm/confirmResidual/confirmReviewedExact/rejectCandidate/reverse: owner/document lock and recheck, unresolved scope fails closed, automatic exact reciprocal unique path, reviewed exact or one-minor-unit residual, signed difference derived from source, reason/digest/encryption, pair-specific refusal, no source amount mutation, no ledger posting. Negative residual only may be declared fee; classification is not independently verified. Migrations 2026_11_29_201600_add_reviewed_transfer_residuals.php @ 5729c29e7d5b82ffa2af7f7feec16712ac881c5c and 2026_11_29_201700_add_transfer_candidate_reviews.php @ 35a998359fc4ecccfa67ff3600243989e2ca5f71 enforce reviewed metadata, source amount relationship, owner/asset/currency/date constraints, rejection uniqueness and rollback preservation. Controller ReconciliationController @ cde29064f1ba8ad035c7aec4af79da5b295ff98a confirmResidual/confirmReviewedExact/rejectCandidate/reviewedPair; routes/api/v1/documents.php @ d63549985f49c1a03dd000e4e7791cca1bb2e645 POST transfers/confirm-residual, confirm-reviewed-exact, reject-candidate under /api/v1/documents/reconciliation, full token/private/no-store/throttle; caller residual/window prohibited. Exact tested historical versions retained; latest controller/routes/test changed by concurrent current-decision slice and not certified here.

P4-C01 (BR-09/LMF-14): app/Services/Asset/AssetCryptoPriceService.php @ 965c24aed5fcfc7be6cddb3d384788f39489af79 getPrices/fetchFromApi/searchCoins: EUR CoinGecko lookup, five-minute cache, explicit null/stale miss, fetch time recorded as updated_at, float cast without explicit finite/positive/numeric validation, no provider timestamp request. C63 declared FX/portfolio preview remains distinct from independent provider verification and P3 ledger valuation. No fresh API route/schema certification in C68.
P4-C05 (PL-02): app/Services/FinancialPlanning/MarketData/OpportunityQualificationService.php @ 1d1ec8366c9d76efeb864d2f657ffb824662d1c8 qualify/date checks declared HTTPS URL, dates, risk/capital/class/net benefit, supplied evidence and execution flags, returns actionable_for_review only; explicit authorization remains required. app/Services/FinancialPlanning/Arbitrage/DatedArbitrageComparator.php @ 2676a096a30344e743c7eb4ca3c0205fbe2befbb compare/aggregate groups signed integer-cent cash flows by dates and compares NPV/reserve; warns terminal debt/project value outside scope. app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php @ daa97365896d0839c1a207739cfed7e0b87ede09 evaluate/cashflows: earmarked financing, bounded months, integer flows, supplied confirmation booleans, but does not check debt schedule repays principal or terminal assets/liabilities. app/Trading/Domain/Risk/DecisionDisciplineGate.php @ ddb048c960f9f81d190acfa75e33c5ea568e7392 assess/date requires thesis/research, concentration and cooling period; no approval or execution. app/Trading/Application/Backtesting/DailyBarBacktester.php @ f7020069156dcb6626e736e0e2c50a83090bbb58 run checks ordered daily bars and uses prior signal at next open, accepts caller-generated signals and internally supplies verified/fresh flags to RiskGate for simulation; no point-in-time signal lineage. Scope limited to reviewed bodies, no unified opportunity pipeline certification.

| Rule/package | Exact test blob / methods | Scoped assertion evidence |
|---|---|---|
| BR-05 / P2-C02 | tests/Feature/StagedTransferReconciliationTest.php @ 7848a557d988b1be0ad8973580202724a80b4f4d (c2416a5), and @ 21fcfb335ef7215e167a12133f065ce94b54b42c (fa987a5) ::test_reviewed_residual_preserves_source_and_requires_explicit_classification | automatic nonexact denied, caller residual forbidden, explicit reviewed fee, original legs preserved, replay and changed reason rejection, no-store, reversal releases reservations, zero transactions. |
| BR-05 / P2-C02 | same fa987a5 blob ::test_reviewed_exact_choice_resolves_ambiguity_without_automatic_selection; ::test_rejected_pair_cannot_confirm_or_remove_ambiguity_implicitly | automatic ambiguity denied, reason required, explicit selection and replay, competing selection denied; pair refusal creates no reservations and does not manufacture unique automatic candidate, explicit alternative possible, no posting. |
| BR-09, LMF-14 / P4-C01 | tests/Unit/AssetCryptoPriceServiceTest.php @ 71712b52f704319c0d98c22b38b32e75770d9dd9 ::test_get_prices_fetches_and_caches_coingecko_prices; ::test_get_prices_marks_unknown_coin_ids_as_stale_without_caching_the_miss | mocked price/cache and unknown/null/stale assertions PASS at c2416a5, not provider freshness, actual network or valuation authority. |
| PL-02 / P4-C05 | tests/Unit/OpportunityQualificationServiceTest.php @ 23f02c4c3a0c824dc2d6f69fe56b4d7a796111a3 ::test_current_offer_can_be_reviewed_without_a_savings_goal; ::test_incompatible_risk_or_capital_blocks_opportunity; ::test_expired_or_stale_offer_never_triggers_an_action; ::test_unverified_quote_is_not_executable | four PASS at c2416a5, declared inputs only; no external verification or execution authority. |
| PL-02 / P4-C05 | tests/Unit/FinancingInvestmentArbitrageStrategyTest.php @ afbbd33af0f80e8a4b3fa65c1545d51e56d0939a ::test_comparison_accounts_for_amortization_and_cashflows; ::test_reserve_failure_blocks_clean_pass_even_with_positive_npv; ::test_unverified_offer_is_not_reported_as_confirmed_opportunity; ::test_financing_is_not_treated_as_free_cash | four PASS at c2416a5; supplied complete example, reserve, unconfirmed offer and loan cap, not completeness of arbitrary debt schedules. |
| PL-02 / P4-C05 | tests/Unit/DatedArbitrageComparatorTest.php @ c7701a272a5fd16478f9b4ea8487e7dda6ed6a11 ::test_two_alternatives_are_compared_on_identical_dates; ::test_loan_cashflows_include_disbursement_and_all_fees; ::test_mismatch_between_principal_and_staged_disbursement_fails | three PASS at c2416a5; dated comparison and builder subset, not terminal asset/liability valuation or full repayment. |

Thirteen named P4 assertions-bearing methods and three P2 methods observed PASS in specified historical CI; no new execution. Prior detailed chain count not promoted before remaining exact route/schema/assertion obligations. No full parity acceptance.

C68-01 (P2-C02/CON-02): explicit residual, ambiguous exact choice and pair-specific refusal now demonstrated for tested cases. Remaining configurable window, larger differences/manual workflow if approved, reopening/reclassification and historical/current projection semantics, direct SQL mutual exclusion of rejection vs confirmation, concurrency of reviewed commands, foreign/limited-token route matrix. Do not equate fee declaration with verified fee. Keep old exact and new review authority distinct.
C68-02 (P4-C01): acquisition timestamp is not provider effective timestamp; TTL is not evidence freshness. Require provider time, knowledge time, finite positive numeric quote validation, source identity, currency/scale/FX authority, last-good stale semantics, missing/error states and comparable adjusted history. No live provider request performed.
C68-03 (P4-C05/P4-G02): omitted or incomplete loan repayments can pass supplied-flow strategy checks because cashflows validates only month and nonnegative amount; positive incremental NPV with confirmed booleans is not proof of complete repayment. Require outstanding principal/terminal liabilities, investment residual value, dated obligations/fees/taxes, stress chronology and independently sourced eligibility. Dated comparator explicitly warns terminal positions external. Static finding, no new test execution.
C68-04 (P4-C05/P4-G04–06): opportunity qualifier accepts declared evidence_verified, execution_available, risk/net benefit and candidate max_age_days; not authoritative independently verified eligibility or approved freshness policy. Backtester next-open alignment alone does not demonstrate causal signal generation; require immutable point-in-time data lineage, independent risk and approval, order-disabled invariant, stress, bounds and provenance tests. No live execution.

## Cycle 69 — current transfer decision, independent review race and strategy/contribution authority

Evidence pin eab8ce5593a6e8a8278e7fd5bc6c4fa372f5c453. CI 46316918350/job 141515803748: 309 passed/1686 assertions, one notice; current transfer and rejected candidate methods PASS. CI 46316986808/job 141516023507: 309 passed, one failed, 1698 assertions, one notice; reviewed confirmation/rejection race failed in DatabaseMigrations teardown because rollback deliberately refused to discard reviewed decisions. Corrective commit eab8ce5 limits cleanup to synthetic fixture owner's review rows in test finally block, retains production guard. CI [46317173785](https://github.com/Rhaegal222/VaultFlow/actions/runs/46317173785)/job 141516629872: 310 passed, 1699 assertions, one notice, PostgreSQL 17.12, Composer audit no advisories; all three named P2 methods and six named strategy/trading methods observed PASS. Privacy prevention 46317173726 success. No new test execution by QA.

BR-05 / P2-C02 / CON-02: app/Services/Reconciliation/CurrentTransferDecision.php @ 6ecb38b7eaeb937189012dc215efddda6ba9b97f forDecision/documentIds: owner-scoped historical pair/rejection, source-document then owner lock and scope recheck, current canonical projection, exact amount/currency/scale/sign/eligible/distinct account/window check, historical decision kind and reversal, active membership, current reciprocal uniqueness for automatic exact only. Source invalidity/overlap/version/membership/uniqueness exposed as blocker, current status requires_review for unreversed confirmation; rejection/reversal remain historical outcomes with current source validity separate. posting_authority=false. app/Http/Controllers/Api/V1/ReconciliationController.php @ b3a11a3601a489035faa265cfb9c43375bb7cc04 transferState; routes/api/v1/documents.php @ e11efbed2b9df1646d40cc008d48d83eb515256a GET /api/v1/documents/reconciliation/transfers/{id}, inherited auth:sanctum/two-factor/private/throttle. Existing pair/rejection/reservation migrations C66-C68; no new storage authority. Later reopening versions not covered by this evidence.

P4-C03 (BR-13/BR-19; historical features/strategy/domain/logic.ts and strategyImport.ts): app/Services/FinancialPlanning/Strategies/StrategyRegistry.php @ 7982f65b08ce7dcb6685ab6b295dd6b0e4b314e1 constructor/evaluate/keys registers unique keys and dispatches normalized array; app/Services/FinancialPlanning/Strategies/FinancialStrategy.php @ e4da5532fecdea9b365f989eace51be9c4f18f59 key/evaluate. Existing FinancingInvestmentArbitrageStrategy C68 is numerical evaluator. No direct ordered persisted workflow, versioned strategy definition import/export, owned reference remapping, fresh IDs, completion events or inert import authority identified in scoped current tree. Registry dispatch is supporting evidence only; retain existing BR-13/BR-19 PARTIAL, BR-19 no direct candidate. P4-C03 must own gap, dependent on P3-C12/G-02/CON-14; no proposed new product decision.
P4-C04 (LMF-15; historical pacStats/nextPac/next15/triggerState/effDD): app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php @ f487270abbc902e73c4eb52b496c4328f361a36c screen validates as-of and max age, mortgage binding/eligibility/purpose flags; not contribution scheduling. app/Trading/Domain/Strategies/MovingAverageTrendStrategy.php @ 6dcde2fe9990e09f0cc3a70dbae4d73d6375aa4c generate uses windows over positive integer closes; not PAC/drawdown authority. app/Trading/Domain/Risk/RiskGate.php @ 2a149f5acf6f9f6024388268a86da9d321b5b159 assess blocks live, unverified/stale, reserve/exposure violations; supporting risk boundary only. No dedicated persistent contribution plan, due/overdue/actual allocation ledger or extra contribution lifecycle identified by scoped inventory; retain LMF-15 PARTIAL and candidate-only until direct evidence. Owner P4-C04, dependencies P4-C01/P3-C06/P3-C12. No live execution.

| Rule/package | Exact test blob / methods | Scoped assertion evidence |
|---|---|---|
| BR-05 / P2-C02 | tests/Feature/StagedTransferReconciliationTest.php @ 938c8e304f6b25a9da73bf96ceca479681b2d573 ::test_current_transfer_decision_distinguishes_stale_ambiguous_and_reversed_history; ::test_current_rejected_candidate_has_no_active_reservation | current exact reconciled, later competitor uniqueness changed, invalidated competitor restores uniqueness, own source invalidated requires review, reversal retains historical kind, foreign 404, no-store, no ledger posting; rejected candidate no reservation or encrypted reason response. Both PASS at eab8ce5. |
| BR-05 / P2-C02 | tests/Feature/ReconciliationConcurrencyTest.php @ c38cfb0eb13b039fd251a40aca53c3cda91b83eb ::test_reviewed_confirmation_and_rejection_are_mutually_exclusive_across_processes; tests/Support/concurrent_reconciliation.php @ 00b4eebfff5ce1cac72a6aee0c48ed46e3e72e93 | guarded independent processes, same eligible candidate explicit confirmation vs rejection, exactly one persisted outcome, reservations only for confirmation, zero transactions. Corrected teardown PASS. Does not prove arbitrary SQL writer exclusivity or every race. |
| BR-13 / P4-C03 | tests/Unit/FinancingInvestmentArbitrageStrategyTest.php @ afbbd33af0f80e8a4b3fa65c1545d51e56d0939a ::test_strategy_registry_supports_future_strategies; ::test_unknown_strategy_is_rejected | registry dispatch/key and unknown-key rejection PASS; no workflow progress/persistence/import assertions. |
| PL-02 / P4-C05 (supporting P4-C04 only) | tests/Unit/TradingFoundationTest.php @ 804db5d5daf6cb22acdb791da7aa2bed18da2c1e ::test_live_orders_are_rejected_even_under_limits; ::test_reserve_floor_rejects_order; ::test_trend_signal_uses_only_closes_so_far; ::test_backtest_fills_at_next_bar_open | four PASS: LIVE blocked, reserve floor, specific close series, next-open execution. Not contribution lifecycle or all point-in-time signal proof. |

Nine named methods observed PASS in corrected CI. Historical and current transfer semantics remain distinct; no parity promotion.

C69-01 (P2-C02/CON-02): C68-01 current projection and cooperative confirm/reject race obligations narrowed by named PASS. Remaining reviewed exact/residual invalidation, rejected/reversed stale state, policy version change, limited-token route, global overlap, reopened decisions, direct SQL mutual exclusion, historical as-of and configurable window. Current read locks up to 10000 source documents; require contention and scope-bound evaluation. No new defect reproduced.
C69-02 (P2.19): rollback guard caused verified test failure; scoped synthetic fixture cleanup corrected it in CI. Do not waive guarded rollback or delete production histories. Newer pair-exclusivity/reopening migration at c9ca4eef58b6e0460559ded2d5263a6fef0faf91 indexed only, not accepted from earlier green CI.
C69-03 (P4-C03/CON-14): strategy evaluator registry is not workflow state authority. Require bounded versioned schema, inert import, owned ID remap, no imported completion/approval, ordered step definitions, period rollover, replay/optimistic version, independent risk/approval digest/expiry and no execution. Gap explicitly assigned to existing package.
C69-04 (P4-C04): no direct contribution plan/schedule or extra policy authority identified in reviewed current tree. Require explicit dated schedule/timezone/overdue, actual allocations distinct from proposals, reliable drawdown evidence and scale, cap/frequency/reserve, concurrency/idempotency and no automatic orders. RiskGate and generic monitor cannot substitute for contribution lifecycle. Existing package assignment; no owner policy invented.

## Cycle 70 — consolidated baseline obligations and accounting authority

[C70_BASELINE_OBLIGATION_REGISTER.md](C70_BASELINE_OBLIGATION_REGISTER.md), commit 9e608fdf2c61de262f4f8b282881cd7d205cabba: 65 unique known rules, nine P1 and 56 P2–P5 uniquely assigned to 38 packages; DAG validated acyclic, all 325 planned scenario groups present, 13 ABSENT/DIVERGENT/DEFECTIVE rules have explicit owners and acceptance gates. Acceptance evidence correction fbade98dbe8b6b5d442e316cc8c9e4220f2c9575: BR-09/BR-12/LMF-14/LMF-16 upgraded from candidate-only to partial reviewed assertions based on exact prior C67/C68 evidence, not parity promotion. Current classes 38 ASSERTIONS_REVIEWED_PARTIAL, 5 CANDIDATE_ONLY, 22 NO_DIRECT_CANDIDATE; 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE. Historical counts remain chronology. CI 46317302762/job 141517026941 at c9ca4eef58b6e0460559ded2d5263a6fef0faf91: 311 passed/1720 assertions/one notice, PostgreSQL 17.12, Composer audit no advisories; privacy check 46317302814 success. New reopening and five named authorization/debt estimation methods observed PASS. C70 report contains exact source/method/schema/route/test pins and scoped assertions; no newly executed tests.
C70-01 / BR-05 / P2-C02 / CON-02: explicit one-time rejection reopening, pair exclusivity, retained history, no automatic promotion confirmed in code and named PASS. Identity-only update protection does not certify decision metadata immutability or direct privileged deletion; production backfill, concurrent reopening, second rejection cycle and token/owner matrix remain.
C70-02 / BR-01, BR-02 / P3-C01/C02 / G-01 / CON-03/21: current legacy transaction and asset CRUD do not constitute unified ledger/period authority. Exact request/DTO/policy/repository/migration/route evidence and scoped negative authorization tests in C70 register; atomic posting/reversal/balance, exact shape/precision, owner constraints, bounded batch, revision/replay and immutable closure remain. FinancialPostingPort is contract only; no production no-op.
C70-03 / BR-10, LMF-12 / P3-C08: DebtCarryCoverageService estimation tests PASS, not persistent debt/receivable authority; exact accrued/realized and repayment/terminal principal evidence remains. No new reproduced defect or policy approval.

## Cycle 71 — direct acceptance gap triage and versioned transfer window

[C71_ACCEPTANCE_GAP_TRIAGE.md](C71_ACCEPTANCE_GAP_TRIAGE.md), commit b4537e3822f57e5d63fecc3531826b9d5a9c609e: all 22 former NO_DIRECT_CANDIDATE rules triaged, 3 direct partial evidence (BR-16/LMF-09/LMF-18), 8 implementation gaps (existing ABSENT), 10 supporting-only, 1 static defect (existing MOB-11 DEFECTIVE). Acceptance matrix e2177cb106f12d5cb6d759ad2e672e781813a1ea now 41 ASSERTIONS_REVIEWED_PARTIAL / 5 CANDIDATE_ONLY / 19 NO_DIRECT_CANDIDATE; 325 scenario groups unchanged; no parity promotion. CI [46318128784](https://github.com/Rhaegal222/VaultFlow/actions/runs/46318128784)/job 141519714820 at c219cc26361a393177c8ec59316e3385f9f28c4c: 317 passed/1797 assertions/one notice, PostgreSQL 17.12, Composer audit no advisories; privacy check 46318128775 success. Five named P2 and seven direct acceptance subset methods independently reviewed and observed PASS. C71 report records exact blob/method/route/schema links and assertion limits; no newly executed tests.
C71-01 / BR-05 / P2-C02 / CON-02: configurable three-day default and versioned owner policy, legacy alignment, unresolved transfer simulation exclusion, full-token/foreign manual review and residual invalidation observed PASS. No package acceptance: source scope, mutable metadata, historical as-of, reclassification, concurrent policy changes and legacy mutation/replay remain. C71-02 / BR-16, LMF-09 / P3-C10: competence/due/expected/confirmed/allocated distinctions and unknown coverage subset verified; persistent calendar/schedule and actual coverage separate. C71-03 / LMF-18 / P5-C08: limited-token export denial verified, immutable shared snapshot/redaction/format parity open. C71-04 / MOB-11 / P5-C06/G-04/P0.06: static amount/category push content and raw provider response log retained as known defect, synthetic allowlist/provider fake tests required; no live call. C71-05 / DOC-06 / P3-C04/P5-C09: consent denial not classification precedence; direct SmartCapture persistence cannot be canonical posting. No new product policy.

## Cycle 72 — final candidate disposition and acceptance baseline handoff

[C72_ACCEPTANCE_BASELINE_HANDOFF.md](C72_ACCEPTANCE_BASELINE_HANDOFF.md), commit 4f5db51bb8b7dbef57fd4c14a924c2a343b98e47: all five former CANDIDATE_ONLY rules reviewed; LMF-15/PL-01/PL-03 scoped partial evidence, BR-15/MOB-04 supporting-only and no direct candidate. Acceptance matrix 9bb09315dc5581e0379ce76988807cdf76077133 now 44 ASSERTIONS_REVIEWED_PARTIAL / 0 CANDIDATE_ONLY / 21 NO_DIRECT_CANDIDATE; 65 unique IDs, 325 planned scenario groups, 38 acyclic packages, no missing owner or gap disposition. All 27 C70 candidate/no-direct entries handled by C71/C72. Parity 52 PARTIAL/8 ABSENT/3 DIVERGENT/2 DEFECTIVE unchanged. CI [46318754772](https://github.com/Rhaegal222/VaultFlow/actions/runs/46318754772)/job 141521692607 at 073397ceb19276510e14c9e8ff4e4d9717ed7547: 321 passed/1821 assertions/one notice, PostgreSQL 17.12, Composer audit no advisories; privacy check 46318754778 success. Exact named evidence and assertion limits in C72 report; no newly executed tests.
C72-01 / BR-15, PL-03 / P5-C12/G-03: flat tax/cost estimate and fiscal document extraction do not certify progressive calculation, statutory version/eligibility or annual aggregation; latest-year reference fallback and float rate remain. C72-02 / LMF-15 / P4-C04: monthly PAC aggregate/reserve/currency assertions pass; dated contribution lifecycle and extra eligibility remain. C72-03 / MOB-04 / P5-C01/G-04: AuthTest has no recovery methods; broker status response differs, reset callback no explicit token revocation, no explicit route-specific throttle shown; effective policy/listeners and negative assertions required, no exploit or actual account request. C72-04 / PL-01 / P5-C13: auth/channel isolation and unsafe route absence verified subset only; integration remains. C72-05 / BR-04/05/01 / P2-C01/C02/P3-C01: four legacy repository/service mutation, atomic batch, foreign account, keyed replay tests PASS; no unkeyed idempotency, immutable response snapshot, canonical posting, actual concurrent keyed replay or direct DB protection proof at evidence pin. New concurrent API/DB safeguards not certified. No new policy or implementation acceptance.

## Cycle 73 — conflict and divergence disposition, legacy integrity review

[C73_CONFLICT_DIVERGENCE_HANDOFF.md](C73_CONFLICT_DIVERGENCE_HANDOFF.md), commit 202caded4cb7409885b755e4ec20e0230afb9d7d: 22 unique conflicts consolidated (7 APPROVED, 3 DERIVED, 6 TECHNICAL, 5 OWNER_INPUT, 1 EVIDENCE); CON-08 prior explicit approval supersedes historical OWNER_INPUT. All 13 nonpartial rule dispositions assigned; historical sanitized audit locators only. All 349 conditional gates preserved, 1726 original residual IDs unchanged. CI 46319309273/job 141523468486 at f89a61e04ada119f3e77de25f4f516f68e4723e9: 331 passed/1931 assertions/one notice, PostgreSQL 17.12, Composer audit no advisories; privacy 46319309284 success. Ten named tests reviewed and observed PASS. Prior early 403 no-store failure corrected. C73-01 keyed concurrent replay and private API subset verified; unkeyed idempotency, immutable response and financial dedup open. C73-02 linked legacy UPDATE/DELETE and asset cascade protections verified; initial INSERT/first link and noncooperative races remain. C73-03 encrypted review receipt, no unlink or posting; quarantine consumer impact remains. C73-04 five remaining owner inputs CON-05/12/13/16/19. No functional promotion.

Owner clarification recorded in [C73_COLD_START_REACQUISITION_ACCEPTANCE.md](C73_COLD_START_REACQUISITION_ACCEPTANCE.md), commit f4326939658d882a5213b4cb98001213f3c2ca3f: final platform must start independently of development uploads and demonstrate historical reacquisition from newly supplied past-period evidence. Clean isolated PostgreSQL 17, generic reference seeds only, synthetic historical files, overlap/replay/correction, coverage and exact reconstruction once P3 exists; P1/P2/P3/P6 responsible, P5 restore/export as applicable. Release acceptance overlay, not executed test or permission to delete current data or history. Git privacy remediation, historical source parity, normal runtime retention decisions and all security gates remain. No new rule ID or scenario-group count change.

## Cycle 74 — quarantine lifecycle and consumer handoff

[C74_QUARANTINE_CONSUMER_HANDOFF.md](C74_QUARANTINE_CONSUMER_HANDOFF.md), commit 04fdfbb4583c9690b7e957c596ca0b9711f7c9aa. CI 46319871228/job 141525249853 at ce8c2da51f4324b6c54bff05d5a37850a218dd9f: 337 passed/1992 assertions/one notice; five named quarantine/SQL guard/preview methods observed PASS; privacy 46319871246 success. No new test execution. C74-01 nonposting hold and incomplete preview subsets verified; no P2-C02 full acceptance. C74-02 [#6](https://github.com/Rhaegal222/VaultFlow/issues/6) P3-C01/C04/C09/C11 and C02/C10 cold-start consumer obligation, linked PR #5. P3 progress confirms shared source ce8c2da merged; acceptance not presumed. C74-03 [#8](https://github.com/Rhaegal222/VaultFlow/issues/8) P5-C08 canonical export adaptation, depends #6. Both REPORTED. Exact pins and residuals in C74 report. Inventory 1e48146e9031dbfd92205af64e8dcf2cc990c11a: 411 paths, 248 BODY_REVIEWED/158 SYMBOL_INDEXED/5 TREE_INDEXED, at ce8c2da; no claim of later HEAD certification. Baseline 3/10; .06 formal PARTIAL pending explicit owner acceptance, remaining historical applicability, semantic and policy gates unchanged. No source edit, deletion, deployment or parity promotion. Next: issue intake, targeted sanitized source applicability and P3 branch independent verification.

### C75 — independent P3 documentary verification and issue intake

- Evidence and limits: [C75_ACCOUNTING_VERIFICATION_ISSUE_REVIEW.md](C75_ACCOUNTING_VERIFICATION_ISSUE_REVIEW.md), commit `7872e54f4097370ef841399a53c1d109c0a2a9be`.
- P3 branch `7b687ceb3b453bcd61fbb5915f8ef465dc15de11`, CI [46320609879](https://github.com/Rhaegal222/VaultFlow/actions/runs/46320609879): 381 passed, 2276 assertions, 1 notice. Four named documentary month-verification tests independently inspected and observed PASS. Single complete reviewed statement, explicit opening/posting, exact source mapping and immutable historical attestation verified; no complete multi-period cold start, current validity, canonical cash-flow or savings acceptance. PR privacy parent mismatch remains fail-closed integration gate, not evidence of exposure. P3 branch is separate from shared inventory.
- Shared correction pin `0646b5848a16180656d8e1f89930401a6a72eaa5`, CI [46320650061](https://github.com/Rhaegal222/VaultFlow/actions/runs/46320650061): 340 passed, 2059 assertions, 1 notice. Pagination integer regression corrected; two list/state tests and one dossier payload test PASS. C74 legacy flag-only cash-flow finding superseded for interim dossier path; candidate subtotals are not complete external flows, savings unknown, legacy asset totals remain indicative. No renderer or frontend acceptance.
- Issues [#6](https://github.com/Rhaegal222/VaultFlow/issues/6), [#8](https://github.com/Rhaegal222/VaultFlow/issues/8), [#9](https://github.com/Rhaegal222/VaultFlow/issues/9) updated with scoped QA and exact evidence, remain OPEN. P3 acknowledged #6/#7 and #8 producer dependency; P2 acknowledged #6 producer dependency and independently created #9. No P5/frontend acknowledgment observed. #7 adoption remains open. No duplicate issue required.
- Inventory shared snapshot `053e65a8ca060ff4d16f044e912e1c196e1ee519`: 415 paths (244 body-reviewed, 158 symbol-indexed, 13 tree-indexed), inventory commit `a333e738d53ecaa15094ea1e5f5b182336a73fb7`. Four added and ten changed; six exact scoped bodies refreshed, changed blobs do not inherit old reviews. New overlap/lineage versions indexed only. 349 unique conditional gate IDs preserved, no individual applicability clearance; 1726 residual IDs preserved. No new test execution by QA, code edits, deployment, private data, policy change, or parity promotion. Baseline 3/10; .06 formal PARTIAL pending explicit owner acceptance; continuous active. Next C76: P2 lineage/overlap verification, P3 issue evidence, targeted sanitized residual applicability.

### C76 — authenticated lineage and independent P3 cash-flow observation

- [C76_LINEAGE_CASH_FLOW_QA.md](C76_LINEAGE_CASH_FLOW_QA.md), commit `8affca80e0517eef98094b4eedceba9c5d03afd9`: exact source/test blobs, named assertion scope, protocol intake, residual routing and integration gates.
- Shared tested pin `ddce5481c3768d04ddc215525e6891dcf337ce8e`, CI [46321278670](https://github.com/Rhaegal222/VaultFlow/actions/runs/46321278670)/job 141529731501: 344 passed/2092 assertions/one notice. C76-01 four named lineage tests PASS: equal-value substituted index, invalid encrypted review, multi-batch alias roots/transitive invalidation, cyclic dependency refusal. Current projection only; supersession, historical as-of and complete consumer acceptance open.
- P3 tested pin `2c715a7025616ecd4458f14f3d1ff08372dde208`, CI [46321384908](https://github.com/Rhaegal222/VaultFlow/actions/runs/46321384908)/job 141530051462: 392 passed/2404 assertions/one notice. C76-02 six named cash-flow tests PASS; exact decimal strings, current both-leg alias revalidation, separate legacy evidence, corrections and unresolved postings, unknown complete totals and savings. No stable API or complete financial coverage. Both CI PostgreSQL 17.12, Composer no advisories; shared and P3 push privacy pass, P3 PR 46321389850 fail-closed parent mismatch remains integration gate.
- C76-03 P3 tested lineage blob `4755c3a1890b00274cd5746677494964cb32c691` predates shared DAG `27f85c63644adaba71379be2f47d7f1cdbdfb211`; joint compatibility and cold-start multi-period oracle unverified. [#6](https://github.com/Rhaegal222/VaultFlow/issues/6#issuecomment-7264247275), [#8](https://github.com/Rhaegal222/VaultFlow/issues/8#issuecomment-7264247736), [#9](https://github.com/Rhaegal222/VaultFlow/issues/9#issuecomment-7264248197) updated, all OPEN. #7 acknowledgments P0.11/P2/P3/Master Hub; no P5/frontend acknowledgment. No duplicate issue or package closure.
- Shared inventory `891395b08f127fa0103af2541a669c98bc054461`, snapshot `7eae417679d6ff72905bf2c7a728efea65d90290`: 417 paths (244 body-reviewed, 158 symbol-indexed, 15 tree-indexed), two added/five changed, two exact matching scoped reviews refreshed. New statement revision/supersession delta indexed only; separate P3 files excluded from shared counts. 349 unique conditional gate IDs retained; targeted routing groups counted, existing sanitized client matcher finding linked to #9, no individual applicability clearance or raw historical source read. Original 1726 IDs retained. Shared classification unchanged: 65 rules/38 packages/325 scenario groups, 44 partial reviewed/0 candidate/21 no direct. BASELINE 3/10; .06 formal PARTIAL pending explicit owner acceptance, CONTINUOUS active. No application edits, new test execution, personal data, deletion, deployment or new product decisions. Next C77: revision/supersession and exact integrated P2/P3 review, targeted residual consumer checks and baseline current links.


## C89 — current state overlay (historical headings retained)

At shared pin 74d05aea2f1e8b0b45018f979181837ea7f43657, all 65 rule IDs and owners agree across ledger, acceptance matrix, functional matrix, catalog and traceability. The three historical headings below are explicitly superseded for **current** state only; no new state promotion in C89.

| Rule | Historical heading | Current canonical state |
|---|---|---|
| BR-05 | DIVERGENT | PARTIAL |
| DOC-09 | ABSENT | PARTIAL |
| LMF-04 | ABSENT | PARTIAL |

All remaining 62 historical state headings match current state. See [C89_PARITY_RECONCILIATION.md](C89_PARITY_RECONCILIATION.md), commit 49b71a41a66d21a961308e14e3a6145ffa32e3d3; original historical evidence and residual conditions remain. No implementation or release acceptance.
