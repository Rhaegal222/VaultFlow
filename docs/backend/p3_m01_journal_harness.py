#!/usr/bin/env python3
"""M01 review-only, journal-scoped PG17 harness. Never use an existing server.
Requires explicit reviewer-approved pins; not an application migration or C73.
Dependency tables below are synthetic stubs, NOT the production P2 schema.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile
import shutil

OLD = "36597795e7ee1cf5d96ffa759e3194c0493ff07d"
FRESH = "2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22"
CANDIDATE = "24534261a8b58938a4e6df9f20319e023e089612"
DB_OLD = "vaultflow_m01_upgrade_test"
DB_NEW = "vaultflow_m01_fresh_test"

def require(condition, message):
    if not condition:
        raise RuntimeError(message)

def pinned(path, expected):
    data = path.read_bytes()
    blob = hashlib.sha1(b"blob " + str(len(data)).encode() + b"\0" + data).hexdigest()
    require(blob == expected, "Pinned input mismatch")
    return data.decode("utf-8")

def journal_sql(source):
    match = re.search(r"DB::unprepared\(<<<'SQL'\n(.*?)\n([ \t]*)SQL\);", source, re.S)
    require(match is not None, "Unexpected journal source shape")
    body, indent = match.groups()
    require(all(not line.strip() or line.startswith(indent) for line in body.splitlines()),
            "Unexpected nowdoc indentation")
    return "\n".join(line[len(indent):] for line in body.splitlines()) + "\n"

FIXTURE = """
CREATE TABLE assets(user_id bigint NOT NULL, id uuid NOT NULL, PRIMARY KEY(user_id,id));
CREATE TABLE financial_documents(id uuid PRIMARY KEY,user_id bigint,revision bigint,status text,validation_status text);
CREATE TABLE document_extractions(id uuid PRIMARY KEY,financial_document_id uuid,revision bigint);
CREATE TABLE document_reviews(document_extraction_id uuid,decision text);
CREATE TABLE statement_imports(id uuid PRIMARY KEY,user_id bigint,asset_id uuid,financial_document_id uuid,
 document_extraction_id uuid,currency varchar(3),currency_scale smallint);
CREATE TABLE statement_import_rows(id uuid PRIMARY KEY,statement_import_id uuid,amount_minor bigint,booking_date date);
CREATE TABLE staged_transfer_reconciliations(id uuid PRIMARY KEY,user_id bigint,outflow_row_id uuid,inflow_row_id uuid,
 decision_kind text,residual_minor bigint);
CREATE TABLE staged_transfer_reversals(id uuid PRIMARY KEY,reconciliation_id uuid);
CREATE TABLE staged_transfer_active_legs(reconciliation_id uuid,statement_import_row_id uuid);
CREATE TABLE statement_overlap_reviews(id uuid PRIMARY KEY,statement_import_id uuid,lineage_recorded_at timestamptz);
CREATE TABLE statement_overlap_lineage(source_row_id uuid,target_row_id uuid,review_id uuid,statement_import_id uuid);
CREATE TABLE salary_receipt_decisions(id uuid PRIMARY KEY,user_id bigint);
CREATE TABLE salary_receipt_allocations(decision_id uuid,movement_id uuid,amount_minor bigint,PRIMARY KEY(decision_id,movement_id));
CREATE TABLE salary_receipt_active(movement_id uuid PRIMARY KEY,decision_id uuid);
CREATE TABLE salary_receipt_reversals(decision_id uuid);
CREATE TABLE p2_active_movement_reservations(movement_id uuid PRIMARY KEY,role text);
"""
SEED = """
INSERT INTO assets VALUES(71,'10000000-0000-4000-8000-000000000001');
INSERT INTO ledger_accounts VALUES(71,'10000000-0000-4000-8000-000000000001','EUR',2);
INSERT INTO ledger_postings(id,user_id,operation_key,payload_digest,kind,currency,currency_scale,asset_id,
 delta_minor,booked_on,effective_on,recorded_at,provenance,contract_version)
VALUES('20000000-0000-4000-8000-000000000001',71,'synthetic-opening',repeat('a',64),'opening','EUR',2,
 '10000000-0000-4000-8000-000000000001',37,'2020-01-01','2020-01-01','2020-01-01 00:00:00+00','manual_declared',1);
"""

SALARY_EVIDENCE = """
INSERT INTO financial_documents VALUES('30000000-0000-4000-8000-000000000001',71,1,'validated','validated');
INSERT INTO document_extractions VALUES('40000000-0000-4000-8000-000000000001','30000000-0000-4000-8000-000000000001',1);
INSERT INTO document_reviews VALUES('40000000-0000-4000-8000-000000000001','confirm');
INSERT INTO statement_imports VALUES('50000000-0000-4000-8000-000000000001',71,
 '10000000-0000-4000-8000-000000000001','30000000-0000-4000-8000-000000000001',
 '40000000-0000-4000-8000-000000000001','EUR',2);
INSERT INTO statement_import_rows VALUES('60000000-0000-4000-8000-000000000001',
 '50000000-0000-4000-8000-000000000001',19,'2020-01-02');
INSERT INTO salary_receipt_decisions VALUES('70000000-0000-4000-8000-000000000001',71);
INSERT INTO salary_receipt_allocations VALUES('70000000-0000-4000-8000-000000000001',
 '60000000-0000-4000-8000-000000000001',19);
INSERT INTO salary_receipt_active VALUES('60000000-0000-4000-8000-000000000001',
 '70000000-0000-4000-8000-000000000001');
INSERT INTO p2_active_movement_reservations VALUES('60000000-0000-4000-8000-000000000001','salary');
"""
SALARY_POSTING = """
INSERT INTO ledger_postings(id,user_id,operation_key,payload_digest,kind,currency,currency_scale,asset_id,
 delta_minor,booked_on,effective_on,recorded_at,provenance,contract_version,
 canonical_movement_id,source_kind,salary_decision_id)
VALUES('20000000-0000-4000-8000-000000000002',71,'synthetic-salary',repeat('b',64),'deposit','EUR',2,
 '10000000-0000-4000-8000-000000000001',19,'2020-01-02','2020-01-02','2020-01-02 00:00:00+00',
 'p2_standalone',1,'60000000-0000-4000-8000-000000000001','salary_receipt','70000000-0000-4000-8000-000000000001');
"""
SALARY_SOURCE = """
INSERT INTO ledger_posting_sources VALUES('60000000-0000-4000-8000-000000000001',71,
 '20000000-0000-4000-8000-000000000002','60000000-0000-4000-8000-000000000001',
 '40000000-0000-4000-8000-000000000001');
"""

# Catalog intentionally limited to public objects of this disposable fixture.
# Include semantic constraints, identity, trigger flags, function attributes, grants,
# views and indexes. This does not inventory production extensions or dependencies.
CATALOG = """
WITH rel AS (
 SELECT c.*,n.nspname FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
 WHERE n.nspname='public' AND c.relkind IN ('r','v','i')
), objects AS (
 SELECT jsonb_build_array('relation',relname,relkind,relpersistence,relrowsecurity,relforcerowsecurity,
 pg_get_userbyid(relowner),relacl,reloptions) j FROM rel
 UNION ALL SELECT jsonb_build_array('column',r.relname,a.attname,format_type(a.atttypid,a.atttypmod),
 a.attnotnull,a.attidentity,a.attgenerated,pg_get_expr(d.adbin,d.adrelid),a.attacl,
 CASE WHEN a.attcollation=0 THEN NULL ELSE a.attcollation::regcollation::text END)
 FROM rel r JOIN pg_attribute a ON a.attrelid=r.oid
 LEFT JOIN pg_attrdef d ON d.adrelid=r.oid AND d.adnum=a.attnum
 WHERE r.relkind IN ('r','v') AND a.attnum>0 AND NOT a.attisdropped
 UNION ALL SELECT jsonb_build_array('constraint',r.relname,c.conname,c.contype,pg_get_constraintdef(c.oid,false),
 c.convalidated,c.condeferrable,c.condeferred,c.connoinherit)
 FROM rel r JOIN pg_constraint c ON c.conrelid=r.oid
 UNION ALL SELECT jsonb_build_array('trigger',r.relname,t.tgname,pg_get_triggerdef(t.oid,false),t.tgenabled,
 t.tgdeferrable,t.tginitdeferred)
 FROM rel r JOIN pg_trigger t ON t.tgrelid=r.oid WHERE NOT t.tgisinternal
 UNION ALL SELECT jsonb_build_array('function',p.proname,pg_get_function_identity_arguments(p.oid),
 pg_get_functiondef(p.oid),l.lanname,p.prosecdef,p.proconfig,p.proacl,pg_get_userbyid(p.proowner),
 p.provolatile,p.proparallel,p.proisstrict,p.proleakproof)
 FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace JOIN pg_language l ON l.oid=p.prolang
 WHERE n.nspname='public' AND p.prokind='f'
 UNION ALL SELECT jsonb_build_array('view',relname,pg_get_viewdef(oid,false)) FROM rel WHERE relkind='v'
 UNION ALL SELECT jsonb_build_array('index',r.relname,pg_get_indexdef(i.indexrelid),i.indisvalid,i.indisready)
 FROM rel r JOIN pg_index i ON i.indexrelid=r.oid
)
SELECT coalesce(jsonb_agg(j ORDER BY j::text),'[]'::jsonb) FROM objects;
"""
HISTORY = """
SELECT jsonb_build_object(
 'postings',(SELECT jsonb_agg(to_jsonb(p)-'salary_decision_id' ORDER BY id) FROM ledger_postings p),
 'accounts',(SELECT jsonb_agg(to_jsonb(a) ORDER BY user_id,asset_id) FROM ledger_accounts a),
 'sources',(SELECT jsonb_agg(to_jsonb(s) ORDER BY source_row_id) FROM ledger_posting_sources s),
 'entries',(SELECT jsonb_agg(to_jsonb(e) ORDER BY posting_id,leg) FROM ledger_entries e));
"""

def canonical(rows):
    # Only journal CHECK names and the one salary FK name may be mapped.
    # Preserve complete definitions, multiplicity and all other attributes.
    result, names = [], {}
    for row in rows:
        item = list(row)
        if item[0:2] == ["constraint", "ledger_postings"] and (
            item[3] == "c" or (item[3] == "f" and item[4].startswith("FOREIGN KEY (salary_decision_id) "))
        ):
            key = json.dumps(item[:2] + item[3:], sort_keys=True)
            require(key not in names, "Ambiguous constraint mapping")
            names[key] = item[2]
            item[2] = "__mapped_by_exact_definition__"
        result.append(json.dumps(item, sort_keys=True))
    return sorted(result), names

def compare(fresh, upgraded):
    left, ln = canonical(fresh)
    right, rn = canonical(upgraded)
    require(left == right, "Catalog semantic difference")
    mapping = [(ln[k], rn[k]) for k in sorted(ln) if ln[k] != rn[k]]
    print("Explicit constraint name mapping:", json.dumps(mapping))
    print("Physical column order excluded by named-column comparison; no claim of byte-identical catalog.")

def run(args):
    require(os.geteuid() != 0, "initdb requires unprivileged user")
    old = journal_sql(pinned(args.old, OLD))
    fresh = journal_sql(pinned(args.fresh, FRESH))
    transition = pinned(args.candidate, CANDIDATE)
    bindir = args.pg_bin.resolve(strict=True)
    env = {"PATH": str(bindir) + ":/usr/bin:/bin", "LC_ALL": "C", "TZ": "UTC"}
    # No automatic temporary-directory destructor: uncertain server state must
    # retain its private data/socket directory for qualified operator review.
    root = Path(tempfile.mkdtemp(prefix="vf-m01-", dir="/tmp"))
    attempted_start = False
    confirmed_start = False
    verified_stop = False
    try:
        sock = root / "socket"
        sock.mkdir(mode=0o700)
        data = root / "data"
        def command(name, argv, sql=None, success=True, state=None):
            result = subprocess.run([str(bindir / name), *argv], input=sql, text=True,
                                    stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                                    env=env, timeout=90, check=False)
            require((result.returncode == 0) == success, name + " unexpected exit status")
            if state is not None:
                require(re.search(r"ERROR:\s+" + state + r":", result.stderr) is not None,
                        name + " did not report required SQLSTATE " + state)
            return result.stdout
        versions = set()
        for binary in ("initdb", "pg_ctl", "psql", "createdb", "postgres"):
            banner = command(binary, ["--version"]).strip()
            match = re.fullmatch(re.escape(binary) + r" \(PostgreSQL\) (17\.[0-9]+)(?: \([^\r\n]+\))?", banner)
            require(match is not None, "Qualified PostgreSQL 17 tool banner required")
            versions.add(match.group(1))
        require(len(versions) == 1, "Mixed PostgreSQL tool versions")
        version = versions.pop()
        version_num = str(170000 + int(version.split(".")[1]))
        command("initdb", ["-D", str(data), "-U", "m01_runner", "-A", "trust", "--no-locale", "-E", "UTF8"])
        # No TCP; private socket in mode-0700 parent. No inherited PG* environment.
        with (data / "postgresql.conf").open("a") as conf:
            conf.write("\nlisten_addresses = ''\nunix_socket_directories = '" + str(sock) +
                       "'\nunix_socket_permissions = 0700\nport = 55473\n")
        conn = ["-h", str(sock), "-p", "55473", "-U", "m01_runner"]
        try:
            attempted_start = True
            command("pg_ctl", ["-D", str(data), "-l", str(root / "server.log"), "-w", "-t", "30", "start"])
            confirmed_start = True
            # Verify the private server identity before creating any database.
            identity = command("psql", [*conn, "-X", "-qAt", "-v", "ON_ERROR_STOP=1",
                "-d", "postgres"], "SELECT json_build_array(current_setting('server_version_num'), current_setting('data_directory'), current_setting('listen_addresses'));").strip()
            require(json.loads(identity) == [version_num, str(data), ""],
                    "Unexpected server identity before database creation")
            for db in (DB_OLD, DB_NEW):
                command("createdb", [*conn, db])
            def sql(db, body, success=True, state=None):
                return command("psql", [*conn, "-X", "-qAt", "-v", "ON_ERROR_STOP=1", "-v", "VERBOSITY=verbose", "-d", db],
                               body, success, state).strip()
            def catalog(db):
                return json.loads(sql(db, CATALOG))
            def history(db):
                return json.loads(sql(db, HISTORY))
            require(sql(DB_OLD, "SELECT current_setting('server_version_num');") == version_num,
                    "Server and tool version mismatch")
            require(sql(DB_OLD, "SELECT current_setting('data_directory');") == str(data),
                    "Unexpected cluster identity")
            for db, ddl in ((DB_OLD, old), (DB_NEW, fresh)):
                sql(db, "BEGIN;\n" + FIXTURE + ddl + "\nCOMMIT;")
            old_catalog = catalog(DB_OLD)
            fresh_catalog = catalog(DB_NEW)
            for db in (DB_OLD, DB_NEW):
                sql(db, SEED)
            before = history(DB_OLD)
            require(before == history(DB_NEW), "Independent seed mismatch")
            require(before["entries"][0]["delta_minor"] == 37, "Literal opening oracle mismatch")
            require(old_catalog == catalog(DB_OLD), "Old catalog drift before transition")
            require(fresh_catalog == catalog(DB_NEW), "Fresh catalog drift before transition")
            # Deliberately partial fixture, not a production schema.
            sql(DB_OLD, "ALTER TABLE ledger_postings ADD COLUMN salary_decision_id text;")
            partial = catalog(DB_OLD)
            sql(DB_OLD, transition, success=False, state="P0001")
            require(catalog(DB_OLD) == partial and history(DB_OLD) == before,
                    "Partial-schema denial changed state")
            sql(DB_OLD, "ALTER TABLE ledger_postings DROP COLUMN salary_decision_id;")
            require(catalog(DB_OLD) == old_catalog, "Failed to restore scoped old fixture")
            sql(DB_OLD, transition)
            require(history(DB_OLD) == before, "Historical row/entry mutation")
            require(sql(DB_OLD, "SELECT count(*) FROM ledger_postings WHERE salary_decision_id IS NOT NULL;") == "0",
                    "Unexpected historical salary backfill")
            compare(catalog(DB_NEW), catalog(DB_OLD))
            for db in (DB_NEW, DB_OLD):
                pre = catalog(db)
                sql(db, transition)
                require(catalog(db) == pre and history(db) == before, "Target no-op changed state")
                sql(db, "UPDATE ledger_postings SET delta_minor=38;", success=False, state="23514")
                require(history(db) == before, "Immutable history mutation")
                sql(db, SALARY_EVIDENCE)
                # Wrong decision must reach the journal guard and fail closed.
                wrong = SALARY_POSTING.replace("'70000000-0000-4000-8000-000000000001'",
                                              "'70000000-0000-4000-8000-000000000002'")
                sql(db, wrong, success=False, state="23514")
                require(history(db) == before, "Wrong-decision failure mutated history")
                # Deferred constraint fails at COMMIT, not merely on insert.
                sql(db, "BEGIN;\n" + SALARY_POSTING + "\nCOMMIT;",
                    success=False, state="23514")
                require(history(db) == before, "Missing-source transaction did not roll back")
                sql(db, "BEGIN;\n" + SALARY_POSTING + SALARY_SOURCE + "\nCOMMIT;")
                require(sql(db, "SELECT sum(delta_minor) FROM ledger_entries WHERE user_id=71;") == "56",
                        "Literal salary balance oracle mismatch")
                salary = json.loads(sql(db, """SELECT coalesce(jsonb_agg(jsonb_build_array(
                  id,user_id,canonical_movement_id,salary_decision_id,source_kind,delta_minor)
                  ORDER BY id),'[]'::jsonb) FROM ledger_postings WHERE salary_decision_id IS NOT NULL;"""))
                require(salary == [["20000000-0000-4000-8000-000000000002",71,
                    "60000000-0000-4000-8000-000000000001","70000000-0000-4000-8000-000000000001",
                    "salary_receipt",19]], "Exact salary posting/decision mismatch")
                sources = json.loads(sql(db, """SELECT coalesce(jsonb_agg(jsonb_build_array(
                  source_row_id,user_id,posting_id,canonical_row_id,extraction_id)
                  ORDER BY source_row_id),'[]'::jsonb) FROM ledger_posting_sources;"""))
                require(sources == [["60000000-0000-4000-8000-000000000001",71,
                    "20000000-0000-4000-8000-000000000002","60000000-0000-4000-8000-000000000001",
                    "40000000-0000-4000-8000-000000000001"]], "Exact canonical source mismatch")
            require(history(DB_OLD) == history(DB_NEW), "Salary behavior diverged")
            # Success is emitted only after verified server shutdown and directory removal.
        finally:
            if attempted_start:
                # A failed/timeout start may still have spawned a postmaster.
                # Stop only via the private owned cluster path; never kill a
                # guessed PID. On uncertain start or cleanup, keep the directory.
                try:
                    status = subprocess.run([str(bindir / "pg_ctl"), "-D", str(data), "status"],
                        env=env, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=15, check=False)
                    if status.returncode == 0:
                        command("pg_ctl", ["-D", str(data), "-m", "fast", "-w", "-t", "30", "stop"])
                    status = subprocess.run([str(bindir / "pg_ctl"), "-D", str(data), "status"],
                        env=env, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=15, check=False)
                    verified_stop = (confirmed_start and status.returncode == 3
                        and not (data / "postmaster.pid").exists())
                    require(verified_stop, "Cluster shutdown not verified; private directory retained")
                except BaseException:
                    print("M01 cleanup requires qualified review; retained private directory:", root)
                    raise
    finally:
        if not attempted_start or verified_stop:
            shutil.rmtree(root)
        else:
            print("M01 private directory retained:", root)

    require(verified_stop and not root.exists(), "M01 teardown not verified")
    print("PASS scoped journal transition/history/no-op/partial denial/salary and verified teardown; NOT full Laravel/C73.")

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--old", type=Path, required=True)
    parser.add_argument("--fresh", type=Path, required=True)
    parser.add_argument("--candidate", type=Path, required=True)
    parser.add_argument("--pg-bin", type=Path, required=True)
    parser.add_argument("--reviewed-synthetic-scope", action="store_true")
    args = parser.parse_args()
    require(args.reviewed_synthetic_scope, "Exact non-author review and isolated synthetic scope required")
    run(args)
