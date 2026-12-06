#!/usr/bin/env python3
"""Read-only pin/syntax/environment preflight; never starts PostgreSQL or runs Laravel."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile

BASE = 'a2c24dfd6e23b7e7b7a8c19d627f0e43c54955ec'
JOURNAL = 'vaultflow_backend/database/migrations/2026_11_29_210000_create_accounting_journal.php'
OLD = ('806927c4ec5061299e591ee6ab6faaf2f0031d7e', JOURNAL, '36597795e7ee1cf5d96ffa759e3194c0493ff07d')
FRESH = ('12282c490c64bc231df2eedc1ebdb62e809f1e9b', JOURNAL, '2937fcfd1a9ddf940ea2cb60f10f3eb687c59f22')
SQL = ('d58bd842b14f7a4624e298124816c89f7df1cd44', 'docs/backend/p3_m01_forward_candidate.sql', '24534261a8b58938a4e6df9f20319e023e089612')
HARNESS = ('8f393907547f9af6b1c744c18b927cf8ee977506', 'docs/backend/p3_m01_journal_harness.py', '6e51e9cbf7893c803c946ce4a2db9f2c17d9ba3e')
GUARD_PATCH = ('253c93b99ffbb241fd5ea6a79e43932f6755bd0b', 'docs/backend/p3_capture_confirmation_retained_guard.review.patch', 'd5ab7ab4e378203544a410b1195560746d877723')
TEST_PATCH = ('1883e00f83342a67875a6862b584a6e195c4da8e', 'docs/backend/p3_capture_physical_transactions.review.patch', 'c28869a76be1f198127d6dbbe1922e73f6c49dd3')
SOURCES = {
    'vaultflow_backend/app/Services/Accounting/LedgerJournal.php': '80e75c7b0d23c7cf140b7b862496270774a34d48',
    'vaultflow_backend/tests/Feature/CaptureConfirmationTest.php': '215243acafc9b37a49a6127feb358ec7dffcc0dd',
    'vaultflow_backend/tests/Feature/CaptureConfirmationConcurrencyTest.php': 'b1384a2ed1d85e278186267fe145f5d1e0640596',
    'vaultflow_backend/tests/Support/concurrent_capture_confirmation.php': 'bdd5220f232c69ce012e767be5c655d36d5d4b8b',
}


def require(condition, message):
    if not condition:
        raise ValueError(message)


def command(argv, *, cwd=None):
    return subprocess.run(argv, cwd=cwd, stdin=subprocess.DEVNULL, capture_output=True,
                          check=False, timeout=15, env={**os.environ, 'LC_ALL': 'C', 'GIT_OPTIONAL_LOCKS': '0', 'GIT_NO_LAZY_FETCH': '1'})


def blob_id(data):
    return hashlib.sha1(b'blob ' + str(len(data)).encode() + b'\0' + data).hexdigest()


def read_pin(repo, pin):
    ref, path, expected = pin
    result = command(['git', 'cat-file', 'blob', ref + ':' + path], cwd=repo)
    require(result.returncode == 0, 'Pinned Git object unavailable')
    require(blob_id(result.stdout) == expected, 'Pinned Git blob mismatch')
    return result.stdout


def reconstruct(patch, sources):
    """Strict parser for these pinned one-hunk-per-file unified patches only."""
    result = {}
    for section in re.split(r'(?=^diff --git )', patch, flags=re.M):
        if not section:
            continue
        lines = section.splitlines(keepends=True)
        require(len(lines) >= 5, 'Incomplete patch')
        m = re.fullmatch(r'--- a/(.+)\n', lines[1])
        require(m is not None, 'Invalid old path')
        path = m.group(1)
        require(path in sources and path not in result, 'Unexpected or duplicate patch path')
        require(lines[0] == f'diff --git a/{path} b/{path}\n' and lines[2] == f'+++ b/{path}\n', 'Path mismatch')
        h = re.fullmatch(r'@@ -(\d+),(\d+) \+(\d+),(\d+) @@\n', lines[3])
        require(h is not None, 'Unsupported hunk shape')
        start, old_count, new_start, new_count = map(int, h.groups())
        require(start >= 1 and start == new_start, 'Unexpected hunk offsets')
        body = lines[4:]
        require(all(line[0] in ' +-' and line.endswith('\n') for line in body), 'Invalid hunk line')
        old = [line[1:] for line in body if line[0] != '+']
        new = [line[1:] for line in body if line[0] != '-']
        require(len(old) == old_count and len(new) == new_count, 'Hunk count mismatch')
        src = sources[path].splitlines(keepends=True)
        require(src[start-1:start-1+old_count] == old, 'Exact hunk context mismatch')
        result[path] = ''.join(src[:start-1] + new + src[start-1+old_count:])
    require(result and set(result) == set(sources), 'Missing patch paths')
    return result


def inspect(repo, pg_bin):
    checks = {}
    checks['nonroot'] = os.geteuid() != 0
    versions = {}
    for name in ('initdb', 'pg_ctl', 'psql', 'createdb', 'postgres'):
        path = pg_bin / name if pg_bin else shutil.which(name)
        try:
            run = command([str(path), '--version']) if path else None
            m = re.fullmatch(re.escape(name) + r' \(PostgreSQL\) (17\.[0-9]+)(?: \([^\r\n]+\))?\s*', run.stdout.decode()) if run and run.returncode == 0 else None
            versions[name] = m.group(1) if m else None
        except (OSError, subprocess.TimeoutExpired, UnicodeError):
            versions[name] = None
    checks['pg17_same_minor'] = all(versions.values()) and len(set(versions.values())) == 1
    php = shutil.which('php')
    php_version = None
    if php:
        run = command([php, '-r', 'echo json_encode([PHP_VERSION,PHP_VERSION_ID,PHP_INT_SIZE,extension_loaded("pdo_pgsql"),extension_loaded("bcmath")]);'])
        if run.returncode == 0:
            php_version = json.loads(run.stdout)
    checks['php_supported'] = bool(php_version and 80427 <= php_version[1] < 80500 and php_version[2] == 8 and all(php_version[3:]))
    checks['composer_present'] = bool(shutil.which('composer'))
    checks['pins_verified'] = False
    checks['python_syntax'] = False
    checks['php_syntax'] = False
    syntax = {}
    if repo is not None:
        try:
            data = [read_pin(repo, pin) for pin in (OLD, FRESH, SQL, HARNESS, GUARD_PATCH, TEST_PATCH)]
            sources = {path: read_pin(repo, (BASE, path, sha)).decode() for path, sha in SOURCES.items()}
            checks['pins_verified'] = True
            compile(data[3], 'p3_m01_journal_harness.py', 'exec')  # parse only; never execute
            checks['python_syntax'] = True
            journal_path = next(iter(SOURCES))
            proposed = reconstruct(data[4].decode(), {journal_path: sources[journal_path]})
            proposed.update(reconstruct(data[5].decode(), {path: src for path, src in sources.items() if path != journal_path}))
            if php:
                with tempfile.TemporaryDirectory(prefix='vf-p3-lint-') as tmp:
                    for i, (path, src) in enumerate(proposed.items()):
                        target = Path(tmp) / f'{i}.php'
                        target.write_text(src, encoding='utf-8')
                        syntax[path] = command([php, '-n', '-l', str(target)]).returncode == 0
                checks['php_syntax'] = len(syntax) == 4 and all(syntax.values())
        except (ValueError, OSError, UnicodeError, SyntaxError, subprocess.TimeoutExpired) as error:
            # Never print source text, SQL, bindings, tokens or local paths.
            checks['pin_or_syntax_failure'] = type(error).__name__
    return {'checks': checks, 'pg_versions': versions, 'php': php_version, 'php_lint': syntax,
            'm01_dynamic_authorized': False, 'capture_dynamic_authorized': False,
            'note': 'Preflight only. Non-author isolation review and project gates remain mandatory.'}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--repo', type=Path, help='Existing authorized local public VaultFlow checkout; no fetch')
    parser.add_argument('--pg-bin', type=Path, help='One qualified PostgreSQL 17 bin directory')
    args = parser.parse_args()
    result = inspect(args.repo, args.pg_bin)
    print(json.dumps(result, indent=2, sort_keys=True))
    return 0 if all(value is True for value in result['checks'].values()) else 1


if __name__ == '__main__':
    raise SystemExit(main())
