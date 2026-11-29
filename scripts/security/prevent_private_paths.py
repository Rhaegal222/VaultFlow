#!/usr/bin/env python3
"""Read-only prevention gate for newly introduced paths, without logging filenames."""
import collections
import subprocess
import sys
def git(*args):
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL)
def reason(p,mode=b""):
    p=p.lower()
    name=p.rsplit(b"/",1)[-1]
    if mode==b"160000" and p==b"personal":return "personal_gitlink"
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
        print("prevention_selftest=passed")
        return
    if len(sys.argv)!=3:raise ValueError("base and head required")
    old,new=map(tree,sys.argv[1:])
    counts=collections.Counter()
    for p,e in new.items():
        if old.get(p)==e:continue
        r=reason(p,e[0])
        if r:counts[r]+=1
    for k,v in sorted(counts.items()):print("blocked_"+k+"="+str(v))
    print("new_risky_paths="+str(sum(counts.values())))
    if counts:sys.exit(1)
if __name__=="__main__":
    try:main()
    except Exception:
        print("prevention_error=1")
        sys.exit(2)
