"""Inert synthetic descriptor-pair probe; no repository, provider or runtime access."""
import hashlib
import os
import stat
import tempfile
from pathlib import Path

FILES = {'composer.json': b'synthetic root\n', 'composer.lock': b'synthetic lock\n'}
MANIFEST = {name: (len(data), hashlib.sha256(data).digest()) for name, data in FILES.items()}


def verify_pair(directory, after_first=lambda: None):
    """Return only a complete in-memory pair, or reject. Not a production handoff."""
    dfd = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    handles = {}
    result = {}
    try:
        if set(os.listdir(dfd)) != set(MANIFEST):
            raise ValueError('pair rejected')
        for name, (size, digest) in MANIFEST.items():
            fd = os.open(name, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=dfd)
            handles[name] = fd
            before = os.fstat(fd)
            if not stat.S_ISREG(before.st_mode) or before.st_nlink != 1 or before.st_size != size or before.st_mode & 0o111:
                raise ValueError('pair rejected')
            data = os.read(fd, size + 1)
            if len(data) != size or hashlib.sha256(data).digest() != digest:
                raise ValueError('pair rejected')
            result[name] = (before, data)
            if len(result) == 1:
                after_first()
        if set(os.listdir(dfd)) != set(MANIFEST):
            raise ValueError('pair rejected')
        for name, (before, data) in result.items():
            fd = handles[name]
            current = os.fstat(fd)
            named = os.stat(name, dir_fd=dfd, follow_symlinks=False)
            def identity(s):
                return (s.st_dev, s.st_ino, s.st_mode, s.st_nlink, s.st_size, s.st_mtime_ns, s.st_ctime_ns)
            if identity(before) != identity(current) or identity(current) != identity(named):
                raise ValueError('pair rejected')
            os.lseek(fd, 0, os.SEEK_SET)
            if os.read(fd, len(data) + 1) != data:
                raise ValueError('pair rejected')
        return {name: data for name, (_, data) in result.items()}
    finally:
        for fd in handles.values():
            os.close(fd)
        os.close(dfd)


def run():
    cases = ['complete', 'missing', 'extra', 'nested', 'symlink', 'hardlink', 'executable', 'wrong_bytes', 'oversize', 'fifo', 'replace_after_first', 'mutate_after_first', 'remove_after_first', 'add_after_first']
    for case in cases:
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp) / 'pair'
            root.mkdir()
            for name, data in FILES.items():
                (root / name).write_bytes(data)
            first = root / 'composer.json'
            second = root / 'composer.lock'
            hook = lambda: None
            if case == 'missing': second.unlink()
            elif case == 'extra': (root / '.extra').touch()
            elif case == 'nested': (root / 'nested').mkdir()
            elif case == 'symlink':
                second.unlink(); (Path(tmp) / 'target').write_bytes(FILES['composer.lock']); second.symlink_to(Path(tmp) / 'target')
            elif case == 'hardlink': os.link(second, Path(tmp) / 'other')
            elif case == 'executable': second.chmod(0o700)
            elif case == 'wrong_bytes': second.write_bytes(b'X' * len(FILES['composer.lock']))
            elif case == 'oversize': second.write_bytes(FILES['composer.lock'] + b'X')
            elif case == 'fifo': second.unlink(); os.mkfifo(second)
            elif case == 'replace_after_first':
                def hook():
                    first.rename(Path(tmp) / 'old'); first.write_bytes(FILES['composer.json'])
            elif case == 'mutate_after_first': hook = lambda: first.write_bytes(b'X' * len(FILES['composer.json']))
            elif case == 'remove_after_first': hook = second.unlink
            elif case == 'add_after_first': hook = lambda: (root / '.extra').touch()
            try:
                actual = verify_pair(root, hook) == FILES
            except (OSError, ValueError):
                actual = False
            assert actual == (case == 'complete'), case
    print(f'{len(cases)}/{len(cases)} expected outcomes')


if __name__ == '__main__':
    run()
