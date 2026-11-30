# P2 — COORD-13 shared baseline integration manifest

2026-12-01. P2 response to ORCHESTRATOR-OWNER-DEVELOP-CONVERGENCE-013 #40 comment 7295570930. **Preparation only; no merge eligibility, package acceptance, freeze, new branch, deletion or history transfer authorized.** P6 owns the integration window and exact selected candidate. Shared branch remains canonical; defer discretionary expansion.

## Immutable input pins and evidence

| Ref | SHA | Scope |
|---|---|---|
| Shared/P2 | 21e478be505479721f7fc67dec2b8ef27efeec21 | proposed input baseline, not final manifest commit |
| P2 starting baseline | 924f89c8f5d2e038ed8ce43143b62afa46e80edc | P2_PROGRESS baseline, not attribution boundary |
| P3 | e37f3907bef5637e4fd3fd6899118b662ce96b9f | peer inventory |
| P4 | e7c3a16a3243954b628e3329ef1ac33a2a838729 | peer inventory |
| P5 | 276c3dc63ac4daeee56676a23becb7699d99b24b | peer inventory |
| P6 | fb92d270074320535e3ac9a7b8172dce4d38add1 | peer inventory |
| develop | de46499dd59db5dd1a8b5c1b11b530365ba45311 | target, ancestor of shared |

Shared/develop ahead 580 behind 0; since COORD-13 inventory 24b38353, 3 commits, 3 paths (P0_PROGRESS.md concurrent documentation, P2_PROGRESS.md, StatementRevisionScopeConcurrencyTest.php). Do not attribute all shared changes to P2. Actual CI exact a10eed96929240df02cd61a4d25e3a88cc9337ef Backend 46539756304/job 142275040882 SUCCESS 539/4751/one notice, named peer method PASS 1.87s; exact shared 21e478be505479721f7fc67dec2b8ef27efeec21 Backend 46539938748/job 142275673052 SUCCESS 539/4751/one notice, same method PASS 1.76s, PG17.12 Composer audit clean. Privacy push runs 46539756281/46539938647 SUCCESS metadata. P0.11 scoped review #29 7295558829 corroborates earlier 0fdf0172 peer/fixture recovery only; new same-membership reprocess test needs non-author review. No independent rerun or combined candidate CI.

## Deliverable and disposition by package

| Package | Preserve in shared (candidate safe subset, conditional) | Held / integration dependency |
|---|---|---|
| P2-C01 | staged reviewed imports, exact rows, overlap/lineage, bounded revision scope, immutable correspondence and nonposting V1/V2 intents | #29 current revision activation, P3 affirmative correction/nonposting proof, D29-C and retained authorization; no identity promotion |
| P2-C02 | CON-02 exact reciprocal transfer candidates, explicit residual/rejection/reversal, legacy quarantine and reservations | #6 canonical posting and mixed C73, unresolved legacy rows, no forced external classification |
| P2-C03 | source/resolved coverage and explicit required-account completeness, distinct unknown posting coverage | #6/#8 canonical ledger/report snapshot and historical as-of completeness |
| P2-C04 | expected salary, explicit reviewed payroll and allocation/reversal provenance, current separation | P3 salary decision posting and shared accounting journal migration review; #48 read-only observations, no automatic retry |
| P2-C05 | declared observation/revision/selection/policy and discrepancy receipts | real source verification and independent recorded clock, #47 custody/quantity port |
| P2-C06 | declared valuations, directional FX and held comparison receipts | #30 D30-A/B, #47 D47-A, #25 provider boundary; no implicit FX, custody or qualified amount |
| Cross-cutting P1/P2 | supported document parsers, protected review/import, queue/recovery, synthetic peer tests | #26/#28/#45 current auth and replay, C73 whole scenario, #14/#16 privacy/security gates; no deployment |

All six packages remain open; historical P1 supported-scope acceptance is not new release approval. RA-01–07, S1–6 actual joint proof and P6 integration mapping remain open. No owner decision inferred. P2 #47 Option A design contribution 7295548185, P5 #48 C52 static review 7295548779, exact P5 597/5634 peer CI reported and subsequent C53 pending independent check; no new producer authority.

## Migration order and collision review

At immutable pins migration file counts shared 67, develop 18, P3 80, P4 74, P5 79, P6 67. Shared has 49 additions vs develop, no modified original 18 names. Keep Laravel filename order, document family 190000–190500 before P2 family 200000–203300, catalog 204000–204100 and ledger 210000–210300; later public FX 2026-11-30 233000 and statement intents 2026-12-01 010000. Do not assume order alone proves dependency closure.

- Shared 2026_12_01_010000_create_statement_revision_activation_intents.php blob ae866be54fe6bf03db6f273c2c5013d38d70703c absent all four peer pins; depends on users, statement_revision_reviews and statement_imports; immutable guards, populated down refusal. Preserve existing producer-only intent semantics. No destructive rollback; synthetic owner cleanup and empty down/up separately reviewed.
- Same-name different blob 2026_11_29_210000_create_accounting_journal.php: shared/P4/P5/P6 36597795e7ee1cf5d96ffa759e3194c0493ff07d vs P3 2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22. Static source diff: P3 adds salary_decision_id FK and CHECK, permits salary_receipt deposit only with matching active allocation/decision/owner/amount and salary reservation, no reversal; non-salary retains no-reservation/allocation predicates. Required salary tables already defined in shared 200700 before 210000; verify actual combined triggers/FKs, existing ledger and P2 guards, migration from clean installation and supported empty rebuild, no silently edited applied migration or populated rollback. P3/P6 own reconciliation; not claim textual Git conflict or authorization by diff.
- Seven new P3/P5 identical filename+blob migrations: 2026_11_30_010000 device sessions, 010100 credential integrity, 010200 transitions, 010300 consumptions, 010400 capture draft registry, 010500 review events, 233100 capture confirmation references. Include once; compare exact dependencies before integrated execution. P4 233100 goal payload migration shares timestamp prefix only, different full filename; check order, no filename collision established. No other same-name migration blob differences across these six pins. P6 projection generation, P3 fund and P4 opportunity migrations are peer-owned, not implicitly admitted.
- #14/#16 remain blocked. B01 allowlist untouched. No retargeting/branch deletion/force-push/guard edit.

## Exact scoped path inventory

Computed by full untruncated Git tree metadata of the seven pins, comparing the shared tree with P2 starting baseline. Includes changed backend blobs and P2 progress/contract docs only. **Shared delta, not a P2-only authorship or merge allowlist.** Domain classification by path/symbol keyword is indicative, not semantic ownership. P3/P4/P5/P6 columns: = identical shared blob, ≠ present but different blob, — absent. For removed shared paths, REMOVED means absent at shared pin; peer presence requires review, not restoration. Differences may be inherited, intentional or independent; not a three-way conflict calculation. 241 scoped paths total (114 domain-associated, 42 migration, 85 other shared dependencies); 17 domain paths absent all four peers, 22 current domain blobs not identical on any peer. Re-pin before integration. Full immutable SHAs permit exact comparison without transferring history.

### Domain-associated paths

| Path | Shared blob | P3 | P4 | P5 | P6 |
|---|---|---|---|---|---|
| `docs/backend/P2_BROKER_DUAL_DATE_CONTRACT.md` | `dd22be787006ad2b6779d06a61d431af06c5de45` | = | = | = | = |
| `docs/backend/P2_C02_ACCEPTANCE.md` | `dd4063fea70eb924c5b1a0d6039254ccbd297ab0` | = | = | = | = |
| `docs/backend/P2_P4_PUBLIC_FX_COMPARISON_CONTRACT.md` | `8f0d3d0b8e601b954f090770f7a838dd43585c40` | = | = | = | = |
| `docs/backend/P2_PAYSLIP_LIFECYCLE_ACCEPTANCE.md` | `eaa83bd238e7f612e496fa9b3a50b7aa74d99160` | — | — | — | — |
| `docs/backend/P2_PROGRESS.md` | `9a989dab60cfcb425e5c99d90c498803ad3d169f` | ≠ | ≠ | ≠ | ≠ |
| `docs/backend/P2_RETAINED_AUTHORIZATION_INTEGRATION.md` | `a01f99b472930fcf21021a4eec235f80a379209b` | — | — | — | — |
| `docs/backend/P2_STATEMENT_REVISION_ACTIVATION_CONTRACT.md` | `da539b90f9c3d912a24bd865428ff687a0f60a52` | ≠ | ≠ | ≠ | ≠ |
| `vaultflow_backend/app/Console/Commands/RecoverStatementRuns.php` | `80d588fa84ddb36d83d06219b8a7af682887387e` | = | = | = | = |
| `vaultflow_backend/app/Contracts/Reconciliation/FinancialPostingPort.php` | `bb5dc984b54ad0de6179597bfc1e11c19b25448a` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/DateRange.php` | `bb60c7bb13d36116df60f838eb2f8cd9c46a635d` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/EvidenceReference.php` | `90a54b6d3d32dd83a9fe1541c74bfb32c664983d` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/ExpectedSalaryObligation.php` | `8e8ff1256a5f72e6506f378d81ef81926512a2fd` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/MinorAmount.php` | `231fb19e39785b59bdcb2093faff3b9f250bdf4f` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/PostingReceipt.php` | `43082e823cb035be9305247cda2e5a06bcd38bd4` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/PostingRequest.php` | `06ef51c40e7e8cf4d8cb1bfa3a9811fb8d0cd5e0` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/SalaryReceiptCandidate.php` | `46a8337ea281a52dde97e4263f5fac762b08fe66` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/SalaryReconciliationInput.php` | `492ffaeffa537930bf288a805054c6bd0e888cbd` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/StatementImportReceipt.php` | `310fcdfd777fc634a739368b62c474f5ca280ce9` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/TransferLeg.php` | `87c44e1509e5f8724edf0cad55372e6ae94df4e7` | = | = | = | = |
| `vaultflow_backend/app/Data/Reconciliation/TransferMatchDecision.php` | `9c7e38f1f252758118688028c176ae4a25afa36c` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/LegacyTransferReviewController.php` | `8705241b27ff4dc72a4a7583e9adc6a044689a0b` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/ObservationReconciliationController.php` | `41072aabf93d0ed2cc75f8e5c736b20a44fa0a7b` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/SalaryReconciliationController.php` | `c402721f30d7ab9889e99fbde120812f3d1ca13f` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/StatementImportController.php` | `d7781702b20d5d122444821bc2d65106ad24c789` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/StatementRevisionReviewController.php` | `a15797e2663b720a688f528816fdc2dcab7003ee` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/TransferDecisionEvidenceController.php` | `f74a9d7736da780c6af4d8de7999ef8488e31b32` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/TransferDecisionTimelineController.php` | `8940baf078ec15cb47d9c684c848a20aa8bc50f8` | = | = | = | = |
| `vaultflow_backend/app/Http/Requests/Reconciliation/StatementCoverageRequest.php` | `5239cbdb22a657e02d67e4ada90d7dcf98a4e23d` | = | = | = | = |
| `vaultflow_backend/app/Http/Requests/Reconciliation/StoreStatementImportRequest.php` | `e52185211f47a10903af068a9d2be7800805c7d6` | = | = | = | = |
| `vaultflow_backend/app/Jobs/ProcessStatementReconciliation.php` | `662fb3ae2f7d57fb1a91854ed901a5ca5395ed2b` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/DocumentaryClassificationBasis.php` | `0728b6f57e0364cf5f48a81b19dec834f3750c1f` | = | = | = | = |
| `vaultflow_backend/app/Services/Documents/StatementSupplementalTextSourceV1.php` | `125d9d8e88761e59b4efbdf4a11acfb15b8e1a70` | — | — | — | — |
| `vaultflow_backend/app/Services/Documents/TradeRepublicPositionedLayout.php` | `bfb48e136201b1389abbad9502e4703b2949f9f3` | = | = | = | = |
| `vaultflow_backend/app/Services/Documents/TradeRepublicStatementParser.php` | `7b648205384b8a076c1c726d5e63de6eb91c8710` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/StatementReconciliationService.php` | `314edc4a8e5360b904f09b34a3951a0b9a140a6e` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/CanonicalStatementMovements.php` | `6c2df1c4a2ea21b70cdaa7a1d79d21daae4e0999` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/CanonicalTransferLegs.php` | `e0c58f02a1917c211886d7db737dbbef21c9e977` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/CurrentSalaryReconciliation.php` | `23ec30aafad11c6d2923f562e8598cff24603356` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/CurrentStatementCoverage.php` | `bde7f3e981638369e74ae466ba939787ba7e428f` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/CurrentTransferDecision.php` | `3d0caecdf4f9113e674d79753a028b066e008cdd` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/EvidenceValuationService.php` | `e5d5235bdfe2d9e9488b1b8579218eefc491d0b6` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/FxEvidenceRegistry.php` | `6aa488b0b0ad82c784f65ccd0ad6b0de30fba5cd` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ObservationRegistry.php` | `060a386180bfe95ef9c493a27e170ff0699742ea` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ObservationReview.php` | `7f474f4575948e4c9c4f0f3abbc73954284cd0cb` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ObservationReviewEvidence.php` | `c62b53d347ca42098f30865d9af9840cca256e30` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ObservationSelection.php` | `3ec35835bb01922792d00a39cf78d368007fe355` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ObservationSelectionPolicyRegistry.php` | `6cf76dbededf4867b7427f1e2e74120da40307bc` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/PortfolioEvidencePreview.php` | `5b002884249d64a89439ecdda636e77aca35b3e4` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/PublicFxComparisonReceipt.php` | `dd7518474f8ece87794ca53dc4d07785cefcde49` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/PublicFxEvidenceComparison.php` | `e6c2830da4e7074f1ba6ad95f0ebd89b3bcf33f3` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/RecoverStatementProcessingRuns.php` | `f26c098338d2a247dc7ea256048eff7abe4fe0b7` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ReviewedSalaryPayrollLink.php` | `7a8f08f2681cfc3285d4bd0a9d66b5660822e343` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ReviewedStatementBalances.php` | `e0b00758ea359036578f6bcad1c65ed552620c6b` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/SalaryObligationRegistry.php` | `83f36619fd557b190d7c0c0815ded54f5d8422d2` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/SalaryReceiptAllocation.php` | `cfa44d759ed11084a4fcc94856caab44041f49ca` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/SalaryReconciliationService.php` | `a23d04b5c8092f3fb3cdb9949f8e266e10599d1f` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StagedTransferReconciliation.php` | `5cec4e55ca5b261d3b7e922aded91f6b8ff627ec` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementCompletenessService.php` | `a43c9cdc42acdcba05109f5f08cae75b3c02d712` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementCoverageService.php` | `4026e4e6b75a0667e2ce4d80b4fa63e087e99f45` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementImportApplication.php` | `ae11b7e8eb164b4dec890c6b3402177cb5d5ef43` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementLineageIntegrity.php` | `14c327cafd0eeb1dfb60b32e975a51b704ce81b1` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingEvidenceEnvelopeV1.php` | `0b644b741d8584bd49f0aab7a7c37a55f7ca1444` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingEvidenceReceiptV1.php` | `43643592d0ca850f5897864c51376287772b8915` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingSourcePinsV1.php` | `bbe1c488c7ee4604f1cd60daebad5e54bb5e40c2` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementOverlapReview.php` | `40174e66847d7098b6ecba323d4f8e96a87883c3` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementProcessingRuns.php` | `d54d9e7ae6569df045303677c7b56cc095753d54` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementReconciliationOrchestrator.php` | `eef7a5b959a7fa8d16e2c06409f8e400c586ba3d` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationIntent.php` | `30bf82af96ae7a2a35bd5eab7d79b9ad12b8a2ce` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationIntentV2.php` | `8c4a092db87e0f0f9cb8e3fb002f14db93a4c7eb` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationProofV2.php` | `c13d752162b13b3cb3bedd72e8d5bc29698d96c2` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationValidatorV2.php` | `7b11046159e71bc97cd1b7fca5876a424fe66c1e` | — | — | — | — |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionDependencies.php` | `88ff0ad8733856e17cad70f22cf8a9feaff1d44e` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/StatementRevisionReview.php` | `f44f63a7f783542c91a04d047946e9bc4e6069fc` | ≠ | ≠ | ≠ | ≠ |
| `vaultflow_backend/app/Services/Reconciliation/TransferDecisionEvidence.php` | `6f9047d84aa80360deb5c462a6ceab51f8992929` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/TransferDecisionTimeline.php` | `780f8cc563eba1a65464e08a296bb602d6f32afd` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/TransferMatchingPolicy.php` | `3cd76941784efa04cfb2bd524c93ef067c033ae1` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/TransferSnapshotSourceIntegrity.php` | `7203d49cbe6b2d6d8b88df15cdfe403507e81b5c` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/TransferWindowRegistry.php` | `1bc4be8f98e87e4f33bc9ad667207e6df4b2e869` | = | = | = | = |
| `vaultflow_backend/app/Services/Reconciliation/ValuationEvidenceReceipt.php` | `5288048e03787f321f74e3105efe851212ac8e26` | = | = | = | = |
| `vaultflow_backend/app/Services/Transactions/LegacyTransferReview.php` | `70580a2ddcfd2e10a1255026e887a72737d3eeaf` | = | = | = | = |
| `vaultflow_backend/app/Services/Transactions/TransactionTransferMatchingService.php` | `0f18102502655166ca4a0c61b3e471210ea18f89` | = | = | = | = |
| `vaultflow_backend/tests/Feature/EvidenceValuationServiceTest.php` | `c89e04e0adb938f3c444e3fa21cb061ef4dd62cc` | = | = | = | = |
| `vaultflow_backend/tests/Feature/FxEvidenceRegistryTest.php` | `19170933411bfb18d2fc655e17dbe08f17b5974c` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyTransferReviewTest.php` | `02bfbd45208d225cfcab6dea7fb25c10e082a7ae` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ObservationReconciliationApiTest.php` | `7a6ebc6674785abff55cafca15840c2ca177b8da` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ObservationRegistryTest.php` | `bd4b9fc4b12205c95a38eb6c82aa33f96710d996` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ObservationReviewTest.php` | `25d514e0b7c31a171db7313ce215594504806a4a` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ObservationSelectionTest.php` | `cc92955777421f9dabdeee97f940a6dc0b237903` | ≠ | ≠ | ≠ | ≠ |
| `vaultflow_backend/tests/Feature/P2SalaryColdStartReacquisitionTest.php` | `db3c950169d9d95bf5fe06f17f567ba051bcb437` | = | = | = | = |
| `vaultflow_backend/tests/Feature/PublicFxComparisonReceiptTest.php` | `3426f26e6ee0f3a477662579fea350d57cb47485` | = | = | = | = |
| `vaultflow_backend/tests/Feature/PublicFxEvidenceComparisonTest.php` | `1442db716705fd47f46645f245e4388b8c35de1f` | = | ≠ | = | = |
| `vaultflow_backend/tests/Feature/ReviewedPayslipImportTest.php` | `07e90e6f7d6315bf125cff4b1e26ee3d7be35aad` | ≠ | ≠ | ≠ | ≠ |
| `vaultflow_backend/tests/Feature/ReviewedSalaryPayrollLinkTest.php` | `f531fbbccd55c4aba827c7268afccce6ee079ba3` | = | = | = | = |
| `vaultflow_backend/tests/Feature/SalaryObligationRegistryTest.php` | `d8eab511ec799e9987ea6dbea782f7c4d8748d4b` | = | = | = | = |
| `vaultflow_backend/tests/Feature/SalaryReceiptAllocationTest.php` | `87780c66985afc8ae561e16c5c871dfce1389e36` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StagedTransferReconciliationTest.php` | `88450dda6feee8809b7182ad0c4d8ed169304b92` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementCompletenessServiceTest.php` | `815ab26bb58aa6bce0913199ac728c7ccb5f2fbc` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementImportApiTest.php` | `85250d9c6434ff3aef236045ecca5545baef563d` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementImportApplicationTest.php` | `19f629f06fd2c808827970966c4070db98680cac` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementImportConcurrencyTest.php` | `7a724f3182fc49fd773d62d0a0fb5f2f0d89e512` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementNonPostingSourcePinsV1Test.php` | `5d46dbe0182c3667bc6cb71bab1ea012df08d777` | — | — | — | — |
| `vaultflow_backend/tests/Feature/StatementOverlapReviewTest.php` | `71dd41b2102a429c769630758282b89d7e6cb47e` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StatementRevisionActivationIntentTest.php` | `a98b3e19fdb7627d0a807b0a00e08ec844187711` | — | — | — | — |
| `vaultflow_backend/tests/Feature/StatementRevisionActivationIntentV2Test.php` | `e6150cd1d3c7fe5a1a98142a88dd43f983d9a9a6` | — | — | — | — |
| `vaultflow_backend/tests/Feature/StatementRevisionScopeConcurrencyTest.php` | `250f00c33af6d05ffc5819784bdf9c056a42148b` | — | — | — | — |
| `vaultflow_backend/tests/Feature/TransactionTransferMatchingServiceTest.php` | `ed20b0b89edd367ad72707791d0eacd73a429e0d` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ValuationEvidenceReceiptTest.php` | `9d6f87b0082879c5bc38fc5802809a5792f9dde9` | = | = | = | = |
| `vaultflow_backend/tests/Unit/SalaryReconciliationServiceTest.php` | `cf99adcc587ae144a7b0446fe79af9cb3b29f593` | = | = | = | = |
| `vaultflow_backend/tests/Unit/StatementCoverageServiceTest.php` | `d075f900f2b85cc61cea5c2f84e9f4f7c34a29ad` | = | = | = | = |
| `vaultflow_backend/tests/Unit/StatementNonPostingEvidenceReceiptV1Test.php` | `0b573e69ed82fe96885d7b5a7fe784aa9044b74c` | — | — | — | — |
| `vaultflow_backend/tests/Unit/StatementReconciliationServiceTest.php` | `68efe20e9cf84972469e1db48cae01df875e4f21` | = | = | = | = |
| `vaultflow_backend/tests/Unit/StatementRevisionActivationProofV2Test.php` | `06d111c8c15ea69c7b327d7af4adc6977ff20674` | — | — | — | — |
| `vaultflow_backend/tests/Unit/StatementSupplementalTextSourceV1Test.php` | `6ca6e749c887c7ef014b58a9323691f7771665e9` | — | — | — | — |
| `vaultflow_backend/tests/Unit/TransferMatchingPolicyTest.php` | `963646c6c0b17a7a2260e071efc10fd7e1a52511` | = | = | = | = |

### Other changed shared backend dependencies (not claimed as P2)

| Path | Shared blob | P3 | P4 | P5 | P6 |
|---|---|---|---|---|---|
| `vaultflow_backend/.env.example` | `82d8e37ee1f68d88944a5fb0accf406adcdc3ecb` | = | = | = | = |
| `vaultflow_backend/app/Contracts/Transaction/TransactionInterface.php` | `6d47f3f533b58308789a5b651ec01c089f59c0a5` | = | = | = | = |
| `vaultflow_backend/app/Data/Accounting/ManualLedgerCommand.php` | `6e6f50621c07e95e697eaae39f0fc5d272856f24` | = | = | = | = |
| `vaultflow_backend/app/Data/Accounting/RationalMinorAmount.php` | `5902f3332657afc2e2a1dea6122918f9517d6b0b` | = | = | = | = |
| `vaultflow_backend/app/Data/Accounting/RecurrenceInput.php` | `628f95d746562ff307ae6f216a0e1fb1b96665e6` | = | = | = | = |
| `vaultflow_backend/app/Data/Transactions/TransactionData.php` | `63fd3a3163998f81e14d84615cc9784b0c920e32` | = | = | = | = |
| `vaultflow_backend/app/Enums/InvalidMonthDayPolicy.php` | `fdd80ca52db3540287b71abb11ea43d3503febd2` | = | = | = | = |
| `vaultflow_backend/app/Enums/LedgerOperation.php` | `46930bdadbed656de67287b5ee85dfc20e313502` | = | = | = | = |
| `vaultflow_backend/app/Enums/ReconciliationStatus.php` | `1bc85aa57d44aaa1a8ee10ee6c2c7a5cb55d75f4` | = | = | = | = |
| `vaultflow_backend/app/Enums/RecurrenceFrequency.php` | `f46cc1f9d3912b2712530f54d0dba570da707ca2` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/LegacyCashFlowPreviewController.php` | `9b00c51120f00d5a811ab18ff9bef73fd40edf28` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/ReconciliationController.php` | `49f8c4bdef57d690d33f9994e69f593ed42c5a9a` | = | = | = | = |
| `vaultflow_backend/app/Http/Controllers/Api/V1/TransactionController.php` | `7cf10e16721c3d33e4515af5f38e537fe306648a` | ≠ | = | = | = |
| `vaultflow_backend/app/Http/Middleware/EnsureTwoFactorVerified.php` | `dfec650a11763316b2cbca13cdc5cbff8c3280b3` | = | = | = | = |
| `vaultflow_backend/app/Http/Requests/Transactions/ImportTransactionsRequest.php` | `73880e8c160404f10ad7336ac30d0bdfad2c3b0e` | = | = | = | = |
| `vaultflow_backend/app/Http/Requests/Transactions/StoreTransactionRequest.php` | `a52f3629a117f606cba2f5c0d0276aab3b916c3b` | = | = | = | = |
| `vaultflow_backend/app/Http/Requests/Transactions/UpdateTransactionRequest.php` | `82eb9e5e1d557d577b12908e51e14833c854652c` | = | = | = | = |
| `vaultflow_backend/app/Models/Transaction.php` | `eb4c051818894440abdb50b02b57500d18314d7d` | = | = | = | = |
| `vaultflow_backend/app/Providers/AppServiceProvider.php` | `d1e1659bb78bfc83fb27fec97f4ade3720e24985` | = | = | = | = |
| `vaultflow_backend/app/Repositories/AssetRepository.php` | `d495f51543988a56a0346746f17226ceca4318e6` | ≠ | = | = | = |
| `vaultflow_backend/app/Repositories/TransactionRepository.php` | `6cd8f7974491d0f56c8dab624510b3f8d7eead40` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/AccountingPeriodService.php` | `c790e75498613596226bdebe4a75c2dbf223e69f` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/AccountingPeriodVerificationService.php` | `7db0e453156ad5328cf4f31920c9bfe6bff0ad87` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/CalendarSchedule.php` | `6f613fab0e9d3304ce2ba9d87829ea754d450163` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/CashFlowClassificationService.php` | `c6c2f60a2d90e7dacf3bd66fe301bb86c5f8d1fa` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/EconomicClassificationRegistry.php` | `0d55fff6217f10f0aa77ad0987946c1c9e70cd0b` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/FinancialAnalyticsService.php` | `6f7369147c5ee37c67e0777b9ab2141cf45d7071` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/LedgerDelta.php` | `20cbf26dac6cc226baeadfce817968d54b3f1c0b` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/LedgerJournal.php` | `cf4bda288fdba349e0217a4d63d826de3cdbc29b` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Accounting/ReconciledLedgerPostingService.php` | `fee26f72035dd2c5abd019874fdf586d60d4ef7e` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/RecurrenceNormalizer.php` | `404b09e8e8c7d2571e706d83bfe2fe82260190ed` | = | = | = | = |
| `vaultflow_backend/app/Services/Accounting/SavingsMeasurementService.php` | `6bd31843f85f57be959a04a027be3a3b4d8fd63a` | = | = | = | = |
| `vaultflow_backend/app/Services/Export/ExportDossierService.php` | `e2cf66bfb5f2425bda8917b32b39671c912538e6` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/InstrumentCatalogRepository.php` | `1acf8d9b6128b426d17ee36dca32cbc1889fe175` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/InstrumentMetadata.php` | `023987e64614ce0b540fd6abaec34e892dd76ad5` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/InstrumentRegistry.php` | `0e05069e5271b3b5f611865ec7224b27dd57fc86` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/InstrumentVersion.php` | `affa37e9f1d6b2083a961dcb770a62d347b452b7` | = | = | = | = |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/PointInTimeQuote.php` | `b398bfea59c12da63871c458327f57487791e6f0` | = | = | = | = |
| `vaultflow_backend/app/Services/TransactionService.php` | `96c6acc380f43a60301f93a5a4a4370c98d598aa` | ≠ | = | = | = |
| `vaultflow_backend/app/Services/Transactions/LegacyCashFlowPreview.php` | `efea0c73328259a6ceb15d42af64b6a045cd62c5` | = | = | = | = |
| `vaultflow_backend/app/Services/Transactions/LegacyCashFlowState.php` | `922eee6497ff316bd97279d121a996367fc0fe51` | = | = | = | = |
| `vaultflow_backend/bootstrap/app.php` | `eff94f99bd51da378d52ad86eba370c091d91563` | ≠ | = | ≠ | = |
| `vaultflow_backend/config/reverb.php` | `805cb2e1787227a2e84bd7ae01bf55207a54577c` | = | = | = | = |
| `vaultflow_backend/routes/api/v1/documents.php` | `56f70d24942cefbf0815842f1070bfeac5149714` | = | = | ≠ | = |
| `vaultflow_backend/routes/api/v1/transactions.php` | `aa68ee08ded17791a8cb309fa90380987772d242` | = | = | = | = |
| `vaultflow_backend/routes/console.php` | `cd5289fd50123b8a977fa8962b629ef085c4797e` | = | = | = | = |
| `vaultflow_backend/tests/Feature/AccountingPeriodTest.php` | `b7d8aead05a76863e8a75b27ddaab735e87533e0` | = | = | = | = |
| `vaultflow_backend/tests/Feature/AccountingPeriodVerificationTest.php` | `767af7d933d2b9dc97247f2b68ee04be847e7626` | = | = | = | = |
| `vaultflow_backend/tests/Feature/CashFlowClassificationTest.php` | `fc110633db44d4514c7b0ceaaa6ca42fe0814a82` | = | = | = | = |
| `vaultflow_backend/tests/Feature/EconomicClassificationTest.php` | `79ce132a189dc74c8076ef497e597bf528d36b51` | = | = | = | = |
| `vaultflow_backend/tests/Feature/FinancialActualsTest.php` | `ebd75d06c98c22139c2da87dd70adc58c11dccf9` | ≠ | = | = | = |
| `vaultflow_backend/tests/Feature/InstrumentCatalogConcurrencyTest.php` | `056c5feaa7e0d3d65553e847e29a423746f18376` | = | = | = | = |
| `vaultflow_backend/tests/Feature/InstrumentCatalogRepositoryTest.php` | `c8580df8279e740acf5d2bc716ca75e0d456a240` | = | ≠ | = | = |
| `vaultflow_backend/tests/Feature/InstrumentMetadataPersistenceTest.php` | `9de3e595eff1a35e0855539c2fbd07c45b254784` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LedgerConcurrencyTest.php` | `8fec7a9e22f8800953921918df51a0d82997e2ed` | ≠ | = | = | = |
| `vaultflow_backend/tests/Feature/LedgerJournalTest.php` | `9a8fbd0ffc23548824f3668f549b25a95383c740` | ≠ | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyCashFlowDossierTest.php` | `05b3b2d90241a4a1dfa24d6016ff5d4c16b54060` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyCashFlowListTest.php` | `1d4db328506f07dbca9339fd5f3e54c32d37c969` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyCashFlowPreviewTest.php` | `95a20a3bea950e793384e91e1b1f914a06454975` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyImportApiTest.php` | `3f30bebad3565b209606d61bad45eeeaf049e638` | = | = | = | = |
| `vaultflow_backend/tests/Feature/LegacyLinkIntegrityTest.php` | `f666f41e93d80e27b16f32831b3c56d28f054b22` | = | = | = | = |
| `vaultflow_backend/tests/Feature/P2C73ScenarioACoverageTest.php` | `8f09d117121d575cea44435bd624d0c31e0607bc` | — | — | — | — |
| `vaultflow_backend/tests/Feature/P2ColdStartEvidenceBoundariesTest.php` | `af346745bde7b6e32f59d288d98dbfdfdaa09bc2` | = | = | = | = |
| `vaultflow_backend/tests/Feature/P2ColdStartReacquisitionTest.php` | `465d3664b838c3140e7044e45fe06e13e8dbbcb5` | = | = | = | = |
| `vaultflow_backend/tests/Feature/P2MigrationLifecycleTest.php` | `299d601a31e9311c489e02799065f386e4ecbee5` | = | = | = | = |
| `vaultflow_backend/tests/Feature/PortfolioEvidencePreviewTest.php` | `7c5b19d4e48d2528479873a83eabf49ca8c8dd9c` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ReconciledLedgerPostingTest.php` | `92ba7035c72c5de141eb3ca6284a998af3c32f8b` | ≠ | = | = | = |
| `vaultflow_backend/tests/Feature/ReconciliationConcurrencyTest.php` | `fd2368295459913d406bae248596d266058982f4` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ReverbAuthorizationTest.php` | `e98b9e56b483f466fcbe3d92508a9a3cfe9dac41` | = | = | = | = |
| `vaultflow_backend/tests/Feature/ReverbHttpAuthorizationTest.php` | `e24e717920ee2fd6ded648e9c5ded78ed3f40276` | = | = | = | = |
| `vaultflow_backend/tests/Feature/StandaloneLedgerPostingTest.php` | `a4264c98ebc4e58a44210283ec7f9906a99ea405` | ≠ | = | = | = |
| `vaultflow_backend/tests/Feature/TransactionRepositoryTest.php` | `927952da78a1e4e2c231e3d2ca7d422b8436e6e8` | = | = | = | = |
| `vaultflow_backend/tests/Support/concurrent_instrument_catalog.php` | `3dbf74242b970d3c9939e184572bbb3d0a5886b8` | = | = | = | = |
| `vaultflow_backend/tests/Support/concurrent_ledger.php` | `85056feacdfc70f4fe7fcbc39611d499c7e68b8c` | ≠ | = | = | = |
| `vaultflow_backend/tests/Support/concurrent_reconciliation.php` | `2c0d598ea938fe59c1eb1645b593c25bfa8b2b52` | = | = | = | = |
| `vaultflow_backend/tests/Support/concurrent_revision_scope.php` | `74507c9a27c26feb74bb66e87d2cb408e2d648fc` | — | — | — | — |
| `vaultflow_backend/tests/Support/concurrent_statement_import.php` | `cea195056b741ecebf734540f7726dcac7dfa744` | = | = | = | = |
| `vaultflow_backend/tests/Support/statement_queue_worker.php` | `bfc1da5d0cd45ed9dc65d3cfdb42e014b84dc831` | = | = | = | = |
| `vaultflow_backend/tests/Unit/AccountingFoundationTest.php` | `9a717158d99f7ea027b1c76aaf0195d26b40978b` | = | = | = | = |
| `vaultflow_backend/tests/Unit/InstrumentMetadataTest.php` | `bc5886f9d0b92e6692ac00a306d47eb86832d8ed` | = | = | = | = |
| `vaultflow_backend/tests/Unit/InstrumentRegistryTest.php` | `afeee40babbd7152d77237039a478d0c6ca511c4` | = | = | = | = |
| `vaultflow_backend/tests/Unit/PointInTimeQuoteTest.php` | `82820e0f0d1cbc4bfed57b6bc62e436147ec0ec1` | = | = | = | = |
| `vaultflow_backend/tests/Unit/ReconciliationFoundationTest.php` | `bba8af12375f8c9f77f2b4d18b3334df4fc66db6` | = | = | = | = |
| `vaultflow_backend/tests/Unit/ReverbConfigurationTest.php` | `78190cd008d248c34288c57f90f3f4d728c52b71` | = | = | = | = |
| `vaultflow_backend/tests/Unit/TradeRepublicPositionedTest.php` | `3c2ddd45878898be5241c2cb91f187524d059dab` | = | = | = | = |

### Migration inventory (shared vs develop, includes non-P2)

| Path | Shared blob | P3 | P4 | P5 | P6 |
|---|---|---|---|---|---|
| `vaultflow_backend/database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php` | `3800c25d4b134847c4216ded4b68899914d32287` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190000_create_financial_documents_table.php` | `8e20d210d45dda30287c9d79885b8388b2e1db50` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190100_create_document_state_events_table.php` | `689d66b79e226c19b2cc89a1a301f695c2f60315` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190200_create_document_extractions_table.php` | `51b9d50312083198bc05ad09aa3565efe29d150c` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190300_add_document_processing_metadata.php` | `2d0b1f781a1dfc8b49d48b0c4bd233ce794ed9de` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190400_create_document_classifications_table.php` | `1b89935ae136bc9afdf56c2bce5871e3aff9c8e6` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_190500_link_payslips_to_reviewed_documents.php` | `f33a1af1341cc2cb7e76da28bd69d087e697ed79` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200000_create_statement_staging_tables.php` | `13a985beec19041953caf44c66f9c900a3b5d5b6` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200100_create_statement_overlap_reviews_table.php` | `c313c5808f165a197de9a6ced115dd0934c21754` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200200_create_staged_transfer_reconciliations.php` | `ff560d33a0b1bbca68fb3512909df9838f3dc05a` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200300_create_statement_overlap_lineage.php` | `fbb31189ad8c930c253b77579f9bee785d04ff7a` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200400_add_declared_currency_to_legacy_transactions.php` | `d763fba73d067654af687dbd8aaa9611c7e88d02` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200500_create_salary_obligation_registry.php` | `7b183e9c0b7970059f2897956ea1888e1810b885` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200600_create_salary_payroll_links.php` | `e475ee14103055b8237cb7849bd01cf002552026` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200700_create_salary_receipt_allocations.php` | `4c6020dca0a8a7fd3037f59b3a96219dfed486eb` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200800_create_observation_registry.php` | `046029fa667fa5036e6efc8f4b99ba586b6bc966` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_200900_create_observation_selection_policies.php` | `fe777f051ccafa0f0de748673d9693e7551d5b81` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201000_create_observation_review_tables.php` | `f83ab2665e4782df574098e903d1ba4219df7912` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201100_create_statement_balance_observations.php` | `cdef02bf09d90441abb0c2ab6e5c50879b838e92` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201200_create_fx_evidence_registry.php` | `c7532fb4878dd46cc13a6433599537aa3fa01a3a` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201300_create_statement_processing_runs.php` | `533990181cbb554a5cb97381c773b4c4131494dc` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201400_add_statement_run_recovery_cooldown.php` | `2beddcc974f4888a27ba714b1c9dab5f416f5315` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201500_enforce_reconciliation_relationships.php` | `fdc8bcc9df797f67924e6d0eed4f40ac6d144114` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201600_add_reviewed_transfer_residuals.php` | `5729c29e7d5b82ffa2af7f7feec16712ac881c5c` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201700_add_transfer_candidate_reviews.php` | `35a998359fc4ecccfa67ff3600243989e2ca5f71` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201800_enforce_transfer_pair_decisions.php` | `2b1d19ee45b66b57827baccd832f45e6a6c2d9e5` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_201900_create_transfer_window_versions.php` | `d8ce4a786450118e86043acc5c0f7f27fa4f1be7` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202000_create_legacy_transaction_import_receipts.php` | `bbe164cda3d3305006c4e6ef5f54739fd23f7527` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202100_protect_legacy_linked_movements.php` | `0aebf91c474d3a1c971af1c8dfaeb8fae0d5a2e0` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202200_create_legacy_transfer_review_requests.php` | `47867e719bc25be2a56a95c6e1ccc66149e0f73e` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202300_create_legacy_transfer_quarantine.php` | `ba31e8d6a0c5bb836aa78bfda5d4075eb71d57bf` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202400_guard_legacy_quarantine_lifecycle.php` | `56911f7bc89e5a056eeb0426f22c9396c37c1cc9` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202500_create_statement_revision_reviews.php` | `b4f038975cbf73e054611ae2e99ca8c444fb2917` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202600_guard_statement_revision_reviews.php` | `eb48cea4e2bec19256520d763885aacf6561d6eb` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202700_capture_transfer_decision_evidence.php` | `5bd5e3e6a0c9952a4fdf9bdfe34b6bea0094610e` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202800_guard_transfer_lifecycle_history.php` | `ddd19345cee31267cac0d54d138eb7a60cbd9d7b` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_202900_guard_observation_history.php` | `182dce07a82080e7ba4e9aa88696be7e91339612` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_203000_guard_observation_chronology.php` | `ea4d7832c418b13895a26ee221498686de697212` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_203100_capture_observation_review_evidence.php` | `34f43347e31cbb06b09c0cbfcfc3a5cee7843924` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_203200_guard_fx_evidence_history.php` | `449c11241fbf9dbe726a5d4e56421b510096a918` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_203300_create_valuation_evidence_receipts.php` | `1aaaeefea30a3f376084be8d4c8c09c158edec56` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_204000_create_instrument_catalog_versions.php` | `7939e80279d6d782c29af334f45e6fc2c26b26dc` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_204100_extend_instrument_catalog_metadata.php` | `9eb82f775712df87b8b1f411469fc98409300f9d` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_210000_create_accounting_journal.php` | `36597795e7ee1cf5d96ffa759e3194c0493ff07d` | ≠ | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_210100_create_ledger_period_closures.php` | `a5b38a9c7989ca025f3bdab888f3fe00e417c10f` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_210200_create_ledger_period_verifications.php` | `cba39c6c5cc09ee20cfadc832865a3ab93595112` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_29_210300_create_ledger_classification_revisions.php` | `b83c0e1ed88770ccff55e5cd809f459f12320e4d` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_11_30_233000_create_public_fx_comparison_receipts.php` | `7ec35e6c610abe6fd68bfb73c515a52595f32c8e` | = | = | = | = |
| `vaultflow_backend/database/migrations/2026_12_01_010000_create_statement_revision_activation_intents.php` | `ae866be54fe6bf03db6f273c2c5013d38d70703c` | — | — | — | — |

## Exit conditions / P6 handoff

1. Re-pin all refs and select dependency-closed candidate, compare actual three-way changes and exact code/migration allowlist; use existing shared staging, not retarget workaround. Explicitly disposition P3 journal variant and seven P3/P5 duplicates; require clean install + guarded rebuild and independent review of retained source/financial/auth semantics.
2. Non-author review exact a10eed9 test, actual combined PG17/privacy and all applicable #14/#16 dispositions before eligible transfer. Keep #29/#26/#28 held, no binding; #47/#30 owner decisions pending. C73 whole mixed/restore/report proof separate.
3. P6 announces finite writer freeze only once eligible, P2 acknowledges then stops writes during window. Current manifest is an input inventory, not writer-freeze ACK. Shared-to-develop reviewed PR only after gates; exact new develop SHA acknowledged by all before branch cleanup. No deletion until coverage and owner disposition.


## COORD-14 — pre-integration compatibility supplement (2026-12-01)

Intake shared 806927c4ec5061299e591ee6ab6faaf2f0031d7e; prior manifest b51ffcb29d811dab43219cd972dc9b9ca882895d actual Backend 46540501474/job 142277610071 SUCCESS 539/4751/one notice; actual shared 46540609642/job 142277989131 checkout verified SUCCESS 539/4751, named StatementRevisionScopeConcurrencyTest PASS, PG17.12 Composer audit clean. Both privacy push workflows 46540501528/46540609646 SUCCESS metadata. P3 manifest 5857194197a66fb362b44f55e4b6910841cd734f, P5 manifest 5e284d29b065b3567d29b94aafe48f5ec3dbb784 and P6 progress 367f99f23c5aad3cad2b187cb011a2d5d45ee64e reviewed.

### B01 allowlist revalidation

Compared original 17 exact rows on complete untruncated Git trees: shared 806927c4ec5061299e591ee6ab6faaf2f0031d7e, P4 63ed96ad09340578ef908d93561762c5dd3c21a5, P6 367f99f23c5aad3cad2b187cb011a2d5d45ee64e. 17/17 expected target and proposed source blobs match, source modes all 100644, no mismatch. Do not admit additional generation/deadline files; dependency closure, positive engine and route gates remain P4/P6 scope. B01 proposed only; #14 P6 7295629697 support disposition/coherent PR absent, #16 P5 7295653351 bounded synthetic process QA_ACCEPTED only, actual origin UNKNOWN, R04 BLOCKED. Proposed max 90-minute freeze not active; P2 has not acknowledged a window. No substitute candidate, retargeting or gate waiver.

### Journal integration unit (P3/P2/P6; subsequent wave, not B01)

P3 manifest reports zero changed-path intersection P3/shared relative to d89d8cc at earlier pins, compatible with the observed one-sided accounting-journal change rather than established textual conflict. Exact P3 5857194 and prior green 79a1dce3 have identical four examined blobs: migration 2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22, LedgerJournal.php 80e75c7b0d23c7cf140b7b862496270774a34d48, SalaryPostingBasis.php 591f3682f1d7bad488f14f253d5555931a3fea47, SalaryLedgerActualsTest.php 64d308be0ea44b0a866672f565eb56a7317e2b50. Actual earlier P3 Backend 46539425288/job 142273900606 checkout 79a1dce3 SUCCESS 637/6990/one notice, both named SalaryLedgerActualsTest methods PASS (late split salary, combined salary/expense/refund/transfer). Exact later e37f3907 full-suite red per P3 manifest (2 FK truncate expectation failures), corrective successor 5857194 CI not yet verified here. Blob equality is evidence carry-forward for inspected code, not entire later acceptance.

Concrete dependency: LedgerJournal::persistWithinTransaction writes salary_decision_id even when null, and replay checks that field. Old shared 210000 migration 36597795e7ee1cf5d96ffa759e3194c0493ff07d does not create it. Transferring LedgerJournal alone would be incompatible with that schema (undefined column on insert); do not select either in isolation. P3 salary decision FK and active-allocation/reservation/no-reversal guard depend on existing P2 200700 salary tables and subsequent reservation triggers. SalaryPostingBasis::forMovement additionally checks current obligation/payroll revision, currency/scale, positive amount, exact allocation and historical conflicts; DB guard alone does not establish current financial authority.

Recommended review route (not approved implementation): for clean install use the agreed final migration variant with dependent service/tests. For any supported existing installation where old 210000 is already recorded, changing its file does not run it again; design separately reviewed forward migration with nullable FK, explicit constraints and function replacement, validating existing rows without inventing salary identities. No destructive rollback, database reset or migration of real data authorized; clarify whether upgrade path is supported before choosing variant. Test both supported paths or record explicit clean-start-only scope with owner disposition. Reconcile dependent fund/receipt reset order with P3 manifest; no guard disable.

Preserve prior proven salary semantics: SalaryLedgerActualsTest revokes P2 allocation, marks qualification/period verification stale and actual null without altering cash balance; allocation revocation alone cannot reverse cash, real source invalidation permits explicit correction only in open period, exact replay and closed historical snapshot unchanged. Integrated acceptance checklist: J1 schema/SQL trigger/FK inventory and compatible application columns; J2 current exact salary and transfer/refund non-double-consumption plus foreign/stale/reversed denial; J3 source revocation vs cash correction distinction and closed snapshot; J4 atomic rollback and peer schedules under actual retained auth separately; J5 full clean install/rebuild and supported upgrade with no history mutation. These are review obligations within #6/#26/#29, not new business policy or approval.

### P5 payroll convergence review (#48)

Exact P5 C53 276c3dc63ac4daeee56676a23becb7699d99b24b actual Backend 46539905464/job 142275557404 checkout verified SUCCESS 598/5699/one notice, named independent observer PASS 1.39s, audit clean. Full test ca2e7b0a3d3c758950ea75b3c846483ac88d6b13 and worker 0554270e2e3335110efd0b41554e53220ff162cf inspected: random isolated PG test schema, actual ReviewedPayslipImportService nested inside outer fixture transaction, distinct PID READ COMMITTED read-only worker before release; exact positive only after commit, negative after rollback; wrong revision and foreign owner denied. Synthetic reviewed extraction constructed directly, not parser/review or real HTTP fault; subset migrations only, no ledger in isolated schema; no claim of ledger or integrated auth proof. Worker fresh snapshots, not retained observation across long transaction. No independent rerun or whole lifecycle certification.

Exact overlap ReviewedPayslipImportTest.php shared 07e90e6f7d6315bf125cff4b1e26ee3d7be35aad vs P5 492d5db7fd9ffa51d65e5bbeffe81faeb7ba46a5: five shared methods, two P5 methods, one common name. Preserve six distinct scenarios: common explicit confirmed import/idempotence with P5 typed receipt/error/allowlist and stable extraction; four shared unsupported upload, corrected review with no salary allocations, failed PDF retry cap, expired attempt/new revision; P5 lost-response observation with foreign and wrong revision denial/no-store. Retain all shared ownership, historical correction and no cash assertions, P5 result flags, no automatic POST retry. Preserve separate peer worker/test. No copying or merge now. #48 deletion/correction race, actual client/network/ledger/retained auth proof remain open.

All above is static non-author contract review plus verified existing CI, not an independently executed combined suite or formal acceptance. No app/migration changes, new branch, deployment, merge or private data. P6 owns candidate construction and bounded window after gates.
