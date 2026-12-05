# Backend implementation inventory

Pinned commit: 0cf28f2ee758bbcb00a1b2d49fbd657b753db9da. Scope: app, routes, config, migrations, tests. Untruncated tree. TREE_INDEXED = exact path/blob only; SYMBOL_INDEXED = declarations or literal route fragments extracted from matching blob; BODY_REVIEWED requires explicit semantic evidence. No test execution. No private repository access.

| Path (relative to vaultflow_backend) | Blob SHA | State | Symbols / evidence |
|---|---|---|---|
| app/Console/Commands/FetchFinancialInsights.php | 22fd3d16cc5b1b6619945ecf6d58ecbf8faaf0fa | SYMBOL_INDEXED | FetchFinancialInsights; handle |
| app/Console/Commands/RecoverExpiredDocuments.php | 5947a9e13ae7bf47b02e7cbd6a9e42cda377f22e | SYMBOL_INDEXED | RecoverExpiredDocuments; handle |
| app/Console/Commands/RecoverStatementRuns.php | 80d588fa84ddb36d83d06219b8a7af682887387e | BODY_REVIEWED | handle; bounded recovery counters and dispatch failure exit code (C66) |
| app/Console/Commands/RefreshCryptoPrices.php | e5f663647e3253badc05087510bfd0f537486b5b | BODY_REVIEWED | handle; cache warm, success even missing prices (C53 scoped evidence) |
| app/Console/Commands/SendInsightsDigest.php | e0abcccb0cc6a5d8e4601b874945e9fce2fd7060 | SYMBOL_INDEXED | SendInsightsDigest; handle |
| app/Contracts/AIProviderInterface.php | f535bc571ac222c58cc0974bc52c2ee4dbef4f7b | SYMBOL_INDEXED | AIProviderInterface; chat; isAvailable |
| app/Contracts/Asset/AssetInterface.php | 2771253e6a7c8de0842dd4e4e2bd306a0a9c75e1 | SYMBOL_INDEXED | AssetInterface; getAll; create; update; delete; findCryptoAssetsForUser; findAllCryptoAssets |
| app/Contracts/Documents/DocumentParser.php | 5b3c0e4d1a29155379df16178e3ae2686ecc11f6 | SYMBOL_INDEXED | DocumentParser; id; version; type; supports; parse |
| app/Contracts/Documents/OcrProvider.php | a1fed3e48b5d87fc6b17415f8aa67b5086215b15 | SYMBOL_INDEXED | OcrProvider; id; isLocal; recognize |
| app/Contracts/Documents/PdfExtractor.php | ead099dedf32ba29288fba92aca5c042b5607974 | SYMBOL_INDEXED | PdfExtractor; extract |
| app/Contracts/Documents/StatementParser.php | f87ab75bf11a88cb61a40f5084004b2dee8926ee | SYMBOL_INDEXED | StatementParser; parseStatement |
| app/Contracts/Goal/FinancialGoalInterface.php | f0df797214c6cd88fdd8a42d63e25de53a029c9c | SYMBOL_INDEXED | FinancialGoalInterface; getAll; create; update; delete |
| app/Contracts/Goal/GoalScenarioInterface.php | a05c6afd5cdc730c0f7001685bf8b62f0ce4639b | SYMBOL_INDEXED | GoalScenarioInterface; create; update; delete |
| app/Contracts/Insight/InsightInterface.php | 0e2fcd8b342ef85af2f73e9821d7082a854e8d22 | SYMBOL_INDEXED | InsightInterface; list; existsByUrlHash; create; recentlyCreatedSince; chunkDigestRecipients |
| app/Contracts/NotificationProviderInterface.php | df4f2621ccecb04e898bbc8d357fef5b36e98b62 | BODY_REVIEWED | sendPush interface accepts arbitrary content (C71) |
| app/Contracts/Payslip/PayslipInterface.php | 1ffafa3dcd48331bc6d285651ac9f1f5bf30d27a | SYMBOL_INDEXED | PayslipInterface; getAllForUser; create; getSettingsForUser; upsertSettingsForUser |
| app/Contracts/Reconciliation/FinancialPostingPort.php | bb5dc984b54ad0de6179597bfc1e11c19b25448a | BODY_REVIEWED | post interface; implementation P3, no production no-op (C70) |
| app/Contracts/ReferenceData/ReferenceDataInterface.php | bf61127c21b5d9ffe76bc26640bf442858758cf4 | BODY_REVIEWED | findBrackets/latestYear; exact query contract, not versioned fiscal registry (C50 scoped static body evidence, not full acceptance) |
| app/Contracts/Transaction/TransactionInterface.php | 6d47f3f533b58308789a5b651ec01c089f59c0a5 | TREE_INDEXED | C72 concurrent delta; semantic/runtime review pending |
| app/Data/AI/SmartCaptureInputData.php | fa1a20d4c7107709e554bae2807cabef3257836b | SYMBOL_INDEXED | SmartCaptureInputData; __construct |
| app/Data/AI/SmartCaptureResultData.php | dff6405f05d824422e06d0a6106263c73865dc50 | SYMBOL_INDEXED | SmartCaptureResultData; __construct; fromAIResponse |
| app/Data/AppControl/CheckAppVersionData.php | 7db1b5051980ffa64f16906a7b050e513570bfda | SYMBOL_INDEXED | CheckAppVersionData; __construct |
| app/Data/AppControl/UpdateAppVersionData.php | d6145da77f9d8c58327fdb69470f8389c46714a9 | SYMBOL_INDEXED | UpdateAppVersionData; __construct |
| app/Data/Assets/AssetData.php | d8fc41f383e578e1c856d66ef3063059699ba15f | BODY_REVIEWED | constructor; float balance (C70) |
| app/Data/Auth/LoginData.php | 8b70eea1f4bb2569bc975c1d587cf35599d16e5a | SYMBOL_INDEXED | LoginData; __construct |
| app/Data/Auth/LoginResponseData.php | 86e5eb0de7571c8820939ca34ee230d4b98540bf | SYMBOL_INDEXED | LoginResponseData; __construct; twoFactorRequired; success |
| app/Data/Auth/TwoFactorData.php | 10e52deba22d12a1897a4921094a1d56d0c8dcd1 | SYMBOL_INDEXED | TwoFactorData; __construct |
| app/Data/CarExpenseData.php | 2e1837d51944fefac75db0fe02206ae549d1ab7d | SYMBOL_INDEXED | CarExpenseData; __construct |
| app/Data/Documents/DocumentClassification.php | 30ba92f5c192ae06aecd1bb7bd447bcada94fa02 | SYMBOL_INDEXED | DocumentClassification; __construct |
| app/Data/Documents/DocumentParseResult.php | 418aa55c4cfa24d5de301979795892ea5e491976 | SYMBOL_INDEXED | DocumentParseResult; __construct |
| app/Data/Documents/NormalizedStatement.php | cfeef86bd0cc837fee76c382c56cdf74b95da83b | BODY_REVIEWED | constructor; nullable bounds and totals, movement list, no explicit scale (C50 scoped static body evidence, not full acceptance) |
| app/Data/Documents/OcrPage.php | 76b074ef50c64df1bfabc1800570a9ef722fd45c | SYMBOL_INDEXED | OcrPage; __construct |
| app/Data/Documents/PdfExtraction.php | 4ba0f8a96e8a8de3fff8129071e6a1d42c11ae88 | SYMBOL_INDEXED | PdfExtraction; __construct; text; pagesWithoutText |
| app/Data/Documents/StatementMovement.php | 4332a4583f65b60115c58d98fdbe8526d8656755 | BODY_REVIEWED | constructor; booking/value dates, currency, source row data (C50 scoped static body evidence, not full acceptance) |
| app/Data/Documents/StatementValidation.php | 7b062ff7bc9679bc087b89c169e35da29d3b641a | SYMBOL_INDEXED | StatementValidation; __construct; balances |
| app/Data/Goals/FinancialGoalData.php | 9cc711c906befde561cbb03b17c9978f54c6738c | SYMBOL_INDEXED | FinancialGoalData; __construct |
| app/Data/Goals/GoalScenarioData.php | 2daa176a441fa06f3fcb4abbda6a7e7782d9933e | SYMBOL_INDEXED | GoalScenarioData; __construct |
| app/Data/Payslips/PayslipData.php | 816f6a8a14418f70787e42d2b2e886fd05af59f8 | SYMBOL_INDEXED | PayslipData; __construct |
| app/Data/Payslips/PayslipSettingsData.php | 49fe7fdaf17eaf8000c2470b808e933c9a45fb5c | SYMBOL_INDEXED | PayslipSettingsData; __construct |
| app/Data/Reconciliation/DateRange.php | bb60c7bb13d36116df60f838eb2f8cd9c46a635d | BODY_REVIEWED | date and range validation, no upper duration bound C74 |
| app/Data/Reconciliation/EvidenceReference.php | 90a54b6d3d32dd83a9fe1541c74bfb32c664983d | BODY_REVIEWED | EvidenceReference::__construct/availableAt/verifiedAtCutoff; effective/known/verified cutoffs (cycles 47–49, scoped evidence; not full contract acceptance) |
| app/Data/Reconciliation/ExpectedSalaryObligation.php | 8e8ff1256a5f72e6506f378d81ef81926512a2fd | BODY_REVIEWED | ExpectedSalaryObligation::__construct; nullable expected net and due date, evidence-owner validation (cycles 47–49, scoped evidence; not full contract acceptance) |
| app/Data/Reconciliation/MinorAmount.php | 231fb19e39785b59bdcb2093faff3b9f250bdf4f | BODY_REVIEWED | MinorAmount::__construct/compatibleWith; integer amount, currency and scale (cycles 47–49, scoped evidence; not full contract acceptance) |
| app/Data/Reconciliation/PostingReceipt.php | 43082e823cb035be9305247cda2e5a06bcd38bd4 | BODY_REVIEWED | constructor; posting identity/replay only (C70) |
| app/Data/Reconciliation/PostingRequest.php | 06ef51c40e7e8cf4d8cb1bfa3a9811fb8d0cd5e0 | BODY_REVIEWED | constructor; owner/revision/operation/digest reference (C70) |
| app/Data/Reconciliation/SalaryReceiptCandidate.php | 46a8337ea281a52dde97e4263f5fac762b08fe66 | BODY_REVIEWED | C58 bounded positive receipt and eligible IDs; explicit linkage candidate |
| app/Data/Reconciliation/SalaryReconciliationInput.php | 492ffaeffa537930bf288a805054c6bd0e888cbd | BODY_REVIEWED | C58 prequalified snapshot; caller coverage and payroll target not authority |
| app/Data/Reconciliation/StatementImportReceipt.php | 310fcdfd777fc634a739368b62c474f5ca280ce9 | BODY_REVIEWED | staging receipt, not posting receipt (C53 scoped evidence) |
| app/Data/Reconciliation/TransferLeg.php | 87c44e1509e5f8724edf0cad55372e6ae94df4e7 | BODY_REVIEWED | owner/account/leg/date/exact signed bounded minor amount, eligibility (C54 scoped body/assertion evidence) |
| app/Data/Reconciliation/TransferMatchDecision.php | 9c7e38f1f252758118688028c176ae4a25afa36c | BODY_REVIEWED | status, representative candidate IDs, matched leg, residual (C54 scoped body/assertion evidence) |
| app/Data/Transactions/TransactionData.php | 63fd3a3163998f81e14d84615cc9784b0c920e32 | BODY_REVIEWED | constructor; float amount and nullable currency (C70) |
| app/Enums/DocumentStatus.php | 1deffdb79f99d8dda0a515bba9bddb8911313c80 | SYMBOL_INDEXED | DocumentStatus; Received; Pending; Processing; Extracted; RequiresReview; Validated; Rejected; Failed; permits |
| app/Enums/FinancialDocumentType.php | bbe45988943972bfa56cde690c1a3f9616cd3cd4 | SYMBOL_INDEXED | FinancialDocumentType; Payslip; BankStatement; BrokerStatement; EmploymentContract; TaxCertificate; TaxDocument; LoanDocument; MedicalCertificate; Unknown |
| app/Enums/ReconciliationStatus.php | 1bc85aa57d44aaa1a8ee10ee6c2c7a5cb55d75f4 | BODY_REVIEWED | ReconciliationStatus; reconciliation lifecycle enum, not due/coverage axes (cycles 47–49, scoped evidence; not full contract acceptance) |
| app/Events/NewNotificationEvent.php | 168244de9d150d0df7bb503bb176a167ea6e24c3 | BODY_REVIEWED | broadcastOn/broadcastAs; private user channel, arbitrary title/body (C71) |
| app/Events/TransactionCreatedEvent.php | e22cc61b0347be3c24e5fe861d0c1b7078762477 | SYMBOL_INDEXED | TransactionCreatedEvent; __construct; broadcastOn; broadcastAs; broadcastWith |
| app/Exceptions/InsufficientBudgetException.php | d9166d9e41b3b802c30658551a4b35df136f30f3 | SYMBOL_INDEXED | InsufficientBudgetException; __construct |
| app/Http/Controllers/Api/V1/AssetController.php | 256bdd31271809ea7eef4e4042186d3994231eb1 | SYMBOL_INDEXED | AssetController; __construct; index; store; show; update; cryptoHoldings; searchCryptoCoins; destroy |
| app/Http/Controllers/Api/V1/AuthController.php | 0a3af3896722917176665bdc964857ba6c72df18 | BODY_REVIEWED | me/logout/forgotPassword/resetPassword reviewed C71 |
| app/Http/Controllers/Api/V1/CarExpenseController.php | 0b67eef114332ce4cee24f1c41598e6b16e22d2b | SYMBOL_INDEXED | CarExpenseController; store |
| app/Http/Controllers/Api/V1/DocumentController.php | 4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | BODY_REVIEWED | owned/metadata/index/show/extraction/history/reviewDetail/review/importPayslip; scoped reads and bounds (C51 scoped static/assertion review, not complete acceptance) |
| app/Http/Controllers/Api/V1/ExportController.php | dd0ccb1af456a924ab5dd45563fed7c7847cd5bd | BODY_REVIEWED | dossier; private no-store, bounded months (C71) |
| app/Http/Controllers/Api/V1/FinancialGoalController.php | 522e465f0c9f1b62c021c2bfb5d276e5ec256c21 | BODY_REVIEWED | projection/suggestedStartingBalance; owner check, unchecked upper horizon (C67) |
| app/Http/Controllers/Api/V1/FinancialInsightController.php | 1b0961f797e8e1e20cdda0f7210ccd3b35b333e0 | BODY_REVIEWED | index public insights feed, not alert lifecycle (C71) |
| app/Http/Controllers/Api/V1/GoalScenarioController.php | ff7fd2d5e49a25f51eaeee39e320451939799ae2 | BODY_REVIEWED | store/update/destroy owner and goal membership checks (C67) |
| app/Http/Controllers/Api/V1/LegacyCashFlowPreviewController.php | 9b00c51120f00d5a811ab18ff9bef73fd40edf28 | BODY_REVIEWED | invoke date validation, owner delegation C74 |
| app/Http/Controllers/Api/V1/LegacyTransferReviewController.php | 8705241b27ff4dc72a4a7583e9adc6a044689a0b | BODY_REVIEWED | quarantine command validation and response C74 |
| app/Http/Controllers/Api/V1/ObservationReconciliationController.php | 1022e2fd47311048f6fc243b5a48f10c924d8f9d | BODY_REVIEWED | record/policy/select/pin/acknowledge/recordFx/preview; declared only, decimal string, explicit cutoff (C65) |
| app/Http/Controllers/Api/V1/PayslipController.php | 2dda105793be9f439fb400527213ac1cda3aefd9 | SYMBOL_INDEXED | PayslipController; __construct; index; store; anomalies; showSettings; updateSettings |
| app/Http/Controllers/Api/V1/ReconciliationController.php | 49f8c4bdef57d690d33f9994e69f593ed42c5a9a | BODY_REVIEWED | transferWindow/configureTransferWindow; bounded validation (C71) |
| app/Http/Controllers/Api/V1/ReferenceDataController.php | 1bd3fd6875d463c32387bff98d16c9b104aa0247 | BODY_REVIEWED | taxBrackets/bankProfiles; optional year and public reference envelope (C50 scoped static body evidence, not full acceptance) |
| app/Http/Controllers/Api/V1/SalaryReconciliationController.php | c402721f30d7ab9889e99fbde120812f3d1ca13f | BODY_REVIEWED | declareEmployment/recordObligation/linkPayroll/allocate/reverse; reviewed evidence (C64) |
| app/Http/Controllers/Api/V1/SmartCaptureController.php | 16cf38a9904cdc101cfe4832972b1c9a8a8f5b0d | SYMBOL_INDEXED | SmartCaptureController; __construct; process |
| app/Http/Controllers/Api/V1/StatementImportController.php | d7781702b20d5d122444821bc2d65106ad24c789 | BODY_REVIEWED | store/coverage; delegates typed requests and services (C53 scoped evidence) |
| app/Http/Controllers/Api/V1/TransactionController.php | 7cf10e16721c3d33e4515af5f38e537fe306648a | BODY_REVIEWED | index validated int cast, scoped detail/import/mutation delegation C75 |
| app/Http/Controllers/Api/V1/VersionController.php | 48392ed997e88fd3148b77dc8199bbaf1f2ac634 | SYMBOL_INDEXED | VersionController; check; update |
| app/Http/Controllers/Controller.php | 3a687d217c0fbb1cfc596a43a840e7a43017a4cf | SYMBOL_INDEXED | Controller |
| app/Http/Middleware/EnsureTwoFactorVerified.php | dfec650a11763316b2cbca13cdc5cbff8c3280b3 | BODY_REVIEWED | handle; early 401/403 private response C73 |
| app/Http/Middleware/PrivateDocumentResponse.php | 0963df1224a291bce2bae754c02136edb85cf7f6 | BODY_REVIEWED | handle/protect; private no-store, pragma (C65) |
| app/Http/Requests/AI/SmartCaptureRequest.php | 172c1f47e279a5b98cbac503f022939e2438ded7 | SYMBOL_INDEXED | SmartCaptureRequest; authorize; rules; messages |
| app/Http/Requests/Assets/StoreAssetRequest.php | a57f2d764fd01ac0436937042391a10c757b842b | SYMBOL_INDEXED | StoreAssetRequest; authorize; rules |
| app/Http/Requests/Assets/UpdateAssetRequest.php | 15d353dfa0d3d83d3cc3daf2428345c62af14737 | SYMBOL_INDEXED | UpdateAssetRequest; authorize; rules |
| app/Http/Requests/Auth/ForgotPasswordRequest.php | 22a0989cb5664966ce9d051106a8b9031282c221 | BODY_REVIEWED | rules email validation C72 |
| app/Http/Requests/Auth/LoginRequest.php | 80d5ee883cadbc256123a9b90fe1904c0d871557 | SYMBOL_INDEXED | LoginRequest; authorize; rules; toDto |
| app/Http/Requests/Auth/ResetPasswordRequest.php | 33211be37cc7c2670d5d408d178df93ca67cf0f2 | BODY_REVIEWED | rules token/email/password confirmation C72 |
| app/Http/Requests/Auth/TwoFactorRequest.php | d1cb0e96f9af2cf684001ef7afcba017c40e94a3 | SYMBOL_INDEXED | TwoFactorRequest; authorize; rules; toDto |
| app/Http/Requests/Goals/StoreFinancialGoalRequest.php | 93f80cf0f30585906c51c0c0ec1f3c6d377efe9a | SYMBOL_INDEXED | StoreFinancialGoalRequest; authorize; rules; toDto |
| app/Http/Requests/Goals/StoreGoalScenarioRequest.php | a31d54808f59e6807423406d906677eb9d1d6c3a | BODY_REVIEWED | rules/toDto; numeric costs, nonnegative offset without upper bound (C67) |
| app/Http/Requests/Goals/UpdateFinancialGoalRequest.php | 696fe1008017fa6695b41276441953fd9fb37ecb | SYMBOL_INDEXED | UpdateFinancialGoalRequest; authorize; rules; toDto |
| app/Http/Requests/Goals/UpdateGoalScenarioRequest.php | 8708e5e46258b099df0c3a2636bff02f282ca3c0 | SYMBOL_INDEXED | UpdateGoalScenarioRequest; authorize; rules; toDto |
| app/Http/Requests/Payslips/StorePayslipRequest.php | ccb50a0c41867c169f2e001bd83073f981898390 | SYMBOL_INDEXED | StorePayslipRequest; authorize; rules |
| app/Http/Requests/Payslips/UpdatePayslipSettingsRequest.php | 0f6cca617a098ae85255a26bd1e73a4c2963c720 | SYMBOL_INDEXED | UpdatePayslipSettingsRequest; authorize; rules; toDto |
| app/Http/Requests/Reconciliation/StatementCoverageRequest.php | 5239cbdb22a657e02d67e4ada90d7dcf98a4e23d | BODY_REVIEWED | full-token and strict ordered dates (C53 scoped evidence) |
| app/Http/Requests/Reconciliation/StoreStatementImportRequest.php | e52185211f47a10903af068a9d2be7800805c7d6 | BODY_REVIEWED | full-token, bounded revision and UUID (C53 scoped evidence) |
| app/Http/Requests/StoreCarExpenseRequest.php | f7f8d07a7a52aa3a3ba2bb05f848f285dd31a9fd | SYMBOL_INDEXED | StoreCarExpenseRequest; authorize; rules; toDto |
| app/Http/Requests/Transactions/ImportTransactionsRequest.php | 73880e8c160404f10ad7336ac30d0bdfad2c3b0e | BODY_REVIEWED | rules/toDtos operation UUID and 1000 list cap C72 |
| app/Http/Requests/Transactions/StoreTransactionRequest.php | a52f3629a117f606cba2f5c0d0276aab3b916c3b | BODY_REVIEWED | rules; owner asset validation, numeric amount, caller reconciled (C70) |
| app/Http/Requests/Transactions/UpdateTransactionRequest.php | 82eb9e5e1d557d577b12908e51e14833c854652c | BODY_REVIEWED | rules; legacy update, caller reconciled (C70) |
| app/Jobs/ProcessStatementReconciliation.php | 662fb3ae2f7d57fb1a91854ed901a5ca5395ed2b | TREE_INDEXED | Concurrent C63 publication delta; body and runtime evidence pending. |
| app/Listeners/SendTransactionPushNotification.php | fe4671be3b39eb4bf336d33562cff5d7f3de0001 | BODY_REVIEWED | handle; amount/category in notification body (C71) |
| app/Mail/InsightsDigestMail.php | 5d6aaf14ea05d6db26e27f187ae44c23ec9027e0 | SYMBOL_INDEXED | InsightsDigestMail; __construct; envelope; content |
| app/Models/AppConfig.php | cb2339df4f800daeea6d43df1504be9e4c733f7a | SYMBOL_INDEXED | AppConfig |
| app/Models/Asset.php | ee568d3993e96f940dd387e54cfc31a1f17ad34b | SYMBOL_INDEXED | Asset; user |
| app/Models/CarExpense.php | 6965bc50c16f691cb9eda107d34d74c9ff99d27e | SYMBOL_INDEXED | CarExpense |
| app/Models/DocumentExtraction.php | 605a77ee0a5e1251c00a5d06d3091466ced304aa | BODY_REVIEWED | encrypted hidden payload and revision (C51 scoped static/assertion review, not complete acceptance) |
| app/Models/DocumentReview.php | af363a698a25efde607150a326860fa38d19409a | BODY_REVIEWED | encrypted hidden corrections (C51 scoped static/assertion review, not complete acceptance) |
| app/Models/FinancialDocument.php | 9dd0b10562cfb70558c5ce6656dd2f9e6eba04f6 | BODY_REVIEWED | encrypted hidden content (C51 scoped static/assertion review, not complete acceptance) |
| app/Models/FinancialGoal.php | 8ddb5fd5259269709db347834b56b2b6474be6f0 | SYMBOL_INDEXED | FinancialGoal; user; scenarios |
| app/Models/FinancialInsight.php | 8145229c877e181f3b3e1cab6855a434e57f2443 | SYMBOL_INDEXED | FinancialInsight; casts |
| app/Models/GoalScenario.php | d7894799971ad7f73daf6f17b34b8249737ac093 | SYMBOL_INDEXED | GoalScenario; goal |
| app/Models/Payslip.php | d786b79ef746843e84d3e0bf64eb3a313d84055b | SYMBOL_INDEXED | Payslip; user |
| app/Models/PayslipSetting.php | 3effe6e6f5d97b639f658c387ef264027f474261 | SYMBOL_INDEXED | PayslipSetting; user |
| app/Models/TaxBracket.php | b61c8a5d0e775633714684b049edbd9b0d70a30a | BODY_REVIEWED | fillable/casts float tax rate C72 |
| app/Models/Transaction.php | eb4c051818894440abdb50b02b57500d18314d7d | BODY_REVIEWED | C61 legacy Transaction model decimal:2 cast, nullable currency and mutable matched relationship |
| app/Models/User.php | 2ea093b76c18888d7b0d5558b7a1de2514ce1334 | BODY_REVIEWED | fillable/hidden/casts and owner relations (C71) |
| app/Policies/AssetPolicy.php | c0b63fd114bb6158af5ecf07331284aaa6a91ac9 | BODY_REVIEWED | view/update/delete compare owner (C51 scoped static/assertion review, not complete acceptance) |
| app/Policies/TransactionPolicy.php | 2cd4155f34cd972ce3ec29682a8e6401f0982674 | BODY_REVIEWED | view/update/delete; owner check (C70) |
| app/Providers/AnthropicProvider.php | 0aa12845705b027c5c56ce1c433074ece49cf608 | SYMBOL_INDEXED | AnthropicProvider; __construct; chat; isAvailable |
| app/Providers/AppServiceProvider.php | 74d33d80e2d4dac91692a6c9c48b91df07718a76 | BODY_REVIEWED | register; tagged parsers; no posting binding in shown provider (C50 scoped static body evidence, not full acceptance) |
| app/Providers/OllamaProvider.php | 9aac268adb59f846dc60b7be2b7093d3a2a13ea3 | SYMBOL_INDEXED | OllamaProvider; __construct; chat; isAvailable |
| app/Providers/OpenAIProvider.php | d0d7fefb632f840e0435a46e4d5b378d43239c21 | SYMBOL_INDEXED | OpenAIProvider; __construct; chat; isAvailable |
| app/Providers/RepositoryServiceProvider.php | 798c704190d58beb2cd6bd6217ed5ce2fd20e011 | BODY_REVIEWED | bindings; current transaction interface binding (C50 scoped static body evidence, not full acceptance) |
| app/Repositories/AssetRepository.php | d495f51543988a56a0346746f17226ceca4318e6 | BODY_REVIEWED | delete owner/asset lock and protected linked row guard C73 |
| app/Repositories/CarExpenseRepository.php | bd2f94741727bdecee358a0c97344627b6ef5455 | SYMBOL_INDEXED | CarExpenseRepository; create; getYearlyTotal; getYearlyTotalByType |
| app/Repositories/FinancialGoalRepository.php | 9175bb8d9bef302d09cd5791562b863a4bc53d24 | SYMBOL_INDEXED | FinancialGoalRepository; getAll; create; update; delete |
| app/Repositories/GoalScenarioRepository.php | e6ec6455c211fc72e7723a2c10c10662a3e7ed52 | BODY_REVIEWED | create/update/delete legacy scenario persistence (C67) |
| app/Repositories/Insight/InsightRepository.php | 04afbcb4e94dcde5b09f485f3be5a90d85e082f4 | SYMBOL_INDEXED | InsightRepository; list; existsByUrlHash; create; recentlyCreatedSince; chunkDigestRecipients |
| app/Repositories/PayslipRepository.php | 6cbf6d824b1d5a35118a8c80253f1816ca8e54b4 | BODY_REVIEWED | getAllForUser; user scope and month order, no comparable employment/kind selection (C52 scoped body/assertion evidence, not full acceptance) |
| app/Repositories/ReferenceData/ReferenceDataRepository.php | c66bd14cc2407014af9115b67395d0d3e05e02ec | BODY_REVIEWED | findBrackets/latestYear; reference lookup C72 |
| app/Repositories/SmartCaptureRepository.php | 108e4f06e86a77ee457104de390090e78243728a | SYMBOL_INDEXED | SmartCaptureRepository; createTransaction; getRecentByUser |
| app/Repositories/TransactionRepository.php | 6cd8f7974491d0f56c8dab624510b3f8d7eead40 | TREE_INDEXED | C75 concurrent delta; semantic/runtime review pending |
| app/Repositories/UserRepository.php | a3725f9c23bf8d85e07faa85eaa274b53edfcbde | SYMBOL_INDEXED | UserRepository; findByEmail |
| app/Responses/ErrorResponse.php | c5a81a5506c4c7965b0307be15188a9d137f4717 | BODY_REVIEWED | constructor/resolveStatus; Throwable forwarding risk, call sites pending (C50 scoped static body evidence, not full acceptance) |
| app/Responses/ResultResponse.php | 17f071de7e9673048b436ccc2bfa01bd49971de2 | BODY_REVIEWED | constructor; generic success envelope (C50 scoped static body evidence, not full acceptance) |
| app/Services/AI/SmartCaptureService.php | d351329c8787d08014bd7120fa52953a08d9a0d3 | BODY_REVIEWED | process/parseAIResponse; immediate create after parsing (C71) |
| app/Services/AppControl/AppVersionService.php | f89b77520f684a003834c18ccc4e9714d4f0dc6b | SYMBOL_INDEXED | AppVersionService; check; update |
| app/Services/Asset/AssetCryptoPriceService.php | 965c24aed5fcfc7be6cddb3d384788f39489af79 | BODY_REVIEWED | getPrices/fetchFromApi/searchCoins; fetch time versus provider time, unqualified float (C68) |
| app/Services/AssetService.php | dc3e4c31447f076c6859a2c8250e8e4d163a5365 | BODY_REVIEWED | create/update/delete/getCryptoHoldings; direct asset mutation (C70) |
| app/Services/AuthService.php | 4092232c101f739eb9df94d1525ea992015a2e9e | BODY_REVIEWED | forgotPassword/resetPassword and login/refresh/logout; broker, no explicit reset revocation C72 |
| app/Services/CarExpenseService.php | c95bfb67f8669770cfb2c7554de05bfa9b7c574c | BODY_REVIEWED | createExpense; yearly owner cap, not general budget (C71) |
| app/Services/Documents/BancoPostaPositionedLayout.php | a1cada476885d4897cba30051a73a26cd7df0ef9 | BODY_REVIEWED | C63 normalize/header: strict five-column geometric rows and wrapped description provenance |
| app/Services/Documents/BancoPostaStatementParser.php | c1194934f4f45a3cf11d3b6b11ca76ac3a09bb9b | BODY_REVIEWED | C63 parseStatement/movement: native vs intermediate layout and strict signed debit/credit |
| app/Services/Documents/BoundedDocumentProcess.php | 3dff88e0b9c7dea7c5a6408d2f4232c040be29b7 | SYMBOL_INDEXED | BoundedDocumentProcess; run |
| app/Services/Documents/CustodyReviewValidator.php | 5d9478029198bffb349086e0ee1e882c5dd0120c | SYMBOL_INDEXED | CustodyReviewValidator; validate; money; fail |
| app/Services/Documents/DelimitedStatementParser.php | df2f548e318e6fc7217e3155f7a5c754d1739641 | SYMBOL_INDEXED | DelimitedStatementParser; institution; separator; movement; version; supports; date; money; parseStatement; parse |
| app/Services/Documents/DocumentClassificationService.php | 901782ad7096e4e59914b675493a709ba58ff983 | SYMBOL_INDEXED | DocumentClassificationService; classify |
| app/Services/Documents/DocumentCorrectionValidator.php | eab382661de996522f28d74411901bca0fffa791 | BODY_REVIEWED | validate/date; per-type correction dispatch and payroll/date checks (C50 scoped static body evidence, not full acceptance) |
| app/Services/Documents/DocumentIngestionService.php | 447b68d7c16fe1705b42d21574d318c3c4e34fa1 | BODY_REVIEWED | ingest; bounded MIME, createOrFirst owner/hash, no posting (C51 scoped static/assertion review, not complete acceptance) |
| app/Services/Documents/DocumentLifecycleService.php | 5fc6cdf7591759724571ccf5f0f5c2b91bec9373 | BODY_REVIEWED | transition/record; CAS and same-transaction history (C51 scoped static/assertion review, not complete acceptance) |
| app/Services/Documents/DocumentParserRegistry.php | 15b32613145c50b62c335ee4e188a3214ad17e01 | BODY_REVIEWED | register/select/catalog; unique parser version selection (C50 scoped static body evidence, not full acceptance) |
| app/Services/Documents/DocumentProcessingService.php | 59aefb67f138587845d11f505c22834b2104d62d | BODY_REVIEWED | process; owner/status/revision CAS, hash check, atomic extraction and audit (C51 scoped static/assertion review, not complete acceptance) |
| app/Services/Documents/DocumentRecoveryService.php | db48b5e502bc754aa823cab8709296f3b01754c0 | SYMBOL_INDEXED | DocumentRecoveryService; expire |
| app/Services/Documents/DocumentRetentionService.php | 133b8ca85b988a71ab82666eddcf0a8c7c5d32d5 | BODY_REVIEWED | delete; owner lock, historical confirm/payroll protection (C51 scoped static/assertion review, not complete acceptance) |
| app/Services/Documents/DocumentReviewService.php | b79d543e24094dd9fa770c322ada71bdb790aa52 | BODY_REVIEWED | evidence/decide; scoped source/current revision conditional update (C50 scoped static body evidence, not full acceptance) |
| app/Services/Documents/DocumentTypeDetector.php | 2482f739b233ad4159917e8f4ac437cfe72b2503 | SYMBOL_INDEXED | DocumentTypeDetector; detect |
| app/Services/Documents/ExactMoney.php | 411b287090d4d863776f59624dd85f000ab08011 | BODY_REVIEWED | parse exact bounded minor units C74 |
| app/Services/Documents/LabelledCorrectionValidator.php | 216184582e28f5091af131a98e34c3810f780ef4 | SYMBOL_INDEXED | LabelledCorrectionValidator; validate; valid; fail |
| app/Services/Documents/LabelledFinancialDocumentParser.php | b93faaeda112cc84e98dba6054f7bb05d6d4668c | SYMBOL_INDEXED | LabelledFinancialDocumentParser; __construct; id; version; type; supports; schema; parse; normalize; date |
| app/Services/Documents/LocalPdfOcrFallback.php | 568ff181f64139af3cb1f01224e2ce86199b4e5c | BODY_REVIEWED | C63 fill: local OCR missing pages only, word/image/text limits and separate evidence |
| app/Services/Documents/MedicalCertificateParser.php | 7a737aaf7d06826aa1afdce78c90a7c98f0c04d5 | SYMBOL_INDEXED | MedicalCertificateParser; id; version; type; supports; parse |
| app/Services/Documents/OcrEvidence.php | 82fae99ea30ac3eb2b6de8d134118ecdf01a4bbb | SYMBOL_INDEXED | OcrEvidence; summarize |
| app/Services/Documents/PayslipDocumentParser.php | 5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | BODY_REVIEWED | C63 parse/field: labelled nullable fields, explicit competence and payment kinds, computed net separate |
| app/Services/Documents/PdfLayoutRows.php | 834e31f1fa0fcbdffc176e17a71adb233cb92ad0 | SYMBOL_INDEXED | PdfLayoutRows; rows |
| app/Services/Documents/PopplerPdfExtractor.php | 620297cadff090b0f1f3002a6df42a3346c8a7ab | BODY_REVIEWED | C63 extract/number: bounded PDF metadata, native page geometry and finite word coordinates |
| app/Services/Documents/SmalotPdfExtractor.php | 6cb132e1fd35ae4ad087106d03dd8559aa7deddf | SYMBOL_INDEXED | SmalotPdfExtractor; extract |
| app/Services/Documents/StatementCorrectionValidator.php | 009aea1bd40068d08ae51c7cf07e411568242efa | BODY_REVIEWED | validate; bounded changes and full revalidation (C50 scoped static body evidence, not full acceptance) |
| app/Services/Documents/StatementValidator.php | 82b6cf1775a071b6a932885aed6e5e82b6fb80b3 | BODY_REVIEWED | validate/validDate; exact signed totals, dates, source order, bound (C50 scoped static body evidence, not full acceptance) |
| app/Services/Documents/TesseractOcrProvider.php | 04273686c9ec1903a13cbcd55af82c7e42b0c53e | SYMBOL_INDEXED | TesseractOcrProvider; __construct; id; isLocal; recognize |
| app/Services/Documents/TradeRepublicCustodyLayout.php | fe2e1a8927814bd34d4e08cddab97d59bba34ca4 | BODY_REVIEWED | C63 split: separate dated EUR custody snapshot and exact total validation |
| app/Services/Documents/TradeRepublicPositionedLayout.php | cae886819b34c412758914ad9baacede37f247ea | BODY_REVIEWED | C63 normalize: strict eight-column cash rows, source geometry, custody separation |
| app/Services/Documents/TradeRepublicStatementParser.php | eba07db2658f9ce276a1ceaec7548ee81f2058be | BODY_REVIEWED | C63 parse/parseStatement/movement: custody split, allowed kinds, signed exact cents and decimal quantity |
| app/Services/Export/ExportDossierService.php | e2cf66bfb5f2425bda8917b32b39671c912538e6 | BODY_REVIEWED | buildNetWorthSummary uses preview, exact flow formatting; legacy indicative asset float sum C75 |
| app/Services/FinancialGoalService.php | e250b56ad01746ae54ddaae08fd2fdc87ea02441 | SYMBOL_INDEXED | FinancialGoalService; __construct; getAll; create; update; delete; currentTrackedBalance |
| app/Services/FinancialPlanning/Arbitrage/BondCashFlowBuilder.php | 432ca52fe2e5cec43b25aca89d3cf55008938217 | SYMBOL_INDEXED | BondCashFlowBuilder; build; date |
| app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php | 12a2f76f4f7f3ff4b36299a7078b139babbe99f4 | BODY_REVIEWED | afterTaxCoupon/capitalGainAfterTax/annualCustodyCost flat configured estimate C72 |
| app/Services/FinancialPlanning/Arbitrage/DatedArbitrageComparator.php | 2676a096a30344e743c7eb4ca3c0205fbe2befbb | BODY_REVIEWED | compare/aggregate; dated cashflow comparison, terminal position scope external (C68) |
| app/Services/FinancialPlanning/Arbitrage/DiscountedCashFlow.php | a2599e93373580f4abeec500814a304675556d10 | SYMBOL_INDEXED | DiscountedCashFlow; npv; xirr; date |
| app/Services/FinancialPlanning/Arbitrage/LoanCashFlowBuilder.php | 9c2c4a94d27d63e5b5454037405bc05a7ac4169b | SYMBOL_INDEXED | LoanCashFlowBuilder; build; date |
| app/Services/FinancialPlanning/Arbitrage/StressTestEngine.php | 9420838e41efa64b5ceb13caeffcb0b104beac4f | SYMBOL_INDEXED | StressTestEngine; evaluate |
| app/Services/FinancialPlanning/BondOpportunityScreenService.php | 72d805b602eaa5f8c1e8a580b1c7b80d8fcd0098 | BODY_REVIEWED | screen; supplied net yield and verification flags; further analysis only (C53 scoped evidence) |
| app/Services/FinancialPlanning/DebtCarryCoverageService.php | a4562d10a27c43be8360ffad2f157823e96be101 | BODY_REVIEWED | evaluate; estimated interest/payment coverage, not debt ledger (C70) |
| app/Services/FinancialPlanning/FinancialScenarioService.php | 9e1eac65e49129d5a7d7766655f1833bf0869914 | BODY_REVIEWED | snapshot/assess/fixedRateMortgage; supplied values, forecast not evidence (C53 scoped evidence) |
| app/Services/FinancialPlanning/MarketData/MortgageOfferNormalizer.php | 05f1ecd6dfb99af264f4f505501ca6284ada05d8 | BODY_REVIEWED | normalize; EUR/rates/HTTPS bounds, no version or expiry (C53 scoped evidence) |
| app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php | f487270abbc902e73c4eb52b496c4328f361a36c | BODY_REVIEWED | screen; mortgage offer review, not contribution schedule (C69) |
| app/Services/FinancialPlanning/MarketData/OpportunityQualificationService.php | 1d1ec8366c9d76efeb864d2f657ffb824662d1c8 | BODY_REVIEWED | qualify/date; caller-supplied evidence/risk/freshness, review only (C68) |
| app/Services/FinancialPlanning/PortfolioSnapshotService.php | e65bd33f2780a0adc828c6ffd67dc6404ea5b947 | BODY_REVIEWED | summarize; monthly declared contribution aggregation, no lifecycle C72 |
| app/Services/FinancialPlanning/StatementReconciliationService.php | 314edc4a8e5360b904f09b34a3951a0b9a140a6e | BODY_REVIEWED | reconcile; caller-scoped simulation, per-currency summary and unresolved transfer exclusion (C71) |
| app/Services/FinancialPlanning/Strategies/FinancialStrategy.php | e4da5532fecdea9b365f989eace51be9c4f18f59 | BODY_REVIEWED | key/evaluate interface; normalized scenario input, no import contract (C69) |
| app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php | daa97365896d0839c1a207739cfed7e0b87ede09 | BODY_REVIEWED | evaluate/cashflows; no principal repayment completeness gate (C68) |
| app/Services/FinancialPlanning/Strategies/StrategyRegistry.php | 7982f65b08ce7dcb6685ab6b295dd6b0e4b314e1 | BODY_REVIEWED | constructor/evaluate/keys; in-memory strategy dispatch, no persisted workflow (C69) |
| app/Services/FinancialPlanning/WealthProjectionService.php | b7babe8c26da9ca1cab5624ce8889b5d5f82847c | BODY_REVIEWED | project; nominal monthly forecast, reserve, bounds, no signed scenario cashflows (C67) |
| app/Services/GoalProjectionService.php | ead9da48a9e31422d2969e796f5e928064109c42 | BODY_REVIEWED | projectGoal/projectScenario/hasCrossedTarget; float, inferred direction, equality month-zero defect (C67) |
| app/Services/GoalScenarioService.php | bfa6a5a5c3581551d0b8986df66427ce067632d1 | BODY_REVIEWED | create/update/delete transactional legacy scenario CRUD (C67) |
| app/Services/Insight/InsightFeedFetcherService.php | 120da8536a6a0cc4bb2983d714eb8b68644aa29a | SYMBOL_INDEXED | InsightFeedFetcherService; fetchAll; fetchFeed |
| app/Services/Insight/InsightService.php | 127faaa5908a60f00c6f44e6f86cbdfe042d8ac5 | SYMBOL_INDEXED | InsightService; __construct; list; ingestFeeds; sendWeeklyDigest |
| app/Services/Insight/InsightSummarizerService.php | dd53bec01588f3f65333aab5c722cce5111619d4 | SYMBOL_INDEXED | InsightSummarizerService; __construct; summarize; systemPrompt; buildPrompt; parseModelResponse; naiveSummary |
| app/Services/Notifications/FcmHttpProvider.php | 0dc5938609f43045b001dfb711995a8202be6bbb | BODY_REVIEWED | sendPush/getAccessToken; raw provider failure body log (C71) |
| app/Services/Payslips/PayslipAnomalyService.php | eaf0ea574110d4bffe6caa2457f94d531b487cde | BODY_REVIEWED | detect; float and prior-row sample, no receipt or employer/kind segregation (C52 scoped body/assertion evidence, not full acceptance) |
| app/Services/Payslips/PayslipExtractionService.php | 5a320252e59baf9746ed5d47fc56d2294511532a | SYMBOL_INDEXED | PayslipExtractionService; extractAndStore |
| app/Services/Payslips/PayslipService.php | bd4396cecc405a1118d0de7d7089258d1ff8b2ad | BODY_REVIEWED | submit; bounded document registry, anomalies delegate (C52 scoped body/assertion evidence, not full acceptance) |
| app/Services/Payslips/PdfTextExtractionService.php | d994e211029abf6a95b16351dec8984b5065f9ad | SYMBOL_INDEXED | PdfTextExtractionService; extractText |
| app/Services/Payslips/ReviewedPayslipImportService.php | b08c9e339bde242b4d3c7ac55cc8035236a1de32 | BODY_REVIEWED | import; owner lock, current review, exact net, duplicate guard, no transaction posting (C52 scoped body/assertion evidence, not full acceptance) |
| app/Services/Reconciliation/CanonicalStatementMovements.php | 6c2df1c4a2ea21b70cdaa7a1d79d21daae4e0999 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| app/Services/Reconciliation/CanonicalTransferLegs.php | e0c58f02a1917c211886d7db737dbbef21c9e977 | TREE_INDEXED | Concurrent delta; independent current body/CI evidence pending. |
| app/Services/Reconciliation/CurrentSalaryReconciliation.php | 23ec30aafad11c6d2923f562e8598cff24603356 | BODY_REVIEWED | forObligation; current reviewed allocation, unknown coverage (C71) |
| app/Services/Reconciliation/CurrentStatementCoverage.php | bde7f3e981638369e74ae466ba939787ba7e428f | BODY_REVIEWED | C61 CurrentStatementCoverage::forAccount/fromProjection; source revision IDs and separate current interval unions, posted null |
| app/Services/Reconciliation/CurrentTransferDecision.php | 3d0caecdf4f9113e674d79753a028b066e008cdd | BODY_REVIEWED | forDecision window change branch reviewed C71 |
| app/Services/Reconciliation/EvidenceValuationService.php | c9fccb387fefbfeeb8ccb4b609a30f776a650974 | BODY_REVIEWED | C63 cashPreview/positionPreview/preview: explicit FX revision, exact multiply and round once; reviewed cash current only |
| app/Services/Reconciliation/FxEvidenceRegistry.php | 15b1fb15a9b7a566f9eac19746437efa8b36aa58 | BODY_REVIEWED | C63 record/resolve: exact directional declared FX, revision replay and cutoffs |
| app/Services/Reconciliation/ObservationRegistry.php | 060a386180bfe95ef9c493a27e170ff0699742ea | BODY_REVIEWED | C62 record/candidates; exact revision, dual cutoffs, includeWithdrawn |
| app/Services/Reconciliation/ObservationReview.php | 289b0822cde2ac29ba1f88a3c70304ff8dd298fb | BODY_REVIEWED | C60 scoped bounded pin and exact-pair discrepancy acknowledgment |
| app/Services/Reconciliation/ObservationSelection.php | 3ec35835bb01922792d00a39cf78d368007fe355 | BODY_REVIEWED | select/selectLocked; owner lock, latest withdrawn tombstone (C65) |
| app/Services/Reconciliation/ObservationSelectionPolicyRegistry.php | 6cf76dbededf4867b7427f1e2e74120da40307bc | BODY_REVIEWED | C60 immutable scoped selection policy and known cutoff |
| app/Services/Reconciliation/PortfolioEvidencePreview.php | 993e36b9de7cdc68ab0441235341708b3d75e6e6 | BODY_REVIEWED | C63 evaluate/percentage: explicit unique asset scope, exact signed and absolute exposure, quotient/remainder rounding |
| app/Services/Reconciliation/RecoverStatementProcessingRuns.php | f26c098338d2a247dc7ea256048eff7abe4fe0b7 | BODY_REVIEWED | recover; SKIP LOCKED, 100 cap, cooldown, claim invalidation and retry (C66) |
| app/Services/Reconciliation/ReviewedSalaryPayrollLink.php | 7a8f08f2681cfc3285d4bd0a9d66b5660822e343 | BODY_REVIEWED | C58 static current confirmed payroll link; migration/tests not independently reviewed |
| app/Services/Reconciliation/ReviewedStatementBalances.php | e0b00758ea359036578f6bcad1c65ed552620c6b | BODY_REVIEWED | C62 currentCandidates; owner asset and current confirmed extraction/review lineage; not historical or qualified |
| app/Services/Reconciliation/SalaryObligationRegistry.php | 83f36619fd557b190d7c0c0815ded54f5d8422d2 | BODY_REVIEWED | declareEmployment/record; competence vs due, immutable app revisions (C71) |
| app/Services/Reconciliation/SalaryReceiptAllocation.php | cfa44d759ed11084a4fcc94856caab44041f49ca | BODY_REVIEWED | C59 explicit whole-credit allocation and reversal, capacity and mutual role guard |
| app/Services/Reconciliation/SalaryReconciliationService.php | a23d04b5c8092f3fb3cdb9949f8e266e10599d1f | BODY_REVIEWED | C58 pure bounded CON-08 proposal kernel; prequalified inputs only |
| app/Services/Reconciliation/StagedTransferReconciliation.php | acc61c1934ee4d332fe8fb08ad1d6e1e20f74343 | BODY_REVIEWED | confirm owner-configured window sections reviewed C71 |
| app/Services/Reconciliation/StatementCompletenessService.php | a43c9cdc42acdcba05109f5f08cae75b3c02d712 | BODY_REVIEWED | C57 required owner accounts separately evaluated, unknown scope and unresolved overlap |
| app/Services/Reconciliation/StatementCoverageService.php | 4026e4e6b75a0667e2ce4d80b4fa63e087e99f45 | BODY_REVIEWED | StatementCoverageService::calculate; inclusive interval union/gaps, caller scopes evidence (cycles 47–49, scoped evidence; not full contract acceptance) |
| app/Services/Reconciliation/StatementImportApplication.php | ae11b7e8eb164b4dec890c6b3402177cb5d5ef43 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| app/Services/Reconciliation/StatementLineageIntegrity.php | 14c327cafd0eeb1dfb60b32e975a51b704ce81b1 | BODY_REVIEWED | matches; authenticated review digest and exact relational index C76 |
| app/Services/Reconciliation/StatementOverlapReview.php | 40174e66847d7098b6ecba323d4f8e96a87883c3 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| app/Services/Reconciliation/StatementProcessingRuns.php | d54d9e7ae6569df045303677c7b56cc095753d54 | BODY_REVIEWED | submit/status/execute/finish; owner/document locks, lease and conditional completion (C64/C65) |
| app/Services/Reconciliation/StatementReconciliationOrchestrator.php | eef7a5b959a7fa8d16e2c06409f8e400c586ba3d | BODY_REVIEWED | run window integration section reviewed C71 |
| app/Services/Reconciliation/StatementRevisionReview.php | 880bf6167fd1bb3b53888079f2e226d05b0d4ad7 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| app/Services/Reconciliation/TransferMatchingPolicy.php | 3cd76941784efa04cfb2bd524c93ef067c033ae1 | TREE_INDEXED | C71 concurrent delta; semantic/runtime review pending |
| app/Services/Reconciliation/TransferWindowRegistry.php | 1bc4be8f98e87e4f33bc9ad667207e6df4b2e869 | BODY_REVIEWED | current/record; versioned owner window, optimistic digest replay (C71) |
| app/Services/ReferenceData/ReferenceDataService.php | 00da08c224a65a15de48ddd454ea90c28dfc3b59 | BODY_REVIEWED | taxBrackets; latest-year fallback, reference only C72 |
| app/Services/TransactionService.php | 96c6acc380f43a60301f93a5a4a4370c98d598aa | TREE_INDEXED | C75 concurrent delta; semantic/runtime review pending |
| app/Services/Transactions/LegacyCashFlowPreview.php | efea0c73328259a6ceb15d42af64b6a045cd62c5 | BODY_REVIEWED | preview exact candidate category subtotals and unknown complete coverage C75 |
| app/Services/Transactions/LegacyCashFlowState.php | 922eee6497ff316bd97279d121a996367fc0fe51 | BODY_REVIEWED | expression/TRANSFER_EVIDENCE; shared SQL state, no authority C75 |
| app/Services/Transactions/LegacyTransferReview.php | 70580a2ddcfd2e10a1255026e887a72737d3eeaf | BODY_REVIEWED | quarantine/inspect/snapshot; owner review binding, no unlink, historical replay C74 |
| app/Services/Transactions/TransactionTransferMatchingService.php | 0f18102502655166ca4a0c61b3e471210ea18f89 | BODY_REVIEWED | matchForUser; holds retained in candidate universe and excluded from selection C74 |
| app/Services/TwoFactorService.php | 4a096783029be54e51181be24045fc1b78b013e7 | SYMBOL_INDEXED | TwoFactorService; generateCode; verifyCode; sendCode; getCacheKey; isEnabled |
| app/Trading/Application/Backtesting/DailyBarBacktester.php | f7020069156dcb6626e736e0e2c50a83090bbb58 | BODY_REVIEWED | run; next-open fills, caller signals, no point-in-time proof (C68) |
| app/Trading/Domain/Risk/DecisionDisciplineGate.php | ddb048c960f9f81d190acfa75e33c5ea568e7392 | BODY_REVIEWED | assess/date; discipline and concentration, no orders (C68) |
| app/Trading/Domain/Risk/RiskGate.php | 2a149f5acf6f9f6024388268a86da9d321b5b159 | BODY_REVIEWED | assess; live disabled, reserve/exposure checks, no contribution lifecycle (C69) |
| app/Trading/Domain/Strategies/MovingAverageTrendStrategy.php | 6dcde2fe9990e09f0cc3a70dbae4d73d6375aa4c | BODY_REVIEWED | generate; moving-average signal, not dated contribution authority (C69) |
| config/app.php | 423eed59f1d47b91b5fd08f3b794e8ad1c8126ff | SYMBOL_INDEXED | Key names: name, env, debug, url, timezone, locale, fallback_locale, faker_locale, cipher, key, previous_keys, maintenance, driver, store; environment variable names: APP_NAME, APP_ENV, APP_DEBUG, APP_URL, APP_LOCALE, APP_FALLBACK_LOCALE, APP_FAKER_LOCALE, APP_KEY, APP_PREVIOUS_KEYS, APP_MAINTENANCE_DRIVER, APP_MAINTENANCE_STORE |
| config/auth.php | 7d1eb0de5f7b4f549eb75c2db00945d89904808e | SYMBOL_INDEXED | Key names: defaults, guard, passwords, guards, web, driver, provider, providers, users, model, table, expire, throttle, password_timeout; environment variable names: AUTH_GUARD, AUTH_PASSWORD_BROKER, AUTH_MODEL, AUTH_PASSWORD_RESET_TOKEN_TABLE, AUTH_PASSWORD_TIMEOUT |
| config/bank_profiles.php | d617203e9f4104743450a7d4ddba09423ff51fea | SYMBOL_INDEXED | Key names: id, name, country, logo, csvConfig, encoding, delimiter, dateFormat, decimalSeparator, hasHeader, skipRows, columns, date, description, amount, balance, debit, credit, reference, category, valueDate; environment variable names:  |
| config/broadcasting.php | ebc3fb9cf1364b42ab839c17fd48498535b9d4fe | SYMBOL_INDEXED | Key names: default, connections, reverb, driver, key, secret, app_id, options, host, port, scheme, useTLS, client_options, pusher, cluster, encrypted, ably, log, null; environment variable names: BROADCAST_CONNECTION, REVERB_APP_KEY, REVERB_APP_SECRET, REVERB_APP_ID, REVERB_HOST, REVERB_PORT, REVERB_SCHEME, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_ID, PUSHER_APP_CLUSTER, PUSHER_HOST, PUSHER_PORT, PUSHER_SCHEME, ABLY_KEY |
| config/cache.php | b32aead257f9e0eb5fa55c7156ca2e841e76642f | SYMBOL_INDEXED | Key names: default, stores, array, driver, serialize, database, connection, table, lock_connection, lock_table, file, path, lock_path, memcached, persistent_id, sasl, options, servers, host, port, weight, redis, dynamodb, key, secret, region, endpoint, octane, failover, prefix; environment variable names: CACHE_STORE, DB_CACHE_CONNECTION, DB_CACHE_TABLE, DB_CACHE_LOCK_CONNECTION, DB_CACHE_LOCK_TABLE, MEMCACHED_PERSISTENT_ID, MEMCACHED_USERNAME, MEMCACHED_PASSWORD, MEMCACHED_HOST, MEMCACHED_PORT, REDIS_CACHE_CONNECTION, REDIS_CACHE_LOCK_CONNECTION, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, DYNAMODB_CACHE_TABLE, DYNAMODB_ENDPOINT, CACHE_PREFIX, APP_NAME |
| config/database.php | 9575be506c8b007fa8aed49e06a4c2d2786f2499 | SYMBOL_INDEXED | Key names: default, connections, pgsql, driver, url, host, port, database, username, password, charset, prefix, prefix_indexes, search_path, sslmode, migrations, table, update_date_on_publish, redis, client, options, cluster, persistent, max_retries, backoff_algorithm, backoff_base, backoff_cap, cache; environment variable names: DB_CONNECTION, DB_URL, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_CHARSET, DB_SSLMODE, REDIS_CLIENT, REDIS_CLUSTER, REDIS_PREFIX, APP_NAME, REDIS_PERSISTENT, REDIS_URL, REDIS_HOST, REDIS_USERNAME, REDIS_PASSWORD, REDIS_PORT, REDIS_DB, REDIS_MAX_RETRIES, REDIS_BACKOFF_ALGORITHM, REDIS_BACKOFF_BASE, REDIS_BACKOFF_CAP, REDIS_CACHE_DB |
| config/filesystems.php | 3d671bd9105e0cd917fdc14d857fdac26f54d151 | SYMBOL_INDEXED | Key names: default, disks, local, driver, root, serve, throw, report, public, url, visibility, s3, key, secret, region, bucket, endpoint, use_path_style_endpoint, links; environment variable names: FILESYSTEM_DISK, APP_URL, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, AWS_BUCKET, AWS_URL, AWS_ENDPOINT, AWS_USE_PATH_STYLE_ENDPOINT |
| config/financial_feeds.php | 5d4e40b6efb0274e74d38369327dcfb96f686ae0 | SYMBOL_INDEXED | Key names: name, url, default_category; environment variable names:  |
| config/logging.php | 9e998a496c8641df4f3c0ecaeaa1ad167e5890c0 | SYMBOL_INDEXED | Key names: default, deprecations, channel, trace, channels, stack, driver, ignore_exceptions, single, path, level, replace_placeholders, daily, days, slack, url, username, emoji, papertrail, handler, handler_with, host, port, connectionString, processors, stderr, stream, formatter, syslog, facility, errorlog, null, emergency; environment variable names: LOG_CHANNEL, LOG_DEPRECATIONS_CHANNEL, LOG_DEPRECATIONS_TRACE, LOG_STACK, LOG_LEVEL, LOG_DAILY_DAYS, LOG_SLACK_WEBHOOK_URL, LOG_SLACK_USERNAME, LOG_SLACK_EMOJI, LOG_PAPERTRAIL_HANDLER, PAPERTRAIL_URL, PAPERTRAIL_PORT, LOG_STDERR_FORMATTER, LOG_SYSLOG_FACILITY |
| config/mail.php | 522b284b8f7ed47c3291b2eb6c30d6613ce16f13 | SYMBOL_INDEXED | Key names: default, mailers, smtp, transport, scheme, url, host, port, username, password, timeout, local_domain, ses, postmark, resend, sendmail, path, log, channel, array, failover, retry_after, roundrobin, from, address, name; environment variable names: MAIL_MAILER, MAIL_SCHEME, MAIL_URL, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_EHLO_DOMAIN, APP_URL, POSTMARK_MESSAGE_STREAM_ID, MAIL_SENDMAIL_PATH, MAIL_LOG_CHANNEL, MAIL_FROM_ADDRESS, MAIL_FROM_NAME |
| config/queue.php | 79c2c0a23cd06bcb6d22ea0a2b218e22a6d51198 | SYMBOL_INDEXED | Key names: default, connections, sync, driver, database, connection, table, queue, retry_after, after_commit, beanstalkd, host, block_for, sqs, key, secret, prefix, suffix, region, redis, deferred, background, failover, batching, failed; environment variable names: QUEUE_CONNECTION, DB_QUEUE_CONNECTION, DB_QUEUE_TABLE, DB_QUEUE, DB_QUEUE_RETRY_AFTER, BEANSTALKD_QUEUE_HOST, BEANSTALKD_QUEUE, BEANSTALKD_QUEUE_RETRY_AFTER, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, SQS_PREFIX, SQS_QUEUE, SQS_SUFFIX, AWS_DEFAULT_REGION, REDIS_QUEUE_CONNECTION, REDIS_QUEUE, REDIS_QUEUE_RETRY_AFTER, DB_CONNECTION, QUEUE_FAILED_DRIVER |
| config/reverb.php | 805cb2e1787227a2e84bd7ae01bf55207a54577c | BODY_REVIEWED | C61 Reverb configuration explicit origins and wildcard removal, loopback default; no live transport certification |
| config/sanctum.php | 44527d684a6d917d62beeafa3d0f836f56cbe02d | SYMBOL_INDEXED | Key names: stateful, guard, expiration, token_prefix, middleware, authenticate_session, encrypt_cookies, validate_csrf_token; environment variable names: SANCTUM_STATEFUL_DOMAINS, SANCTUM_TOKEN_PREFIX |
| config/services.php | 20c5fcfaa2672768d40406ec7b593e4e7658f8e9 | SYMBOL_INDEXED | Key names: postmark, key, resend, ses, secret, region, slack, notifications, bot_user_oauth_token, channel, fcm, project_id, credentials_path, ollama, url, model, openai, api_key, anthropic; environment variable names: POSTMARK_API_KEY, RESEND_API_KEY, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, SLACK_BOT_USER_OAUTH_TOKEN, SLACK_BOT_USER_DEFAULT_CHANNEL, FCM_PROJECT_ID, OLLAMA_URL, OLLAMA_MODEL, OPENAI_API_KEY, OPENAI_URL, OPENAI_MODEL, ANTHROPIC_API_KEY, ANTHROPIC_URL, ANTHROPIC_MODEL |
| config/session.php | 5b541b75573dfdba582dc870c51a7274a7fe2a32 | SYMBOL_INDEXED | Key names: driver, lifetime, expire_on_close, encrypt, files, connection, table, store, lottery, cookie, path, domain, secure, http_only, same_site, partitioned; environment variable names: SESSION_DRIVER, SESSION_LIFETIME, SESSION_EXPIRE_ON_CLOSE, SESSION_ENCRYPT, SESSION_CONNECTION, SESSION_TABLE, SESSION_STORE, SESSION_COOKIE, APP_NAME, SESSION_PATH, SESSION_DOMAIN, SESSION_SECURE_COOKIE, SESSION_HTTP_ONLY, SESSION_SAME_SITE, SESSION_PARTITIONED_COOKIE |
| database/migrations/0001_01_01_000000_create_users_table.php | 05fb5d9ea95d1b527ba0e7074936553944b8d302 | SYMBOL_INDEXED | create:users; create:password_reset_tokens; create:sessions; dropIfExists:users; dropIfExists:password_reset_tokens; dropIfExists:sessions; string:name; string:email; timestamp:email_verified_at; string:password; string:token; timestamp:created_at; string:id; foreignId:user_id; string:ip_address; text:user_agent; longText:payload; integer:last_activity |
| database/migrations/0001_01_01_000001_create_cache_table.php | b9c106be81284c3684966b8ce632fd9895f9ede6 | SYMBOL_INDEXED | create:cache; create:cache_locks; dropIfExists:cache; dropIfExists:cache_locks; string:key; mediumText:value; integer:expiration; string:owner |
| database/migrations/0001_01_01_000002_create_jobs_table.php | 425e7058fcc7c202cef39889ff4b27d2fb1f798e | SYMBOL_INDEXED | create:jobs; create:job_batches; create:failed_jobs; dropIfExists:jobs; dropIfExists:job_batches; dropIfExists:failed_jobs; string:queue; longText:payload; unsignedTinyInteger:attempts; unsignedInteger:reserved_at; unsignedInteger:available_at; unsignedInteger:created_at; string:id; string:name; integer:total_jobs; integer:pending_jobs; integer:failed_jobs; longText:failed_job_ids; mediumText:options; integer:cancelled_at; integer:created_at; integer:finished_at; string:uuid; text:connection; text:queue; longText:exception; timestamp:failed_at |
| database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php | 341a6e01c9b6492f37334932f86666e2906524d2 | SYMBOL_INDEXED | table:users; boolean:two_factor_enabled; dropColumn:two_factor_enabled |
| database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php | 40ff706ee7c2c2beec943b5f3790ef8ad29f3418 | SYMBOL_INDEXED | create:personal_access_tokens; dropIfExists:personal_access_tokens; morphs:tokenable; text:name; string:token; text:abilities; timestamp:last_used_at; timestamp:expires_at |
| database/migrations/2025_12_28_133312_create_car_expenses_table.php | caefb2807bc5318b194db2bd00f62ac6b302cb17 | SYMBOL_INDEXED | create:car_expenses; dropIfExists:car_expenses; string:type; decimal:amount; string:description; date:date |
| database/migrations/2026_01_10_043800_create_app_configs_table.php | 15ec70466eb4215dfd3607fd6f0ef7415f03c356 | SYMBOL_INDEXED | create:app_configs; dropIfExists:app_configs; string:platform; string:current_version; string:min_version; boolean:force_update; string:store_url; text:message_it |
| database/migrations/2026_01_11_193000_create_assets_table.php | c8feabf2ab41cb7776ef05304b4ee54f2418b661 | BODY_REVIEWED | owner FK, decimal balance (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_01_11_194500_create_transactions_table.php | 88a5b34220b64d622fb40e9435c1b8e32695f83a | BODY_REVIEWED | up/down; decimal, single FKs, mutable metadata (C70) |
| database/migrations/2026_09_23_000001_create_tax_brackets_table.php | 31349943dcc3d6f830d5eeae438c8ed6da4f3906 | BODY_REVIEWED | up/down tax brackets reference schema, no version/overlap constraint C72 |
| database/migrations/2026_09_23_000002_create_financial_insights_table.php | bc765f89cc327528fbf2d8f47ac414fa00137a9e | SYMBOL_INDEXED | create:financial_insights; dropIfExists:financial_insights; string:source_name; string:source_url; string:source_url_hash; string:title; text:summary; enum:category; timestamp:published_at; timestamp:fetched_at; index:category+published_at |
| database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php | 93122080aba37f85291d36c8d1be3cc592c38068 | SYMBOL_INDEXED | table:users; boolean:insights_digest_enabled; dropColumn:insights_digest_enabled |
| database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php | ed66eea235ffd96d4c1587caf93fcc3415ceed8b | BODY_REVIEWED | nullable crypto JSON config, not observation registry (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_09_23_000005_create_financial_goals_table.php | 3bedd08f7167cf786af4c44c311e5228386e4530 | BODY_REVIEWED | up/down; owner FK, decimal amounts, no explicit target direction (C67) |
| database/migrations/2026_09_23_000006_create_goal_scenarios_table.php | 0ba9af004828493a8b18f365197402af3b5512f9 | BODY_REVIEWED | up/down; goal FK, decimal amounts, JSON costs (C67) |
| database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php | 81573dc823adfdbce044bdbd9586baaa95c4317c | BODY_REVIEWED | nullable self FK nullOnDelete, flag independent, no reciprocal/unique-leg constraint (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_09_23_100000_create_payslips_table.php | 2af3f2bc27b2374b3d969136a03dc0f0d5c87cc9 | BODY_REVIEWED | owner FK, month/employer and nullable ancillary amounts (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_09_23_100100_create_payslip_settings_table.php | 9944dd390b31bf7adc6cda3b98fe19d8b50ee560 | BODY_REVIEWED | unique owner settings; expected net is configuration, not receipt (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php | 3800c25d4b134847c4216ded4b68899914d32287 | SYMBOL_INDEXED | table:car_expenses; table:users; foreignId:user_id; unsignedBigInteger:car_expense_budget_cents; dropConstrainedForeignId:user_id; dropColumn:car_expense_budget_cents; index:user_id+date |
| database/migrations/2026_11_29_190000_create_financial_documents_table.php | 8e20d210d45dda30287c9d79885b8388b2e1db50 | BODY_REVIEWED | unique owner/content hash and encrypted payload column (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_190100_create_document_state_events_table.php | 689d66b79e226c19b2cc89a1a301f695c2f60315 | BODY_REVIEWED | document FK cascade and indexed state history (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_190200_create_document_extractions_table.php | 51b9d50312083198bc05ad09aa3565efe29d150c | BODY_REVIEWED | unique document/revision and unique review per extraction (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_190300_add_document_processing_metadata.php | 2d0b1f781a1dfc8b49d48b0c4bd233ce794ed9de | BODY_REVIEWED | processing timestamp/error and recovery index (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_190400_create_document_classifications_table.php | 1b89935ae136bc9afdf56c2bce5871e3aff9c8e6 | BODY_REVIEWED | unique document/revision classification (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_190500_link_payslips_to_reviewed_documents.php | f33a1af1341cc2cb7e76da28bd69d087e697ed79 | BODY_REVIEWED | unique nullable document/extraction FKs; no composite owner/lineage constraint (C51 scoped static/assertion review, not complete acceptance) |
| database/migrations/2026_11_29_200000_create_statement_staging_tables.php | 13a985beec19041953caf44c66f9c900a3b5d5b6 | BODY_REVIEWED | composite owner/document/extraction FKs; row identity and bounds (C53 scoped evidence) |
| database/migrations/2026_11_29_200100_create_statement_overlap_reviews_table.php | c313c5808f165a197de9a6ced115dd0934c21754 | BODY_REVIEWED | unique batch review, encrypted mapping, cascade (C55 scoped evidence) |
| database/migrations/2026_11_29_200200_create_staged_transfer_reconciliations.php | ff560d33a0b1bbca68fb3512909df9838f3dc05a | BODY_REVIEWED | pair unique, active row PK, reversal unique; simple row FKs (C55 scoped evidence) |
| database/migrations/2026_11_29_200300_create_statement_overlap_lineage.php | fbb31189ad8c930c253b77579f9bee785d04ff7a | BODY_REVIEWED | C56 relational source/review and target references |
| database/migrations/2026_11_29_200400_add_declared_currency_to_legacy_transactions.php | d763fba73d067654af687dbd8aaa9611c7e88d02 | BODY_REVIEWED | up/down; nullable declared currency CHECK (C70) |
| database/migrations/2026_11_29_200500_create_salary_obligation_registry.php | 7b183e9c0b7970059f2897956ea1888e1810b885 | BODY_REVIEWED | C58 composite owner FK, stable obligation key and version uniqueness |
| database/migrations/2026_11_29_200600_create_salary_payroll_links.php | e475ee14103055b8237cb7849bd01cf002552026 | BODY_REVIEWED | C59 payroll link composite owner/document/extraction FKs |
| database/migrations/2026_11_29_200700_create_salary_receipt_allocations.php | 4c6020dca0a8a7fd3037f59b3a96219dfed486eb | BODY_REVIEWED | C59 allocation schema; simple revision/link/movement FKs, active uniqueness |
| database/migrations/2026_11_29_200800_create_observation_registry.php | 046029fa667fa5036e6efc8f4b99ba586b6bc966 | BODY_REVIEWED | C59 observation schema and ownership constraints |
| database/migrations/2026_11_29_200900_create_observation_selection_policies.php | fe777f051ccafa0f0de748673d9693e7551d5b81 | BODY_REVIEWED | C60 policy version and bounds constraints |
| database/migrations/2026_11_29_201000_create_observation_review_tables.php | f83ab2665e4782df574098e903d1ba4219df7912 | BODY_REVIEWED | C60 review owner asset/policy FKs, simple revision FKs, unique version/pair |
| database/migrations/2026_11_29_201100_create_statement_balance_observations.php | cdef02bf09d90441abb0c2ab6e5c50879b838e92 | BODY_REVIEWED | C62 composite import/extraction and review/extraction FKs; unique import and closing minor bound |
| database/migrations/2026_11_29_201200_create_fx_evidence_registry.php | c7532fb4878dd46cc13a6433599537aa3fa01a3a | BODY_REVIEWED | C63 FX stream unique owner/source/pair/date, revision uniqueness and positive rate constraints |
| database/migrations/2026_11_29_201300_create_statement_processing_runs.php | 533990181cbb554a5cb97381c773b4c4131494dc | BODY_REVIEWED | up; composite owner FKs, operation uniqueness, lease/result state CHECK (C65) |
| database/migrations/2026_11_29_201400_add_statement_run_recovery_cooldown.php | 2beddcc974f4888a27ba714b1c9dab5f416f5315 | BODY_REVIEWED | up/down; nullable recovery timestamp, scan index (C66) |
| database/migrations/2026_11_29_201500_enforce_reconciliation_relationships.php | fdc8bcc9df797f67924e6d0eed4f40ac6d144114 | BODY_REVIEWED | up/down; CREATE OR REPLACE trigger functions, relational and reservation guards; C67 CI verified |
| database/migrations/2026_11_29_201600_add_reviewed_transfer_residuals.php | 5729c29e7d5b82ffa2af7f7feec16712ac881c5c | BODY_REVIEWED | up/down; reviewed residual constraint, source guard, rollback refusal (C68) |
| database/migrations/2026_11_29_201700_add_transfer_candidate_reviews.php | 35a998359fc4ecccfa67ff3600243989e2ca5f71 | BODY_REVIEWED | up/down; reviewed exact and rejection rows, constraints and shared guard (C68) |
| database/migrations/2026_11_29_201800_enforce_transfer_pair_decisions.php | 2b1d19ee45b66b57827baccd832f45e6a6c2d9e5 | BODY_REVIEWED | up/down; pair registry, INSERT exclusivity, reopening, identity-only immutability (C70) |
| database/migrations/2026_11_29_201900_create_transfer_window_versions.php | d8ce4a786450118e86043acc5c0f7f27fa4f1be7 | BODY_REVIEWED | up/down; owner/version/window constraints and guarded rollback (C71) |
| database/migrations/2026_11_29_202000_create_legacy_transaction_import_receipts.php | bbe164cda3d3305006c4e6ef5f54739fd23f7527 | BODY_REVIEWED | up/down encrypted owner/operation receipt, guarded rollback C72 |
| database/migrations/2026_11_29_202100_protect_legacy_linked_movements.php | 0aebf91c474d3a1c971af1c8dfaeb8fae0d5a2e0 | BODY_REVIEWED | up/down; UPDATE/DELETE legacy identity guard, no INSERT constraint C73 |
| database/migrations/2026_11_29_202200_create_legacy_transfer_review_requests.php | 47867e719bc25be2a56a95c6e1ccc66149e0f73e | BODY_REVIEWED | up/down encrypted review receipt owner/op PK and rollback guard C73 |
| database/migrations/2026_11_29_202300_create_legacy_transfer_quarantine.php | ba31e8d6a0c5bb836aa78bfda5d4075eb71d57bf | BODY_REVIEWED | up/down composite owned FKs, deferred review FK, guarded rollback C74 |
| database/migrations/2026_11_29_202400_guard_legacy_quarantine_lifecycle.php | 56911f7bc89e5a056eeb0426f22c9396c37c1cc9 | BODY_REVIEWED | up/down immutable holds, deferred group shape, inbound guard C74 |
| database/migrations/2026_11_29_202500_create_statement_revision_reviews.php | b4f038975cbf73e054611ae2e99ca8c444fb2917 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| routes/api.php | d87482ff1dc652332caf164e7d4593bf3eff43f0 | BODY_REVIEWED | v1 aggregator includes documents; child groups own middleware (C51 scoped static/assertion review, not complete acceptance) |
| routes/api/v1/ai.php | cd1dc851c81eb3fc0adb1e73121d59952714a884 | SYMBOL_INDEXED | post smart-capture |
| routes/api/v1/assets.php | 10138711aee002b4822dca583f9d2971e57d9524 | BODY_REVIEWED | auth/two-factor asset CRUD/crypto read (C70) |
| routes/api/v1/auth.php | cd97324037e6279d9238b11b323b6aff0289156f | BODY_REVIEWED | auth routes, me read only (C71) |
| routes/api/v1/documents.php | 8e802fee2d6e22e0a7d2522e13c38c580106adf4 | BODY_REVIEWED | GET/POST transfer-window and inherited private/auth/token/throttle (C71) |
| routes/api/v1/expenses.php | 33b7c3896421d11e32a609083a68448c55bdbe37 | SYMBOL_INDEXED | prefix expenses; post /car-expenses |
| routes/api/v1/exports.php | 6d94a8774148361300225215bf6db9ad2b90e8fb | BODY_REVIEWED | dossier auth/two-factor (C71) |
| routes/api/v1/goals.php | 0c56f36e701d9e663e8ce16b78d91f6fba5ae5eb | BODY_REVIEWED | goals/scenarios/projection routes auth:sanctum, two-factor (C67) |
| routes/api/v1/payslips.php | 26eb80bc939506d1d8ef676dc58ce36d4da4e0db | BODY_REVIEWED | auth/full token, no-store, upload throttle (C51 scoped static/assertion review, not complete acceptance) |
| routes/api/v1/reference.php | 84e273704168421449171d8eba8cdcca74b0c8ff | SYMBOL_INDEXED | prefix reference; get /tax-brackets; get /bank-profiles; get /insights |
| routes/api/v1/system.php | b4a5334b51ba815e3ec923ae8cf0473f6beac265 | BODY_REVIEWED | public version check only C72 |
| routes/api/v1/transactions.php | aa68ee08ded17791a8cb309fa90380987772d242 | TREE_INDEXED | C75 concurrent delta; semantic/runtime review pending |
| routes/channels.php | dd06eeeb041a1a5125e333bef1b2753d7696dc15 | SYMBOL_INDEXED | channel App.Models.User.{id} |
| routes/console.php | cd5289fd50123b8a977fa8962b629ef085c4797e | BODY_REVIEWED | scheduler everyFiveMinutes withoutOverlapping(10) for recovery (C66) |
| routes/web.php | 64b2b1a53daa5883de35c7bbc579d3368d48ec14 | SYMBOL_INDEXED | get / |
| tests/Feature/AIPrivacyTest.php | 97bcc4595e83fa587796c4d559dabe1d7e3c3e77 | BODY_REVIEWED | negative consent gate named PASS C71; not classification precedence |
| tests/Feature/AssetCryptoSearchTest.php | 750b82958cc5ce45f27e4adb7fb2ad19bf22e1b5 | SYMBOL_INDEXED | AssetCryptoSearchTest; test_it_returns_matching_coins_for_an_authenticated_user; test_it_requires_authentication |
| tests/Feature/AuthTest.php | 572ebc9648042e2526c682f942d4c68535ab6273 | BODY_REVIEWED | login/refresh/logout tests; no password recovery methods C72 |
| tests/Feature/CarExpenseTest.php | 46fae3646df4873217de30eabe013e262d5ad197 | SYMBOL_INDEXED | CarExpenseTest; test_it_stores_car_expense_via_api_v1; test_it_prevents_budget_overflow; test_other_users_and_unassigned_legacy_expenses_do_not_consume_budget |
| tests/Feature/CustodyReviewTest.php | 6b171c7197f737bf318b1befef9b906b07af4939 | SYMBOL_INDEXED | CustodyReviewTest; test_combined_statement_requires_explicit_independent_custody_review; Assertion calls: assertOk, assertUnprocessable, assertJsonPath, assertSame, assertDatabaseCount |
| tests/Feature/DocumentApiTest.php | 34d1d0c50c1c2ecc977ae794f3db4316ed7075b2 | BODY_REVIEWED | reviewed ownership/cache/retention/throttle assertions observed PASS (C51 scoped static/assertion review, not complete acceptance) |
| tests/Feature/DocumentClassificationTest.php | 600bd50329d1196fbc91a1a6111d17b1dd664b29 | SYMBOL_INDEXED | DocumentClassificationTest; unknown; test_manual_classification_preserves_evidence_and_requires_reprocessing; test_foreign_owner_cannot_classify |
| tests/Feature/DocumentDeduplicationConcurrencyTest.php | bf4f08a9e2edf5b3f75b260c6913fd308c166d9b | BODY_REVIEWED | C46 reviewed owner-scoped concurrent dedup and revision replay |
| tests/Feature/DocumentIngestionTest.php | 482b1bcc217d6bc0aff6be65b60c68a01a7fb9f2 | SYMBOL_INDEXED | DocumentIngestionTest; test_identical_uploads_are_idempotent_and_owner_scoped; test_changed_content_is_a_distinct_document; test_empty_upload_is_rejected |
| tests/Feature/DocumentIntakeAcceptanceTest.php | 3a197d79140d0fa33f773cbecdeaf2162f69fa69 | SYMBOL_INDEXED | DocumentIntakeAcceptanceTest; authenticate; test_content_mime_not_filename_controls_intake; test_csv_intake_preserves_original_bytes; test_png_intake_uses_actual_image_header; test_jpeg_intake_preserves_original_bytes; invalidFiles; test_invalid_content_is_not_persisted; test_upload_size_limit_is_enforced |
| tests/Feature/DocumentLifecycleTest.php | beb4acd1df1820927336197449839773219f2329 | SYMBOL_INDEXED | DocumentLifecycleTest; test_transition_is_audited_and_stale_state_is_rejected; test_cross_owner_transition_is_rejected; test_unverified_document_cannot_be_validated_by_processing_service; test_generic_transition_cannot_bypass_processing_or_review; Assertion calls: assertSame, assertDatabaseHas, expectException, assertDatabaseCount |
| tests/Feature/DocumentOcrIntegrationTest.php | 9e8f72ba1204dc711293dea61b57a3fbccc754df | BODY_REVIEWED | C46 reviewed raster OCR geometry/confidence/no auto confirmation |
| tests/Feature/DocumentParserRegistryIntegrationTest.php | 28ce680efa54bbb61d894aa977af62a1c50e9d21 | SYMBOL_INDEXED | DocumentParserRegistryIntegrationTest; test_container_registry_contains_all_builtin_types; test_tagged_extension_is_discovered_without_processing_service_changes; id; version; type; supports; parse; id; version; type; supports; parse |
| tests/Feature/DocumentPdfIntegrationTest.php | ebf5a0a626dc6777e6b72a87b539c94c543c91f0 | SYMBOL_INDEXED | DocumentPdfIntegrationTest; pdf; documents; test_pdf_reaches_review_without_posting; test_corrupt_pdf_fails_without_extraction_or_posting; test_original_and_extraction_are_encrypted_at_rest; Assertion calls: assertOk, assertJsonPath, assertDatabaseCount, assertUnprocessable, assertDatabaseHas, assertNotSame, assertStringNotContainsString, assertSame |
| tests/Feature/DocumentRecoveryCommandTest.php | 99551d9204fda75d86ac762a02d4892102bd58fb | SYMBOL_INDEXED | DocumentRecoveryCommandTest; test_command_expires_only_stale_attempts_and_is_idempotent |
| tests/Feature/DocumentRegistryAcceptanceTest.php | 3239d4f9fa4003a98d539fc27d31116e16a2aad0 | SYMBOL_INDEXED | DocumentRegistryAcceptanceTest; intake; test_competence_is_stored_as_unverified_metadata; test_expired_attempt_is_owner_and_revision_scoped_and_reprocessable |
| tests/Feature/DocumentRetryLimitTest.php | 531311fedea0830518dbc89d4454545bc83cca90 | SYMBOL_INDEXED | DocumentRetryLimitTest; test_three_failed_attempts_exhaust_document_budget; Assertion calls: assertSame, assertDatabaseCount |
| tests/Feature/DocumentReviewHistoryTest.php | a60ebb4e8de09d6ebf75c8a83d57231cbbc520e4 | SYMBOL_INDEXED | DocumentReviewHistoryTest; test_history_and_review_delta_are_owner_scoped; Assertion calls: assertOk, assertNotFound, assertJsonPath |
| tests/Feature/DocumentReviewWorkflowTest.php | ddcb95bd3c8ffcb1f49968a9e0e3efa367c437ca | SYMBOL_INDEXED | DocumentReviewWorkflowTest; intake; test_medical_evidence_can_be_reviewed_without_financial_posting; test_unknown_evidence_cannot_be_confirmed_and_reprocessing_keeps_history; test_other_owner_cannot_read_evidence |
| tests/Feature/DocumentTypedReviewTest.php | 42ed86cb647812be8cab6db7945a11cb4b82741e | SYMBOL_INDEXED | DocumentTypedReviewTest; test_corrected_medical_dates_preserve_original_and_reject_invalid_fields; Assertion calls: assertOk, assertUnprocessable, assertJsonPath, assertSame, assertStringNotContainsString, assertDatabaseCount |
| tests/Feature/EvidenceValuationServiceTest.php | c89e04e0adb938f3c444e3fa21cb061ef4dd62cc | BODY_REVIEWED | C60 body review; C61 both valuation preview tests observed PASS at ca39d86c904600be7de32c97f4eac7a7aa39b29d |
| tests/Feature/ExampleTest.php | 8364a84e2b7eea9f007e99a5d3333273fe30bf8a | SYMBOL_INDEXED | ExampleTest; test_the_application_returns_a_successful_response |
| tests/Feature/FinancialAuthorizationTest.php | faf7bb193f70a42020847ed1c4bd43d5e22466a4 | BODY_REVIEWED | test_limited_tokens_cannot_export_or_process_documents named PASS C71 |
| tests/Feature/FxEvidenceRegistryTest.php | 6e8ec6accd3b82c8bd48410517ec3b3aa830af2c | BODY_REVIEWED | C63 three FX test bodies reviewed and PASS |
| tests/Feature/LabelledDocumentReviewTest.php | 1715c3dd9b3b299df6543abc04964640a35db5a2 | SYMBOL_INDEXED | LabelledDocumentReviewTest; test_fixed_term_contract_requires_valid_end_date; Assertion calls: assertOk, assertJsonPath, assertUnprocessable, assertDatabaseCount |
| tests/Feature/LegacyCashFlowDossierTest.php | 05b3b2d90241a4a1dfa24d6016ff5d4c16b54060 | BODY_REVIEWED | test_dossier_uses_candidate_subtotals_and_does_not_claim_complete_cash_flow PASS C75 |
| tests/Feature/LegacyCashFlowListTest.php | 1d4db328506f07dbca9339fd5f3e54c32d37c969 | BODY_REVIEWED | two list/current state methods observed PASS C75 |
| tests/Feature/LegacyCashFlowPreviewTest.php | 95a20a3bea950e793384e91e1b1f914a06454975 | BODY_REVIEWED | two preview test bodies reviewed C74; runtime separately pinned |
| tests/Feature/LegacyImportApiTest.php | 3f30bebad3565b209606d61bad45eeeaf049e638 | TREE_INDEXED | C75 concurrent delta; semantic/runtime review pending |
| tests/Feature/LegacyLinkIntegrityTest.php | f666f41e93d80e27b16f32831b3c56d28f054b22 | BODY_REVIEWED | two direct SQL and cascade test methods PASS C73 |
| tests/Feature/LegacyTransferReviewTest.php | 02bfbd45208d225cfcab6dea7fb25c10e082a7ae | BODY_REVIEWED | quarantine and SQL guard test bodies reviewed C74; runtime separately pinned |
| tests/Feature/ObservationReconciliationApiTest.php | 7a6ebc6674785abff55cafca15840c2ca177b8da | BODY_REVIEWED | test_private_declared_observations_selection_review_and_fx_preview; C65 named PASS |
| tests/Feature/ObservationRegistryTest.php | bd4b9fc4b12205c95a38eb6c82aa33f96710d996 | BODY_REVIEWED | C59 two observation registry tests reviewed and PASS |
| tests/Feature/ObservationReviewTest.php | 51e2137174d3546a978643016b694cfc9d12ab5f | BODY_REVIEWED | C60 three review test bodies reviewed and PASS |
| tests/Feature/ObservationSelectionTest.php | ac225b901a309c1a087de7c57ede65437f1097e8 | BODY_REVIEWED | test_latest_withdrawn_stream_does_not_resurrect_older_source_values; C65 named PASS |
| tests/Feature/PayslipUploadTest.php | 6f3f54377d3f5a46c12524fda3a2bd165813f8f0 | SYMBOL_INDEXED | PayslipUploadTest; forbidAi; text; test_pdf_upload_enters_registry_without_ai_or_posting; test_text_upload_is_idempotent_and_does_not_require_ai_consent; test_missing_or_ambiguous_input_is_rejected; test_retired_direct_persistence_fails_closed; Assertion calls: assertStatus, assertJsonPath, assertSame, assertOk, assertDatabaseCount, assertUnprocessable, expectException |
| tests/Feature/PortfolioEvidencePreviewTest.php | 537bd1b6452f1d16b952385bb2b278bb140ddc05 | BODY_REVIEWED | C63 three portfolio test bodies reviewed and PASS |
| tests/Feature/ReconciliationConcurrencyTest.php | 791eb5f97ecd6102201c3d232189ae79b3dd8778 | BODY_REVIEWED | test_keyed_legacy_import_is_serialized_across_independent_processes PASS C73 |
| tests/Feature/ReverbAuthorizationTest.php | e98b9e56b483f466fcbe3d92508a9a3cfe9dac41 | BODY_REVIEWED | private channel auth test bodies reviewed C71; not push lifecycle |
| tests/Feature/ReverbHttpAuthorizationTest.php | e24e717920ee2fd6ded648e9c5ded78ed3f40276 | BODY_REVIEWED | HTTP channel auth tests reviewed C71; not push lifecycle |
| tests/Feature/ReviewedPayslipImportTest.php | f151ef8480cb165d91368f6186a82730b75d4553 | BODY_REVIEWED | explicit import current confirmed revision, idempotency, no ledger rows, stale/foreign rejected; CI 46306392288 (C52 scoped body/assertion evidence, not full acceptance) |
| tests/Feature/ReviewedSalaryPayrollLinkTest.php | f531fbbccd55c4aba827c7268afccce6ee079ba3 | BODY_REVIEWED | C59 two payroll link tests reviewed and PASS |
| tests/Feature/SalaryObligationRegistryTest.php | d8eab511ec799e9987ea6dbea782f7c4d8748d4b | BODY_REVIEWED | two obligation revision/employment tests named PASS C71 |
| tests/Feature/SalaryReceiptAllocationTest.php | 87780c66985afc8ae561e16c5c871dfce1389e36 | BODY_REVIEWED | late partial and private salary API tests named PASS C71 |
| tests/Feature/StagedTransferReconciliationTest.php | a12569cefe4a6e05f9742885d34904a6e9871e0f | BODY_REVIEWED | three named owner window/manual authorization/residual invalidation methods PASS (C71) |
| tests/Feature/StatementCompletenessServiceTest.php | 815ab26bb58aa6bce0913199ac728c7ccb5f2fbc | BODY_REVIEWED | C57 three completeness tests PASS |
| tests/Feature/StatementCorrectionReviewTest.php | 25204041bfd1552b281a599c14df438d59bcffd1 | SYMBOL_INDEXED | StatementCorrectionReviewTest; test_statement_corrections_require_full_reconciliation_and_preserve_original; Assertion calls: assertOk, assertUnprocessable, assertJsonPath, assertSame, assertDatabaseCount |
| tests/Feature/StatementImportApiTest.php | ba84eea4cf6ff6aaff4249252a24372c1463e1af | BODY_REVIEWED | test_private_import_replay_and_current_revision_coverage; test_reconciliation_run_and_history_api_is_private_bounded_and_replayable; C65 named PASS |
| tests/Feature/StatementImportApplicationTest.php | 54019e56ab69532f38377d9bef1981fc4a5e54e7 | TREE_INDEXED | C76 concurrent delta; semantic/runtime review pending |
| tests/Feature/StatementImportConcurrencyTest.php | 7a724f3182fc49fd773d62d0a0fb5f2f0d89e512 | BODY_REVIEWED | independent PostgreSQL workers replay and overlap, cleanup; PASS at f79b1a2 (C53 scoped evidence) |
| tests/Feature/StatementOverlapReviewTest.php | 71dd41b2102a429c769630758282b89d7e6cb47e | BODY_REVIEWED | four named lineage substitution/encrypted mismatch/multi-overlap/cycle tests observed PASS C76 |
| tests/Feature/SystemSecurityTest.php | 5fec8bc5949028653d654a05a31ab391862505db | BODY_REVIEWED | two route removal tests PASS C72 |
| tests/Feature/TransactionRepositoryTest.php | 927952da78a1e4e2c231e3d2ca7d422b8436e6e8 | TREE_INDEXED | C72 concurrent delta; semantic/runtime review pending |
| tests/Feature/TransactionTransferMatchingServiceTest.php | ed20b0b89edd367ad72707791d0eacd73a429e0d | BODY_REVIEWED | test_inbound_only_historical_link_prevents_automatic_reuse PASS C73 |
| tests/Support/concurrent_document_upload.php | c8b792f3086016163d429b1f06757ace90a00428 | SYMBOL_INDEXED | No named declaration matched; support script |
| tests/Support/concurrent_reconciliation.php | de9aae5ad3ff6283b594c84ff07ec51ed0357b5c | BODY_REVIEWED | guarded test-only independent worker including legacy_import C73 |
| tests/Support/concurrent_statement_import.php | cea195056b741ecebf734540f7726dcac7dfa744 | BODY_REVIEWED | test-only worker checks isolated PostgreSQL DB and advisory barrier (C53 scoped evidence) |
| tests/Support/document-resource-probe.c | 3c343da49d84b724c1a42fbd2df16da4e8e258c5 | SYMBOL_INDEXED | No named declaration matched; structural review required |
| tests/Support/statement_queue_worker.php | bfc1da5d0cd45ed9dc65d3cfdb42e014b84dc831 | BODY_REVIEWED | guarded test-only independent queue:work --once on database queue (C67) |
| tests/TestCase.php | 8be765259832ef3629ff439b298c57d92b1bd66a | SYMBOL_INDEXED | TestCase; refreshApplication |
| tests/Unit/AssetCryptoPriceServiceTest.php | 71712b52f704319c0d98c22b38b32e75770d9dd9 | BODY_REVIEWED | cache/unknown price tests reviewed; named PASS C68 historical pin |
| tests/Unit/BancoPostaPositionedTest.php | ba89746c67202cb4f38e9c98f5dcfb422d5eb3c4 | BODY_REVIEWED | C46 reviewed positioned pages/printed totals |
| tests/Unit/BondOpportunityScreenServiceTest.php | 7f777bc51c33a238b015212efa9d5cbd4a45b240 | BODY_REVIEWED | horizon/stale/unverified/spread screen PASS at fb1021b (C53 scoped evidence) |
| tests/Unit/DatedArbitrageComparatorTest.php | c7701a272a5fd16478f9b4ea8487e7dda6ed6a11 | BODY_REVIEWED | dated alternatives/loan fees/disbursement mismatch tests reviewed, named PASS C68 historical pin |
| tests/Unit/DebtCarryCoverageServiceTest.php | a6e9113df0946f3df0e3fb6f62336c014c0f8f00 | BODY_REVIEWED | three debt coverage test bodies reviewed C70 |
| tests/Unit/DecisionDisciplineGateTest.php | 605fb8e3790a3b55954c3f81d8c512829330d337 | SYMBOL_INDEXED | DecisionDisciplineGateTest; base; policy; test_near_high_alone_does_not_block_documented_strategy; test_unplanned_hyped_order_requires_cooling_off; test_elapsed_cooling_off_requires_other_checks_still; test_concentration_policy_blocks_trade; test_invalid_policy_fails_closed |
| tests/Unit/DelimitedStatementParserTest.php | bafc1474d8926974ec469d9ac71bd83a1ca6d202 | SYMBOL_INDEXED | DelimitedStatementParserTest; test_bancoposta_preserves_repeated_rows_across_pages; test_broker_fractional_trade_is_not_ordinary_expense; test_unsupported_layout_fails_closed |
| tests/Unit/DocumentProcessResourceTest.php | 45bacad5323a92ed026ea12f1f14086d4cadc6fa | SYMBOL_INDEXED | DocumentProcessResourceTest; test_linux_resource_limits_are_applied_to_child; Assertion calls: assertSame |
| tests/Unit/DocumentTypeDetectorTest.php | 61cf07eed1554036c511cf1ce7581eb79508a3fd | SYMBOL_INDEXED | DocumentTypeDetectorTest; test_payslip_is_a_candidate_not_verified_data; test_ambiguous_document_stays_unknown; test_unrecognized_or_invalid_text_stays_unknown; test_broker_cash_statement_with_balances_is_not_mistaken_for_bank; test_bancoposta_statement_is_bank; test_conflicting_issuers_remain_ambiguous; test_explicit_contract_fields_are_recognized_without_job_title; test_contract_signals_without_heading_do_not_classify; Assertion calls: assertSame, assertTrue, assertCount |
| tests/Unit/ExampleTest.php | 5773b0ceb771e176520d5a9c1efe5e918878318d | SYMBOL_INDEXED | ExampleTest; test_that_true_is_true |
| tests/Unit/FinancialArbitrageEnginesTest.php | 7d7f5458baa88a24699daa88cf0d8a742c5d3644 | BODY_REVIEWED | coupon/bollo and dated coupon builder assertions PASS C72; support only for BR-15 |
| tests/Unit/FinancialScenarioServiceTest.php | 3fd08564d3d7d92469f4693a49083e9027723164 | SYMBOL_INDEXED | FinancialScenarioServiceTest; setUp; test_snapshot_excludes_receivables_and_locked_positions_from_liquidity; test_rule_is_checked_immediately_and_at_each_month; test_future_expense_causes_later_breach; test_zero_rate_mortgage_reimburses_only_capital; test_fixed_rate_mortgage_closes_balance_and_separates_interest |
| tests/Unit/FinancingInvestmentArbitrageStrategyTest.php | afbbd33af0f80e8a4b3fa65c1545d51e56d0939a | BODY_REVIEWED | registry dispatch/unknown key plus scoped cashflow tests, named PASS C68/C69 |
| tests/Unit/LabelledCorrectionValidatorTest.php | d04fc888ae8987d4254c644c37e5c6bc31304411 | SYMBOL_INDEXED | LabelledCorrectionValidatorTest; test_ocr_loan_requires_explicit_confirmation_of_present_fields; test_tax_year_requires_integer_and_valid_range; Assertion calls: assertSame, expectException |
| tests/Unit/LabelledFinancialDocumentParserTest.php | 81316c933867112700176afb2ae2c4d623925490 | BODY_REVIEWED | tax certificate and conflicting amount methods PASS C72 |
| tests/Unit/LocalOcrTest.php | dc1db0f6edc61f4e8ec0fbafc36e79c4493018d4 | SYMBOL_INDEXED | LocalOcrTest; test_local_ocr_reads_synthetic_page_with_coordinates; test_invalid_image_is_rejected; test_native_text_is_not_replaced; test_process_output_limit_is_enforced; test_native_process_does_not_inherit_application_secrets; test_native_sandbox_denies_private_files_and_network; Assertion calls: assertStringContainsString, assertNotEmpty, assertGreaterThan, assertTrue, expectException, assertSame |
| tests/Unit/MedicalCertificateParserTest.php | ebc98b45e074e908be7c691e888441ac9742780e | SYMBOL_INDEXED | MedicalCertificateParserTest; test_registry_selects_medical_adapter_and_minimizes_extraction; test_missing_invalid_or_conflicting_dates_are_not_invented; test_registry_does_not_select_parser_if_a_page_needs_ocr |
| tests/Unit/OpportunityQualificationServiceTest.php | 23f02c4c3a0c824dc2d6f69fe56b4d7a796111a3 | BODY_REVIEWED | four qualification tests reviewed and named PASS C68 historical pin |
| tests/Unit/PayslipDocumentParserTest.php | 0d7b7f2aef4cf6e3c05ff1f924615fdb1f7ca26a | SYMBOL_INDEXED | PayslipDocumentParserTest; test_explicit_values_remain_separate_from_computed_net; test_missing_and_conflicting_fields_remain_null; test_explicit_zero_is_preserved_and_mismatch_is_reported; test_extended_fields_preserve_units_zero_and_annual_scope; test_conflicting_or_malformed_optional_quantities_are_not_invented; Assertion calls: assertSame, assertContains, assertNull |
| tests/Unit/PdfExtractionTest.php | 693822da6a7b7ccb74b74c8658bb09cc0e879c35 | SYMBOL_INDEXED | PdfExtractionTest; test_page_order_and_missing_text_are_preserved; test_invalid_binary_is_rejected; test_real_synthetic_multipage_pdf_is_extracted |
| tests/Unit/PdfTextExtractionServiceTest.php | 09bec072dcb531e230b751590e7a80d87c17d77b | SYMBOL_INDEXED | PdfTextExtractionServiceTest; test_it_extracts_text_from_a_real_pdf; test_it_throws_when_the_pdf_has_no_extractable_text; test_it_throws_on_a_file_that_is_not_a_valid_pdf |
| tests/Unit/PopplerPdfExtractorTest.php | 9e5baa9f6eab917e19aa20762ce8d2eebbb284e2 | SYMBOL_INDEXED | PopplerPdfExtractorTest; test_positioned_rows_and_page_order; test_blank_page_is_preserved_for_ocr; test_corrupt_pdf_fails_closed; test_password_protected_pdf_is_rejected; test_subprocess_timeout_is_enforced |
| tests/Unit/PortfolioSnapshotServiceTest.php | 77da4e9700a2d98a10cbe5e6e3865645b4986a77 | BODY_REVIEWED | three portfolio summary/reserve/currency methods PASS C72 |
| tests/Unit/ReconciliationFoundationTest.php | bba8af12375f8c9f77f2b4d18b3334df4fc66db6 | BODY_REVIEWED | Four DTO-level tests: late evidence cutoff, exact amount and zero, foreign evidence, digest; observed passing CI (cycles 47–49, scoped evidence; not full contract acceptance) |
| tests/Unit/ReverbConfigurationTest.php | 78190cd008d248c34288c57f90f3f4d728c52b71 | BODY_REVIEWED | C61 ReverbConfigurationTest body reviewed, explicit origin filtering/empty list; runtime assertion not individually checked |
| tests/Unit/SalaryReconciliationServiceTest.php | cf99adcc587ae144a7b0446fe79af9cb3b29f593 | BODY_REVIEWED | unknown due and overdue coverage tests named PASS C71 |
| tests/Unit/StatementCoverageServiceTest.php | d075f900f2b85cc61cea5c2f84e9f4f7c34a29ad | BODY_REVIEWED | Four interval tests: quarter/arbitrary overlap, inclusive gaps, absent source, invalid date; observed passing CI (cycles 47–49, scoped evidence; not full contract acceptance) |
| tests/Unit/StatementReconciliationServiceTest.php | 68efe20e9cf84972469e1db48cae01df875e4f21 | BODY_REVIEWED | test_explicit_simulation_window_and_unmatched_declared_transfer; named PASS (C71) |
| tests/Unit/StatementValidatorTest.php | c9496a8ae2e0f1f2402dc675cd67149d442e875d | BODY_REVIEWED | C46 reviewed exact arithmetic and repeated rows, missing opening and chronology |
| tests/Unit/TradeRepublicCustodyLayoutTest.php | 3cbebf6dd4c9f7fa18bb911767a8ac2caa6caa45 | SYMBOL_INDEXED | TradeRepublicCustodyLayoutTest; pdf; test_generated_pdf_keeps_custody_separate_from_cash; test_inconsistent_custody_total_fails_closed; Assertion calls: assertTrue, assertSame, assertCount, assertContains, expectException |
| tests/Unit/TradeRepublicPositionedTest.php | 311039db384dbee43ece1add7602b167bf39b0da | BODY_REVIEWED | C46 reviewed fractional quantities, running balances, custody rejection |
| tests/Unit/TradingFoundationTest.php | 804db5d5daf6cb22acdb791da7aa2bed18da2c1e | BODY_REVIEWED | four trading foundation test bodies inspected C69 |
| tests/Unit/TransferMatchingPolicyTest.php | 963646c6c0b17a7a2260e071efc10fd7e1a52511 | BODY_REVIEWED | five scoped tests PASS CI 46307685735 (C54 scoped body/assertion evidence) |
| tests/Unit/WealthProjectionServiceTest.php | 3b22407c1cf253e92f715a0ac0c8a9e41598ba4e | BODY_REVIEWED | five scoped nominal forecast assertions observed PASS C67 |

Total: 282 files. Initial tree inventory only.

Cycle 29 symbol increment: 18 FinancialPlanning files indexed; declaration names only, not full behavior review.

Cycle 30 document symbol increment: 18 files; declaration names only.

Cycle 30 service symbol increment 2: 18 files; declaration names only.

Cycle 30 service/trading symbol increment 3: 14 files; declaration names only. Current inventory row counts: {"TREE_INDEXED":214,"SYMBOL_INDEXED":68}.

Cycle 31 contract/data symbol increment 1: 18 files; declaration names only.

Cycle 31 contract/data symbol increment 2: 18 files; declaration names only.

Cycle 31 model/repository symbol increment 3: 18 files; declaration names only.

Cycle 31 final repository increment: 4 files; all 58 contract/data/model/repository files symbol-indexed. Current row counts: {"TREE_INDEXED":156,"SYMBOL_INDEXED":126}. Declaration names only; properties, validation rules, SQL constraints and method behavior require separate review.

Cycle 32 HTTP symbol increment 1: 18 files; declaration names only.

Cycle 32 HTTP symbol increment 2: 18 files; declaration names and literal route fragments only.

Cycle 32 HTTP symbol increment 3: 11 files; declaration names and literal route fragments only. Current inventory counts: {"TREE_INDEXED":109,"SYMBOL_INDEXED":173}. Route groups, dynamic registration, authorization behavior and validation constraints require separate review.

Cycle 33 migration increment 1: 18 files; literal schema declarations only, including up/down operations; chained modifiers and actual database constraints not certified.

Cycle 33 migration/config increment 2: 18 files. Config keys and environment variable names only; no values or credentials retained. Schema declarations are static, not applied schema evidence.

Cycle 33 infrastructure increment 3: 18 files; static declarations only.

Cycle 33 final increment: 5 files. All 232 non-test files indexed at original pinned snapshot; remaining 50 test/support files. Counts: {"SYMBOL_INDEXED":232,"TREE_INDEXED":50}. Static extraction does not establish applied schema, chained constraints, config values or effective authorization.

Cycle 34 test increment 1: 18 files; declaration names only, not assertion verification or execution.

Cycle 34 test increment 2: 18 files; declaration names only, not assertion verification or execution.

Cycle 34 final test increment: 14 files; inventory counts {"SYMBOL_INDEXED":282}. 50 test/support files and 175 test_-prefixed declaration occurrences; this excludes attribute-only or dynamically generated tests and does not count parameterized executions. All pinned files indexed; current HEAD delta, assertions, semantic evidence and execution remain separate gates.

## Test-to-rule candidate index
Names and prior domain audits support candidate associations only. A link does not establish assertion coverage or pass status; legacy behavior tests may contradict proposed requirements (notably transfer ambiguity and immediate payslip persistence). Unlinked rules require targeted assertion review, not automatic absence claims.

| Test/support path | Candidate rule IDs | Status |
|---|---|---|
| tests/Feature/AIPrivacyTest.php | LMF-19 MOB-07 | CANDIDATE_BY_DECLARATION |
| tests/Feature/AssetCryptoSearchTest.php | BR-09 LMF-14 MOB-05 | CANDIDATE_BY_DECLARATION |
| tests/Feature/AuthTest.php | MOB-01 MOB-02 MOB-04 MOB-05 | CANDIDATE_BY_DECLARATION |
| tests/Feature/CarExpenseTest.php | BR-08 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentApiTest.php | LMF-01 DOC-05 MOB-05 MOB-06 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentClassificationTest.php | LMF-01 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentDeduplicationConcurrencyTest.php | LMF-01 DOC-05 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentIngestionTest.php | LMF-01 DOC-05 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentIntakeAcceptanceTest.php | LMF-01 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentLifecycleTest.php | LMF-01 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentParserRegistryIntegrationTest.php | LMF-01 LMF-02 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentPdfIntegrationTest.php | LMF-01 DOC-01 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentRecoveryCommandTest.php | LMF-01 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentRegistryAcceptanceTest.php | LMF-01 DOC-05 | CANDIDATE_BY_DECLARATION |
| tests/Feature/DocumentReviewWorkflowTest.php | LMF-01 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Feature/ExampleTest.php | — | INFRASTRUCTURE_OR_SMOKE |
| tests/Feature/FinancialAuthorizationTest.php | MOB-05 MOB-06 BR-04 BR-18 | CANDIDATE_BY_DECLARATION |
| tests/Feature/PayslipUploadTest.php | LMF-03 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Feature/SystemSecurityTest.php | MOB-05 PL-01 | CANDIDATE_BY_DECLARATION |
| tests/Feature/TransactionRepositoryTest.php | BR-01 BR-04 BR-05 LMF-07 | CANDIDATE_BY_DECLARATION |
| tests/Feature/TransactionTransferMatchingServiceTest.php | BR-05 | CANDIDATE_BY_DECLARATION |
| tests/Support/concurrent_document_upload.php | — | INFRASTRUCTURE_OR_SMOKE |
| tests/TestCase.php | — | INFRASTRUCTURE_OR_SMOKE |
| tests/Unit/AssetCryptoPriceServiceTest.php | BR-09 LMF-14 | CANDIDATE_BY_DECLARATION |
| tests/Unit/BancoPostaPositionedTest.php | DOC-01 DOC-02 LMF-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/BondOpportunityScreenServiceTest.php | PL-02 LMF-14 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DatedArbitrageComparatorTest.php | PL-02 BR-10 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DebtCarryCoverageServiceTest.php | PL-02 BR-10 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DecisionDisciplineGateTest.php | PL-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DelimitedStatementParserTest.php | DOC-02 DOC-03 DOC-04 DOC-05 LMF-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DocumentProcessResourceTest.php | DOC-01 | CANDIDATE_BY_DECLARATION |
| tests/Unit/DocumentTypeDetectorTest.php | LMF-01 | CANDIDATE_BY_DECLARATION |
| tests/Unit/ExampleTest.php | — | INFRASTRUCTURE_OR_SMOKE |
| tests/Unit/FinancialArbitrageEnginesTest.php | PL-02 BR-15 | CANDIDATE_BY_DECLARATION |
| tests/Unit/FinancialScenarioServiceTest.php | PL-02 BR-10 BR-11 LMF-16 | CANDIDATE_BY_DECLARATION |
| tests/Unit/FinancingInvestmentArbitrageStrategyTest.php | PL-02 BR-13 | CANDIDATE_BY_DECLARATION |
| tests/Unit/LabelledFinancialDocumentParserTest.php | LMF-01 LMF-13 PL-03 | CANDIDATE_BY_DECLARATION |
| tests/Unit/LocalOcrTest.php | DOC-01 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Unit/MedicalCertificateParserTest.php | LMF-01 LMF-13 | CANDIDATE_BY_DECLARATION |
| tests/Unit/OpportunityQualificationServiceTest.php | PL-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/PayslipDocumentParserTest.php | LMF-03 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Unit/PdfExtractionTest.php | DOC-01 | CANDIDATE_BY_DECLARATION |
| tests/Unit/PdfTextExtractionServiceTest.php | DOC-01 DOC-07 | CANDIDATE_BY_DECLARATION |
| tests/Unit/PopplerPdfExtractorTest.php | DOC-01 | CANDIDATE_BY_DECLARATION |
| tests/Unit/PortfolioSnapshotServiceTest.php | BR-09 BR-11 LMF-15 LMF-16 | CANDIDATE_BY_DECLARATION |
| tests/Unit/StatementReconciliationServiceTest.php | BR-05 LMF-07 | CANDIDATE_BY_DECLARATION |
| tests/Unit/StatementValidatorTest.php | LMF-02 DOC-02 DOC-03 DOC-05 | CANDIDATE_BY_DECLARATION |
| tests/Unit/TradeRepublicPositionedTest.php | DOC-03 DOC-04 LMF-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/TradingFoundationTest.php | PL-02 | CANDIDATE_BY_DECLARATION |
| tests/Unit/WealthProjectionServiceTest.php | BR-12 LMF-16 | CANDIDATE_BY_DECLARATION |

46 files linked to 35 distinct canonical IDs; 4 infrastructure/smoke files. Remaining 30 IDs have no direct candidate in this index. PostgreSQL 17 acceptance only; historical SQLite evidence retained separately.

Cycle 44 delta increment 1 at 15021df003a3a9bbf2f941dd5825790ecab0d920: 16 paths updated; historical snapshot remains in Git; declaration names only, no new semantic acceptance.

Cycle 45 delta increment at 15021df003a3a9bbf2f941dd5825790ecab0d920: 16 paths updated; static declarations and assertion call names only.

Cycle 45 third delta batch at 15021df003a3a9bbf2f941dd5825790ecab0d920: 16 paths updated; static declarations, route fragments and assertion call names only.

Cycle 45 final delta batch at 15021df003a3a9bbf2f941dd5825790ecab0d920: 9 paths updated. Validation: 303/303 exact path/blob matches (subject to residual count 0), 0 extra paths, 0 duplicate rows. Structural inventory complete for pinned tree. Assertion call names are not verified behavior. Earlier snapshot references are historical; candidate test associations need refreshing independently.

## Cycle 49 — current backend delta

At 77ab7b6163f3e1c84c39777ffd58a4a1290eab77, 314 scoped files, 303 unchanged, 11 added, none removed or modified since cycle 46. Exact path/blob set validated against untruncated tree. Added P2 symbols reviewed in cycles 47–49; test logs 46303866109 and 46304534153 observed; no posting/persistence/authorization/completeness certification. See P0_11_RESIDUAL_INTAKE.md for source gates.

## Cycle 50 — shared contract body evidence

18 current indexed source bodies reviewed; path and SHA unchanged; 314 indexed files retained. See traceability and residual intake cycle 50. No full implementation acceptance inferred. Historical source variants are not indexed as current files.

## Cycle 51 — security and persistence boundary

39 indexed current bodies reviewed, path/blob unchanged, plus bootstrap/app.php 3ddaa0f19772fe0caae3590cdc2b507177a87e1d outside inventory scope and two historical variants. 314 paths retained. Evidence and limitations in traceability and acceptance C51; no application changes.

## Cycle 52 — payroll semantic boundary

Five current indexed entries refreshed with scoped body/assertion evidence, paths and SHA unchanged; 314 indexed files retained. Current P2 DTO and interval evidence rechecked; no historical source body fetched. See traceability C52.

## Cycle 53 — valuation and concurrent P2 increment

Pinned f79b1a245b7dbd5016ad7b5a1669b9536e252313; 325 paths (313 unchanged, one modified route, eleven added), exact path/blob set validated against tree. 14 unchanged market/valuation/test bodies plus 12 changed/added P2 bodies reviewed, with test application delta reread at final SHA. CI 46307300022 covers current staging, API and concurrency. No complete acceptance.

## Cycle 54 — transfer policy increment

Pinned 986e4f8c50980dcb5c8bbd51f9b8c9ad6fa15aec; 329 paths, 324 unchanged, four added, one modified; exact path/blob set validated. Five changed/added bodies reviewed, five new scoped tests observed PASS; no persistence or full package acceptance.

## Cycle 55 — C54 recovered and overlap/transfer evidence

Code/test pin 4edb723b04d025c791ab3c3f90d4f42c4d9b22d4; publication parent 4edb723b04d025c791ab3c3f90d4f42c4d9b22d4. 335 exact current paths, 6 added since verified C54 inventory, six independently reviewed, any extra additions indexed only. No path/SHA removal. C54 test evidence remains pinned to 986e4f8c50980dcb5c8bbd51f9b8c9ad6fa15aec. No full package acceptance.

## Cycle 58 — current canonical inventory

Exact current scope pinned f0c9443e573b88c82aa9b9fcacd5c2a681b3a0a6: 356 paths, 13 changed, 21 added since C55, no removal. 16 changed/new paths indexed only, 23 entries refreshed with matching-blob scoped evidence from C46/C56–58. Runtime test pin 854ea4c3bdc6b3e0a2ea28b30985994c12cb1a5d, CI 46309652931. Later concurrent bodies not certified merely by indexing. Outside scope: bootstrap/app.php 9e509c53993c8d5df82ac2124d91742df633b360 reviewed at tested pin (broadcast middleware); security scripts/workflows and runtime config changes remain owner review obligations. No full semantic acceptance or historical privacy certification.

## Cycle 59 — salary and observation registry inventory

Exact path/blob scope at 65e729243f6da8af4dfb3fd500982b982fa4879e: 364 paths, 1 changed and 8 added since prior main inventory, 9 entries refreshed with C59 reviewed blob evidence, 4 concurrent delta entries path-only. Test pin 3a32c9b3cb8d049cca109288a7214598a292bc73, CI 46310500476 job 141495571052: 270 passed, 1190 assertions, one notice, PostgreSQL 17.12. Reviewed nine source/test/migration bodies, plus unchanged retention guard; reviewed bodies that have subsequently changed do not transfer their evidence to new SHA. Current path-level indexing not full parity.

## Cycle 60 — observation selection and valuation preview

Exact path/blob scope at ca39d86c904600be7de32c97f4eac7a7aa39b29d: 369 paths, 1 changed, 5 added, 9 entries refreshed with C60 body review, 0 concurrent delta entries path-only. Runtime evidence pin 1e913f989a1f25787cfec4269e8f4466e995ef26; preview bodies pinned ca39d86c904600be7de32c97f4eac7a7aa39b29d, CI 46311213634 still running at review. Body review is not runtime or full rule certification.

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

## Cycle 63 — document/reconciliation method links and directional FX/portfolio preview

Evidence pin e0560241e8eeaf4542478bb1c30a092486bbf59f; publication parent 17e860267cc3f3716aa90fb31b35771dd635c8ee. CI [46314328907](https://github.com/Rhaegal222/VaultFlow/actions/runs/46314328907), job 141507622051 at e0560241e8eeaf4542478bb1c30a092486bbf59f: 288 passed, 1335 assertions, one notice, PostgreSQL 17.12. FxEvidenceRegistryTest (6e8ec6accd3b82c8bd48410517ec3b3aa830af2c) direction scope/historical withdrawal, position conversion round once/oldest date, zero rate rejection; PortfolioEvidencePreviewTest (537bd1b6452f1d16b952385bb2b278bb140ddc05) exact aggregation/unknown/signed exposure, empty/zero/duplicate scope, exact ratio just above tie. All six named tests observed PASS. Privacy prevention 46314328792 success; prior QA runs 46314243494 and 46314243492 success. No tests newly executed by QA.

C63-01 (P2-C06/P4-C01): FX now explicit directional revision with dual cutoffs, no inverse or implicit one, exact multiplication and declared-only provenance. Reviewed closing statement preview still does not convert. Independent provider authority, source-wide ranking/conflict, authoritative scale/freshness and source identity remain gates; stale declared FX still produces labelled estimate. C63-02 (P2-C06/P3-C09/CON-11): portfolio rejects duplicate asset UUID, not duplicate economic exposure across distinct IDs (cash/custody/receivables); caller scope is not authoritative, qualified and portfolio_complete explicitly false. Known-subset reliability must not be presented as complete coverage; explicit tests of conflict-tier precedence, mixed basis, foreign asset, exact tie and scale/range bounds remain. C63-03 (P1 DOC-01/02/03/04): Poppler checks finite, ordered bounded coordinates but does not explicitly compare each word box to its own page bounds; require representative boundary/fail-closed tests before extending supported layouts. Native geometry and OCR pixel evidence remain separate. Custody split is a dedicated dated EUR snapshot, not cash; verify supported custody tests and unknown mixed layouts independently, no inference from parser presence. C63-04 (P2-C04/C02): explicit transfer and salary allocation use common owner/document locks and service lineage checks; no new independent concurrency or historical reconstruction evidence. Existing C55/C58/C59 obligations remain. Findings are static acceptance obligations, not reproduced bugs.

12 additional direct scoped rule chains (nine P1, BR-05/DOC-09/LMF-04 P2), supplement C62 four chains: 16/65 detailed chains recorded, not rule completion. DOC-08 extension recorded. Eight newly inspected P1 bodies, six FX/portfolio source/migration/test bodies; other previously reviewed chains reuse pinned evidence, some method signatures cross-checked, not exhaustive new audit. Inventory 378 exact current paths, {"SYMBOL_INDEXED":210,"BODY_REVIEWED":164,"TREE_INDEXED":4}, 14 entries refreshed, 3 changed, 4 added, 4 concurrent path-only delta. Historical source locators from catalog; no raw sensitive history retrieved. 65 IDs/38 packages unchanged, 52 PARTIAL, 8 ABSENT, 3 DIVERGENT, 2 DEFECTIVE; acceptance 34 partial-reviewed, 9 candidate-only, 22 no direct candidate. 1726 original residual IDs/349 conditional gates retained; no semantic residual removal. P0.11.01/.03/.08 completed known scope; .02 remains PARTIAL, 3/10 baseline complete; CONTINUOUS active. No application changes, new tests, deployment or new product decisions. Next C64: trace P3 ledger/period/recurrence/budget/debt and analytics authority, identify absent vs supporting implementations and explicitly assign acceptance gaps; review concurrent P2 increment.

### C63 concurrent publication checkpoint

Prepared QA commit 3b9bbeb07332f89686dd8c62d2fd130ee3d54b66, evidence pin e0560241e8eeaf4542478bb1c30a092486bbf59f; publication parent 45aa16e9fd4467e3815cadc6053f8d05b6da5e06. Current inventory 381 exact path/blob pairs, {"SYMBOL_INDEXED":210,"BODY_REVIEWED":164,"TREE_INDEXED":7}; 1 changed and 3 added since prepared inventory, indexed only. Historical tested versions and 16 scoped rule chains retained; new versions not semantically or runtime certified. No other session documents overwritten.


## Cycle 65 — exact inventory reconciliation

Pinned defb010212acef78d0f22d8c20b8a572449b8a1f, untruncated tree. 385 unique scoped paths; 4 added, 4 changed, 0 removed relative to C63 381 paths. {"SYMBOL_INDEXED":210,"BODY_REVIEWED":170,"TREE_INDEXED":5}; 13 exact reviewed blobs refreshed with scoped C64/C65 evidence; prior historical assertions remain in their pinned registers. All row paths and hashes checked against the Git tree; concurrent unreviewed changes are TREE_INDEXED only. No test execution or parity promotion. CI evidence at defb010212acef78d0f22d8c20b8a572449b8a1f is distinct from this inventory pin.


### C65 concurrent publication checkpoint

Pinned 91248f531d0bcda7c338fc6dbeaefcef42adf5ce; 390 unique exact scoped paths, 5 added, 2 changed, 0 removed after initial C65 inventory. {"SYMBOL_INDEXED":209,"TREE_INDEXED":11,"BODY_REVIEWED":170}. Concurrent delta indexed only; no semantic/runtime acceptance. Earlier evidence pin defb010212acef78d0f22d8c20b8a572449b8a1f remains authoritative for six named methods. Changed files require new body review before reusing prior acceptance.


## Cycle 66 — recovery/concurrency body review and concurrent relational delta

Pinned f9246dff553cc407de173d56b55d2670ae81061c; untruncated tree, 392 unique exact path/blob pairs; 2 added, 3 changed, 0 removed relative to C65. {"SYMBOL_INDEXED":209,"BODY_REVIEWED":177,"TREE_INDEXED":6}; 9 matching exact blobs refreshed with scoped semantic evidence. Seven named test methods observed PASS at 7a9aec97ec882b5b7257a627c9e0cab096e30d4c, CI 46315874460/job 141512500117; concurrent relational migration/tests inspected at 002564485cd23083558eef968666f4865de92a3b but its CI not yet verified. No full parity promotion. Unknown newer versions remain path-only.


## Cycle 67 — migration regression, queue transport and P4 projection review

Pinned c2416a57d57341fa6cce77babf4eff89a1442d6a; untruncated tree, 393 unique exact path/blob pairs; 1 added, 5 changed, 0 removed relative to C66. {"SYMBOL_INDEXED":198,"BODY_REVIEWED":187,"TREE_INDEXED":8}; 15 matching exact blobs refreshed with scoped semantic evidence. CI 46316377894/job 141514088337 at efd8314f1c049a9ab0699264792e0dc7e0b019b7 passed 304 tests/1622 assertions after migration regression; prior CI 46316104306 failed. Later concurrent versions remain path-only unless exact body evidence exists; no runtime certification inferred. No parity promotion.


## Cycle 68 — transfer review and valuation/opportunity authority

Pinned 0191a6f73fb746bf5852f2b37ed6508c0e536205; untruncated tree, 395 unique exact path/blob pairs; 2 added, 4 changed, 0 removed relative to C67. {"SYMBOL_INDEXED":192,"BODY_REVIEWED":196,"TREE_INDEXED":7}; 13 matching exact blobs refreshed with scoped semantic evidence. CI 46316516730/job 141514525346 at c2416a57d57341fa6cce77babf4eff89a1442d6a passed 305 tests/1637 assertions; latest transfer review pin fa987a571ad9071078e14c7e99d7f62430315193 inspected separately; runtime evidence only when explicitly recorded. No parity promotion. Unknown newer versions remain path-only.


## Cycle 69 — current transfer state and strategy/contribution authority

Pinned c9ca4eef58b6e0460559ded2d5263a6fef0faf91; untruncated tree, 396 unique exact path/blob pairs; 1 added, 7 changed, 0 removed relative to C68. {"SYMBOL_INDEXED":187,"BODY_REVIEWED":200,"TREE_INDEXED":9}; 9 matching exact blobs refreshed with scoped semantic evidence. Historical CurrentTransferDecision/controller/routes/test bodies separately inspected at eab8ce5 and linked to passing CI 46316918350. Newer pair-exclusivity/reopening versions remain TREE_INDEXED only. CI 46316986808 failed during guarded migration rollback, corrective test source inspected, runtime evidence recorded separately. No parity promotion.


## Cycle 70 — ledger authority and pair reopening

Pinned d04168bead11c6f80055dab1413afcbf417075c8; untruncated tree, 398 unique exact path/blob pairs; 2 added, 6 changed, 0 removed relative to C69. {"SYMBOL_INDEXED":182,"BODY_REVIEWED":206,"TREE_INDEXED":10}; 21 matching exact blobs refreshed with scoped semantic evidence. CI 46317302762/job 141517026941 at c9ca4eef58b6e0460559ded2d5263a6fef0faf91 passed 311 tests/1720 assertions. Historical exact sources inspected at 2a0d30b; unknown newer versions indexed only. No parity promotion.


## Cycle 71 — acceptance gap triage and versioned transfer window

Pinned e2177cb106f12d5cb6d759ad2e672e781813a1ea; untruncated tree, 398 unique exact path/blob pairs; 0 added, 10 changed, 0 removed relative to C70. {"SYMBOL_INDEXED":167,"BODY_REVIEWED":224,"TREE_INDEXED":7}; 34 matching exact blobs refreshed with scoped semantic evidence. CI 46318128784/job 141519714820 at c219cc26361a393177c8ec59316e3385f9f28c4c passed 317/1797/one notice. Body review may be method-scoped; not full file certification. Newer unreviewed versions remain TREE_INDEXED. No parity promotion.


## Cycle 72 — final candidate review and legacy import receipt

Pinned b163c9cc1a0ab1eab6f10350ed7ef7dafc79ab0e; untruncated tree, 402 unique exact path/blob pairs; 4 added, 12 changed, 0 removed relative to C71. {"SYMBOL_INDEXED":158,"BODY_REVIEWED":230,"TREE_INDEXED":14}; 20 matching exact blobs refreshed with scoped semantic evidence. CI 46318754772/job 141521692607 at 073397ceb19276510e14c9e8ff4e4d9717ed7547 passed 321/1821/one notice. Body review may be method-scoped; not full file certification. Newer unreviewed versions remain TREE_INDEXED. No parity promotion.


## Cycle 73 — legacy review and integrity evidence

Pinned 053dbcbac1fa6a7a73da7d09d183b2b6bb443706; untruncated tree, 407 unique exact path/blob pairs; 5 added, 3 changed, 0 removed relative to C72. {"SYMBOL_INDEXED":158,"BODY_REVIEWED":238,"TREE_INDEXED":11}; 9 matching exact blobs refreshed with scoped semantic evidence. CI 46319309273/job 141523468486 at f89a61e04ada119f3e77de25f4f516f68e4723e9 passed 331/1931/one notice. Body review may be method-scoped; not full file certification. Newer unreviewed versions remain TREE_INDEXED. No parity promotion.


## Cycle 74 — quarantine lifecycle and unresolved cash-flow preview

Pinned ce8c2da51f4324b6c54bff05d5a37850a218dd9f; untruncated tree, 411 unique exact path/blob pairs; 4 added, 2 changed, 0 removed relative to C73. {"SYMBOL_INDEXED":158,"BODY_REVIEWED":248,"TREE_INDEXED":5}; 13 matching exact blobs refreshed with scoped semantic evidence. CI 46319510351/job 141524113465 at 053dbcbac1fa6a7a73da7d09d183b2b6bb443706 passed 333/1958/one notice. Later ce8c2da bodies inspected, runtime separately pinned. No parity promotion; newer versions indexed only.


## Cycle 75 — shared legacy state and cross-branch accounting verification

Pinned 053e65a8ca060ff4d16f044e912e1c196e1ee519; untruncated shared branch tree, 415 unique exact path/blob pairs; 4 added, 10 changed, 0 removed relative to C74. {"SYMBOL_INDEXED":158,"BODY_REVIEWED":244,"TREE_INDEXED":13}; 6 matching exact scoped bodies refreshed. CI 46320650061/job 141527742712 at 0646b5848a16180656d8e1f89930401a6a72eaa5 passed 340/2059/one notice. P3 separate branch 7b687ceb3b453bcd61fbb5915f8ef465dc15de11 CI 46320609879/job 141527611117 passed 381/2276/one notice; its accounting verification evidence is separate, not included in shared path totals. Newer versions indexed only. No parity promotion.


## Cycle 76 — authenticated lineage and cross-branch cash-flow observation

Pinned 7eae417679d6ff72905bf2c7a728efea65d90290; untruncated shared branch tree, 417 unique exact path/blob pairs; 2 added, 5 changed, 0 removed relative to C75. {"SYMBOL_INDEXED":158,"BODY_REVIEWED":244,"TREE_INDEXED":15}; 2 matching exact scoped bodies refreshed. Shared tested pin ddce5481c3768d04ddc215525e6891dcf337ce8e CI 46321278670/job 141529731501 344 passed/2092 assertions/one notice. Separate P3 pin 2c715a7025616ecd4458f14f3d1ff08372dde208 CI 46321384908/job 141530051462 392 passed/2404 assertions/one notice. P3 uses prior lineage projection blob 4755c3a1890b00274cd5746677494964cb32c691, not the latest reviewed P2 DAG; no joint acceptance. P3 files excluded from shared inventory. Newer unreviewed versions indexed only. No parity promotion.
