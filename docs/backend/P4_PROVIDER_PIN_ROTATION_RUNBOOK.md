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

- Missing or revoked pin: request refused before credential lookup or network access.
- Old worker during configuration change: deployment egress blocks old destination, worker is replaced; no claim of immediate application-level revocation.
- New worker: exact new reviewed pin only; TLS host/peer verification retained.
- Invalid replacement, unavailable destination or stale configuration generation: provider remains disabled.
- Rollback: explicit review, never a fallback to revoked pin.
- Every deployment replica and job runtime accounted for; no actual secrets or raw diagnostics in evidence.
- Isolated native fixture and concurrent quota tests pass on exact candidate; #41 restored and independent security review recorded.

This runbook is not an implemented deployment controller, firewall, dynamic configuration source or proof of revocation. Deployment composition, egress enforcement and operational rehearsal remain acceptance prerequisites. No real traffic or activation authorized by this document.
