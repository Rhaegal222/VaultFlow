"""GitHub App authentication. No network or credential use at import."""
import base64
import contextlib
import datetime as dt
import json
import os
from pathlib import Path
import subprocess
import stat
import time
import urllib.request

API = "https://api.github.com"
PUBLIC = "Rhaegal222/VaultFlow"
PUBLIC_ID = 1120607062
PRIVATE = "Rhaegal222/VaultFlow-Personal"
PRIVATE_ID = 1406474711
SAFE_ENV = {"PATH": "/usr/bin:/bin:/usr/local/bin", "LANG": "C.UTF-8",
            "HOME": "/tmp", "GIT_CONFIG_NOSYSTEM": "1",
            "GIT_CONFIG_GLOBAL": "/dev/null", "GIT_NO_REPLACE_OBJECTS": "1",
            "GIT_TERMINAL_PROMPT": "0", "GIT_CONFIG_COUNT": "0"}

class Denied(Exception):
    """Fixed messages only. Never stringify a remote exception."""

def require(ok, code):
    if not ok:
        raise Denied(code)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        raise Denied("api_redirect")

def api(method, path, credential, body=None, status=200):
    require(path.startswith("/") and not path.startswith("//") and
            "\r" not in path and "\n" not in path, "api_path")
    req = urllib.request.Request(API + path, method=method,
        data=None if body is None else json.dumps(body).encode(),
        headers={"Authorization": "Bearer " + credential,
                 "Accept": "application/vnd.github+json",
                 "X-GitHub-Api-Version": "2022-11-28",
                 "User-Agent": "VaultFlow-Trusted-Privacy-Verifier",
                 "Content-Type": "application/json"})
    try:
        opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect())
        with opener.open(req, timeout=15) as response:
            require(response.status == status and response.geturl() == req.full_url, "api_status")
            data = response.read(1048577)
        require(len(data) <= 1048576, "api_size")
        return json.loads(data) if data else None
    except Exception:
        raise Denied("api_unavailable") from None

def b64(data):
    return base64.urlsafe_b64encode(data).rstrip(b"=")

def secure_file(path):
    path=Path(path)
    info=path.lstat()
    require(stat.S_ISREG(info.st_mode) and info.st_uid==os.geteuid()
            and info.st_mode & 0o077 == 0,"secret_file_permissions")
    return path

def jwt(app_id, key):
    key=secure_file(key)
    now = int(time.time())
    unsigned = b".".join([b64(b'{"alg":"RS256","typ":"JWT"}'),
        b64(json.dumps({"iat":now-30,"exp":now+480,"iss":str(app_id)},
                       separators=(",",":")).encode())])
    try:
        sig = subprocess.run(["openssl","dgst","-sha256","-sign",str(key)],
            input=unsigned, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
            env=SAFE_ENV, timeout=10, check=True).stdout
        return (unsigned + b"." + b64(sig)).decode("ascii")
    except Exception:
        raise Denied("app_signing") from None

class App:
    def __init__(self, app_id, installation, repo_id, repo_name, permissions, key):
        self.app_id, self.installation = app_id, installation
        self.repo_id, self.repo_name, self.permissions = repo_id, repo_name, permissions
        self.key = Path(key)

    def verify_installation(self, auth):
        app = api("GET", "/app", auth)
        require(app.get("id") == self.app_id and app.get("permissions") == self.permissions,
                "app_identity_or_permissions")
        install = api("GET", "/app/installations/" + str(self.installation), auth)
        require(install.get("id") == self.installation and install.get("app_id") == self.app_id
                and install.get("permissions") == self.permissions
                and install.get("repository_selection") == "selected"
                and "suspended_at" in install and install["suspended_at"] is None,
                "installation_identity_or_permissions")

    @contextlib.contextmanager
    def token(self):
        token = None
        try:
            auth = jwt(self.app_id, self.key)
            self.verify_installation(auth)
            result = api("POST", "/app/installations/" + str(self.installation) + "/access_tokens",
                         auth, {"repository_ids":[self.repo_id],"permissions":self.permissions}, 201)
            token = result.get("token")
            require(isinstance(token,str) and 1 <= len(token) <= 4096 and
                    all(33 <= ord(c) <= 126 for c in token), "token_format")
            require(result.get("permissions") == self.permissions, "token_permissions")
            expires = dt.datetime.fromisoformat(result["expires_at"].replace("Z","+00:00"))
            seconds = (expires - dt.datetime.now(dt.timezone.utc)).total_seconds()
            require(1800 <= seconds <= 3900, "token_expiry")
            repos = api("GET", "/installation/repositories?per_page=100", token)
            rows = repos.get("repositories",[])
            require(repos.get("total_count") == 1 and len(rows) == 1 and
                    rows[0].get("id") == self.repo_id and rows[0].get("full_name") == self.repo_name,
                    "token_repository_scope")
            repo = api("GET", "/repos/" + self.repo_name, token)
            expected_private = self.repo_id == PRIVATE_ID
            require(repo.get("id")==self.repo_id and repo.get("full_name")==self.repo_name
                    and repo.get("private") is expected_private
                    and repo.get("visibility")==("private" if expected_private else "public"),
                    "repository_identity_or_visibility")
            yield token
        finally:
            # Even a permission/identity failure after issuance revokes the token.
            if isinstance(token,str) and token and len(token)<=4096 and all(33<=ord(c)<=126 for c in token):
                api("DELETE","/installation/token",token,status=204)

def apps():
    return (App(6073408,189385731,PRIVATE_ID,PRIVATE,{"metadata":"read"},
                "/run/secrets/metadata_app_key"),
            App(6073422,189385843,PUBLIC_ID,PUBLIC,
                {"metadata":"read","pull_requests":"read","checks":"write"},
                "/run/secrets/checks_app_key"))
