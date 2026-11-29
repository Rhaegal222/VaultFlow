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
