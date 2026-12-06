"""Credential-limited scanner on a Unix socket, no App keys or DB mounted."""
import hashlib
import json
import os
from pathlib import Path
import re
import signal
import socketserver
import subprocess
import sys
from auth import SAFE_ENV, require, Denied
from events import oid

ROOT=Path(__file__).resolve().parent
POLICY=ROOT/"policy"
PINS={"prevent_private_paths.py":"a65d70974b781a2627041efe6fabecde916dbd0f",
      "private_submodule_policy.py":"a5e6056b71746432cf28b2c2152db7156c1af813",
      "git_content_audit.py":"6b793610ce94aa35163f42acf448b860d4e74489"}
TOKEN_ENV="VAULTFLOW_PRIVATE_REPO_METADATA_TOKEN"
FIELDS={"admitted_private_gitlink_versions","intermediate_history_checked",
        "introduced_commits_checked","changed_blobs_checked","changed_entries_checked",
        "new_risky_paths","new_risky_content_flags"}

def package():
    for name,pin in PINS.items():
        data=(POLICY/name).read_bytes()
        require(hashlib.sha1(("blob "+str(len(data))+"\0").encode()+data).hexdigest()==pin,
                "policy_integrity")
    # Bind the deployment to a reviewed executable package, not just scanner files.
    digest=hashlib.sha256()
    for path in sorted(list(ROOT.glob("*.py"))+list(POLICY.glob("*.py"))):
        digest.update(str(path.relative_to(ROOT)).encode()+b"\0"+path.read_bytes()+b"\0")
    return digest.hexdigest()

def validate_output(raw, code, expected):
    require(len(raw)<=16384,"scanner_output")
    values={}
    for line in raw.decode("ascii").splitlines():
        require(re.fullmatch(r"[a-z_]+=[0-9]{1,12}",line),"scanner_output")
        k,v=line.split("=")
        require(k not in values and (k in FIELDS or k.startswith("blocked_")),"scanner_field")
        values[k]=int(v)
    # Counter omits zero introduced commits and changed counts in some cases.
    if expected==0:
        values.setdefault("introduced_commits_checked",0)
    require(FIELDS<=values.keys(),"scanner_coverage")
    require(values["intermediate_history_checked"]==1 and
            values["introduced_commits_checked"]==expected,"scanner_range")
    require(code==0 and values["new_risky_paths"]==0 and
            values["new_risky_content_flags"]==0 and
            not any(k.startswith("blocked_") for k in values),"privacy_denied")
    require(0<=values["admitted_private_gitlink_versions"]<=4,"admission_count")
    return values

def run_scan(store, spec, token):
    env=dict(SAFE_ENV)
    env[TOKEN_ENV]=token
    env["PYTHONDONTWRITEBYTECODE"]="1"
    proc=subprocess.Popen([sys.executable,"-E","-s","-B",
        str(POLICY/"prevent_private_paths.py"),oid(spec["base"]),oid(spec["head"])],
        cwd=store,env=env,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,start_new_session=True)
    try:
        out,_=proc.communicate(timeout=720)
    except BaseException:
        os.killpg(proc.pid,signal.SIGKILL)
        proc.wait()
        raise Denied("scanner_timeout") from None
    values=validate_output(out,proc.returncode,spec["commits"])
    require(values["admitted_private_gitlink_versions"]>=spec["min_admitted"],"admitted_coverage")
    return values

def scan(request):
    require(request["package"]==package(),"package_mismatch")
    name=request["store"]
    require(isinstance(name,str) and re.fullmatch(r"job-[0-9a-f]{32}",name),"store_name")
    store=Path("/objects")/name
    require(store.is_dir() and not store.is_symlink() and (store/"HEAD").is_file(),"store_invalid")
    token=request["token"]
    require(isinstance(token,str) and 1<=len(token)<=4096 and
            all(33<=ord(c)<=126 for c in token),"credential_format")
    ranges=request["ranges"]
    require(isinstance(ranges,list) and 1<=len(ranges)<=2,"range_count")
    for spec in ranges:
        require(type(spec["commits"]) is int and 0<=spec["commits"]<=100000 and
                type(spec["min_admitted"]) is int and 0<=spec["min_admitted"]<=4,"range_bound")
    return {"ok":True,"ranges":[run_scan(store,s,token) for s in ranges]}

class Handler(socketserver.StreamRequestHandler):
    def handle(self):
        try:
            self.request.settimeout(10)
            raw=self.rfile.readline(32769)
            require(len(raw)<=32768 and raw.endswith(b"\n"),"request_size")
            result=scan(json.loads(raw))
        except Exception:
            result={"ok":False}
        try:
            self.wfile.write(json.dumps(result,separators=(",",":")).encode()+b"\n")
        except Exception:
            pass

if __name__=="__main__":
    package()
    p=Path("/channel/scan.sock")
    if p.exists():
        p.unlink()
    os.umask(0o077)
    with socketserver.UnixStreamServer(str(p),Handler) as server:
        server.serve_forever()
