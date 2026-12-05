"""Synthetic checkout tests; no repository history, network or credentials."""
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

SCRIPT = Path(__file__).with_name("verify_backend_checkout.py")


class CheckoutIdentityTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.repo = Path(self.temp.name)
        self.git("init", "-q")
        self.git("config", "user.name", "Synthetic CI")
        self.git("config", "user.email", "synthetic@example.test")
        self.git("config", "commit.gpgsign", "false")
        self.git("commit", "--allow-empty", "-qm", "root")
        self.root = self.git("rev-parse", "HEAD")
        self.git("commit", "--allow-empty", "-qm", "base")
        self.base = self.git("rev-parse", "HEAD")
        self.git("checkout", "-q", "--detach", self.root)
        self.git("commit", "--allow-empty", "-qm", "head")
        self.head = self.git("rev-parse", "HEAD")
        self.git("checkout", "-q", "--detach", self.base)
        self.git("merge", "--no-ff", "--no-edit", self.head)
        self.merge = self.git("rev-parse", "HEAD")

    def git(self, *args):
        return subprocess.check_output(["git", *args], cwd=self.repo, text=True,
                                       stderr=subprocess.DEVNULL).strip()

    def check(self, event, sha, base="", head="", ok=True, repo=None):
        result = subprocess.run(
            [sys.executable, str(SCRIPT), "--event", event, "--sha", sha,
             "--base", base, "--head", head], cwd=repo or self.repo, capture_output=True,
            text=True, check=False,
        )
        self.assertEqual(result.returncode, 0 if ok else 2)
        self.assertEqual(result.stdout.strip(),
                         "backend_checkout_identity=" + ("passed" if ok else "failed"))

    def test_exact_merge(self):
        self.check("pull_request", self.merge, self.base, self.head)

    def test_stale_base(self):
        self.check("pull_request", self.merge, self.root, self.head, ok=False)

    def test_stale_head(self):
        self.check("pull_request", self.merge, self.base, self.root, ok=False)

    def test_swapped_parents(self):
        self.check("pull_request", self.merge, self.head, self.base, ok=False)

    def test_wrong_checkout(self):
        self.check("pull_request", self.base, self.base, self.head, ok=False)

    def test_single_parent(self):
        self.git("checkout", "-q", "--detach", self.head)
        self.check("pull_request", self.head, self.base, self.head, ok=False)

    def test_octopus_parent(self):
        tree = self.git("rev-parse", "HEAD^{tree}")
        octopus = self.git("commit-tree", tree, "-p", self.base, "-p", self.head,
                           "-p", self.root, "-m", "synthetic octopus")
        self.git("checkout", "-q", "--detach", octopus)
        self.check("pull_request", octopus, self.base, self.head, ok=False)

    def test_missing_and_malformed(self):
        for base, head in [("", self.head), (self.base, ""), ("HEAD", self.head)]:
            self.check("pull_request", self.merge, base, head, ok=False)
        self.check("push", "HEAD", ok=False)

    def test_push_dispatch_and_unknown(self):
        self.check("push", self.merge)
        self.check("workflow_dispatch", self.merge)
        self.check("push", self.base, ok=False)
        self.check("push", self.merge, self.base, self.head, ok=False)
        self.check("pull_request_target", self.merge, ok=False)

    def test_shallow_checkout_parent_objects(self):
        self.git("branch", "synthetic-merge", self.merge)
        with tempfile.TemporaryDirectory() as dest:
            for depth, ok in [(1, False), (2, True)]:
                target = Path(dest) / str(depth)
                subprocess.run(["git", "clone", "-q", "--depth", str(depth), "--branch",
                                "synthetic-merge", self.repo.as_uri(), str(target)], check=True)
                self.check("pull_request", self.merge, self.base, self.head, ok=ok, repo=target)


if __name__ == "__main__":
    unittest.main()
