"""Trusted orchestrator; no candidate execution. Publication disabled by default."""
import datetime as dt
import fcntl
import json
import os
from pathlib import Path
import shutil
import socket
import tempfile
import time
from auth import apps, api, PUBLIC, require, Denied
from events import db, claim, finish, oid
from gitops import current, prepare
from scanner import package

DB=os.environ.get("STATE_DB","/state/verifier.sqlite3")
TTL=1800

def utc():
    return dt.datetime.now(dt.timezone.utc).isoformat()

def publish_enabled():
    return os.environ.get("PUBLISH_CHECKS","0")=="1"

def send_scan(name,plan,token,digest):
    payload=json.dumps({"store":name,"ranges":plan["ranges"],"token":token,"package":digest},
                       separators=(",",":")).encode()+b"\n"
    try:
        with socket.socket(socket.AF_UNIX) as s:
            s.settimeout(1470)
            s.connect("/channel/scan.sock")
            s.sendall(payload)
            with s.makefile("rb") as f:
                raw=f.readline(32769)
        require(len(raw)<=32768 and raw.endswith(b"\n"),"scanner_response")
        result=json.loads(raw)
        require(result.get("ok") is True and len(result.get("ranges",[]))==len(plan["ranges"]),
                "scanner_denied")
        for spec,values in zip(plan["ranges"],result["ranges"]):
            require(set(values)==__import__("scanner").FIELDS and all(type(v) is int and v>=0 for v in values.values())
                    and values["intermediate_history_checked"]==1 and values["introduced_commits_checked"]==spec["commits"]
                    and spec["min_admitted"]<=values["admitted_private_gitlink_versions"]<=4
                    and values["new_risky_paths"]==0 and values["new_risky_content_flags"]==0,"scanner_coverage")
        return result["ranges"]
    except Exception:
        raise Denied("scanner_unavailable_or_denied") from None

def check(token,event,sha,delivery,summary,conclusion=None,check_id=None):
    name="Privacy Trusted / "+("Push" if event["kind"]=="push" else "PR")
    if check_id is None:
        # Persist an in-progress check before attempting any successful completion.
        result=api("POST","/repos/"+PUBLIC+"/check-runs",token,
            {"name":name,"head_sha":sha,"external_id":delivery,
             "status":"in_progress","started_at":utc(),
             "output":{"title":"Trusted Privacy running","summary":"Qualification pending."}},201)
    else:
        result=api("PATCH","/repos/"+PUBLIC+"/check-runs/"+str(check_id),token,
            {"status":"completed","conclusion":conclusion,"completed_at":utc(),
             "output":{"title":"Trusted Privacy "+conclusion,"summary":summary}})
    require(result.get("head_sha")==sha and result.get("name")==name
            and result.get("external_id")==delivery and result.get("app",{}).get("id")==6073422
            and type(result.get("id")) is int
            and (result.get("status")=="in_progress" if check_id is None else
                 result.get("id")==check_id and result.get("conclusion")==conclusion),
            "check_binding")
    return result["id"]

def expire(c,app):
    rows=c.execute("SELECT delivery,check_id FROM verdicts WHERE result IN ('success','publishing') AND expires<=?",(int(time.time()),)).fetchall()
    for delivery,check_id in rows:
        if check_id:
            require(publish_enabled(),"existing_published_checks_in_dry_mode")
            with app.token() as token:
                result=api("PATCH","/repos/"+PUBLIC+"/check-runs/"+str(check_id),token,
                    {"status":"completed","conclusion":"failure","completed_at":utc(),
                     "output":{"title":"Trusted Privacy expired","summary":"Fresh qualification required."}})
                require(result.get("id")==check_id and result.get("conclusion")=="failure" and
                        result.get("app",{}).get("id")==6073422,"expiry_check")
        with c:
            c.execute("UPDATE verdicts SET result='expired' WHERE delivery=?",(delivery,))

def process(c,delivery,event,baseline,digest,metadata,checks):
    # Public fetch/checks are separate from metadata token issuance.
    store=Path("/objects")/("job-"+delivery.replace("-",""))
    store.mkdir(mode=0o700)
    try:
        with checks.token() as token:
            current(event,baseline,token)
            plan=prepare(store,event,baseline)
            current(event,baseline,token)
        # Revoke B before minting A; scanner sees A token only via local socket.
        with metadata.token() as token:
            results=send_scan(store.name,plan,token,digest)
        # A token must have been revoked successfully before a green check.
        received=c.execute("SELECT received FROM deliveries WHERE id=?",(delivery,)).fetchone()[0]
        require(0<=int(time.time())-received<=1800,"event_stale")
        if event["kind"]=="pr":
            row=c.execute("""SELECT check_id FROM verdicts WHERE kind='push' AND head=?
               AND baseline=? AND package=? AND expires>? AND result='success' AND check_id IS NOT NULL""",
               (event["head"],baseline,digest,int(time.time()))).fetchone()
            # Dry runs may collect evidence but cannot satisfy real push admission.
            if publish_enabled():
                require(row is not None,"fresh_push_required")
        check_id=None
        expires=int(time.time())+TTL
        summary=json.dumps({"delivery":delivery,"baseline":baseline,"event":event,
             "tree":plan["tree"],"package":digest,"ranges":[dict(s,**v) for s,v in zip(plan["ranges"],results)],
             "expires":expires},separators=(",",":"))
        require(len(summary)<6000,"summary_size")
        if publish_enabled():
            with checks.token() as token:
                current(event,baseline,token)
                if event["kind"]=="pr":
                    push=api("GET","/repos/"+PUBLIC+"/check-runs/"+str(row[0]),token)
                    require(push.get("id")==row[0] and push.get("head_sha")==event["head"] and
                            push.get("app",{}).get("id")==6073422 and push.get("name")=="Privacy Trusted / Push"
                            and push.get("status")=="completed" and push.get("conclusion")=="success",
                            "push_check_not_current")
                check_id=check(token,event,plan["head"],delivery,summary)
                with c:
                    c.execute("INSERT INTO verdicts VALUES(?,?,?,?,?,?,?,?)",
                       (delivery,event["kind"],event["head"],baseline,digest,0,check_id,"publishing"))
                check(token,event,plan["head"],delivery,summary,"success",check_id)
                with c:
                    c.execute("UPDATE verdicts SET result='success',expires=? WHERE delivery=?",
                              (expires,delivery))
        else:
            with c:
                c.execute("INSERT INTO verdicts VALUES(?,?,?,?,?,?,?,?)",
                   (delivery,event["kind"],event["head"],baseline,digest,expires,None,"dry_run"))
        finish(c,delivery,"completed",{"publication":bool(check_id),"evidence":json.loads(summary)})
    finally:
        shutil.rmtree(store)

def main():
    os.umask(0o077)
    baseline=oid(os.environ["EXPECTED_MAIN_SHA"])
    digest=package()
    require(digest==os.environ["EXPECTED_PACKAGE_SHA256"],"package_pin")
    metadata,checks=apps()
    lock=open("/state/worker.lock","a")
    fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
    c=db(DB)
    # Never blindly retry an interrupted delivery or leave its prior success trusted.
    with c:
        c.execute("UPDATE verdicts SET expires=0 WHERE delivery IN (SELECT id FROM deliveries WHERE state='running')")
        c.execute("UPDATE deliveries SET state='interrupted' WHERE state='running'")
    while True:
        expire(c,checks)
        item=claim(c)
        if item is None:
            time.sleep(2)
            continue
        delivery,event=item
        try:
            # Invalidate previous same-kind success on this source before requalification.
            with c:
                c.execute("UPDATE verdicts SET expires=0 WHERE kind=? AND head=? AND result='success'",
                          (event["kind"],event["head"]))
            expire(c,checks)
            process(c,delivery,event,baseline,digest,metadata,checks)
        except Exception:
            # Missing/failed check is not success. Expire any recorded success.
            with c:
                c.execute("UPDATE verdicts SET expires=0 WHERE delivery=?",(delivery,))
            finish(c,delivery,"failed",{"error":"qualification_failed"})
            # A failure to invalidate is a service fault; operator must keep gate held.
            expire(c,checks)

def qualify(number,base,head,merge):
    # Explicit offline-to-GitHub qualification, not a webhook, never publishes.
    require(not publish_enabled(),"qualification_requires_dry_mode")
    require(number.isdecimal() and int(number)>0,"pr_number")
    for value in (base,head,merge):
        oid(value)
    baseline=oid(os.environ["EXPECTED_MAIN_SHA"])
    digest=package()
    require(digest==os.environ["EXPECTED_PACKAGE_SHA256"],"package_pin")
    metadata,checks=apps()
    lock=open("/state/worker.lock","a")
    fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
    from events import normalized
    import uuid
    delivery=uuid.uuid4().hex
    store=Path("/objects")/("job-"+delivery)
    store.mkdir(mode=0o700)
    try:
        with checks.token() as token:
            pr=api("GET","/repos/"+PUBLIC+"/pulls/"+number,token)
            event=normalized("pull_request",{"repository":{"id":1120607062,"full_name":PUBLIC,
                "private":False,"default_branch":"main"},"action":"synchronize",
                "number":int(number),"pull_request":pr})
            require(event["base"]==base and event["head"]==head and event["merge"]==merge,"pr_pin")
            current(event,baseline,token)
            plan=prepare(store,event,baseline)
            current(event,baseline,token)
        with metadata.token() as token:
            results=send_scan(store.name,plan,token,digest)
        with checks.token() as token:
            current(event,baseline,token)
        print(json.dumps({"qualification":"operator_dry_run","event":event,
             "baseline":baseline,"package":digest,"tree":plan["tree"],
             "ranges":[dict(s,**v) for s,v in zip(plan["ranges"],results)],
             "published":False},separators=(",",":")))
    finally:
        shutil.rmtree(store)

def provision():
    require(not publish_enabled(),"provision_requires_dry_mode")
    for app in apps():
        with app.token():
            pass
    print("app_installation_scope_verified=2")

if __name__=="__main__":
    import sys
    try:
        if sys.argv[1:]==["provision"]:
            provision()
        elif sys.argv[1:]==["package"]:
            print(package())
        elif len(sys.argv)==6 and sys.argv[1]=="qualify":
            qualify(*sys.argv[2:])
        elif not sys.argv[1:]:
            main()
        else:
            raise Denied("command")
    except Exception:
        print("verifier_failed_closed",file=sys.stderr)
        sys.exit(2)
