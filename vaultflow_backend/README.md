# VaultFlow backend

Laravel 13, PHP >=8.4.27 <8.5, PostgreSQL 17 only, Redis. See [database standard](../docs/backend/DATABASE_STANDARD.md) for development, test isolation and migration precautions.

Use the Sail compose environment or a dedicated PostgreSQL 17 server. Configure `.env` from `.env.example`; provision the application database before migrations. Automated tests require a separate disposable database `vaultflow_test`. Never run tests against production or personal data.
