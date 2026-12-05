# VaultFlow trusted Privacy verifier — INT-01 review candidate

**NOT DEPLOYED / NOT APPROVED FOR ENFORCEMENT.** This package is independent of candidate-controlled code and the existing public CI. Default publication mode is OFF. No secrets, private content, historical target objects, automatic merge, Ruleset modifications, or deployment are included. P0 must independently approve this exact package and the real environment; INT-01 retains integration authority. Do not copy the candidate's policy at runtime.

## Trust boundaries

- Ingress: Nginx TLS on the host -> loopback port 18080 -> broker, with only the repository webhook HMAC secret. Normalizes only signed events; SQLite durable queue uses unique delivery UUID and SHA256 of raw body. No commit messages, raw payloads or credentials persisted. Queue capacity fails closed; interrupted jobs are not replayed.
- Control worker: has App A and B PEM files (read-only host secrets); validates both installations, issues exact repository-scoped tokens, verifies permission/expiry/repository membership and metadata, revokes in finally. Public Git fetch is anonymous, isolated fresh bare repository; no checkout, hooks, LFS, submodules, private fetch, candidate Python imports or candidate commands. B is revoked before A is issued; A is revoked before any green check.
- Scanner: separate unprivileged container, read-only public object store and immutable policy; no PEM, webhook secret, DB or Docker socket. Receives only scoped short-lived A token and broker-validated range via permission-restricted Unix socket, never network ingress. Each scan child receives allowlisted environment; P0 scanner strips token before Git subprocesses. Scanner calls fixed HTTPS metadata endpoint; R01 fresh check per distinct approved context and final check, R02 exact original occurrence and first-parent provenance. No private Git objects.
- App B only creates/updates public check runs, verifies exact app ID, SHA, name, external delivery ID and conclusion. In-progress record persisted before completion. Checks expire after 30 minutes; worker attempts invalidation; failure to invalidate is an operational incident and requires manual gate hold. **GitHub cannot enforce an external TTL while the verifier is down**; owner must confirm fresh evidence and enforcement before admission. No transfer of success to a different SHA or base. No fallback from merge SHA to source SHA.
- Every event is independently checked against the configured exact main baseline and current public refs; PR additionally checked against authenticated PR metadata and actual ordered parents. A non-fast-forward push, fork PR, changed baseline/ref, missing merge SHA, API failure or stale event is denied. These supported-event limits are deliberate; no success for merge queue or fork PR. A normal push also receives a complete main-relative scan; it is not misrepresented as a genuine new-ref event. Default branch is fixed to main; operator must independently re-pin after any authorized main movement, never change the default to manufacture green.
- PR green publication requires a nonexpired real trusted Push check for the same source SHA, baseline and package plus both full main-relative and PR ranges on the exact synthetic merge commit. Dry qualification produces evidence only, not a check. New webhook events must be genuine; duplicate body or delivery is not reprocessed. A missing coherent event requires authorized coordination, not a fabricated payload.

Policy source P0 exact commit ddef100a75cb1937bbc67cb71dbe5c261e9b5304. Vendored verbatim blob pins: scanner a65d70974b781a2627041efe6fabecde916dbd0f; policy a5e6056b71746432cf28b2c2152db7156c1af813; classifier 6b793610ce94aa35163f42acf448b860d4e74489; test 9575408b12c821788d16dce41d57cc87f77cfac5. Runtime verifies first three byte-for-byte Git blob hashes and reviewed package SHA256; image digest covers full deployment. No need to merge the assurance branch to test this package.

## Owner installation procedure (review and authorization required first)

1. Verify both Apps in GitHub Settings > Developer settings > GitHub Apps. A: App ID 6073408, installation 189385731, only VaultFlow-Personal, repository Metadata read. B: App ID 6073422, installation 189385843, only VaultFlow, Metadata read / Pull requests read / Checks write. Both installed on selected repository only. No Contents, Administration, Issues, Actions, or extra permissions. Both app webhooks remain inactive. These numbers are configuration inputs, not verified claims until provisioning. Check app identity, ownership and installation from the owner UI and use the exact corresponding PEM. No PEM or actual webhook secret in chat, repository, environment file, CI, logs, build context or shell command line.
2. On Ubuntu, provision Docker Engine + Compose v2, Nginx, TLS certificate for a dedicated DNS hostname, synchronized clock, host firewall and disk quotas. Use a dedicated machine or isolated VM; restrict Docker/SSH access to trusted administrators, no untrusted tenants, no core dumps or swap containing secrets. Require egress firewall/proxy enforcement that worker may reach only fixed github.com and api.github.com HTTPS + trusted DNS, scanner only api.github.com HTTPS + DNS, broker no outbound Internet; verify independently including IPv6 and Docker forwarding. Compose network separation alone is not destination-level egress enforcement. Do not install a TLS-intercepting CA or ambient proxy. Cap disk use of state and object directories and monitor capacity; no automatic deletion of replay history. Use encrypted storage for state and secrets. Verify time, resource bounds, and log retention before any activation.
3. Obtain the exact independently reviewed code from the public review ref (no recursive submodules). Build from this directory only, with an approved base image digest and no secrets. Example commands (replace placeholders locally; not to be run before approval):

    docker build --build-arg PYTHON_IMAGE=python:3.13-slim-bookworm@sha256:REVIEWED_DIGEST -t vaultflow-verifier:reviewed .
    docker run --rm --network none vaultflow-verifier:reviewed python3 -B worker.py package

   Review the resulting package SHA256 and image ID/digest against the independent review. The Docker build runs offline synthetic test logic, but apt/base retrieval needs network; approve resulting immutable image digest and software supply chain. Do not rebuild from mutable candidate input. For production, use the reviewed immutable image digest in Compose. A tag alone is for local synthetic validation, not production admission.
4. Create directories OUTSIDE the source checkout. Docker Compose file secrets are bind-mounted files; do not assume Compose uid/mode remapping. Example as administrator:

    sudo install -d -o 10001 -g 10001 -m 0700 /var/lib/vaultflow-verifier/{state,objects,channel}
    sudo install -d -o root -g root -m 0700 /etc/vaultflow-verifier/secrets
    sudo install -o 10001 -g 10001 -m 0400 /SECURE_LOCAL_PATH/metadata-app.pem /etc/vaultflow-verifier/secrets/metadata-app.pem
    sudo install -o 10001 -g 10001 -m 0400 /SECURE_LOCAL_PATH/checks-app.pem /etc/vaultflow-verifier/secrets/checks-app.pem
    sudo sh -c 'umask 077; openssl rand -hex 32 > /etc/vaultflow-verifier/secrets/webhook-secret'
    sudo chown 10001:10001 /etc/vaultflow-verifier/secrets/webhook-secret
    sudo chmod 0400 /etc/vaultflow-verifier/secrets/webhook-secret

   The webhook secret is copied privately from the local file into GitHub's repository webhook settings, never echoed to shared logs, sent to ChatGPT, or pasted into an issue. Configure the Compose invocation as an authorized administrator. Keep all secrets outside build context.
5. Create /etc/vaultflow-verifier/runtime.env (nonsecret values only, root owned 0600):

    VERIFIER_IMAGE=vaultflow-verifier:reviewed
    STATE_DIR=/var/lib/vaultflow-verifier/state
    OBJECTS_DIR=/var/lib/vaultflow-verifier/objects
    CHANNEL_DIR=/var/lib/vaultflow-verifier/channel
    SECRETS_DIR=/etc/vaultflow-verifier/secrets
    EXPECTED_MAIN_SHA=REVIEWED_CURRENT_MAIN_40_HEX
    EXPECTED_PACKAGE_SHA256=REVIEWED_PACKAGE_64_HEX
    PUBLISH_CHECKS=0

   Re-pin exact current main using independent public Git metadata. Do not use a mutable ref as pin. Verify Compose syntax and image identity. Throughout examples use the same compose file and --env-file explicitly:

    docker compose --env-file /etc/vaultflow-verifier/runtime.env config --quiet
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps worker python3 -B worker.py provision

   This verifies both app/installation IDs, exact selected permissions and repository scope, token expiry and actual visibility metadata, and revokes both temporary tokens. It does not publish checks or scan private content. Any failure blocks. Verify separate app webhooks inactive in owner UI (not attested by token response).
6. After explicit owner authorization for a contained dry-run service, start scanner only, leave broker/worker stopped:

    docker compose --env-file /etc/vaultflow-verifier/runtime.env up -d scanner
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps worker python3 -B worker.py qualify 65 BASE_SHA HEAD_SHA MERGE_SHA

   Substitute the exact current coherent PR tuple (not the stale earlier event). The explicit command is an operator dry-run, not a webhook, not a required check. It fetches only public objects, scans both ranges, verifies metadata with App A, revokes tokens, rechecks tuple, and emits sanitized numeric counts and pins. Require all applicable P0 tests plus independent runtime review. A full-range result must actually show the admitted count (expected four if all reviewed historical contexts pass); zero on the narrow PR range may be correct. Any unexpected count or risky flag, missing origin or changed baseline remains a hold. Repeat only on the exact authorized successor #62 after appropriate sequence. Preserve prior failed evidence; never label this as a genuine new-ref event.
7. For webhook dry-run, separately authorize starting all services, with PUBLISH_CHECKS=0. Install reviewed Nginx example replacing hostname/certificate placeholders; enable only /github/webhook. Verify nginx -t; owner reloads Nginx. In VaultFlow public repository Settings > Webhooks > Add webhook, set HTTPS URL https://YOUR_HOST/github/webhook, content type application/json, secret from local file, SSL verification enabled, individual events Push and Pull requests. Leave both App webhooks disabled. GitHub ping is recorded/ignored. Do not enable a public app webhook or a public CI secret. Validate wrong signature, duplicate delivery, same body with changed delivery ID, wrong repository/ref/PR, stale merge parent, timeout, invalid API metadata, token revocation, missing socket, service restart, and token exclusion from scanner Git subprocess. Check isolation from host and other containers. No access to private contents even in negative tests.
8. Prior to any publication: independently inspect dry evidence and exact image, app scopes, host egress and isolation, scanner output and check API behavior. Obtain specific owner authorization to set PUBLISH_CHECKS=1 and recreate worker only. That is a separate action from deployment and Ruleset enforcement. Verify using genuine authorized events on an approved synthetic/test ref or actual eligible ref; never manufacture a historical success by resetting/default switch. Confirm App B check-run issuer is 6073422 and GitHub actually associates the check with the exact source/merge candidate. Test no green on invalid inputs and failure/expiry handling; if GitHub rejects synthetic SHA or check association, block rather than fall back. Operator must monitor worker health/TTL and hold all merges on downtime/revocation/API failure. App B cannot change Rulesets by design.
9. Only owner/authorized administrator may propose required-context transition after independent P0 review and real enforcement test; maintain old gate until equivalent coverage is established. Select exact App B as required issuer, test negative enforcement with no bypass, require both genuine Push and coherent PR checks, fresh full range, old conventional CI, premerge exact tuple, and all other INT-01 gates. Do not treat public CI as authenticated history qualification. No merge queue support; do not enable it. Original failed runs remain unchanged. No force pushes, history rewrite, C4, release or ordinary session restart.

## Evidence and recovery

SQLite stores only normalized events, hashed raw payload identity, states and sanitized evidence. Keep it protected and backed up; do not reset it merely to rerun an event. A stale delivery, crash or ambiguous check creation is never replayed automatically; missing/unfinished check is not clearance. An API outage can prevent expiry updates; fail operationally closed by maintaining the merge hold. Use fresh coherent authorized event and exact requalification after recovery. If token revocation cannot be confirmed, stop and revoke the installation token/rotate relevant App key or suspend App through owner controls; do not post token or raw response. Review any stale public check IDs from evidence. If scanner job dies, stop all services before removing orphaned job-* public object directories; never delete replay DB. On shutdown disable repository webhook first (owner), stop services, invalidate outstanding checks and verify no active credentials; preserve audit records. No Ruleset changes by service.

## Tests

    python3 -B -m unittest -v test_verifier
    (cd policy && python3 -B -m unittest -v test_prevent_private_paths)

Includes real local synthetic Git DAG, HMAC, durable replay, scope/revocation mocks, synthetic RSA signing, exact check binding, output validation and all original P0 R01/R02 tests. CI uses no App key, token or private repository. These tests are not live GitHub/Ubuntu/network/Ruleset certification. The dedicated review branch starts at main to avoid publishing a new ref containing the held develop history; it is an isolated source package, not an integration candidate. INT-01 decides eventual incorporation after qualification.

GitHub reference docs:
- https://docs.github.com/en/apps/creating-github-apps/authenticating-with-a-github-app/generating-an-installation-access-token-for-a-github-app
- https://docs.github.com/en/rest/apps/installations
- https://docs.github.com/en/webhooks/using-webhooks/validating-webhook-deliveries
- https://docs.github.com/en/rest/checks/runs
