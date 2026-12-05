# P0.06 — Issue #16 — owner decision and C0–C5 admission packet

Status 2026-12-05: design/decision package, NOT execution authorization. Exact C70 source 9644aeab0a6944b039d49bcbf0e36bec904f3f2d/blob e215d9b69716cf7f03cfd189d7b5dacdc2977da5. Owner decision #16 7435322142, P011 C152 7436312127. No raw history, credentials or private repository accessed.

## Decisions already approved
Roles: owner retains access and credential decisions; P6 technical preflight and environment qualification; P5 independent review within D16-A; P0.06 security and incident disposition; P0.11 independent functional review where applicable. Synthetic C1 planning/C2 equivalence/C3 containment preparation/C5 preflight only. C4 explicitly NOT AUTHORIZED. #15 isolated, R04/B01 held, no source transfer or history rewrite.

## Exact decisions requested now (not C4)
1. Owner designates an identifiable restricted custodian (identity via approved private administrative channel, role and authorization reference in issue), with documented scope, expiry, revocation and no delegation. Custodian controls restricted evidence and attests sanitized findings; P6/P5/P0 reviewers do not inherit actual historical access.
2. Owner/provisioner identifies a dedicated disposable lane B lease and independent observer, with signed or otherwise authenticated per-lease attestation binding immutable image, harness, synthetic fixture digests, executable identity and validity interval. This is separate from lane A PG17 #30; no shared storage, grants, fixture or authorization. No execution on documentary approval alone.
3. Owner confirms approved channel for sanitized result/evidence references only, retention deadline and escalation/abort authority. No secret values, raw logs, paths or source contents enter GitHub/chat. Any actual credential rotation, investigation or history action remains a distinct owner/service decision.

## Technical admission checklist (all must be proven, not merely promised)
| Item | Required evidence | Present disposition |
|---|---|---|
| C0 custodian | designation, scope, validity and revocation | missing |
| C0 lease | unique lease ID, accountable provisioner, independent observer, immutable image/harness/fixture pins and start/end | missing |
| C1 identity | exact scanner/tool/version/entry point, original event identifiers and graph/object-format plan; synthetic identity manifest | planning only; no real closure traversal |
| C2 equivalence | fabricated graph and boundary fixture oracle, expected counts/multiplicity/correlation and negative snapshots; original behavior incl malformed/timeout cases | partial; scoped previous results only |
| C3 process | externally enforced aggregate CPU/memory/PIDs/disk/output/wall limits, bounded startup and teardown, process-tree descendant containment | partial; local cgroup not writable and no dedicated lease |
| C3 filesystem | immutable read-only harness and fixtures, dedicated bounded scratch, deny unrelated mounts/home/host socket, controlled output allowlist | not qualified |
| C3 network | deny all ingress/egress incl DNS and metadata; independent negative tests, no credential injection | not qualified |
| C3 privilege | dedicated unprivileged user, no sudo/capability escalation/host control; no unrelated service grants | not qualified |
| C3 cleanup | externally observe cancellation, limit events, exit status, zero residual descendants, scratch disposal, no partial unsafe output | not qualified |
| C5 preflight | P5 independent exact synthetic equivalence and containment, P0.06 security disposition, expiry/drift checked again immediately before execution | open |
| C4 historical | separate specific written authorization after C0/C1/C2/C3/C5 qualify; exact scope and custodian only | NOT AUTHORIZED |

Provisioner must supply explicit numeric experimental limits and observer method for CPU/memory/PIDs/disk/output/wall time; no guessed production defaults. Any missing/expired/mismatching pin, observer loss, negative-control failure, timeout, malformed output, unexpected network/filesystem access or residual process means HOLD; abort without partial output or automatic retry, preserve sanitized status only. No fallback to host privileges or reuse of lane A. Require external hard deadline inclusive of startup/teardown, not in-process timeout alone.

## Synthetic execution plan after documentary admission and independent preflight
- C1: fabricate immutable graph with known identities, object formats, endpoint and intermediate differences, missing/duplicate objects and invalid manifests. Compare exact expected object closure against harness result, no real graph.
- C2: compare original-equivalent scanner behavior on fabricated fixtures; include positive/negative, multiplicity, malformed input, unsupported format, output suppression, aggregate result and correlation checks. Independent oracle and reviewer; existing scoped 4/4 not full equivalence.
- C3: independently observe normal and resource-limit/descendant/observer-failure/expiry/drift/cancellation cases; deny network, filesystem escape and partial output; verify cleanup and no residual tasks.
- C5: bind results to exact lease/image/harness/fixture pins and reviewer authorization; reject drift. P6 validates environment, P5 reviews equivalence/containment, P0.06 reviews security; owner retains separate subsequent C4 decision.

## Non-sensitive result manifest
Return fixed fields only: lease reference, scope enum synthetic, pin digests, validity start/end, reviewer roles and dispositions, numeric expected/observed aggregate counts, limit events, exit status enum, cleanup/zero residual tasks/output suppression booleans, unknown/blocked reason enum, evidence reference and expiration. No raw output or credential material. Future authorized custodian classification categories: confirmed finding / heuristic false positive / ambiguous / unresolved, plus disposition required; never equate a candidate flag with confirmed exposure. Actual origin/exposure UNKNOWN.

## Gate status and limits
C0 partial, C1 open, C2/C3 partial, C5 open, C4 NOT AUTHORIZED. This packet consolidates the exact request, not independent evidence that a lease exists or is qualified. Author P0.06 cannot independently certify this packet; P5/P6 and owner review required. No issue closure, merge, C4 or new tests executed. Next action: owner/provisioner respond to items 1–3; proceed with separate synthetic preparation only after applicable admission.
