#!/usr/bin/env bash
# Only the disposable PostgreSQL service of the current hosted Actions job.
set -euo pipefail
test "$GITHUB_ACTIONS" = true
test "$RUNNER_ENVIRONMENT" = github-hosted
[[ "$#" = 1 && "$1" =~ ^[0-9a-f]{64}$ ]]
service="$1"
test "$(docker inspect --format '{{.State.Running}}' "$service")" = true
test "$(docker inspect --format '{{.Config.Image}}' "$service")" = postgres:17
docker exec -i --user postgres "$service" sh -eu <<'SERVICE'
test "$POSTGRES_USER" = vaultflow_test
test "$POSTGRES_DB" = vaultflow_test
sql() { psql -XAt -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "$1"; }
test "$(sql "SELECT current_setting('server_version_num')::int / 10000")" = 17
test "$(sql "SELECT CASE WHEN current_user=session_user AND current_database()='vaultflow_test' AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname=current_user AND rolsuper) AND EXISTS (SELECT 1 FROM pg_database WHERE datname=current_database() AND datdba=(SELECT oid FROM pg_roles WHERE rolname=current_user)) THEN 1 ELSE 0 END")" = 1
test "$(sql "SELECT count(*) FROM pg_roles WHERE rolname ~ '^vaultflow_test_int01_[0-9a-f]{24}$'")" = 0
hba=$(sql "SHOW hba_file")
test "$hba" = "$PGDATA/pg_hba.conf"
test -f "$hba" && test ! -L "$hba"
test "$(stat -c %u "$hba")" = "$(id -u)"
tmp=$(mktemp "$PGDATA/.projection-hba.XXXXXX")
trap 'rm -f "$tmp"' EXIT
cat > "$tmp" <<'HBA'
# B01 synthetic role namespace: exact database = login name, no fallback.
local all /^vaultflow_test_int01_[0-9a-f]{24}$ reject
local replication /^vaultflow_test_int01_[0-9a-f]{24}$ reject
host replication /^vaultflow_test_int01_[0-9a-f]{24}$ all reject
host sameuser /^vaultflow_test_int01_[0-9a-f]{24}$ all scram-sha-256
host all /^vaultflow_test_int01_[0-9a-f]{24}$ all reject
HBA
cat "$hba" >> "$tmp"
tail -n +7 "$tmp" | cmp - "$hba"
chmod --reference="$hba" "$tmp"
mv "$tmp" "$hba"
test "$(sql "SELECT count(*) FROM pg_hba_file_rules WHERE error IS NOT NULL")" = 0
test "$(sql "SELECT pg_reload_conf()")" = t
SERVICE
echo "B01 job-local HBA installed; actual role connection negatives required."
