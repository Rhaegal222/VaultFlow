#!/usr/bin/env python3
"""Read-only binary inventory and isolated clean-root rehearsal. No remote writes."""
import collections
import os
import pathlib
import subprocess
import tempfile
import sys

def run(args, cwd=None, data=None):
    return subprocess.check_output(args,cwd=cwd,input=data,stderr=subprocess.DEVNULL)

def binary_review():
    counts=collections.Counter()
    ids=run(["git","rev-list","--objects","--all","--no-object-names"]).splitlines()
    with tempfile.TemporaryDirectory() as d:
        path=pathlib.Path(d)/"object"
        for oid in dict.fromkeys(ids):
            if run(["git","cat-file","-t",oid.decode()]).strip()!=b"blob":continue
            data=run(["git","cat-file","blob",oid.decode()])
            if b"\0" not in data:continue
            path.write_bytes(data)
            mime=run(["file","--brief","--mime-type",str(path)]).strip().decode()
            category={"image/png":"png","image/jpeg":"jpeg","image/gif":"gif","image/webp":"webp","image/x-icon":"icon","image/vnd.microsoft.icon":"icon","application/pdf":"pdf","application/zip":"zip","application/x-sqlite3":"sqlite","application/octet-stream":"unknown","application/x-executable":"executable","application/x-pie-executable":"executable","font/woff":"font","font/woff2":"font","font/ttf":"font","font/otf":"font"}.get(mime,"other")
            counts[category]+=1
            if category in {"png","jpeg","gif","webp","icon"}:
                counts["image_content_review_required"]+=1
            else:
                counts["nonimage_content_review_required"]+=1
    for k,v in sorted(counts.items()):print("binary_"+k+"="+str(v))

def rehearsal():
    source=run(["git","rev-parse","--show-toplevel"]).strip().decode()
    target=run(["git","rev-parse","refs/remotes/origin/features/backend-development^{tree}"]).strip()
    scanner=str(pathlib.Path(__file__).with_name("git_content_audit.py").resolve())
    with tempfile.TemporaryDirectory() as d:
        # Local-only clone; no remote transport and no submodule initialization.
        run(["git","clone","--no-hardlinks","--no-checkout","--single-branch","--branch","features/security-remediation",source,d])
        # Copy the backend tree from the original local object store, then remove all refs.
        run(["git","fetch","--no-tags",source,"refs/remotes/origin/features/backend-development:refs/heads/rehearsal-source"],d)
        if run(["git","rev-parse","refs/heads/rehearsal-source^{tree}"],d).strip()!=target:raise RuntimeError("tree mismatch")
        env=dict(os.environ,GIT_AUTHOR_NAME="VaultFlow rehearsal",GIT_AUTHOR_EMAIL="rehearsal@example.invalid",GIT_COMMITTER_NAME="VaultFlow rehearsal",GIT_COMMITTER_EMAIL="rehearsal@example.invalid")
        root=subprocess.check_output(["git","commit-tree",target.decode()],cwd=d,input=b"Clean-root rehearsal\n",env=env,stderr=subprocess.DEVNULL).strip()
        run(["git","symbolic-ref","HEAD","refs/heads/rehearsal"],d)
        run(["git","update-ref","refs/heads/rehearsal",root.decode()],d)
        for ref in run(["git","for-each-ref","--format=%(refname)"],d).splitlines():
            if ref!=b"refs/heads/rehearsal":run(["git","update-ref","-d",ref.decode()],d)
        run(["git","remote","remove","origin"],d)
        run(["git","reflog","expire","--expire=now","--all"],d)
        run(["git","gc","--prune=now"],d)
        if run(["git","rev-list","--all","--count"],d).strip()!=b"1":raise RuntimeError("history retained")
        if run(["git","rev-parse","HEAD^{tree}"],d).strip()!=target:raise RuntimeError("tree changed")
        print("rehearsal_commits=1")
        print("backend_tree_identical=1")
        result=subprocess.run([sys.executable,scanner,"history"],cwd=d,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL)
        if result.returncode:raise RuntimeError("rehearsal audit failed")
        for line in result.stdout.decode().splitlines():
            if "=" in line and line.split("=")[0] in {"private_key","provider_token","credential_url","iban_candidate","tax_id_candidate","credential_assignment_candidate","binary_review_required","blobs_scanned"}:print("rehearsal_"+line)
        print("rehearsal_scope=local_clean_root_only")
if __name__=="__main__":
    try:
        if sys.argv[1]=="binary":binary_review()
        elif sys.argv[1]=="rehearsal":rehearsal()
        else:raise RuntimeError("invalid mode")
    except Exception:
        print("verification_error=1")
        sys.exit(2)
