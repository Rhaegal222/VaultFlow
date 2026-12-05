"""Separate GitHub App authorities, durable uncertainty quarantine, no token IPC."""
import contextlib
from pathlib import Path
from auth import App, PUBLIC, PUBLIC_ID, PRIVATE, PRIVATE_ID, require
from v2.core import ready,intent,journal_bound,CLOCK,quarantine,identifier,exact

def app_for(role):
    if role=="metadata":
        return App(6073408,189385731,PRIVATE_ID,PRIVATE,{"metadata":"read"},
                   "/run/secrets/metadata_app_key")
    require(role=="publisher","authority_role")
    return App(6073422,189385843,PUBLIC_ID,PUBLIC,
               {"metadata":"read","pull_requests":"read","checks":"write"},
               "/run/secrets/checks_app_key")

@contextlib.contextmanager
def lease(c,app,detail):
    """Intent commits before mint. Lost response or uncertain revoke quarantines
    the authority; no subsequent issuance until independent owner recovery."""
    journal_bound(c,"intents")
    with intent(c,"lease",detail):
        with app.token() as token:
            yield token

def metadata_handler(c,app,operation,payload,deadline):
    ready(c);CLOCK.now()
    if operation=="health":
        require(payload is None,"health_payload")
        return {"ready":True}
    require(operation=="verify","metadata_operation")
    exact(payload,{"delivery"});identifier(payload["delivery"])
    # Scope and repository metadata are verified by App.token on every call.
    # No key or token leaves this authority, including on failure.
    with lease(c,app,"metadata_verify"):
        pass
    return {"private":True}
