# P0.06 — Consolidated acceptance ledger
Date: 2026-11-29. Scope: security remediation, backend only. Deployment remains blocked.

## Independently actionable work
| Item | Disposition | Evidence |
|---|---|---|
| Binary inventory and owner classification | Complete within inventoried NUL-detected scope | 46296044031; OWNER_VALIDATION.md; 194 objects, 130 approved removal, 64 retained |
| Retained asset decoding | Verified on earlier revision | 46297993667; 54 images, 10 fonts, no decode errors |
| Metadata candidate transformations | Prepared, not applied to remote history | 46297993667; 25 PNG replacements, 30 chunks; failed rehearsal 46299687092 reached preparation |
| Latest asset/backend/content/prevention CI | Owner reports success; exact runs not supplied | BINARY_DISPOSITION.md |
| Gitleaks quantitative reconciliation | Verified for earlier rehearsal | GITLEAKS_RECONCILIATION.md; 22 original, 9 residual |
| Reverb source hardening and tests | Implemented | REVERB_RECONFIGURATION.md |
| Preventive path coverage | Implemented; owner reports workflow success | a4e476a; source review below |
| Independent verification preparation | Implemented, not final certification | fce28a7, e586179, 2d313f7, 1d04b07 |
| External exposure inventory | Partial | RESIDUAL_EXPOSURE_REGISTER.md |

## Read-only prevention policy comparison
Inspection of current prevent_private_paths.py and selective_rehearsal.py confirms that all explicitly enumerated obsolete path/mode classes in the latter are covered by the former: personal gitlink, .env, legacy export/signing extensions, classified generated document/image directories, exact financial paths, additional Apple paths, strategy instance, Fastlane Italian image paths and Python cache. The prevention policy is intentionally broader for .env variants, generated data extensions and cache paths. This is static policy coverage, not execution evidence or an exhaustive content scan. It does not prevent sensitive values in otherwise permitted source files. Existing unchanged risky paths are not checked by the incremental gate. Branch enforcement remains unverified.

## Deferred acceptance
P0.06.07: inventory/classification subcriteria satisfied within recorded scope; detailed latest metadata residual counters and exact run evidence missing. Do not equate owner-reported CI success with complete metadata acceptance.
P0.06.11: exact reconstruction blocked; failed run 46299687092. No actual backup, freeze, remote rewrite or approved final ref manifest.
P0.06.12: final fresh mirror, exact finding reconciliation, server retention, branch protection, PostgreSQL 17 on final candidate and staging runtime remain open.

## Owner-side evidence required where connector does not expose it
- Exact latest retained-asset run URL and residual review counters.
- Branch rules and required-check configuration evidence; do not activate destructive changes based on this ledger.
- Release/package/fork/cache inventory and external backup custody.
- Staging Reverb origin, TLS, token authorization and secret rotation disposition, without copying actual secrets.

Working conversation count 9/12 remains provisional; original twelve-item acceptance mapping has not been independently recovered in this increment. No new task closure, remote mutation or deployment approval.
