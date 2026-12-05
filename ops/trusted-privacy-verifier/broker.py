"""HTTP ingress; persistent database only; never mounts GitHub App keys."""
from http.server import BaseHTTPRequestHandler, HTTPServer
import os
from pathlib import Path
from events import verify, db, enqueue, MAX_BODY
from auth import secure_file

DB = os.environ.get("STATE_DB","/state/verifier.sqlite3")

class Handler(BaseHTTPRequestHandler):
    server_version="VaultFlowVerifier"
    sys_version=""
    def log_message(self,*args):
        pass
    def answer(self,status):
        self.send_response(status)
        self.send_header("Content-Length","0")
        self.end_headers()
    def do_GET(self):
        self.answer(200 if self.path=="/healthz" else 404)
    def do_POST(self):
        if self.path!="/github/webhook":
            return self.answer(404)
        try:
            self.connection.settimeout(10)
            if self.headers.get("Transfer-Encoding") is not None:
                return self.answer(400)
            lengths=self.headers.get_all("Content-Length") or []
            if len(lengths)!=1 or not lengths[0].isdigit():
                return self.answer(400)
            n=int(lengths[0])
            if not 0<n<=MAX_BODY:
                return self.answer(413)
            raw=self.rfile.read(n)
            if len(raw)!=n:
                return self.answer(400)
            keys=["X-Hub-Signature-256","X-GitHub-Delivery","X-GitHub-Event"]
            if any(len(self.headers.get_all(k) or [])!=1 for k in keys):
                return self.answer(400)
            secret=secure_file("/run/secrets/webhook_secret").read_bytes().strip()
            value,digest=verify(raw,*(self.headers[k] for k in keys),secret)
            c=db(DB)
            try:
                enqueue(c,self.headers[keys[1]].lower(),digest,value)
            finally:
                c.close()
            return self.answer(202)
        except Exception:
            return self.answer(400)

if __name__=="__main__":
    HTTPServer(("0.0.0.0",8080),Handler).serve_forever()
