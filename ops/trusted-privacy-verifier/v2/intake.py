"""Authenticated raw webhook intake; own durable replay ledger, no verdict access."""
import hashlib
import hmac
import json
import time
import os
import sqlite3
from pathlib import Path
from auth import require,secure_file
from events import normalized, MAX_BODY
from v2.core import (canonical,strict_json,unb64,exact,identifier,sha,CLOCK,MAX_AGE,tx,
                     journal_bound,ready,call,connect,hex64)
from v2.remote import event_schema

def init_replay(path,generation):
    hex64(generation)
    fd=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600);os.close(fd)
    c=connect(path)
    c.executescript("CREATE TABLE epoch(generation TEXT); CREATE TABLE tombstones(id TEXT PRIMARY KEY,digest TEXT UNIQUE,received INTEGER,state TEXT NOT NULL);")
    with tx(c):c.execute("INSERT INTO epoch VALUES(?)",(generation,))
    c.close()

def replay_db(path,generation):
    path=Path(path)
    require(path.is_file() and not path.is_symlink() and path.stat().st_uid==os.geteuid()
            and path.stat().st_mode & 0o077 == 0,"replay_ledger_missing_or_permissions")
    c=connect(path)
    try:
        require(c.execute("PRAGMA quick_check").fetchone()==("ok",) and
                c.execute("SELECT generation FROM epoch").fetchall()==[(generation,)],"replay_epoch")
        return c
    except BaseException:
        c.close()
        raise

def verify_replay(c,ledger):
    # A queue restore cannot erase independent durable tombstones.
    for ident,digest in c.execute("SELECT id,digest FROM deliveries"):
        require(ledger.execute("SELECT digest FROM tombstones WHERE id=?",(ident,)).fetchone()==(digest,),"replay_restore_mismatch")
    for ident,digest,received,status in ledger.execute("SELECT id,digest,received,state FROM tombstones"):
        row=c.execute("SELECT digest FROM deliveries WHERE id=?",(ident,)).fetchone()
        if row is None:
            # Crash/restore between durable tombstone and enqueue: retain denial.
            with tx(c):
                c.execute("INSERT INTO deliveries VALUES(?,?,?,?,?,'interrupted')",(ident,digest,received,0,"null"))
        else:
            require(row==(digest,),"replay_restore_mismatch")
            if status=="claimed":
                with tx(c):c.execute("UPDATE deliveries SET state='interrupted' WHERE id=? AND state='queued'",(ident,))

def ingest(c,request,secret,clock=CLOCK,ledger=None):
    exact(request,{"raw","signature","delivery","event"})
    raw=unb64(request["raw"],MAX_BODY)
    require(0<len(raw)<=MAX_BODY and len(secret)>=32,"body_or_secret")
    require(isinstance(request["signature"],str) and hmac.compare_digest(
        "sha256="+hmac.new(secret,raw,hashlib.sha256).hexdigest(),request["signature"]),"hmac")
    delivery=identifier(request["delivery"].lower())
    value=normalized(request["event"],strict_json(raw))
    if value is not None:event_schema(value)
    now=clock.now();mono=time.monotonic()
    if ledger is not None:
        with tx(ledger):
            require(ledger.execute("SELECT count(*) FROM tombstones").fetchone()[0]<100000,"replay_capacity")
            require(ledger.execute("SELECT 1 FROM tombstones WHERE id=? OR digest=?",(delivery,sha(raw))).fetchone() is None,"replay")
            ledger.execute("INSERT INTO tombstones VALUES(?,?,?,'pending')",(delivery,sha(raw),now))
    with tx(c):
        journal_bound(c,"deliveries")
        require(c.execute("SELECT 1 FROM deliveries WHERE id=? OR digest=?",
                (delivery,sha(raw))).fetchone() is None,"replay")
        c.execute("INSERT INTO deliveries VALUES(?,?,?,?,?,?)",
            (delivery,sha(raw),now,mono,canonical(value).decode(),"queued" if value else "ignored"))
    return {"accepted":True}

def claim(c,clock=CLOCK,ledger=None):
    ready(c);now=clock.now()
    row=c.execute("SELECT id,digest,received,mono,event FROM deliveries WHERE state='queued' ORDER BY received,id LIMIT 1").fetchone()
    if row is None:return None
    age=time.monotonic()-row[3]
    valid=0<=now-row[2]<=MAX_AGE and 0<=age<=MAX_AGE and abs(age-(now-row[2]))<=5
    if ledger is not None:
        # Commit irreversible consumption before processing. A restored queue
        # cannot resurrect a claimed delivery while this ledger survives.
        with tx(ledger):
            valid=(ledger.execute("UPDATE tombstones SET state='claimed' WHERE id=? AND digest=? AND state='pending'",
                                  (row[0],row[1])).rowcount==1) and valid
    with tx(c):
        require(c.execute("UPDATE deliveries SET state=? WHERE id=? AND state='queued'",
                    ("running" if valid else "expired",row[0])).rowcount==1,"queue_claim")
    if not valid:return None
    return {"id":row[0],"digest":row[1],"received":row[2],"event":json.loads(row[4]),"source":"webhook"}

def pump(c,ledger=None):
    job=claim(c,ledger=ledger)
    if job is None:return
    try:
        # Scanner and publisher independently check all job/tuple/pin evidence.
        timeout=MAX_AGE-(CLOCK.now()-job["received"])
        require(timeout>0,"queue_deadline")
        envelope=call("scanner","scan",job,timeout=timeout)
        result=call("publisher","submit",envelope,timeout=180)
        require(result.get("id")==job["id"] and result.get("state") in {"dry_run","success"},"publisher_result")
        status=result["state"]
    except Exception:
        status="failed"
    with tx(c):
        c.execute("UPDATE deliveries SET state=? WHERE id=?",(status,job["id"]))


def operator_qualify(c,ledger,release,envelope,rpc=call,clock=CLOCK,verify=None):
    """Signed owner dry qualification, not a webhook or publication evidence."""
    from v2.core import verify_signature,hex64
    ready(c);require(release["publish"] is False,"operator_dry_only")
    exact(envelope,{"body","signature"})
    body=exact(envelope["body"],{"purpose","generation","nonce","issued","expires","event"})
    (verify or verify_signature)(body,envelope["signature"],"/release/owner.pub")
    require(body["purpose"]=="operator_dry" and body["generation"]==release["generation"],"operator_scope")
    ident=identifier(body["nonce"]);event=event_schema(body["event"]);now=clock.now()
    require(event["kind"]=="pr" and type(body["issued"]) is int and type(body["expires"]) is int
            and body["issued"]<=now<body["expires"] and body["expires"]-body["issued"]<=600,"operator_request_age")
    digest=sha(canonical(body))
    with tx(ledger):
        require(ledger.execute("SELECT count(*) FROM tombstones").fetchone()[0]<100000,"replay_capacity")
        require(ledger.execute("SELECT 1 FROM tombstones WHERE id=? OR digest=?",(ident,digest)).fetchone() is None,"operator_replay")
        ledger.execute("INSERT INTO tombstones VALUES(?,?,?,'claimed')",(ident,digest,now))
    with tx(c):
        journal_bound(c,"deliveries")
        c.execute("INSERT INTO deliveries VALUES(?,?,?,?,?,'running')",(ident,digest,now,time.monotonic(),canonical(event).decode()))
    try:
        job={"id":ident,"digest":digest,"received":now,"event":event,"source":"operator_dry"}
        attestation=rpc("scanner","scan",job,timeout=MAX_AGE)
        result=rpc("publisher","submit",attestation,timeout=180)
        require(result=={"state":"dry_run","id":ident},"operator_dry_result")
        with tx(c):c.execute("UPDATE deliveries SET state='dry_run' WHERE id=?",(ident,))
        return {"state":"dry_run","attestation":attestation}
    except BaseException:
        with tx(c):c.execute("UPDATE deliveries SET state='failed' WHERE id=?",(ident,))
        raise
