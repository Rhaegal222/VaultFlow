"""Anonymous fetch of public Git objects, never checkout candidate files."""
from pathlib import Path
import subprocess
from auth import PUBLIC, SAFE_ENV, require, Denied
from events import oid, ZERO

REMOTE="https://github.com/"+PUBLIC+".git"
GIT=["git","--no-replace-objects","-c","protocol.allow=never",
     "-c","protocol.https.allow=always","-c","http.followRedirects=false",
     "-c","credential.helper=","-c","fetch.recurseSubmodules=false",
     "-c","core.hooksPath=/dev/null","-c","transfer.fsckObjects=true",
     "-c","fetch.fsckObjects=true"]

def git(*args,cwd=None,timeout=120):
    try:
        return subprocess.run(GIT+list(args),cwd=cwd,env=SAFE_ENV,check=True,
             stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,timeout=timeout).stdout.decode().strip()
    except Exception:
        raise Denied("public_git_failed") from None

def remote_ref(ref):
    line=git("ls-remote","--refs","--exit-code",REMOTE,ref,timeout=30)
    fields=line.split()
    require(len(fields)==2 and fields[1]==ref,"remote_ref_mismatch")
    return oid(fields[0])

def current(event, baseline, token=None):
    from auth import api
    require(remote_ref("refs/heads/main")==baseline,"baseline_drift")
    if event["kind"]=="push":
        require(remote_ref(event["ref"])==event["head"],"push_ref_drift")
    else:
        pr=api("GET","/repos/"+PUBLIC+"/pulls/"+str(event["number"]),token)
        require(pr.get("state")=="open" and pr.get("number")==event["number"]
                and pr.get("merge_commit_sha")==event["merge"]
                and pr["base"]["sha"]==event["base"] and pr["head"]["sha"]==event["head"]
                and "refs/heads/"+pr["base"]["ref"]==event["base_ref"]
                and "refs/heads/"+pr["head"]["ref"]==event["head_ref"],"pr_tuple_drift")
        from auth import PUBLIC_ID
        require(all(pr[s]["repo"]["id"]==PUBLIC_ID for s in ("base","head")),"pr_repository")
        require(remote_ref(event["base_ref"])==event["base"] and
                remote_ref(event["head_ref"])==event["head"] and
                remote_ref("refs/pull/"+str(event["number"])+"/merge")==event["merge"],
                "pr_refs_drift")

def prepare(store,event,baseline):
    # All arguments were normalized by broker; no user-controlled remote URL.
    head=event["head"] if event["kind"]=="push" else event["merge"]
    refs={head,baseline,event["head"]}
    if event["kind"]=="pr":
        refs.add(event["base"])
    elif event["before"]!=ZERO:
        refs.add(event["before"])
    for value in refs:
        oid(value)
    git("init","--bare","--template=",".",cwd=store)
    git("fetch","--no-tags","--no-recurse-submodules","--no-write-fetch-head",
        REMOTE,*sorted(refs),cwd=store,timeout=300)
    require(git("rev-parse","--is-shallow-repository",cwd=store)=="false","shallow")
    require(not (Path(store)/"objects/info/alternates").exists() and
            not (Path(store)/"info/grafts").exists() and
            not git("for-each-ref","refs/replace",cwd=store),"object_override")
    for value in refs:
        require(git("cat-file","-t",value,cwd=store)=="commit","not_commit")
    # Refuse non-descendant of the pinned default rather than widening silently.
    full=git("merge-base","--all",baseline,head,cwd=store)
    require(full==baseline,"default_not_ancestor")
    if event["kind"]=="pr":
        require(git("show","-s","--format=%P",head,cwd=store)==
                event["base"]+" "+event["head"],"ordered_parents")
        base=event["base"]
    elif event["before"]==ZERO:
        base=full
    else:
        base=event["before"]
        require(git("merge-base","--all",base,head,cwd=store)==base,"non_fast_forward")
    pairs=list(dict.fromkeys([(full,head),(base,head)]))
    # Independent numeric coverage and minimum approved occurrences in the range.
    # These are public origin commit IDs, never private target IDs.
    from policy.private_submodule_policy import APPROVED_ORIGINS
    ranges=[]
    for a,b in pairs:
        commits=set(git("rev-list",b,"^"+a,cwd=store).splitlines())
        require(len(commits)<=100000 and all(oid(c) for c in commits),"range_bound")
        ranges.append({"base":a,"head":b,"commits":len(commits),
                       "min_admitted":len(commits.intersection(APPROVED_ORIGINS))})
    return {"head":head,"tree":oid(git("rev-parse",head+"^{tree}",cwd=store)),"ranges":ranges}
