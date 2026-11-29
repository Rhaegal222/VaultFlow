# Remote rewrite and recovery readiness

Status: preparation only. Historical reconstruction currently fails; do not execute remote rewrite until validated.

## Preconditions
- Obtain passing exact history and source-preservation checks; validate remaining binary/data scope.
- Coordinate freeze with all active branch owners and pause automated writes. Record fresh branch and PR refs, compare against rehearsed inputs and abort on drift.
- Prepare an encrypted access-restricted offline mirror backup with documented custodian, retention and deletion date. Never upload contaminated backup to GitHub Actions artifacts or another repository.
- Verify backup readability and recovery on isolated local clone; record sanitized results and ref counts, not data. No backup has been created or tested by this session.
- Record final expected removals and original/new branch mapping, independently scan candidate and test backend with PostgreSQL 17 on candidate tree.
- Confirm precise remote update scope and recovery procedure with owner before execution.

## Execution and validation
- Use atomic lease-guarded updates of writable branches where supported; abort if any expected old ref differs. Do not push audit PR refs or use an indiscriminate mirror push.
- Coordinate GitHub Support on retained PR refs and cached objects; check forks, LFS, releases, Actions artifacts/caches and external clones separately.
- Fresh clone without submodules; compare intended refs, run independent secret and personal-data scans, test PostgreSQL 17 on rewritten backend, and enable prevention gate on protected branches.
- Invalidate old clones and prohibit merging contaminated ancestry back into rewritten branches.

## Recovery
If validation fails, keep writes/deployment frozen and investigate in isolated copies. Restoring old refs would re-expose removed content; only perform with separate explicit authorization after risk review. No automatic rollback to contaminated history. Preserve recovery evidence without publishing secret values.

No remote rewrite, backup transfer, support request, or branch freeze has been executed.

## P0.06.11 — Synthetic recovery rehearsal
Local synthetic-only test: Git bundle creation and verification, GPG AES-256 encryption, incorrect passphrase rejection, successful decryption and byte-identical bundle, import into separate bare repository, git fsck --full --strict, exact comparison of four refs (two branches, one tag, one audit ref). All passed. Temporary synthetic data and key material were discarded. No actual VaultFlow backup was created, moved, or restored. Production custody, retention and fresh ref freeze remain open.

## P0.06.12 — Independent ref verification preparation
Commit fce28a7 adds scripts/security/verify_post_rewrite_refs.py. Run locally on a fresh isolated bare mirror with a trusted, independently approved manifest of expected object IDs and ref names (one space-separated object ID and ref per line). Do not generate the expected manifest from the mirror being verified. The script compares all visible refs, rejects out-of-scope refs and malformed/duplicate manifest entries, and runs strict Git object integrity checking when refs match. It reports counts only. Local synthetic tests: exact manifest and object integrity passed; unexpected, missing, changed, duplicate and unapproved replacement refs correctly rejected. No raw repository content or manifest was published. This verifies refs and integrity only, not semantic privacy or server-side retained objects. Actual post-rewrite clone, independent content scan, PR/cache review, PostgreSQL 17 CI, runtime verification and protection enforcement remain mandatory.

## P0.06.12 — Post-remediation content acceptance gate
Commits e586179 and 2d313f7 add the read-only heuristic verifier and eight unit-test methods. Local execution of eight isolated evaluator tests passed (8/8); local Git blob IDs matched the committed script and test file byte-for-byte. The ref verifier import was stubbed for these isolated evaluator tests, so integration with the full scanner and actual candidate mirror is not certified. CI integration: 1d04b07; push-run outcome not yet verified.

Use the verifier and trusted manifest from an independently controlled copy, with an offline frozen bare mirror. It checks refs and strict object integrity before and after the heuristic audit. Exit 0: no configured heuristic flags; 1: blocked by high-priority candidates or ref mismatch; 2: execution/metric error; 3: manual review required for lower-priority or binary candidates. No exit code alone certifies privacy. Expected retained binaries require explicit disposition, not blanket suppression. An independent Gitleaks scan, exact residual finding reconciliation, server-side retention review, PostgreSQL 17 tests, runtime checks and branch protection are still mandatory. No remote rewrite, actual post-rewrite scan or deployment approval in this increment.

## P0.06.11 — Confirmed synthetic bare-index failure
An actual isolated local Git 2.47.3 test on a synthetic repository with one tracked text file and a separate temporary index reproduced `git update-index --force-remove -z --stdin` failing with exit 128 (`fatal: this operation must be run in a work tree`) after successful read-tree in a bare clone. The current selective_rehearsal.py uses that operation during exact reconstruction. This is a demonstrated incompatibility, consistent with run 46299687092 / job 141461498111, but the original job suppresses subprocess stderr so its exact failing command is not independently confirmed. No rewrite implementation change, real repository history modification, or final acceptance in this increment.

## Diagnostic confirmation — 2026-11-29
Owner supplied the new diagnostic output after edbe99f: failure_category=subprocess, failure_operation=update-index, failure_return_code=128, workflow exit 2. Preparation counters remain 25 image blobs and 30 metadata chunks. Exact new run ID not supplied; this is owner-provided log evidence. Independently reproduced in the current session on a disposable synthetic repository using Git 2.47.3: read-tree exit 0, update-index --force-remove -z --stdin exit 128, fatal: this operation must be run in a work tree. Synthetic temporary files removed. This confirms the bare-index incompatibility as a strong explanation of the observed CI operation failure; the remote job's stderr remains unavailable. No algorithm fix, real backup, remote ref change, or rewrite acceptance performed. Keep P0.06.11 open and P0.06.12 conditional on successful remediation. The other three security pipelines are owner-attested successful.
