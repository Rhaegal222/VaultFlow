#!/usr/bin/env bash
# Only the disposable PostgreSQL service of the current hosted Actions job.
set -euo pipefail
test "$GITHUB_ACTIONS" = true
test "$RUNNER_ENVIRONMENT" = github-hosted
[[ "$#" = 1 && "$1" =~ ^[0-9a-f]{64}$ ]]
service="$1"
test "$(docker inspect --format '{{.State.Running}}' "$service")" = true
test "$(docker inspect --format '{{.Config.Image}}' "$service")" = postgres:17
docker exec --user postgres "$service" sh -eu -c '
    test "$POSTGRES_USER" = vaultflow_test
    test "$POSTGRES_DB" = vaultflow_test
    test "$(psql -XAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT current_setting('\''server_version_num'\'')::int / 10000")" = 17
    hba=$(psql -XAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SHOW hba_file")
    test "$hba" = "$PGDATA/pg_hba.conf"
    test -f "$hba" && test ! -L "$hba"
    tmp=$(mktemp "$PGDATA/.projection-hba.XXXXXX")
    trap '\''rm -f "$tmp"'\'' EXIT
    cat > "$tmp" <<'\''HBA'\''
# B01 synthetic role namespace: exact database = login name, no fallback.
host sameuser /^vaultflow_test_int01_[0-9a-f]{24}$ all scram-sha-256
host all /^vaultflow_test_int01_[0-9a-f]{24}$ all reject
host replication /^vaultflow_test_int01_[0-9a-f]{24}$ all reject
local all /^vaultflow_test_int01_[0-9a-f]{24}$ reject
local replication /^vaultflow_test_int01_[0-9a-f]{24}$ reject
HBA
    cat "$hba" >> "$tmp"
    chmod 0600 "$tmp"
    mv "$tmp" "$hba"
    test "$(psql -XAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT count(*) FROM pg_hba_file_rules WHERE error IS NOT NULL")" = 0
    test "$(psql -XAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT pg_reload_conf()")" = t
'
echo "B01 job-local HBA installed; actual role connection negatives required."
