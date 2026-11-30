# P2 — retained mutation authorization integration review (#26/#28/#29)

2026-12-01. Static consumer review and test candidate, NOT a binding, authorization policy, production actor, or independent security acceptance. Shared intake ff561231c0764808f05a92b48ac0a8d8cf97f426. P5 producer 541fbfd65cdcd65a4f7b39e919a316038da5927f, guard a7e631aa30d2458a01fcde03d7b1e060eb207318, strict verifier cf1d054dad434439ebad04a8dbdd807e143644d4, contract e5222451f170724b3892c973eed3a0581b79a2cf. Exact P5 Backend 46535148361/job 142258986846 actual checkout SUCCESS 590/5394/one notice, PG17.12 audit clean; P5 peer tests successor 0f54eea12532e77948bec9225ed427fc1d29cb75 pending review. P3 consumer alignment a0d5e2d782ed8fb41a27991a478188dfd0ecc2f1 reported #26 7294996073; not integrated. No source transfer.

## Exact P2 boundaries

| Path / symbol | Current lock / transaction behavior | Integration consequence |
|---|---|---|
| StatementRevisionDependencies 88ff0ad8 jointDocumentScope | Sorted distinct union of bank imports and payroll links, limit 10000 | Discover before owner, lock exact owned documents, compare complete set after owner; no extra document acquisition after owner. |
| StatementRevisionReview cdc06315 activationPrerequisites / consumptionScope | Nested transaction locks documents then owner, replay-validates correspondence via record, derives held graph | Called inside outer transaction, successful return retains locks. Outside one, return is not a retained scope. Do not treat returned array as a capability. |
| StatementRevisionReview::withVerifiedConsumptionScope | Opens another DB::transaction; callback invoked inside that boundary | Cannot invoke P5 level-one guard from callback in an ambient caller transaction. Standalone level-one callback already holds owner; account locks and final recheck need explicit reviewed ordering. |
| StatementRevisionActivationIntentV2 d279a279 record | Nonlocking existence probe; existing immutable command takes owner only and verifies envelope; fresh path enters withVerifiedConsumptionScope, calls P3 validator, inserts held intent | Existing API is internal intent, not authorization. Historical replay intentionally does not need present source eligibility; current caller authorization is separate and mandatory in future boundary. |
| StatementRevisionActivationIntent 30bf82af V1 | Same historical vs fresh separation; no actual accounting validator | Keep unbound diagnostic; no alternate authorized mutation route. |
| SalaryReceiptAllocation cfa44d75 allocate/reverse | Own transaction; allocate documents then owner, reverse owner only | Retained guard integration is separate from D29; no shared route change. |
| ObservationRegistry 060a3861 record | Own transaction; owner then asset | Not an instrument/custody authority. No automatic #47 binding. |

P5 authorize requires an actual PG READ COMMITTED outer transaction level 1, same DB/model/token connections; derives credential from trusted request principal + original bearer, verifies exact access role/abilities, expiry and family generation; locks owner/family/token then verifies again. Final recheck at outer level before writes/replay. It does not own domain rules or issue a persistent grant.

New test-only acc140fa44b28dc3d24606324fcdc249526accee, StatementRevisionActivationIntentV2Test blob 000e429d2bcb9799398e16640a015c26e9ce272d, test_verified_scope_callback_is_nested_but_read_scope_returns_to_caller_boundary: measures relative Laravel transaction level with existing RefreshDatabase fixture, asserts unchanged scope and no intent/transaction. Authored, not executed. This is diagnostic only; not a true level-one P5 guard or independent DB peer test.

## Proposed composition (review before code)

A single explicit internal outer orchestrator, not a generic callback accepting client authority:
1. Validate canonical command syntax/digests and trusted request context. Probe immutable command existence without locking.
2. Fresh path: acquire bounded complete sorted document union before owner; acquire owner then P5 family/token locks at outer level. Revalidate exact union and source/graph/partition under retained locks; fail and roll back if changed. Never expand documents after owner. A read-only preparation method must use already-held scope, not relock additional documents. Acquire sorted affected P3 accounts only after initial guard; actual P3 state/correction validation and proof pins must match. No external calls.
3. At outer level recheck current credential and domain predicates immediately before persistence. Refactor internal preparation/persistence boundaries so no savepoint rollback or nested write/retry can invalidate guard assumptions. Keep proof derivation server-side; never expose an untrusted prepared DTO as permission. Do not register real validator, route, activation or write actor before exact integration review.
4. Historical replay: immutable positive probe only; owner/family/token under outer level, authenticate exact envelope/digest/version/owner. No document lock expansion, no fresh fallback, no present eligibility requirement merely for historical result. Recheck authorization immediately before returning. Negative probe with concurrent insert must re-evaluate under full fresh lock scope; exact replay only, conflicting command rejected. Denial aborts transaction and response. No retry grant from receipt.
5. Rollback all domain writes on any denial or exception, commit before releasing successful response. Keep credentials, token IDs/digests and current session DTO out of receipts, logs and jobs. Any minimized historical reviewer identity needs explicit separate provenance agreement under D29-C and #26.

Do not simply wrap current V2 record in a guard-first outer transaction: document-first fresh ordering would be reversed. Do not just run guard after current nested write: authorization must precede write and be rechecked immediately before it. Reentrant lock acquisition of known rows is not proof of no scope expansion. Do not change historical exact-replay semantics to force current document eligibility. No production code change proposed as already approved.

## Joint acceptance and gates

| ID | Required evidence | Owner |
|---|---|---|
| RA-01 | True level-one PG17 same-connection/read-committed; reject ambient/nested, wrong connection/isolation; complete document union recheck | P2/P5/P6 |
| RA-02 | Actual peer import/payroll link or reprocess vs fresh command in both orders, no new docs after owner, stale graph/partition denied | P2/P3 |
| RA-03 | Current access only; revoke/rotate/recovery and wall-clock expiry during waits, both orders, unrelated owner independence | P5/P2 |
| RA-04 | Fresh exact V2 real P3 validation, correction pair and digest, no nonposting without affirmative evidence; unchanged ledger/held flags | P2/P3 |
| RA-05 | Historical replay exact command after source invalidation, now unauthorized replay denied, changed digest/version/foreign owner denied; concurrent first insert exactly once | P2/P5 |
| RA-06 | Outer rollback after preparation or denied final recheck, no receipt or journal change, no credential persisted; no nested savepoint recovery continuing on denial | P2/P3/P5 |
| RA-07 | Exact reviewed integrated commit, actual PG17 peer tests and privacy CI, independent review, #14/#16 cleared before merge/release | P6/security |

All RA criteria OPEN for actual joint implementation; existing scoped producer CI remains valid only at tested pins. P5 guard peer tests not duplicated. #29 real validator and D29-C affirmative source remain separate, #28 client replay policy unchanged, #14/#16 block integration/release. No private data.
