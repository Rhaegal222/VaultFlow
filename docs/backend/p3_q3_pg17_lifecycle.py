#!/usr/bin/env python3
"""Q3-A: real PostgreSQL lifecycle probes in an externally contained disposable runner.

No VaultFlow code/DDL is executed. Exit 0 requires real positive and negative
controls plus verified teardown. This is not M01/H1 acceptance.
"""
import json
import os
from pathlib import Path
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time

BIN = Path('/usr/lib/postgresql/17/bin')
ENV = {'PATH': str(BIN) + ':/usr/bin:/bin', 'LC_ALL': 'C', 'TZ': 'UTC'}
NAMES = ('postgres', 'initdb', 'pg_ctl', 'psql', 'createdb')


def require(condition, label):
    if not condition:
        raise RuntimeError(label)


def run(name, *args, timeout=30):
    return subprocess.run([str(BIN / name), *map(str, args)], env=ENV,
                          stdin=subprocess.DEVNULL, capture_output=True,
                          text=True, timeout=timeout, check=False)


def ok(name, *args, timeout=30):
    result = run(name, *args, timeout=timeout)
    require(result.returncode == 0, name + '_failed')
    return result.stdout


def version():
    versions = set()
    for name in NAMES:
        banner = ok(name, '--version').strip()
        match = re.fullmatch(re.escape(name) + r' \(PostgreSQL\) (17\.[0-9]+)(?: \([^\r\n]+\))?', banner)
        require(match is not None, 'invalid_pg17_banner')
        versions.add(match.group(1))
    require(len(versions) == 1, 'mixed_pg_versions')
    return versions.pop()


def new_cluster(root, name, clusters):
    data = root / name
    # Register before initdb: partial initialization is still owned scratch.
    clusters.append(data)
    sock = root / (name + '_sock')
    sock.mkdir(mode=0o700)
    ok('initdb', '-D', data, '-U', 'q3_runner', '-A', 'trust', '--no-locale', '-E', 'UTF8')
    with (data / 'postgresql.conf').open('a') as f:
        f.write("\nlisten_addresses = ''\nunix_socket_directories = '" + str(sock) +
                "'\nunix_socket_permissions = 0700\nport = 55473\n")
    return data, sock


def conn(sock):
    return ['-h', str(sock), '-p', '55473', '-U', 'q3_runner', '-d', 'postgres',
            '-X', '-qAt', '-v', 'ON_ERROR_STOP=1']


def status(data):
    return run('pg_ctl', '-D', data, 'status', timeout=10).returncode


def stopped(data):
    return status(data) == 3 and not (data / 'postmaster.pid').exists()


def start(data, log):
    return run('pg_ctl', '-D', data, '-l', log, '-w', '-t', '15', 'start', timeout=25)


def stop(data, mode='fast', seconds=15):
    return run('pg_ctl', '-D', data, '-m', mode, '-w', '-t', str(seconds), 'stop', timeout=seconds + 10)


def cleanup(data):
    # A partial initdb may have created no PG_VERSION. Never assume a
    # directory with a pidfile is harmless, even if initialization failed.
    if not data.exists():
        return
    if not (data / 'PG_VERSION').is_file():
        require(not (data / 'postmaster.pid').exists(), 'partial_cluster_pidfile')
        return
    if status(data) == 0:
        require(stop(data).returncode == 0, 'cleanup_stop_failed')
    require(stopped(data), 'cleanup_state_uncertain')


def main():
    report = {'scope': 'Q3_A_LIFECYCLE_ONLY', 'm01_executed': False,
              'full_h1_accepted': False, 'passed': False, 'controls': {}}
    root = None
    clusters = []
    peer = None
    failure = None
    try:
        require(os.geteuid() != 0, 'root_refused')
        require({name for _, name in socket.if_nameindex()} == {'lo'}, 'unexpected_network_interface')
        require(os.statvfs('/').f_flag & os.ST_RDONLY, 'writable_root')
        require(os.statvfs('/q3').f_flag & os.ST_RDONLY, 'writable_input')
        proc_status = dict(line.split(':', 1) for line in Path('/proc/self/status').read_text().splitlines() if ':' in line)
        require(int(proc_status['CapEff'].strip(), 16) == 0 and proc_status['NoNewPrivs'].strip() == '1',
                'unexpected_process_privilege')
        report['controls']['runtime_isolation_observed'] = True
        require(sys.implementation.name == 'cpython', 'unexpected_python_implementation')
        require(sys.version_info.releaselevel == 'final', 'nonfinal_python_version')
        report['python_version'] = '.'.join(map(str, sys.version_info[:3]))
        report['pg_version'] = version()
        require(report['pg_version'] == '17.12', 'unreviewed_pg_minor')
        root = Path(tempfile.mkdtemp(prefix='q3-', dir='/tmp'))
        require(root.stat().st_mode & 0o777 == 0o700, 'private_root_mode')
        # A real invalid configuration must prevent startup.
        bad, _ = new_cluster(root, 'bad', clusters)
        with (bad / 'postgresql.conf').open('a') as f:
            f.write('\nq3_nonexistent_parameter = 1\n')
        badlog = root / 'bad.log'
        require(start(bad, badlog).returncode != 0, 'bad_config_accepted')
        require('q3_nonexistent_parameter' in badlog.read_text(errors='replace'), 'wrong_start_failure')
        require(stopped(bad), 'failed_start_left_backend')
        report['controls']['invalid_config_start_denied'] = True

        # A new valid cluster must be reachable only on its own private socket.
        data, sock = new_cluster(root, 'good', clusters)
        require(start(data, root / 'good.log').returncode == 0, 'valid_start_failed')
        identity = json.loads(ok('psql', *conn(sock), '-c',
            "SELECT json_build_array(current_setting('data_directory'), current_setting('listen_addresses'), current_setting('server_version_num'));"))
        expected = str(170000 + int(report['pg_version'].split('.')[1]))
        require(identity == [str(data), '', expected], 'wrong_cluster_identity')
        require(sock.stat().st_mode & 0o777 == 0o700, 'private_socket_mode')
        require(ok('psql', *conn(sock), '-c', 'SELECT 19 + 23;').strip() == '42', 'literal_query_failed')
        report['controls']['private_cluster_positive'] = True

        # A real peer holds a session while smart stop waits.
        peer = subprocess.Popen([str(BIN / 'psql'), *conn(sock), '-c', 'SELECT pg_sleep(60);'],
                                stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                                stderr=subprocess.DEVNULL, env=ENV)
        deadline = time.monotonic() + 8
        seen = False
        while time.monotonic() < deadline and peer.poll() is None:
            seen = ok('psql', *conn(sock), '-c',
                "SELECT count(*) FROM pg_stat_activity WHERE pid <> pg_backend_pid() AND state = 'active' AND query = 'SELECT pg_sleep(60);';",
                timeout=5).strip() == '1'
            if seen:
                break
            time.sleep(.05)
        require(seen, 'peer_not_observed')
        try:
            peer.wait(timeout=1)
            raise RuntimeError('peer_timeout_not_observed')
        except subprocess.TimeoutExpired:
            require(peer.poll() is None, 'peer_exited_at_timeout')
        report['controls']['actual_peer_deadline'] = True
        result = stop(data, 'smart', 1)
        require(result.returncode != 0 and status(data) == 0 and peer.poll() is None,
                'smart_stop_timeout_not_observed')
        require('server does not shut down' in result.stderr.lower(), 'wrong_stop_failure')
        report['controls']['actual_smart_stop_timeout'] = True

        # Fast shutdown may interrupt this peer; it is not a successful query.
        require(stop(data, 'fast', 15).returncode == 0, 'fast_recovery_stop_failed')
        require(peer.wait(timeout=5) != 0, 'peer_unexpected_success')
        peer = None
        require(stopped(data), 'valid_stop_unverified')
        report['controls']['fast_stop_recovery'] = True
    except Exception as exc:
        # Fixed stage labels only; never print exception text, paths or logs.
        failure = type(exc).__name__
    finally:
        if peer is not None:
            try:
                if peer.poll() is None:
                    peer.terminate()
                    try:
                        peer.wait(timeout=3)
                    except subprocess.TimeoutExpired:
                        peer.kill()
                        peer.wait(timeout=3)
            except Exception:
                failure = 'PeerCleanupFailure'
        if root is not None:
            # Attempt every owned cluster independently. Preserve evidence of
            # uncertain stop by refusing success/removal; the outer container
            # must then be removed and its absence verified by the workflow.
            cluster_errors = 0
            for data in reversed(clusters):
                try:
                    cleanup(data)
                except Exception:
                    cluster_errors += 1
            try:
                require(cluster_errors == 0, 'one_or_more_cluster_stops_uncertain')
                require(peer is None or peer.poll() is not None, 'peer_still_running')
                shutil.rmtree(root)
                require(not root.exists(), 'root_retained')
                report['controls']['verified_cluster_teardown'] = True
            except Exception:
                failure = 'ClusterCleanupFailure'
    required = {'runtime_isolation_observed', 'invalid_config_start_denied', 'private_cluster_positive', 'actual_peer_deadline',
                'actual_smart_stop_timeout', 'fast_stop_recovery', 'verified_cluster_teardown'}
    report['passed'] = failure is None and set(report['controls']) == required
    if failure:
        report['failure_type'] = failure
    print(json.dumps(report, sort_keys=True))
    return 0 if report['passed'] else 1


if __name__ == '__main__':
    raise SystemExit(main())
