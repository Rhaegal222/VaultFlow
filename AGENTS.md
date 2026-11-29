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
- Do not run `git submodule update --init --recursive`, package, copy or publish the `personal/` submodule during builds, CI, examples or deployments. The legacy personal submodule is removed from the backend work branch; never restore it. Historical references still require incident review.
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
