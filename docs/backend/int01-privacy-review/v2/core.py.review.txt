"""Common bounded transport, clock, canonical evidence and durable authority state."""
import base64
import contextlib
import hashlib
import json
import os
from pathlib import Path
import re
import selectors
import signal
import socket
import sqlite3
import struct
import subprocess
import tempfile
import time
import uuid
from auth import Denied, require, SAFE_ENV

UID={"broker":12101,"intake":12102,"scanner":12103,"metadata":12104,"publisher":12105,"gate":12106}
GROUP=12100
MAX_FRAME=3*1024*1024
MAX_AGE=900
TTL=1800
MAX_ROWS=100000
HEX64=re.compile(r"[0-9a-f]{64}\Z")
ROOT=Path(__file__).resolve().parents[1]

def canonical(value):
    return json.dumps(value,sort_keys=True,separators=(",",":"),ensure_ascii=True,allow_nan=False).encode("ascii")

def strict_json(data):
    def pairs(items):
        result={}
        for key,value in items:
            require(key not in result,"duplicate_json_key")
            result[key]=value
        return result
    return json.loads(data,object_pairs_hook=pairs,parse_constant=lambda _: (_ for _ in ()).throw(Denied("json_constant")))

def sha(data):
    return hashlib.sha256(data).hexdigest()

def hex64(value):
    require(isinstance(value,str) and HEX64.fullmatch(value),"digest")
    return value

def identifier(value):
    require(isinstance(value,str) and str(uuid.UUID(value))==value,"uuid")
    return value

def exact(value,keys):
    require(type(value) is dict and set(value)==set(keys),"schema")
    return value

def b64(data):
    return base64.b64encode(data).decode("ascii")

def unb64(value,limit=MAX_FRAME):
    require(isinstance(value,str) and len(value)<=4*((limit+2)//3),"base64_size")
    data=base64.b64decode(value,validate=True)
    require(len(data)<=limit,"base64_size")
    return data

class Clock:
    def __init__(self):
        self.wall=time.time()
        self.mono=time.monotonic()
    def now(self):
        elapsed=time.monotonic()-self.mono
        require(elapsed>=0 and abs(time.time()-self.wall-elapsed)<=5,"clock_drift")
        return int(time.time())
CLOCK=Clock()

def remaining(deadline):
    n=deadline-time.monotonic()
    require(n>0,"deadline")
    return n

def recv_exact(sock,n,deadline):
    result=bytearray()
    while len(result)<n:
        sock.settimeout(remaining(deadline))
        part=sock.recv(min(65536,n-len(result)))
        require(bool(part),"ipc_eof")
        result.extend(part)
    return bytes(result)

def recv(sock,deadline):
    n=struct.unpack("!I",recv_exact(sock,4,deadline))[0]
    require(0<n<=MAX_FRAME,"ipc_size")
    return strict_json(recv_exact(sock,n,deadline))

def send(sock,value,deadline):
    data=canonical(value)
    require(0<len(data)<=MAX_FRAME,"ipc_size")
    sock.settimeout(remaining(deadline))
    sock.sendall(struct.pack("!I",len(data))+data)

def peer(sock):
    return struct.unpack("3i",sock.getsockopt(socket.SOL_SOCKET,socket.SO_PEERCRED,12))[1]

def call(service,op,payload=None,timeout=30):
    deadline=time.monotonic()+timeout
    nonce=str(uuid.uuid4())
    try:
        with socket.socket(socket.AF_UNIX) as sock:
            sock.settimeout(remaining(deadline))
            sock.connect("/ipc/"+service+"/rpc.sock")
            require(peer(sock)==UID[service],"ipc_server_identity")
            send(sock,{"nonce":nonce,"op":op,"payload":payload,"deadline":deadline},deadline)
            result=exact(recv(sock,deadline),{"nonce","ok","payload"})
        require(result["nonce"]==nonce and result["ok"] is True,"ipc_denied")
        return result["payload"]
    except Exception:
        raise Denied("ipc_unavailable_or_denied") from None

def serve_connection(sock,allowed,handler,timeout=950,identity=peer):
    nonce=None
    deadline=time.monotonic()+timeout
    try:
        uid=identity(sock)
        require(uid in allowed,"ipc_peer")
        request=exact(recv(sock,min(deadline,time.monotonic()+10)),{"nonce","op","payload","deadline"})
        require(type(request["deadline"]) in (int,float) and time.monotonic()<request["deadline"]<=deadline,"ipc_deadline")
        deadline=request["deadline"]
        nonce=identifier(request["nonce"])
        require(request["op"] in allowed[uid],"ipc_operation")
        def timeout_handler(*_):
            raise Denied("operation_deadline")
        previous=signal.signal(signal.SIGALRM,timeout_handler)
        signal.setitimer(signal.ITIMER_REAL,remaining(deadline))
        try:
            value=handler(request["op"],request["payload"],deadline)
        finally:
            signal.setitimer(signal.ITIMER_REAL,0)
            signal.signal(signal.SIGALRM,previous)
        send(sock,{"nonce":nonce,"ok":True,"payload":value},deadline)
    except Exception:
        try:
            send(sock,{"nonce":nonce,"ok":False,"payload":None},min(deadline,time.monotonic()+2))
        except Exception:
            pass

def serve(service,allowed,handler,tick=None):
    """One bounded request at a time; expiry tick is independent of scan service."""
    require(os.geteuid()==UID[service],"service_uid")
    p=Path("/ipc")/service/"rpc.sock"
    require(p.parent.stat().st_uid==os.geteuid(),"socket_directory")
    if p.exists():
        require(p.is_socket(),"socket_path")
        p.unlink()
    with socket.socket(socket.AF_UNIX) as s:
        s.bind(str(p));p.chmod(0o660);s.listen(16);s.settimeout(1)
        while True:
            if tick:
                tick()
            try:
                conn,_=s.accept()
            except TimeoutError:
                continue
            with conn:
                serve_connection(conn,allowed,handler)

def bounded(args,*,data=b"",cwd=None,env=None,timeout=30,limit=16*1024*1024,group=True):
    """Capped streaming stdout and hard elapsed deadline; no stderr or secret argv."""
    require(len(data)<=MAX_FRAME,"stdin_size")
    deadline=time.monotonic()+timeout
    with tempfile.TemporaryFile() as inp:
        inp.write(data);inp.seek(0)
        p=subprocess.Popen(args,stdin=inp,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,
                           cwd=cwd,env=SAFE_ENV if env is None else env,start_new_session=group)
        try:
            result=bytearray()
            with selectors.DefaultSelector() as sel:
                sel.register(p.stdout,selectors.EVENT_READ)
                while True:
                    require(bool(sel.select(remaining(deadline))),"process_timeout")
                    chunk=os.read(p.stdout.fileno(),65536)
                    if not chunk:
                        break
                    require(len(result)+len(chunk)<=limit,"process_output_limit")
                    result.extend(chunk)
            code=p.wait(timeout=remaining(deadline))
            return code,bytes(result)
        finally:
            # Outer scan-job supervisor kills even orphaned descendants in its group.
            try:
                if group:
                    os.killpg(p.pid,signal.SIGKILL)
                elif p.poll() is None:
                    p.kill()
            except ProcessLookupError:
                pass
            p.wait()
            p.stdout.close()

def openssl(args,data=b"",limit=4096):
    code,out=bounded(["openssl",*args],data=data,timeout=10,limit=limit)
    require(code==0,"signature_operation")
    return out

def sign(value,key):
    from auth import secure_file
    with tempfile.TemporaryDirectory() as d:
        path=Path(d)/"message"
        path.write_bytes(canonical(value))
        return b64(openssl(["pkeyutl","-sign","-rawin","-inkey",str(secure_file(key)),"-in",str(path)]))

def verify_signature(value,signature,key):
    with tempfile.TemporaryDirectory() as d:
        msg=Path(d)/"message";sig=Path(d)/"signature"
        msg.write_bytes(canonical(value));sig.write_bytes(unb64(signature,128))
        openssl(["pkeyutl","-verify","-rawin","-pubin","-inkey",str(key),"-in",str(msg),"-sigfile",str(sig)])

def connect(path):
    c=sqlite3.connect(path,timeout=5,isolation_level=None)
    c.execute("PRAGMA journal_mode=WAL")
    c.execute("PRAGMA synchronous=FULL")
    c.execute("PRAGMA busy_timeout=5000")
    return c

@contextlib.contextmanager
def tx(c):
    c.execute("BEGIN IMMEDIATE")
    try:
        yield
        c.execute("COMMIT")
    except BaseException:
        c.execute("ROLLBACK")
        raise

def init_state(path,role,generation):
    """Explicit offline initialization only. Never replace an existing journal."""
    hex64(generation)
    fd=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600);os.close(fd)
    c=connect(path)
    c.executescript("""CREATE TABLE identity(role TEXT NOT NULL,generation TEXT NOT NULL);
       CREATE TABLE health(id INTEGER PRIMARY KEY CHECK(id=1),state TEXT NOT NULL,
       started INTEGER NOT NULL,detail TEXT NOT NULL);
       CREATE TABLE deliveries(id TEXT PRIMARY KEY,digest TEXT UNIQUE NOT NULL,received INTEGER NOT NULL,
       mono REAL NOT NULL,event TEXT NOT NULL,state TEXT NOT NULL);
       CREATE TABLE attestations(id TEXT PRIMARY KEY,digest TEXT UNIQUE NOT NULL,
       body TEXT NOT NULL,signature TEXT NOT NULL,state TEXT NOT NULL,check_id INTEGER,
       dependency TEXT,expires INTEGER NOT NULL);
       CREATE TABLE intents(id TEXT PRIMARY KEY,kind TEXT NOT NULL,state TEXT NOT NULL,
       created INTEGER NOT NULL,detail TEXT NOT NULL);
       CREATE TABLE heartbeat(id INTEGER PRIMARY KEY CHECK(id=1),seen INTEGER NOT NULL);""")
    with tx(c):
        c.execute("INSERT INTO identity VALUES(?,?)",(role,generation))
        c.execute("INSERT INTO health VALUES(1,'ready',?,'initialized')",(CLOCK.now(),))
    c.close()

def state(path,role,generation):
    path=Path(path)
    require(path.is_file() and not path.is_symlink() and path.stat().st_uid==os.geteuid()
            and path.stat().st_mode & 0o077 == 0,"state_missing_or_permissions")
    c=connect(path)
    try:
        require(c.execute("PRAGMA quick_check").fetchone()==("ok",),"state_integrity")
        require(c.execute("SELECT role,generation FROM identity").fetchall()==[(role,generation)],"state_identity")
        return c
    except BaseException:
        c.close()
        raise

def ready(c):
    require(c.execute("SELECT state FROM health WHERE id=1").fetchone()==("ready",),"authority_quarantined")

def quarantine(c,detail):
    with tx(c):
        c.execute("UPDATE health SET state='quarantine',detail=? WHERE id=1",(detail,))

def startup(c):
    if (c.execute("SELECT 1 FROM intents WHERE state='pending' LIMIT 1").fetchone()
        or c.execute("SELECT 1 FROM attestations WHERE state='pending' LIMIT 1").fetchone()):
        quarantine(c,"uncertain_intent")
    last=c.execute("SELECT max(t) FROM (SELECT started AS t FROM health UNION ALL SELECT received FROM deliveries UNION ALL SELECT created FROM intents UNION ALL SELECT seen FROM heartbeat)").fetchone()[0]
    if last is not None and CLOCK.now()+5<last:
        quarantine(c,"clock_rollback")
    # Running jobs cannot be replayed automatically.
    with tx(c):
        c.execute("UPDATE deliveries SET state='interrupted' WHERE state='running'")

@contextlib.contextmanager
def intent(c,kind,detail):
    ready(c)
    journal_bound(c,"intents")
    ident=str(uuid.uuid4())
    with tx(c):
        c.execute("INSERT INTO intents VALUES(?,?,'pending',?,?)",(ident,kind,CLOCK.now(),detail))
    try:
        yield ident
    except BaseException:
        quarantine(c,"uncertain_"+kind)
        raise
    else:
        with tx(c):
            c.execute("UPDATE intents SET state='complete' WHERE id=?",(ident,))

def journal_bound(c,table):
    require(table in {"deliveries","attestations","intents"},"table")
    require(c.execute("SELECT count(*) FROM "+table).fetchone()[0]<MAX_ROWS,"journal_capacity")
