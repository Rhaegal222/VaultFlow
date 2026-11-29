# P0.06.12 — Residual exposure register

Status: preparation, not verified remediation. Keep the deployment gate closed.

| Surface | Required evidence | Status |
|---|---|---|
| Writable branch and tag refs | Independently approved manifest, fresh mirror comparison | Pending rewrite |
| Pull request refs and cached commit views | GitHub Support disposition and follow-up verification | Pending |
| Forks and external clones | Inventory, custodian acknowledgement, remediation evidence | Unknown |
| Git LFS | Object inventory and retention disposition, including historical pointers | Pending |
| Actions artifacts and caches | Inventory, access review and authorized cleanup evidence | Pending |
| Release assets and packages | Inventory and content review, separate from Git objects | Pending |
| Deployment logs and backups | Custodian review, retention and restricted access evidence | Pending |
| External service credentials | Owner disposition and rotation evidence where applicable | Pending |
| Branch rules and required checks | API or owner-visible configuration evidence for each target branch | Pending |
| Runtime privacy and PostgreSQL 17 | Passing tests on the final candidate and staging evidence | Pending |

Record only sanitized counts, dates, responsible roles, run IDs and non-sensitive evidence references. Do not copy raw documents, secret values or personal data into this register.

Use distinct states: unknown, pending, reviewed, remediated, accepted exception. An unavailable API is not evidence that an exposure surface is empty. A clean local clone cannot establish server-side erasure. Exceptions require a documented rationale and owner acceptance.

Prevention policy extended at a4e476a to cover the additional owner-classified paths and generated Python cache. New assertions are present; execution not yet verified. Branch protection enforcement is separate from workflow existence. No remote deletion, support contact, or production configuration change performed.

## External surface inventory increment — 2026-11-29
GitHub repository metadata verified: private, not archived, default branch main, connector reports administrative permission. Branch search returned seven branch names matching the prior inventory; pagination cursor returned, so this is not proof of exhaustive enumeration. PR search returned four visible PRs (#1–4); state was not supplied by the connector. PR count is distinct from the earlier five historical PR refs. Cached views and retained objects remain unverified.

Artifact endpoint returned zero artifacts for each of 21 individually checked runs: 46297993667, 46296044004, 46296044011, 46293722558, 46291160433, 46290400013, 46290696804, 46290804201, 46290965123, 46292493044, 46294089184, 46294410103, 46295067208, 46295379605, 46296044031, 46296629123, 46297485436, 46297624826, 46297757180, 46297993681, 46297993678. This is a sampled run-level inventory, not repository-wide artifact or cache certification. No artifacts downloaded or removed. Fork counts, releases, packages, repository-wide caches and branch protection settings are not exposed by available connector actions; retain unknown status. No support request, destructive operations, actual post-rewrite scan or deployment approval.
