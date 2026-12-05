# Backend development baseline

Use PHP >=8.4.27 <8.5 and Laravel 13. Work from develop using features/* branches. No deployment until the dependency lock, security audit and full test suite pass.

## Current blocker
The merged composer.lock still resolves Laravel 12.44.0; composer.json requests Laravel 13. Do not ignore platform requirements or manually falsify the lock hash. In an isolated PHP 8.4 environment, run from vaultflow_backend:

```sh
composer update --with-all-dependencies --no-interaction
composer validate --strict --no-check-publish
composer audit --locked
composer check-platform-reqs
php artisan test
```

Review all dependency changes and commit composer.lock only after successful resolution. Resolve any incompatible constraints explicitly. The CI workflow intentionally fails on an inconsistent lock.

## Feature workflow
1. Read AGENTS.md and the relevant domain contracts.
2. Add synthetic regression tests; preserve authenticated user scoping.
3. Implement a small vertical slice with migrations, services, validation and API tests as required.
4. Run tests and audit; review the diff before opening a PR into develop.
5. Keep deployment separate from merging code.

## Privacy
Never initialize the personal submodule or import personal files. No personal data in fixtures, commits, logs, artifacts or prompts. Local environment files are ignored; historical tracked copies require separate review. Use isolated synthetic test databases. Review any external AI processing of uploaded financial documents separately.

## Next milestones
- Dependency resolution and green CI.
- Review historical exposure and runtime logging/authorization.
- Locate the parallel Next.js project; port domain rules with synthetic parity tests.
- Instrument registry and market-data adapters.
