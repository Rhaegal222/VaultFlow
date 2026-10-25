# Portfolio snapshot and recurring investment plans

`PortfolioSnapshotService` separates physical cash, remunerated cash, other cash and investments. It also reports monthly and annual scheduled investment contributions.

Invariants:
- No private financial positions or personal account details are committed; unit tests use synthetic data.
- Monetary inputs are integer EUR cents. Non-EUR positions require an explicit, separately sourced FX conversion before use.
- No securities are treated as immediate liquidity; no assumptions about stock prices or returns.
- An investment PAC is a reallocation of income/cash, not new wealth. Whether contributions are already included in declared monthly savings must be resolved at application level.
- Interest estimates are gross, assume stable balance and nominal annual rates; actual day-count, taxes, stamp charges and product conditions require provider-specific logic.
- Available cash and the minimum liquidity floor are distinct from total portfolio value.

## Tests
`cd vaultflow_backend && php artisan test --filter PortfolioSnapshotServiceTest`

PHPUnit execution and deployment integration are **not validated**. `composer.lock` still requires reconciliation to Laravel 13, after which tests must be run on a patched PHP >= 8.4.27 environment.
