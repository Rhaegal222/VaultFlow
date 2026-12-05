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
    return json.loads(command(["docker", "exec", "-i", container, "php", "-r", CLIENT],
                              raw, timeout=15))


def main():
    if len(sys.argv) != 2 or not re.fullmatch(r"sha256:[0-9a-f]{64}", sys.argv[1]):
        raise RuntimeError("exact local image ID required")
    image = sys.argv[1]
    marker = "vfprobe" + secrets.token_hex(16)
    container = "vf-recovery-" + secrets.token_hex(8)
    key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()
    created = False
    if command(["docker", "image", "inspect", "--format", "{{.Id}}", image]).strip() != image.encode():
        raise RuntimeError("local image mismatch")
    try:
        # Use the shipped default supervisor, Nginx and FPM configurations.
        # Database deliberately unreachable: API requests exercise fail-closed
        # HTTP errors; full real PostgreSQL recovery is separately tested.
        # No external network, no host port, no bind mount, no existing volume.
        command(["docker", "run", "-d", "--pull", "never", "--name", container, "--network", "none",
                 "--log-driver", "local", "--log-opt", "max-size=4m", "--log-opt", "max-file=1",
                 "--memory", "768m", "--pids-limit", "128",
                 "-e", "APP_ENV=testing", "-e", "APP_DEBUG=false",
                 "-e", "APP_KEY=" + key, "-e", "APP_URL=https://recovery.example.test",
                 "-e", "DB_CONNECTION=pgsql", "-e", "DB_HOST=127.0.0.1",
                 "-e", "DB_PORT=1", "-e", "DB_DATABASE=vaultflow_test",
                 "-e", "DB_USERNAME=vaultflow_test", "-e", "DB_PASSWORD=" + marker,
                 "-e", "CACHE_STORE=array", "-e", "SESSION_DRIVER=array",
                 "-e", "MAIL_MAILER=array", "-e", "QUEUE_CONNECTION=sync", image])
        created = True
        ready = False
        for _ in range(20):
            try:
                if request(container, "GET", "/", marker)["status"] == 200:
                    ready = True
                    break
            except Exception:
                pass
            time.sleep(0.5)
        if not ready:
            raise RuntimeError("startup")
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
        for method, target, body, expected, form in cases:
            result = request(container, method, target, marker, body)
            if result["status"] not in expected or (form and not result["form"]):
                raise RuntimeError("HTTP witness")
            statuses.append(result["status"])
        # Stop first so all log buffers are flushed. Inspect only in runner
        # memory. The subprocess helper never emits the captured bytes.
        if command(["docker", "exec", "-i", container, "php", "-r", SCAN_FILES],
                   marker.encode()) != b"ok":
            raise RuntimeError("file sink")
        command(["docker", "stop", "-t", "5", container], timeout=15)
        result = subprocess.run(["docker", "logs", container], stdout=subprocess.PIPE,
                                stderr=subprocess.STDOUT, timeout=15, check=False)
        if result.returncode or len(result.stdout) > 4194304:
            raise RuntimeError("log witness")
        logs = result.stdout
        if marker.encode() in logs or quote(marker).encode() in logs:
            raise RuntimeError("raw request material")
        # A silent logger is NOT a successful redaction test.
        access = re.findall(rb"^vf_access id=[0-9a-f]{32} status=([0-9]{3}) bytes=[0-9]+ request_bytes=[0-9]+ duration=[0-9.]+ upstream_status=[0-9, :\-]+ upstream_time=[0-9., :\-]+$", logs, re.M)
        php = re.findall(rb"^vf_php status=([0-9]{3}) duration=[0-9.]+ memory=[0-9]+ pid=[0-9]+$", logs, re.M)
        if len(access) < len(cases) or not php:
            raise RuntimeError("missing diagnostics")
        if not set(statuses).issubset({int(x) for x in access}):
            raise RuntimeError("missing status witness")
        summary = {"result": "pass", "http_cases": len(cases),
                   "access_records": len(access), "php_records": len(php)}
    finally:
        if created:
            # Always remove only the container created by this invocation.
            result = subprocess.run(["docker", "rm", "-f", container],
                                    stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                                    timeout=15, check=False)
            if result.returncode:
                raise RuntimeError("cleanup")
    return summary


if __name__ == "__main__":
    try:
        print(json.dumps(main()))
    except Exception:
        print('{"result":"fail","detail":"synthetic ingress witness or cleanup failed"}')
        sys.exit(1)
