"""Untrusted-facing HTTP relay. Only intake owns HMAC secret and replay state."""
from http.server import BaseHTTPRequestHandler, HTTPServer
import socket
import signal
import time
from v2.core import call,b64
from events import MAX_BODY

class Server(HTTPServer):
    def get_request(self):
        conn,address=super().get_request()
        conn.settimeout(3)
        return conn,address
    def finish_request(self,request,client_address):
        def deadline(*_):raise TimeoutError("ingress_deadline")
        previous=signal.signal(signal.SIGALRM,deadline)
        signal.setitimer(signal.ITIMER_REAL,12)
        try:super().finish_request(request,client_address)
        finally:
            signal.setitimer(signal.ITIMER_REAL,0)
            signal.signal(signal.SIGALRM,previous)
    def handle_error(self,request,client_address):pass

class Handler(BaseHTTPRequestHandler):
    server_version="VaultFlowVerifier"
    sys_version=""
    def log_message(self,*args):pass
    def answer(self,status):
        self.send_response(status);self.send_header("Content-Length","0");self.end_headers()
    def do_GET(self):
        self.answer(200 if self.path=="/healthz" else 404)
    def do_POST(self):
        if self.path!="/github/webhook":return self.answer(404)
        try:
            deadline=time.monotonic()+8
            if self.headers.get("Transfer-Encoding") is not None:return self.answer(400)
            lengths=self.headers.get_all("Content-Length") or []
            if len(lengths)!=1 or not lengths[0].isdigit():return self.answer(400)
            size=int(lengths[0])
            if not 0<size<=MAX_BODY:return self.answer(413)
            names=["X-Hub-Signature-256","X-GitHub-Delivery","X-GitHub-Event"]
            if any(len(self.headers.get_all(k) or [])!=1 for k in names):return self.answer(400)
            raw=bytearray()
            while len(raw)<size:
                left=deadline-time.monotonic()
                if left<=0:return self.answer(408)
                self.connection.settimeout(min(left,3))
                part=self.rfile.read1(min(65536,size-len(raw)))
                if not part:return self.answer(400)
                raw.extend(part)
            # Header/body ingress is additionally bounded by Nginx and the host
            # supervisor. Intake verifies the original bytes, not relay claims.
            result=call("intake","ingest",{"raw":b64(raw),"signature":self.headers[names[0]],
                "delivery":self.headers[names[1]],"event":self.headers[names[2]]},timeout=5)
            self.answer(202 if result=={"accepted":True} else 400)
        except Exception:
            self.answer(400)

def run():
    from v2.core import UID
    import os
    from auth import require
    require(os.geteuid()==UID["broker"],"service_uid")
    Server(("0.0.0.0",8080),Handler).serve_forever()
