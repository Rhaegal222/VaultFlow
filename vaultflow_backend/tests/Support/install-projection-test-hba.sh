#!/usr/bin/env bash
# Only the disposable PostgreSQL service of the current hosted Actions job.
set -euo pipefail
test "$GITHUB_ACTIONS" = true
test "$RUNNER_ENVIRONMENT" = github-hosted
[[ "$#" = 1 && "$1" =~ ^[0-9a-f]{64}$ ]]
service="$1"
test "$(docker inspect --format '{{.State.Running}}' "$service")" = true
test "$(docker inspect --format '{{.Config.Image}}' "$service")" = postgres:17
timeout 90s docker exec -i --user postgres "$service" sh -eu <<'SERVICE' || { echo 'B01 HBA bootstrap failed; suite not admitted.' >&2; exit 1; }
test "$POSTGRES_USER" = vaultflow_test
test "$POSTGRES_DB" = vaultflow_test
export PGCONNECT_TIMEOUT=2 PGSSLMODE=disable LC_ALL=C
admin_db() {
    timeout 4s psql -XAtq -w -v ON_ERROR_STOP=1 -h /var/run/postgresql -U "$POSTGRES_USER" -d "$1" -c "$2" 2>/dev/null
}
sql() { admin_db "$POSTGRES_DB" "$1"; }
admin_tcp() {
    PGPASSWORD="$POSTGRES_PASSWORD" timeout 4s psql -XAtq -w -v ON_ERROR_STOP=1 -h 127.0.0.1 -U "$POSTGRES_USER" -d "$1" -c "$2" 2>/dev/null
}
# Compare exact ACL/owner state of each database and its public objects, never log it.
acl_fingerprint() {
    admin_db "$1" "SELECT md5(jsonb_build_array(
        (SELECT jsonb_build_array(oid,datdba,datacl) FROM pg_database WHERE datname=current_database()),
        (SELECT jsonb_agg(jsonb_build_array(oid,nspname,nspowner,nspacl) ORDER BY oid) FROM pg_namespace WHERE nspname='public'),
        (SELECT jsonb_agg(jsonb_build_array(c.oid,c.relname,c.relowner,c.relacl) ORDER BY c.oid) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public'),
        (SELECT jsonb_agg(jsonb_build_array(a.attrelid,a.attnum,a.attacl) ORDER BY a.attrelid,a.attnum) FROM pg_attribute a JOIN pg_class c ON c.oid=a.attrelid JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND a.attnum>0 AND NOT a.attisdropped),
        (SELECT jsonb_agg(to_jsonb(d) ORDER BY d.oid) FROM pg_default_acl d)
    )::text)"
}
cluster_acl() {
    sql "SELECT md5(jsonb_agg(jsonb_build_array(oid,datname,datdba,datacl) ORDER BY oid)::text) FROM pg_database"
}
role_query() {
    PGPASSWORD="$probe_password" timeout 4s psql -XAtq -w -v ON_ERROR_STOP=1 -h "$1" -U "$role" -d "$2" -c "$3"
}
# A negative is attempted once only. Exit 2 + the specific server HBA reason
# and target distinguish explicit rejection from timeouts/ACL/password failures.
reject() {
    transport="$1"; target="$2"; kind="$3"
    if diagnostic=$(role_query "$transport" "$target" "$4" 2>&1); then
        return 1
    else
        status=$?
    fi
    test "$status" = 2 || return 1
    printf '%s\n' "$diagnostic" | grep -Fq "user \"$role\"" || return 1
    if test "$kind" = replication; then
        printf '%s\n' "$diagnostic" | grep -Fq 'pg_hba.conf rejects replication connection'
    else
        printf '%s\n' "$diagnostic" | grep -Fq 'pg_hba.conf rejects connection' &&
        printf '%s\n' "$diagnostic" | grep -Fq "database \"$target\""
    fi
}
test "$(sql "SELECT current_setting('server_version_num')::int / 10000")" = 17
test "$(sql "SELECT CASE WHEN current_user=session_user AND current_database()='vaultflow_test' AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname=current_user AND rolsuper) AND EXISTS (SELECT 1 FROM pg_database WHERE datname=current_database() AND datdba=(SELECT oid FROM pg_roles WHERE rolname=current_user)) THEN 1 ELSE 0 END")" = 1
test "$(sql "SELECT count(*) FROM pg_roles WHERE rolname ~ '^vaultflow_test_int01_[0-9a-f]{24}$'")" = 0
hba=$(sql "SHOW hba_file")
test "$hba" = "$PGDATA/pg_hba.conf"
test -f "$hba" && test ! -L "$hba"
test "$(stat -c %u "$hba")" = "$(id -u)"
# Fresh job-local probe objects, deliberately not adopted on collision.
# Establish positive control over the peer before changing HBA. No root ACL DDL.
root_before=$(acl_fingerprint "$POSTGRES_DB")
cluster_before=$(cluster_acl)
suffix=$(od -An -N12 -tx1 /dev/urandom | tr -d ' \n')
probe_password=$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n')
test "$(printf '%s' "$suffix" | grep -Ec '^[0-9a-f]{24}$')" = 1
test "$(printf '%s' "$probe_password" | grep -Ec '^[0-9a-f]{48}$')" = 1
role="vaultflow_test_int01_$suffix"
peer="vaultflow_hba_peer_$suffix"
sql "CREATE DATABASE $role" >/dev/null
sql "CREATE DATABASE $peer" >/dev/null
# Feed the invented disposable password over stdin, not a command argument or log.
printf '%s\n' "SET password_encryption='scram-sha-256'; CREATE ROLE $role LOGIN NOINHERIT NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 1 PASSWORD '$probe_password';" |
    timeout 4s psql -Xq -w -v ON_ERROR_STOP=1 -h /var/run/postgresql -U "$POSTGRES_USER" -d "$POSTGRES_DB" >/dev/null 2>&1
admin_db "$peer" "CREATE TABLE public.hba_canary (marker integer NOT NULL); INSERT INTO public.hba_canary VALUES (1); GRANT SELECT ON public.hba_canary TO PUBLIC;" >/dev/null
role_oid=$(sql "SELECT oid FROM pg_roles WHERE rolname='$role'")
own_oid=$(sql "SELECT oid FROM pg_database WHERE datname='$role'")
peer_oid=$(sql "SELECT oid FROM pg_database WHERE datname='$peer'")
for oid in "$role_oid" "$own_oid" "$peer_oid"; do
    case "$oid" in ''|*[!0-9]*) exit 1 ;; esac
done
identity_sql="SELECT current_database() || '|' || current_user || '|' || (SELECT oid::text FROM pg_roles WHERE rolname=current_user) || '|' || (SELECT oid::text FROM pg_database WHERE datname=current_database())"
identity="$role|$role|$role_oid|$own_oid"
test "$(role_query 127.0.0.1 "$role" "$identity_sql" 2>/dev/null)" = "$identity"
test "$(role_query 127.0.0.1 "$peer" 'SELECT marker FROM public.hba_canary' 2>/dev/null)" = 1
test "$(admin_tcp "$POSTGRES_DB" 'SELECT current_database()')" = "$POSTGRES_DB"
test "$(admin_tcp "$peer" 'SELECT marker FROM public.hba_canary')" = 1
test "$(sql "SELECT has_database_privilege('$role','$POSTGRES_DB','CONNECT') AND has_database_privilege('$role','$peer','CONNECT')")" = t
test "$(acl_fingerprint "$POSTGRES_DB")" = "$root_before"
peer_before=$(acl_fingerprint "$peer")
test -n "$root_before"
test -n "$peer_before"
test -n "$cluster_before"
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
# Verify the parsed ordered prefix against the actual PostgreSQL 17 view.
test "$(sql "SELECT count(*) FROM pg_hba_file_rules r JOIN (VALUES
    (1,'local','all',NULL::text,'reject'),
    (2,'local','replication',NULL::text,'reject'),
    (3,'host','replication','all','reject'),
    (4,'host','sameuser','all','scram-sha-256'),
    (5,'host','all','all','reject')
) AS e(n,kind,db,addr,method) ON r.rule_number=e.n
WHERE r.type=e.kind AND r.database=ARRAY[e.db] AND r.user_name=ARRAY['/^vaultflow_test_int01_[0-9a-f]{24}$']
AND r.address IS NOT DISTINCT FROM e.addr AND r.netmask IS NULL AND r.auth_method=e.method
AND coalesce(cardinality(r.options),0)=0 AND r.error IS NULL
AND r.file_name=current_setting('hba_file') AND r.line_number=e.n+1")" = 5
before_reload=$(sql 'SELECT pg_conf_load_time()::text')
test -n "$before_reload"
test "$(sql "SELECT pg_reload_conf()")" = t
# Poll only reload propagation on fresh administrative connections, at most
# 25 samples/5 nominal seconds; each SQL call and the whole bootstrap are capped.
loaded=f
for attempt in $(seq 1 25); do
    loaded=$(sql "SELECT pg_conf_load_time() > '$before_reload'::timestamptz")
    case "$loaded" in
        t) break ;;
        f) sleep 0.2 ;;
        *) exit 1 ;;
    esac
done
test "$loaded" = t
# Single-shot effective rule witnesses, not a retry of the negative assertions.
test "$(role_query 127.0.0.1 "$role" "$identity_sql" 2>/dev/null)" = "$identity"
# An accepted valid password alone would also pass a stale trust rule.
if diagnostic=$(PGPASSWORD="invalid-$probe_password" timeout 4s psql -XAtq -w -v ON_ERROR_STOP=1 -h 127.0.0.1 -U "$role" -d "$role" -c 'SELECT 1' 2>&1); then
    exit 1
else
    status=$?
fi
test "$status" = 2
printf '%s\n' "$diagnostic" | grep -Fq "password authentication failed for user \"$role\""
test "$(admin_tcp "$POSTGRES_DB" 'SELECT current_database()')" = "$POSTGRES_DB"
test "$(admin_tcp "$peer" 'SELECT marker FROM public.hba_canary')" = 1
reject 127.0.0.1 "$peer" database 'SELECT marker FROM public.hba_canary'
reject 127.0.0.1 "$POSTGRES_DB" database 'SELECT 1'
reject /var/run/postgresql "$role" database 'SELECT 1'
reject /var/run/postgresql "dbname=$role replication=true" replication 'IDENTIFY_SYSTEM'
reject 127.0.0.1 "dbname=$role replication=true" replication 'IDENTIFY_SYSTEM'
test "$(sql "SELECT has_database_privilege('$role','$POSTGRES_DB','CONNECT') AND has_database_privilege('$role','$peer','CONNECT')")" = t
test "$(acl_fingerprint "$POSTGRES_DB")" = "$root_before"
test "$(acl_fingerprint "$peer")" = "$peer_before"
# Only clean up the exact newly created objects, with no FORCE or termination.
test "$(sql "SELECT oid FROM pg_roles WHERE rolname='$role'")" = "$role_oid"
test "$(sql "SELECT oid FROM pg_database WHERE datname='$role'")" = "$own_oid"
test "$(sql "SELECT oid FROM pg_database WHERE datname='$peer'")" = "$peer_oid"
test "$(sql "SELECT count(*) FROM pg_stat_activity WHERE usesysid=$role_oid OR datid IN ($own_oid,$peer_oid)")" = 0
sql "DROP DATABASE $peer" >/dev/null
sql "DROP DATABASE $role" >/dev/null
sql "DROP ROLE $role" >/dev/null
test "$(sql "SELECT count(*) FROM pg_roles WHERE oid=$role_oid OR rolname='$role'")" = 0
test "$(sql "SELECT count(*) FROM pg_database WHERE oid IN ($own_oid,$peer_oid) OR datname IN ('$role','$peer')")" = 0
test "$(acl_fingerprint "$POSTGRES_DB")" = "$root_before"
test "$(cluster_acl)" = "$cluster_before"
echo 'B01 A1: ordered HBA rules=5; reload observed; own TCP accepted; wrong password denied; peer/root/local/local-replication/TCP-replication rejected by HBA; ACL unchanged; probe objects removed.'
SERVICE
echo "B01 job-local HBA installed and effective bootstrap witnesses passed."
