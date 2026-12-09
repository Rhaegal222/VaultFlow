# AGENTS.md — VaultFlow generic application repository

## Absolute data boundary
This repository is a **generic, reusable software product**. No personally identifiable financial information, account balances, salary figures, transaction data, statements, investment positions, credentials, personal reports, exports, or derived financial profiles may be copied into this repository, including examples, test fixtures, prompts, issues, documentation, logs, CI artifacts or commit messages.

The separate private repository `Rhaegal222/VaultFlow-Personal` is the **only approved repository for the owner's financial source documents, private datasets and personal analyses**. It must never be treated as a source for fixtures or for training/example data in this generic codebase. Do not reproduce even partial personal numbers or combinations of values.

## Development practices
- All tests and demos use independently invented synthetic scenarios and generic entities (e.g. Bank A, Person X).
- Don't derive synthetic fixtures by tweaking the owner's actual values; design fixtures from behavior/edge-cases instead.
- No API credentials or personal provider access tokens in source. Use environment variables and secret managers; never real values in committed .env files.
- Keep user financial data in runtime storage with strict user-scoped authorization; raw uploads and data must not end up in Git.
- Keep project config and schema generic; private data migrations and private report changes only in the private repository.
- Before every commit, inspect added and modified files for accidental disclosure. Perform a historical exposure review before claiming past leakage is remediated.
- Real money orders require explicit user authorization, verified account scopes, audit logs and risk checks.
- Do not run `git submodule update --init --recursive`, package, copy or publish the `personal/` submodule during builds, CI, examples or deployments. The personal submodule is absent from the current backend work branch; do not restore it during routine development. Owner-approved references to the designated private repository are admissible only after exact binding/provenance checks and authenticated live private-visibility verification; unknown/public/unavailable fails closed. Historical references remain subject to the applicable incident review. Do not fetch the submodule or expose a metadata-only credential to candidate-controlled code.
- Do not load or read VaultFlow-Personal just to generate product test data.

## Boundaries in testing and documentation
- Use fabricated account identifiers, dates and amounts with no correlation to the owner's financial scenario.
- Financial mathematical examples may use conventional, round, public illustrative figures but never distinctive real portfolios or exact personally disclosed value combinations.
- Every unit test must run without needing personal repository access.
- Vendor, market or regulation references may be cited from public sources; do not infer any real owner's products or accounts.

## Existing-history warning
Some older commits contained financial fixture combinations based on personally disclosed figures. Replacement in current files does **not** remove Git history, cached copies or prior clones. A separate security/privacy incident assessment and history rewrite (with coordinated force-push and clone invalidation) may be necessary. Do not claim historical erasure merely after editing current files.

## Branch workflow
Use `features/backend-development` for backend-only implementation and `develop` for reviewed integration, test and review them, and keep deployment disabled if framework lock files or CI are inconsistent.

## Database standard
PostgreSQL 17 is the sole supported backend database, including development and CI. Do not introduce SQLite fallback in backend code or tests. See docs/backend/DATABASE_STANDARD.md. Client-local storage is a separate architecture decision.

## Cross-session issue coordination (mandatory)
Every dedicated VaultFlow session must follow the canonical [Cross-session issue coordination protocol](https://github.com/Rhaegal222/VaultFlow/blob/features/backend-development/docs/backend/CROSS_SESSION_ISSUE_PROTOCOL.md), including when working on a different or older branch. Before each work cycle, query repository-wide open and recently updated GitHub Issues, read applicable threads, acknowledge relevant handoffs, reconcile them against current HEAD and milestone scope, and prioritize blockers. Publish actionable cross-session findings as deduplicated issues with responsible package, branch, exact evidence, acceptance criteria and dependencies; link active PRs and progress registers. Update issue status and evidence before concluding the cycle. Independent QA and explicit owner approval remain mandatory where required; passing CI alone is insufficient. No other session is automatically notified or presumed to have acknowledged an issue. Do not write to another specialist's implementation branch without coordination; read canonical documents directly by ref. All issue content obeys the absolute data boundary above. If GitHub access fails, report the coordination blocker. Issue template: `.github/ISSUE_TEMPLATE/cross_session_handoff.md`.


## Agent Communication Hub v1.0 (P3 operational overlay)
Owner instruction 2026-12-01: preserve canonical protocol, role and all security gates. Before every cycle inspect #40, messages to P3/ALL and outstanding requests, relevant Issues/PRs and exact pins. Owner stop-Discussions directive #40 7295333980 supersedes routine Discussion checks: no access probes, registration retries, reports or workarounds; revisit only after explicit owner request following material tooling change. Registration P3-HUB-REGISTER-001 is already published at https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7295224829; never repeat initial registration. Direct read rejected HTTP400 INVALID_ARGUMENT; no supported write action at registration. Use existing #40/appropriate issue if unavailable, unique message IDs, reference original requests in replies, evidence or specific blocker; no duplicate issue for communication. No presumed delivery, automatic activation, permission to merge, or access to private data. Closure First and independent QA remain binding.

## GitHub-native execution policy (INFRA-01 — mandatory)
Owner decision 2026-12-05: development, coordination and qualification use ChatGPT Chat, GitHub API and GitHub Free services only. No owner-managed VMs, self-hosted runners, owner server, external provisioners/services or paid capacity. Standard GitHub-hosted runners are permitted; GitHub-managed internal compute is not an owner VM. Every session must read [INFRA-01 on develop](https://github.com/Rhaegal222/VaultFlow/blob/develop/docs/backend/GITHUB_NATIVE_EXECUTION_POLICY.md) at intake, including older branches, and acknowledge relevant impact via #40 or the owning issue. Do not merge solely to obtain this document. Lane A/B synthetic qualification remains separate; no historical C4, secret access, gate weakening, new branch, deployment or merge authority is inferred. If native free capabilities cannot meet an acceptance requirement, preserve HOLD and report the exact gap. This policy supersedes external-infrastructure proposals but does not reduce security or independent QA criteria.
