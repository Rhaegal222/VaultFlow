"""Synthetic Bash regression for the inert Q2 worktree guards.

No Git command, workflow, Docker container or qualification is executed.
Run: python3 scripts/integration/test_q2_worktree_guard.py
"""
from pathlib import Path
import subprocess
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
            self.assertEqual(guard, 'worktree_status="$(git status --porcelain)"\ntest -z "$worktree_status"')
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


if __name__ == "__main__":
    unittest.main()
