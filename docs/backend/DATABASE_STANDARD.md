# Database standard — PostgreSQL 17

User-approved architecture decision, 2026-11-29. PostgreSQL 17 is the sole supported backend relational database. SQLite, MySQL, MariaDB and SQL Server are not supported backend connections. Client-local persistence is outside scope. PHP 8.4 and Laravel 13 remain mandatory.

## Local and CI
- Sail uses PostgreSQL 17 with a new named volume `sail-pgsql17`, mounted at `/var/lib/postgresql/data`. Existing volumes are not deleted or reused across major versions.
- Fresh Sail initialization creates `vaultflow_test`; for an existing PostgreSQL server provision that database separately with a dedicated test role. Set test credentials through environment variables. PHPUnit fixes the test database name and driver; test bootstrap rejects DB_URL overrides. Never point test credentials at production infrastructure.
- CI and dependency-resolution workflows use an isolated PostgreSQL 17 service. No SQLite job or SQLite file creation.
- Existing installations: inventory the actual engine and version, take a verified backup, plan logical export/import and reconciliation, and test restore in isolation before any cutover. PostgreSQL 18 data directories must not be opened by PostgreSQL 17. Do not run `docker compose down -v`, delete volumes or automatically migrate private records. Preserve APP_KEY for encrypted records.

No runtime database or personal data was accessed or migrated by this repository change. Existing historical migrations are retained. Historical SQLite CI evidence is not erased; current acceptance requires PostgreSQL 17.
