# P0.06 final acceptance checklist

Preparation only; do not count as completed verification.
- [ ] Binary/document candidates classified or removed under reviewed policy; retained assets reviewed.
- [ ] Owner-attested Gitleaks findings matched to residual scan; other heuristic candidates resolved.
- [ ] Reverb reconfigured and staging authorization tests passed where applicable.
- [ ] Exact historical reconstruction succeeds with zero unmapped commits, unexpected tree changes, source losses and parent mismatches.
- [ ] Protected backup created and recovery verified; branch freeze coordinated and fresh refs pinned.
- [ ] Remote rewrite executed and all writable refs verified; PR/cache retention handled.
- [ ] Independent scan of fresh remote clone succeeds; report any retained false positives explicitly.
- [ ] SQLite and PostgreSQL tests pass on rewritten backend; runtime privacy regressions verified.
- [ ] Prevention gate integrated into target branches and required by branch protection.
- [ ] Remaining exposure surfaces reviewed, final evidence ledger updated, deployment decision recorded.

Prior successful tests on original branches do not satisfy post-rewrite gates.
