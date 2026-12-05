"""Synthetic regression for the inert Q2 FPM polling boundary.

No Docker, network, FPM or workflow is invoked. Run from a checkout with
python3 scripts/integration/test_q2_http_poll.py.
"""
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / "docs/backend/coord23-q2-runtime.review.yml"


class Q2HttpPollTest(unittest.TestCase):
    def test_exact_body_and_success_from_same_attempt(self):
        source = DRAFT.read_text(encoding="utf-8")
        start = '          # A body alone is not evidence:'
        end = '          test "$http_ready" -eq 1'
        self.assertEqual(source.count(start), 1)
        self.assertEqual(source.count(end), 1)
        block = source[source.index(start):source.index(end) + len(end)]
        cases = (
            ("clean", "printf %s Q2_OK:fpm-fcgi; return 0", 0),
            ("wrong", "printf %s WRONG; return 0", 1),
            ("empty", "return 0", 1),
            ("failure_body", "printf %s Q2_OK:fpm-fcgi; return 1", 1),
            ("timeout_body", "printf %s Q2_OK:fpm-fcgi; return 124", 1),
            ("extra_newline", r'printf "Q2_OK:fpm-fcgi\n"; return 0', 1),
            ("extra_nul", r'printf "Q2_OK:fpm-fcgi\0"; return 0', 1),
            ("partial", "printf %s Q2_OK; return 1", 1),
            ("recover", 'if [ "$attempt" = 1 ]; then printf %s Q2_OK:fpm-fcgi; return 1; else printf %s Q2_OK:fpm-fcgi; return 0; fi', 0),
            ("stale", 'if [ "$attempt" = 1 ]; then printf %s Q2_OK:fpm-fcgi; return 1; else return 0; fi', 1),
            ("oversize", 'printf "%02000d" 0; return 0', 1),
        )
        for name, stub, expected in cases:
            with self.subTest(case=name), tempfile.TemporaryDirectory() as scratch:
                script = (
                    'set -euo pipefail\nhttp_name=synthetic\nscratch="$1"\n'
                    'seq() { printf "1\\n2\\n"; }\nsleep() { :; }\n'
                    'timeout() { ' + stub + '; }\n' + block + '\nprintf reached\n'
                )
                result = subprocess.run(
                    ["bash", "--noprofile", "--norc", "-c", script, "test", scratch],
                    capture_output=True, timeout=5,
                    env={"PATH": "/usr/bin:/bin", "LC_ALL": "C"},
                )
                self.assertEqual(result.returncode, expected)
                self.assertEqual(result.stdout, b"reached" if expected == 0 else b"")


if __name__ == "__main__":
    unittest.main()
