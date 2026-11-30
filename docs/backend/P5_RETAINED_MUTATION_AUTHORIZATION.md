# P5 — retained device mutation authorization (internal candidate)

Status: unbound implementation, pending exact CI and independent security/domain review. #26, #28, #45, #29. D26-A/B do not authorize financial writes or client cutover.

## Integration contract

P5 owns App\\Services\\Auth\\RetainedDeviceMutationAuthorization::authorize(User, bearer): CurrentDeviceSession. The authenticated principal and original bearer come from trusted server authentication, never a request actor field or stored credential. No fallback to legacy, refresh, pending challenge or transient browser session. Reuses CurrentDeviceSessionVerifier, not another bearer algorithm.

- The consumer owns a single READ COMMITTED PostgreSQL outer transaction (Laravel level 1, same model/token/default connection). Any required P2 document union locks come first, then this guard (owner -> family -> credential), then sorted affected accounts. Acquire the first guard before account locks. No transaction boundary/savepoint rollback, connection switching or external work between guard and mutation. Infrastructure errors abort the transaction; denial must abort the mutation and replay response, not be caught and continued.
- Recheck using the same principal/bearer immediately before the financial write or replay response after acquiring the domain locks. Locks serialize supported auth changes and protect family/token rows through commit; wall clock expiry cannot be locked and requires the final check. Neither the DTO nor receipt is a persistent grant. Do not retain it outside the outer transaction; do not persist bearer, token digest, credential ID or an inferred actor. Any minimized historical session/generation evidence requires separate reviewed producer/receipt semantics; never current authorization.
- Consumer must independently validate owner scope, command/receipt identity, canonical CAS, idempotency and provenance. No callbacks or financial issuer in this component. Fresh and replay both require current authorization. Legacy and browser mutation transition, real producer binding and public routes remain held.
- Same-transaction auth mutation after a successful check is not prevented by row locks; consumers must not mix rotation/recovery/credential writes with financial commands. Recheck does not guarantee validity at arbitrary later wall-clock time, nor does it provide a database-enforced posting capability. No claim for privileged DDL or arbitrary SQL bypass.

## Acceptance

Two authored synthetic feature methods cover current/foreign/legacy/transient/wrong proof/refresh, rotate/revoke and repeated expiry, nesting denial. Exact CI required. Next independent process tests: missing outer transaction, alternate connection/isolation, actual owner/family/token locks and unrelated owner, both commit orders for revocation/rotation/recovery, rollback and expiry under wait, fresh/replay domain integration. P2/P3 must confirm lock order and reviewed integration, P0.06/P0.11/P6 independent acceptance required. No merge or activation under this candidate.
