"""Explicit, signed, offline-authorized recovery; never retries a lost mutation."""
import os
import time
from pathlib import Path
from auth import require,api,PUBLIC
from v2.core import (CLOCK,canonical,strict_json,exact,identifier,verify_signature,tx,
                     quarantine,ready,intent)
from v2.authority import lease
from v2.publisher import head,context,external,APP_ID,utc

def authorization(raw,release,role,c):
    envelope=exact(strict_json(raw),{"body","signature"})
    body=exact(envelope["body"],{"role","generation","nonce","issued","expires","acknowledge_revocation_and_custody"})
    verify_signature(body,envelope["signature"],"/release/owner.pub")
    require(body["role"]==role and body["generation"]==release["generation"] and
            body["acknowledge_revocation_and_custody"] is True,"recovery_scope")
    identifier(body["nonce"])
    now=CLOCK.now()
    require(type(body["issued"]) is int and type(body["expires"]) is int and
            body["issued"]<=now<body["expires"] and body["expires"]-body["issued"]<=600,"recovery_age")
    last=c.execute("SELECT max(created) FROM intents WHERE state='pending'").fetchone()[0]
    # Conservative wait from uncertain operation; owner attests token custody
    # and revocation as well. A signed acknowledgement is not proof from GitHub.
    require(last is None or (now-last>=7200 and body["issued"]>=last+7200),"uncertain_lease_wait")
    require(c.execute("SELECT state FROM health WHERE id=1").fetchone()==("quarantine",),"not_quarantined")
    require(c.execute("SELECT 1 FROM intents WHERE id=?",(body["nonce"],)).fetchone() is None,"recovery_replay")
    return body

def reconcile(c,release,role,app,raw):
    body=authorization(raw,release,role,c)
    nonce=body["nonce"]
    with tx(c):
        c.execute("INSERT INTO intents VALUES(?, 'owner_recovery','pending',?,?)",(nonce,CLOCK.now(),role))
        c.execute("UPDATE health SET state='ready',detail='offline_recovery' WHERE id=1")
    try:
        if role=="publisher":
            rows=c.execute("SELECT id,body,check_id FROM attestations WHERE state IN ('pending','success','invalidating')").fetchall()
            remote_rows=[]
            for ident,raw_body,cid in rows:
                may_have_remote=(cid is not None or c.execute(
                    "SELECT 1 FROM intents WHERE detail=? AND kind IN ('check_create','check_complete','check_invalidate','recovery_invalidate') LIMIT 1",
                    (ident,)).fetchone() is not None)
                if may_have_remote:remote_rows.append((ident,raw_body,cid))
            require(not remote_rows or release["publish"],"published_recovery_requires_authorization")
            if remote_rows:
                with lease(c,app,"owner_reconcile") as token:
                    for ident,raw_body,cid in remote_rows:
                        att=strict_json(raw_body)
                        listing=api("GET","/repos/"+PUBLIC+"/commits/"+head(att)+"/check-runs?filter=all&per_page=100",token)
                        require(type(listing.get("total_count")) is int and listing["total_count"]<=100
                                and len(listing["check_runs"])==listing["total_count"],"recovery_listing")
                        matches=[x for x in listing["check_runs"] if x.get("app",{}).get("id")==APP_ID
                                 and x.get("name")==context(att) and x.get("external_id")==ident
                                 and x.get("head_sha")==head(att)]
                        require(cid is None or any(x.get("id")==cid for x in matches),"recovery_missing_check")
                        for obj in matches:
                            require(type(obj.get("id")) is int,"recovery_check_id")
                            with intent(c,"recovery_invalidate",ident):
                                result=api("PATCH","/repos/"+PUBLIC+"/check-runs/"+str(obj["id"]),token,
                                    {"status":"completed","conclusion":"failure","completed_at":utc(),
                                     "output":{"title":"Trusted Privacy recovery invalidation","summary":"Fresh evidence required."}})
                                require(result.get("id")==obj["id"] and result.get("head_sha")==head(att)
                                        and result.get("name")==context(att) and result.get("external_id")==ident
                                        and result.get("app",{}).get("id")==APP_ID
                                        and result.get("status")=="completed" and result.get("conclusion")=="failure","recovery_readback")
            with tx(c):
                c.execute("UPDATE attestations SET state='invalidated' WHERE state IN ('pending','success','invalidating')")
        with tx(c):
            c.execute("UPDATE intents SET state='abandoned_after_owner_recovery' WHERE state='pending' AND id!=?",(nonce,))
            c.execute("UPDATE intents SET state='complete' WHERE id=?",(nonce,))
            c.execute("UPDATE health SET state='ready',detail='reconciled' WHERE id=1")
    except BaseException:
        quarantine(c,"recovery_uncertain")
        raise
