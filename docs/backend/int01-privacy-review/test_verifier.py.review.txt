"""Synthetic tests: no GitHub credentials, private objects, or network."""
import datetime as dt
import hashlib
import hmac
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch, MagicMock
import auth
import events
import gitops
import scanner
import worker
import broker
import http.client
import threading

SHA="1"*40
BASE="2"*40
MERGE="3"*40
DELIVERY="01234567-89ab-4cde-8123-456789abcdef"
SECRET=b"x"*32
REPO={"id":auth.PUBLIC_ID,"full_name":auth.PUBLIC,"private":False,"default_branch":"main"}

def payload():
    return {"repository":REPO.copy(),"ref":"refs/heads/features/synthetic",
            "before":BASE,"after":SHA,"forced":False,"created":False,"deleted":False}

def signed(value):
    raw=json.dumps(value).encode()
    return raw,"sha256="+hmac.new(SECRET,raw,hashlib.sha256).hexdigest()

class Events(unittest.TestCase):
    def test_signed_push_and_tamper(self):
        raw,sig=signed(payload())
        value,digest=events.verify(raw,sig,DELIVERY,"push",SECRET)
        self.assertEqual(value["head"],SHA)
        self.assertEqual(digest,hashlib.sha256(raw).hexdigest())
        with self.assertRaises(auth.Denied):
            events.verify(raw+b" ",sig,DELIVERY,"push",SECRET)

    def test_reject_wrong_repository_ref_force_and_inconsistent_creation(self):
        for update in ({"repository":dict(REPO,id=99)},{"ref":"refs/heads/a/../b"},
                       {"forced":True},{"created":True},{"after":"0"*40}):
            with self.subTest(update=update),self.assertRaises(auth.Denied):
                events.normalized("push",dict(payload(),**update))

    def test_new_ref_and_delete(self):
        value=events.normalized("push",dict(payload(),before=events.ZERO,created=True))
        self.assertEqual(value["before"],events.ZERO)
        self.assertIsNone(events.normalized("push",dict(payload(),deleted=True)))

    def test_pr_exact_tuple_no_fork_or_missing_merge(self):
        repo={"id":auth.PUBLIC_ID,"full_name":auth.PUBLIC}
        pr={"number":65,"merge_commit_sha":MERGE,
            "base":{"sha":BASE,"ref":"develop","repo":repo},
            "head":{"sha":SHA,"ref":"features/test","repo":repo}}
        data={"repository":REPO,"action":"synchronize","number":65,"pull_request":pr}
        self.assertEqual(events.normalized("pull_request",data)["merge"],MERGE)
        with self.assertRaises(auth.Denied):
            events.normalized("pull_request",dict(data,pull_request=dict(pr,merge_commit_sha=None)))
        with self.assertRaises(auth.Denied):
            events.normalized("pull_request",dict(data,pull_request=dict(pr,head=dict(pr["head"],repo={"id":999}))))

    def test_durable_delivery_and_body_replay(self):
        with tempfile.TemporaryDirectory() as d:
            path=str(Path(d)/"db")
            c=events.db(path)
            value=events.normalized("push",payload())
            events.enqueue(c,DELIVERY,"a"*64,value,now=100)
            c.close()
            c=events.db(path)
            for delivery,digest in ((DELIVERY,"b"*64),("other","a"*64)):
                with self.assertRaises(auth.Denied):
                    events.enqueue(c,delivery,digest,value,now=100)
            self.assertEqual(events.claim(c,now=101),(DELIVERY,value))
            self.assertIsNone(events.claim(c,now=101))
            events.enqueue(c,"stale","c"*64,value,now=0)
            self.assertIsNone(events.claim(c,now=1000))
            self.assertEqual(c.execute("SELECT state FROM deliveries WHERE id='stale'").fetchone()[0],"expired")
            c.close()

class BrokerHTTP(unittest.TestCase):
    def test_real_http_signed_delivery_and_duplicate(self):
        with tempfile.TemporaryDirectory() as d:
            secret=Path(d)/"secret"
            secret.write_bytes(SECRET)
            secret.chmod(0o400)
            with patch.object(broker,"DB",str(Path(d)/"queue")),patch.object(broker,"secure_file",return_value=secret):
                server=broker.HTTPServer(("127.0.0.1",0),broker.Handler)
                thread=threading.Thread(target=server.serve_forever,daemon=True)
                thread.start()
                try:
                    raw,sig=signed(payload())
                    def post(signature,delivery=DELIVERY):
                        conn=http.client.HTTPConnection("127.0.0.1",server.server_port,timeout=5)
                        try:
                            conn.request("POST","/github/webhook",body=raw,headers={
                                "X-Hub-Signature-256":signature,"X-GitHub-Delivery":delivery,"X-GitHub-Event":"push"})
                            response=conn.getresponse();response.read();return response.status
                        finally:
                            conn.close()
                    self.assertEqual(post("sha256="+"0"*64),400)
                    self.assertEqual(post(sig),202)
                    self.assertEqual(post(sig),400)
                    self.assertEqual(post(sig,"11234567-89ab-4cde-8123-456789abcdef"),400)
                finally:
                    server.shutdown();thread.join(timeout=5);server.server_close()

class Auth(unittest.TestCase):
    def fixture(self):
        app=auth.apps()[0]
        permissions=app.permissions
        expiry=(dt.datetime.now(dt.timezone.utc)+dt.timedelta(seconds=3600)).isoformat()
        responses=[{"id":app.app_id,"permissions":permissions},
                   {"id":app.installation,"app_id":app.app_id,"permissions":permissions,
                    "repository_selection":"selected","suspended_at":None},
                   {"token":"synthetic-only","permissions":permissions,"expires_at":expiry},
                   {"total_count":1,"repositories":[{"id":app.repo_id,"full_name":app.repo_name}]},
                   {"id":app.repo_id,"full_name":app.repo_name,"private":True,"visibility":"private"},
                   None]
        return app,responses

    def test_mint_scoped_and_revoke(self):
        app,responses=self.fixture()
        with patch.object(auth,"jwt",return_value="synthetic-jwt"),patch.object(auth,"api",side_effect=responses) as api:
            with app.token() as token:
                self.assertEqual(token,"synthetic-only")
            self.assertEqual(api.call_args_list[2].args[3],{"repository_ids":[app.repo_id],"permissions":{"metadata":"read"}})
            self.assertEqual(api.call_args_list[-1].args[:3],("DELETE","/installation/token","synthetic-only"))

    def test_overprivileged_token_revoked(self):
        app,responses=self.fixture()
        responses[2]=dict(responses[2],permissions={"metadata":"read","contents":"read"})
        with patch.object(auth,"jwt",return_value="synthetic-jwt"),patch.object(auth,"api",side_effect=responses[:3]+[None]) as api:
            with self.assertRaises(auth.Denied),app.token():
                self.fail("overprivileged")
            self.assertEqual(api.call_args.args[0],"DELETE")

    def test_installation_mismatch_blocks_mint(self):
        app,responses=self.fixture()
        responses[1]=dict(responses[1],app_id=999)
        with patch.object(auth,"jwt",return_value="synthetic-jwt"),patch.object(auth,"api",side_effect=responses) as api:
            with self.assertRaises(auth.Denied),app.token():
                self.fail("wrong app")
            self.assertEqual(api.call_count,2)

    def test_wrong_repo_revoke(self):
        app,responses=self.fixture()
        responses[3]={"total_count":1,"repositories":[{"id":999,"full_name":"example/fixture"}]}
        with patch.object(auth,"jwt",return_value="synthetic-jwt"),patch.object(auth,"api",side_effect=responses[:4]+[None]) as api:
            with self.assertRaises(auth.Denied),app.token():
                self.fail("wrong repo")
            self.assertEqual(api.call_args.args[0],"DELETE")

    def test_revocation_failure_is_not_success(self):
        app,responses=self.fixture()
        responses[-1]=auth.Denied("synthetic_revocation_failure")
        with patch.object(auth,"jwt",return_value="synthetic-jwt"),patch.object(auth,"api",side_effect=responses):
            with self.assertRaises(auth.Denied):
                with app.token():
                    pass

    def test_real_openssl_jwt_synthetic_key(self):
        with tempfile.TemporaryDirectory() as d:
            key=Path(d)/"synthetic.pem"
            subprocess.run(["openssl","genpkey","-algorithm","RSA","-pkeyopt","rsa_keygen_bits:2048","-out",str(key)],
                           check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
            value=auth.jwt(123,key)
            self.assertEqual(len(value.split(".")),3)
            import base64
            body=value.split(".")[1]
            self.assertEqual(json.loads(base64.urlsafe_b64decode(body+"="*(-len(body)%4)))["iss"],"123")

class Scanner(unittest.TestCase):
    def test_policy_pins(self):
        self.assertEqual(len(scanner.package()),64)

    def sample(self,n=2):
        return {k:0 for k in scanner.FIELDS}|{"intermediate_history_checked":1,"introduced_commits_checked":n}

    def encode(self,v):
        return "".join(f"{k}={x}\n" for k,x in v.items()).encode()

    def test_coverage_and_no_flags(self):
        self.assertEqual(scanner.validate_output(self.encode(self.sample()),0,2)["introduced_commits_checked"],2)
        for value,code,expected in [(self.sample(),1,2),(self.sample(),0,3),
            (dict(self.sample(),new_risky_paths=1),0,2),(dict(self.sample(),intermediate_history_checked=0),0,2),
            (dict(self.sample(),blocked_synthetic=0),0,2)]:
            with self.assertRaises(auth.Denied):
                scanner.validate_output(self.encode(value),code,expected)

    def test_raw_and_duplicate_output_denied(self):
        for raw in (b"secret-looking raw output\n",self.encode(self.sample())+b"new_risky_paths=0\n"):
            with self.assertRaises(auth.Denied):
                scanner.validate_output(raw,0,2)

class GitObjects(unittest.TestCase):
    def test_actual_synthetic_dag_and_ordered_parents(self):
        with tempfile.TemporaryDirectory() as d:
            repo=Path(d)/"source"; repo.mkdir()
            env=dict(auth.SAFE_ENV,GIT_AUTHOR_NAME="Fixture",GIT_AUTHOR_EMAIL="fixture@example.invalid",
                     GIT_COMMITTER_NAME="Fixture",GIT_COMMITTER_EMAIL="fixture@example.invalid")
            def g(*args):
                return subprocess.check_output(["git",*args],cwd=repo,env=env,stderr=subprocess.DEVNULL).decode().strip()
            g("init","-b","main")
            (repo/"a").write_text("synthetic")
            g("add","a");g("commit","-m","base")
            base=g("rev-parse","HEAD")
            g("switch","-c","feature")
            (repo/"a").write_text("changed")
            g("commit","-am","feature")
            head=g("rev-parse","HEAD")
            g("switch","main")
            (repo/"b").write_text("other")
            g("add","b");g("commit","-m","target")
            target=g("rev-parse","HEAD")
            g("merge","--no-ff","feature","-m","merge")
            merge=g("rev-parse","HEAD")
            store=Path(d)/"objects";store.mkdir()
            with patch.object(gitops,"REMOTE",str(repo)),patch.object(gitops,"GIT",gitops.GIT+["-c","protocol.file.allow=always"]):
                result=gitops.prepare(store,{"kind":"pr","head":head,"base":target,"merge":merge},base)
                self.assertEqual(result["head"],merge)
                self.assertEqual([x["commits"] for x in result["ranges"]],[3,2])
                for spec in result["ranges"]:
                    values=scanner.run_scan(store,spec,"synthetic-only")
                    self.assertEqual(values["introduced_commits_checked"],spec["commits"])
                store2=Path(d)/"objects2";store2.mkdir()
                with self.assertRaises(auth.Denied):
                    gitops.prepare(store2,{"kind":"pr","head":target,"base":head,"merge":merge},base)

class Checks(unittest.TestCase):
    def test_check_pinned_and_issuer_verified(self):
        base={"id":7,"app":{"id":6073422},"name":"Privacy Trusted / PR",
              "head_sha":MERGE,"external_id":DELIVERY,"status":"in_progress"}
        with patch.object(worker,"api",side_effect=[base,dict(base,conclusion="success",status="completed")]) as api:
            cid=worker.check("synthetic",{"kind":"pr"},MERGE,DELIVERY,"sanitized")
            worker.check("synthetic",{"kind":"pr"},MERGE,DELIVERY,"sanitized","success",cid)
            self.assertEqual(api.call_args_list[0].args[3]["head_sha"],MERGE)
            self.assertEqual(api.call_args_list[0].args[3]["status"],"in_progress")
        with patch.object(worker,"api",return_value=dict(base,app={"id":999})):
            with self.assertRaises(auth.Denied):
                worker.check("synthetic",{"kind":"pr"},MERGE,DELIVERY,"sanitized")

    def test_expiry_requires_live_issuer_and_disabled_mode_cannot_write(self):
        with tempfile.TemporaryDirectory() as d:
            c=events.db(str(Path(d)/"db"))
            with c:
                c.execute("INSERT INTO verdicts VALUES(?,?,?,?,?,?,?,?)",(DELIVERY,"push",SHA,BASE,"digest",0,7,"success"))
            app=MagicMock()
            with patch.dict(os.environ,{},clear=True),patch.object(worker,"api") as api:
                with self.assertRaises(auth.Denied):
                    worker.expire(c,app)
                api.assert_not_called()
            with patch.dict(os.environ,{"PUBLISH_CHECKS":"1"}),patch.object(worker,"api",return_value={"id":7,"conclusion":"failure","app":{"id":6073422}}):
                worker.expire(c,app)
            self.assertEqual(c.execute("SELECT result FROM verdicts").fetchone()[0],"expired")
            c.close()

    def test_publish_off_default(self):
        with patch.dict(os.environ,{},clear=True):
            self.assertFalse(worker.publish_enabled())

if __name__=="__main__":
    unittest.main()
