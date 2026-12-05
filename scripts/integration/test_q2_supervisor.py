"""Synthetic tests for the inert Q2 supervisor; no real Docker or workflow.

The actual Bash/GNU timeout process boundary is exercised with reduced test
budgets. Docker cleanup commands are exercised against a local stub only.
"""
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / "docs/backend/coord23-q2-runtime.review.yml"


def supervisor():
    source = DRAFT.read_text(encoding="utf-8")
    start = "      - name: Isolated real runtime controls\n        shell: bash\n        run: |\n"
    end = "          timeout --kill-after=5s 840s bash -s -- \"$scratch\" \"$label\" <<'Q2_WORK'\n"
    assert source.count(start) == source.count(end) == 1
    block = source.split(start, 1)[1].split(end, 1)[0] + end
    assert all(line.startswith("          ") for line in block.splitlines())
    block = "\n".join(line[10:] for line in block.splitlines()) + "\n"
    assert block.count("timeout --kill-after=5s 115s") == 1
    assert block.count("timeout --kill-after=5s 840s") == 1
    return block.replace("timeout --kill-after=5s 115s", "timeout --kill-after=0.2s 0.6s").replace(
        "timeout --kill-after=5s 840s", "timeout --kill-after=0.2s 0.5s"
    )


def execute(prefix, work, root, extra_env=None):
    runner = root / "runner"
    runner.mkdir()
    env = {"PATH": "/usr/bin:/bin", "RUNNER_TEMP": str(runner), "LC_ALL": "C"}
    env.update(extra_env or {})
    result = subprocess.run(
        ["bash", "--noprofile", "--norc", "-c", prefix + work + "\nQ2_WORK\n"],
        env=env, capture_output=True, timeout=5,
    )
    return result, not list(runner.iterdir())


class Q2SupervisorTest(unittest.TestCase):
    def test_separate_budgets_and_status(self):
        prefix = supervisor()
        start = prefix.index("  set -euo pipefail\n", prefix.index("<<'Q2_CLEANUP'"))
        end = prefix.index("\nQ2_CLEANUP", start)
        good = 'rm -rf -- "$1"; echo CLEAN >&2'
        cases = (
            ("success", "exit 0", good, 0, True),
            ("work_failure", "exit 7", good, 7, True),
            ("work_timeout", "sleep 10", good, 124, True),
            ("work_ignores_term", "trap '' TERM; sleep 10", good, 137, True),
            ("cleanup_failure", "exit 0", "exit 9", 1, False),
            ("cleanup_timeout", "exit 0", "sleep 10", 1, False),
            ("both_fail", "exit 7", "exit 9", 1, False),
        )
        for name, work, cleanup, status, removed in cases:
            with self.subTest(case=name), tempfile.TemporaryDirectory() as directory:
                root = Path(directory)
                result, actual_removed = execute(prefix[:start] + cleanup + prefix[end:], work, root)
                self.assertEqual(result.returncode, status, result.stderr)
                self.assertEqual(actual_removed, removed)
                self.assertEqual(b"Q2 verified" in result.stdout, status == 0)

    def test_real_cleanup_body_with_docker_stub(self):
        prefix = supervisor()
        stub = '''#!/bin/bash
set -euo pipefail
case "$1 $2" in
  'ps -aq')
    test "$#" -eq 5
    test "$3" = --no-trunc
    test "$4" = --filter
    [[ "$5" == label=org.vaultflow.coord23=vf-q2-* ]]
    if [ "$MODE" = list_failure ]; then exit 9; fi
    if [ "$MODE" != clean ] && [ ! -e "$STATE/removed" ]; then printf '%064d\\n' 1; fi
    ;;
  'rm -f')
    test "$#" -eq 3
    test "$3" = "$(printf %064d 1)"
    if [ "$MODE" = remove_failure ]; then exit 9; fi
    if [ "$MODE" != remaining ]; then touch "$STATE/removed"; fi
    ;;
  *) exit 99;;
esac
'''
        cases = (("clean", 0), ("remove_success", 0), ("list_failure", 1),
                 ("remove_failure", 1), ("remaining", 1))
        for mode, status in cases:
            with self.subTest(mode=mode), tempfile.TemporaryDirectory() as directory:
                root = Path(directory)
                docker = root / "docker"
                docker.write_text(stub, encoding="utf-8")
                docker.chmod(0o700)
                result, removed = execute(prefix, "exit 0", root, {
                    "PATH": f"{root}:/usr/bin:/bin", "MODE": mode, "STATE": str(root),
                })
                self.assertEqual(result.returncode, status, result.stderr)
                self.assertEqual(removed, status == 0)
                self.assertEqual(b"Q2 verified" in result.stdout, status == 0)


if __name__ == "__main__":
    unittest.main()
