"""One isolated scan child. No App credentials; fixed metadata verification RPC."""
import os
from pathlib import Path
import sys
import tempfile
import time
from auth import require, SAFE_ENV
from events import oid
from v2.core import canonical, strict_json, remaining, bounded, call, CLOCK, exact, sha, MAX_AGE
from v2.remote import live,event_schema,bounded_git
from v2.manifest import load
import gitops
import scanner

def execute(job,release,deadline,objects="/objects"):
    event=event_schema(job["event"])
    main=release["main"]
    require(0<=CLOCK.now()-job["received"]<=MAX_AGE,"stale_job")
    live(event,main)
    # Private per-job store lives in the scanner container alone. No writable
    # volume shared with ingress/intake/publisher, no candidate checkout.
    with tempfile.TemporaryDirectory(dir=objects,prefix="scan-") as directory:
        root=Path(directory)
        old_git=gitops.git
        old_path=list(sys.path)
        gate=policy=None
        old_gate_git=old_visibility=None
        gitops.git=bounded_git(deadline,root)
        try:
            plan=gitops.prepare(root,event,main)
            for path in root.rglob("*"):
                require(not path.is_symlink(),"object_symlink")
            for path in sorted(root.rglob("*"),key=lambda x:len(x.parts),reverse=True):
                path.chmod(0o500 if path.is_dir() else 0o400)
            root.chmod(0o500)
            # P0 sources are exact pins; only their trusted IO callbacks change.
            sys.path.insert(0,str(scanner.POLICY))
            import prevent_private_paths as gate
            import private_submodule_policy as policy
            def git(*args):
                code,out=bounded(gitops.GIT+list(args),cwd=root,
                    timeout=min(120,remaining(deadline)),limit=16*1024*1024,group=False)
                require(code==0,"scan_git_denied")
                return out
            def visibility():
                try:
                    value=call("metadata","verify",{"delivery":job["id"]},
                               timeout=min(60,remaining(deadline)))
                    return value=={"private":True}
                except Exception:
                    return False
            old_gate_git=gate.git;old_visibility=policy.repository_is_private
            gate.git=git
            policy.repository_is_private=visibility
            ranges=[]
            for spec in plan["ranges"]:
                remaining(deadline)
                counts,coverage=gate.inspect_range(spec["base"],spec["head"])
                require(not counts,"privacy_flags")
                require(coverage["intermediate_history_checked"]==1 and
                        coverage["introduced_commits_checked"]==spec["commits"] and
                        spec["min_admitted"]<=coverage["admitted_private_gitlink_versions"]<=4,
                        "scan_coverage")
                ranges.append(dict(spec,**{k:int(coverage[k]) for k in (
                    "intermediate_history_checked","introduced_commits_checked",
                    "admitted_private_gitlink_versions","changed_blobs_checked","changed_entries_checked")},
                    new_risky_paths=0,new_risky_content_flags=0))
            live(event,main,tree=plan["tree"])
            return {"tree":plan["tree"],"ranges":ranges}
        finally:
            gitops.git=old_git
            sys.path[:]=old_path
            if old_gate_git is not None:gate.git=old_gate_git
            if old_visibility is not None:policy.repository_is_private=old_visibility
            # Cleanup owned synthetic public object store, even on denial.
            root.chmod(0o700)
            for p in root.rglob("*"):
                if not p.is_symlink():
                    p.chmod(0o700 if p.is_dir() else 0o600)

if __name__=="__main__":
    try:
        value=strict_json(sys.stdin.buffer.read(32769))
        exact(value,{"job","deadline"})
        release=load()
        result=execute(value["job"],release,value["deadline"])
        sys.stdout.buffer.write(canonical(result))
    except BaseException:
        sys.exit(2)
