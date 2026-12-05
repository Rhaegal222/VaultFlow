#!/usr/bin/env python3
"""Read-only prevention gate for introduced paths and blobs, including intermediate commits."""
import collections
import os
import subprocess
import sys
from git_content_audit import classify, triage
from private_submodule_policy import PrivateSubmodulePolicy, TOKEN_ENV
def git(*args):
    # The metadata credential belongs only to the trusted HTTPS verifier.
    env=os.environ.copy()
    env.pop(TOKEN_ENV,None)
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL,env=env)
def reason(p,mode=b""):
    p=p.lower()
    name=p.rsplit(b"/",1)[-1]
    if mode==b"160000" and p==b"personal":return "personal_gitlink"
    if p==b"personal" or p.startswith(b"personal/"):return "personal_data_path"
    if name==b".env" or (name.startswith(b".env.") and name not in {b".env.example",b".env.testing.example"}):return "environment"
    if p.endswith((b".p12",b".pfx",b".vaultflow")):return "obsolete_private_format"
    if p.startswith((b"le_mie_finanze/verifica/img/",b"le_mie_finanze/verifica/txt/",b"le_mie_finanze/verifica/out/",b"le_mie_finanze/screenshots/")) and p.endswith((b".png",b".jpg",b".jpeg",b".webp",b".pdf",b".txt",b".json",b".csv")):return "legacy_generated_data"
    if p in {b"le_mie_finanze/verifica/buste.json",b"vaultflow_frontend/listamovimenti - tutti.csv"}:return "legacy_financial_data"
    if p in {b"valueflow_app/ios/y8278v7fxx.cer", b"valueflow_app/ios/appstore_it.kernel.kmsmobile.mobileprovision", b"vaultflow_frontend/vaultflow_strategy_2025-12-24.json"}:return "owner_approved_private_path"
    if p.startswith(b"valueflow_app/ios/fastlane/screenshots/it/") and p.endswith((b".png",b".jpg",b".jpeg",b".webp")):return "legacy_store_screenshot"
    if b"__pycache__" in p.split(b"/") or p.endswith((b".pyc",b".pyo")):return "python_cache"
    return None
def tree(ref):
    out={}
    for row in git("ls-tree","-r","-z",ref).split(b"\0"):
        if row:
            meta,p=row.split(b"\t",1)
            out[p]=tuple(meta.split())
    return out
def content_reasons(data):
    flags=classify(data)
    structural=triage(data,flags)
    return (structural & {"key_pem_body_candidate","token_unresolved_review",
                          "iban_checksum_valid_review","tax_id_checksum_valid_review"}
            ) | (flags & {"credential_url"})

def changed_entries(old,new):
    for p,e in new.items():
        if old.get(p)!=e:yield p,e

def inspect_range(base,head):
    counts=collections.Counter()
    coverage=collections.Counter()
    checked=set()
    seen_entries=set()
    seen_links=set()
    admitted_links=set()
    rejected_origins=set()
    checked_occurrences=set()
    policy=PrivateSubmodulePolicy(tree)
    def inspect_provenance(commit, old, new):
        # Only actual commit/first-parent edges establish an introduction.
        # An endpoint diff alone is not occurrence provenance. A merge with
        # the link only in a later parent is an introduction on first-parent
        # history, not unchanged inheritance.
        modules=new.get(b".gitmodules")
        for p,e in new.items():
            if e[0]!=b"160000" or not policy.matches_approved_context(p,e,modules):continue
            if (old.get(p),old.get(b".gitmodules"))==(e,modules):continue
            occurrence=(commit,p)
            if occurrence in checked_occurrences:continue
            checked_occurrences.add(occurrence)
            if not policy.approved_origin(commit,p,e,modules):
                counts["private_gitlink_unapproved_introduction"]+=1
                rejected_origins.add((p,e))
    def inspect(old,new):
        # Check binding context even when a pointer did not change: a
        # .gitmodules-only retarget must not bypass the historical check.
        modules=new.get(b".gitmodules")
        for p,e in new.items():
            if e[0]!=b"160000":continue
            context=(p,e,modules)
            if context in seen_links:continue
            seen_links.add(context)
            if policy.admitted(p,e,modules):
                admitted_links.add((p,e))
            else:
                counts["personal_gitlink" if p.lower()==b"personal" else "unapproved_gitlink"]+=1
        for p,e in changed_entries(old,new):
            if (p,e) not in seen_entries:
                seen_entries.add((p,e))
                r=reason(p,e[0])
                if r and r!="personal_gitlink":counts[r]+=1
            if e[1]!=b"blob" or e[2] in checked:continue
            checked.add(e[2])
            size=int(git("cat-file","-s",e[2].decode()))
            if size>8*1024*1024:
                counts["content_oversize_review"]+=1
                continue
            for flag in content_reasons(git("cat-file","blob",e[2].decode())):
                counts["content_"+flag]+=1
    # Always inspect the endpoint difference. When base is a commit, also
    # inspect each newly reachable commit relative to its first parent.
    # This catches a sensitive file added and removed before the final head.
    kind=git("cat-file","-t",base).strip()
    if kind not in {b"commit",b"tree"}:raise ValueError("invalid base")
    if git("cat-file","-t",head).strip()!=b"commit":raise ValueError("invalid head")
    head_tree=tree(head)
    inspect(tree(base),head_tree)
    head_checked=False
    if kind==b"commit":
        for oid in git("rev-list","--reverse","--topo-order",head,"^"+base,"--").splitlines():
            commit=oid.decode()
            parents=git("show","-s","--format=%P",commit).split()
            old=tree(parents[0].decode()) if parents else {}
            new=tree(commit)
            inspect(old,new)
            inspect_provenance(commit,old,new)
            if commit==head:head_checked=True
            coverage["introduced_commits_checked"]+=1
        coverage["intermediate_history_checked"]=1
    else:
        # Manual dispatch/initial branch event can use an empty tree. This
        # validates the snapshot, not all prior history.
        coverage["intermediate_history_checked"]=0
    # Manual snapshots and zero/rewind ranges still check the actual head
    # edge, without mistaking a snapshot for full historical qualification.
    if not head_checked and any(e[0]==b"160000" for e in head_tree.values()):
        parents=git("show","-s","--format=%P",head).split()
        inspect_provenance(head,tree(parents[0].decode()) if parents else {},head_tree)
    if admitted_links and not policy.revalidate():
        counts["private_gitlink_visibility_unconfirmed"]+=len(admitted_links)
        admitted_links.clear()
    # A positive API response cannot cure an unauthorized occurrence.
    admitted_links.difference_update(rejected_origins)
    coverage["admitted_private_gitlink_versions"]=len(admitted_links)
    coverage["changed_blobs_checked"]=len(checked)
    coverage["changed_entries_checked"]=len(seen_entries)
    return counts,coverage

def main():
    if len(sys.argv)==2 and sys.argv[1]=="selftest":
        assert reason(b"foo/.env")=="environment"
        assert reason(b"foo/.env.example") is None
        assert reason(b"personal",b"160000")=="personal_gitlink"
        assert reason(b"test.p12")=="obsolete_private_format"
        assert reason(b"le_mie_finanze/verifica/out/example.json")=="legacy_generated_data"
        assert reason(b"le_mie_finanze/verifica/analyze.py") is None
        assert reason(b"app/assets/logo.png") is None
        assert reason(b"valueflow_app/ios/Y8278V7FXX.cer")=="owner_approved_private_path"
        assert reason(b"valueflow_app/ios/AppStore_it.kernel.kmsmobile.mobileprovision")=="owner_approved_private_path"
        assert reason(b"vaultflow_frontend/VaultFlow_Strategy_2025-12-24.json")=="owner_approved_private_path"
        assert reason(b"valueflow_app/ios/fastlane/screenshots/it/test.png")=="legacy_store_screenshot"
        assert reason(b"valueflow_app/ios/fastlane/screenshots/it/README.md") is None
        assert reason(b"lib/__pycache__/example.pyc")=="python_cache"
        assert reason(b"lib/example.py") is None
        assert "credential_url" in content_reasons(b"postgresql"+b"://demo:"+b"fictional@localhost")
        assert not content_reasons(b"API_TOKEN="+b"\x24{TOKEN}")
        assert not content_reasons(b"Ordinary source or documentation")
        print("prevention_selftest=passed")
        return
    if len(sys.argv)!=3:raise ValueError("base and head required")
    counts,coverage=inspect_range(*sys.argv[1:])
    for k,v in sorted(coverage.items()):print(k+"="+str(v))
    for k,v in sorted(counts.items()):print("blocked_"+k+"="+str(v))
    print("new_risky_paths="+str(sum(v for k,v in counts.items() if not k.startswith("content_"))))
    print("new_risky_content_flags="+str(sum(v for k,v in counts.items() if k.startswith("content_"))))
    if counts:sys.exit(1)
if __name__=="__main__":
    try:main()
    except Exception:
        print("prevention_error=1")
        sys.exit(2)
