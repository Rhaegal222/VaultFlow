"""Inert synthetic signature and exact-manifest binding experiment only."""
import hashlib
import json
from cryptography.exceptions import InvalidSignature
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey

DOMAIN = b'vaultflow-synthetic-q2-v1\x00'


def encode(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':'), ensure_ascii=True).encode('ascii')


def verify(public_key, raw, signature, approved_digest):
    if len(raw) > 4096 or len(signature) != 64:
        return False
    try:
        public_key.verify(signature, DOMAIN + raw)
    except InvalidSignature:
        return False
    return hashlib.sha256(raw).digest() == approved_digest


def run():
    key = Ed25519PrivateKey.generate()
    other = Ed25519PrivateKey.generate()
    manifest = {'repository': 'synthetic/repository', 'format': 'sha1',
                'commit': 'a' * 40, 'tree': 'b' * 40, 'lease': 'synthetic-lease',
                'files': [{'path': name, 'mode': '100644', 'blob': 'c' * 40,
                           'length': len(data), 'sha256': hashlib.sha256(data).hexdigest()}
                          for name, data in [('composer.json', b'fake root'), ('composer.lock', b'fake lock')]]}
    raw = encode(manifest)
    digest = hashlib.sha256(raw).digest()
    sign = lambda data: key.sign(DOMAIN + data)
    sig = sign(raw)
    cases = [(raw, sig, digest, True), (raw, other.sign(DOMAIN + raw), digest, False),
             (raw, key.sign(b'other-domain\x00' + raw), digest, False),
             (raw, sig[:-1], digest, False), (raw + b' ', sig, digest, False),
             (raw, sig, bytes(32), False), (b'X' * 4097, sig, digest, False)]
    for field in ('repository', 'format', 'commit', 'tree', 'lease'):
        changed = dict(manifest, **{field: 'changed'})
        data = encode(changed)
        cases.append((data, sign(data), digest, False))
    for field in ('path', 'mode', 'blob', 'length', 'sha256'):
        changed = dict(manifest, files=[manifest['files'][0], dict(manifest['files'][1], **{field: 'changed'})])
        data = encode(changed)
        cases.append((data, sign(data), digest, False))
    for files in (manifest['files'][:1], manifest['files'][::-1], manifest['files'] + [manifest['files'][0]]):
        data = encode(dict(manifest, files=files))
        cases.append((data, sign(data), digest, False))
    for i, (data, signature, pin, expected) in enumerate(cases):
        if verify(key.public_key(), data, signature, pin) != expected:
            raise AssertionError(f'case {i} failed')
    print(f'{len(cases)}/{len(cases)} expected outcomes')


if __name__ == '__main__':
    run()
