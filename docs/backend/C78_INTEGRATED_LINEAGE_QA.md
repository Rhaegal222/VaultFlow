# C78 — independent integrated lineage and repeatable migrations QA

## Mandatory intake
2026-11-30 Europe/Rome. AGENTS and canonical protocol read; all-state issue search returned #6/#7/#8/#9/#10/#12/#13; threads reviewed. Shared HEAD d73beec678fc8754732c0793dca857591c33a938, P3 HEAD 9170422609eb1cb2aef1aa71cc020676719c0053 at intake. #12 fiscal quote/result boundary remains P5-C12/P4-C05 producer/consumer obligation, not covered here. P4 acknowledged #7; no P5 acknowledgment observed in reviewed thread. Exact historical pins used; moving branch heads not implied accepted.

## C78-01 — repeatable migration (#10)
| Pin | Backend CI / job | Independently observed result |
|---|---|---|
| P3 91d2a67 | 46322154522 / 141532500989 | 357 passed, 44 failed, 2043 assertions, one notice; SQLSTATE 42723 duplicate function |
| P2 0dd9bd4 | 46322148452 / 141532482084 | 346 passed, 2147 assertions, one notice |
| P3 35b4ce2 | 46322398894 / 141533305952 | 402 passed, 1 failed, 2566 assertions, one notice; distinct snapshot teardown |
| P2 1ad5130 | 46322567461 / 141533868265 | 349 passed, 2205 assertions, one notice |
| P3 9170422 | 46322800455 / 141534613168 | 408 passed, 2625 assertions, one notice |
| P4 948bf290 | 46322645349 / 141534121640 | 363 passed, 2181 assertions, one notice |
| P2 760f68a | 46322890973 / 141534899191 | 350 passed, 2226 assertions, one notice |

All listed counts verified from existing logs; PG17.12. Suites overlap, not additive. Exact corrected migration 2026_11_29_202600_guard_statement_revision_reviews.php blob eb48cea4e2bec19256520d763885aacf6561d6eb confirmed in P3 9170422 tree, same as reviewed C77 shared. StatementImportApiTest blob 85250d9c6434ff3aef236045ecca5545baef563d ::test_revision_receipt_api_and_database_scope_guards and reprocess test PASS in corrected producer and integrated CI. Scope of C77 receipt assertions accepted at tested pins. Explicit populated rollback/re-run and P6 integration/release gate remain; no real data deletion. #10 scoped QA_ACCEPTED, issue stays open.

## C78-02 — snapshot teardown (#13)
P3 35b4ce2 logs show distinct ReconciliationConcurrencyTest teardown at populated evidence_snapshot guard; transitive test itself PASS. ReconciliationConcurrencyTest blob f0a9d6f3cd2f3fb201d4c06de095c925ae037314 at P3 9170422 reviewed: independent PHP workers with advisory start lock, test DB verification, same-pair confirmation/reversal idempotency, salary/transfer exclusive allocation, owner-scoped finally cleanup of synthetic decisions only. P2 1ad5130 and P3 9170422 suite PASS. No removal of populated rollback guard indicated by correction; explicit rollback preservation regression remains separate. New shared 760f68a replaces cleanup with synthetic owner cascade after history guards; joint CI for this newer source still needed. #13 scoped QA_ACCEPTED for tested fixture cleanup, issue stays open.

## C78-03 — exact integrated source lineage (#6)
ReconciledLedgerPostingTest blob 92ba7035c72c5de141eb3ca6284a998af3c32f8b at 9170422609eb1cb2aef1aa71cc020676719c0053 matches C77 reviewed body. Named test test_transitive_overlap_sources_post_once_and_invalidated_ancestors_never_promote_aliases explicitly PASS in 46322800455. Exact assertion scope: three overlapping source documents, two economic roots, one atomic posting/replay with four identities, extra alias downgrades both accounts, intermediate/root invalidation leaves descendants unresolved, source/resolved/posted coverage distinguished, exact original balances and transit oracle, original journal and source counts unchanged, no legacy transactions, stale replay refused. This narrow integrated lineage regression is QA_ACCEPTED at this pin. No full coverage qualification, multi-period out-of-order cold-start salary oracle, replacement identity activation, economic classification of documentary postings or stable P5 read API certified. #6/#8/#9 stay open. PR privacy run 46322806859/job 141534631477 logs confirm prevention_pr_parent_mismatch=1; push 46322800497 success. PR gate remains fail-closed, not a confirmed exposure.

## C78-04 — newer producer chronology (separate source pin)
At 760f68ae8cbadddcc3e23028707d86df5715c808 migration 2026_11_29_202800_guard_transfer_lifecycle_history.php blob ddd19345cee31267cac0d54d138eb7a60cbd9d7b body reviewed: ordinary UPDATE/DELETE blocked across confirmation, rejection, reopening and reversal; authorized owner cascade exception; causal reversal/reopening and reopened-confirmation timestamp checks; existing chronology checked before installation. StagedTransferReconciliationTest blob 6e56ef944d5b277376fa9e464e965af30548c739 ::test_transfer_history_rejects_rewrites_deletion_and_backdated_events_but_allows_owner_cascade PASS, verifies backdated reopening/reversal refusal, four history tables immutable, actual synthetic owner cascade, zero transactions. Timeline cutoff test body reviewed: historical status excludes later events and returns null source_validity_as_of/coverage_as_of, posting_authority=false, authorization and invalid cutoff assertions. This is recorded decision chronology, not historical source validity or full as-of ledger. New history guard absent from earlier P3 exact integrated pin, no cross-pin acceptance. Owner cascade test not full product erasure or authorization to delete real data.

## Coordination evidence
- [#6](https://github.com/Rhaegal222/VaultFlow/issues/6#issuecomment-7264432546)
- [#10](https://github.com/Rhaegal222/VaultFlow/issues/10#issuecomment-7264432993)
- [#13](https://github.com/Rhaegal222/VaultFlow/issues/13#issuecomment-7264433317)
- [#8](https://github.com/Rhaegal222/VaultFlow/issues/8#issuecomment-7264433673)
- [#9](https://github.com/Rhaegal222/VaultFlow/issues/9#issuecomment-7264434017)

No new issue for already tracked findings. No application edits, fresh QA execution, personal repository access or deployment. Baseline 3/10, continuous ACTIVE; official 52 PARTIAL/8 ABSENT/3 DIVERGENT/2 DEFECTIVE remain; 349 conditional gates retained; C76 inventory 417 paths not refreshed. Scoped QA is not package/issue closure or owner policy approval. Next C79: verify explicit populated rollback/rerun assertion, exact P3 pin with latest P2 lifecycle guard, multi-period cold-start oracle, targeted current consumers/residual gates and P0.06 PR privacy coordination.
