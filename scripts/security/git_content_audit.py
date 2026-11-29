#!/usr/bin/env python3
"""Aggregate-only heuristic Git content audit. No matches, paths or values emitted."""
import argparse
import collections
import math
import re
import subprocess
import sys

RULES = {
    "private_key": rb"-----BEGIN (?:[A-Z0-9 ]+ )?PRIVATE KEY-----",
    "provider_token": rb"(?:gh[pousr]_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{40,}|AKIA[A-Z0-9]{16}|sk-(?:proj-)?[A-Za-z0-9_-]{24,}|xox[baprs]-[A-Za-z0-9-]{15,})",
    "credential_url": rb"(?:postgres(?:ql)?|mysql|redis|mongodb(?:\+srv)?|amqps?)://[^:\s/@]+:[^@\s/]+@",
    "iban_candidate": rb"\bIT[0-9]{2}[A-Z][0-9]{10}[A-Z0-9]{12}\b",
    "tax_id_candidate": rb"\b[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]\b",
    "financial_context": rb"\b(?:busta paga|cedolino|estratto conto|netto in busta|saldo contabile|stipendio netto|account balance|payroll statement)\b",
    "email_candidate": rb"\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b",
}
ASSIGN = re.compile(rb"""(?im)^\s*(?:export\s+)?[A-Z0-9_]*(?:KEY|TOKEN|PASSWORD|SECRET|PASS|CREDENTIAL)[A-Z0-9_]*\s*=\s*([^\r\n]+)""")
COMPILED = {k: re.compile(v, re.I) for k,v in RULES.items()}
def classify(data):
    flags = {k for k,p in COMPILED.items() if p.search(data)}
    for m in ASSIGN.finditer(data):
        v = m.group(1).strip().strip(b"'\"")
        if not v or v.lower() in {b'null',b'none',b'password',b'secret',b'changeme',b'example'} or v.startswith((b'\x24{',b'<',b'your_',b'example_')):
            continue
        flags.add("credential_assignment_candidate")
    return flags
def git(*args):
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL)
def audit(mode):
    counts=collections.Counter()
    if mode=="history":
        ids=git("rev-list","--objects","--all","--no-object-names").splitlines()
    else:
        ids=[r.split(b"\t",1)[0].split()[2] for r in git("ls-tree","-r","-z","HEAD").split(b"\0") if r and r.split()[1]==b"blob"]
    ids=list(dict.fromkeys(ids))
    counts["objects_listed"]=len(ids)
    with subprocess.Popen(["git","cat-file","--batch"],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL) as p:
        for oid in ids:
            p.stdin.write(oid+b"\n");p.stdin.flush()
            h=p.stdout.readline().split()
            if len(h)!=3:
                raise RuntimeError("object unavailable")
            kind,size=h[1],int(h[2])
            if size>8*1024*1024:
                left=size
                while left:
                    chunk=p.stdout.read(min(left,65536))
                    if not chunk: raise RuntimeError("truncated object")
                    left-=len(chunk)
                if kind==b"blob":counts["oversize_blobs"]+=1
                elif kind in {b"commit",b"tag"}:counts["oversize_metadata"]+=1
            else:
                data=p.stdout.read(size)
                if len(data)!=size:raise RuntimeError("truncated object")
                if kind in {b"blob",b"commit",b"tag"}:
                    counts["content_objects_scanned"]+=1
                    if kind==b"blob":counts["blobs_scanned"]+=1
                    if b"\0" in data:counts["binary_review_required"]+=1
                    for flag in classify(data):counts[flag]+=1
                    if kind==b"blob" and data.startswith(b"version https://git-lfs.github.com/spec/v1"):counts["lfs_pointer_review_required"]+=1
            if p.stdout.read(1)!=b"\n":raise RuntimeError("object framing")
        p.stdin.close()
        if p.wait()!=0:raise RuntimeError("git failed")
    for k in sorted(set(counts)|set(RULES)|{"credential_assignment_candidate","oversize_blobs","oversize_metadata","binary_review_required","lfs_pointer_review_required","blobs_scanned","content_objects_scanned"}):
        print(f"{k}={counts[k]}")
    if counts["oversize_blobs"] or counts["oversize_metadata"]:return 2
    if mode=="current" and any(counts[k] for k in ("private_key","provider_token","credential_url")):return 1
    return 0
def selftest():
    cases=[(b"-----BEGIN "+b"PRIVATE KEY-----", "private_key"),(b"gh"+b"p_"+b"Z"*36,"provider_token"),(b"mysql"+b"://demo:"+b"fictional@localhost","credential_url"),(b"API_TOKEN="+b"fictional-value","credential_assignment_candidate"),(b"estratto conto","financial_context"),(b"demo@example.invalid","email_candidate")]
    for data,rule in cases:
        if rule not in classify(data):raise RuntimeError("synthetic positive failed")
    if classify(b"API_TOKEN=\x24{TOKEN}\nDB_PASSWORD=changeme"):raise RuntimeError("synthetic negative failed")
    if classify(open(__file__, "rb").read()) & {"private_key","provider_token","credential_url"}: raise RuntimeError("scanner source self-match")
    print("synthetic_tests=passed")
if __name__=="__main__":
    parser=argparse.ArgumentParser()
    parser.add_argument("mode",choices=["history","current","selftest"])
    try:
        mode=parser.parse_args().mode
        if mode=="selftest":selftest();sys.exit(0)
        sys.exit(audit(mode))
    except Exception:
        print("audit_error=1")
        sys.exit(2)
