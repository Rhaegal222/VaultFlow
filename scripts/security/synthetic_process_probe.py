"""Linux-only synthetic process probe. No scanner, repository or external input."""
import os
from pathlib import Path
import resource
import selectors
import signal
import subprocess
import sys
import tempfile
import time

MODES = ('ok', 'stderr', 'overflow', 'busy', 'descendant', 'crash', 'bad', 'file_limit', 'memory_limit', 'malformed')
PASS = b'synthetic_ok\n'


def worker(mode):
    resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
    resource.setrlimit(resource.RLIMIT_FSIZE, (0, 0))
    resource.setrlimit(resource.RLIMIT_AS, (128 * 1024**2, 128 * 1024**2))
    resource.setrlimit(resource.RLIMIT_CPU, (3, 3))
    if mode == 'ok':
        sys.stdout.buffer.write(PASS)
    elif mode == 'stderr':
        sys.stderr.write('synthetic diagnostic')
    elif mode == 'overflow':
        sys.stdout.buffer.write(b'X' * 65536)
    elif mode == 'busy':
        while True:
            pass
    elif mode == 'descendant':
        subprocess.Popen([sys.executable, '-I', '-B', '-c', 'import time; time.sleep(10)'])
    elif mode == 'crash':
        os.abort()
    elif mode == 'bad':
        sys.stdout.buffer.write(b'synthetic_other\n')
    elif mode == 'file_limit':
        try:
            with open('fixture', 'wb') as stream:
                stream.write(b'X')
        except OSError:
            sys.stdout.buffer.write(PASS)
        else:
            sys.exit(3)
    elif mode == 'memory_limit':
        try:
            bytearray(256 * 1024**2)
        except MemoryError:
            sys.stdout.buffer.write(PASS)
        else:
            sys.exit(3)
    elif mode == 'malformed':
        raise ValueError('synthetic malformed fixture')
    else:
        sys.exit(3)


def probe(mode):
    """Fixed fabricated worker only; never returns child bytes or exceptions."""
    if sys.platform != 'linux' or type(mode) is not str or mode not in MODES:
        return 'hold'
    try:
        with tempfile.TemporaryDirectory() as root:
            with subprocess.Popen([sys.executable, '-I', '-B', str(Path(__file__).resolve()), '--worker', mode],
                                  cwd=root, env={'PATH': os.defpath, 'HOME': root}, stdin=subprocess.DEVNULL,
                                  stdout=subprocess.PIPE, stderr=subprocess.PIPE, start_new_session=True) as child:
                deadline = time.monotonic() + 2.0
                data = bytearray()
                try:
                    with selectors.DefaultSelector() as selector:
                        selector.register(child.stdout, selectors.EVENT_READ, 'stdout')
                        selector.register(child.stderr, selectors.EVENT_READ, 'stderr')
                        while selector.get_map():
                            remaining = deadline - time.monotonic()
                            if remaining <= 0:
                                return 'hold'
                            for key, _ in selector.select(remaining):
                                chunk = os.read(key.fd, 129 - len(data))
                                if not chunk:
                                    selector.unregister(key.fileobj)
                                elif key.data == 'stderr' or len(data) + len(chunk) > 128:
                                    return 'hold'
                                else:
                                    data.extend(chunk)
                    # Inspect exit without reaping: preserve the group leader identity
                    # until the finally block has terminated its process group.
                    while time.monotonic() < deadline:
                        status = os.waitid(os.P_PID, child.pid, os.WEXITED | os.WNOHANG | os.WNOWAIT)
                        if status is not None:
                            if status.si_code != os.CLD_EXITED or status.si_status != 0:
                                return 'hold'
                            return 'synthetic_pass' if data == PASS else 'hold'
                        time.sleep(0.01)
                    return 'hold'
                finally:
                    # Even if the leader exited, a same-group descendant may hold pipes.
                    try:
                        os.killpg(child.pid, signal.SIGKILL)
                    except ProcessLookupError:
                        pass
    except (OSError, ValueError, subprocess.SubprocessError):
        return 'hold'


if __name__ == '__main__':
    if len(sys.argv) == 3 and sys.argv[1] == '--worker' and sys.argv[2] in MODES:
        worker(sys.argv[2])
    else:
        sys.exit(3)
