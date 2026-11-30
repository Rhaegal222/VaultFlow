# P3 — develop convergence deliverable manifest (COORD-13)

2026-12-01. Responds ORCHESTRATOR-OWNER-DEVELOP-CONVERGENCE-013 #40 7295570930. Existing PR #19 draft; P6 is integration lead. No integration authorization, source transfer, new ref, branch retirement, security waiver or feature activation. Prioritize correction and preservation over expansion.

## Exact intake and evidence

- P3 e37f3907bef5637e4fd3fd6899118b662ce96b9f, shared 21e478be505479721f7fc67dec2b8ef27efeec21, merge base d89d8ccf4459936d3b47998274a1bf90a101e876; 150 ahead/89 behind, PR base metadata d89d8ccf4459936d3b47998274a1bf90a101e876. Develop at plan observation de46499dd59db5dd1a8b5c1b11b530365ba45311, refresh at window entry.
- Full recursive Git trees (not truncated) compared by path/object SHA/mode to common base. 136 P3-side changes, 28 shared-side changes, zero intersecting paths. P5 276c3dc63ac4daeee56676a23becb7699d99b24b: 56 intersecting paths, 50 identical, six divergent; P4 071c9a36343b6be62b3004390963d6c71f9a9411 and P6 fb92d270074320535e3ac9a7b8172dce4d38add1: no intersecting changes under this comparison baseline. Tree comparison is not merge simulation, commit provenance audit, or dependency closure. Shared-side paths not transferred by P3.
- Exact prior green 79a1dce33dfa6ca4ab11d32790ce9a4a44cc3d0a Backend 46539425288/job 142273900606 637/6990/one notice, P0.11 scoped review #46 7295593656. Exact intake e37f390 Backend 46539970369/job 142275786120 actual FAILURE 637 passed/2 failed/7035 assertions/one notice, both new declaration methods and LedgerConcurrencyTest PASS. Both old config TRUNCATE assertions expect 23514 but new FK returns 0A000 before trigger. Current successor changes only those tests: explicitly assert incomplete FK set rejection 0A000 and complete explicit set rejection 23514, preserve all guards. Successor CI not yet verified. Privacy push 46539970361 success, PR 46539977649 failure metadata. No exact integrated candidate.
- Guardian #40 7295540343 scoped C06 preview level 0→2 at bae8d6e; not full C06. No new metric promotion.

## Disposition by scope

| Group | Preservation / eligibility |
|---|---|
| P3 canonical ledger, classification/refund, salary/source correction, coverage-aware analytics/dossier | Preserve exact history and tests; #6/#8/#29/#39 unresolved, shared P2 strict scope and real source validator compatibility review before integrated acceptance; no legacy fallback. |
| Recurrence/budget and vehicle pure previews | Potential independent subset for review only, no owner/actual payment/reserve/vehicle link inference. #46 and G-02 remaining; review dependency closure and exact CI. |
| C06 fund preview/configuration/declarations | Preserve all, scoped preview Guardian evidence and previous correction CI; latest declarations candidate red full suite, corrected test pending. No new real allocation, reserve, authorization, reconfiguration or concurrency proof. |
| Manual ingress/capture | Private unbound composition and exact receipts, #36/#45; MA/RA S1–6, P5 auth, exact replay and privacy gates open; not a public writer. |
| Device/auth, capture platform, fiscal and other shared-origin files | Do not treat 50 identical P5 paths as independent P3 work. Six divergent paths must be reconciled by P5 with retained authorization and current test contracts; compare exact blobs/ancestry, no overwrite. |
| P3-C08 debt/receivable, P3-C12/G-02, #47 custody/basis | Explicit unfinished obligations, not included or silently inferred; D47-A and method/retention decisions pending. |

First potential safe subset for P6 review: unbound pure FundAllocationPreview and its unit test as exact previously green bae8d6e scope; depends on MinorAmount and FinancialAnalyticsService::monthRange at compatible target, so not an approved cherry-pick or B01 addition. Review recurrence/vehicle pure components separately. No eligible transfer now: #14 merge-parent mismatch and #16 origin/containment, D16-D, B01 inactive; source/target must be re-pinned, accepted allowlist and dependency closure, exact combined PG17 clean-install/rebuild/race CI and applicable privacy, independent QA and explicit gate disposition. No blanket freeze; no new feature expansion in this cycle. P6 own bounded window after eligibility and preserve residual unique work before any separate ref disposition.

## Migration and fixture dependency map

Accounting journal modified (depends on P2 statement/import/reversal/salary identities); ledger refund links then reaffirmations; budget versions; inherited device session/auth transitions and capture registry/review events (coordinate P5). Capture reference keys before confirmation receipts; manual ingress receipts reference ledger postings; fund configurations reference enrolled ledger_accounts (owner/denomination); allocation periods reference exact configuration version, declaration references period. Forward order by migration name and FK dependencies; reverse dependent-first. LedgerConcurrencyTest synthetic cleanup must down/up empty declarations → configuration → receipt tables → ledger reset → rebuild receipts → configuration → declarations. FundConfigurationRegistryTest table-only rebuild preserves functions, explicit dependent-table set for truncate denial. No CASCADE or trigger disable. Combined clean install, repeated reset, rollback and independent process isolation required. Check chronological names and SQL function/trigger/FK identities with P2/P5/P4 migrations before any integration; no actual combined migration run.

## Exact P3-side path inventory

136 paths relative to common ancestor (including inherited P5 contributions, not a claim of 136 authored P3 files). SHA:mode; absent means deletion. Classification: P5_IDENTICAL, P5_DIVERGENT, OTHER_P3_SIDE (not proof of exclusive authorship or approved scope). Corrective successor modifies the two assertions in the listed fund test and adds this manifest/updates registers; successor evidence pending.

| Path | P3 object:mode | Classification | P5 object:mode if overlapping |
|---|---|---|---|
| `AGENTS.md` | 2e22f694ae9a917b622678497948ce18899e0435:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_ALERT_EVIDENCE_CONTRACT.md` | 6138710d854a3ec79810550188133b3f144650c1:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_BUDGET_CONTRACT.md` | 22f71929476437997316e661aae5c73642dc885a:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_CAPTURE_POSTING_CONTRACT.md` | 7c94f9570cad550d96ade49bc9729097829104e3:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_CASH_FLOW_OBSERVATION_CONTRACT.md` | a1ca7e2ced1257db6af736a0af0e7cedf09d89f8:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_FUND_DEBT_FOUNDATION.md` | 0ce8d0ba0c6874395a6e28d1ae49cf379065ff44:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_LOCKED_MONTHLY_ALERT_EVIDENCE.md` | 35e1ca9dcde51339cf417b6cb4b7c8c0bd8a88d2:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_MANUAL_INGRESS_AUTHORITY.md` | ad3784f48b50cc4e6bfb856e5c5c69c3aa099963:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_PROGRESS.md` | bd3df50194722a6db23b426af1e61f75be5ccded:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_RECURRENCE_PLAN_CONTRACT.md` | 01d6941147baa59d995bc3ecbfc66ea30dab0dfc:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_RETAINED_MANUAL_INGRESS_INTEGRATION.md` | 8b667c0b9c99f4363cc5f0fd6ebaee11759e7d47:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_REVISION_ACTIVATION_V2.md` | 1380c688a9aebcc19dca2dee06a270cd4d6287f8:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P3_VEHICLE_COST_PLAN_CONTRACT.md` | 51476a97a1f4f4bc58539ebedfd8723a67626302:100644 | OTHER_P3_SIDE | — |
| `docs/backend/P5_CAPTURE_DRAFT_CONTRACT.md` | 151b5f5d859986f552af26b3cdeb7cb60d1941cc:100644 | P5_IDENTICAL | 151b5f5d859986f552af26b3cdeb7cb60d1941cc:100644 |
| `docs/backend/P5_DEVICE_SESSION_AUTHORIZATION_CONTRACT.md` | 902b1f537d8e1752a48bb0063f9ee818bf673cec:100644 | P5_DIVERGENT | a7c664dd540b27089505afc76d1eb14211d443a7:100644 |
| `docs/backend/P5_FISCAL_RULE_MATRIX.md` | 61b8ffaf434b24963f8d5706e443efac56c7c6ca:100644 | P5_IDENTICAL | 61b8ffaf434b24963f8d5706e443efac56c7c6ca:100644 |
| `docs/backend/P5_PLATFORM_SAFETY_HOLDS.md` | 8dcf9d128313bfb9f16aa5fe4500deaef76c779c:100644 | P5_IDENTICAL | 8dcf9d128313bfb9f16aa5fe4500deaef76c779c:100644 |
| `docs/backend/P5_PROGRESS.md` | a11708ee603ecc633ee8fce5cbf3d203200ac17f:100644 | P5_DIVERGENT | bb36f241ae45135011354dfeb7a573683c9a8670:100644 |
| `vaultflow_backend/app/Contracts/Fiscal/FiscalQuotePort.php` | de24c7f157c9690928a17e873678af9c8a66dc36:100644 | P5_IDENTICAL | de24c7f157c9690928a17e873678af9c8a66dc36:100644 |
| `vaultflow_backend/app/Data/AI/CaptureDraftFields.php` | 75ae0dddc8133fc4f46c94ec95a841eb88b46455:100644 | P5_IDENTICAL | 75ae0dddc8133fc4f46c94ec95a841eb88b46455:100644 |
| `vaultflow_backend/app/Data/Accounting/BudgetPlanItem.php` | c13aadf88bcc55a16a5ef265b4d80c9d5bb20018:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Data/Accounting/CaptureConfirmationCommand.php` | 64f61ebde14baaf15213ba905d06f563ca8f4eb1:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Data/Accounting/CaptureConfirmationReceipt.php` | 4a3b4b68c35ab4e7a638ffc4f0dbdd70ce9228cf:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Data/Accounting/ManualIngressDeclaration.php` | 72874f3caacbb18ba9b93d8e5dec81dddc96ed25:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Data/Auth/CurrentDeviceSession.php` | bf9cd7185e0a24f6f54e632d5e54572136cd51be:100644 | P5_IDENTICAL | bf9cd7185e0a24f6f54e632d5e54572136cd51be:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalCalendar.php` | 82d385dc2db26e6a4f7f0fd4497cbf79022109a3:100644 | P5_IDENTICAL | 82d385dc2db26e6a4f7f0fd4497cbf79022109a3:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalCostAssessment.php` | b74dce556376dd4d436487c1692497a595f7bf04:100644 | P5_IDENTICAL | b74dce556376dd4d436487c1692497a595f7bf04:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalFingerprint.php` | ac54252ebf1011e292b8803f9ecba9e581d2fb7a:100644 | P5_IDENTICAL | ac54252ebf1011e292b8803f9ecba9e581d2fb7a:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalQuote.php` | c39b833b9fb7c1e3293f0abd33c20de4350a5bfc:100644 | P5_IDENTICAL | c39b833b9fb7c1e3293f0abd33c20de4350a5bfc:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalResult.php` | e5a0746cc7b0ed5e302d9f5b60be49b60618528f:100644 | P5_IDENTICAL | e5a0746cc7b0ed5e302d9f5b60be49b60618528f:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalRuleInvalidation.php` | cb82f4e8f6515dc2128772f40cd7c8a511a05532:100644 | P5_IDENTICAL | cb82f4e8f6515dc2128772f40cd7c8a511a05532:100644 |
| `vaultflow_backend/app/Data/Fiscal/FiscalStatus.php` | 74d9c34d023a293d0888a01e2d63ae1f5b158b67:100644 | P5_IDENTICAL | 74d9c34d023a293d0888a01e2d63ae1f5b158b67:100644 |
| `vaultflow_backend/app/Http/Controllers/Api/V1/AssetController.php` | 3eb1e0a2279a0a9e53c01c35b4221116181c2756:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Http/Controllers/Api/V1/AuthController.php` | 1c314e42410452b7b28918ac1f38433fe08aa353:100644 | P5_IDENTICAL | 1c314e42410452b7b28918ac1f38433fe08aa353:100644 |
| `vaultflow_backend/app/Http/Controllers/Api/V1/SmartCaptureController.php` | 43555ef1edf5c54e9f2cac506390183efce32eb8:100644 | P5_IDENTICAL | 43555ef1edf5c54e9f2cac506390183efce32eb8:100644 |
| `vaultflow_backend/app/Http/Controllers/Api/V1/TransactionController.php` | cc6b3ed345fbf929c6f3d63bb0d23edbff54fad7:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Http/Middleware/EnsureCurrentDeviceSession.php` | 2be5e557f56e411d880950af51347898b6704bbd:100644 | P5_IDENTICAL | 2be5e557f56e411d880950af51347898b6704bbd:100644 |
| `vaultflow_backend/app/Listeners/SendTransactionPushNotification.php` | c512fbe876c192329ce71c95b494eff172e6e542:100644 | P5_IDENTICAL | c512fbe876c192329ce71c95b494eff172e6e542:100644 |
| `vaultflow_backend/app/Repositories/AssetRepository.php` | 92b001f21a4a64052091b19d6578968b4f45b00a:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Repositories/TransactionRepository.php` | b6e00ea8febd83a8707c27e7ac94ecb0a74a5d5a:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Responses/AuthFailureResponse.php` | d6c55bec7d13c0ef6834bb48af239c63decf2be5:100644 | P5_IDENTICAL | d6c55bec7d13c0ef6834bb48af239c63decf2be5:100644 |
| `vaultflow_backend/app/Services/AI/CaptureDraftRegistry.php` | 11dcb382a14bacd238a826d81944069638055896:100644 | P5_IDENTICAL | 11dcb382a14bacd238a826d81944069638055896:100644 |
| `vaultflow_backend/app/Services/AI/CaptureDraftReview.php` | eb00139f67374dbccbffa9f92083ed51777e9a43:100644 | P5_IDENTICAL | eb00139f67374dbccbffa9f92083ed51777e9a43:100644 |
| `vaultflow_backend/app/Services/AI/SmartCaptureService.php` | bd2a33c401a641c6fb89fa7ba91078676cc108fe:100644 | P5_IDENTICAL | bd2a33c401a641c6fb89fa7ba91078676cc108fe:100644 |
| `vaultflow_backend/app/Services/Accounting/AccountingPeriodVerificationService.php` | e23beebe137b82b57130c8427c9598a564f3fd06:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/BudgetService.php` | 079f70301328fe3535ac84f27ab7b89dd4bf8b99:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/CapturePostingCandidate.php` | 48367f6de6f98df8e618d8a63494695e30e18cc8:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/CashFlowClassificationService.php` | 8271a9f729ebe5ca2048f704711a26126afb60b9:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/EconomicClassificationRegistry.php` | da17d20b37e7584715d20dc75754a4858dc2dc56:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FinancialAlertEvidence.php` | 2f2df3a12ec5b26e2748404b74afc4eaa8c74fe5:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FinancialAnalyticsService.php` | 34a03db76354f9e6c5940ba0f3af7b15e050b3e0:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FinancialDossierReadModel.php` | 250c349c39975d2e801a3b4dbc66b22dbb699dd2:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FundAllocationDeclarationHistory.php` | 9f20f9820ef56205940366399047559483eb8e10:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FundAllocationPreview.php` | cabc929a96ba6c63539bb5714033c28a3a7ade9b:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/FundConfigurationRegistry.php` | 39575ecee99d6bae4955b90fffddf4e9ad7259ba:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/HeldRevisionConsumption.php` | 7f35b5bc7ad4519b0992aff8d1a4c59e489ea8be:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/HeldRevisionCorrectionProof.php` | a8a26ea29fbfe322714daafb4c8b5359cff86149:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/HeldRevisionDispositionRules.php` | 20abf9a076ef4ed4d813242930366c0acc5d4a15:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/HeldRevisionDispositionValidation.php` | 5ecc19b04364251614abd2b7cdaf020ac478357d:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/HeldStatementRevisionStatus.php` | b5a971249feaa772398e3c5fb842db334b4df3e0:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/LedgerJournal.php` | 80e75c7b0d23c7cf140b7b862496270774a34d48:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/ManualIngressHistory.php` | 413abb9cdc9018f74866a4dd274481b38e27d15e:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/ManualIngressIdentity.php` | 694bd6f3c5bbbc5984e646bc3d7b1601e21dce50:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/RecurrencePlanPreview.php` | 66cde69b603ef18fb4cf553ef4718fbc1a3c2e62:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/RefundLinkRegistry.php` | 3507da11c9eadd4b9fdb63946f29ff98d8215265:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/SalaryPostingBasis.php` | 591f3682f1d7bad488f14f253d5555931a3fea47:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Accounting/VehicleCostPlanService.php` | 534a6db0c763a814f81b72dae34c4332a7ca06a3:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/AssetService.php` | aa5b096c193dce94ca6bc16565e13d7236c37a97:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/app/Services/Auth/ConsumedDeviceCredential.php` | 1f495fb4b36fd190dca24e963a0432081224ee4c:100644 | P5_IDENTICAL | 1f495fb4b36fd190dca24e963a0432081224ee4c:100644 |
| `vaultflow_backend/app/Services/Auth/CurrentDeviceSessionVerifier.php` | cf1d054dad434439ebad04a8dbdd807e143644d4:100644 | P5_IDENTICAL | cf1d054dad434439ebad04a8dbdd807e143644d4:100644 |
| `vaultflow_backend/app/Services/Auth/DeviceSessionAuthentication.php` | f4961c24fc97a3888648e5afbd6fad5502029c9f:100644 | P5_IDENTICAL | f4961c24fc97a3888648e5afbd6fad5502029c9f:100644 |
| `vaultflow_backend/app/Services/Auth/DeviceSessionService.php` | 3b9275f52f71491e705395081b8ab63b8edcd70f:100644 | P5_DIVERGENT | 10d7254bc1258ddd284caf57c8f7889c1b9c9c4a:100644 |
| `vaultflow_backend/app/Services/AuthService.php` | 2a978fe2f8cc1c7ee764773fa80c00ff96164282:100644 | P5_DIVERGENT | 4c023915e6de0480b9a40489274c59a0e73d02ff:100644 |
| `vaultflow_backend/app/Services/Fiscal/FiscalRule.php` | 7672af5d2f299dc8ca22b235a449749b74789e23:100644 | P5_IDENTICAL | 7672af5d2f299dc8ca22b235a449749b74789e23:100644 |
| `vaultflow_backend/app/Services/Fiscal/FiscalRuleRegistry.php` | f9b81346bd7969cd2282bdb8b5aa16fcc45a66ae:100644 | P5_IDENTICAL | f9b81346bd7969cd2282bdb8b5aa16fcc45a66ae:100644 |
| `vaultflow_backend/app/Services/Fiscal/TaxCalculationService.php` | 0b6aa727f3cd32628481082db06aef865aa68588:100644 | P5_IDENTICAL | 0b6aa727f3cd32628481082db06aef865aa68588:100644 |
| `vaultflow_backend/app/Services/Notifications/FcmHttpProvider.php` | 47877576b8eb015d988d90f69854f9e0c4c42d49:100644 | P5_IDENTICAL | 47877576b8eb015d988d90f69854f9e0c4c42d49:100644 |
| `vaultflow_backend/app/Services/TransactionService.php` | 45924664c729c78659d6003c98a433588d172422:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/bootstrap/app.php` | 3b32add783d00fa700bd4d515ff72bfbc9766f52:100644 | P5_IDENTICAL | 3b32add783d00fa700bd4d515ff72bfbc9766f52:100644 |
| `vaultflow_backend/database/migrations/2026_11_29_210000_create_accounting_journal.php` | 2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_11_29_210400_create_ledger_refund_links.php` | 5dea9e773959dae416701d32d8bcea0d98d8511f:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_11_29_210500_create_ledger_refund_reaffirmations.php` | 118ae43f7504e64c8f4818a538de4f11bc7c76f7:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_11_29_210600_create_budget_plan_versions.php` | 88bea4fd7bfc78a444b5b6888e068ac3fd3323d2:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_11_30_010000_create_device_sessions.php` | 3f85810509344c8928fb0d979bae87a0a5d3e442:100644 | P5_IDENTICAL | 3f85810509344c8928fb0d979bae87a0a5d3e442:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_010100_bind_device_credential_integrity.php` | 55f62fd52a1b42bde792cc8aa9a470c167fe573b:100644 | P5_IDENTICAL | 55f62fd52a1b42bde792cc8aa9a470c167fe573b:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_010200_guard_device_session_transitions.php` | c3e1ff3b874ee0631144180a9ed94cf80c403907:100644 | P5_IDENTICAL | c3e1ff3b874ee0631144180a9ed94cf80c403907:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_010300_create_device_credential_consumptions.php` | 50f7dc2055ea7ed3bada08129a1f5e9471b6c9fb:100644 | P5_IDENTICAL | 50f7dc2055ea7ed3bada08129a1f5e9471b6c9fb:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_010400_create_capture_draft_registry.php` | fb73cf71ccd9abc1158d036df9dc566d0bbb63b6:100644 | P5_IDENTICAL | fb73cf71ccd9abc1158d036df9dc566d0bbb63b6:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_010500_create_capture_draft_review_events.php` | 67e8497b3b60869bb7bb47d2175a4a076ae1486a:100644 | P5_IDENTICAL | 67e8497b3b60869bb7bb47d2175a4a076ae1486a:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_233100_add_capture_confirmation_reference_keys.php` | 806a4b536d7373631312d8bd28a51c296c08b626:100644 | P5_IDENTICAL | 806a4b536d7373631312d8bd28a51c296c08b626:100644 |
| `vaultflow_backend/database/migrations/2026_11_30_233200_create_capture_confirmation_receipts.php` | 823b57b1ef5a6648e884522ba74ae1314c09f7ae:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_11_30_233300_create_manual_ingress_receipts.php` | f57df376fce81479cd570acb7c1cd7049289f68e:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_12_01_000100_create_fund_configuration_versions.php` | 545e5905a75db1483010a8ac506a68b422b621a7:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/database/migrations/2026_12_01_000200_create_fund_allocation_declarations.php` | 591cb451f9190777cb90851019a4ccff10ec8f75:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/lang/en/auth.php` | d1b53c878065093a728b89795e0a7ef348d62527:100644 | P5_IDENTICAL | d1b53c878065093a728b89795e0a7ef348d62527:100644 |
| `vaultflow_backend/lang/it/auth.php` | b7d928979f8b765df5ae9587ebb7194163557d74:100644 | P5_IDENTICAL | b7d928979f8b765df5ae9587ebb7194163557d74:100644 |
| `vaultflow_backend/routes/api/v1/auth.php` | 6f65c55741fcecfa58657a161f15f73e215e89b1:100644 | P5_IDENTICAL | 6f65c55741fcecfa58657a161f15f73e215e89b1:100644 |
| `vaultflow_backend/tests/Feature/ApiAuthorizationBoundaryTest.php` | b8a919556cfbf228bdd52ea0032dcd873840cc51:100644 | P5_IDENTICAL | b8a919556cfbf228bdd52ea0032dcd873840cc51:100644 |
| `vaultflow_backend/tests/Feature/AssetPartialUpdateBoundaryTest.php` | 35865a223bef3c4d5a1a2fce613e444e51c4f77c:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/AuthResponseSafetyTest.php` | 72ae7d03858792fb95cc1a21434eca6f9e25f5bb:100644 | P5_IDENTICAL | 72ae7d03858792fb95cc1a21434eca6f9e25f5bb:100644 |
| `vaultflow_backend/tests/Feature/CaptureConfirmationConcurrencyTest.php` | b1384a2ed1d85e278186267fe145f5d1e0640596:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/CaptureConfirmationTest.php` | 215243acafc9b37a49a6127feb358ec7dffcc0dd:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/CaptureDraftRegistryTest.php` | f31d90d4dbd6c0b9aa0b6c5fcc4a55df42e585f0:100644 | P5_IDENTICAL | f31d90d4dbd6c0b9aa0b6c5fcc4a55df42e585f0:100644 |
| `vaultflow_backend/tests/Feature/CaptureDraftReviewTest.php` | 18cf32b2e786869fd62679cf23c4710c5a3479b1:100644 | P5_IDENTICAL | 18cf32b2e786869fd62679cf23c4710c5a3479b1:100644 |
| `vaultflow_backend/tests/Feature/CurrentDeviceSessionTest.php` | 37478165dde4016c6ec3c649793dbd63a8da2b87:100644 | P5_IDENTICAL | 37478165dde4016c6ec3c649793dbd63a8da2b87:100644 |
| `vaultflow_backend/tests/Feature/DeviceSessionAuthenticationTest.php` | d94a69ec520db6cd9e28dbb80d22d14101da710d:100644 | P5_IDENTICAL | d94a69ec520db6cd9e28dbb80d22d14101da710d:100644 |
| `vaultflow_backend/tests/Feature/DeviceSessionConcurrencyTest.php` | bc4e3bfae30eeaa648c90421d5d1b4a3e715530b:100644 | P5_DIVERGENT | ea7710bf05946ef97943e30c5e5a5d6413191dca:100644 |
| `vaultflow_backend/tests/Feature/DeviceSessionServiceTest.php` | 3b3b211babaa833fdeb9edd107e85ddc565a9407:100644 | P5_IDENTICAL | 3b3b211babaa833fdeb9edd107e85ddc565a9407:100644 |
| `vaultflow_backend/tests/Feature/DeviceSessionTransitionTest.php` | ee66d4f79c63fea3db10bc6ff46f94f227f439ef:100644 | P5_IDENTICAL | ee66d4f79c63fea3db10bc6ff46f94f227f439ef:100644 |
| `vaultflow_backend/tests/Feature/FinancialActualsTest.php` | 9693b239049e6008d0423b0642a0b2cb13bf8460:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/FundConfigurationRegistryTest.php` | f590d971c700f641bf6fe7df2b84c81c9f112c7d:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/LedgerConcurrencyTest.php` | 764145aa5ef4dcf06ad510649bede70563da42c8:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/LedgerJournalTest.php` | efa3cd3f622ad35b82d53d5b57fab079559a8a25:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/LegacyDeviceExchangeIsolationTest.php` | 0125a1e3bde706e7c330d69c4c335682ae20fd9a:100644 | P5_IDENTICAL | 0125a1e3bde706e7c330d69c4c335682ae20fd9a:100644 |
| `vaultflow_backend/tests/Feature/LockedFinancialAlertEvidenceTest.php` | 4a5102b122b9f170cf1aa3e2fce3d2475d0c360e:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/ManualIngressHistoryConcurrencyTest.php` | 7178c7a13bfa4f15c916fb7ec6fa970e7d96c7de:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/ManualIngressReceiptTest.php` | 92be5348da50eaa67fcabf07fd6ea35b1386c401:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/PlatformSafetyHoldTest.php` | 09f41c3880f1eac0b5d121c5e06babef3924560c:100644 | P5_IDENTICAL | 09f41c3880f1eac0b5d121c5e06babef3924560c:100644 |
| `vaultflow_backend/tests/Feature/ReconciledLedgerPostingTest.php` | c9fdab21f0b32b474e377d1881eef207602a02f4:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/RefundLinkTest.php` | 9f078c12c57dcf5970336eea98935d1465eda2c1:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/SalaryLedgerActualsTest.php` | 64d308be0ea44b0a866672f565eb56a7317e2b50:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/StandaloneLedgerPostingTest.php` | e0522f2709e7e7945ffaaf674f169c69c2814c0c:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/TransactionPartialUpdateBoundaryTest.php` | 4a8dbac600885bce165fd0594800a1388d958ab7:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Feature/VerifiedRevisionConcurrencyTest.php` | f28ca8fa4b533f3860a8f8c5fbeaae89b4d32355:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Support/concurrent_capture_confirmation.php` | bdd5220f232c69ce012e767be5c655d36d5d4b8b:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Support/concurrent_device_session.php` | e2d03c2db5545572fcbf145141efc437e5376818:100644 | P5_DIVERGENT | 85e9d71ff6f6c3e2fc0e7958c4319fa53cdb18d8:100644 |
| `vaultflow_backend/tests/Support/concurrent_ledger.php` | 86031dc1dd8ae2c20c8eba482c468740e91ca29b:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Support/concurrent_manual_ingress_history.php` | 8dc0e7d27d917586f820e091eea0fb280ecf7798:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Support/concurrent_verified_consumption.php` | 67a437bb90bbc9fe497b7794fb3b580f5ab48603:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/FiscalQuoteTest.php` | 85bdc399a70739bb19181380bde843c515a563d3:100644 | P5_IDENTICAL | 85bdc399a70739bb19181380bde843c515a563d3:100644 |
| `vaultflow_backend/tests/Unit/FundAllocationPreviewTest.php` | 9bce6e4e17975bb6b38c53b4f0d942ceb61fbad9:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/HeldRevisionDispositionRulesTest.php` | 67c5070bf3c9af237390fcdda160412ab417de51:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/ManualIngressDeclarationTest.php` | ca3a22d0797b4251c09474babb1d0015494b3de0:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/ManualIngressIdentityTest.php` | 8f23199c7f05e408d28d5f46740848b0260ab644:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/RecurrencePlanPreviewTest.php` | 6d5f2941b4b7d4de86b5dce1a09ff34244848287:100644 | OTHER_P3_SIDE | — |
| `vaultflow_backend/tests/Unit/VehicleCostPlanServiceTest.php` | d0f824781d5b9dc3d23595dc7806a6e3742b905e:100644 | OTHER_P3_SIDE | — |

## Shared-only dependency inventory

- `docs/backend/CONTRACT_CONSISTENCY_REVIEW.md` — 92d206b4ced7d2529ee0cad2768fe55631fd70ac:100644
- `docs/backend/P0_11_RULE_ACCEPTANCE_LEDGER.md` — 24f7d07b564dc698c6d5fefa7a144820c8f1fa2a:100644
- `docs/backend/P0_PROGRESS.md` — 3b1b8453a63af038d4e9796ecf4c8912f4d687e7:100644
- `docs/backend/P2_PAYSLIP_LIFECYCLE_ACCEPTANCE.md` — eaa83bd238e7f612e496fa9b3a50b7aa74d99160:100644
- `docs/backend/P2_PROGRESS.md` — 9a989dab60cfcb425e5c99d90c498803ad3d169f:100644
- `docs/backend/P2_RETAINED_AUTHORIZATION_INTEGRATION.md` — a01f99b472930fcf21021a4eec235f80a379209b:100644
- `docs/backend/P2_STATEMENT_REVISION_ACTIVATION_CONTRACT.md` — da539b90f9c3d912a24bd865428ff687a0f60a52:100644
- `vaultflow_backend/app/Services/Documents/StatementSupplementalTextSourceV1.php` — 125d9d8e88761e59b4efbdf4a11acfb15b8e1a70:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingEvidenceEnvelopeV1.php` — 0b644b741d8584bd49f0aab7a7c37a55f7ca1444:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingEvidenceReceiptV1.php` — 43643592d0ca850f5897864c51376287772b8915:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementNonPostingSourcePinsV1.php` — bbe1c488c7ee4604f1cd60daebad5e54bb5e40c2:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationIntent.php` — 30bf82af96ae7a2a35bd5eab7d79b9ad12b8a2ce:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationIntentV2.php` — 8c4a092db87e0f0f9cb8e3fb002f14db93a4c7eb:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationProofV2.php` — c13d752162b13b3cb3bedd72e8d5bc29698d96c2:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementRevisionActivationValidatorV2.php` — 7b11046159e71bc97cd1b7fca5876a424fe66c1e:100644
- `vaultflow_backend/app/Services/Reconciliation/StatementRevisionReview.php` — f44f63a7f783542c91a04d047946e9bc4e6069fc:100644
- `vaultflow_backend/database/migrations/2026_12_01_010000_create_statement_revision_activation_intents.php` — ae866be54fe6bf03db6f273c2c5013d38d70703c:100644
- `vaultflow_backend/tests/Feature/ObservationSelectionTest.php` — cc92955777421f9dabdeee97f940a6dc0b237903:100644
- `vaultflow_backend/tests/Feature/P2C73ScenarioACoverageTest.php` — 8f09d117121d575cea44435bd624d0c31e0607bc:100644
- `vaultflow_backend/tests/Feature/ReviewedPayslipImportTest.php` — 07e90e6f7d6315bf125cff4b1e26ee3d7be35aad:100644
- `vaultflow_backend/tests/Feature/StatementNonPostingSourcePinsV1Test.php` — 5d46dbe0182c3667bc6cb71bab1ea012df08d777:100644
- `vaultflow_backend/tests/Feature/StatementRevisionActivationIntentTest.php` — a98b3e19fdb7627d0a807b0a00e08ec844187711:100644
- `vaultflow_backend/tests/Feature/StatementRevisionActivationIntentV2Test.php` — e6150cd1d3c7fe5a1a98142a88dd43f983d9a9a6:100644
- `vaultflow_backend/tests/Feature/StatementRevisionScopeConcurrencyTest.php` — 250f00c33af6d05ffc5819784bdf9c056a42148b:100644
- `vaultflow_backend/tests/Support/concurrent_revision_scope.php` — 74507c9a27c26feb74bb66e87d2cb408e2d648fc:100644
- `vaultflow_backend/tests/Unit/StatementNonPostingEvidenceReceiptV1Test.php` — 0b573e69ed82fe96885d7b5a7fe784aa9044b74c:100644
- `vaultflow_backend/tests/Unit/StatementRevisionActivationProofV2Test.php` — 06d111c8c15ea69c7b327d7af4adc6977ff20674:100644
- `vaultflow_backend/tests/Unit/StatementSupplementalTextSourceV1Test.php` — 6ca6e749c887c7ef014b58a9323691f7771665e9:100644


## HUB-07 — COORD-14 reconciliation and conditional P3-A01 subset (2026-12-01)

Exact intake P3 5857194197a66fb362b44f55e4b6910841cd734f, shared 806927c4ec5061299e591ee6ab6faaf2f0031d7e, P5 5e284d29b065b3567d29b94aafe48f5ec3dbb784; P4 63ed96ad09340578ef908d93561762c5dd3c21a5, P6 367f99f23c5aad3cad2b187cb011a2d5d45ee64e observed. Complete P3/P5/shared/base trees rechecked: 137 P3-side, 109 P5-side, 29 shared-side changed paths relative to d89d8cc; zero P3/shared delta intersection, same 56 P3/P5 overlap and 50 equal/six divergent. Counts are path deltas, not merge simulation. Exact Backend 46540594694/job 142277935566 success; Tests:    1 notice, 639 passed (7043 assertions) Privacy push 46540594699 SUCCESS, PR 46540600758 FAILURE metadata. No eligible source transfer.

### Six divergent paths: proposed authoritative selection, not merge result

| Path | P3 blob | P5 blob | Proposed preservation |
|---|---|---|---|
| app/Services/Auth/DeviceSessionService.php | 3b9275f52f71491e705395081b8ab63b8edcd70f | 10d7254bc1258ddd284caf57c8f7889c1b9c9c4a | P5 stale password/2FA check and owner-locked recovery, database broker/session checks and post-commit behavior |
| app/Services/AuthService.php | 2a978fe2f8cc1c7ee764773fa80c00ff96164282 | 4c023915e6de0480b9a40489274c59a0e73d02ff | P5 locked login, legacy credential recheck, reset-link serialization and reset delegation |
| tests/Feature/DeviceSessionConcurrencyTest.php | bc4e3bfae30eeaa648c90421d5d1b4a3e715530b | ea7710bf05946ef97943e30c5e5a5d6413191dca | Preserve expanded P5 peer, completion, recovery and independent owner probes; reconcile original race assertions |
| tests/Support/concurrent_device_session.php | e2d03c2db5545572fcbf145141efc437e5376818 | 85e9d71ff6f6c3e2fc0e7958c4319fa53cdb18d8 | Preserve P5 extended worker, stdin-only synthetic proof, commands and output contract |
| docs/backend/P5_DEVICE_SESSION_AUTHORIZATION_CONTRACT.md | 902b1f537d8e1752a48bb0063f9ee818bf673cec | a7c664dd540b27089505afc76d1eb14211d443a7 | P5 D26-A/B approved scoped policy with existing activation gates |
| docs/backend/P5_PROGRESS.md | a11708ee603ecc633ee8fce5cbf3d203200ac17f | fe8e32e981bdc0bc4229f0ad350bfd5c60f4db55 | Preserve P5 full progress, no truncation |

Static file and line comparison only; P5 owns final choice and P6 combined review. P5 AuthService requires UserRepository::findByEmailForUpdate (P5 blob ea6fde9871e07b85de693d9994cd1e9694f5d59a, actual method checked), ResetPasswordRequest 859f4f9a7c047912097fa617852700384cc9f65f, recovery tests 2c2e00326718428af7db7089443f9f883c044523, separate retained guard a7e631aa30d2458a01fcde03d7b1e060eb207318. Those paths are outside P3 delta; six-file replacement alone is not dependency-closed. P5 C53 exact 276c3dc reported 598/5699 actual CI by Orchestrator/P0.11, no new independent execution here. Current P3 private composition still unbound, RA/MA S1–6 remain open. No source copy or activation.

### P2 journal migration disposition

Respond P2-HUB-COORD13-MANIFEST-001 #40 7295649954. Existing 2026_11_29_210000_create_accounting_journal.php: P3 2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22 vs shared 36597795e7ee1cf5d96ffa759e3194c0493ff07d. P3 adds nullable salary_decision_id FK, source-kind equivalence check and deposit source shape, active allocation/decision/reservation/amount/nonreversed receipt guard; original non-salary path preserves negative reservation/allocation requirements. LedgerJournal explicitly inserts salary_decision_id, prepares SalaryPostingBasis, validates original salary reversal basis; selecting old schema with new journal is incompatible. Shared/P3 salary allocation migration 2026_11_29_200700_create_salary_receipt_allocations.php exact blobs 4c6020dca0a8a7fd3037f59b3a96219dfed486eb/4c6020dca0a8a7fd3037f59b3a96219dfed486eb. Proposed P6 preserve P3 salary guard and P2 canonical producer/strict correction semantics together; fresh-install order salary registries before journal, receipt/config/alloc dependencies as prior. For already-applied older migration, require separately reviewed forward-compatible migration/compatibility disposition, do not assume editing executed migration upgrades database or authorize data reset. No DDL now. P6 old-schema C73 transfer digest must include salary_decision_id only when exact integrated schema supports it, explicit identity and correction cases. Existing #6/#29 held.

### P3-A01 candidate for later review (not B01)

Exact two-file proposal: vaultflow_backend/app/Services/Accounting/FundAllocationPreview.php cabc929a96ba6c63539bb5714033c28a3a7ade9b and vaultflow_backend/tests/Unit/FundAllocationPreviewTest.php 9bce6e4e17975bb6b38c53b4f0d942ceb61fbad9, mode 100644, absent on shared 806927c4ec5061299e591ee6ab6faaf2f0031d7e. Current dependency MinorAmount 231fb19e39785b59bdcb2093faff3b9f250bdf4f and DateRange bb60c7bb13d36116df60f838eb2f8cd9c46a635d equal source/target; Composer json 9d4605d9e49c5bbe6073a4d3f210b835b1f67330 and lock 3438a2ff3f2fe0fac098fd8883ff67b24ad51100 equal; FinancialAnalyticsService source 34a03db76354f9e6c5940ba0f3af7b15e050b3e0 target 6f7369147c5ee37c67e0777b9ab2141cf45d7071 differ overall but complete static monthRange method text identical. No DB/route, no new migration, no actual reserve/ownership/ledger adjustment; test-only pure diagnostic scope. Previously exact bae8d6e Backend 46538316235 634/6927 all three named methods PASS, Guardian C06 0→2 scoped, no full acceptance. Not a complete target CI or new independent execution. Require P6 explicit later batch disposition after B01, re-pin source and target, confirm dependency closure including ext-bcmath/runtime, unchanged scoped assertions, combined exact PG17/privacy and non-author review; no proposed addition to B01 17-path allowlist. #14 owner support case/approved alternative and #16 custodian/scanner qualification unresolved; P6 maximum 90-minute window conditional, NOT active. No eligible transfer, freeze ACK, ref deletion or merge.

