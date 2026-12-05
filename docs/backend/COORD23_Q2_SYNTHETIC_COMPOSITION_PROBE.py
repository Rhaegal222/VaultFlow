"""Inert synthetic Q2 composition probe; no real source or filesystem handoff."""
import hashlib
import json
from cryptography.exceptions import InvalidSignature
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey

DOMAIN = b'vaultflow-synthetic-q2-combined-v1\x00'
FILES = {'composer.json': b'fabricated root', 'composer.lock': b'fabricated lock'}


def encode(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':')).encode('ascii')


def sha(data):
    return hashlib.sha256(data).hexdigest()


def admit(key, pin, raw, signature, files):
    if type(raw) is not bytes or len(raw) > 4096 or len(signature) != 64:
        return None
    try:
        key.verify(signature, DOMAIN + raw)
        if sha(raw) != pin:
            return None
        manifest = json.loads(raw)
        if encode(manifest) != raw or set(manifest) != {'lease', 'files'} or manifest['lease'] != 'synthetic-lease':
            return None
        entries = manifest['files']
        if type(entries) is not list or len(entries) != 2 or set(files) != set(FILES):
            return None
        result = {}
        for entry, name in zip(entries, FILES):
            if set(entry) != {'path', 'length', 'sha256'} or entry['path'] != name:
                return None
            data = files[name]
            if type(data) is not bytes or type(entry['length']) is not int or not 0 <= entry['length'] <= 1024:
                return None
            if len(data) != entry['length'] or sha(data) != entry['sha256']:
                return None
            result[name] = data
        return result
    except (InvalidSignature, ValueError, TypeError, KeyError, AttributeError):
        return None


def run():
    key = Ed25519PrivateKey.generate()
    public = key.public_key()
    manifest = {'lease': 'synthetic-lease', 'files': [{'path': n, 'length': len(b), 'sha256': sha(b)} for n, b in FILES.items()]}
    raw = encode(manifest)
    sign = lambda data: key.sign(DOMAIN + data)
    pin = sha(raw)
    sig = sign(raw)
    cases = [(raw, sig, pin, FILES, True),
             (raw, bytes(64), pin, FILES, False),
             (raw, sig, '0' * 64, FILES, False),
             (raw + b' ', sig, pin, FILES, False),
             (raw, sig, pin, {}, False),
             (raw, sig, pin, {'composer.json': FILES['composer.json']}, False),
             (raw, sig, pin, dict(FILES, extra=b'x'), False),
             (raw, sig, pin, dict(FILES, **{'composer.lock': b'X' * len(FILES['composer.lock'])}), False),
             (raw, sig, pin, dict(FILES, **{'composer.lock': b'X' * 1025}), False),
             (raw, sig, pin, dict(FILES, **{'composer.lock': bytearray(FILES['composer.lock'])}), False)]
    changed = encode(dict(manifest, lease='other'))
    cases.append((changed, sign(changed), pin, FILES, False))
    # Even freshly signed and pinned malformed synthetic manifests must fail schema checks.
    for entries in (manifest['files'][:1], manifest['files'][::-1],
                    [manifest['files'][0], dict(manifest['files'][1], length=True)],
                    [manifest['files'][0], dict(manifest['files'][1], path='other')],
                    [manifest['files'][0], dict(manifest['files'][1], extra='x')]):
        changed = encode(dict(manifest, files=entries))
        cases.append((changed, sign(changed), sha(changed), FILES, False))
    changed = raw.replace(b'"lease":', b'"lease":"duplicate","lease":')
    cases.append((changed, sign(changed), sha(changed), FILES, False))
    for i, (data, signature, approved, pair, expected) in enumerate(cases):
        result = admit(public, approved, data, signature, pair)
        if (result == FILES if expected else result is None) is not True:
            raise AssertionError(f'case {i} failed')
    print(f'{len(cases)}/{len(cases)} expected outcomes')


if __name__ == '__main__':
    run()
