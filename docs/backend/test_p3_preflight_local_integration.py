"""Synthetic local Git and parser integration; no PostgreSQL or Laravel execution."""
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import p3_dynamic_preflight as preflight


@unittest.skipUnless(shutil.which('git') and shutil.which('php'), 'Git and PHP parser required')
class LocalPreflightIntegration(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='vf-preflight-test-')
        self.addCleanup(self.tmp.cleanup)
        self.repo = Path(self.tmp.name)
        self.git('init', '-q', '--object-format=sha1')
        self.paths = ['journal.php', 'feature.php', 'concurrency.php', 'worker.php']
        self.source = b'<?php\nreturn 1;\n'
        self.files = {path: self.source for path in self.paths}
        self.files.update({'old.php': self.source, 'fresh.php': self.source,
                           'candidate.sql': b'SELECT 1;\n', 'harness.py': b'raise RuntimeError("never execute")\n',
                           'guard.patch': self.make_patch(self.paths[:1]),
                           'tests.patch': self.make_patch(self.paths[1:])})

    def git(self, *args):
        return subprocess.run(['git', *args], cwd=self.repo, check=True,
                              stdout=subprocess.PIPE, stderr=subprocess.PIPE).stdout

    @staticmethod
    def make_patch(paths, invalid=False):
        new = 'return (;' if invalid else 'return 2;'
        return ''.join(f'diff --git a/{p} b/{p}\n--- a/{p}\n+++ b/{p}\n@@ -1,2 +1,2 @@\n <?php\n-return 1;\n+{new}\n' for p in paths).encode()

    def commit(self):
        for path, data in self.files.items():
            (self.repo / path).write_bytes(data)
        self.git('add', '--all')
        self.git('-c', 'user.name=Synthetic', '-c', 'user.email=synthetic@example.test',
                 '-c', 'commit.gpgsign=false', 'commit', '-qm', 'Synthetic preflight fixture')
        return self.git('rev-parse', 'HEAD').decode().strip()

    def run_inspect(self, ref, wrong_hash=False):
        def pin(path):
            return (ref, path, preflight.blob_id(self.files[path]))
        settings = {'BASE': ref, 'OLD': pin('old.php'), 'FRESH': pin('fresh.php'),
                    'SQL': pin('candidate.sql'), 'HARNESS': pin('harness.py'),
                    'GUARD_PATCH': pin('guard.patch'), 'TEST_PATCH': pin('tests.patch'),
                    'SOURCES': {p: preflight.blob_id(self.files[p]) for p in self.paths}}
        if wrong_hash:
            settings['SQL'] = (ref, 'candidate.sql', '0' * 40)
        with patch.multiple(preflight, **settings):
            report = preflight.inspect(self.repo, None)
        self.assertFalse(report['m01_dynamic_authorized'])
        self.assertFalse(report['capture_dynamic_authorized'])
        self.assertEqual(self.git('status', '--porcelain'), b'')
        self.assertEqual(self.git('rev-parse', 'HEAD').decode().strip(), ref)
        return report

    def test_exact_git_pins_and_four_real_php_lints(self):
        report = self.run_inspect(self.commit())
        self.assertTrue(report['checks']['pins_verified'])
        self.assertTrue(report['checks']['python_syntax'])
        self.assertTrue(report['checks']['php_syntax'])
        self.assertEqual(report['php_lint'], dict.fromkeys(self.paths, True))

    def test_real_php_parser_rejects_bad_patch(self):
        self.files['guard.patch'] = self.make_patch(self.paths[:1], invalid=True)
        report = self.run_inspect(self.commit())
        self.assertTrue(report['checks']['pins_verified'])
        self.assertFalse(report['checks']['php_syntax'])
        self.assertFalse(report['php_lint']['journal.php'])
        self.assertTrue(all(report['php_lint'][p] for p in self.paths[1:]))

    def test_real_git_blob_mismatch_denies_before_lint(self):
        report = self.run_inspect(self.commit(), wrong_hash=True)
        self.assertFalse(report['checks']['pins_verified'])
        self.assertFalse(report['checks']['python_syntax'])
        self.assertEqual(report['php_lint'], {})
        self.assertEqual(report['checks']['pin_or_syntax_failure'], 'ValueError')

    def test_real_python_parse_failure_denies_before_php(self):
        self.files['harness.py'] = b'def broken(:\n'
        report = self.run_inspect(self.commit())
        self.assertTrue(report['checks']['pins_verified'])
        self.assertFalse(report['checks']['python_syntax'])
        self.assertFalse(report['checks']['php_syntax'])
        self.assertEqual(report['checks']['pin_or_syntax_failure'], 'SyntaxError')
        self.assertEqual(report['php_lint'], {})


if __name__ == '__main__':
    unittest.main()
