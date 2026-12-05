#!/usr/bin/env python3
"""Finite startup diagnosis only. Not an ingress or merge qualification."""
import json
import re
import secrets
import subprocess
import sys
import time

from recovery_ingress_smoke import (lifecycle, named_ids, inspect_owned,
                                    inspect_topology, inspect_fields, witness,
                                    oci_causes)

def check_image(image):
    fields = [".Id", ".Config.Entrypoint", ".Config.Cmd", ".Config.WorkingDir", ".Config.User"]
    fmt = "\n".join("{{json " + field + "}}" for field in fields)
    raw = lifecycle(["docker", "image", "inspect", "--format", fmt, image], "image_config")
    identity, entry, cmd, workdir, user = [json.loads(line) for line in raw.splitlines()]
    result = dict(image_exact=identity == image,
                  entrypoint_expected=entry == ["docker-php-entrypoint"],
                  cmd_expected=cmd == ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"],
                  workdir_expected=workdir == "/var/www/html",
                  root_default=user in ("", "0", "root"))
    witness("image_config", **result)
    if not all(result.values()):
        raise RuntimeError("image config mismatch")


# The shell control shares exactly the ingress runtime limits and environment,
# except for its executable. No request or application credentials are real.
PROBE = r'''
test -x /usr/local/bin/docker-php-entrypoint || exit 11
test -x /usr/bin/supervisord || exit 12
test -x /usr/sbin/nginx || exit 13
test -x /usr/local/sbin/php-fpm || exit 14
test -r /etc/supervisord.conf || exit 15
test -d /var/log/supervisor && test -w /var/log/supervisor || exit 16
test -d /var/run && test -w /var/run || exit 17
/usr/sbin/nginx -t -e /dev/null -c /var/www/html/docker/nginx-main.conf >/dev/null 2>&1 || exit 18
/usr/local/sbin/php-fpm -t -y /var/www/html/docker/php-fpm-safe.conf >/dev/null 2>&1 || exit 19
exit 0
'''

def probe(image, mode):
    name = "vf-oci-" + secrets.token_hex(12)
    lease = secrets.token_hex(24)
    cid = None
    attempted = False
    acknowledged = False
    stage = "preflight"
    ok = False
    clean = False
    try:
        if named_ids(name, mode + "_preflight"):
            raise RuntimeError("occupied")
        attempted = True
        stage = "create"
        args = ["docker", "create", "--pull", "never", "--name", name,
                "--label", "org.vaultflow.ingress-lease=" + lease,
                "--network", "none", "--log-driver", "local",
                "--log-opt", "max-size=4m", "--log-opt", "max-file=1",
                "--memory", "768m", "--pids-limit", "128",
                "-e", "APP_ENV=testing", "-e", "APP_DEBUG=false",
                "-e", "APP_KEY=base64:" + __import__("base64").b64encode(secrets.token_bytes(32)).decode(),
                "-e", "APP_URL=https://recovery.example.test",
                "-e", "DB_CONNECTION=pgsql", "-e", "DB_HOST=127.0.0.1",
                "-e", "DB_PORT=1", "-e", "DB_DATABASE=vaultflow_test",
                "-e", "DB_USERNAME=vaultflow_test",
                "-e", "DB_PASSWORD=vfprobe" + secrets.token_hex(16),
                "-e", "CACHE_STORE=array", "-e", "SESSION_DRIVER=array",
                "-e", "MAIL_MAILER=array", "-e", "QUEUE_CONNECTION=sync"]
        if mode == "shell":
            args += ["--entrypoint", "/bin/sh", image, "-c", PROBE]
        elif mode == "entrypoint":
            args += [image, "/bin/true"]
        else:
            args += [image]
        raw = lifecycle(args, mode + "_create")
        candidate = raw.decode("ascii").strip()
        if not re.fullmatch(r"[0-9a-f]{64}", candidate):
            raise RuntimeError("bad identity")
        inspect_owned(candidate, name, lease, mode + "_ownership")
        cid = candidate
        acknowledged = True
        stage = "topology"
        inspect_topology(cid, image)
        stage = "start"
        try:
            lifecycle(["docker", "start", cid], mode + "_start")
        except Exception:
            # State.Error may add context absent from CLI stderr. Never emit it.
            error, status, code, oom = inspect_fields(
                cid, [".State.Error", ".State.Status", ".State.ExitCode", ".State.OOMKilled"], mode + "_state")
            witness(mode + "_state", causes=oci_causes(error.encode() if isinstance(error, str) else b""),
                    status=status if status in ("created", "running", "exited", "dead", "restarting", "paused", "removing") else "unknown",
                    exit_code=code if type(code) is int and 0 <= code <= 255 else -1, oom=oom is True)
            raise
        witness(mode + "_start", result="pass")
        stage = "process"
        if mode != "default":
            raw = lifecycle(["docker", "wait", cid], mode + "_wait", timeout=15)
            code = int(raw.strip())
            witness(mode + "_process", exit_code=code if 0 <= code <= 255 else -1)
            ok = code == 0
        else:
            time.sleep(3)
            running, code, oom = inspect_fields(cid, [".State.Running", ".State.ExitCode", ".State.OOMKilled"], mode + "_state")
            witness(mode + "_process", running=running is True,
                    exit_code=code if type(code) is int and 0 <= code <= 255 else -1, oom=oom is True)
            ok = running is True
    except Exception:
        witness(mode + "_" + stage, result="fail")
    finally:
        if attempted:
            try:
                ids = named_ids(name, mode + "_cleanup_inventory")
                if ids:
                    if cid is not None and ids != [cid]:
                        raise RuntimeError("cleanup identity mismatch")
                    inspect_owned(ids[0], name, lease, mode + "_cleanup_ownership")
                    lifecycle(["docker", "rm", "-f", ids[0]], mode + "_cleanup_remove", timeout=15)
                remaining = named_ids(name, mode + "_cleanup_verify")
                clean = not remaining and acknowledged and ids == [cid]
            except Exception:
                clean = False
        witness(mode + "_cleanup", result="pass" if clean else "uncertain")
    return ok, clean


def main():
    if len(sys.argv) != 2 or not re.fullmatch(r"sha256:[0-9a-f]{64}", sys.argv[1]):
        raise RuntimeError("image pin")
    image = sys.argv[1]
    check_image(image)
    # First reproduce original default; then isolate shell and inherited entrypoint.
    # No additional containers if cleanup becomes uncertain.
    results = []
    for mode in ("default", "shell", "entrypoint"):
        ok, clean = probe(image, mode)
        results.append(ok)
        if not clean:
            raise RuntimeError("cleanup uncertain")
    witness("diagnostic_only", default=results[0], shell=results[1], entrypoint=results[2])
    return 0 if all(results) else 1


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception:
        witness("diagnostic_only", result="fail")
        sys.exit(1)
