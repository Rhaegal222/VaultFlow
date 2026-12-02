"""Synthetic Bash and Git regression for both inert Q2 worktree guards."""
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / "docs/backend/coord23-q2-runtime.review.yml"
EXPECTED = ('(ulimit -f 1; timeout --foreground --kill-after=2s 10s git status --porcelain --untracked-files=all -z >"$scratch/git-status" 2>/dev/null)\n'
            'test ! -s "$scratch/git-status"')


def guards():
    lines = DRAFT.read_text(encoding="utf-8").splitlines()
    hits = [i for i, line in enumerate(lines) if "git status --porcelain" in line]
    assert len(hits) == 2
    result = ["\n".join(line.strip() for line in lines[i:i + 2]) for i in hits]
    assert result == [EXPECTED, EXPECTED]
    return result


def execute(guard, env, cwd=None):
    return subprocess.run(
        ["bash", "--noprofile", "--norc", "-euo", "pipefail", "-c", guard + "\nprintf reached\n"],
        cwd=cwd, env=env, capture_output=True, timeout=5,
    )


class WorktreeGuardTest(unittest.TestCase):
    def test_both_guards_preserve_git_status_and_bound_bytes(self):
        stub = r'''#!/bin/bash
set -eu
[ "$#" -eq 4 ] && [ "$1 $2 $3 $4" = 'status --porcelain --untracked-files=all -z' ] || exit 99
case "$MODE" in
clean) exit 0;;
dirty) printf ' M sample\0';;
null) printf '\0';;
newline) printf '\n';;
error) exit 128;;
partial) printf ' M sample\0'; exit 128;;
limit) head -c 1024 /dev/zero;;
over) head -c 1025 /dev/zero;;
large) head -c 1000000 /dev/zero;;
*) exit 99;;
esac
'''
        cases = (("clean", 0), ("dirty", 1), ("null", 1), ("newline", 1),
                 ("error", 128), ("partial", 128), ("limit", 1),
                 ("over", None), ("large", None))
        for index, guard in enumerate(guards()):
            for mode, expected in cases:
                with self.subTest(guard=index, mode=mode), tempfile.TemporaryDirectory() as directory:
                    root = Path(directory)
                    executable = root / "git"
                    executable.write_text(stub, encoding="utf-8")
                    executable.chmod(0o700)
                    env = {"PATH": f"{root}:/usr/bin:/bin", "LC_ALL": "C", "MODE": mode, "scratch": directory}
                    run = execute(guard, env)
                    if expected is None:
                        self.assertNotEqual(run.returncode, 0)
                    else:
                        self.assertEqual(run.returncode, expected, run.stderr)
                    self.assertEqual(run.stdout, b"reached" if expected == 0 else b"")
                    self.assertLessEqual((root / "git-status").stat().st_size, 1024)

    def test_both_guards_pin_untracked_in_real_synthetic_git(self):
        with tempfile.TemporaryDirectory() as directory:
            home = Path(directory) / "home"
            root = Path(directory) / "repo"
            scratch = Path(directory) / "scratch"
            home.mkdir()
            root.mkdir()
            scratch.mkdir()
            env = {"PATH": "/usr/bin:/bin", "LC_ALL": "C", "HOME": str(home),
                   "GIT_CONFIG_NOSYSTEM": "1", "GIT_CONFIG_GLOBAL": "/dev/null", "scratch": str(scratch)}

            def git(*args):
                subprocess.run(["git", "-C", str(root), *args], env=env,
                               check=True, capture_output=True, timeout=5)

            def check(name, expected):
                for index, guard in enumerate(guards()):
                    with self.subTest(state=name, guard=index):
                        run = execute(guard, env, root)
                        self.assertEqual(run.returncode, expected, run.stderr)
                        self.assertEqual(run.stdout, b"reached" if expected == 0 else b"")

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
