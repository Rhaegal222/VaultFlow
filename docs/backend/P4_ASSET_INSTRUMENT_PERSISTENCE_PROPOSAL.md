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

## Cycle 64 — joint schema-neutral producer contract v0.2 (ORCHESTRATOR-COORD11-R47-001)

Supersedes only the unresolved ownership alternatives in the earlier design with a **proposal for decision**, not approval. P2-HUB-R47-002 7295337299 and P3-HUB-R47-002 7295354444 confirm concrete producer gaps; P5 R47-3 7295205472 held design review. No further generic source inventory required. P4 leads ONE contract; no competing registry or DDL.

### Explicit producer/consumer ports (proposed, all results held)

| Port / owner | Required input | Required output / rejection |
|---|---|---|
| P3 custody identity | authenticated owned scope, immutable custody/position identity evidence, asset + account scope, explicit instrument reference | immutable owner/custody/exposure revision and relationship to asset, authoritative scope status, source pointer and digest, effective/known/recorded; absent or ambiguous => missing, no invented custody key |
| P2 acquisition and quantity | exact P3 scope revision, exact P4 catalog pair, reviewed immutable source revision and unit | typed quantity decimal string/null, declared unit/scale, source kind/revision/digest, effective civil date with calendar semantics, independently captured known and DB-recorded instants, coverage/freshness/discrepancies/withdrawal; unknown/stale/conflict/unsupported => no eligible quantity |
| P3 accounting basis | exact position revision, catalog pair, quantity snapshot, canonical ledger provenance and basis methodology version | exact signed/unsigned amount as applicable with denomination/scale, acquisition/adjustment evidence revisions, completeness and eligibility flags; no inference from cash ledger, alias or absence; missing => null |
| P4 valuation read | exact scope + catalog pair, P2 quantity, P3 basis, exact quote/FX receipt, explicit effective/knowledge/recorded cutoffs and report currency/scale | held diagnostic reasons and null unproven fields; quote identity and directional FX retained; no implicit FX, no posting. Only a later approved independent contract can qualify amounts |
| P5 authorization / replay | retained current auth, same owner scope and canonical command identity, exact request digest, outer transaction and lock order | authorized new command or identical historical receipt after current auth recheck; changed payload conflict; no receipt before commit, no automatic retry; public wire only after integrated review |
| P6 integrated QA | exact producer and consumer pins, reviewed policy decisions, synthetic source fixtures, PG17 peer processes | independent scoped verdict on AI-01..12 plus J47-01..08 below, residuals and no release without gates |

All producer envelopes must bind owner, asset, canonical custody/exposure revision, exact instrument/version and immutable source revision by reference (not free text or digest alone). Separate effective civil date from exchange instant; separate source observation/publication/acquisition, knowledge and server recorded time. No filling historical recorded_at from known_at; an original missing clock remains unknown and reacquisition records current receipt time. Correct/withdraw by append-only revision with explicit supersession and preserved old cutoff; do not silently relink based on current alias. No coherent snapshot claim from independent queries; proposed one reviewed outer READ COMMITTED with retained source locks and exact re-read or stronger agreed snapshot boundary. Use document locks first where applicable, retained auth before sorted financial scope/stream locks, same bearer final recheck; no new parallel guard, no automatic retry. Hash proves content comparison only. Source verification, actual ownership, retention and economic authority separate.

### Owner decision D47-A (proposed, not approved)

Canonical custody/exposure identity is missing. Option A (recommended for review): P3 owns immutable owned custody/position and basis authority, P2 owns acquisition/quantity revisions with independent recorded clock, P4 owns market catalog link/read and valuation; P4 leads the shared contract, no duplicated ledger. Option B: P2 owns custody identity tied to source evidence and P3 separately validates/owns basis; risk of fragmented identity and unclear correction ownership. Neither option allows a writer until explicit owner disposition and P2/P3/P5/P6 feasibility review. Need explicit decision on supported units, lot/basis semantics and treatment of account/custody changes (including splits/transfers), correction/tombstone/re-declaration and retention/erasure before qualifying any amounts. Do not select tax lot methodology implicitly. D30-A/B remain independent.

### Joint acceptance additions (not executed)

| ID | Required proof / lead |
|---|---|
| J47-01 | P3 owned custody identity and exact catalog association; foreign owner/asset/account rejected; no current-alias fallback |
| J47-02 | P2 independent recorded clock; historic original missing clock remains unknown; late acquisition cannot alter earlier cutoff |
| J47-03 | P2/P3 exact unit and basis denomination with explicit supported scale; quantity zero vs missing, conflicting source and partial basis remain distinct |
| J47-04 | P2/P3 correction/withdrawal/custody transfer with exact original scope replay, no duplicate economic exposure or tombstone resurrection |
| J47-05 | P4 exact matching catalog/quote/FX direction and compatible cutoff; incompatible or unsupported evidence null, never infer authority |
| J47-06 | P5 retained current authorization on fresh/replay, natural expiry while blocked, failed commit/no receipt, changed request conflict |
| J47-07 | P6 actual independent producer correction vs valuation snapshot races, coherent prior/new or held; no mixed epoch |
| J47-08 | P6 cold-start reacquisition from synthetic historical source; no development data or backfilled clocks, legacy/API cutover only after approved scope |

Request P2/P3 to return exact proposed port schemas and authority decision feasibility (not further census), P5 to review auth/replay/retention, P6 to map joint acceptance. Owner D47-A disposition required only after feasibility and explicit alternatives. No DDL, writer, API, provider activation or qualification.

## Cycle 65 — producer feasibility responses (D47-A remains proposed)

P3-HUB-R47-003 7295500617: immutable owned custody account + exact catalog pair; exact quantity unit/scale, basis separately typed with acquisition and source revisions, distinct effective/known/recorded cutoffs, append linked supersession/reversal. Cash ledger only linked evidence, never position authority. P3 requests owner custody authority and cost-basis allocation method; no implicit FX/lots. P2-HUB-R47-003 7295548185: A feasible in principle; B requires new P2 custody authority and cross-source identity rules, not present/recommended. Exact P2 proposal request owner_id, asset_id, custody_revision_ref, instrument_id/version, source_kind/revision_ref/digest, effective_date/calendar, known_cutoff, recorded_cutoff; resolve scope/version server side. Result status eligible/missing/stale/conflict/withdrawn/unsupported, quantity_decimal string/null, unit_code/scale, source_revision_ref/supersedes_ref, evidence_digest, effective_date, nullable source_observed_at/source_published_at/known_at, acquired_at/recorded_at, coverage/reason_codes. Null original clocks remain null, independent reacquisition clock, no inferred commit visibility, no unit conversion or basis inference. D47-A option A now supported by P2 in-principle feasibility and compatible P3 proposed port, NOT explicit P3 ownership approval or owner decision; request P5/P6 feasibility/QA and explicit D47-A plus separate basis/custody transfer/unit/retention policy disposition before writer. No DDL or new runtime.

## Cycle 67 — P5 retained-authorization review overlay (J47-06/07)

P5-47-REVIEW-054 #47 7295653968 at `5e284d29b065b3567d29b94aafe48f5ec3dbb784`: D47-A compatible in principle, DESIGN_CONSISTENT_WITH_CONDITIONS, not owner approval. For any future approved writer use current retained bearer/role/ability, same physical outer PostgreSQL READ COMMITTED transaction attempts=1; document-first when applicable, then owner/family/token and sorted accounts/streams, exact reread and final same-context check. Bind command identity to canonical owner/operation/scope/version/request digest; changed payload conflict; identical historical receipt only under current authorization, no success before commit, no blind retry. AI-03/06/07/09/11 and J47-07 require actual independent peer evidence; retention/erasure/reference invalidation and tombstones explicit policy (no credential or raw cache retention). P6 map S1–6/J47 joint proof, owner D47-A and distinct lot/unit/custody/retention decisions unresolved. No parallel writer, DDL, API, valuation authority or activation; existing held read diagnostic unchanged.


## Cycle 103 — D47-A owner decision packet (proposal only)

The earlier C64/C65/C67 proposal remains authoritative for scope and acceptance oracles. This overlay makes the decision separable and implementable; it is not a new competing design or a declaration of approval.

**New verified evidence:** exact P4 C102 test 6b28c3dd9bf6878e8a47a6d9126f9102eb2dbed9 and register 92da581d4032647dd8e6de34af6950ce0a854d27 both actually pass Backend CI (46847353311/job143342926648 and 46847436624/job143343210833), 654 passed / 10030 assertions / one notice, PHP8.4.28 PG17.12 audit clean. Named late quantity revision preflight test passes 0.10s / 0.07s. This establishes declared temporal behavior on the P4 branch only: no durable association, recorded quantity clock, source authority or integrated P2/P3 snapshot proof. Push privacy successful; PR privacy remains failed (#14). Do not count repeat runs as unique coverage.

### Explicit decision proposed to owner via coordinator

| Decision | Recommended bounded disposition | Effect of approval / remaining constraint |
|---|---|---|
| D47-A (ownership) | Option A: P3 owns canonical custody/position identity and accounting basis; P2 owns acquisition and quantity evidence; P4 owns market catalog, exact association read contract and valuation; P5 owns authorization/replay boundary; P6 owns integrated QA. | Authorizes detailed producer port design on existing owning refs, not a persistent writer, DDL, activation or merge. P3 must explicitly accept producer ownership and exact association storage owner must be identified once, not duplicated. Option B (P2 custody owner) remains alternative, requires new authority and P3 reconciliation. |
| Separate units and denomination policy | Start with explicitly supported, versioned units and exact decimal/scale; no implicit unit conversion or unknown-to-zero. | Exact supported set and validation must be agreed; no default unit or scale inferred. |
| Separate cost-basis policy | Preserve missing/incomplete basis as null; cost-lot methodology remains undecided. | No P&L or qualified basis without explicit method, acquisition provenance, denomination and fees/adjustment policy; FIFO/average/other choice not implied. |
| Separate custody movement and correction policy | Review append-only scoped corrections, withdrawal and explicit re-declaration; prevent duplicated exposure across custody transfer. | Exact transfer identity, effective ordering, split/merge and re-declaration semantics need P2/P3 acceptance and owner disposition. |
| Separate retention/erasure and authorization policy | Reuse current authorization and reviewed retention; no conflicting parallel writer or raw credential/payload storage. | P5/P0.06 review and explicit lifecycle rules required before persistence and replay; no new erasure authority. |

**Suggested staged exit:** S1 owner D47-A + explicit P3/P2 acceptance of roles and one storage owner; S2 versioned schema-neutral ports and compatible synthetic contract tests, unknowns retained; S3 separate unit/basis/custody/retention dispositions and reviewed migration/transaction design; S4 only then authorized owning-branch persistence candidate, AI-01..12 and J47-01..08 including actual PG17 peer races, P5 retained authorization and non-author reviews; S5 exact integrated candidate and #25/#30/#14/#16/B01 clearance before any public valuation cutover. Earlier review/preparation authority is not activation or execution approval. No additional policy is selected here. The owner can approve D47-A alone without approving any of the four separate economic/privacy choices. Request coordinator bundle owner decisions rather than serial duplicate requests.


## Cycle 105 — P4 conditional storage-owner confirmation (2026-12-04)

P3-HUB38-D47-A-ROLE-001 #47 comment 7388012857, exact P3 dfccda894ce329b8232e9f07ea5793a37dcf1586, expressly accepts the proposed custody/position identity and accounting basis role and nominates P3 as the single physical storage owner of durable owned association history, conditional on owner decision and joint contract. P4 confirms this technical nomination on the same conditions: P3 owns the one durable owned association and canonical custody/position identity/basis; P4 owns market catalog identity and exact version references, the shared association-read contract and valuation consumer. No competing P4 association table or writer. P2 acquisition/quantity role remains as proposed; request explicit P2 concurrence with the single storage nomination (prior in-principle option A feasibility is not that concurrence). P5 retained authorization/replay and P6 integration remain independent. Guardian 7388018415 corroborated C102 held preflight CI, not persistence authority.

D47-A owner disposition remains pending; if approved, proceed only with S1/S2 schema-neutral producer contracts on owning refs. Unit/scale, cost basis, transfer/correction and retention/auth policy decisions remain separate; no DDL/writer, runtime qualification, public API, activation or merge. No new economic policy selected. Request coordinator bundle disposition rather than duplicate issues.


## Cycle 106 — S2 shared port specification v0.3-draft (2026-12-04)

**Current disposition:** D47-A option A APPROVED, S1 COMPLETE, S2 DESIGN AUTHORIZED / IN REVIEW. COORD-41 decision 3461db8839dc06edacc353635a557e40a2e41a37/blob 0a9a496a239073d85be5243b54a1a7b56a0bcc45; #47 7396067733 and #40 7396071519 explicitly record owner approval. P3 7388012857, P2 7395699095, P4 7395738427, joint ACK7395947901. This supersedes previous pending ownership entries only. P3 sole physical owned association storage owner; P4 leads this ONE contract. S3 economic/privacy choices OPEN, S4/S5 HELD. No persistence/runtime implementation authorized. Proposed interface names, field types and test oracles below are reviewable design choices, not already implemented DTOs, API schemas or approved economic policies.

### 1. Common types and authority envelope

Notation: T? means explicitly nullable, not omitted; lists have explicit cardinality and deterministic order. Ref values are opaque, immutable, resolved in the designated producer, never client-supplied authority. Owner identity is a server-derived typed account key (existing P2 user_id is integer, P3 asset ID UUID); do not cast owner or asset IDs between domains or generate a missing custody ID. Exact reference equality uses type/namespace and ID/revision, not display text. A consumer must reject unknown schema versions and incompatible type, scope or lineage. Each port has its own schema tag and v0.3-draft review revision; no automatic upgrade of old evidence. Concrete codecs, length/count budgets and digest serialization are S2 review prerequisites, not silently inherited from another DTO.

| Type | Fields / invariant |
|---|---|
| OwnedScopeRef (P3) | owner_key, asset_id, custody_id, position_id, position_revision_ref, association_revision_ref; all resolved under current authorization and same owner/account/custody scope. An unresolved scope never becomes a usable key. |
| CatalogRef (P4) | instrument_id (exact case-sensitive existing catalog ID), version (positive integer within existing catalog bounds); source evidence ref/digest optional if unavailable, never identity replacement. A pinned pair is not an alias or latest lookup. |
| EvidenceRef | producer namespace, evidence_kind, revision_ref, payload_digest (algorithm + digest), schema_version; exact typed reference resolved and checked against producer, owner scope and semantic kind. Digest integrity is not issuer authentication. |
| CutoffSet | effective_date + calendar_ref for civil observations; effective_at for market instants; knowledge_cutoff and recorded_cutoff distinct explicit instants. Calendar/timezone version and conversion rule must be explicit or unresolved; no implicit UTC-day conversion for a new policy. |
| EvidenceTimes | effective_date? / effective_at? according to evidence type; source_observed_at?, source_published_at?, source_known_at?, acquired_at?, recorded_at?; source assertion vs trusted server clock provenance separate. Unknown original clock stays null; reacquisition is a new revision with current acquisition/recorded evidence. DB recorded time is not proof of commit visibility. |
| ExactQuantity | raw_decimal string, unit_code?, scale?, unit_policy_ref?; raw spelling preserved in evidence, numeric equality is exact decimal not float; no conversion, rounding, signed-position admission or default scale until policy resolved. |
| ExactMoney | minor_units string (signed representation only where approved), currency code, scale, methodology_ref?; no JavaScript number coercion or unapproved denomination conversion. Missing/incomplete basis does not become zero. |
| Result envelope | schema, outcome (held / evidence_candidate / denied as internal proposed technical states), reason_codes (closed reviewed enum), resolved_scope?, catalog_ref?, cutoff_set, evidence_refs, value?, verification_state, snapshot_proven, qualified=false, posting_authority=false, execution_authority=false. No value-bearing candidate on unauthorized scope, malformed or conflicting identity. Denied response outward shape and non-disclosing error reviewed by P5; never echo foreign identifiers. |

Technical candidate evidence may carry a declared zero or raw value while the overall valuation remains held. Candidate is not qualified, complete, verified, economic ownership or authority. Keep evidence availability, temporal eligibility, coverage, verification, methodology and authorization independent. Proposed reason categories: scope_missing, scope_mismatch, unauthorized (internal only), catalog_missing, catalog_mismatch, source_missing, source_unverified, clock_missing, cutoff_ineligible, unit_policy_missing, basis_policy_missing, coverage_incomplete, stale, conflict, withdrawn, snapshot_unproven, resource_limit, malformed, unsupported_schema. Review exact spelling and outward mapping before freezing; never leak raw errors or evidence in diagnostics.

### 2. Schema-neutral port signatures and joins

| Port / owner | Request (server internal) | Result and join contract |
|---|---|---|
| resolveOwnedAssociation / P3 | authorized context, asset/custody selector, CutoffSet, expected CatalogRef? | resolved OwnedScopeRef? + CatalogRef? + association EvidenceRef? + EvidenceTimes, explicit missing/withdrawn/conflict. Exact association revision binds the same immutable position/custody revision; no fallback to current Asset.crypto_config, ledger balance or ticker. |
| resolveExactCatalog / P4 | pinned CatalogRef, market instant/knowledge/recorded cutoffs | exact revision metadata, catalog evidence pointer, status and independently recorded clock evidence; held if unavailable/ineligible/mismatch, no silent asOf upgrade. Exact historical lookup for audit distinct from eligibility at requested cutoff; no replacement of delisted/tombstoned identity with earlier active alias. |
| readQuantityEvidence / P2 | resolved OwnedScopeRef, exact CatalogRef, CutoffSet, explicit source/selection policy reference | selected EvidenceRef? + supersedes_ref? + ExactQuantity? + EvidenceTimes + coverage/freshness/discrepancy/withdrawal + policy revision. Same scope/catalog pair must be returned and independently verified; pin and acknowledgement record review only, not ownership or discrepancy resolution. No stale fallback. |
| readBasisEvidence / P3 | exact OwnedScopeRef, CatalogRef, exact quantity EvidenceRef, CutoffSet, approved methodology ref? | ExactMoney? + basis EvidenceRef? + acquisition/adjustment lineage and completeness; methodology absent => null with reason. A cash movement can be linked evidence, never automatic cost basis. No implicit FX/lot selection. |
| readMarketEvidence / P4 | exact CatalogRef, CutoffSet, explicit quote policy and report denomination/scale | quote receipt ref? + FX receipt ref? with direction and independent effective/known/recorded cutoffs, exact metadata/version, source verification and freshness status. No live fetch in this design, no inverse FX or implicit conversion. |
| inspectValuation / P4 | current auth context, requested scope, CutoffSet, report denomination/scale, explicit policy refs | assembled references only after exact tuple checks and reviewed snapshot mechanism; held reason vector, nullable estimate/basis/P&L, all authority flags false. For S2 design, no actual valuation calculated. |
| authorize / replayBoundary / P5 | current bearer context (not persisted as credential), owner/operation/scope/version/request digest | current authorization proof or deny; exact historical receipt only under current authorized scope, no new command semantics or stored secret. P6 validates future physical boundary. |

No port may treat a caller echo, digest or unverified producer claim as authoritative. Re-read exact immutable producer evidence under agreed snapshot/lock protocol; all cross-joins must include owner, asset, position/custody revision, association revision and catalog pair where applicable; basis additionally exact selected quantity revision. Quote/FX evidence remains separately sourced and scoped; market catalog is generic, not an owned scope. A different receipt with identical amount is a different evidence identity. Reject missing/foreign/mixed versions rather than repair or choose latest. If a scope legitimately changes, later approved correction/transfer policy must create new scoped lineage; no in-place reassignment.

### 3. Current adapter gaps — pinned source, not implementation

P4 InstrumentCatalogRepository 1acf8d9b6128b426d17ee36dca32cbc1889fe175 exposes asOf/alias resolution, not an exact-pair public read with recorded clock returned; InstrumentVersion affa37e9f1d6b2083a961dcb770a62d347b452b7 carries effective/known not recorded_at. Proposed exact catalog port must distinguish exact historical metadata receipt from current eligibility and expose trusted recorded evidence; do not infer it from existing hydrated DTO. P4 CryptoPositionEvidencePreflight e8ad008e70e34a19ab5c01d310418cbc58fb795d has only current alias diagnostic, declared quantity and false flags; preserve unchanged until gates. P2 ObservationSelection ba53ce666bd8351df4304d5803fd6f52b913125d at e54d568a returns owner-scoped declared selection, known cutoff, unqualified and candidate revisions, not a P3 position association or independent recorded cutoff. P3 Asset ee568d3993e96f940dd387e54cfc31a1f17ad34b at dfccda89 contains mutable alias/balance, no canonical custody port. No adapter may manufacture missing identities or time. Retained P2 review snapshot v1 is evidence of original selection only, not equivalent to proposed v0.3-draft envelope; C39 resource and typed semantic limitations remain.

### 4. Compatible synthetic contract-test design (not executed)

All inputs fabricated independently, no real source access. These examples describe expected interface outcomes, not approved policy, executable tests or a second acceptance inventory.

| Case | Expected observable result | Existing oracle |
|---|---|---|
| S2-01 same authorized scope, exact catalog pair and declared quantity zero, methodology absent | quantity evidence preserves zero; basis/valuation null; held, all authority false | AI-01/10, J47-01/03/05 |
| S2-02 same amount but foreign owner, different custody or position revision, wrong catalog version | deny/held at exact join, no foreign details or value, no fallback | AI-01/08, J47-01/05 |
| S2-03 source known before historical cutoff but acquired/recorded after it; original recorded time missing | earlier cutoff ineligible or unknown; newly captured evidence remains separate, no retroactive fill | AI-04/08, J47-02 |
| S2-04 late zero correction then tombstone, old scope still authorized | retain exact old cutoff/revision receipt, newer withdrawal null, no implicit resurrection; re-declaration policy held | AI-02/04/05, J47-04 |
| S2-05 same raw value spelling vs distinct final decimal digit; differing units or absent unit policy | exact comparison only within compatible approved unit, no implicit normalization of evidence or admissibility; unresolved unit holds | AI-10, J47-03 |
| S2-06 basis references different quantity revision or absent methodology, quote/FX reversed or stale | basis or market evidence held/null; no P&L, no substitution, no qualification | AI-10, J47-03/05 |
| S2-07 valid original receipt, revoked/expired auth; same key changed digest | deny replay or conflict, no fresh mutation or success before future commit; no new policy | AI-03/06/07, J47-06 |
| S2-08 two producer reads separated by concurrent correction; independent recorded clock alone | coherent snapshot not proven => held, no mixed epoch authority; actual PG17 peer schedules later | AI-11, J47-07 |
| S2-09 cold-start historic source, missing original clock, no legacy dataset | evidence reacquired as new revision, unknown remains unknown, no alias/balance inference | AI-12, J47-08 |
| S2-10 duplicate/unknown fields, malformed reference/digest, over-limit evidence | fail closed, no silent truncation/partial authoritative result; numeric resource/codec limits reviewed before implementation | AI-08, J47-05/06 |

### 5. Review and exit ownership

P2: return exact compatible quantity/evidence interface and resource/typed schema limitations, confirm source and time fields or concrete conflict. P3: return exact custody/position/association/basis interface, immutable revision joins, no duplicate P4 writer, no method choice. P5: review retained current auth, non-disclosing failures, exact replay and physical transaction/lock boundary; P6: map S2-01..10 to AI/J47 with explicit later PG17 proof obligations and exact integrated prerequisites. P0.11/P0.06 review semantics/security independently; Guardian records scoped disposition. No claim of agreement on v0.3-draft until explicit responses. S2 exit requires one reviewed version, exact codec/size and scope contract, compatibility and synthetic oracle design; no runtime/persistence work. S3 independent owner policy decisions remain OPEN, S4/S5 HELD. #25/#30/#14/#16/B01/R06 and all existing gates unchanged. 
