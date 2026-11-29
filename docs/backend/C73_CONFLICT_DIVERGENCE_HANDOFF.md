# C73 — conflict and divergence disposition, legacy integrity review

Evidence pin f89a61e04ada119f3e77de25f4f516f68e4723e9; source registers exact blobs: CONTRACT_CONSISTENCY_REVIEW.md=bd9293fce3f5e41defbd1806c15d2c58ec714b3a; BUSINESS_RULES_CATALOG.md=b7d35b53db5cbcb2b3d31bdc65185279fec91006; FUNCTIONAL_PARITY_MATRIX.md=e43a1cf61b441f3e24bb004f7baa57e592346b2d; ACCEPTANCE_TEST_MATRIX.md=bc0d0f2e92fbbed57b112c09a062be66d34f369a; P0_11_RESIDUAL_INTAKE.md=a38c7e022ae1f303ff799b8857314130fc656c48. CI 46319309273/job 141523468486: 331 passed/1931 assertions/one notice, PostgreSQL 17.12, Composer audit no advisories; privacy 46319309284 success (not historical erasure). No direct execution of tests or source edits by QA.

## Current conflict decision overlay

All 22 existing conflict IDs verified unique; 7 APPROVED, 3 DERIVED, 6 TECHNICAL, 5 OWNER_INPUT, 1 EVIDENCE. Historical C49 classification for CON-08 is superseded by explicit owner approval, not a new inferred approval. Status denotes policy disposition, not implementation acceptance. Preserve prior technical obligations and named owner/package dependencies in CONTRACT_CONSISTENCY_REVIEW.md. No policy chosen on owner's behalf.

| Conflict | Current policy disposition | Owner package/gate | Current evidence and remaining boundary |
|---|---|---|---|
| CON-01 | DERIVED — G-01 | P2-C01 / P3-C01 | C70: FinancialPostingPort only; P2 no posting, P3 atomic boundary remains. |
| CON-02 | APPROVED | P2-C02 / P3-C04 | C68–C73: reviewed exact/residual, rejection/reopen, versioned window, legacy guards and review intake verified in scoped tests; actual reclassification and safe quarantine acceptance open. |
| CON-03 | APPROVED | P3-C02 / P3-C01 | C70: mutable legacy CRUD not immutable period authority; future P3. |
| CON-04 | APPROVED | P3-C06 | C71: fund allocation implementation not identified; future P3. |
| CON-05 | OWNER_INPUT — no double deduction already required by G-02 | P3-C06/C09/C12 / P4-C02/C04 | Owner input: overlap/priority/release rules. No double subtraction already binding under G-02. |
| CON-06 | TECHNICAL | P3-C09/C11 | C64/C70: shared coverage-aware actual analytics and savings measurement dependency not established. |
| CON-07 | DERIVED — G-01 and timing clarifications | P2-C04 / P3-C10 | C71: declared obligations and current allocation subset verified; P3 schedule/coverage remains. |
| CON-08 | APPROVED | P2-C04 / P3-C10 | Explicit owner approval in section Owner approval — CON-08; no new policy. C65/C71: whole reviewed receipt and current view subsets; exact bounded splits, verified partial links, multi-obligation allocations and late evidence still required. |
| CON-09 | DERIVED — coverage clarification | P2-C03 / P2-C01 / P3-C09 | C62/C65: source/import/current coverage partial; posted completeness separate. |
| CON-10 | APPROVED | P2-C05 / P2-C06 / P4-C01 | C62/C63/C65: withdrawal tombstone, owner lock, declared observations and FX; independent provider and complete discrepancy/pin lifecycle remain. |
| CON-11 | TECHNICAL — ledger authority binding under G-01 | P2-C06 / P3-C08/C09 / P4-C01 | C63/C68: declared-only valuation, no duplicate economic exposure or provider proof; P3 ledger remains separate. |
| CON-12 | OWNER_INPUT | P3-C03/C05/C07/C13 | Owner input: calendar anchor, month-end fallback and holiday adjustment. Rational planning factors separate. |
| CON-13 | OWNER_INPUT | P4-C02 | Owner input: default contribution timing and sustained crossing if exposed. C67 explicit target direction and horizon gap. |
| CON-14 | TECHNICAL | P4-C03/C05 | C69: registry dispatch only; inert versioned workflow/import and approval remain. |
| CON-15 | TECHNICAL | G-03 / P4-C05 / P5-C12 / P3-C08 | C68/C72: explicit tax estimates, no qualified fiscal rule or complete debt flows; G-03. |
| CON-16 | OWNER_INPUT | P5-C09/C10/C08, G-04 | Owner input: provider opt-in scope/expiry, retention and permitted fields. C71 immediate SmartCapture writes not canonical draft. |
| CON-17 | TECHNICAL | P5-C01/C02/C05, G-04 | C73: keyed legacy import owner lock/no-store only; not device-scoped sync and reauthorization lifecycle. |
| CON-18 | TECHNICAL | P5-C06/C07 | C71: push transport only, no durable condition/delivery separation or safe payload proof. |
| CON-19 | OWNER_INPUT | P5-C04/C02 | Owner input: offline grace and provider outage policy; default deny remains baseline requirement. |
| CON-20 | APPROVED | All, P6 | C73 CI PostgreSQL 17.12 PASS; production restore and release separate. |
| CON-21 | APPROVED | G-02 / P3-C08 / P4-C01/C02/C05 / P5-C12 | C70/C72: float legacy DTO and estimates remain, exact settlement and statutory convention gates. |
| CON-22 | EVIDENCE | P0.11 / P1–P3 | P1 supported scope owner completion retained; independent full-contract and residual consumer acceptance open. |

## All 13 current non-PARTIAL rule dispositions

Eight ABSENT, three DIVERGENT, two DEFECTIVE. Current classifications preserved, C70 scenario groups and C71/C72 evidence classes retained. Source comparison below uses previously recorded sanitized audit locators, not an independent fresh read of unsafe historical source bodies. Exact historical applicability remains a gate.

| Rule | State | Owner | Current source/contract boundary | Acceptance evidence class |
|---|---|---|---|---|
| BR-03 | ABSENT | P3-C03 | RecurrenceNormalizer absent in scoped inventory; seven frequencies, unknown rejection, calendar policy CON-12. | NO_DIRECT_CANDIDATE |
| BR-07 | ABSENT | P3-C06 | Fund-period allocation absent; CON-04 approved, concurrency and unique active aggregate. | NO_DIRECT_CANDIDATE |
| BR-17 | ABSENT | P3-C06 | Explicit owned source/destination and atomic fund+ledger entries absent; CON-04/05, no fallback. | NO_DIRECT_CANDIDATE |
| BR-20 | ABSENT | P5-C05 | Durable sync absent; CON-17, no client authority; keyed legacy receipt not sync. | NO_DIRECT_CANDIDATE |
| BR-21 | ABSENT | P5-C04 | Entitlement registry absent; CON-19 owner policy, authorization independent. | NO_DIRECT_CANDIDATE |
| LMF-11 | ABSENT | P3-C13 | Recurring merchant/instalment detector absent; coverage-aware cessation, CON-12. | NO_DIRECT_CANDIDATE |
| LMF-16 | DIVERGENT | P4-C02 | C67/C72: nominal vs effective rate and signed month-zero threshold counterexample, C67-03/04; CON-13. | ASSERTIONS_REVIEWED_PARTIAL |
| LMF-19 | DIVERGENT | P5-C10 | C71: read-only assistant absent as distinct authority; SmartCapture immediate create; CON-16. | ASSERTIONS_REVIEWED_PARTIAL |
| MOB-02 | DEFECTIVE | P5-C01 | C72 AuthService logout current token only, refresh no paired rotation; CON-17/G-04; no live exploit. | ASSERTIONS_REVIEWED_PARTIAL |
| MOB-03 | ABSENT | P5-C03 | No one-use desktop QR challenge in current scoped routes/schema; mocked client cannot authorize. | NO_DIRECT_CANDIDATE |
| MOB-07 | DIVERGENT | P5-C09 | C71: immediate SmartCapture writes, no reviewed draft; CON-16/G-01. | ASSERTIONS_REVIEWED_PARTIAL |
| MOB-11 | DEFECTIVE | P5-C06 | C71: financial amount/category push and raw provider error log, no allowlist; CON-18/G-04. | NO_DIRECT_CANDIDATE |
| MOB-13 | ABSENT | P5-C11 | No dedicated support ticket/staff transition in scoped tree; owner/staff permissions and bounded cursor. | NO_DIRECT_CANDIDATE |

All 349 mandatory affected-consumer gate IDs checked unique and preserved OPEN_BLOCKING_IF_APPLICABLE; no applicability clearance inferred from path routing. Original 1726 blob residual IDs unchanged. Known-scope conflict and divergence registers now consolidated, but .04 and .09 remain PARTIAL due historical material applicability and outstanding policy input; .07 technical/interface obligations separate. P0.11.06 remains READY_FOR_OWNER_ACCEPTANCE / formal PARTIAL: user's continuation request does not explicitly approve the scoped closure; no owner acceptance recorded. Baseline 3/10 completed known scope; CONTINUOUS active.

## C73 legacy integrity exact evidence

Migration 2026_11_29_202100_protect_legacy_linked_movements.php @ 0aebf91c474d3a1c971af1c8dfaeb8fae0d5a2e0: partial inbound index, BEFORE UPDATE/DELETE trigger checks existing flag/outbound/inbound; identity mutation/delete denied 23514, narrow second reciprocal write allowed, owner cascade preserved. Does not validate initial INSERT or first link on unprotected row, amount/currency/owner uniqueness on new pair at database boundary; privileged writes/noncooperative races remain. AssetRepository @ d495f51543988a56a0346746f17226ceca4318e6 delete locks owner/asset and rejects protected references, no balance authority. EnsureTwoFactorVerified @ dfec650a11763316b2cbca13cdc5cbff8c3280b3 wraps direct 401/403 in private response helper; prior CI failures 46318868100 and 46319043613 now resolved in tested route. routes/api/v1/transactions.php @ 300aab82407b0660fb902133cf6ee4f9879e6ba3 private import/review GET/POST, full token/throttle. LegacyTransferReview @ 5a67597806efe80376906069058b2f3f7eabab41 inspect/request/snapshot: owner lock, owned target and bounded 100 inbound, foreign existence affects safety state but foreign identifier/count/financial data omitted; snapshot explicitly unqualified/nonposting, current window not historical authority. Encrypted reason/snapshot/digest and idempotent owner+operation receipt; no unlink. LegacyTransferReviewController @ cce9327155011fd3192f689ccbd7f72de66bd5ed show/store validated operation/reason, 201/200. Migration 2026_11_29_202200_create_legacy_transfer_review_requests.php @ 47867e719bc25be2a56a95c6e1ccc66149e0f73e encrypted receipt with owner/op PK, guarded rollback; historical receipt replay not current link proof.

| Exact test blob | Named methods observed PASS and scoped assertions |
|---|---|
| LegacyImportApiTest.php @ 1327b0c640ca549ec37d0b02dc5300e4cbe6780a | test_keyed_import_replays_order_and_rejects_changed_payload; test_operation_id_is_owner_scoped_and_foreign_accounts_are_rejected; test_anonymous_and_limited_tokens_cannot_create_receipts. HTTP 201/200, same IDs/order, repeated legitimate rows retained, changed payload denied, independent owners, 401/403/422 private no-store, no unauthorized writes. |
| LegacyLinkIntegrityTest.php @ f666f41e93d80e27b16f32831b3c56d28f054b22 | test_direct_writes_and_asset_cascade_preserve_linked_legs; test_owner_cascade_is_not_replaced_by_legacy_link_guard. Direct amount/unlink/delete and asset FK cascade blocked 23514, API 422, unused asset deletable, owner cascade retained. |
| LegacyTransferReviewTest.php @ 7204b53c96ad2a9ff87bb3e12a0299d0dc9c5a0e | test_review_receipt_is_historical_private_and_does_not_unlink; test_inbound_anomaly_is_visible_without_foreign_data_or_mutation; test_unlinked_movement_is_not_implicitly_classified. Encrypted snapshot/reason, replay, changed reason conflict, no unlink, foreign ID omitted, foreign 404/limited 403, unlinked request denied. |
| ReconciliationConcurrencyTest.php @ 791eb5f97ecd6102201c3d232189ae79b3dd8778; Support/concurrent_reconciliation.php @ de9aae5ad3ff6283b594c84ff07ec51ed0357b5c | test_keyed_legacy_import_is_serialized_across_independent_processes: two separate processes same key both succeed, exactly one replay, same IDs, legitimate duplicates retained, one receipt; competing payload one rejected. Guarded testing/pgsql/vaultflow_test, shared advisory barrier, synthetic cleanup. |
| TransactionTransferMatchingServiceTest.php @ ed20b0b89edd367ad72707791d0eacd73a429e0d | test_inbound_only_historical_link_prevents_automatic_reuse: ineligible historical inbound reference blocks matching, original link retained. |

C73-01 BR-04/P2-C01: C72-05 concurrent keyed replay and private API obligations satisfied for tested paths. Unkeyed/revised data response and financial dedup still not established; no canonical posting.
C73-02 BR-05/P2-C02: existing legacy links protected on UPDATE/DELETE incl FK cascade; INSERT and initial pair authority, noncooperative race, privileged access and historical repair not certified.
C73-03 BR-05/P2-C02/P3-C04/C09: audit intake does not reclassify/unlink, no automatic match or accounting mutation. Safe unresolved/quarantine representation and consumer cashflow coverage must be verified before unlink. Concurrent quarantine slice at 053dbcbac1fa6a7a73da7d09d183b2b6bb443706 indexed only; not accepted from prior CI.
C73-04 CON-08 policy reconciled; remaining five owner-input issues CON-05/12/13/16/19 explicit, no new owner decision. No package acceptance or parity promotion.

Inventory fe6dbcc32d3ba2cbada863c2ebb669e2714d6d1b: 407 exact scoped paths at 053dbcbac1fa6a7a73da7d09d183b2b6bb443706, 238 BODY_REVIEWED/158 SYMBOL_INDEXED/11 TREE_INDEXED, five added/three changed since C72, nine matching scoped evidence blobs refreshed. New quarantine service/controller/migration/routes/test/matcher versions path-only. Acceptance 44 partial reviewed/0 candidate/21 no direct; parity 52 PARTIAL/8 ABSENT/3 DIVERGENT/2 DEFECTIVE. Next C74: actual quarantine consumer impact/CI and targeted sanitized residual gate applicability, .02 detailed rule links and .04/.09 known-scope closure review. No personal repository access, deployment or direct test execution.
