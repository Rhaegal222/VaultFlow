"""Differential tests on fresh synthetic Git objects only; never accepts a repository path."""
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

from origin_range_model import observe

SCANNER = Path(__file__).with_name('prevent_private_paths.py').resolve()
MARK = b'postgresql' + b'://demo:' + b'fictional@localhost'
SAFE = b'Ordinary synthetic text'


class RangeDifferentialTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.repo = Path(self.temp.name) / 'fixture.git'
        self.env = {'PATH': os.defpath, 'HOME': self.temp.name, 'GIT_CONFIG_NOSYSTEM': '1',
                    'GIT_CONFIG_GLOBAL': os.devnull, 'GIT_AUTHOR_NAME': 'Synthetic',
                    'GIT_AUTHOR_EMAIL': 'fixture@example.invalid', 'GIT_COMMITTER_NAME': 'Synthetic',
                    'GIT_COMMITTER_EMAIL': 'fixture@example.invalid', 'GIT_AUTHOR_DATE': '2001-01-01T00:00:00Z',
                    'GIT_COMMITTER_DATE': '2001-01-01T00:00:00Z', 'PYTHONDONTWRITEBYTECODE': '1'}
        self.git('init', '--bare', '--template=', str(self.repo), cwd=self.temp.name)
        self.trees, self.parents, self.ids = {}, {}, {}

    def git(self, *args, data=b'', cwd=None):
        return subprocess.run(['git', *args], input=data, cwd=cwd or self.repo, env=self.env,
                              stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=True, timeout=10).stdout.strip()

    def blob(self, content):
        return self.git('hash-object', '-w', '--stdin', data=content).decode()

    def commit(self, label, entries, *parents):
        tree = self.git('mktree', data=b''.join(
            f'{mode} {kind} {oid}\t{path}\n'.encode() for path, (mode, kind, oid) in sorted(entries.items())))
        args = [arg for p in parents for arg in ('-p', self.ids[p])]
        self.ids[label] = self.git('commit-tree', tree.decode(), *args, '-m', label).decode()
        self.trees[label], self.parents[label] = entries, parents

    def scan(self, base, head):
        return subprocess.run([sys.executable, '-B', str(SCANNER), self.ids[base], self.ids[head]],
                              cwd=self.repo, env=self.env, stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                              timeout=15, check=False)

    def compare(self, order, marked, extra=None):
        expected = observe(self.trees, self.parents, order, 'base', 'head', frozenset(marked))
        run = self.scan('base', 'head')
        self.assertEqual(run.stderr, b'')
        counts = {'changed_entries_checked': expected['changed_entries'],
                  'changed_blobs_checked': expected['changed_blobs'],
                  'intermediate_history_checked': 1,
                  'new_risky_paths': 0, 'new_risky_content_flags': expected['synthetic_flags']}
        if order:
            counts['introduced_commits_checked'] = expected['introduced_commits']
        if expected['synthetic_flags']:
            counts['blocked_content_credential_url'] = expected['synthetic_flags']
        if extra:
            counts.update(extra)
        self.assertEqual(run.returncode, 1 if counts['new_risky_paths'] or counts['new_risky_content_flags'] else 0)
        self.assertEqual(sorted(run.stdout.decode('ascii').splitlines()),
                         sorted(f'{k}={v}' for k, v in counts.items()))
        return expected

    def test_removed_intermediate_and_reused_blob(self):
        mark = self.blob(MARK)
        e = ('100644', 'blob', mark)
        self.commit('base', {})
        self.commit('one', {'a': e, 'b': e}, 'base')
        self.commit('head', {}, 'one')
        result = self.compare(('one', 'head'), {mark})
        self.assertFalse(result['endpoint_snapshot_flag'])
        self.assertEqual(result['synthetic_flags'], 1)

    def test_merge_mode_change_and_non_blob(self):
        mark, safe = self.blob(MARK), self.blob(SAFE)
        self.commit('base', {})
        self.commit('left', {'a': ('100644', 'blob', safe)}, 'base')
        self.commit('right', {'b': ('100644', 'blob', mark)}, 'base')
        self.commit('head', {'a': ('100755', 'blob', safe), 'b': ('100644', 'blob', mark),
                             'fixture-link': ('160000', 'commit', self.ids['base'])}, 'left', 'right')
        result = self.compare(('left', 'right', 'head'), {mark})
        self.assertEqual(result['changed_entries'], 4)
        self.assertEqual(result['changed_blobs'], 2)

    def test_unchanged_baseline_requires_snapshot_observation(self):
        mark, safe = self.blob(MARK), self.blob(SAFE)
        entries = {'a': ('100644', 'blob', mark)}
        self.commit('base', entries)
        self.commit('head', {**entries, 'b': ('100644', 'blob', safe)}, 'base')
        result = self.compare(('head',), {mark})
        self.assertTrue(result['endpoint_snapshot_flag'])
        self.assertFalse(result['endpoint_delta_flag'])
        self.assertEqual(result['synthetic_flags'], 0)

    def test_multiple_rules_and_oversize_are_not_marker_counts(self):
        # Fabricated structural marker, not actual key material.
        multi = self.blob(MARK + b'\n-----BEGIN ' + b'PRIVATE KEY-----\n' + b'A'*64 + b'\n' + b'B'*64 + b'\n-----END ' + b'PRIVATE KEY-----')
        large = self.blob(b'X' * (8*1024*1024 + 1))
        self.commit('base', {})
        self.commit('head', {'a': ('100644', 'blob', multi), 'b': ('100644', 'blob', large)}, 'base')
        result = self.compare(('head',), {multi}, {'new_risky_content_flags': 3,
                              'blocked_content_key_pem_body_candidate': 1, 'blocked_content_oversize_review': 1})
        self.assertEqual(result['synthetic_flags'], 1)

    def test_missing_blob_fails_closed(self):
        mark = self.blob(MARK)
        self.commit('base', {})
        self.commit('head', {'a': ('100644', 'blob', mark)}, 'base')
        (self.repo / 'objects' / mark[:2] / mark[2:]).unlink()
        run = self.scan('base', 'head')
        self.assertEqual((run.returncode, run.stdout, run.stderr), (2, b'prevention_error=1\n', b''))


if __name__ == '__main__':
    unittest.main()
