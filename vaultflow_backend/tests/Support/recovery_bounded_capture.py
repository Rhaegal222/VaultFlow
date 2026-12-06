"""Bounded private CLI capture for Linux GitHub-hosted synthetic jobs."""
import os
import selectors
import subprocess
import time


class CaptureLimit(RuntimeError):
    pass


def capture(args, timeout=30, stdout_cap=16384, stderr_cap=16384, total_cap=None):
    deadline = time.monotonic() + timeout
    proc = subprocess.Popen(args, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE,
                            stderr=subprocess.PIPE, start_new_session=True)
    buffers = [bytearray(), bytearray()]
    caps = [stdout_cap, stderr_cap]
    if total_cap is None:
        total_cap = stdout_cap + stderr_cap
    try:
        with selectors.DefaultSelector() as selector:
            for index, pipe in enumerate((proc.stdout, proc.stderr)):
                os.set_blocking(pipe.fileno(), False)
                selector.register(pipe, selectors.EVENT_READ, index)
            while selector.get_map():
                remaining = deadline - time.monotonic()
                if remaining <= 0:
                    raise subprocess.TimeoutExpired("private CLI", timeout)
                for key, _ in selector.select(remaining):
                    index = key.data
                    try:
                        chunk = os.read(key.fd, min(8192, caps[index] - len(buffers[index]) + 1,
                                                    total_cap - sum(map(len, buffers)) + 1))
                    except BlockingIOError:
                        continue
                    if not chunk:
                        selector.unregister(key.fileobj)
                    elif (len(buffers[index]) + len(chunk) > caps[index]
                          or sum(map(len, buffers)) + len(chunk) > total_cap):
                        raise CaptureLimit("private CLI output limit")
                    else:
                        buffers[index].extend(chunk)
            remaining = deadline - time.monotonic()
            if remaining <= 0:
                raise subprocess.TimeoutExpired("private CLI", timeout)
            code = proc.wait(timeout=remaining)
        return subprocess.CompletedProcess([], code, bytes(buffers[0]), bytes(buffers[1]))
    finally:
        if proc.poll() is None:
            proc.kill()
        proc.wait()
        proc.stdout.close()
        proc.stderr.close()
