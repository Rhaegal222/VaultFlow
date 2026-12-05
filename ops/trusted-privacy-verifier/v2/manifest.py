"""Signed release identity. Owner trust root is outside repository and image."""
import os
from pathlib import Path
import re
import sys
import time
from auth import require, SAFE_ENV
from events import oid
from v2.core import canonical,sha,strict_json,verify_signature,exact,hex64,ROOT,bounded

IMAGE=re.compile(r"[A-Za-z0-9][A-Za-z0-9._:/-]*@sha256:[a-f0-9]{64}\Z")
RUNTIME=["auth.py","events.py","gitops.py","scanner.py",
         "policy/git_content_audit.py","policy/prevent_private_paths.py","policy/private_submodule_policy.py"]

def package_digest(root=ROOT):
    paths=RUNTIME+sorted(str(p.relative_to(root)) for p in (root/"v2").glob("*.py"))
    data={name:sha((root/name).read_bytes()) for name in paths}
    return sha(canonical(data))

def image_ref(value):
    require(isinstance(value,str) and IMAGE.fullmatch(value),"immutable_image_required")
    return value

def validate(body):
    exact(body,{"schema","generation","package","policy","main","image","base_image",
                "config","sbom","vulnerability_report","apt_inventory","scanner_key","publish"})
    require(body["schema"]==2 and type(body["publish"]) is bool,"manifest_schema")
    for name in ("generation","package","policy","config","sbom","vulnerability_report","apt_inventory","scanner_key"):
        hex64(body[name])
    oid(body["main"])
    image_ref(body["image"]);image_ref(body["base_image"])
    return body

def policy_digest(root=ROOT):
    import scanner
    # Original P0 pin verification; no candidate-provided files imported.
    scanner.package()
    return sha(canonical({k:sha((root/"policy"/k).read_bytes()) for k in scanner.PINS}))

def load(directory="/release",root=ROOT,runtime=True):
    directory=Path(directory)
    raw=(directory/"manifest.json").read_bytes()
    require(len(raw)<=32768,"manifest_size")
    envelope=exact(strict_json(raw),{"body","signature"})
    body=validate(envelope["body"])
    verify_signature(body,envelope["signature"],directory/"owner.pub")
    require(body["package"]==package_digest(root) and body["policy"]==policy_digest(root),"package_identity")
    require(sha((directory/"scanner.pub").read_bytes())==body["scanner_key"],"scanner_key_pin")
    if runtime:
        require(sha((root/"apt-inventory.txt").read_bytes())==body["apt_inventory"] and
                (root/"build-base.txt").read_text().strip()==body["base_image"],"runtime_build_identity")
    require(body["image"]==os.environ.get("VERIFIER_IMAGE"),"runtime_image_pin")
    require(body["publish"]==(os.environ.get("PUBLISH_CHECKS","0")=="1"),"publication_pin")
    return body

def preflight(directory,config,sbom,vuln,inventory):
    """Host-side verification. Does not start containers or change any settings."""
    body=load(directory,runtime=False)
    for path,key in ((config,"config"),(sbom,"sbom"),(vuln,"vulnerability_report"),(inventory,"apt_inventory")):
        require(sha(Path(path).read_bytes())==body[key],"release_artifact_mismatch")
    report=exact(strict_json(Path(vuln).read_bytes()),{"image","generated_at","critical","high","tool","raw_report_sha256"})
    require(report["image"]==body["image"] and type(report["generated_at"]) is int and
            0<=int(time.time())-report["generated_at"]<=7*86400 and
            type(report["critical"]) is int and type(report["high"]) is int and
            report["critical"]==report["high"]==0 and isinstance(report["tool"],str) and bool(report["tool"]),"vulnerability_admission")
    hex64(report["raw_report_sha256"])
    sbom_doc=strict_json(Path(sbom).read_bytes())
    require(type(sbom_doc) is dict and (bool(sbom_doc.get("spdxVersion")) or sbom_doc.get("bomFormat")=="CycloneDX"),"sbom_format")
    cfg=strict_json(Path(config).read_bytes())
    services=cfg["services"]
    require(set(services)=={"broker","intake","scanner","metadata","publisher","watchdog"},"service_set")
    from v2.core import UID
    for name,s in services.items():
        require(s["image"]==body["image"] and s["user"]==str(UID["publisher" if name=="watchdog" else name])+":12100"
                and s.get("read_only") is True and "ALL" in s.get("cap_drop",[])
                and not s.get("privileged",False) and not s.get("pid") and not s.get("ipc"),"service_configuration")
    require(all(not s.get("ports") for n,s in services.items() if n!="broker"),"unexpected_port")
    expected_secrets={"broker":set(),"intake":{"webhook_secret"},"scanner":{"scanner_key"},
                      "metadata":{"metadata_app_key"},"publisher":{"checks_app_key"},"watchdog":set()}
    expected_mounts={
      "broker":{"/release":True,"/ipc/intake":True},
      "intake":{"/release":True,"/state":False,"/replay":False,"/ipc/intake":False,"/ipc/scanner":True,"/ipc/publisher":True},
      "scanner":{"/release":True,"/objects":False,"/ipc/scanner":False,"/ipc/metadata":True},
      "metadata":{"/release":True,"/state":False,"/ipc/metadata":False},
      "publisher":{"/release":True,"/state":False,"/ipc/publisher":False,"/ipc/scanner":True,"/ipc/metadata":True},
      "watchdog":{"/release":True,"/state":False}}
    for name,s in services.items():
        secrets={x if isinstance(x,str) else x["source"] for x in s.get("secrets",[])}
        require(secrets==expected_secrets[name],"secret_domain")
        mounts=s.get("volumes",[])
        require(all(m.get("type")=="bind" for m in mounts),"mount_type")
        require({m["target"]:bool(m.get("read_only",False)) for m in mounts}==expected_mounts[name]
                and len(mounts)==len(expected_mounts[name]),"mount_domain")
    require(services["intake"].get("network_mode")=="none" and services["watchdog"].get("network_mode")=="none"
            and cfg["networks"]["ingress"].get("internal") is True,"network_boundary")
    rw={}
    for name,s in services.items():
        for m in s.get("volumes",[]):
            if not m.get("read_only"):
                source=str(Path(m["source"]).resolve())
                require(source not in rw or {rw[source],name}=={"publisher","watchdog"},"shared_writable_mount")
                rw[source]=name
    # Ancestor/descendant aliases are also disallowed between writable domains.
    for a in rw:
        for b in rw:
            if a!=b:require(not Path(a).is_relative_to(Path(b)),"nested_writable_mount")
    code,data=bounded(["docker","image","inspect",body["image"]],timeout=30,limit=2*1024*1024)
    require(code==0,"image_missing")
    inspected=strict_json(data)
    require(len(inspected)==1 and body["image"] in inspected[0].get("RepoDigests",[]),"image_digest")
    print("signed_release_and_local_image_verified=1")

if __name__=="__main__":
    try:
        if sys.argv[1:]==["digest"]:
            print(package_digest(),policy_digest())
        elif len(sys.argv)==7 and sys.argv[1]=="preflight":
            preflight(*sys.argv[2:])
        else:
            raise ValueError()
    except Exception:
        print("release_verification_denied",file=sys.stderr);sys.exit(2)
