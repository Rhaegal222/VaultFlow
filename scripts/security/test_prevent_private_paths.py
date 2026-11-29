import pathlib
import subprocess
import tempfile
import unittest
from unittest.mock import patch

import prevent_private_paths as gate


class PreventionRangeTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = pathlib.Path(self.temp.name)
        self.git("init", "--quiet")
        self.git("config", "user.name", "Synthetic Test")
        self.git("config", "user.email", "test@example.invalid")
        self.write("README.md", b"baseline")
        self.base = self.commit()
        self.patcher = patch.object(gate, "git", side_effect=self.git)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)

    def git(self, *args):
        return subprocess.check_output(["git", *args], cwd=self.root, stderr=subprocess.DEVNULL)

    def write(self, name, data):
        path = self.root / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes(data)

    def commit(self):
        self.git("add", "-A")
        self.git("commit", "--quiet", "-m", "synthetic change")
        return self.git("rev-parse", "HEAD").strip().decode()

    def test_removed_intermediate_risky_path_is_detected(self):
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(2, coverage["introduced_commits_checked"])

    def test_removed_intermediate_content_is_detected(self):
        self.write("sample.txt", b"postgresql" + b"://demo:" + b"fictional@localhost")
        self.commit()
        (self.root / "sample.txt").unlink()
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["content_credential_url"])
        self.assertEqual(1, coverage["changed_blobs_checked"])

    def test_clean_change_passes(self):
        self.write("README.md", b"generic documentation")
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertFalse(counts)
        self.assertEqual(1, coverage["introduced_commits_checked"])
        self.assertEqual(1, coverage["changed_blobs_checked"])

    def test_merge_candidate_excludes_unchanged_target_history(self):
        self.git("checkout", "-b", "target")
        self.write("target.txt", b"target branch content")
        target = self.commit()
        self.git("checkout", "-b", "proposal", self.base)
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        self.write("proposal.txt", b"proposal branch content")
        proposal = self.commit()
        self.git("checkout", "target")
        self.git("merge", "--no-ff", "--quiet", "-m", "synthetic merge", proposal)
        merged = self.git("rev-parse", "HEAD").strip().decode()
        counts, coverage = gate.inspect_range(target, merged)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(3, coverage["introduced_commits_checked"])
        self.assertEqual(2, coverage["changed_blobs_checked"])

    def test_new_branch_range_uses_common_ancestor(self):
        self.git("checkout", "-b", "default")
        self.write("default.txt", b"default branch content")
        default = self.commit()
        self.git("checkout", "-b", "new-feature", self.base)
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        head = self.commit()
        baseline = self.git("merge-base", head, default).strip().decode()
        self.assertEqual(self.base, baseline)
        counts, coverage = gate.inspect_range(baseline, head)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(2, coverage["introduced_commits_checked"])

    def test_empty_tree_only_checks_snapshot(self):
        self.write("README.md", b"generic documentation")
        head = self.commit()
        empty = subprocess.check_output(
            ["git", "hash-object", "-t", "tree", "-w", "--stdin"],
            cwd=self.root, input=b"",
        ).strip().decode()
        counts, coverage = gate.inspect_range(empty, head)
        self.assertFalse(counts)
        self.assertEqual(0, coverage["intermediate_history_checked"])
        self.assertEqual(1, coverage["changed_blobs_checked"])


if __name__ == "__main__":
    unittest.main()
