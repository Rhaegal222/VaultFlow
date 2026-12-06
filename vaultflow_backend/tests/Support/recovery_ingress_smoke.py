#!/usr/bin/env python3
"""Run only on an independently admitted GitHub-hosted runner.

Build the exact combined backend image separately, then invoke this script
with its local image ID (sha256:...). No external network or real credentials.
Never print requests, bodies, container logs or subprocess exception text.
"""
import base64
import json
import re
import secrets
import subprocess
import sys
import time
from urllib.parse import quote
from recovery_bounded_capture import capture, CaptureLimit


def command(args, data=None, timeout=30):
    result = subprocess.run(args, input=data, stdout=subprocess.PIPE,
                            stderr=subprocess.PIPE, timeout=timeout, check=False)
    if result.returncode:
        raise RuntimeError("synthetic command failed")
    return result.stdout


CLIENT = r'''
$raw = stream_get_contents(STDIN);
$s = @stream_socket_client("tcp://127.0.0.1:80", $errno, $errstr, 3);
if (!$s) { exit(2); }
stream_set_timeout($s, 8);
for ($i = 0; $i < strlen($raw); ) {
    $n = fwrite($s, substr($raw, $i));
    if ($n === false || $n === 0) { exit(2); }
    $i += $n;
}
$reply = stream_get_contents($s, 262144);
$meta = stream_get_meta_data($s);
fclose($s);
if ($meta['timed_out'] || !preg_match('/^HTTP\/1\.[01] ([0-9]{3}) /', $reply, $m)) { exit(2); }
echo json_encode(['status'=>(int)$m[1], 'form'=>str_contains($reply, 'action="/api/v1/auth/reset-password"')]);
'''

# Explicit private synthetic file error/redirect probe; never in production code.
PROBE = r'''<?php
$marker = $_GET['token'] ?? '';
if (!is_string($marker)) { http_response_code(400); exit; }
error_log($marker);
if (isset($_GET['redirect'])) {
    header('Location: /reset-password?token='.rawurlencode($marker).'&email=probe%40example.test', true, 302);
    exit;
}
http_response_code(500);
echo 'Synthetic failure';
'''

SCAN_FILES = r'''
$marker = trim(stream_get_contents(STDIN));
foreach (['/var/log/nginx','/var/log/supervisor','/var/www/html/storage/logs'] as $dir) {
    if (!is_dir($dir)) { continue; }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isLink() || !$file->isFile()) { continue; }
        if ($file->getSize() > 4194304) { exit(2); }
        $contents = file_get_contents($file->getPathname());
        if (!is_string($contents) || str_contains($contents, $marker)) { exit(2); }
    }
}
echo 'ok';
'''


def request(container, method, target, marker, body=b""):
    # The marker is independently fabricated. All request-controlled fields
    # are supplied over stdin, never a command-line argument or stdout.
    raw = (f"{method} {target} HTTP/1.1\r\n"
           f"Host: {marker}.example.test\r\n"
           f"Authorization: Bearer {marker}\r\n"
           f"Cookie: probe={marker}\r\n"
           f"Referer: https://example.test/?token={marker}\r\n"
           f"X-Forwarded-For: 192.0.2.55\r\n"
           f"Content-Type: application/x-www-form-urlencoded\r\n"
           f"Content-Length: {len(body)}\r\n"
           "Connection: close\r\n\r\n").encode() + body
    result = json.loads(command(["docker", "exec", "-i", container, "php", "-r", CLIENT],
                                raw, timeout=15))
    if (type(result) is not dict or set(result) != {"status", "form"}
            or type(result["status"]) is not int or not 100 <= result["status"] <= 599
            or type(result["form"]) is not bool):
        raise RuntimeError("invalid synthetic response envelope")
    return result


# Only fixed stage identifiers, bounded counters and validated HTTP status
# leave this process. Never include exception messages or captured bytes.
def witness(stage, **fields):
    print(json.dumps({"stage": stage, **fields}, sort_keys=True), flush=True)


# Fixed categories only: never emit daemon text or command arguments.
def oci_causes(data):
    data = data[:16384].lower()
    patterns = (
        ("exec_missing", (b"executable file not found", b"no such file or directory")),
        ("exec_format", (b"exec format error",)),
        ("permission", (b"permission denied", b"operation not permitted")),
        ("cgroup", (b"cgroup", b"failed to write", b"unable to apply cgroup")),
        ("mount", (b"error mounting", b"mount source", b"mount destination", b"rootfs")),
        ("logging", (b"logging driver", b"logger", b"log driver", b"log file")),
        ("shim", (b"failed to start shim", b"failed to create shim", b"shim disconnected")),
        ("namespace", (b"namespace", b"network sandbox")),
        ("resource", (b"resource temporarily unavailable", b"cannot allocate memory", b"no space left")),
        ("seccomp", (b"seccomp", b"apparmor")),
        ("working_directory", (b"chdir", b"working directory")),
    )
    return [name for name, needles in patterns if any(n in data for n in needles)] or ["unclassified"]


class LifecycleFailure(RuntimeError):
    def __init__(self, kind, causes=()):
        super().__init__("docker lifecycle failed")
        self.kind = kind
        self.causes = tuple(causes)


def lifecycle(args, stage, timeout=30):
    try:
        result = capture(args, timeout=timeout)
    except CaptureLimit:
        witness(stage, result="fail", kind="output_limit")
        raise LifecycleFailure("output_limit") from None
    except subprocess.TimeoutExpired:
        witness(stage, result="fail", kind="timeout")
        raise LifecycleFailure("timeout") from None
    except OSError as error:
        witness(stage, result="fail", kind="os_error",
                errno=error.errno if type(error.errno) is int and 0 <= error.errno <= 4096 else 0)
        raise LifecycleFailure("os_error") from None
    if result.returncode:
        data = result.stderr[:16384].lower()
        patterns = (
            ("log_option", (b"unknown log opt", b"invalid log opt", b"invalid max-size", b"invalid max-file")),
            ("image_missing", (b"no such image", b"unable to find image")),
            ("name_conflict", (b"already in use",)),
            ("daemon_unavailable", (b"cannot connect to the docker daemon", b"error during connect")),
            ("permission", (b"permission denied", b"operation not permitted")),
            ("resource", (b"memory limit", b"pids limit", b"cgroup", b"no space left")),
            ("runtime_start", (b"oci runtime", b"failed to create task", b"failed to start container")),
            ("network", (b"network sandbox", b"network endpoint", b"failed to setup network")),
            ("invalid_option", (b"unknown flag", b"invalid argument", b"invalid reference format")),
        )
        category = next((name for name, needles in patterns
                         if any(needle in data for needle in needles)), "unclassified")
        witness(stage, result="fail", kind="docker_exit",
                returncode=result.returncode, category=category,
                oci_causes=oci_causes(data))
        raise LifecycleFailure("docker_exit", oci_causes(data))
    return result.stdout


def named_ids(name, stage):
    raw = lifecycle(["docker", "container", "ls", "-aq", "--no-trunc",
                     "--filter", "name=^/" + name + "$"], stage)
    ids = raw.decode("ascii").splitlines()
    if len(ids) > 1 or any(not re.fullmatch(r"[0-9a-f]{64}", i) for i in ids):
        raise RuntimeError("unexpected container inventory")
    return ids


def inspect_fields(cid, fields, stage):
    fmt = "\n".join("{{json " + field + "}}" for field in fields)
    raw = lifecycle(["docker", "container", "inspect", "--format", fmt, cid], stage)
    values = [json.loads(line) for line in raw.splitlines()]
    if len(values) != len(fields):
        raise RuntimeError("unexpected inspection envelope")
    return values


def inspect_owned(cid, name, lease, stage):
    fields = [".Id", ".Name", '(index .Config.Labels "org.vaultflow.ingress-lease")']
    if inspect_fields(cid, fields, stage) != [cid, "/" + name, lease]:
        raise RuntimeError("container ownership mismatch")


def inspect_topology(cid, image, expected_driver="local"):
    if expected_driver not in ("local", "json-file"):
        raise RuntimeError("invalid driver")
    fields = [".Image", ".HostConfig.NetworkMode", ".HostConfig.PortBindings",
              ".HostConfig.Binds", ".Mounts", ".HostConfig.Memory",
              ".HostConfig.PidsLimit", ".HostConfig.LogConfig.Type",
              ".HostConfig.LogConfig.Config", ".HostConfig.Privileged",
              ".HostConfig.PublishAllPorts"]
    actual_image, network, ports, binds, mounts, memory, pids, driver, options, privileged, publish = inspect_fields(
        cid, fields, "container_topology")
    if (actual_image != image or network != "none" or ports or binds or mounts
            or type(memory) is not int or memory != 768 * 1024 * 1024
            or type(pids) is not int or pids != 128 or driver != expected_driver
            or options != {"max-size": "4m", "max-file": "1"}
            or privileged is not False or publish is not False):
        raise RuntimeError("container topology mismatch")


def create_args(image, container, lease, key, marker, driver):
    if driver not in ("local", "json-file"):
        raise RuntimeError("invalid driver")
    return ["docker", "create", "--pull", "never", "--name", container,
                 "--label", "org.vaultflow.ingress-lease=" + lease, "--network", "none",
                 "--log-driver", driver, "--log-opt", "max-size=4m", "--log-opt", "max-file=1",
                 "--memory", "768m", "--pids-limit", "128",
                 "-e", "APP_ENV=testing", "-e", "APP_DEBUG=false",
                 "-e", "APP_KEY=" + key, "-e", "APP_URL=https://recovery.example.test",
                 "-e", "DB_CONNECTION=pgsql", "-e", "DB_HOST=127.0.0.1",
                 "-e", "DB_PORT=1", "-e", "DB_DATABASE=vaultflow_test",
                 "-e", "DB_USERNAME=vaultflow_test", "-e", "DB_PASSWORD=" + marker,
                 "-e", "CACHE_STORE=array", "-e", "SESSION_DRIVER=array",
                 "-e", "MAIL_MAILER=array", "-e", "QUEUE_CONNECTION=sync", image]


def verify_log_streams(stdout, stderr, marker, positive):
    if len(stdout) + len(stderr) > 4194304:
        raise RuntimeError("log limit")
    if marker.encode() in stdout + stderr or quote(marker).encode() in stdout + stderr:
        raise RuntimeError("raw request material")
    if positive and (stdout.splitlines().count(b"vf_oci_stdout") != 1
                     or stderr.splitlines().count(b"vf_oci_stderr") != 1):
        raise RuntimeError("missing stream witness")


def run_ingress(image, driver, key, marker, diagnostic=False):
    if driver not in ("local", "json-file") or (not diagnostic and driver != "local"):
        raise RuntimeError("invalid ingress mode")
    container = "vf-recovery-" + secrets.token_hex(8)
    lease = secrets.token_hex(24)
    cid = None
    create_attempted = False
    create_acknowledged = False
    container_name = container
    stage = "image_identity"
    case_number = 0
    observed_status = 0
    form_present = False
    startup_attempt = 0
    startup_status = 0
    failed = False
    start_logging_failure = False
    uncertain = False
    cleanup_ok = False
    try:
        if lifecycle(["docker", "image", "inspect", "--format", "{{.Id}}", image], stage).strip() != image.encode():
            raise RuntimeError("local image mismatch")
        stage = "container_preflight"
        if named_ids(container, stage):
            raise RuntimeError("container name already occupied")
        stage = "container_create"
        create_attempted = True
        # Use the shipped default supervisor, Nginx and FPM configurations.
        # Database deliberately unreachable: API requests exercise fail-closed
        # HTTP errors; full real PostgreSQL recovery is separately tested.
        # No external network, no host port, no bind mount, no existing volume.
        raw_id = lifecycle(create_args(image, container, lease, key, marker, driver), stage=stage)
        candidate_id = raw_id.decode("ascii").strip()
        if not re.fullmatch(r"[0-9a-f]{64}", candidate_id):
            raise RuntimeError("invalid container identity")
        stage = "container_ownership"
        inspect_owned(candidate_id, container, lease, stage)
        cid = candidate_id
        create_acknowledged = True
        witness("container_create", result="pass")
        stage = "container_topology"
        inspect_topology(cid, image, driver)
        witness(stage, result="pass")
        stage = "container_start"
        try:
            lifecycle(["docker", "start", cid], stage)
        except LifecycleFailure as error:
            uncertain = error.kind != "docker_exit"
            if diagnostic:
                try:
                    state_witness(cid, started=False)
                    start_logging_failure = not uncertain and "logging" in error.causes
                except Exception:
                    uncertain = True
                    start_logging_failure = False
                    witness("container_state", result="fail", kind="unverified_state")
            raise
        witness(stage, result="pass")
        if diagnostic:
            try:
                state_witness(cid, started=True)
            except Exception:
                uncertain = True
                witness("container_state", result="fail", kind="unverified_state")
                raise RuntimeError("unverified container state") from None
        container = cid
        stage = "startup"
        ready = False
        for startup_attempt in range(1, 21):
            startup_status = 0
            try:
                startup_status = request(container, "GET", "/", marker)["status"]
                if startup_status == 200:
                    ready = True
                    break
            except Exception:
                pass
            time.sleep(0.5)
        if not ready:
            raise RuntimeError("startup")
        witness("startup_pass", attempts=startup_attempt, status=200)
        if diagnostic:
            stage = "stream_probe"
            # Fixed synthetic lines only; never inject request material.
            lifecycle(["docker", "exec", container, "/bin/sh", "-c",
                       "printf 'vf_oci_stdout\\n' > /proc/1/fd/1 && printf 'vf_oci_stderr\\n' > /proc/1/fd/2"], stage)
        stage = "probe_setup"
        command(["docker", "exec", container, "mkdir", "-p", "/var/www/html/public/vf-probe-dir"])
        command(["docker", "exec", "-i", container, "sh", "-c",
                 "umask 022; cat > /var/www/html/public/vf-probe.php"], PROBE.encode())
        query = "?token=" + marker + "&email=probe%40example.test"
        payload = ("email=probe%40example.test&token=" + marker + "&password=" + marker
                   + "&password_confirmation=" + marker).encode()
        # Canonical, trailing slash, percent-encoded accepted route, repeated
        # slashes, dot segments, PHP front controller, redirect and parser errors.
        cases = [
            ("GET", "/reset-password" + query, b"", {200}, True),
            ("GET", "/reset-password/" + query, b"", {200}, True),
            ("GET", "/%72eset-password" + query, b"", {200}, True),
            # Encoded slash may be rejected by Laravel's raw URI matcher;
            # either accepted or rejected outcome must remain sanitized.
            ("GET", "/reset-password%2F" + query, b"", {200, 400, 404}, False),
            ("GET", "//reset-password/" + query, b"", {200, 404}, False),
            ("GET", "/vf-probe-dir/../reset-password" + query, b"", {200, 404}, False),
            ("GET", "/index.php" + query, b"", {200, 404}, False),
            ("GET", "/reset-password?token%5B%5D=" + marker + "&email=probe%40example.test", b"", {400}, False),
            ("POST", "/api/v1/auth/forgot-password" + query, payload, {500}, False),
            ("POST", "/api/v1/auth/reset-password/" + query, payload, {500}, False),
            ("POST", "/api/v1/auth/%72eset-password" + query, payload, {500}, False),
            ("POST", "/api/v1/auth/reset-password/" + query, b"x" * 17000, {413}, False),
            ("GET", "/vf-probe-dir" + query, b"", {301}, False),
            ("GET", "/vf-probe.php" + query + "&redirect=1", b"", {302}, False),
            ("GET", "/vf-probe.php" + query, b"", {500}, False),
            ("GET", "/reset-password%ZZ" + query, b"", {400}, False),
            ("GET", "/reset-password/" + marker + "x" * 20000, b"", {414}, False),
        ]
        statuses = []
        for case_number, (method, target, body, expected, form) in enumerate(cases, 1):
            stage = "http_transport"
            observed_status = 0
            form_present = False
            result = request(container, method, target, marker, body)
            observed_status = result["status"]
            form_present = result["form"]
            stage = "http_status"
            if observed_status not in expected:
                raise RuntimeError("HTTP witness")
            stage = "http_form"
            if form and not form_present:
                raise RuntimeError("HTTP witness")
            statuses.append(observed_status)
            witness("http_pass", case=case_number, status=observed_status, form=form_present)
        stage = "file_sink"
        # Stop first so all log buffers are flushed. Inspect only in runner
        # memory. The subprocess helper never emits the captured bytes.
        if command(["docker", "exec", "-i", container, "php", "-r", SCAN_FILES],
                   marker.encode()) != b"ok":
            raise RuntimeError("file sink")
        stage = "container_stop"
        command(["docker", "stop", "-t", "5", container], timeout=15)
        stage = "log_capture"
        result = capture(["docker", "logs", container], timeout=15,
                         stdout_cap=4194304, stderr_cap=4194304, total_cap=4194304)
        if result.returncode:
            raise RuntimeError("log witness")
        verify_log_streams(result.stdout, result.stderr, marker, diagnostic)
        logs = result.stdout + b"\n" + result.stderr
        stage = "log_sanitization"
        if marker.encode() in logs or quote(marker).encode() in logs:
            raise RuntimeError("raw request material")
        # A silent logger is NOT a successful redaction test.
        access = re.findall(rb"^vf_access id=[0-9a-f]{32} status=([0-9]{3}) bytes=[0-9]+ request_bytes=[0-9]+ duration=[0-9.]+ upstream_status=[0-9, :\-]+ upstream_time=[0-9., :\-]+$", logs, re.M)
        php = re.findall(rb"^vf_php status=([0-9]{3}) duration=[0-9.]+ memory=[0-9]+ pid=[0-9]+$", logs, re.M)
        witness("diagnostic_counts", access_records=len(access), php_records=len(php))
        stage = "access_diagnostics"
        if len(access) < len(cases):
            raise RuntimeError("missing diagnostics")
        stage = "php_diagnostics"
        if not php:
            raise RuntimeError("missing diagnostics")
        stage = "status_diagnostics"
        if not set(statuses).issubset({int(x) for x in access}):
            raise RuntimeError("missing status witness")
        summary = {"result": "pass", "http_cases": len(cases),
                   "access_records": len(access), "php_records": len(php)}
    except Exception as error:
        failed = True
        if isinstance(error, (CaptureLimit, subprocess.TimeoutExpired, OSError)) or (
                isinstance(error, LifecycleFailure) and error.kind != "docker_exit"):
            uncertain = True
        witness(stage, result="fail", case=case_number,
                status=observed_status, form=form_present,
                startup_attempt=startup_attempt, startup_status=startup_status)
    finally:
        if create_attempted:
            # A failed acknowledgment can leave an object. Prove ownership
            # before removal by immutable ID; never adopt an existing name.
            try:
                ids = named_ids(container_name, "cleanup_inventory")
                if ids:
                    if cid is not None and ids != [cid]:
                        raise RuntimeError("cleanup identity mismatch")
                    inspect_owned(ids[0], container_name, lease, "cleanup_ownership")
                    lifecycle(["docker", "rm", "-f", ids[0]], "cleanup_remove", timeout=15)
                remaining = named_ids(container_name, "cleanup_verify")
                # Absence after an unacknowledged create is only an observation:
                # a timed-out daemon request might still arrive late.
                cleanup_ok = not remaining and create_acknowledged and ids == [cid] and not uncertain
                witness("cleanup", result="pass" if cleanup_ok else "uncertain",
                        owned_removed=bool(ids) and not remaining,
                        absent_observed=not remaining)
            except Exception:
                cleanup_ok = False
                witness("cleanup", result="fail")
        else:
            witness("cleanup", result="not_attempted")
    if diagnostic:
        return not failed and cleanup_ok, cleanup_ok, start_logging_failure
    if failed or not cleanup_ok:
        raise RuntimeError("ingress qualification failed")
    return summary


def state_witness(cid, started):
    values = inspect_fields(
        cid, [".State.Error", ".State.Status", ".State.ExitCode", ".State.OOMKilled", ".State.Running"],
        "container_state")
    if type(values) is not list or len(values) != 5:
        raise RuntimeError("invalid container state")
    error, status, code, oom, running = values
    if (type(error) is not str or type(status) is not str
            or status not in ("created", "running", "exited")
            or type(code) is not int or not 0 <= code <= 255
            or type(oom) is not bool or type(running) is not bool
            or type(started) is not bool):
        raise RuntimeError("invalid container state")
    if (oom or running != (status == "running")
            or (started and (not running or code != 0 or error != ""))
            or (not started and (running or status not in ("created", "exited")))):
        raise RuntimeError("contradictory container state")
    result = dict(causes=oci_causes(error.encode()), status=status,
                  exit_code=code, oom=oom, running=running)
    witness("container_state", **result)
    return result


def main():
    if len(sys.argv) != 2 or not re.fullmatch(r"sha256:[0-9a-f]{64}", sys.argv[1]):
        raise RuntimeError("exact local image ID required")
    return run_ingress(sys.argv[1], "local", "base64:" + base64.b64encode(secrets.token_bytes(32)).decode(),
                       "vfprobe" + secrets.token_hex(16))



if __name__ == "__main__":
    try:
        print(json.dumps(main()))
    except Exception:
        print('{"result":"fail","detail":"see fixed ingress stage witness"}', flush=True)
        sys.exit(1)
