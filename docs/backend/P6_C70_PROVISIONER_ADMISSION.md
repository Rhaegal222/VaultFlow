# P6 C70 — external provisioner admission packet (COORD-51)

2026-12-05. Design only; no provisioning, dispatch, inspection or runtime changes. Sources: P6 C69 4bca196029172fbaa80648e51a83af0a9e25a8d8 / blob 1e40a8d848eb4efc79468369116333b681832d2a; P2 C052 5a6a6d3625afd69217a116525ea1b6428d4d2aae / blob 1605679d1cd4cd85eda87b8633f022ee175ca5d8; #40 comment 7435510869; #16 P011 review 7435469375.

## Common capability attestation (request, not evidence)
Provisioner identifies accountable operator, unique disposable lease, image and harness digests, scope, validity interval, isolated process tree and externally enforced aggregate CPU, memory, PID, disk/output and wall-clock limits including startup and teardown. Supply explicit experimental bounds and measurement method, not production policy. Confirm deny-by-default network, credentials and unrelated storage; lane-specific allowlist only. Observer independent of workload records aggregate usage, limit events, cancellation, exit status, zero residual tasks, cleanup and absence of partial unsafe output. Prove ordinary and over-limit/descendant/observer-failure cases on invented inputs after review. Missing, stale or conflicting attestation -> HOLD; no fallback or privileged workaround. Current C69 local inventory is not qualification; do not repeat it absent changed environment.

## Separate lanes
| Property | A: #30 / P2 C052 | B: #16 / P6 C69 |
|---|---|---|
| Input | Fabricated valuation receipts only | Invented graph only before C4 |
| Environment | Dedicated PG17 service, database, role, volume and worker/observer boundary | Separate synthetic scanner/helper lease; no real history or credentials |
| Additional attestation | Physical database identity/grants, image/lock pins, bounded connections/temp/disk, lock and statement deadlines, worker and DB session reaping | Exact synthetic graph/object-format and executable pins, immutable input, no network/source access, child-tree exit, controlled disposal |
| Reviewer admission | P2 harness owner, P6 physical isolation, P011 non-author R1–R8, Guardian disposition | P5 independent exact equivalence and containment, P0.06 specialist security disposition, owner restricted custodian designation |
| Authority | Gate C OPEN; no load dispatch until reviewed admission | C0 partial; C1 open; C2/C3 partial; C5 preflight open; C4 NOT AUTHORIZED |
| Evidence | C052 sanitized numeric/boolean/enum manifest, no raw bindings or IDs | Sanitized fixed outcomes and pins only, actual origin/exposure UNKNOWN |

Separate lease IDs, storage, role grants, fixtures, result manifests and reviewer decisions. No reuse of source, raw artifacts, credentials or authorization across lanes. Common infrastructure design does not qualify either lane. Ordinary CI is not dedicated load authorization. Lane A permits only the reviewed isolated PG17 connection; lane B denies network. No historical source transfer even into a synthetic lease.

## Provisioner response schema (documentary)
Return per lane: lease reference; accountable operator; validity; image/harness/fixture hashes; boundary and permitted endpoints by category (no secrets); numeric experimental limits and observer method; cancellation/cleanup method; evidence references for ordinary and negative synthetic qualification; independent reviewer disposition and expiry. Mark unknown fields explicitly. P6 validates scope and physical isolation; reviewers validate exact evidence. No execution follows automatically from receipt; a separate reviewed admission is required. C4 additionally needs explicit owner authorization after qualification.

## Current disposition
Both leases absent; restricted custodian missing; no actual qualification or resource tests this cycle. #14 owner support submission pending, B01 ineligible, R02/R04 blocked, R06 open. No maturity credit. Next independent design work: C15 observability or C16 restore planning, subject to existing contracts and no deployment or actual data.
