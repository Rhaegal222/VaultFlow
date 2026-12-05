# Trusted Privacy Verifier v2 — corrective review TV01–TV08

**No deployment, real keys, publication, Ruleset change or merge approved.** The previous 43 tests and original P0 R01/R02 files remain exactly unchanged. Legacy broker.py/worker.py are regression fixtures only; neither is included in the runtime image. Do not start the old three-container package or run its old provision commands. This v2 package needs independent P0 review and real host/admin qualification before loading any real key.

## Trust domains and disposition

| Domain | UID | Authority and state |
|---|---:|---|
| broker | 12101 | HTTP relay only; no HMAC secret, journal, app key or Internet |
| intake | 12102 | verifies original raw HMAC, separate ingress and independent replay tombstone volumes; no app keys or verdict journal |
| scanner | 12103 | scanner Ed25519 attestation signing key only, isolated quota-limited public object store; no GitHub app key/token |
| metadata | 12104 | App A PEM only; restricted fresh private metadata boolean RPC, no token leaves service; own lease intent journal |
| publisher | 12105 | App B PEM only, verifies scanner signature and complete tuple; owns attestation/check intent journal |
| watchdog | 12105 | same publisher trust domain, no PEM/network; independent local expiry/dependency invalidation and heartbeat |
| gate | 12106 | external exclusive INT-01 admission client; no app key or merge credentials |

IPC uses separate host-owned socket directories, group 12100, SO_PEERCRED on both endpoints, allowed operations per UID, bounded frames, nonce-bound response and absolute caller deadline. Only server owns writable socket directory. The scanner fetches anonymous public Git itself into a fresh private bare store; it has no shared mutable object mount, no candidate checkout or execution, uses fixed HTTPS public remote and exact refs, freezes files during scan, bounded child processes and cleanup of owned orphan stores. This intentionally permits scanner egress to github.com (public Git) and api.github.com (public live tuple) rather than API-only; it never receives the metadata token. A independently verifies metadata on every approved R01 encounter and completion via authenticated RPC; P0 R02 unchanged. Host egress enforcement and actual UID semantics must be qualified.

TV01/02: independent authorities, journals, no ingress verdict writes, scanner signed evidence. TV03/04: publisher refuses stale or unhealthy evidence; watchdog heartbeat and local expiry independent of scan, current tuple and issuer/check readback before/after publication and at consumption, exact dependency including source ref, expiry capped by Push, periodic invalidation on drift. Gate controlled_action never invokes supplied INT-01 action on failed live admission. **GitHub alone cannot enforce custom TTL or deny merge during verifier outage.** Gate has no merge credential or merge endpoint. Owner must prove exclusive controlled merge path with no other actor/bypass and fresh actual admission immediately before merge, including outage and base movement; until then no operational clearance. TV05: intent before mint/check writes, durable pending state, quarantine on uncertainty, signed offline recovery after custody and elapsed lease window; no atomic GitHub network transaction claimed. TV06: distinct UID/IPC/no candidate commands; host network, quotas and supply chain still need proof. TV07: digest-only build inputs, exact direct apt versions, captured entire package inventory, signed release manifest and preflight, local image digest and config/mount checks, reviewed SBOM/vulnerability report; indirect apt dependencies may vary at build so owner must approve actual resulting immutable image/inventory, not just base tag. TV08: independent tombstones claimed before processing, no automatic retry, receipt wall/monotonic age, frame/body/output/deadline limits, clock rollback and queue caps. Both DBs restored together cannot be detected by local state alone: owner must keep independent durable replay custody, rotate generation and webhook secret for disaster restore, reconcile old checks before any new admission. No pruning to manufacture replay. GitHub sender timestamp is not signed; current refs and receipt age are the checks.

## Stage 0 — owner host preparation only

Use dedicated patched 64-bit Ubuntu VM; Docker Engine/Compose v2, Nginx, TLS hostname, reliable NTP, no untrusted tenants, no Docker socket exposure, restricted SSH and Docker administrators, AppArmor/seccomp, encrypted secret/state storage, core dumps off, storage quotas and resource/health monitoring. Inspect existing aaPanel/Nginx without changing other sites. Firewall must enforce IPv4 and IPv6 Docker forwarding and destinations: broker internal only, intake/watchdog network none, scanner only public github.com/api.github.com + trusted DNS, metadata only api.github.com + trusted DNS, publisher only api.github.com + trusted DNS. No arbitrary proxy, TLS interception or private fetch. Configure host-specific egress controls and prove them with actual negative tests; bridge isolation is not destination firewall. No production settings changed by this package.

## Stage 1 — approved synthetic build and immutable release

Get exact P0-reviewed public revision with no submodules. Build only in isolated environment with approved Python base digest and exact approved Debian package versions (signed repository; prefer a reviewed snapshot). No keys in build context. Example, replace placeholders with approved values:
    
    docker build --build-arg PYTHON_IMAGE=python:3.13-slim-bookworm@sha256:APPROVED_DIGEST \
      --build-arg GIT_VERSION=APPROVED_VERSION --build-arg OPENSSL_VERSION=APPROVED_VERSION \
      --build-arg CA_CERTIFICATES_VERSION=APPROVED_VERSION -t vaultflow-verifier:review .
    python3 -B -m unittest -v test_verifier test_v2
    (cd policy && python3 -B -m unittest -v test_prevent_private_paths)
    docker run --rm --network none vaultflow-verifier:review python3 -B -m v2.manifest digest

Collect exact image digest via controlled registry/release process, package and policy SHA256, complete /app/apt-inventory.txt and /app/build-base.txt, reviewed SBOM (SPDX or CycloneDX), raw vulnerability scan and normalized report {image,generated_at,critical,high,tool,raw_report_sha256} (critical/high zero, at most seven days old), compose rendered JSON, host policy evidence. Reject mutable image reference, unknown base, unsupported dependency or unreviewed digest. A fresh approved artifact rather than merely reproducible direct package versions is required. Review OS/Git/OpenSSL/Python and indirect package inventory. Synthetic CI builds with discovered public package candidates only to test machinery, not a production approval.

Create external release directory, root owned, not writable by services. Owner Ed25519 trust root is generated/held offline; owner.pub copied through separate trusted custody. Generate separate scanner Ed25519 key under scanner UID, scanner.pub copied into release. Never use an App PEM as attestation key. Signed manifest envelope {"body":{...},"signature":"..."} has schema 2, generation (random 64 hex, persistent journal epoch), package, policy, main (exact reviewed current 40-hex baseline), image, base_image (digest references), config (SHA256 rendered JSON), sbom, vulnerability_report, apt_inventory, scanner_key (all SHA256), publish (boolean). Example signing only with offline owner key:
    
    python3 -c 'from pathlib import Path; import json; from v2.core import canonical,sign; b=json.loads(Path("manifest-body.json").read_text()); Path("manifest.json").write_bytes(canonical({"body":b,"signature":sign(b,Path("/secure/offline/owner.pem"))}))'

Do not bring owner private key onto verifier. Manifest pin includes actual scanner public key, base and full apt inventory. Create runtime.env with VERIFIER_IMAGE exact immutable digest, PUBLISH_CHECKS=0, RELEASE_DIR and distinct absolute host directories for INTAKE_STATE, REPLAY_STATE, METADATA_STATE, PUBLISHER_STATE, SCANNER_OBJECTS, IPC_INTAKE, IPC_SCANNER, IPC_METADATA, IPC_PUBLISHER, INGRESS_SECRET_DIR, SCANNER_SECRET_DIR, METADATA_SECRET_DIR, CHECKS_SECRET_DIR. No real secrets in env. State dirs mode 0700 owned by corresponding UID; socket dirs 0750 owned by server UID and group12100, client mounts RO. Separate volume for replay tombstones; no shared writable parent. Scanner objects private UID12103 mode0700 with disk quota. Separate secret dirs root-admin protected; individual files mode0400 owned by intended UID, not symlinks. Verify actual mounts and ownership, including rootless/userns compatibility; if SO_PEERCRED differs fail closed. No gate socket mount to broker or scanner.

Render exact config: docker compose --env-file /etc/vaultflow-verifier/runtime.env config --format json > approved-compose.json. Owner signs its exact hash, then verifies:
    
    VERIFIER_IMAGE=APPROVED_DIGEST_REFERENCE PUBLISH_CHECKS=0 python3 -B -m v2.manifest preflight /path/to/release approved-compose.json sbom.json vulnerability-summary.json apt-inventory.txt

Preflight verifies signed package/config/secret/mount topology and local immutable image, not live host firewall/Rulesets. Inspect actual image IDs, mount/UID/IPC/egress, runtime image and synthetic TLS/Nginx syntax with owner-approved isolated synthetic container test. No real keys until P0 accepts this evidence and owner authorizes.

## Stage 2 — separate real provisioning, only after Stage 1 and owner authorization

A App6073408 installation189385731, expected repo1406474711 (private VaultFlow-Personal), Metadata read only. B App6073422 installation189385843 repo1120607062 public VaultFlow, Metadata read + Pull requests read + Checks write. Owner checks actual App ownership, installations selected ONLY intended repository, no additional unintended installations, exact permissions, webhooks inactive. Scoped token response cannot prove owner-wide installation inventory. No Contents, Admin or other scope. Generate/download PEMs locally, install A only /run/secrets/metadata_app_key in metadata, B only /run/secrets/checks_app_key in publisher, webhook secret only intake, scanner key only scanner. Do not transmit them in chat, git, CI, issues, env/argv or logs. Compose host files are bind mounts; verify actual owner/mode, do not assume Compose remaps.

Initialize journals only once, services stopped, signed dry release:
    
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps intake python3 -B -m v2.service init intake
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps metadata python3 -B -m v2.service init metadata
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps publisher python3 -B -m v2.service init publisher

Then separate scope checks, only after authorization:
    
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps metadata python3 -B -m v2.service provision metadata
    docker compose --env-file /etc/vaultflow-verifier/runtime.env run --rm --no-deps publisher python3 -B -m v2.service provision publisher

Each independently verifies JWT /app, installation ID/app ID/selected/non-suspended/exact permission map, scoped installation token expiry and one repository ID/name, fixed repo metadata visibility, revocation. No actual private Contents access. Unknown issuance/revocation quarantines before next mint. Record sanitized exit/evidence only. No real check published in provisioning.

## Stage 3 — dry webhook and authenticated qualification

Only after separately authorized contained service startup and host proof, use signed dry release PUBLISH_CHECKS=0. Start metadata, scanner, publisher, watchdog, intake, broker per approved Compose. Verify actual mounts, UID, sockets, watchdog health; no public ingress until owner approves Nginx vhost/TLS. Repository webhook only, HTTPS /github/webhook, JSON, Push and Pull requests events, TLS verification enabled, secret locally transferred, both App webhooks inactive. No private token in workflow. GitHub ping ignored and replay-recorded. Genuine events only; exact current base/head/merge required. No manufactured event or stale rerun. Scanner verifies full main-relative and event range; report exact counts, expected four admitted only when actual full range confirms, zero unauthorized flags; no access to private contents. Publisher dry-run stores signed evidence, never returns admission or publishes. Inspect only sanitized journal evidence through authorized local custody. If current #65/#62 has no coherent fresh genuine event, INT-01 must coordinate it; no bypass. No direct operator dry qualification command in v2 yet: dry qualification is via genuine webhook, not baseline legacy worker command.

## Stage 4 — publication and controlled merge admission (not authorized)

After P0 exact successor acceptance, actual scope/host/full-range qualification and separately authorized genuine test events, owner signs a publication release with PUBLISH_CHECKS=1 and matching config hash, preserves generation/journals, rechecks all pins. Never reinitialize to clear old checks. App B publishes exact source Push and exact merge PR; PR depends on fresh matching source ref/head push attestation and remote readback. Live gate: run v2.gate with UID12106, signed release RO, publisher socket RO, no credentials. stdin canonical request {"id":"actual PR delivery UUID","event":{...},"tree":"exact SHA"}; exit 0 only on current nonce-bound live admission. Import gate.controlled_action into exclusive approved INT-01 actor, executing only on success and exact tuple, immediately. Do not treat JSON or GitHub green as reusable authorization. No automatic merge action included.

Owner/admin must prove branch protection/Ruleset expected issuer App B (6073422), actual evaluated merge SHA and fresh exact current base, exclusive controlled merge actor, no bypass/direct push/merge queue, prior gates preserved until demonstrated equivalent. Actual required check may need aggregate PR context because Push and PR use different SHA; verify actual platform behavior. GitHub required checks alone do not enforce external 30min TTL or outage. No transition until denied merge admission is demonstrated on old green + stopped verifier/API outage/base drift/wrong issuer/expired dependency. Retain all existing holds. Snapshot protection before transition; rollback without protection gap. #63/#65/#62 and all other gates remain separate. INT-01 sole integration authority.

## Recovery

Stop affected service, keep independent merge hold. Preserve DB+WAL, replay tombstones, pending intent/check records and exact generation. Never retry unknown remote mutation automatically. A/B lease may last ~1h; owner verifies revocation/suspension or custody/expiry, rotates keys if needed; signed recovery authorization (role,generation,nonce,issued,expires,acknowledge_revocation_and_custody=true), <=10min signed lifetime and at least 2h since pending intent. Use corresponding service offline with exclusive lock, signed release and authorization envelope stdin to v2.service recover metadata/publisher. No secrets in authorization. Publisher recovery only in separately authorized publication mode if remote writes may exist; lists exact external ID/issuer/SHA and invalidates matching checks, fails closed if listing incomplete/recorded ID missing or API uncertain. Dry recovery with pending publisher attestation may need separate reviewed disposition; never enable publication solely to clear a dry failure. Watchdog never mints. Reconcile all old checks and verify recovery independently before new evidence; no blind replay. Both replay stores restored together require owner-approved new epoch/secret and old check reconciliation, not silent local acceptance.

## Evidence

Retain previous 43 tests and add TV-specific synthetic tests. New CI must verify exact checkout, legacy+new tests, compose topology, synthetic image build and actual UID/IPC boundaries where runner supports them. No real App keys/token, private contents, live checks or Rulesets. CI and static code do not prove actual Ubuntu firewall, certificate, owner permissions, GitHub required-context behavior or exclusive controlled merge path. Independent P0 review required. 
