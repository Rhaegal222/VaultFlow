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
