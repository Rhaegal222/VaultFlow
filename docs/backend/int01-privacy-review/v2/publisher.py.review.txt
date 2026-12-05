"""Independent decision journal. No ingress state, A key or arbitrary success RPC."""
import datetime as dt
import json
import time
from auth import PUBLIC, api, require, Denied
from v2.core import (CLOCK, TTL, canonical, sha, exact, identifier, ready, quarantine,
                     tx, intent,journal_bound, call, remaining)
from v2.attest import validated, validate_body
from v2.remote import live,event_schema
from v2.authority import lease

APP_ID=6073422
def utc():
    return dt.datetime.now(dt.timezone.utc).isoformat()
def context(body):
    return "Privacy Trusted / "+("Push" if body["job"]["event"]["kind"]=="push" else "PR")
def head(body):
    e=body["job"]["event"]
    return e["head"] if e["kind"]=="push" else e["merge"]
def external(body):
    return body["job"]["id"]
def output(body,expires,dependency):
    return canonical({"attestation_sha256":sha(canonical(body)),"expires":expires,
                      "dependency":dependency,"generation":body["pins"]["generation"]}).decode()

class Publisher:
    def __init__(self,c,release,app,clock=CLOCK,remote=live,verify=validated,rpc=call):
        self.c=c;self.release=release;self.app=app;self.clock=clock
        self.remote=remote;self.verify=verify;self.rpc=rpc
        self.last_reconcile=0
    def now(self):
        return self.clock.now()
    def row(self,id):
        row=self.c.execute("SELECT id,body,signature,state,check_id,dependency,expires FROM attestations WHERE id=?",(id,)).fetchone()
        require(row is not None,"attestation_missing")
        return {"id":row[0],"body":json.loads(row[1]),"signature":row[2],"state":row[3],
                "check_id":row[4],"dependency":row[5],"expires":row[6]}
    def validate_row(self,row):
        require(row["state"]=="success" and type(row["check_id"]) is int and
                self.now()<row["expires"],"not_admissible")
        body=self.verify({"body":row["body"],"signature":row["signature"]},self.release,self.now())
        require(row["expires"]<=body["expires"] and row["id"]==external(body) and
                body["job"]["source"]=="webhook","expiry_binding")
        return body
    def dependency(self,body):
        e=body["job"]["event"]
        if e["kind"]=="push":
            return None
        rows=self.c.execute("SELECT id,body FROM attestations WHERE state='success' AND expires>?",(self.now(),)).fetchall()
        found=[]
        for id,raw in rows:
            p=json.loads(raw)
            pe=p["job"]["event"]
            if pe["kind"]=="push" and pe["head"]==e["head"] and pe["ref"]==e["head_ref"] and p["pins"]==body["pins"]:
                found.append(self.row(id))
        require(len(found)==1,"push_dependency_missing_or_ambiguous")
        self.validate_row(found[0])
        return found[0]
    def match(self,check,body,check_id,expires,dependency,conclusion="success"):
        require(check.get("id")==check_id and check.get("head_sha")==head(body)
                and check.get("name")==context(body) and check.get("external_id")==external(body)
                and check.get("app",{}).get("id")==APP_ID and check.get("status")=="completed"
                and check.get("conclusion")==conclusion,"check_identity")
        if conclusion=="success":
            require(check.get("output",{}).get("summary")==output(body,expires,dependency),"check_evidence")
    def remote_check(self,token,row,body):
        cid=row["check_id"]
        obj=api("GET","/repos/"+PUBLIC+"/check-runs/"+str(cid),token)
        self.match(obj,body,cid,row["expires"],row["dependency"])
        # Reject duplicate own-issuer check runs for the exact external id.
        found=api("GET","/repos/"+PUBLIC+"/commits/"+head(body)+"/check-runs?filter=all&per_page=100",token)
        require(type(found.get("total_count")) is int and found["total_count"]<=100
                and len(found["check_runs"])==found["total_count"],"check_listing_incomplete")
        own=[x for x in found["check_runs"] if x.get("app",{}).get("id")==APP_ID and x.get("name")==context(body)]
        matches=[x for x in own if x.get("external_id")==external(body)]
        require(len(matches)==1 and matches[0]["id"]==cid and
                not any(x.get("id")!=cid and x.get("conclusion")=="success" for x in own),"check_ambiguity")
    def live_body(self,body,token):
        self.remote(body["job"]["event"],self.release["main"],token,body["tree"])
    def current_dependency(self,body,dep,token):
        if dep:
            p=self.validate_row(self.row(dep["id"]))
            self.live_body(p,token);self.remote_check(token,dep,p)
            require(self.now()<dep["expires"],"dependency_expired")
    def health(self,check_metadata=False,delivery=None):
        ready(self.c);now=self.now()
        beat=self.c.execute("SELECT seen FROM heartbeat WHERE id=1").fetchone()
        require(beat is not None and 0<=now-beat[0]<=8,"watchdog_unavailable")
        require(self.rpc("scanner","health",None,timeout=3)=={"ready":True},"scanner_health")
        require(self.rpc("metadata","health",None,timeout=3)=={"ready":True},"metadata_health")
        if check_metadata:
            require(self.rpc("metadata","verify",{"delivery":delivery},timeout=60)=={"private":True},"metadata_fresh")
    def expire(self):
        """Independent publisher timer: scanner does not run in this service.
        Local denial is committed first; remote invalidation is best effort but
        any uncertain side effect quarantines the publisher."""
        ready(self.c)
        now=self.now()
        with tx(self.c):
            self.c.execute("UPDATE attestations SET state='invalidating' WHERE state='success' AND expires<=?",(now,))
            self.c.execute("""UPDATE attestations SET state='invalidating' WHERE state='success'
                           AND dependency IN (SELECT id FROM attestations WHERE state!='success')""")
        rows=self.c.execute("SELECT id FROM attestations WHERE state='invalidating'").fetchall()
        for (ident,) in rows:
            row=self.row(ident)
            if row["check_id"] is not None:
                require(self.release["publish"],"published_state_in_dry_mode")
                with lease(self.c,self.app,"invalidate") as token:
                    body=row["body"]
                    with intent(self.c,"check_invalidate",ident):
                        old=api("GET","/repos/"+PUBLIC+"/check-runs/"+str(row["check_id"]),token)
                        require(old.get("id")==row["check_id"] and old.get("external_id")==ident
                                and old.get("head_sha")==head(body) and old.get("name")==context(body)
                                and old.get("app",{}).get("id")==APP_ID,"invalidate_identity")
                        result=api("PATCH","/repos/"+PUBLIC+"/check-runs/"+str(row["check_id"]),token,
                          {"status":"completed","conclusion":"failure","completed_at":utc(),
                           "output":{"title":"Trusted Privacy invalidated","summary":"Fresh qualification required."}})
                        self.match(result,body,row["check_id"],row["expires"],row["dependency"],"failure")
            with tx(self.c):
                self.c.execute("UPDATE attestations SET state='invalidated' WHERE id=?",(ident,))
    def tick(self):
        # Runs outside scanning. Local gate still performs live readback and
        # rejects unavailable service, even during a reconciliation request.
        self.expire()
        now=self.now()
        if now-self.last_reconcile<60:return
        self.last_reconcile=now
        for ident,raw in self.c.execute("SELECT id,body FROM attestations WHERE state='success'").fetchall():
            body=json.loads(raw)
            try:self.live_body(body,None)
            except Exception:
                with tx(self.c):
                    self.c.execute("UPDATE attestations SET state='invalidating' WHERE id=? AND state='success'",(ident,))
        self.expire()
    def supersede(self,body):
        event=body["job"]["event"]
        with tx(self.c):
            for ident,raw in self.c.execute("SELECT id,body FROM attestations WHERE state='success'").fetchall():
                other=json.loads(raw)["job"]["event"]
                same=(event["kind"]==other["kind"] and (
                    event["ref"]==other["ref"] if event["kind"]=="push" else event["number"]==other["number"]))
                if same:
                    self.c.execute("UPDATE attestations SET state='invalidating' WHERE id=?",(ident,))
        self.expire()
    def submit(self,envelope):
        ready(self.c);body=self.verify(envelope,self.release,self.now())
        require(0<=self.now()-body["job"]["received"]<=1080,"publication_job_age")
        require(not self.release["publish"] or body["job"]["source"]=="webhook","operator_evidence_not_publishable")
        ident=external(body)
        journal_bound(self.c,"attestations")
        # A durable unique intent/attestation exists before any remote write.
        require(self.c.execute("SELECT 1 FROM attestations WHERE id=? OR digest=?",
                (ident,body["job"]["digest"])).fetchone() is None,"attestation_replay")
        self.supersede(body)
        dep=self.dependency(body) if self.release["publish"] else None
        expires=min(body["expires"],dep["expires"]) if dep else body["expires"]
        dep_id=dep["id"] if dep else None
        require(self.now()<expires,"publication_expired")
        self.health(check_metadata=True,delivery=ident)
        with tx(self.c):
            self.c.execute("INSERT INTO attestations VALUES(?,?,?,?,?,NULL,?,?)",
                (ident,body["job"]["digest"],canonical(body).decode(),envelope["signature"],"pending",dep_id,expires))
        try:
            if not self.release["publish"]:
                # Real dry-run reads no publication API and never provides admission.
                self.live_body(body,None)
                with tx(self.c):self.c.execute("UPDATE attestations SET state='dry_run' WHERE id=?",(ident,))
                return {"state":"dry_run","id":ident}
            with lease(self.c,self.app,"publish") as token:
                self.live_body(body,token);self.current_dependency(body,dep,token)
                with intent(self.c,"check_create",ident):
                    obj=api("POST","/repos/"+PUBLIC+"/check-runs",token,
                        {"name":context(body),"head_sha":head(body),"external_id":ident,
                         "status":"in_progress","started_at":utc(),
                         "output":{"title":"Trusted Privacy pending","summary":"Not admitted."}},201)
                    cid=obj.get("id")
                    require(type(cid) is int and obj.get("head_sha")==head(body) and obj.get("name")==context(body)
                            and obj.get("external_id")==ident and obj.get("app",{}).get("id")==APP_ID
                            and obj.get("status")=="in_progress","check_create_identity")
                    with tx(self.c):self.c.execute("UPDATE attestations SET check_id=? WHERE id=?",(cid,ident))
                self.live_body(body,token);self.current_dependency(body,dep,token)
                require(self.now()<expires,"publication_expired")
                with intent(self.c,"check_complete",ident):
                    obj=api("PATCH","/repos/"+PUBLIC+"/check-runs/"+str(cid),token,
                        {"status":"completed","conclusion":"success","completed_at":utc(),
                         "output":{"title":"Trusted Privacy evidence; admission still required",
                                   "summary":output(body,expires,dep_id)}})
                    self.match(obj,body,cid,expires,dep_id)
                self.live_body(body,token);self.current_dependency(body,dep,token)
                self.remote_check(token,self.row(ident),body)
                require(self.now()<expires,"publication_expired")
            # ONLY after successful revocation and remote readback is local evidence usable.
            self.live_body(body,None)
            self.health()
            require(self.now()<expires,"publication_expired_after_revoke")
            with tx(self.c):
                require(self.c.execute("UPDATE attestations SET state='success' WHERE id=? AND state='pending'",(ident,)).rowcount==1,"publication_state")
            return {"state":"success","id":ident}
        except BaseException:
            quarantine(self.c,"publication_or_qualification_failed")
            raise
    def admit(self,request):
        """Live local controlled-merge gate. Never returns a cached GitHub green."""
        exact(request,{"id","event","tree","nonce"})
        identifier(request["id"]);identifier(request["nonce"]);event_schema(request["event"])
        self.expire();ready(self.c)
        require(self.release["publish"],"dry_run_cannot_admit")
        row=self.row(request["id"]);body=self.validate_row(row)
        require(body["job"]["event"]==request["event"] and body["tree"]==request["tree"]
                and request["event"]["kind"]=="pr","admission_tuple")
        dep=self.dependency(body)
        require(dep["id"]==row["dependency"] and row["expires"]<=dep["expires"],"dependency_binding")
        self.health(check_metadata=True,delivery=row["id"])
        with lease(self.c,self.app,"admit_readback") as token:
            self.live_body(body,token);self.current_dependency(body,dep,token)
            self.remote_check(token,row,body)
            self.live_body(body,token)
            require(self.now()<min(row["expires"],dep["expires"]),"admission_expired")
        # No reusable bearer capability; the caller must consume in a controlled
        # merge path immediately. GitHub administration must enforce that path.
        self.live_body(body,None)
        self.health()
        require(self.now()<min(row["expires"],dep["expires"]),"admission_expired")
        require(self.row(row["id"])["state"]=="success" and self.row(dep["id"])["state"]=="success","admission_invalidated")
        return {"admitted":True,"nonce":request["nonce"],"id":row["id"],
                "event":request["event"],"tree":request["tree"],"checked_at":self.now()}
    def handle(self,op,payload,deadline):
        ready(self.c);remaining(deadline)
        if op=="submit":
            return self.submit(payload)
        if op=="admit":
            return self.admit(payload)
        if op=="health":
            require(payload is None,"health_payload")
            self.now();return {"ready":True}
        raise Denied("publisher_operation")
