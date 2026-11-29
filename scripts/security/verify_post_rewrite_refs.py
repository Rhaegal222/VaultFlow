#!/usr/bin/env python3
"""Read-only local verification of a candidate bare mirror against a trusted ref manifest."""
import argparse
import os
import pathlib
import re
import subprocess
import sys


GIT_REDIRECT_ENV = frozenset({
    'GIT_DIR', 'GIT_WORK_TREE', 'GIT_COMMON_DIR', 'GIT_OBJECT_DIRECTORY',
    'GIT_ALTERNATE_OBJECT_DIRECTORIES', 'GIT_NAMESPACE', 'GIT_INDEX_FILE',
    'GIT_REPLACE_REF_BASE', 'GIT_SHALLOW_FILE', 'GIT_GRAFT_FILE',
    'GIT_QUARANTINE_PATH', 'GIT_CONFIG', 'GIT_CONFIG_PARAMETERS',
    'GIT_CONFIG_COUNT', 'GIT_CONFIG_SYSTEM', 'GIT_CONFIG_GLOBAL',
})


def verify(repo, manifest):
    if GIT_REDIRECT_ENV.intersection(os.environ):
        raise ValueError('Git environment override forbidden')

    def git(*args):
        env = dict(os.environ, GIT_NO_REPLACE_OBJECTS='1', GIT_NO_LAZY_FETCH='1')
        return subprocess.check_output(['git', '-C', str(repo), *args], env=env, stderr=subprocess.DEVNULL)

    if git('rev-parse', '--is-bare-repository').strip() != b'true':
        raise ValueError('bare mirror required')
    if git('rev-parse', '--is-shallow-repository').strip() != b'false':
        raise ValueError('shallow mirror forbidden')
    if (repo / 'objects/info/alternates').exists() or (repo / 'info/grafts').exists() or os.environ.get('GIT_ALTERNATE_OBJECT_DIRECTORIES'):
        raise ValueError('external object store or grafts forbidden')
    expected = {}
    for line in manifest.read_bytes().splitlines():
        oid, ref = line.split(b' ', 1)
        if not re.fullmatch(rb'[0-9a-f]{40}|[0-9a-f]{64}', oid) or not ref.startswith((b'refs/heads/', b'refs/tags/', b'refs/pull/')) or ref in expected:
            raise ValueError('invalid manifest')
        expected[ref] = oid
    if not expected or not any(ref.startswith(b'refs/heads/') for ref in expected):
        raise ValueError('empty branch scope')
    actual = {}
    for line in git('for-each-ref', '--format=%(objectname) %(refname)').splitlines():
        oid, ref = line.split(b' ', 1)
        actual[ref] = oid
    missing = len(expected.keys() - actual.keys())
    unexpected = len(actual.keys() - expected.keys())
    changed = sum(actual[ref] != expected[ref] for ref in actual.keys() & expected.keys())
    print(f'expected_refs={len(expected)} actual_refs={len(actual)} missing={missing} unexpected={unexpected} changed={changed}')
    if missing or unexpected or changed:
        return 1
    git('fsck', '--full', '--strict', '--no-reflogs')
    print('object_integrity=pass')
    return 0


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('repository', type=pathlib.Path)
    parser.add_argument('manifest', type=pathlib.Path)
    args = parser.parse_args()
    try:
        return verify(args.repository.resolve(), args.manifest.resolve())
    except (OSError, ValueError, subprocess.CalledProcessError):
        print('verification_error=1')
        return 2


if __name__ == '__main__':
    sys.exit(main())
