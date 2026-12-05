# P5 — #47 consumer cutover review and acceptance boundary

Status: scoped static review of P4 design, not public schema acceptance, security certification or permission to write. R47-3 / COORD-08. P5 pin db998aff9720293ca9ee9f04262498d8091b0862; P4 pin 54935b3370d53c4517b1964c064d0e134e7e23b0. P4 proposal 70567433cf11d69550c90acb2f1e0abc19f86312, internal projection 79c75916868294ffd8eb5a94da05cd3a1e7d4d6d, pure estimator 46b0c676d9cdb298d24881c56a28cf4a68594698, preflight e8ad008e70e34a19ab5c01d310418cbc58fb795d. Existing #47 remains open. No provider, cache, HTTP or client runtime edits.

## Static verdict

Accept direction for a held diagnostic only. The existing indicative projection preserves exact decimal strings and nullable estimates; all basis/P&L/qualified amounts null and qualified/posting_authority false. It has no authenticated position/custody scope, catalog identity/version in the projected wire, evidence identity or snapshot identifier; therefore not suitable as a replacement public holdings endpoint. The estimator checks candidate freshness/cutoffs but does not prove a trusted owned read snapshot. Preflight exposes asset scope and expected catalog ID/version but sets quantity_recorded_cutoff_supported, historical_identity_bound and coherent_snapshot_proven false. It must not be joined to the estimate by alias or supplied IDs to fabricate qualification. P2/P3 R47-1/2 must supply canonical association, quantity units and basis; #25/#30 separately gate egress/FX. No known_at-to-recorded_at inference.

## Verified legacy consumer inventory (exact P5 blobs)

| Path/symbol | Static evidence | Required cutover |
|---|---|---|
| AssetService::getCryptoHoldings dc3e4c31447f076c6859a2c8250e8e4d163a5365 | casts missing quantity/basis to float zero, calculates value and P&L, per-row stale flag | nullable typed scoped server estimate; no legacy balance or basis fallback |
| cryptoPriceService.ts ff420c2fc85b2e90552c19fd8e4b2d388929edc0 | module cache key only sorted coin IDs; catch returns prior cache regardless of key or TTL, accepts stale price and all response coins, global timestamp initialized to current time then overwritten; raw exception console | no cross-scope or stale fallback, no payload logging, per-position evidence and freshness |
| useCryptoPrices.ts 491785734d0f90d78a5342afe25aeada7c96202c | effect depends only on coin key; empty key early return retains state; no owner/session generation invalidation | clear on scope/empty/logout/rotation, cancel or discard superseded response before publication |
| domain/logic.ts cc3cd5897ae16fca4ecd3c256d08be8e716efd88 and AssetCard.tsx b8bca17bf43e2c04adfe7c9212d9d38dbbc94f0e | numeric quantity/basis/price, JS multiplication and gain/loss, only null/NaN guard | render authoritative server decimal strings; no inferred basis or financial arithmetic |
| services/api/apiClient.ts 2a2344aca3ae4cdcef40ce10f68b4c651fc59425 | setToken updates token/localStorage, no cache invalidation or generation contract in this class | trusted opaque local auth epoch, no bearer in key/storage/diagnostics; current auth before publishing results |

Concrete synthetic static counterexamples: owner A loads coin x, owner B same key inside TTL gets A cache without request; different-key request failure can return A prior snapshot even after TTL; same coin key after auth change need not rerun hook; empty asset set retains prior state; stale row with numeric price still displayed; missing basis and positive price may display gain equal to full value. These are control-flow findings, not executed frontend tests or proof of actual disclosure. Existing #47/#27 cover them; no duplicate issue.

## R47-3 authorization and persistence review

- Before any future association mutation: trusted authenticated principal/bearer, outer level-one same PostgreSQL READ COMMITTED transaction. Required document union if applicable, then #26 retained owner/family/token guard BEFORE sorted owned asset/account/custody/stream locks; explicit reviewed global resource order remains required from P2/P3/P4. Reauthorize with same principal/bearer immediately before write or replay result. Guard source a7e631aa30d2458a01fcde03d7b1e060eb207318; independent review and real joint fresh/replay/natural expiry/rollback proof pending. Do not copy auth, invoke guard at nested level or retry whole command implicitly. No external calls in transaction.
- Resolve canonical source and catalog versions under reviewed lock/snapshot rules, not solely from client UUID or digest. Current bearer/ownership is independent of historical receipt validity. Equal key/equal canonical request returns original authorized receipt, changed input rejects, foreign owner cannot distinguish existence. Server recorded time and source chronology are separate. Receipt and revision atomic; no fallback to latest, no automatic retry after uncertain response. Idempotency normalization and exact owned stream authority require producer review; no new policy approved.
- Read scope and auth must be checked on every request; cache keys (if subsequently accepted) include opaque owner/auth epoch, exact position/custody/catalog version, currency, full cutoff/policy identity and schema; invalidate on auth transition, scope, withdrawal/correction, freshness and superseding request. No raw bearer, hash of bearer or personal payload in keys/logs. Prefer no persistent cache for owner evidence pending retention policy. Public market quote cache is not owned holdings cache. Same-origin no-store and client invalidation to be tested.
- P4 proposal's generic owner/asset/stream order is not yet a joint executable lock contract. P5 guard cannot be added after account/custody locks. Design READY_FOR_REVIEW only, implementation HELD. Retention/erasure/tombstone/re-declaration and canonical ownership not decided here; owner approval if new policy required.

## Consumer acceptance matrix (authored requirements, not executed)

| ID | Synthetic scenario | Expected |
|---|---|---|
| CV-01 | unknown quantity vs declared zero, unavailable quote even with zero | null distinct from exact zero, no fabricated estimate |
| CV-02 | decimal quantity 0.000000000000000001, minor 9007199254740993 within PHP int | exact strings across JSON/client, no Number/float roundtrip |
| CV-03 | stale/withdrawn/conflicting quote or mismatched catalog/FX | held/unknown, null amount, no legacy fallback |
| CV-04 | effective/knowledge/recorded cutoffs differ; missing provider timestamp | preserve separate semantics, never substitute receipt/current clock |
| CV-05 | supplied internal estimate without canonical position/snapshot | no public owned valuation; basis, P&L, qualified amount null |
| CV-06 | same coin different owners or two positions with same alias | no cross-position merge or cache reuse |
| CV-07 | logout/rotation, late response from previous epoch | discard and clear; no cache replay |
| CV-08 | empty scope, failed fetch with different key or expired cache | unknown, no prior snapshot fallback |
| CV-09 | wrong schema, number in decimal field, NaN/infinity, missing/null mismatch, unsupported currency scale | reject unsupported/malformed envelope, no conversion to zero |
| CV-10 | qualification/posting true or non-null unbound basis/P&L | reject inconsistent held schema; no accounting or dossier enrichment |
| CV-11 | revocation/rotation/natural expiry during write/replay, rollback/receipt failure | current guard and exact receipt semantics, no side effects on denial |
| CV-12 | logs, cache persistence, cold start and auth refresh | sanitized categorical errors, no credential/financial payload, no dev data |

P4 must provide exact versioned owned producer or explicitly held diagnostic, canonical scope and provenance design, with separate reason codes and decimal/null invariants. P2/P3 must confirm owned basis and snapshot, P6 integrated QA; P5 owns public/client adapter after gated integration. Do not silently replace legacy numeric endpoint with incompatible schema or alter live provider behavior. No public activation or whole #47 acceptance.
