#!/usr/bin/env python3
"""Inventory binary retention candidates across every visible historical tree.
No source contents, arbitrary filenames, or extracted text are emitted.
"""
import collections
import pathlib
import subprocess
import tempfile
import sys
from selective_rehearsal import obsolete
from git_content_audit import classify

def git(*args):
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL)
def main():
    paths=collections.defaultdict(set)
    for commit in git("rev-list","--all").splitlines():
        for row in git("ls-tree","-r","-z",commit.decode()).split(b"\0"):
            if not row:continue
            meta,p=row.split(b"\t",1)
            mode,kind,oid=meta.split()
            if kind==b"blob":paths[oid].add((p,mode))
    counts=collections.Counter()
    with tempfile.TemporaryDirectory() as d:
        tmp=pathlib.Path(d)/"blob"
        for oid,locations in paths.items():
            size=int(git("cat-file","-s",oid.decode()))
            if size>8*1024*1024:
                counts["oversize_review"]+=1
                continue
            data=git("cat-file","blob",oid.decode())
            if b"\0" not in data:continue
            tmp.write_bytes(data)
            mime=subprocess.check_output(["file","--brief","--mime-type",str(tmp)],stderr=subprocess.DEVNULL).strip()
            flags=classify(data)
            remove=bool(flags&{"private_key","provider_token","iban_candidate","tax_id_candidate"}) or all(obsolete(p,m) for p,m in locations)
            scope="excluded_by_candidate_policy" if remove else "retained_review"
            counts[scope]+=1
            if mime.startswith(b"image/"):kind="image"
            elif mime.startswith(b"font/") or mime in {b"application/font-woff",b"application/vnd.ms-fontobject"}:kind="font"
            elif mime==b"application/pdf":kind="pdf"
            elif mime in {b"application/zip",b"application/x-7z-compressed",b"application/gzip"}:kind="archive"
            else:kind="other"
            counts[scope+"_"+kind]+=1
            if not remove:
                # Object IDs permit authorized local examination without exposing names.
                print("retained_binary="+oid.decode()+" type="+kind+" bytes="+str(size))
    for k,v in sorted(counts.items()):print("binary_scope_"+k+"="+str(v))
    print("binary_scope_semantic_certification=0")
if __name__=="__main__":
    try:main()
    except Exception:
        print("binary_scope_error=1")
        sys.exit(2)
