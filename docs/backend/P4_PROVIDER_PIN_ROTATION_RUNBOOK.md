# P4 — Provider IP pin rotation and revocation runbook (#25)

Status: proposed deployment procedure; providers remain disabled. No approval to activate, no real endpoints or credentials in deployment evidence. Source client: CurlProviderHttpClient, blob 9a48756306cb206ba38de7ba36e91edfa3d76f48.

## Current boundary

The client holds an immutable deployment-provided host-to-IPv4 map per instance. It denies missing/nonpublic pins, uses CURLOPT_RESOLVE, HTTPS peer and hostname verification, no proxy/redirect, fresh connections, and checks the actual peer IP/443. It does not resolve DNS dynamically. A configuration edit alone does not revoke a pin already loaded by a long-lived worker. A response-peer check is not a preventative network firewall.

## Planned rotation (fail closed)

1. Record approved change identifier, provider manifest/version, host, old/new public IPv4, verification time, responsible operator and reviewer in the restricted deployment change record; never record credentials. Validate the new address through independently trusted provider/deployment evidence, not an arbitrary user input or provider payload.
2. Disable provider acquisition and drain active requests. Confirm outbound traffic to the provider is blocked at deployment egress; do not rely solely on changing the PHP array. If isolation cannot be confirmed, stop and escalate.
3. Replace the exact host pin in trusted configuration atomically. Do not retain an implicit old-address fallback; do not broaden the allowed host/path or TLS trust. Keep provider disabled.
4. Rebuild configuration cache where applicable and replace/restart every process holding old configuration (HTTP workers, queue workers, scheduler and any long-lived application runtime). Confirm old workers exited. Restrict network policy to the reviewed new destination only.
5. Verify the effective configuration generation and destination on all new workers without dumping environment variables. Execute isolated native TLS tests and exact integrated CI. Validate new destination through separately approved deployment checks before enabling acquisition.
6. Re-enable only following explicit activation authorization and independent security acceptance. Record sanitized outcome and evidence. If any step fails, remain disabled; rollback is another reviewed rotation, never automatic restoration of a revoked address.

## Emergency revocation

Immediately block affected destination at the deployment network boundary, disable acquisition, terminate/drain affected workers and remove the pin. Verify no remaining old worker, scheduled task or alternate route can initiate a request. Assess in-flight requests separately; application checks cannot retroactively revoke a transmitted request. Do not replace a revoked pin automatically using DNS. Credential incident handling is separate and requires authorized custodian action. Do not activate replacement until planned rotation gates pass.

## Acceptance matrix

- Missing/removed pin in the effective client configuration: request refused before credential lookup or network access. A stale client still holding a revoked pin is different: egress must deny its traffic, and its credential source may already have been called before cURL attempts the connection. Disable acquisition and independently revoke credential access where required; do not infer credential revocation from network denial.
- Old worker during configuration change: deployment egress blocks old destination, worker is replaced; no claim of immediate application-level revocation.
- New worker: exact new reviewed pin only; TLS host/peer verification retained.
- Invalid replacement, unavailable destination or stale configuration generation: provider remains disabled.
- Rollback: explicit review, never a fallback to revoked pin.
- Every deployment replica and job runtime accounted for; no actual secrets or raw diagnostics in evidence.
- Isolated native fixture and concurrent quota tests pass on exact candidate; #41 restored and independent security review recorded.

This runbook is not an implemented deployment controller, firewall, dynamic configuration source or proof of revocation. Deployment composition, egress enforcement and operational rehearsal remain acceptance prerequisites. No real traffic or activation authorized by this document.

## Evidence overlay and deployment handoff — cycle 38

This section records scoped executed evidence, not activation authority or independent certification. The synthetic namespace is not the deployment network. All operational rows must be demonstrated by the deployment owner on an authorized candidate before activation; no production provider calls are authorized here.

| Obligation | Evidence / disposition | Remaining owner and acceptance |
|---|---|---|
| Native HTTPS, destination, credentials, response limits | `edffe1a1bf353b94f9c9112184a1e424d851610b`, script `473248c4cf9f7cec131c814461debdb23f6d1e7c`, run 46520181499/job 142206495579 SUCCESS, 20 named assertions plus exact handler counts | P5 independent technical review; formal security/semantic disposition still required |
| Stale client during rotation | Same run: independent PHP process retains old client, positive before revocation, negative after denial and replacement, both listeners live, both processes exit successfully, counts 10/1 | P6 prove egress denial across actual runtime namespaces and replica/job lifecycle; no claim about in-flight transmissions |
| Shared quota | P5 scoped QA_ACCEPTED #25 comment 7292209337, exact 42c3dd0/a8beab5 | Provider-specific entitlement, limit/window semantics and deployment capacity are unverified; fixed minute is not rolling window |
| Full candidate verification | Backend 46520181536/job 142206496057 SUCCESS 573/8875; push privacy 46520181443 zero flags | PR privacy 46520192760 parent mismatch (#14), exact integrated review and #16 as applicable remain |
| Credential access after revocation | Missing pin test denies before credential lookup. Stale-client egress test does not exercise credential access for that stale client. | P6/security custodian document acquisition shutdown, worker termination and credential access/revocation controls; no real secret inspection |

### Required deployment evidence record (P6)

- Change identifier; exact reviewed application commit and image digest; manifest/version and configuration generation identifier; egress policy revision; responsible operator and independent reviewer. Store sensitive configuration only in authorized restricted systems, not in this repository or Issues.
- Reconcile intended and observed runtime inventory: HTTP, queue, scheduler, CLI/maintenance and any other acquisition-capable runtime; record sanitized counts by runtime and generation, including unexpected/unknown instances. No unknown runtime or old generation may remain at activation. Do not equate configuration cache rebuild with process replacement.
- Record ordered timestamps for disable, verified network denial, drain/termination, pin removal/replacement, new generation verification and any separately approved enable. Prove negative old-generation access before replacement and after replacement, positive exact new-generation synthetic path, negative alternative destination and no fallback. Distinguish new connection denial from in-flight work; require explicit disposition of in-flight requests and outstanding credentials.
- Record independent outcome per obligation as PASS/FAIL/UNKNOWN/NOT_APPLICABLE with reason and evidence link. Missing/unknown, configuration drift, failed denial, incomplete inventory, unapproved credential or provider entitlement, or failed required integration/review gate means remain disabled. No automatic rollback or real external traffic on the authority of this runbook.
