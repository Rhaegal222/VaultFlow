"""Controlled-merge admission client. No merge credentials or merge action."""
import sys
import time
import uuid
from v2.core import call,strict_json,exact,CLOCK,canonical
from v2.remote import event_schema
from auth import require
from events import oid

def admit(request,rpc=call,clock=CLOCK):
    exact(request,{"id","event","tree"})
    event_schema(request["event"]);oid(request["tree"])
    nonce=str(uuid.uuid4())
    start=time.monotonic()
    result=rpc("publisher","admit",dict(request,nonce=nonce),timeout=120)
    require(result=={"admitted":True,"nonce":nonce,"id":request["id"],
                     "event":request["event"],"tree":request["tree"],"checked_at":result.get("checked_at")}
            and type(result["checked_at"]) is int and 0<=clock.now()-result["checked_at"]<=5
            and time.monotonic()-start<=120,"admission_denied")
    return result

def controlled_action(request,action,rpc=call,clock=CLOCK):
    """Integration point for the exclusive INT-01 merge actor. No action on
    unavailable/expired/ambiguous evidence. This module has no merge credential."""
    require(callable(action),"controlled_action")
    evidence=admit(request,rpc,clock)
    require(0<=clock.now()-evidence["checked_at"]<=5,"admission_expired")
    return action(evidence)

if __name__=="__main__":
    try:
        from v2.core import UID
        import os
        from v2.manifest import load
        require(os.geteuid()==UID["gate"],"gate_uid")
        require(load()["publish"],"gate_disabled")
        request=strict_json(sys.stdin.buffer.read(32769))
        sys.stdout.buffer.write(canonical(admit(request))+b"\n")
    except BaseException:
        print("merge_admission_denied",file=sys.stderr);sys.exit(2)
