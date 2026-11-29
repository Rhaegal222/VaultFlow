#!/usr/bin/env python3
"""Disposable selective rewrite rehearsal. Never modifies the source or a remote."""
import collections
import os
import re
import json
import pathlib
import subprocess
import sys
import tempfile

from git_content_audit import classify

PRIORITY={"private_key","provider_token","iban_candidate","tax_id_candidate"}
def obsolete(path,mode):
    low=path.lower()
    # Exact additional dispositions authorized in OWNER_VALIDATION.md.
    if low in {
        b"valueflow_app/ios/y8278v7fxx.cer",
        b"valueflow_app/ios/appstore_it.kernel.kmsmobile.mobileprovision",
        b"le_mie_finanze/patch_v11/__pycache__/lib.cpython-313.pyc",
        b"vaultflow_frontend/vaultflow_strategy_2025-12-24.json",
    }:
        return True
    if low.startswith(b"valueflow_app/ios/fastlane/screenshots/it/") and low.endswith((b".png", b".jpg", b".jpeg", b".webp")):
        return True
    return (mode==b"160000" and low==b"personal" or low.rsplit(b"/",1)[-1]==b".env" or low.endswith((b".vaultflow",b".p12",b".pfx")) or low.startswith(b"le_mie_finanze/verifica/img/") and low.endswith((b".png",b".jpg",b".jpeg",b".webp",b".pdf")) or low.startswith(b"le_mie_finanze/screenshots/") and low.endswith((b".png",b".jpg",b".jpeg",b".webp")) or low.startswith((b"le_mie_finanze/verifica/txt/",b"le_mie_finanze/verifica/out/")) and low.endswith((b".txt",b".json",b".csv")) or low==b"le_mie_finanze/verifica/buste.json" or low==b"vaultflow_frontend/listamovimenti - tutti.csv")
def policy_selftest():
    approved = (
        b"valueflow_app/ios/Y8278V7FXX.cer",
        b"valueflow_app/ios/AppStore_it.kernel.kmsmobile.mobileprovision",
        b"le_mie_finanze/patch_v11/__pycache__/lib.cpython-313.pyc",
        b"vaultflow_frontend/VaultFlow_Strategy_2025-12-24.json",
        b"valueflow_app/ios/fastlane/screenshots/it/example.png",
    )
    preserved = (
        b"le_mie_finanze/patch_v11/lib.py",
        b"valueflow_app/ios/fastlane/screenshots/it/README.md",
        b"valueflow_app/ios/fastlane/screenshots/en/example.png",
        b"vaultflow_frontend/src/features/strategy/domain/logic.ts",
        b"vaultflow_app/assets/logo/icon.png",
    )
    if not all(obsolete(p,b"100644") for p in approved):
        raise RuntimeError("approved removal policy regression")
    if any(obsolete(p,b"100644") for p in preserved):
        raise RuntimeError("preservation policy regression")
    print("approved_policy_selftest=1")

def history_inventory(root):
    paths=set()
    counts=collections.Counter()
    for commit in git("rev-list","--all",cwd=root).splitlines():
        for row in git("ls-tree","-r","-z",commit.decode(),cwd=root).split(b"\0"):
            if not row:continue
            meta,path=row.split(b"\t",1)
            mode=meta.split()[0]
            if obsolete(path,mode):paths.add(path)
    for path in paths:
        kind="export" if path.lower().endswith(b".vaultflow") else "certificate" if path.lower().endswith((b".p12",b".pfx")) else "env" if path.rsplit(b"/",1)[-1]==b".env" else "gitlink" if path.lower()==b"personal" else "privacy_document_output" if path.lower().endswith((b".txt",b".json",b".csv")) else "privacy_image"
        counts[kind]+=1
    return paths,counts

def git(*args,cwd=None,data=None):
    return subprocess.check_output(["git",*args],cwd=cwd,input=data,stderr=subprocess.DEVNULL)
def scan(root):
    selected=set()
    counts=collections.Counter()
    for oid in dict.fromkeys(git("rev-list","--objects","--all","--no-object-names",cwd=root).splitlines()):
        kind=git("cat-file","-t",oid.decode(),cwd=root).strip()
        if kind not in {b"blob",b"commit",b"tag"}:continue
        size=int(git("cat-file","-s",oid.decode(),cwd=root))
        if size>8*1024*1024:raise RuntimeError("oversized object")
        flags=classify(git("cat-file",kind.decode(),oid.decode(),cwd=root))&PRIORITY
        if flags:
            for flag in flags:counts[flag]+=1
            if kind==b"blob":selected.add(oid)
            else:counts["metadata_review_required"]+=1
    return selected,counts
def commit_tree(root,commit):
    rows=git("ls-tree","-r","-z",commit,cwd=root).split(b"\0")
    return {row.split(b"\t",1)[1]:tuple(row.split(b"\t",1)[0].split()) for row in rows if row}
def image_replacements(root,selected,obsolete_paths):
    from retained_asset_review import group, png_metadata_trial
    aliases=collections.defaultdict(set)
    for commit in git("rev-list","--all",cwd=root).splitlines():
        for p,e in commit_tree(root,commit.decode()).items():
            if e[1]==b"blob" and p not in obsolete_paths and e[2] not in selected:
                aliases[e[2]].add(group(p))
    replacements={}
    counts=collections.Counter()
    for oid,groups in aliases.items():
        if not groups or not groups<={"app","design"}:continue
        raw=git("cat-file","blob",oid.decode(),cwd=root)
        if not raw.startswith((b"\x89PNG\r\n\x1a\n",b"\xff\xd8\xff")):continue
        local=collections.Counter()
        clean=png_metadata_trial(raw,local)
        if clean is None:raise RuntimeError("retained image requires manual review")
        if png_metadata_trial(clean,collections.Counter())!=clean:
            raise RuntimeError("image transformation is not idempotent")
        counts.update(local)
        if clean!=raw:
            replacements[oid]=git("hash-object","-w","--stdin",cwd=root,data=clean).strip()
    print("image_blobs_replaced="+str(len(replacements)))
    print("image_metadata_chunks_removed="+str(counts["trial_chunks_removed"]))
    print("image_metadata_segments_removed="+str(counts["trial_jpeg_segments_removed"]))
    return replacements

def replacement_entry(entry,replacements):
    return (*entry[:2],replacements.get(entry[2],entry[2]))

def exact_rewrite(root,selected,obsolete_paths,temp,replacements):
    # Reconstruct each complete tree from its original snapshot, not from
    # filtered incremental diffs, so merge commits cannot resurrect paths.
    mapping={}
    refs=git("for-each-ref","--format=%(refname) %(objectname)",cwd=root).splitlines()
    commits=git("rev-list","--all","--topo-order","--reverse",cwd=root).splitlines()
    index=str(pathlib.Path(temp)/"rewrite.index")
    env=dict(os.environ,GIT_INDEX_FILE=index,GIT_WORK_TREE=str(pathlib.Path(temp)/"worktree"))
    def idx(*args,data=None):
        return subprocess.check_output(["git",*args],cwd=root,input=data,env=env,stderr=subprocess.DEVNULL)
    signatures=0
    for old in commits:
        prior=commit_tree(root,old.decode())
        removed=[p for p,e in prior.items() if p in obsolete_paths or e[2] in selected]
        idx("read-tree",old.decode())
        if removed:idx("update-index","--force-remove","-z","--stdin",data=b"\0".join(removed)+b"\0")
        changed=[e[0]+b" "+replacements[e[2]]+b"\t"+p+b"\0" for p,e in prior.items() if p not in removed and e[2] in replacements]
        if changed:idx("update-index","-z","--index-info",data=b"".join(changed))
        tree=idx("write-tree").strip()
        raw=git("cat-file","commit",old.decode(),cwd=root)
        header,body=raw.split(b"\n\n",1)
        fields=[]
        for line in header.split(b"\n"):
            if line.startswith(b" "):
                if not fields:raise RuntimeError("invalid commit header")
                fields[-1]+=b"\n"+line
            else:fields.append(line)
        out=[]
        for field in fields:
            key=field.split(b" ",1)[0]
            if key==b"tree":out.append(b"tree "+tree)
            elif key==b"parent":out.append(b"parent "+mapping[field.split(b" ",1)[1]])
            elif key in {b"gpgsig",b"gpgsig-sha256",b"mergetag"}:signatures+=1
            else:out.append(field)
        new=git("hash-object","-t","commit","-w","--stdin",cwd=root,data=b"\n".join(out)+b"\n\n"+body).strip()
        mapping[old]=new
    commands=[]
    for row in refs:
        ref,old=row.split(b" ",1)
        if old not in mapping:raise RuntimeError("noncommit ref requires separate review")
        commands.append(b"update "+ref+b" "+mapping[old]+b" "+old)
    git("update-ref","--stdin",cwd=root,data=b"\n".join(commands)+b"\n")
    print("historical_signature_headers_removed="+str(signatures))
    return mapping

def verify_history(source,root,original_commits,selected,obsolete_paths,mapping,replacements):
    counts=collections.Counter()
    for old in original_commits:
        new=mapping.get(old)
        if not new or not new.strip(b"0"):
            counts["unmapped_commits"]+=1
            continue
        prior=commit_tree(source,old.decode())
        actual=commit_tree(root,new.decode())
        parents=git("show","-s","--format=%P",old.decode(),cwd=source).split()
        newparents=git("show","-s","--format=%P",new.decode(),cwd=root).split()
        if [mapping[p] for p in parents]!=newparents:counts["historical_parent_mismatches"]+=1
        expected={p:replacement_entry(e,replacements) for p,e in prior.items() if p not in obsolete_paths and e[2] not in selected}
        counts["verified_commits"]+=1
        counts["historical_expected_removals"]+=len(prior)-len(expected)
        mismatches={p for p,e in expected.items() if actual.get(p)!=e}|(set(actual)-set(expected))
        counts["historical_unexpected_changes"]+=len(mismatches)
        for p in sorted(mismatches):
            # Do not publish arbitrary paths or content. Identify known metadata,
            # source extension and change kind only, with commit for local review.
            kind="missing" if p not in actual else "added" if p not in expected else "changed"
            label="gitmodules" if p==b".gitmodules" else "gitlink" if any(e and e[0]==b"160000" for e in (expected.get(p),actual.get(p))) else "other"
            print("historical_mismatch="+json.dumps({"commit":old.decode(),"kind":kind,"class":label},separators=(",",":")))
        for p in set(prior)-set(expected):
            if p.lower().endswith((b".php",b".ts",b".tsx",b".js",b".dart",b".py",b".java",b".kt",b".sql",b".vue",b".go",b".rs",b".cs",b".sh")):
                counts["historical_source_removals"]+=1
    for k in ("verified_commits","unmapped_commits","historical_expected_removals","historical_unexpected_changes","historical_source_removals","historical_parent_mismatches"):
        print(k+"="+str(counts[k]))
    if counts["unmapped_commits"] or counts["historical_unexpected_changes"] or counts["historical_source_removals"] or counts["historical_parent_mismatches"]:
        raise RuntimeError("historical preservation gate failed")

def trees(root):
    result={}
    for ref in git("for-each-ref","--format=%(refname)","refs/heads","refs/audit","refs/tags",cwd=root).splitlines():
        rows=git("ls-tree","-r","-z",ref.decode(),cwd=root).split(b"\0")
        result[ref]={row.split(b"\t",1)[1]:tuple(row.split(b"\t",1)[0].split()) for row in rows if row}
    return result
def main():
    policy_selftest()
    source=git("rev-parse","--show-toplevel").strip().decode()
    with tempfile.TemporaryDirectory() as temp:
        root=pathlib.Path(temp)/"mirror.git"
        git("clone","--mirror","--no-hardlinks",source,str(root))
        git("config", "core.bare", "false", cwd=root)
        worktree=pathlib.Path(temp)/"worktree"
        worktree.mkdir()
        git("remote","remove","origin",cwd=root)
        # Promote fetched branch refs locally; preserve PR refs as local audit refs.
        for ref in git("for-each-ref","--format=%(refname)","refs/remotes/origin",cwd=root).splitlines():
            suffix=ref.removeprefix(b"refs/remotes/origin/")
            if suffix==b"HEAD":continue
            git("update-ref","refs/heads/"+suffix.decode(),git("rev-parse",ref.decode(),cwd=root).strip().decode(),cwd=root)
        # Mirror clone remote removal may remove remote-tracking refs; explicitly
        # import all source branch refs by object ID without contacting GitHub.
        for ref in git("for-each-ref","--format=%(refname)","refs/remotes/origin",cwd=source).splitlines():
            suffix=ref.removeprefix(b"refs/remotes/origin/")
            if suffix==b"HEAD":continue
            oid=git("rev-parse",ref.decode(),cwd=source).strip().decode()
            git("update-ref","refs/heads/"+suffix.decode(),oid,cwd=root)
        before=trees(root)
        if b"refs/heads/features/backend-development" not in before:raise RuntimeError("backend ref missing")
        if len([r for r in before if r.startswith(b"refs/heads/")])!=7:raise RuntimeError("unexpected branch scope")
        if len([r for r in before if r.startswith(b"refs/audit/")])<5:raise RuntimeError("PR scope missing")
        selected,counts=scan(root)
        for k,v in sorted(counts.items()):print("before_"+k+"="+str(v))
        # Remove whole candidate blobs only in this rehearsal. This is intentionally
        # conservative and measures potential loss; it is NOT an approved final policy.
        path=pathlib.Path(temp)/"blob-ids"
        path.write_bytes(b"\n".join(sorted(selected))+b"\n")
        obsolete_paths,inventory=history_inventory(root)
        for k,v in sorted(inventory.items()):print("obsolete_history_paths_"+k+"="+str(v))
        original_commits=git("rev-list","--all",cwd=root).splitlines()
        replacements=image_replacements(root,selected,obsolete_paths)
        mapping=exact_rewrite(root,selected,obsolete_paths,temp,replacements)
        verify_history(source,root,original_commits,selected,obsolete_paths,mapping,replacements)
        reachable=set(git("rev-list","--objects","--all","--no-object-names",cwd=root).splitlines())
        if set(replacements)&reachable:raise RuntimeError("original image metadata remains reachable")
        git("reflog","expire","--expire=now","--all",cwd=root)
        git("gc","--prune=now",cwd=root)
        residual_paths,_=history_inventory(root)
        print("obsolete_history_paths_remaining="+str(len(residual_paths)))
        if residual_paths:raise RuntimeError("obsolete paths remain")
        after=trees(root)
        if set(before)!=set(after):raise RuntimeError("ref loss")
        diff=collections.Counter()
        for ref,old in before.items():
            new=after[ref]
            for p,entry in old.items():
                if p not in new:
                    diff["removed_paths"]+=1
                    if entry[2] not in selected and p not in obsolete_paths:diff["unexpected_removed_paths"]+=1
                    if entry[0]==b"160000":diff["gitlinks_removed"]+=1
                    if p.lower().endswith((b".php",b".ts",b".tsx",b".js",b".dart",b".py")):diff["source_paths_removed"]+=1
                    if ref==b"refs/heads/features/backend-development":diff["backend_paths_removed"]+=1
                elif new[p]!=replacement_entry(entry,replacements):diff["modified_paths"]+=1
                elif new[p]!=entry:diff["approved_image_replacements"]+=1
            diff["added_paths"]+=len(set(new)-set(old))
        for k in ("removed_paths","unexpected_removed_paths","source_paths_removed","backend_paths_removed","modified_paths","approved_image_replacements","added_paths","gitlinks_removed"):print(k+"="+str(diff[k]))
        print("refs_preserved="+str(len(after)))
        residual,remaining=scan(root)
        for k in sorted(PRIORITY|{"metadata_review_required"}):print("after_"+k+"="+str(remaining[k]))
        print("residual_candidate_blobs="+str(len(residual)))
        # Run independent scanner against rewritten refs; retain only rule counts.
        binary=os.environ.get("GITLEAKS_BIN")
        if not binary:raise RuntimeError("independent scanner missing")
        report=pathlib.Path(temp)/"redacted.json"
        r=subprocess.run([binary,"git","--log-opts=--all","--redact=100","--report-format=json","--report-path="+str(report),"--no-banner","."],cwd=root,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        if r.returncode not in (0,1):raise RuntimeError("independent scan failed")
        findings=json.loads(report.read_text()) or []
        print("rewritten_gitleaks_findings="+str(len(findings)))
        for k,v in sorted(collections.Counter(f.get("RuleID","") for f in findings).items()):
            if re.fullmatch(r"[a-z0-9-]{1,80}",k):print("rewritten_rule_"+k+"="+str(v))
        report.unlink()
        print("rehearsal_only=1")
        if diff["unexpected_removed_paths"] or diff["modified_paths"] or diff["added_paths"] or diff["source_paths_removed"]:raise RuntimeError("unexpected tree changes")
        if residual or remaining["metadata_review_required"]:raise RuntimeError("residual candidates")
        # No claim of business parity: every removed source path requires review.
# Diagnostics deliberately expose fixed labels only, not commands, paths,
# object IDs, exception messages, subprocess output or extracted content.
def failure_diagnostics(exc):
    if isinstance(exc,subprocess.CalledProcessError):
        cmd=exc.cmd
        allowed={"read-tree","update-index","write-tree","hash-object",
                 "cat-file","ls-tree","rev-list","show","for-each-ref",
                 "update-ref","clone","remote","rev-parse","reflog","gc"}
        operation=cmd[1] if isinstance(cmd,(list,tuple)) and len(cmd)>1 and cmd[0]=="git" and isinstance(cmd[1],str) and cmd[1] in allowed else "other"
        return ("failure_category=subprocess","failure_operation="+operation,
                "failure_return_code="+str(exc.returncode))
    category=next((label for cls,label in (
        (KeyError,"key_error"),(ValueError,"value_error"),
        (OSError,"os_error"),(RuntimeError,"runtime_error"))
        if isinstance(exc,cls)),"other")
    return ("failure_category="+category,)

if __name__=="__main__":
    try:main()
    except Exception as exc:
        print("selective_rehearsal_error=1")
        for diagnostic in failure_diagnostics(exc):print(diagnostic)
        sys.exit(2)
