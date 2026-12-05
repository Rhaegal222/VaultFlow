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

## Cycle 011 — current strict-root overlay and RA/MA evidence cross-reference (2026-12-01)

This supersedes the older boundary description above where inconsistent, not the held acceptance contract. Shared intake 5c9a2c087fbc722a2573846dda454942f70cbd0d; StatementRevisionReview f44f63a7f783542c91a04d047946e9bc4e6069fc, Dependencies 88ff0ad8733856e17cad70f22cf8a9feaff1d44e, IntentV2 8c4a092db87e0f0f9cb8e3fb002f14db93a4c7eb. P6 canonical shared spine S1–S6 (a1c603df9316c93bb4de1a8834814fdafc1c1818 at edc1f48fb4054f54f211b49dbc1446c8d82fa8a4) remains authoritative; this is a P2 evidence overlay, not a second integration ledger. All RA/MA criteria still OPEN.

**Current boundary correction:** withVerifiedConsumptionScope(..., requireRoot: true) already checks default/User/FinancialDocument connection identity, level zero/PDO before entry; level one/PDO/PG17/READ COMMITTED before scope and after callback; attempts=1 in strict mode. It calls consumptionScopeWithinTransaction directly and locks the complete sorted union then owner, rereads union and derives verified graph. Default mode still allows nested transactions/attempts=3. This structural read-only boundary is not the P5 credential guard and does not check physical backend identity at each domain call. IntentV2::record still uses default mode fresh and owner-only DB::transaction(...,3) on positive historical probe. Do not expose/bind this record method as the authorized root, and do not duplicate the strict-root implementation. Real retained composition requires dedicated reviewed producer orchestration, no nested retry/savepoint recovery, true trusted principal/bearer, actual P3 validator, fresh nonposting still held, and final recheck outside any nested write. Do not treat callback return as lasting permission.

| Criterion / spine | Exact evidence available | Remaining actual integrated proof |
|---|---|---|
| RA-01 / MA-01; S1/S2 | P2 strict root and StatementRevisionScopeConcurrencyTest 250f00c3 (level-one, ambient and isolation denial, actual peer); P5 C63 4b13b575 nested denial candidate | P2/P5/P3 same PDO/backend/transaction throughout; wrong model connection across all participants; no hidden retry. P5 C64 #26 7318088094 owns guard-only instrumentation; do not duplicate. |
| RA-02; S2 | P2 250f00c3 actual committed vs rolled-back payroll-union expansion and same-membership reprocess; historical correspondence retained. Existing actual CI at a10eed96 46539756304 539/4751 corroborated by P0.11 #29 7295665548 | Both actual command-first and source-first order, newly linked bank/payroll and reprocess, exact stale graph/partition denial, no extra document acquisition after owner. Existing read-scope tests are not actual V2 writes or opposite-order command tests. |
| RA-03 / MA-04/05; S3–S5 | P5 C59 existing actual guard-only expiry/revocation, C61 598/5759 reported and corroborated; C63 39bfaecd4e3dc78cad9244bc68e0390d337515c6 test candidate independently commits unrelated-owner synthetic marker before blocked owner release | Actual fresh/replay domain command, credential transitions and natural expiry under domain wait, unrelated-owner progress with real receipts and balances, same credential/family evidence. C63 new exact CI not verified. |
| RA-04 / MA-02; S3/S6 | IntentV2 validates scope/partition, requires bound validator and proof digest/pairs, refuses fresh nonposting; V2 test e6150cd1 synthetic validator. P3 MA private composition at 80e75c7b | Real P3 validator, affirmative nonposting evidence per D29-C (no relaxation), exact corrected-consumed pair and unchanged held flags/ledger; actual MA opening/deposit/withdrawal/SET/transfer/CAS, closed period/currency and no legacy/source writes. |
| RA-05 / MA-03; S3/S5/S6 | e6150cd1 exact historical replay after validator withdrawn and document pending, digest conflict and unchanged row; fresh document-first vs existing owner-only lock trace | Current authorization even on stale-source historical replay; positive owner-only path no doc locks or fresh fallback; concurrent negative probe then first insert under complete fresh scope: valid scope -> exact replay once; invalidated scope -> fail closed, no owner-first retry in same invocation. Subsequent explicit authorized historical retry is separate. This is a conservative test proposal, not new replay policy. MA current access and changed/foreign identity/no ID leakage separately. |
| RA-06 / MA-06; S1/S4/S6 | P2 synthetic rollback/no intent, P5 staged marker rollback; P3 #36 consolidated patch 8e4f26f7 review-only deferred 23514 and response discard | Real P2 held intent and P3 ledger/receipt staged then final denial, actual deferred commit fault and bounded retryable SQLSTATE proof, exact before/after scalar history, no persisted credential, no response before commit. Capture current-consent replay is not RA historical eligibility or MA exact declaration. |
| RA-07 / MA-07; S6 | Separate prior CI pins only | Exact combined PG17 candidate, independent QA, privacy push and coherent PR CI, #14/#16 disposition. No merge, route or activation. |

P5 C63 exact diff inspected; new guard-only unrelated-owner scenario asserts peer observes free marker committed while blocked worker remains actually waiting, plus both committed after release. Test-only candidate, not P2 producer/MA financial proof. P5 #26 C64 already owns guard-level same PDO/PID work; P3 owns actual manual/capture proof. No new code, test execution or independent acceptance. Preserve P2 document-first fresh and historical owner-only exact command semantics; no inference that immutable intent conveys identity/posting authority. #26/#29/#36/#45/#28 and #14/#16 held. No personal data.

## Cycle 017 — retained fresh/replay entry boundary and fault oracle (review-only)

2026-12-01. Exact scoped baseline aba960f9ebba2a506af6671d16ea49b035f5bf85, feature 82eb121111137ab54497f2a0e15c78780abdf4d0. Backend 46712964996/job142877207621 actual checkout SUCCESS 543 tests/5278 assertions/one notice, PHP 8.4.28/PG17.12, named strict scope PASS 1.32s, audit clean; privacy 46712964918 SUCCESS. This proves the existing strict read-only structural root invokes the synthetic marker callback once for each injected deferred 40001/40P01, not that V2's held intent writer or P5/P3 actual authorization does so. Prior V2 04d64379 and d0235685 actual 542/5130 prove three attempts for each retryable state on the unbound diagnostic path; do not make those retries an authorized policy.

### Concrete change boundary for the future reviewed integration

Pins: V2 8c4a092db87e0f0f9cb8e3fb002f14db93a4c7eb; Review f44f63a7f783542c91a04d047946e9bc4e6069fc; ValidatorV2 port 7b11046159e71bc97cd1b7fca5876a424fe66c1e; P5 guard a7e631aa30d2458a01fcde03d7b1e060eb207318 at P5 7fc7426080d58a53cb11a04e85b74346a9a3ef60. This is a proposed change inventory, not applied source, route, new policy or independent acceptance. Keep P6 S1–S6 authoritative.

- Current V2::record is not an eligible composition unit: it combines untrusted canonicalization, branch selection, transaction, immutable replay and private write; both paths may retry. Reuse its canonical request/digest/envelope checks exactly, not a second canonicalizer, a public prepared-request write API, a wrapper invoking record(), or a second auth verifier.
- Current Review::consumptionScopeWithinTransaction calls batch/404 before lockDocumentScope and derives graph before returning to withVerifiedConsumptionScope callback. Its strict callback is explicitly read-only. Do not silently convert this API into an authorized writer, and do not expose its private graph builder or returned array as a write grant. For a future dedicated producer boundary, split internal lock acquisition from domain validation only as needed and independently review error ordering: absence/ineligible source must not leak domain details to a stale or unauthorized bearer. A lock-discovery miss/ownership conflict must fail closed; no owner-first retry or fresh-path widening to manufacture a historical success. External error mapping must be agreed with P5/P6; no new HTTP status policy here.
- ValidatorV2::validateLocked is the existing P3-owned port. Do not duplicate its algorithm, register a permissive implementation, or accept synthetic correction facts as domain authority. It is allowed to derive and lock affected owned accounts, not acquire additional documents, create postings, promote identity, or recurse into Review. A fresh request cannot proceed without exact verified partition and independently recomputed proof pin; non_posting_evidence stays held.
- Guard::authorize obtains owner -> family -> token locks and compares before/after verifier context. This is current authorization, not a retained grant or a transaction owner. Compare owner/session/credential/generation across repeated checks inside the same physical transaction; original trusted principal and original access bearer only, no client actor or stored context. Do not persist these values in command or receipt data. Keep guard scope distinct from domain eligibility.

### Proposed control-flow contract (inert pseudocode, no exported write API)

```text
trusted server principal + original bearer; canonicalize V2 request
validate transaction root/connection configuration; owner-scoped nonlocking existence probe
one physical PG17 READ COMMITTED transaction, attempts = 1:
    if probe positive:
        lock owner/family/token through current guard
        authenticate immutable command envelope; exact match or deny
        recheck same authorization context immediately before result
        final guard/physical boundary check; return held historical result
    else:
        discover bounded full sorted document union; lock documents then owner
        initial current guard; retain family/token
        re-read exact union; deny drift; derive exact current scope/graph
        if same command now exists:
            authenticate immutable envelope; exact match or deny
            recheck same context immediately before replay
        else:
            validate partition; reject held nonposting
            P3 actual validator locks sorted owned accounts and verifies pins
            recompute proof; recheck current guard after waits, before private write
            insert only held immutable intent (never post or promote)
        final same-context guard and physical boundary check
        return held result only within transaction callback
    any denial/exception escapes callback, aborts whole transaction
after successful outer COMMIT only: release success to caller
```

All initial/final authorization checks are distinct from source-graph checks. Reentrant owner acquisition by the guard is permitted only for an already-held owner; no new document or owner expansion. Historical positive probe is not permission; it never falls through to fresh validation, even if prior row disappears. Negative probe with later concurrent insert remains in full document-first path and rejects stale scope before replay; a subsequent explicit positive-probe attempt is a distinct command invocation requiring current authorization. No catch-and-continue, nested savepoint recovery, retryable command loop, network operation or credential mutation within the callback. Postcommit response delivery failure is not a rollback; do not report an already committed operation as rejected merely because transport failed.

### Exact future joint proof discriminator (RA-01/03/05/06, S1/S3/S4/S5/S6)

| Schedule | Actual integrated oracle (not yet implemented/executed) |
|---|---|
| Fresh, valid current credential, deferred 23514 / 40001 / 40P01 after insert and final check | Each distinct synthetic fault: actual intent insert observed locally, invisible to independent observer before commit; exact driver state and named fault; exactly one outer callback/validator/insert attempt witnessed independently (nontransactional counter), no result returned, physical level zero after rollback. Prior full receipt, source/ledger/credential/family history unchanged. Distinguish injected fault from natural concurrency. |
| Explicit new invocation after any failed commit | Recompute current guard and domain pins, never reuse prior context. Current unchanged credential + valid scope permits one new held receipt, followed by exact replay of that receipt; old credential after committed revoke/rotate or natural expiry denies before write/result, including if previous attempt never committed. Newly issued valid access credential is a separate positive control. |
| Historical positive probe after source invalidation | Current original access bearer, exact immutable envelope; no documents, fresh validator, or insert; sampled and complete lock trace owner/family/token only. Changed digest/version, foreign owner or obsolete bearer yields no receipt identifier or fresh fallback. Verify byte/scalar history from independent observer. |
| Historical replay transaction failure | Inject a bounded retryable SQLSTATE after obtaining the exact historical receipt and final authorization but before outer completion using a test-owned fault mechanism on the same connection. No intent insert; an INSERT trigger on the intent table cannot exercise this path. Exactly one invocation, no result delivered, historical row unchanged; explicit reauthorized replay subsequently returns original ID. No production marker, credential update or fake success. |
| Natural expiry during actual fresh/replay lock wait | Provision fixed access expiry before worker launch; witness actual blocker and passage by server clock, not a deadline edit. Deny with auth reason, no fresh write or historical receipt disclosure; include controlled final-check denial after staged fresh persistence and independent rollback. Supported auth transitions serialized both orders; unrelated owner progresses. |
| Lost response after committed fresh intent | Independently observe exactly one committed held intent, then simulate actual transport failure separately from service result discard. Explicit newly authorized exact retry returns original ID with no extra writes; obsolete bearer denies without receipt leakage. Never auto-retry unknown commit outcome. |

For the first two schedules use the existing RA06 exact prior-row and counter oracles only after adapting to actual integrated root/guard/validator. For replay failure use a separately reviewed test-owned fault, not a production hook or a new ledger side effect. Capture test-side physical connection/PDO/backend and transaction identity across actual reads/writes and denial path; one sampled PID alone is not full proof. Preserve credential and domain catalog/history, exact denial reasons and timing order. Existing P5 G07/G08 guard-only and P2 strict marker tests establish prerequisites, not these combined scenarios. Avoid more marker variants without material defect or agreed acceptance requirement.

### Disposition

Implementation boundary requires exact authorized cross-session candidate and P3 real validator plus P5 guard availability; neither is approved for binding/transfer now. Review by P3/P5/P6/Guardian requested; RA-01–07/MA-01–07 and P5 D03/D04 remain OPEN. #14/#16 and B01 held; COORD23/24 inert runner preparation/review is not authorization for this composition or execution. No new business-rule decision, production source, SQL migration, route, credentials, actual data or active workflow changes.
