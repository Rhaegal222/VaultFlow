"""Strict allowlist, normalized events, durable replay/queue. No app keys."""
import hashlib
import hmac
import json
import re
import sqlite3
import time
import uuid
from auth import PUBLIC, PUBLIC_ID, Denied, require

ZERO = "0"*40
SHA = re.compile(r"[0-9a-f]{40}\Z")
REF = re.compile(r"refs/heads/[A-Za-z0-9][A-Za-z0-9_./-]{0,199}\Z")
MAX_BODY = 2*1024*1024
MAX_AGE = 900
MAX_ROWS = 100000

def oid(s, zero=False):
    require(isinstance(s,str) and SHA.fullmatch(s) and (zero or s!=ZERO), "sha")
    return s

def ref(s):
    require(isinstance(s,str) and REF.fullmatch(s) and ".." not in s and "//" not in s
            and not s.endswith(("/",".",".lock")) and
            all(not part.startswith(".") and not part.endswith(".lock") for part in s.split("/")),
            "ref")
    return s

def normalized(event, data):
    repo = data["repository"]
    require(repo.get("id")==PUBLIC_ID and repo.get("full_name")==PUBLIC
            and repo.get("private") is False and repo.get("default_branch")=="main", "repository")
    if event=="ping":
        return None
    if event=="push":
        if data.get("deleted") is True:
            return None
        before, head = oid(data["before"],True), oid(data["after"])
        require(data.get("forced") is False and data.get("created") is (before==ZERO), "push_shape")
        return {"kind":"push","ref":ref(data["ref"]),"before":before,"head":head}
    if event=="pull_request":
        if data.get("action") not in {"opened","reopened","synchronize","ready_for_review","edited"}:
            return None
        pr=data["pull_request"]
        n=data["number"]
        require(type(n) is int and n>0 and pr.get("number")==n, "pr_number")
        for side in ("base","head"):
            require(pr[side]["repo"]["id"]==PUBLIC_ID and pr[side]["repo"]["full_name"]==PUBLIC, "fork_not_supported")
        return {"kind":"pr","number":n,"base":oid(pr["base"]["sha"]),
                "head":oid(pr["head"]["sha"]),"merge":oid(pr["merge_commit_sha"]),
                "base_ref":ref("refs/heads/"+pr["base"]["ref"]),
                "head_ref":ref("refs/heads/"+pr["head"]["ref"])}
    raise Denied("event_type")

def verify(raw, signature, delivery, event, secret):
    require(0<len(raw)<=MAX_BODY and len(secret)>=32, "body_or_secret")
    require(isinstance(signature,str) and hmac.compare_digest(
        "sha256="+hmac.new(secret,raw,hashlib.sha256).hexdigest(),signature), "hmac")
    require(str(uuid.UUID(delivery))==delivery.lower(), "delivery")
    value=normalized(event,json.loads(raw))
    return value, hashlib.sha256(raw).hexdigest()

def db(path):
    c=sqlite3.connect(path,timeout=10)
    c.execute("PRAGMA journal_mode=WAL")
    c.execute("PRAGMA synchronous=FULL")
    c.execute("""CREATE TABLE IF NOT EXISTS deliveries (
      id TEXT PRIMARY KEY, digest TEXT UNIQUE NOT NULL, received INTEGER NOT NULL,
      payload TEXT NOT NULL, state TEXT NOT NULL, result TEXT)""")
    c.execute("""CREATE TABLE IF NOT EXISTS verdicts (
      delivery TEXT PRIMARY KEY, kind TEXT NOT NULL, head TEXT NOT NULL,
      baseline TEXT NOT NULL, package TEXT NOT NULL, expires INTEGER NOT NULL,
      check_id INTEGER, result TEXT NOT NULL)""")
    c.commit()
    return c

def enqueue(c, delivery, digest, value, now=None):
    now=int(time.time()) if now is None else now
    try:
        with c:
            c.execute("BEGIN IMMEDIATE")
            require(c.execute("SELECT count(*) FROM deliveries").fetchone()[0]<MAX_ROWS,"queue_capacity")
            c.execute("INSERT INTO deliveries VALUES(?,?,?,?,?,NULL)",
                      (delivery,digest,now,json.dumps(value,separators=(",",":")),"queued" if value else "ignored"))
    except sqlite3.IntegrityError:
        raise Denied("replay") from None

def claim(c, now=None):
    now=int(time.time()) if now is None else now
    with c:
        c.execute("BEGIN IMMEDIATE")
        row=c.execute("SELECT id,received,payload FROM deliveries WHERE state='queued' ORDER BY received,id LIMIT 1").fetchone()
        if row:
            c.execute("UPDATE deliveries SET state=? WHERE id=?",("running" if 0<=now-row[1]<=MAX_AGE else "expired",row[0]))
    if row and 0<=now-row[1]<=MAX_AGE:
        return row[0],json.loads(row[2])
    return None

def finish(c, delivery, state, result):
    with c:
        c.execute("UPDATE deliveries SET state=?,result=? WHERE id=?",(state,json.dumps(result),delivery))
