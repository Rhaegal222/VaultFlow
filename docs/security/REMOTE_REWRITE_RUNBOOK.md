# Remote rewrite and recovery readiness

Status: preparation only. Historical reconstruction currently fails; do not execute remote rewrite until validated.

## Preconditions
- Obtain passing exact history and source-preservation checks; validate remaining binary/data scope.
- Coordinate freeze with all active branch owners and pause automated writes. Record fresh branch and PR refs, compare against rehearsed inputs and abort on drift.
- Prepare an encrypted access-restricted offline mirror backup with documented custodian, retention and deletion date. Never upload contaminated backup to GitHub Actions artifacts or another repository.
- Verify backup readability and recovery on isolated local clone; record sanitized results and ref counts, not data. No backup has been created or tested by this session.
- Record final expected removals and original/new branch mapping, independently scan candidate and test backend with both databases on candidate tree.
- Confirm precise remote update scope and recovery procedure with owner before execution.

## Execution and validation
- Use atomic lease-guarded updates of writable branches where supported; abort if any expected old ref differs. Do not push audit PR refs or use an indiscriminate mirror push.
- Coordinate GitHub Support on retained PR refs and cached objects; check forks, LFS, releases, Actions artifacts/caches and external clones separately.
- Fresh clone without submodules; compare intended refs, run independent secret and personal-data scans, test SQLite and PostgreSQL on rewritten backend, and enable prevention gate on protected branches.
- Invalidate old clones and prohibit merging contaminated ancestry back into rewritten branches.

## Recovery
If validation fails, keep writes/deployment frozen and investigate in isolated copies. Restoring old refs would re-expose removed content; only perform with separate explicit authorization after risk review. No automatic rollback to contaminated history. Preserve recovery evidence without publishing secret values.

No remote rewrite, backup transfer, support request, or branch freeze has been executed.
