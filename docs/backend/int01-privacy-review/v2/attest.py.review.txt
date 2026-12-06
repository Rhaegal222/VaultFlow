"""Canonical scanner attestations, publisher dependency and freshness contracts."""
from pathlib import Path
import os
import shutil
import sys
import time
from auth import require, SAFE_ENV, PUBLIC_ID
from events import oid
from v2.core import canonical, sha, exact, hex64, identifier, CLOCK, MAX_AGE, TTL, bounded, sign, verify_signature, remaining
from v2.remote import event_schema

PIN_KEYS=("generation","package","policy","main","image","config","scanner_key",
          "base_image","apt_inventory","sbom","vulnerability_report")
RANGE_KEYS={"base","head","commits","min_admitted","intermediate_history_checked",
            "introduced_commits_checked","admitted_private_gitlink_versions","changed_blobs_checked",
            "changed_entries_checked","new_risky_paths","new_risky_content_flags"}

def job_schema(job,now):
    exact(job,{"id","digest","received","event","source"})
    identifier(job["id"]);hex64(job["digest"]);event_schema(job["event"])
    require(job["source"] in {"webhook","operator_dry"},"job_source")
    require(type(job["received"]) is int and 0<=now-job["received"]<=MAX_AGE,"job_age")
    return job

def create(job,result,release,now):
    return {"schema":2,"repository_id":PUBLIC_ID,"job":job,
            "pins":{key:release[key] for key in PIN_KEYS},"tree":result["tree"],
            "ranges":result["ranges"],"issued":now,"expires":now+TTL}

def validate_body(body,release,now):
    exact(body,{"schema","repository_id","job","pins","tree","ranges","issued","expires"})
    require(body["schema"]==2 and body["repository_id"]==PUBLIC_ID,"attestation_repo")
    job=body["job"]
    exact(job,{"id","digest","received","event","source"})
    identifier(job["id"]);hex64(job["digest"]);event=event_schema(job["event"])
    require(job["source"] in {"webhook","operator_dry"},"job_source")
    require(all(type(body[k]) is int for k in ("issued","expires")) and type(job["received"]) is int
            and job["received"]<=body["issued"]<=now<body["expires"]
            and body["issued"]-job["received"]<=MAX_AGE
            and body["expires"]-body["issued"]==TTL,"attestation_expired_or_future")
    require(body["pins"]=={key:release[key] for key in PIN_KEYS},"attestation_generation")
    oid(body["tree"])
    head=event["head"] if event["kind"]=="push" else event["merge"]
    expected=[(release["main"],head)]
    base=event["base"] if event["kind"]=="pr" else (
        release["main"] if event["before"]=="0"*40 else event["before"])
    if (base,head) not in expected:expected.append((base,head))
    ranges=body["ranges"]
    require(type(ranges) is list and len(ranges)==len(expected),"attestation_ranges")
    for item,(a,b) in zip(ranges,expected):
        exact(item,RANGE_KEYS)
        require(item["base"]==a and item["head"]==b,"range_identity")
        numbers=[item[k] for k in RANGE_KEYS-{"base","head"}]
        require(all(type(n) is int and 0<=n<=100000000 for n in numbers)
                and item["commits"]<=100000 and item["introduced_commits_checked"]==item["commits"]
                and item["intermediate_history_checked"]==1 and 0<=item["min_admitted"]<=item["admitted_private_gitlink_versions"]<=4
                and item["new_risky_paths"]==0 and item["new_risky_content_flags"]==0,"range_coverage")
    return body

def validated(envelope,release,now,key="/release/scanner.pub"):
    exact(envelope,{"body","signature"})
    body=validate_body(envelope["body"],release,now)
    verify_signature(body,envelope["signature"],key)
    return body

def cleanup_objects(root=Path("/objects")):
    require(root.is_dir() and not root.is_symlink() and root.stat().st_uid==os.geteuid(),"objects_directory")
    for path in root.iterdir():
        if path.name==".scanner.lock":
            require(path.is_file() and not path.is_symlink(),"scanner_lock")
            continue
        require(path.name.startswith("scan-") and path.is_dir() and not path.is_symlink()
                and path.stat().st_uid==os.geteuid(),"unexpected_objects")
        path.chmod(0o700)
        for p in path.rglob("*"):
            if not p.is_symlink():
                require(p.stat().st_uid==os.geteuid(),"objects_owner")
                p.chmod(0o700 if p.is_dir() else 0o600)
        shutil.rmtree(path)

def scan(job,release,deadline):
    now=CLOCK.now()
    job_schema(job,now)
    timeout=min(remaining(deadline),MAX_AGE-(now-job["received"]))
    require(timeout>0,"scan_deadline")
    from v2.core import strict_json
    env=dict(SAFE_ENV,VERIFIER_IMAGE=release["image"],PUBLISH_CHECKS="1" if release["publish"] else "0")
    code,out=bounded([sys.executable,"-B","-m","v2.scanjob"],data=canonical({
        "job":job,"deadline":time.monotonic()+timeout}),cwd=str(Path(__file__).resolve().parents[1]),
        env=env,timeout=timeout,limit=32768)
    require(code==0,"scan_denied")
    result=exact(strict_json(out),{"tree","ranges"})
    body=create(job,result,release,CLOCK.now())
    validate_body(body,release,CLOCK.now())
    return {"body":body,"signature":sign(body,"/run/secrets/scanner_key")}
