# Security/backend integration matrix — 2026-11-29

Read-only comparison against common ancestor 89a7a324fcb2aef1498f11239fc48464a58eb7d0. At observation: security +62 commits, 42 changed paths; backend +115 commits, 137 changed paths. Three paths changed on both sides, 39 security-only and 134 backend-only in returned comparisons. Branches are active; repeat comparison at pinned integration heads. Path overlap is not a textual merge-conflict simulation or semantic proof.

| Shared path | Required integration |
|---|---|
| docs/backend/P0_PROGRESS.md | Reconcile security evidence with backend P0.10/P0.11 and P1 ledgers; preserve independent owners and gates. |
| vaultflow_backend/.env.example | Preserve PostgreSQL 17 and backend document configuration; apply disabled default broadcast, explicit Reverb origin configuration and local bind. |
| vaultflow_backend/bootstrap/app.php | Preserve PrivateDocumentResponse exception response protection for documents and payslips; combine explicit Sanctum/2FA/throttle broadcast route registration. Avoid duplicate broadcast route registration. |

Security-only changes: six security workflows, privacy ignore rules, security evidence and scripts, hardened Reverb configuration and three Reverb regression test files. Backend-only changes must be preserved, including PostgreSQL-only CI and document processing sandbox. Backend Reverb configuration still defaults to wildcard origin and all-interface bind at inspected revision; backend example still selects Reverb. Security branch has explicit origins and local bind. These are configuration differences, not proof of deployed exposure.

Acceptance: coordinated non-destructive integration on a dedicated candidate after rechecking current refs; preserve all source and document security controls; run PostgreSQL 17 suite including Reverb HTTP and document privacy/sandbox tests. Validate workflow ownership, no duplicate routes and no loss of backend contracts. No merge or branch creation performed. No historical remediation or deployment approval.

Dependency resolver workflow on backend branch still publishes the lock before runtime tests; coordinate a separate fix with backend owner, do not overwrite concurrent CI changes from security branch.

## Follow-up — workflow hardening and integration delta
Latest observed comparison against the same common ancestor: security +73 commits / 45 changed paths; backend +121 commits / 138 changed paths. Four shared paths now include .github/workflows/backend-ci.yml in addition to the three listed above. Preserve backend PostgreSQL-only CI and OCR/sandbox setup; retain verified immutable Action revisions from security branch. Recheck at final pinned heads.

INT-03: backend commit 0797032 moves lock artifact upload and regular push after isolated PostgreSQL 17 tests, adds document tooling setup from backend CI, and removes self-trigger on resolver YAML edits (composer.json changes and manual dispatch remain). Confirmed file order by rereading committed workflow; runtime execution not yet verified. No forced updates.

INT-06: security commit e8231f2 extends path gate to changed blobs with high-signal heuristic content checks and oversize review. This compares endpoint trees; intermediate commits, already-present data and other formats need separate history review. No raw extracted values logged.

INT-07: e3f73a2 and 1ead11b add shared classifier trigger and broader feature branch coverage where workflow exists. This does not install workflows on other branch trees or establish branch protection.

INT-08: verified Action tag-to-commit resolutions via GitHub: checkout 11d5960a326750d5838078e36cf38b85af677262, upload-artifact ea165f8d65b6e75b540449e92b4886f43607fa02, setup-php eb7c497e18156a6bbabfef1d3a82760b9eda3962. Seven security workflows now pinned; backend resolver pinned. Deferred selective rehearsal workflow unchanged to avoid retriggering blocked task; stale resolver copy on security branch must be reconciled with backend version, not merged over it. Pinning does not establish upstream code trust or runtime success.

No new runtime certification, no merge, no remote history rewrite. Deployment remains blocked.

## V08/V09 — PostgreSQL convergence and integration boundaries
2026-11-29. Compared security 5790ede and backend 8745af644029a7d147349cadfecdc3c44022a4e8. Security branch CI now PostgreSQL 17-only (75e0a4a), preserving immutable checkout/setup-php pins, existing composer audit and isolated test configuration. PHPUnit configuration aligned byte-for-byte to pinned backend version (fb9fc8d, blob 080f9078281913a14c90e6f187dd4f2712387c0f). Read-back confirms no SQLite setting in these two files. No tests executed or CI success asserted in this increment. Backend branch untouched. Future integrated workflow must preserve backend OCR/sandbox setup and security action pins, not replace backend workflow wholesale with security version. Backend bootstrap requires preservation of PrivateDocumentResponse response protection alongside explicit broadcast authorization; do not copy exception hook without its backend dependency. Reverb explicit origin allowlist and local bind remain on security branch; backend still wildcard. Prevention workflow remains absent on pinned backend snapshot. Reviewed integration and required checks remain outstanding. No remote rewrite, branch freeze, merge, or deployment approval. V08/V09 remain open.

## INT-14 — Reverb configuration convergence
2026-11-29. Pinned backend input 8970ee69c528b3153cb36d027306e54253dfa193. Targeted backend commits 4704b96 (Reverb config), 51841e2 (sample environment), d8bfd8d (existing security unit regression port). Read-back confirms Reverb config and regression test blob IDs identical to security originals 805cb2e1787227a2e84bd7ae01bf55207a54577c and 78190cd008d248c34288c57f90f3f4d728c52b71; sample environment disables broadcasting, sets local bind and documents empty origin allowlist, preserving unrelated backend settings. Actual terminal test of isolated PHP origin filter expression with five synthetic inputs: 5/5 PASS, PHP 8.4.24 (below canonical 8.4.27 floor). Not full Laravel/PHPUnit or production verification; CI remains pending. Targeted backend-only commits follow AGENTS branch convention and use file SHA checks to avoid overwriting concurrent edits. No merge or history rewrite. Next INT-15: preserve backend PrivateDocumentResponse and combine explicit broadcasting auth, with regression tests and no duplicate route registration. V09 not closed; staging/runtime evidence outstanding.
