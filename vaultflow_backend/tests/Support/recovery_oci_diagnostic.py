#!/usr/bin/env python3
"""Finite startup diagnosis only. Not an ingress or merge qualification."""
import base64
import math
import os
import json
import re
import secrets
import subprocess
import sys
import time

from recovery_ingress_smoke import (lifecycle, named_ids, inspect_owned,
                                    inspect_topology, inspect_fields, witness,
                                    oci_causes, run_ingress)

def unique_object(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise ValueError("duplicate JSON field")
        result[key] = value
    return result


def reject_constant(_value):
    raise ValueError("invalid JSON constant")


def finite_float(value):
    result = float(value)
    if not math.isfinite(result):
        raise ValueError("nonfinite JSON number")
    return result


class ImageInspectionError(RuntimeError):
    def __init__(self, field, reason):
        super().__init__("invalid image inspection")
        self.field = field
        self.reason = reason


def required_field(record, key, expected_type):
    if key not in record:
        raise ImageInspectionError(key, "missing")
    value = record[key]
    if type(value) is not expected_type:
        raise ImageInspectionError(key, "type")
    return value


def parse_image(raw, image):
    # The Docker JSON array is private; never return or print metadata.
    if type(raw) is not bytes or not 0 < len(raw) <= 16384:
        raise ImageInspectionError("envelope", "size_or_type")
    try:
        records = json.loads(raw.decode("utf-8"), object_pairs_hook=unique_object,
                             parse_constant=reject_constant, parse_float=finite_float)
    except (ValueError, TypeError, RecursionError):
        raise ImageInspectionError("envelope", "malformed") from None
    if type(records) is not list or len(records) != 1 or type(records[0]) is not dict:
        raise ImageInspectionError("envelope", "shape")
    record = records[0]
    config = required_field(record, "Config", dict)
    identity = required_field(record, "Id", str)
    entry = required_field(config, "Entrypoint", list)
    cmd = required_field(config, "Cmd", list)
    workdir = required_field(config, "WorkingDir", str)
    # Docker API >=1.52 omits unset image Config.User. Its documented
    # default is empty; explicit null or a non-string remains invalid.
    user = config.get("User", "")
    if type(user) is not str:
        raise ImageInspectionError("User", "type")
    for field, values in (("Entrypoint", entry), ("Cmd", cmd)):
        if any(type(value) is not str for value in values):
            raise ImageInspectionError(field, "type")
    return dict(image_exact=identity == image,
                entrypoint_expected=entry == ["docker-php-entrypoint"],
                cmd_expected=cmd == ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"],
                workdir_expected=workdir == "/var/www/html",
                root_default=user in ("", "0", "root"))


def check_image(image):
    raw = lifecycle(["docker", "image", "inspect", image], "image_config")
    try:
        result = parse_image(raw, image)
    except ImageInspectionError as error:
        witness("image_config", result="fail", kind="invalid_json_envelope",
                field=error.field, reason=error.reason)
        raise RuntimeError("image inspection failed") from None
    witness("image_config", **result)
    for predicate, field in (("image_exact", "Id"), ("entrypoint_expected", "Entrypoint"),
                             ("cmd_expected", "Cmd"), ("workdir_expected", "WorkingDir"),
                             ("root_default", "User")):
        if not result[predicate]:
            witness("image_config", result="fail", kind="config_mismatch",
                    field=field, reason="value")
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


def docker_api_metadata():
    # Version fields only, never raw version output or daemon metadata.
    try:
        client = lifecycle(["docker", "version", "--format", "{{.Client.APIVersion}}"],
                           "docker_client_api").decode("ascii").strip()
        server = lifecycle(["docker", "version", "--format", "{{.Server.APIVersion}}"],
                           "docker_server_api").decode("ascii").strip()
        if any(not re.fullmatch(r"[0-9]{1,3}\.[0-9]{1,3}", v) for v in (client, server)):
            raise ValueError("invalid API version")
    except Exception:
        witness("docker_api_metadata", result="fail", reason="unverified_version")
        raise RuntimeError("unverified Docker API version") from None
    witness("docker_api_metadata", client_api=client, server_api=server)


def runner_metadata():
    # Allowlisted values only, no raw daemon metadata.
    version = lifecycle(["docker", "version", "--format", "{{.Server.Version}}"], "docker_version").decode("ascii").strip()
    runtime = lifecycle(["docker", "info", "--format", "{{.DefaultRuntime}}"], "docker_runtime").decode("ascii").strip()
    driver = lifecycle(["docker", "info", "--format", "{{.LoggingDriver}}"], "docker_driver").decode("ascii").strip()
    runner = os.environ.get("ImageVersion", "")
    runtime_version = lifecycle(["runc", "--version"], "runtime_version").decode("ascii").splitlines()[0]
    match = re.fullmatch(r"runc version ([0-9]+(?:\.[0-9]+){1,3}(?:[-+][A-Za-z0-9.-]{1,32})?)", runtime_version)
    if (not re.fullmatch(r"[0-9]+(?:\.[0-9]+){1,3}(?:[-+][A-Za-z0-9.-]{1,32})?", version)
            or not re.fullmatch(r"[0-9.]{1,32}", runner)
            or runtime not in ("runc", "io.containerd.runc.v2")
            or driver not in ("local", "json-file") or not match):
        raise RuntimeError("runner metadata mismatch")
    witness("runner_metadata", docker_version=version, runtime=runtime,
            runtime_version=match.group(1), default_driver=driver, runner_version=runner)


def main():
    if len(sys.argv) != 2 or not re.fullmatch(r"sha256:[0-9a-f]{64}", sys.argv[1]):
        raise RuntimeError("image pin")
    image = sys.argv[1]
    docker_api_metadata()
    check_image(image)
    try:
        runner_metadata()
    except Exception:
        witness("runner_metadata", result="fail", reason="unverified_metadata")
        raise RuntimeError("unverified runner metadata") from None
    key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()
    marker = "vfprobe" + secrets.token_hex(16)
    results = []
    for driver in ("local", "json-file"):
        witness("driver_arm", driver=driver)
        ok, clean, logging_failure = run_ingress(image, driver, key, marker, diagnostic=True)
        witness("driver_result", driver=driver, full_ingress=ok, cleanup=clean, logging_failure=logging_failure)
        if not clean:
            raise RuntimeError("cleanup uncertain")
        results.append((ok, logging_failure))
    supported = results == [(False, True), (True, False)]
    witness("diagnostic_only", differential_supported=supported, local_full_ingress=results[0][0],
            json_file_full_ingress=results[1][0])
    # Diagnostic result only, never automatic driver selection or admission.
    return 0 if supported else 1


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception:
        witness("diagnostic_only", result="fail")
        sys.exit(1)
