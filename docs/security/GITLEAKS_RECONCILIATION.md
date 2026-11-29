# P0.06.12 — Gitleaks reconciliation

## Independently retrieved evidence
Original run 46292493044, job 141439015309: success, 22 findings at 22 distinct locations. Rules: generic-api-key 18, gcp-api-key 2, private-key 1, pkcs12-file 1. Historical diagnostic labels GL-001 through GL-022 are run-local identifiers, not stable fingerprints. Three findings had same_blob current-path status, 19 path_absent at that run; these statuses are not proof of credential validity or current remote absence.

Selective rehearsal run 46293722558, job 141442861534: success, 12 refs preserved, 9 residual findings (generic-api-key 7, gcp-api-key 2), zero residual priority candidate blobs and zero reported private key, provider token, IBAN, tax ID or metadata-review candidates in its heuristic scan. This was an earlier disposable rehearsal, not a remote rewrite.

| Rule | Original | Rehearsal |
|---|---:|---:|
| generic-api-key | 18 | 7 |
| gcp-api-key | 2 | 2 |
| private-key | 1 | 0 |
| pkcs12-file | 1 | 0 |
| Total | 22 | 9 |

The 13 fewer findings are consistent with owner-approved treatment of eleven legacy exports and two signing findings. The nine remaining findings are consistent by count with two Firebase placeholders, six TSX findings and one Reverb configuration. Identity correspondence is NOT established by these counts. No new credential authenticity or rotation claims.

## Final acceptance method
- Run the pinned independent scanner against a frozen candidate and then a fresh remote mirror after approved remediation.
- In an access-restricted local environment, reconcile each finding against the reviewed original finding, using mapped commit, exact path, rule and location plus confidential content comparison where needed.
- Treat unmatched, ambiguous and changed findings as unresolved; require separate disposition. Never use category counts or blanket rule exclusions as approval.
- Verify that approved removal targets are absent and retained findings have explicit documented reasons. Reverb deployment configuration requires its separate runtime gate.
- Export only sanitized totals of matched, removed, new, ambiguous and unresolved findings and reviewed disposition references; never export secrets, raw matches or private documents.
- Require zero unresolved or ambiguous findings for acceptance, plus all other final checklist gates.

No actual final candidate scan, exact residual mapping, remote rewrite or production change performed. P0.06.12 remains open.

## Latest independent rehearsal evidence — 2026-11-29
Run 46307444101, job 141485922536, successful with 9 residual findings: generic-api-key 7, gcp-api-key 2. Original 22 and earlier rehearsal 9 are unchanged in aggregate distribution. Owner-reviewed groups predict 11 legacy exports and two signing findings removed, two Firebase placeholders, six TSX findings and one Reverb configuration retained. This is aggregate consistency only. All nine individual residual identities remain unverified, not accepted as automatically harmless. Reverb's runtime disposition remains separate. No raw scanner report or confidential match data is available from the aggregate job logs. Final individual reconciliation requires an access-restricted review against the pinned candidate and original evidence; publish only sanitized counts and disposition references. No new exclusions or scanner policy changes. P0.06.12 remains open.

## V03 — Original diagnostic record reconciliation
2026-11-29. Re-read original job 141439015309 and both rehearsal jobs 141442861534 and 141485922536. All three run-level artifact collections returned zero artifacts. Original logs contain 22 distinct run-local diagnostic IDs; both rehearsal logs contain no GL diagnostic IDs and expose only aggregate counts. Parsed original structured diagnostic records without emitting paths, commits, line numbers, variable values or raw matches. Ten records can be assigned a coarse evidence class directly: six TSX-path records, two cloud-rule records, two signing-rule records. The remaining twelve generic-rule records have no sufficiently distinguishing safe path/variable classification in the redacted diagnostics; owner dispositions predict eleven exports and one Reverb configuration but their individual assignment is unresolved. The 22 original diagnostic IDs project to only 20 distinct (commit, sanitized path, line) tuples; this is a limitation of the visible redacted locators, not evidence that the underlying original scanner count was wrong or that findings may be deduplicated. Do not equate original run-local labels with stable candidate identities.

Both rehearsal logs independently confirm 9 residual findings (7 generic, 2 cloud), zero high-priority candidate counters and rehearsal_only=1. Exact original-to-residual matches independently established: 0/9. Owner group classifications unchanged; no new scanner exclusions or policy changes. V03 remains PARTIAL. Required next evidence: access-restricted individual review by authorized custodian with aggregate disposition counts (original matched/removed, residual matched/new/ambiguous/unresolved), candidate snapshot identity and reviewer attestation; no confidential report, raw findings, or credentials in Git. Do not infer completion from category arithmetic. INT-18's two outstanding CI records remain a separate gate. No actual rewrite, secret use or rotation performed.
