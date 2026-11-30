# P4 — proposed durable asset–instrument association boundary (#47)

Status: design READY_FOR_QA for cross-package review only; implementation BLOCKED on P2/P3 contract and security review. No executable migration, persistent write path, HTTP contract, policy approval or activation. Scope P4-C01, P2/P3 owned evidence, BR-09, #47/#30/#25/#45/#26/#14/#16. Do not treat this proposal as a second accounting system.

## Evidence at intake

P4 10df4a5563b0cead773680bc52ddefe69a7bb10f; shared 47635fe2647e798f9fb16a9efb0ab6dee60008ec. Actual Backend 46535392182/job 142259848571 exact checkout SUCCESS, 625 passed/9345 assertions/one notice, PHP 8.4.28 PG17.12, audit clean. All five CryptoPositionEvidencePreflightTest and five DeclaredAssetInstrumentHistoryTest methods passed. Push privacy 46535392298 and native TLS 46535392209 success, PR 46535400323 failure metadata. The 250d6ed fixture clock failures are resolved at this pin; no change to catalog constraints.

Reviewed P4 branch migration blobs: catalog 7939e80279d6d782c29af334f45e6fc2c26b26dc (exact catalog composite key and database clock), observation registry 046029fa667fa5036e6efc8f4b99ba586b6bc966 (owned asset composite FK, quantity stream without custody or instrument version), history guard 182dce07a82080e7ba4e9aa88696be7e91339612 and chronology guard ea4d7832c418b13895a26ee221498686de697212 (owner lock and immutable revisions). Previous shared P2 custody validator 5d947802 is not a crypto identity producer. Guardian closure register 93606f2ffb7dcb5224c3878ee9b185dc7d447d25 records pending reviewer allocation. No P2/P3 acceptance of the new association contract was observed in #47.

## Proposed ownership and dependency boundary

- P2/P3 must define the canonical owned position/custody/exposure identity and source evidence revision, units, effective semantics, and correction lifecycle. P4 owns market catalog identity and quote selection. P4 must not invent an owned custody identifier or substitute current Asset.crypto_config, ISIN, ticker or price equality for historical evidence.
- Prefer one canonical owned association history with a reviewed P4 catalog reference rather than competing stores. Decide together whether the owner of the durable relation is P2 or P4; P3 must confirm it does not duplicate ledger ownership. The pure P4 declared history is reusable as a diagnostic projection, not the persistence authority.
- P5 retained mutation authorization #26/#45 and replay contract #28 are separate prerequisites before exposing any write command. Internal diagnostic reads do not grant writes. No source or ledger activation by association; #30 directional FX authority and #25 egress remain independent.
- P6 and the designated non-author reviewers validate the exact integrated candidate, including owner isolation, locks and cold-start. No automatic closure from tests.

## Proposed relational shape (logical, not DDL)

| Field or relation | Required invariant |
|---|---|
| association stream | immutable owner + owned asset + canonical custody/exposure scope; unique triple; no fabricated fallback scope |
| revision | stream key + consecutive positive version; unique identity; append-only; initial withdrawal invalid |
| catalog link | exact (instrument_id, instrument_version) referencing instrument_catalog_versions; both required for declared state, both null for withdrawn state |
| source reference | typed immutable source revision identifier plus digest; resolve in canonical owned source, verify owner/asset/custody/units and evidence type; UUID/digest alone insufficient |
| temporal fields | effective civil date with declared semantics, source knowledge instant and DB-assigned finite recorded instant, independent cutoffs; monotonic revision chronology; no future source knowledge at write |
| command receipt | explicit owner-scoped idempotency key and canonical request digest; same key/same input returns original revision; conflict fails before mutation; server timestamps not client-controlled |
| evidence integrity | versioned canonical serialization and digest; recompute on read, compare referenced source; hash is not signature or authorization |
| retirement and deletion | no UPDATE/DELETE/TRUNCATE of history while owner exists; exact retention/owner erasure/cascade behavior must follow canonical privacy policy, reviewed rather than inferred |

No amount, quantity, cost basis, FX rate, credential, provider payload or raw free-text reason stored in this identity relation. Quantity and accounting values remain referenced to their respective producers. No backfill from mutable legacy data and no migration of development data.

## Transaction and temporal design

For review: use the existing owner lock convention; lock owned asset and canonical custody/position in documented global order; authorize retained mutation scope immediately before any write or replay, lock relevant identity stream after owner scope, then verify source and exact catalog revision. Serialize competing version proposals, enforce constraints at SQL boundary as well as service, allocate recorded_at from PostgreSQL clock inside guarded insertion, reject a caller-supplied timestamp as authority. Exact replay returns original revision/receipt (not reselect latest). Rollback must undo the entire command. No external provider calls inside transaction. Avoid conflicting P2/P3/P5 lock orders: exact order and lock coverage require review of their live implementation, not just this sketch.

Read with explicit owner, asset, custody, effective, known and recorded cutoffs. For this proposed pure-history policy, greatest eligible civil effective date wins, then greatest eligible revision; withdrawal tombstone never falls back to older association. Historical correction with earlier effective date does not override later effective date. Do not assume one civil day means a market instant, or treat recorded_at as commit visibility. Resolve catalog version at compatible cutoffs, with no silent upgrade to latest. A consistent cross-domain snapshot requires agreed isolation/lock protocol and evidence capture; multiple separate READ COMMITTED statements or arbitrary supplied history do not prove snapshot completeness. Fail closed if source linkage, quantity coverage, freshness, association identity, catalog or time semantics cannot be established. Keep result held/unqualified, posting false; not a new qualified financial result.

## Acceptance oracle before persistence acceptance

All scenarios must use independently fabricated fixtures and PostgreSQL 17; expected values and failures predeclared. Current ten tests cover only pure declared history and held preflight, not storage.

| ID | Scenario | Expected invariant |
|---|---|---|
| AI-01 | owner A asset/custody vs B; foreign source revision, catalog pair mismatch | deny before writes, no leaked values; both application and direct SQL boundary checked |
| AI-02 | same stream versions 1/2, missing/duplicate version, initial tombstone | only consecutive legal revisions accepted; immutable history remains |
| AI-03 | same command key replay, changed payload, separate owners | original exact receipt for equal replay; conflicting input denied; no cross-owner result |
| AI-04 | correction recorded after earlier cutoff, distinct effective dates and exact microsecond boundary | earlier projection unchanged; new projection only when eligible on all cutoffs |
| AI-05 | withdrawal and older correction, later explicitly reviewed re-declaration | no implicit resurrection; re-declaration only under agreed policy |
| AI-06 | two simultaneous first writes and two same-version successors | one accepted revision per version, losing command exact replay or explicit conflict; use independent PostgreSQL sessions and deterministic barriers |
| AI-07 | transaction failure after insert before receipt and retry | no partial history or receipt; retry produces a single valid result |
| AI-08 | forged recorded_at, invalid date, tampered digest, source scope mismatch | refuse, no silently repaired identity; independent database clock and constraints retained |
| AI-09 | SQL update/delete/truncate and populated migration rollback | reject destructive mutation while owner exists; separately verify approved owner erasure semantics |
| AI-10 | legacy alias edited or removed; catalog delisted/revised; quantity missing/stale/withdrawn | no new association from alias, no latest fallback, no qualified valuation |
| AI-11 | concurrent source correction and association read | either agreed coherent old/new snapshot or explicit held result; no mixed epoch authority |
| AI-12 | clean install, staged historic evidence, cold-start and integrated API/client | no development dataset; explicit reviewed source, exact replay and no ledger writes or provider activation |

## Review decisions requested in #47

R47-1 (P2/P3): nominate canonical association stream owner, custody/exposure identity and source revision producer, exact code pin and supported units.
R47-2 (P2/P3): validate correction/tombstone/re-declaration, effective civil date and source vs server-recorded cutoffs; identify if any semantics require explicit owner business-policy approval.
R47-3 (P2/P3/P5): validate authorization/lock order, idempotency, privacy retention and coherent snapshot boundary, including #26/#45.
R47-4 (P6/Orchestrator): assign competent non-author technical and semantic reviewers for the exact existing candidates and proposed design; require scoped verdict, residuals and integrated PostgreSQL evidence.

Until these are answered, do not introduce a migration or persistent writer; continue independent scoped QA and existing obligations. This proposal is reviewable now; whole #47 remains open.
