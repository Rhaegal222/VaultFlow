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
