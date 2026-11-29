import contextlib
import io
import os
import pathlib
import subprocess
import tempfile
import unittest
from unittest.mock import patch

from verify_post_rewrite_refs import GIT_REDIRECT_ENV, verify


class RefVerificationTest(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory()
        self.addCleanup(temporary.cleanup)
        self.root = pathlib.Path(temporary.name)
        self.source = self.root / 'source'
        self.source.mkdir()
        self.git(self.source, 'init', '-q', '-b', 'main')
        self.git(self.source, '-c', 'user.name=Synthetic', '-c', 'user.email=test@example.invalid',
                 'commit', '-q', '--allow-empty', '-m', 'Synthetic baseline')
        self.mirror = self.root / 'mirror.git'
        self.git(self.root, 'clone', '-q', '--mirror', str(self.source), str(self.mirror))
        self.manifest = self.root / 'expected.txt'
        oid = self.git(self.source, 'rev-parse', 'HEAD').strip()
        self.manifest.write_bytes(oid + b' refs/heads/main\n')

    @staticmethod
    def git(repo, *args):
        return subprocess.check_output(['git', '-C', str(repo), *args], stderr=subprocess.DEVNULL)

    def check(self):
        with contextlib.redirect_stdout(io.StringIO()):
            return verify(self.mirror, self.manifest)

    def test_exact_manifest(self):
        self.assertEqual(self.check(), 0)

    def test_environment_overrides_are_rejected(self):
        for name in sorted(GIT_REDIRECT_ENV):
            with self.subTest(name=name), patch.dict(os.environ, {name: str(self.source)}):
                with self.assertRaisesRegex(ValueError, 'environment override'):
                    self.check()

    def test_unexpected_ref(self):
        self.git(self.mirror, 'update-ref', 'refs/heads/extra', 'refs/heads/main')
        self.assertEqual(self.check(), 1)

    def test_duplicate_manifest_entry(self):
        original = self.manifest.read_bytes()
        self.manifest.write_bytes(original + original)
        with self.assertRaisesRegex(ValueError, 'invalid manifest'):
            self.check()


if __name__ == '__main__':
    unittest.main()
