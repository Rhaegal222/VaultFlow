"""Synthetic Bash regression for the inert Q2 worktree guards.

Only stubbed Git and a real isolated synthetic Git repository are used.
No workflow, Docker container or qualification is executed.
Run: python3 scripts/integration/test_q2_worktree_guard.py
"""
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / "docs/backend/coord23-q2-runtime.review.yml"


class WorktreeGuardTest(unittest.TestCase):
    def test_both_guards_preserve_git_exit_status(self):
        lines = DRAFT.read_text(encoding="utf-8").splitlines()
        hits = [i for i, line in enumerate(lines) if "git status --porcelain" in line]
        self.assertEqual(len(hits), 2)
        cases = (
            ("clean", "return 0", 0),
            ("dirty", 'printf " M synthetic.txt\\n"; return 0', 1),
            ("failure", "return 128", 128),
            ("partial_failure", 'printf " M synthetic.txt\\n"; return 128', 128),
        )
        for i in hits:
            guard = "\n".join(line.strip() for line in lines[i:i + 2])
            self.assertEqual(guard, 'worktree_status="$(git status --porcelain --untracked-files=all)"\ntest -z "$worktree_status"')
            for name, stub, expected in cases:
                with self.subTest(line=i + 1, case=name):
                    script = (
                        "set -euo pipefail\n"
                        + "git() { " + stub + "; }\n"
                        + guard + "\nprintf reached\n"
                    )
                    run = subprocess.run(
                        ["bash", "--noprofile", "--norc", "-c", script],
                        capture_output=True, text=True, timeout=5,
                        env={"PATH": "/usr/bin:/bin", "LC_ALL": "C"},
                    )
                    self.assertEqual(run.returncode, expected)
                    self.assertEqual(run.stdout, "reached" if expected == 0 else "")
                    self.assertEqual(run.stderr, "")

    def test_explicit_untracked_policy_in_real_synthetic_git(self):
        lines = DRAFT.read_text(encoding="utf-8").splitlines()
        hits = [i for i, line in enumerate(lines) if "git status --porcelain" in line]
        self.assertEqual(len(hits), 2)
        with tempfile.TemporaryDirectory() as directory:
            home = Path(directory) / "home"
            root = Path(directory) / "repo"
            home.mkdir()
            root.mkdir()
            env = {"PATH": "/usr/bin:/bin", "LC_ALL": "C", "HOME": str(home),
                   "GIT_CONFIG_NOSYSTEM": "1", "GIT_CONFIG_GLOBAL": "/dev/null"}

            def git(*args):
                subprocess.run(["git", "-C", str(root), *args], env=env,
                               check=True, capture_output=True, timeout=5)

            def check(name, expected):
                for i in hits:
                    with self.subTest(state=name, line=i + 1):
                        guard = "\n".join(line.strip() for line in lines[i:i + 2])
                        run = subprocess.run(
                            ["bash", "--noprofile", "--norc", "-euo", "pipefail", "-c", guard],
                            cwd=root, env=env, capture_output=True, timeout=5,
                        )
                        self.assertEqual(run.returncode, expected, run.stderr)

            git("init", "-q")
            git("config", "user.name", "Synthetic")
            git("config", "user.email", "synthetic@example.invalid")
            (root / "tracked").write_text("one", encoding="utf-8")
            git("add", "tracked")
            git("commit", "-qm", "synthetic")
            git("config", "status.showUntrackedFiles", "no")
            check("clean", 0)
            (root / "untracked").write_text("synthetic", encoding="utf-8")
            check("hidden_untracked", 1)
            (root / "untracked").unlink()
            (root / "tracked").write_text("two", encoding="utf-8")
            check("modified", 1)
            git("restore", "tracked")
            check("clean_again", 0)


if __name__ == "__main__":
    unittest.main()
