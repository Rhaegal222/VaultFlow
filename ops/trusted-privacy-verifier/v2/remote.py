"""Public objects only, exact live repository and candidate tuple."""
import json
import urllib.parse
import urllib.request
import time
from pathlib import Path
from auth import PUBLIC, PUBLIC_ID, require, Denied, NoRedirect, api
from events import oid, ref, ZERO, normalized
from v2.core import bounded, strict_json, exact, remaining, CLOCK
import gitops

def event_schema(event):
    kind=event.get("kind")
    if kind=="push":
        exact(event,{"kind","ref","before","head"})
        ref(event["ref"]);oid(event["before"],True);oid(event["head"])
    elif kind=="pr":
        exact(event,{"kind","number","base","head","merge","base_ref","head_ref"})
        require(type(event["number"]) is int and 0<event["number"]<=2147483647,"pr_number")
        for key in ("base","head","merge"):oid(event[key])
        for key in ("base_ref","head_ref"):ref(event[key])
    else:
        raise Denied("event_type")
    return event

def public_get(path):
    require(path.startswith("/repos/"+PUBLIC+"/") or path=="/repos/"+PUBLIC,"public_endpoint")
    try:
        req=urllib.request.Request("https://api.github.com"+path,
              headers={"Accept":"application/vnd.github+json","User-Agent":"VaultFlow-Trusted-Verifier",
                       "X-GitHub-Api-Version":"2022-11-28"})
        opener=urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect())
        with opener.open(req,timeout=10) as response:
            require(response.status==200 and response.geturl()==req.full_url,"public_response")
            raw=response.read(1048577)
        require(len(raw)<=1048576,"public_response_size")
        return strict_json(raw)
    except Exception:
        raise Denied("public_api_unavailable") from None

def ref_sha(name):
    if name.startswith("refs/heads/"):
        ref(name)
    else:
        require(__import__("re").fullmatch(r"refs/pull/[1-9][0-9]*/merge",name),"ref")
    path="/repos/"+PUBLIC+"/git/ref/"+urllib.parse.quote(name[5:],safe="/")
    obj=public_get(path)
    require(obj.get("ref")==name and obj["object"]["type"]=="commit","live_ref")
    return oid(obj["object"]["sha"])

def live(event,main,token=None,tree=None):
    event_schema(event)
    repo=public_get("/repos/"+PUBLIC)
    require(repo.get("id")==PUBLIC_ID and repo.get("full_name")==PUBLIC and repo.get("private") is False
            and repo.get("visibility")=="public" and repo.get("default_branch")=="main","live_repository")
    require(ref_sha("refs/heads/main")==main,"main_drift")
    if event["kind"]=="push":
        require(ref_sha(event["ref"])==event["head"],"push_drift")
        head=event["head"]
    else:
        path="/repos/"+PUBLIC+"/pulls/"+str(event["number"])
        pr=api("GET",path,token) if token else public_get(path)
        require(pr.get("state")=="open" and pr.get("number")==event["number"]
                and pr.get("merge_commit_sha")==event["merge"],"pr_drift")
        for side in ("base","head"):
            require(pr[side]["repo"]["id"]==PUBLIC_ID and pr[side]["repo"]["full_name"]==PUBLIC
                    and pr[side]["sha"]==event[side]
                    and "refs/heads/"+pr[side]["ref"]==event[side+"_ref"],"pr_identity")
            require(ref_sha(event[side+"_ref"])==event[side],"pr_ref_drift")
        # GitHub's Git refs API does not guarantee synthetic pull refs; verify
        # exact ordered parents by public commit metadata, never fall back to source.
        head=event["merge"]
    if tree is not None or event["kind"]=="pr":
        commit=public_get("/repos/"+PUBLIC+"/git/commits/"+head)
        require(commit.get("sha")==head,"commit_identity")
        if tree is not None:
            require(commit["tree"]["sha"]==tree,"tree_drift")
        if event["kind"]=="pr":
            require([p["sha"] for p in commit["parents"]]==[event["base"],event["head"]],"ordered_parents")
    return head

def bounded_git(deadline,store=None):
    """Fixed public remote and clean Git environment; commands only from trusted code."""
    def run(*args,cwd=None,timeout=120):
        code,out=bounded(gitops.GIT+list(args),cwd=cwd or store,
            timeout=min(timeout,remaining(deadline)),limit=16*1024*1024,group=False)
        require(code==0,"git_denied")
        return out.decode().strip()
    return run
