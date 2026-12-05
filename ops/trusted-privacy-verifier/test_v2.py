"""TV01–TV08 synthetic tests. No real API, private contents, or credentials."""
import contextlib
import hashlib
import hmac
import json
import os
from pathlib import Path
import socket
import subprocess
import sys
import tempfile
import threading
import time
import unittest
import uuid
from unittest.mock import patch,MagicMock
from auth import Denied
from v2 import core,manifest,intake,authority,attest,publisher,gate,remote,recovery,service,scanjob
import gitops
from auth import SAFE_ENV

MAIN="1"*40
BASE="2"*40
HEAD="3"*40
MERGE="4"*40
TREE="5"*40
D="a"*64
ID="01234567-89ab-4cde-8123-456789abcdef"
PUSH_ID="11234567-89ab-4cde-8123-456789abcdef"
SECRET=b"x"*32
RELEASE={"schema":2,"generation":D,"package":D,"policy":D,"main":MAIN,
         "image":"example/verifier@sha256:"+D,"base_image":"example/base@sha256:"+D,
         "config":D,"sbom":D,"vulnerability_report":D,"apt_inventory":D,"scanner_key":D,"publish":True}
PR={"kind":"pr","number":65,"base":BASE,"head":HEAD,"merge":MERGE,
    "base_ref":"refs/heads/develop","head_ref":"refs/heads/features/synthetic"}
PUSH={"kind":"push","ref":PR["head_ref"],"before":MAIN,"head":HEAD}

class FakeClock:
    def __init__(self): self.t=int(time.time())
    def now(self):return self.t

def receipt(event,now,ident=ID):
    end=event["merge"] if event["kind"]=="pr" else event["head"]
    pairs=[(MAIN,end)]
    if event["kind"]=="pr":pairs.append((BASE,end))
    ranges=[{"base":a,"head":b,"commits":2,"min_admitted":0,
            "intermediate_history_checked":1,"introduced_commits_checked":2,
            "admitted_private_gitlink_versions":0,"changed_blobs_checked":1,
            "changed_entries_checked":1,"new_risky_paths":0,"new_risky_content_flags":0} for a,b in pairs]
    return attest.create({"id":ident,"digest":hashlib.sha256(ident.encode()).hexdigest(),"received":now-1,
                          "event":dict(event),"source":"webhook"},{"tree":TREE,"ranges":ranges},RELEASE,now)

class TempState(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.path=Path(self.temp.name)
        self.db_path=self.path/"journal"
        core.init_state(self.db_path,"publisher",D)
        self.c=core.state(self.db_path,"publisher",D)
        self.addCleanup(self.c.close)
        self.clock=FakeClock()
        self.c.execute("INSERT INTO heartbeat VALUES(1,?)",(self.clock.now(),))

class Transport(unittest.TestCase):
    def test_strict_json_duplicates_and_nan(self):
        for raw in (b'{"x":1,"x":2}',b'{"x":NaN}'):
            with self.assertRaises(Denied):core.strict_json(raw)
    def test_peer_uid_and_deadline(self):
        for uid,op,expected in [(123,"verify",True),(999,"verify",False),(123,"publish",False)]:
            a,b=socket.socketpair()
            called=[]
            def client():
                try:core.send(b,{"nonce":ID,"op":op,"payload":None,"deadline":time.monotonic()+3},time.monotonic()+3)
                except OSError:pass
            t=threading.Thread(target=client);t.start()
            try:
                core.serve_connection(a,{123:{"verify"}},lambda *args:called.append(args) or {"ok":1},
                                      identity=lambda _:uid)
                result=core.recv(b,time.monotonic()+3)
                self.assertIs(result["ok"],expected)
                self.assertEqual(bool(called),expected)
            finally:a.close();b.close();t.join()
    def test_real_peer_credentials(self):
        a,b=socket.socketpair()
        try:self.assertEqual(core.peer(a),os.geteuid())
        finally:a.close();b.close()
    def test_expired_rpc_deadline(self):
        a,b=socket.socketpair()
        try:
            core.send(b,{"nonce":ID,"op":"verify","payload":None,"deadline":time.monotonic()-1},time.monotonic()+3)
            core.serve_connection(a,{os.geteuid():{"verify"}},lambda *args:self.fail("expired request accepted"))
            self.assertFalse(core.recv(b,time.monotonic()+3)["ok"])
        finally:a.close();b.close()
    def test_bounded_output_and_timeout(self):
        with self.assertRaises(Denied):
            core.bounded([sys.executable,"-c","print('x'*100000)"],limit=100,timeout=3)
        with self.assertRaises(Denied):
            core.bounded([sys.executable,"-c","import time;time.sleep(5)"],timeout=.1)
    def test_gate_outage_denies(self):
        with self.assertRaises(Denied):
            gate.admit({"id":ID,"event":PR,"tree":TREE},rpc=MagicMock(side_effect=Denied("offline")))
    def test_controlled_action_not_called_during_outage(self):
        action=MagicMock()
        with self.assertRaises(Denied):
            gate.controlled_action({"id":ID,"event":PR,"tree":TREE},action,
                                   rpc=MagicMock(side_effect=Denied("offline")))
        action.assert_not_called()
    def test_gate_stale_or_wrong_nonce_denies(self):
        def fake(service,op,payload,timeout):
            return dict(payload,admitted=True,checked_at=int(time.time())-9)
        with self.assertRaises(Denied):gate.admit({"id":ID,"event":PR,"tree":TREE},rpc=fake)

class Replay(TempState):
    def request(self,ident=ID):
        body={"repository":{"id":1120607062,"full_name":"Rhaegal222/VaultFlow","private":False,"default_branch":"main"},
              "ref":PUSH["ref"],"before":MAIN,"after":HEAD,"forced":False,"created":False,"deleted":False}
        raw=core.canonical(body)
        return {"raw":core.b64(raw),"signature":"sha256="+hmac.new(SECRET,raw,hashlib.sha256).hexdigest(),
                "delivery":ident,"event":"push"}
    def test_forged_ingress_is_denied(self):
        request=self.request();request["signature"]="sha256="+"0"*64
        with self.assertRaises(Denied):intake.ingest(self.c,request,SECRET)
        self.assertEqual(self.c.execute("SELECT count(*) FROM deliveries").fetchone()[0],0)
    def test_tombstones_survive_queue_restore(self):
        path=self.path/"replay";intake.init_replay(path,D);ledger=intake.replay_db(path,D)
        self.addCleanup(ledger.close)
        request=self.request()
        intake.ingest(self.c,request,SECRET,ledger=ledger)
        self.c.execute("DELETE FROM deliveries")
        intake.verify_replay(self.c,ledger)
        self.assertEqual(self.c.execute("SELECT state FROM deliveries").fetchone(),("interrupted",))
        with self.assertRaises(Denied):intake.ingest(self.c,self.request(PUSH_ID),SECRET,ledger=ledger)
    def test_restored_queued_job_cannot_repeat_after_claim(self):
        path=self.path/"replay";intake.init_replay(path,D);ledger=intake.replay_db(path,D)
        self.addCleanup(ledger.close)
        intake.ingest(self.c,self.request(),SECRET,ledger=ledger)
        self.assertIsNotNone(intake.claim(self.c,ledger=ledger))
        self.c.execute("UPDATE deliveries SET state='queued'")
        intake.verify_replay(self.c,ledger)
        self.assertIsNone(intake.claim(self.c,ledger=ledger))
        self.assertEqual(self.c.execute("SELECT state FROM deliveries").fetchone(),("interrupted",))
    def test_replay_different_delivery_and_restart(self):
        intake.ingest(self.c,self.request(),SECRET)
        c=core.state(self.db_path,"publisher",D)
        try:
            with self.assertRaises(Denied):intake.ingest(c,self.request(PUSH_ID),SECRET)
        finally:c.close()
    def test_queue_staleness_and_capacity(self):
        intake.ingest(self.c,self.request(),SECRET)
        self.c.execute("UPDATE deliveries SET mono=mono-1000,received=received-1000")
        self.assertIsNone(intake.claim(self.c))
        self.assertEqual(self.c.execute("SELECT state FROM deliveries").fetchone(),("expired",))
        with patch.object(core,"MAX_ROWS",1),self.assertRaises(Denied):intake.ingest(self.c,self.request(PUSH_ID),SECRET)
    def test_wrong_state_generation_or_missing_db(self):
        with self.assertRaises(Denied):core.state(self.db_path,"publisher","b"*64)
        with self.assertRaises(Denied):core.state(self.path/"missing","publisher",D)
    def test_insecure_journal_permissions_denied(self):
        self.db_path.chmod(0o644)
        with self.assertRaises(Denied):core.state(self.db_path,"publisher",D)
        self.db_path.chmod(0o600)
        path=self.path/"replay";intake.init_replay(path,D);path.chmod(0o644)
        with self.assertRaises(Denied):intake.replay_db(path,D)
    def test_clock_jump_denied(self):
        c=core.Clock()
        with patch.object(core.time,"time",return_value=c.wall+100),self.assertRaises(Denied):c.now()

class Authority(TempState):
    def test_separate_app_paths_and_scopes(self):
        a=authority.app_for("metadata");b=authority.app_for("publisher")
        self.assertNotEqual(a.key,b.key)
        self.assertEqual(a.permissions,{"metadata":"read"})
        self.assertEqual(b.permissions,{"metadata":"read","pull_requests":"read","checks":"write"})
    def test_uncertain_revocation_quarantines_and_blocks_next_mint(self):
        app=MagicMock()
        @contextlib.contextmanager
        def fail():
            yield "synthetic"
            raise Denied("uncertain")
        app.token=MagicMock(side_effect=fail)
        with self.assertRaises(Denied):
            with authority.lease(self.c,app,"test"):pass
        with self.assertRaises(Denied):
            with authority.lease(self.c,app,"again"):pass
        self.assertEqual(app.token.call_count,1)
    def test_startup_quarantines_pending_intent(self):
        self.c.execute("INSERT INTO intents VALUES(?, 'lease','pending',?, 'synthetic')",(ID,self.clock.now()))
        core.startup(self.c)
        with self.assertRaises(Denied):core.ready(self.c)
    def test_metadata_rpc_never_returns_credential(self):
        app=MagicMock()
        @contextlib.contextmanager
        def good():yield "synthetic"
        app.token=good
        self.assertEqual(authority.metadata_handler(self.c,app,"verify",{"delivery":ID},time.monotonic()+10),{"private":True})
        with self.assertRaises(Denied):authority.metadata_handler(self.c,app,"mint",None,time.monotonic()+10)
    def test_uncertain_pending_check_after_revocation_blocks_restart(self):
        body=receipt(PR,self.clock.now())
        self.c.execute("INSERT INTO attestations VALUES(?,?,?,?,?,7,NULL,?)",
                       (ID,body["job"]["digest"],core.canonical(body).decode(),"synthetic","pending",body["expires"]))
        core.startup(self.c)
        with self.assertRaises(Denied):core.ready(self.c)

class Attestation(unittest.TestCase):
    def test_signed_binding_and_tamper(self):
        with tempfile.TemporaryDirectory() as d:
            private=Path(d)/"key";public=Path(d)/"pub"
            subprocess.run(["openssl","genpkey","-algorithm","ED25519","-out",str(private)],check=True)
            private.chmod(0o400)
            subprocess.run(["openssl","pkey","-in",str(private),"-pubout","-out",str(public)],check=True)
            now=int(time.time());body=receipt(PR,now)
            sig=core.sign(body,private)
            self.assertEqual(attest.validated({"body":body,"signature":sig},RELEASE,now,public),body)
            tampered=dict(body,tree="6"*40)
            with self.assertRaises(Denied):attest.validated({"body":tampered,"signature":sig},RELEASE,now,public)
    def test_generation_range_coverage_and_time(self):
        now=int(time.time());body=receipt(PR,now)
        for invalid in (dict(body,pins=dict(body["pins"],generation="b"*64)),
                        dict(body,ranges=body["ranges"][:1]),
                        dict(body,expires=now-1),
                        dict(body,issued=now+1),
                        dict(body,ranges=[dict(body["ranges"][0],new_risky_paths=1),body["ranges"][1]])):
            with self.assertRaises(Denied):attest.validate_body(invalid,RELEASE,now)
        self.assertEqual(attest.validate_body(body,RELEASE,now),body)
    def test_manifest_digest_pin_rejects_mutable_image(self):
        manifest.validate(RELEASE)
        with self.assertRaises(Denied):manifest.validate(dict(RELEASE,image="example:latest"))
        with self.assertRaises(Denied):manifest.validate(dict(RELEASE,scanner_key="bad"))
    def test_object_cleanup_never_accepts_unknown_entry(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d);job=root/"scan-owned";job.mkdir();(job/"blob").write_text("synthetic")
            attest.cleanup_objects(root)
            self.assertFalse(job.exists())
            (root/"unexpected").write_text("synthetic")
            with self.assertRaises(Denied):attest.cleanup_objects(root)

class Publication(TempState):
    def setUp(self):
        super().setUp()
        self.app=MagicMock()
        @contextlib.contextmanager
        def token():yield "synthetic"
        self.app.token=token
        self.remote=MagicMock()
        self.rpc=MagicMock(side_effect=lambda service,op,payload,timeout:{"private":True} if op=="verify" else {"ready":True})
        self.release=dict(RELEASE)
        self.pub=publisher.Publisher(self.c,self.release,self.app,clock=self.clock,remote=self.remote,
                      verify=lambda env,rel,now:attest.validate_body(env["body"],rel,now),rpc=self.rpc)
        self.checks={}
        self.next_id=7
    def api(self,method,path,token,body=None,status=200):
        if method=="POST":
            self.next_id+=1;cid=self.next_id
            value=dict(body,id=cid,app={"id":6073422})
            self.checks[cid]=value;return dict(value)
        if "/commits/" in path:
            sha=path.split("/commits/")[1].split("/")[0]
            rows=[dict(x) for x in self.checks.values() if x["head_sha"]==sha]
            return {"total_count":len(rows),"check_runs":rows}
        cid=int(path.rsplit("/",1)[1])
        if method=="PATCH":self.checks[cid].update(body)
        return dict(self.checks[cid])
    def env(self,event,ident):
        return {"body":receipt(event,self.clock.now(),ident),"signature":"synthetic"}
    def test_full_positive_push_pr_admission_and_dependency_expiry(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(PUSH,PUSH_ID))
            self.clock.t+=5
            self.c.execute("UPDATE heartbeat SET seen=?",(self.clock.now(),))
            self.pub.submit(self.env(PR,ID))
            push=self.pub.row(PUSH_ID);pr=self.pub.row(ID)
            self.assertEqual(pr["expires"],push["expires"])
            self.assertEqual(pr["dependency"],PUSH_ID)
            self.assertTrue(self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})["admitted"])
            self.clock.t=push["expires"];self.c.execute("UPDATE heartbeat SET seen=?",(self.clock.now(),))
            self.pub.expire()
            self.assertEqual(self.pub.row(ID)["state"],"invalidated")
            self.assertEqual(self.checks[pr["check_id"]]["conclusion"],"failure")
            with self.assertRaises(Denied):self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})
    def test_dry_run_never_publishes_or_admits(self):
        self.release["publish"]=False
        with patch.object(publisher,"api") as api:
            self.assertEqual(self.pub.submit(self.env(PR,ID))["state"],"dry_run")
            with self.assertRaises(Denied):self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})
            api.assert_not_called()
    def test_missing_push_and_alias_denied(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(dict(PUSH,ref="refs/heads/other"),PUSH_ID))
            with self.assertRaises(Denied):self.pub.submit(self.env(PR,ID))
    def test_watchdog_stale_blocks_publication(self):
        self.c.execute("UPDATE heartbeat SET seen=seen-100")
        with patch.object(publisher,"api") as api,self.assertRaises(Denied):
            self.pub.submit(self.env(PUSH,PUSH_ID))
        api.assert_not_called()
    def test_lost_post_response_quarantines(self):
        def fail(method,path,token,body=None,status=200):
            result=self.api(method,path,token,body,status)
            if method=="POST":raise Denied("lost_response")
            return result
        with patch.object(publisher,"api",side_effect=fail),self.assertRaises(Denied):
            self.pub.submit(self.env(PUSH,PUSH_ID))
        self.assertEqual(self.pub.row(PUSH_ID)["state"],"pending")
        self.assertIsNone(self.pub.row(PUSH_ID)["check_id"])
        with self.assertRaises(Denied):core.ready(self.c)
    def test_base_drift_between_check_create_and_complete(self):
        self.remote.side_effect=[None,Denied("drift")]
        with patch.object(publisher,"api",side_effect=self.api),self.assertRaises(Denied):
            self.pub.submit(self.env(PUSH,PUSH_ID))
        self.assertEqual(list(self.checks.values())[0]["status"],"in_progress")
        with self.assertRaises(Denied):core.ready(self.c)
    def test_revoke_after_remote_success_cannot_admit(self):
        @contextlib.contextmanager
        def fail():
            yield "synthetic"
            raise Denied("uncertain_revoke")
        self.app.token=fail
        with patch.object(publisher,"api",side_effect=self.api),self.assertRaises(Denied):
            self.pub.submit(self.env(PUSH,PUSH_ID))
        self.assertEqual(self.pub.row(PUSH_ID)["state"],"pending")
        self.assertEqual(list(self.checks.values())[0]["conclusion"],"success")
        with self.assertRaises(Denied):core.ready(self.c)
    def test_wrong_check_issuer_or_duplicate_success(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(PUSH,PUSH_ID))
            self.pub.submit(self.env(PR,ID))
            pr=self.pub.row(ID)
            self.checks[pr["check_id"]]["app"]["id"]=1
            with self.assertRaises(Denied):
                self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})
    def test_previous_green_outage_is_denied(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(PUSH,PUSH_ID));self.pub.submit(self.env(PR,ID))
            self.rpc.side_effect=Denied("scanner_offline")
            with self.assertRaises(Denied):
                self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})
    def test_live_drift_invalidates_dependency_and_pr(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(PUSH,PUSH_ID));self.pub.submit(self.env(PR,ID))
            self.remote.side_effect=Denied("base_drift")
            self.pub.tick()
            self.assertEqual(self.pub.row(PUSH_ID)["state"],"invalidated")
            self.assertEqual(self.pub.row(ID)["state"],"invalidated")
    def test_duplicate_remote_success_denied(self):
        with patch.object(publisher,"api",side_effect=self.api):
            self.pub.submit(self.env(PUSH,PUSH_ID));self.pub.submit(self.env(PR,ID))
            row=self.pub.row(ID)
            duplicate=dict(self.checks[row["check_id"]],id=99,external_id=PUSH_ID)
            self.checks[99]=duplicate
            with self.assertRaises(Denied):
                self.pub.admit({"id":ID,"event":PR,"tree":TREE,"nonce":str(uuid.uuid4())})
    def test_operator_evidence_never_publishable(self):
        env=self.env(PR,ID);env["body"]["job"]["source"]="operator_dry"
        with patch.object(publisher,"api") as api,self.assertRaises(Denied):
            self.pub.submit(env)
        api.assert_not_called()
    def test_dry_recovery_clears_only_local_evidence(self):
        self.release["publish"]=False
        self.remote.side_effect=Denied("synthetic_drift")
        with self.assertRaises(Denied):self.pub.submit(self.env(PR,ID))
        now=int(time.time())
        request={"body":{"role":"publisher","generation":D,"nonce":PUSH_ID,"issued":now,"expires":now+300,
                         "acknowledge_revocation_and_custody":True},"signature":"synthetic"}
        with patch.object(recovery,"verify_signature"),patch.object(recovery,"api") as api:
            recovery.reconcile(self.c,self.release,"publisher",self.app,core.canonical(request))
            api.assert_not_called()
        self.assertEqual(self.pub.row(ID)["state"],"invalidated")
        core.ready(self.c)
    def test_owner_recovery_reconciles_unknown_check_without_retry(self):
        def fail(method,path,token,body=None,status=200):
            result=self.api(method,path,token,body,status)
            if method=="POST":raise Denied("lost_response")
            return result
        with patch.object(publisher,"api",side_effect=fail),self.assertRaises(Denied):
            self.pub.submit(self.env(PUSH,PUSH_ID))
        now=int(time.time())
        self.c.execute("UPDATE intents SET created=?",(now-7300,))
        auth={"body":{"role":"publisher","generation":D,"nonce":ID,"issued":now,"expires":now+300,
                      "acknowledge_revocation_and_custody":True},"signature":"synthetic"}
        with patch.object(recovery,"verify_signature"),patch.object(recovery,"api",side_effect=self.api) as api:
            recovery.reconcile(self.c,self.release,"publisher",self.app,core.canonical(auth))
            self.assertTrue(all(x.args[0]!="POST" for x in api.call_args_list))
        self.assertEqual(self.pub.row(PUSH_ID)["state"],"invalidated")
        self.assertEqual(list(self.checks.values())[0]["conclusion"],"failure")
        core.ready(self.c)
    def test_attestation_replay_denied(self):
        with patch.object(publisher,"api",side_effect=self.api):
            value=self.env(PUSH,PUSH_ID);self.pub.submit(value)
            with self.assertRaises(Denied):self.pub.submit(value)

class OperatorDry(TempState):
    def test_signed_dry_request_replay_and_publication_denial(self):
        ledger_path=self.path/"replay";intake.init_replay(ledger_path,D);ledger=intake.replay_db(ledger_path,D)
        self.addCleanup(ledger.close)
        now=int(time.time())
        request={"body":{"purpose":"operator_dry","generation":D,"nonce":ID,"issued":now,"expires":now+300,"event":PR},
                 "signature":"synthetic"}
        verify=MagicMock()
        def rpc(service,op,payload,timeout):
            if service=="scanner":
                self.assertEqual(payload["source"],"operator_dry")
                return {"body":{"job":payload},"signature":"synthetic"}
            self.assertEqual(payload["body"]["job"]["source"],"operator_dry")
            return {"state":"dry_run","id":ID}
        result=intake.operator_qualify(self.c,ledger,dict(RELEASE,publish=False),request,rpc=rpc,verify=verify)
        self.assertEqual(result["state"],"dry_run")
        with self.assertRaises(Denied):
            intake.operator_qualify(self.c,ledger,dict(RELEASE,publish=False),request,rpc=rpc,verify=verify)
        with self.assertRaises(Denied):
            intake.operator_qualify(self.c,ledger,RELEASE,request,rpc=rpc,verify=verify)

class ScanJob(unittest.TestCase):
    def test_real_v2_synthetic_public_dag_and_policy_denial(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d);repo=root/"repo";repo.mkdir();objects=root/"objects";objects.mkdir()
            env=dict(SAFE_ENV,GIT_AUTHOR_NAME="Fixture",GIT_AUTHOR_EMAIL="fixture@example.invalid",
                     GIT_COMMITTER_NAME="Fixture",GIT_COMMITTER_EMAIL="fixture@example.invalid")
            def g(*args):
                return subprocess.check_output(["git",*args],cwd=repo,env=env,stderr=subprocess.DEVNULL).decode().strip()
            g("init","-b","main")
            (repo/"a.txt").write_text("synthetic");g("add","a.txt");g("commit","-m","base")
            base=g("rev-parse","HEAD")
            (repo/"a.txt").write_text("changed");g("commit","-am","clean")
            good=g("rev-parse","HEAD")
            (repo/".env").write_text("synthetic");g("add",".env");g("commit","-m","denied")
            bad=g("rev-parse","HEAD")
            def job(head):
                return {"id":ID,"digest":D,"received":int(time.time()),"source":"webhook",
                        "event":{"kind":"push","ref":"refs/heads/main","before":base,"head":head}}
            with patch.object(gitops,"REMOTE",str(repo)),patch.object(gitops,"GIT",gitops.GIT+["-c","protocol.file.allow=always"]),patch.object(scanjob,"live"):
                result=scanjob.execute(job(good),dict(RELEASE,main=base),time.monotonic()+15,objects)
                self.assertEqual(result["ranges"][0]["introduced_commits_checked"],1)
                self.assertEqual(result["ranges"][0]["new_risky_paths"],0)
                with self.assertRaises(Denied):
                    scanjob.execute(job(bad),dict(RELEASE,main=base),time.monotonic()+15,objects)
            self.assertEqual(list(objects.iterdir()),[])

if __name__=="__main__":unittest.main()
