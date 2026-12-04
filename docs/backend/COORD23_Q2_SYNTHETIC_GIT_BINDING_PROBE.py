"""Inert fabricated Git graph identity experiment; no real source access."""
import hashlib
import subprocess
import tempfile
from pathlib import Path

FILES = {'composer.json': b'fabricated root\n', 'composer.lock': b'fabricated lock\n'}


def oid(kind, data, fmt):
    return hashlib.new(fmt, f'{kind} {len(data)}\0'.encode('ascii') + data).hexdigest()


def entry(mode, name, identity):
    return mode.encode('ascii') + b' ' + name.encode('ascii') + b'\0' + bytes.fromhex(identity)


def build(fmt):
    blobs = {name: oid('blob', data, fmt) for name, data in FILES.items()}
    child = b''.join(entry('100644', name, blobs[name]) for name in sorted(FILES))
    root = entry('40000', 'vaultflow_backend', oid('tree', child, fmt))
    commit = ('tree ' + oid('tree', root, fmt) + '\nauthor Synthetic <synthetic@example.test> 0 +0000\ncommitter Synthetic <synthetic@example.test> 0 +0000\n\nFabricated\n').encode('ascii')
    manifest = {'format': fmt, 'commit': oid('commit', commit, fmt), 'tree': oid('tree', root, fmt), 'child': oid('tree', child, fmt), 'files': {name: ('100644', blobs[name], len(data), hashlib.sha256(data).hexdigest()) for name, data in FILES.items()}}
    return manifest, commit, root, child, dict(FILES)


def verify(expected_format, manifest, commit, root, child, files):
    """Fixed synthetic tree shape, assumed separately authenticated manifest."""
    if manifest['format'] != expected_format or set(files) != set(FILES) or set(manifest['files']) != set(FILES):
        return False
    fmt = expected_format
    if oid('commit', commit, fmt) != manifest['commit'] or oid('tree', root, fmt) != manifest['tree'] or oid('tree', child, fmt) != manifest['child']:
        return False
    if commit.split(b'\n', 1)[0] != b'tree ' + manifest['tree'].encode('ascii'):
        return False
    if root != entry('40000', 'vaultflow_backend', manifest['child']):
        return False
    expected_child = b''
    for name in sorted(FILES):
        mode, blob, length, digest = manifest['files'][name]
        data = files[name]
        if mode != '100644' or type(data) is not bytes or type(length) is not int or len(data) != length or hashlib.sha256(data).hexdigest() != digest or oid('blob', data, fmt) != blob:
            return False
        expected_child += entry(mode, name, blob)
    return child == expected_child


def run():
    import copy
    checks = 0
    oracle_checks = 0
    for fmt in ('sha1', 'sha256'):
        manifest, commit, root, child, files = build(fmt)
        with tempfile.TemporaryDirectory() as tmp:
            subprocess.run(['git', 'init', '-q', '--object-format=' + fmt, tmp], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
            for kind, data in [('commit', commit), ('tree', root), ('tree', child)] + [('blob', d) for d in files.values()]:
                actual = subprocess.check_output(['git', '-C', tmp, 'hash-object', '-t', kind, '--stdin'], input=data, stderr=subprocess.DEVNULL).decode().strip()
                if actual != oid(kind, data, fmt):
                    raise AssertionError('Git oracle disagreement')
                oracle_checks += 1
        cases = ('valid', 'wrong_format', 'wrong_commit', 'wrong_tree', 'wrong_child', 'commit_other_tree', 'wrong_directory', 'wrong_mode', 'wrong_path', 'extra_entry', 'missing_file', 'extra_file', 'changed_content', 'wrong_blob', 'wrong_length', 'wrong_digest', 'boolean_length')
        for case in cases:
            m, c, r, t, f = copy.deepcopy((manifest, commit, root, child, files))
            name = 'composer.lock'
            if case == 'wrong_format': m['format'] = 'sha256' if fmt == 'sha1' else 'sha1'
            elif case == 'wrong_commit': m['commit'] = '0' * len(m['commit'])
            elif case == 'wrong_tree': m['tree'] = '0' * len(m['tree'])
            elif case == 'wrong_child': m['child'] = '0' * len(m['child'])
            elif case == 'commit_other_tree':
                c = c.replace(m['tree'].encode(), b'0' * len(m['tree']), 1); m['commit'] = oid('commit', c, fmt)
            elif case == 'wrong_directory':
                r = entry('40000', 'other_backend', m['child']); m['tree'] = oid('tree', r, fmt)
                c = c.replace(manifest['tree'].encode(), m['tree'].encode(), 1); m['commit'] = oid('commit', c, fmt)
            elif case in ('wrong_mode', 'wrong_path', 'extra_entry'):
                blob = m['files'][name][1]
                first = entry('100644', 'composer.json', m['files']['composer.json'][1])
                t = first + entry('100755' if case == 'wrong_mode' else '100644', 'different.lock' if case == 'wrong_path' else name, blob)
                if case == 'extra_entry': t += entry('100644', 'extra', blob)
                m['child'] = oid('tree', t, fmt); r = entry('40000', 'vaultflow_backend', m['child']); m['tree'] = oid('tree', r, fmt)
                c = c.replace(manifest['tree'].encode(), m['tree'].encode(), 1); m['commit'] = oid('commit', c, fmt)
            elif case == 'missing_file': f.pop(name)
            elif case == 'extra_file': f['extra'] = b'fabricated'
            elif case == 'changed_content': f[name] = b'X' * len(f[name])
            elif case in ('wrong_blob', 'wrong_length', 'wrong_digest', 'boolean_length'):
                mode, blob, size, digest = m['files'][name]
                m['files'][name] = (mode, '0' * len(blob) if case == 'wrong_blob' else blob, size+1 if case == 'wrong_length' else True if case == 'boolean_length' else size, '0' * 64 if case == 'wrong_digest' else digest)
            if verify(fmt, m, c, r, t, f) != (case == 'valid'):
                raise AssertionError(case)
            checks += 1
    print(f'{checks}/{checks} expected graph outcomes; {oracle_checks}/{oracle_checks} Git hash oracle matches')


if __name__ == '__main__':
    run()
