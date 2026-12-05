"""Production entrypoints. Legacy worker/broker are not used by Compose."""
import os
from pathlib import Path
import sys
import time
import threading
import fcntl
from auth import require,secure_file
from v2.core import (UID,CLOCK,serve,state,init_state,startup,ready,tx,call,identifier,
                    exact,canonical,quarantine)
from v2.manifest import load
from v2.authority import app_for,metadata_handler,lease
from v2.publisher import Publisher
from v2.intake import ingest,pump,init_replay,replay_db,verify_replay
from v2.attest import scan,cleanup_objects

def journal(role,release):
    return state("/state/"+role+".sqlite3",role,release["generation"])

def exclusive(name):
    fd=open("/state/"+name+".lock","a")
    fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
    return fd

def watchdog(release):
    # Runs separately from scanner/publisher API calls. Own trusted publisher
    # state domain, no signing key; local invalidation cannot be delayed by scan.
    c=journal("publisher",release)
    lock=exclusive("watchdog")
    while True:
        now=CLOCK.now()
        with tx(c):
            c.execute("UPDATE attestations SET state='invalidating' WHERE state='success' AND expires<=?",(now,))
            c.execute("""UPDATE attestations SET state='invalidating' WHERE state='success'
                           AND dependency IN (SELECT id FROM attestations WHERE state!='success')""")
            c.execute("INSERT INTO heartbeat(id,seen) VALUES(1,?) ON CONFLICT(id) DO UPDATE SET seen=excluded.seen",(now,))
        time.sleep(2)

def worker_loop(release):
    c=journal("intake",release)
    ledger=replay_db("/replay/tombstones.sqlite3",release["generation"])
    try:
        while True:
            pump(c,ledger);time.sleep(1)
    except BaseException:
        quarantine(c,"intake_worker_failed")
        os._exit(2)

def service(role,release):
    require(role in UID and os.geteuid()==UID[role],"service_identity")
    if role=="broker":
        from v2.ingress import run
        return run()
    if role=="scanner":
        lock=open("/objects/.scanner.lock","a")
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        cleanup_objects()
        def handle(op,payload,deadline):
            if op=="health":
                require(payload is None,"health_payload");CLOCK.now()
                return {"ready":True}
            require(op=="scan","scanner_operation")
            try:
                return scan(payload,release,deadline)
            finally:
                cleanup_objects()
        return serve(role,{UID["intake"]:{"scan"},UID["publisher"]:{"health"}},handle)
    c=journal(role,release)
    lock=exclusive(role)
    startup(c);ready(c)
    if role=="metadata":
        app=app_for(role)
        return serve(role,{UID["scanner"]:{"verify"},UID["publisher"]:{"health","verify"}},
                     lambda op,payload,deadline:metadata_handler(c,app,op,payload,deadline))
    if role=="publisher":
        app=app_for(role)
        pub=Publisher(c,release,app)
        return serve(role,{UID["intake"]:{"submit"},UID["gate"]:{"admit","health"}},pub.handle,tick=pub.tick)
    require(role=="intake","service_role")
    ledger=replay_db("/replay/tombstones.sqlite3",release["generation"])
    verify_replay(c,ledger)
    secret=secure_file("/run/secrets/webhook_secret").read_bytes().strip()
    require(len(secret)>=32,"webhook_secret")
    thread=threading.Thread(target=worker_loop,args=(release,),daemon=True);thread.start()
    def handle(op,payload,deadline):
        ready(c);require(thread.is_alive() and op=="ingest","intake_health")
        return ingest(c,payload,secret,ledger=ledger)
    return serve(role,{UID["broker"]:{"ingest"}},handle)

def main(args):
    os.umask(0o007)
    release=load()
    if args==["watchdog"]:
        require(os.geteuid()==UID["publisher"],"watchdog_uid")
        return watchdog(release)
    if len(args)==2 and args[0]=="init":
        role=args[1]
        require(role in {"intake","metadata","publisher"} and os.geteuid()==UID[role]
                and not release["publish"],"init_scope")
        if role=="intake":init_replay("/replay/tombstones.sqlite3",release["generation"])
        init_state("/state/"+role+".sqlite3",role,release["generation"])
        print("journal_initialized="+role);return
    if args==["qualify"]:
        require(os.geteuid()==UID["intake"] and not release["publish"],"operator_dry_scope")
        lock=exclusive("intake")
        c=journal("intake",release);startup(c);ready(c)
        ledger=replay_db("/replay/tombstones.sqlite3",release["generation"]);verify_replay(c,ledger)
        from v2.core import strict_json
        from v2.intake import operator_qualify
        result=operator_qualify(c,ledger,release,strict_json(sys.stdin.buffer.read(32769)))
        sys.stdout.buffer.write(canonical(result)+b"\n");return
    if len(args)==2 and args[0]=="recover":
        role=args[1]
        require(role in {"metadata","publisher"} and os.geteuid()==UID[role],"recover_scope")
        lock=exclusive(role)
        c=journal(role,release);startup(c)
        from v2.recovery import reconcile
        reconcile(c,release,role,app_for(role),sys.stdin.buffer.read(32769))
        print("recovery_completed="+role);return
    if len(args)==2 and args[0]=="provision":
        role=args[1]
        require(role in {"metadata","publisher"} and os.geteuid()==UID[role]
                and not release["publish"],"provision_scope")
        lock=exclusive(role)
        c=journal(role,release);startup(c);ready(c)
        with lease(c,app_for(role),"owner_provision"):
            pass
        print("scope_verified="+role);return
    require(len(args)==1,"service_command")
    service(args[0],release)

if __name__=="__main__":
    try:main(sys.argv[1:])
    except BaseException:
        print("trusted_service_denied",file=sys.stderr);sys.exit(2)
