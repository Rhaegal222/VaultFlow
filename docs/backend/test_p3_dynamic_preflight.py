import unittest
from unittest.mock import patch
from types import SimpleNamespace
from p3_dynamic_preflight import blob_id, reconstruct, inspect

PATH = 'synthetic.php'
SOURCE = {PATH: '<?php\n// old\nreturn 1;\n'}
PATCH = 'diff --git a/synthetic.php b/synthetic.php\n--- a/synthetic.php\n+++ b/synthetic.php\n@@ -1,3 +1,3 @@\n <?php\n-// old\n+// new\n return 1;\n'

class PreflightTests(unittest.TestCase):
    def test_exact_reconstruction(self):
        self.assertEqual(reconstruct(PATCH, SOURCE), {PATH: '<?php\n// new\nreturn 1;\n'})
    def test_context_drift(self):
        with self.assertRaises(ValueError):
            reconstruct(PATCH, {PATH: SOURCE[PATH].replace('old', 'different')})
    def test_count_drift(self):
        with self.assertRaises(ValueError):
            reconstruct(PATCH.replace('+1,3', '+1,4'), SOURCE)
    def test_unexpected_path(self):
        with self.assertRaises(ValueError):
            reconstruct(PATCH.replace(PATH, 'other.php'), SOURCE)
    def test_duplicate_path(self):
        with self.assertRaises(ValueError):
            reconstruct(PATCH + PATCH, SOURCE)
    def test_missing_path(self):
        with self.assertRaises(ValueError):
            reconstruct(PATCH, {**SOURCE, 'second.php': ''})
    def test_blob_identity(self):
        self.assertEqual(blob_id(b''), 'e69de29bb2d1d6434b8b29ae775ad8c2e48c5391')
    def test_missing_runtime_fails_closed(self):
        with patch('p3_dynamic_preflight.shutil.which', return_value=None), patch('p3_dynamic_preflight.os.geteuid', return_value=0):
            report = inspect(None, None)
        self.assertFalse(any(report['checks'].values()))
        self.assertFalse(report['m01_dynamic_authorized'])
        self.assertFalse(report['capture_dynamic_authorized'])
    def test_qualified_banners_are_not_authorization(self):
        def fake_command(argv, **kwargs):
            name = argv[0].split('/')[-1]
            out = b'["8.4.28",80428,8,true,true]' if name == 'php' else f'{name} (PostgreSQL) 17.12\n'.encode()
            return SimpleNamespace(returncode=0, stdout=out)
        with patch('p3_dynamic_preflight.shutil.which', side_effect=lambda n: '/synthetic/' + n), patch('p3_dynamic_preflight.command', side_effect=fake_command), patch('p3_dynamic_preflight.os.geteuid', return_value=1000):
            report = inspect(None, None)
        self.assertTrue(report['checks']['pg17_same_minor'])
        self.assertTrue(report['checks']['php_supported'])
        self.assertFalse(report['checks']['pins_verified'])
        self.assertFalse(report['m01_dynamic_authorized'])
    def test_mixed_pg_minor_fails(self):
        def fake_command(argv, **kwargs):
            name = argv[0].split('/')[-1]
            minor = '17.11' if name == 'postgres' else '17.12'
            return SimpleNamespace(returncode=0, stdout=f'{name} (PostgreSQL) {minor}\n'.encode())
        with patch('p3_dynamic_preflight.shutil.which', side_effect=lambda n: None if n == 'php' else '/synthetic/' + n), patch('p3_dynamic_preflight.command', side_effect=fake_command):
            report = inspect(None, None)
        self.assertFalse(report['checks']['pg17_same_minor'])

if __name__ == '__main__':
    unittest.main()
