"""Synthetic regression for Q2 bounded cleanup. No actual Docker is invoked."""
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / 'docs/backend/coord23-q2-runtime.review.yml'


def inventory_block():
    lines = DRAFT.read_text(encoding='utf-8').splitlines()
    start = '            # Read at most four full container IDs plus one overflow byte.'
    end = '            test "$failed" -eq 0 && test -z "$remaining" || exit 1'
    assert lines.count(start) == lines.count(end) == 1
    block = lines[lines.index(start):lines.index(end) + 1]
    return '\n'.join(line[10:] for line in block) + '\n'


class Q2CleanupInventoryTest(unittest.TestCase):
    def test_inventory_and_removal_boundary(self):
        code = inventory_block()
        stub = r'''#!/bin/bash
set -eu
if [ "$1" = ps ]; then
  [ "$#" -eq 5 ] && [ "$2" = -aq ] && [ "$3" = --no-trunc ] && [ "$4" = --filter ] && [ "$5" = 'label=org.vaultflow.coord23=vf-q2-vf-q2.AbCd1234' ] || exit 99
  if [ -e "$STATE/listed" ]; then
    case "$MODE" in
      remaining) printf '%064d\n' 1;;
      final_failure) printf '%064d\n' 1; exit 9;;
    esac
    exit 0
  fi
  touch "$STATE/listed"
  case "$MODE" in
    empty) :;;
    single|remaining|final_failure|remove_failure) printf '%064d\n' 1;;
    four) printf '%064d\n' 1 2 3 4;;
    five) printf '%064d\n' 1 2 3 4 5;;
    duplicate) printf '%064d\n' 1 1;;
    malformed) printf 'not-an-id\n';;
    short) printf 'abc123\n';;
    extra_nul) printf '%064d\0\n' 1;;
    no_newline) printf '%064d' 1;;
    blank_line) printf '%064d\n\n' 1;;
    partial_failure) printf '%064d\n' 1; exit 9;;
    oversized) head -c 1000000 /dev/zero;;
    initial_failure) exit 9;;
    *) exit 99;;
  esac
elif [ "$1" = rm ]; then
  [ "$#" -eq 3 ] && [ "$2" = -f ] && [[ "$3" =~ ^[a-f0-9]{64}$ ]] || exit 99
  printf '%s\n' "$3" >> "$STATE/removed"
  [ "$MODE" != remove_failure ] || exit 9
else
  exit 99
fi
'''
        cases = (
            ('empty', 0, 0), ('single', 0, 1), ('four', 0, 4),
            ('five', 1, 0), ('duplicate', 1, 0), ('malformed', 1, 0),
            ('short', 1, 0), ('extra_nul', 1, 0), ('no_newline', 1, 0),
            ('blank_line', 1, 0), ('partial_failure', 1, 0),
            ('oversized', 1, 0), ('initial_failure', 1, 0),
            ('remaining', 1, 1), ('final_failure', 1, 1),
            ('remove_failure', 1, 1), ('invalid_label', 1, 0),
        )
        for mode, status, count in cases:
            with self.subTest(case=mode), tempfile.TemporaryDirectory() as d:
                root = Path(d)
                docker = root / 'docker'
                docker.write_text(stub, encoding='utf-8')
                docker.chmod(0o700)
                env = {'PATH': f'{root}:/usr/bin:/bin', 'STATE': d, 'MODE': mode, 'LC_ALL': 'C'}
                label = 'invalid' if mode == 'invalid_label' else 'vf-q2-vf-q2.AbCd1234'
                run = subprocess.run(['bash', '--noprofile', '--norc', '-c',
                                      'set -euo pipefail\nlabel="$1"\n' + code + 'printf reached\n', 'test', label],
                                     env=env, capture_output=True, timeout=5)
                self.assertEqual(run.returncode, status, run.stderr)
                self.assertEqual(run.stdout, b'reached' if status == 0 else b'')
                self.assertEqual(run.stderr, b'')
                removed = root / 'removed'
                self.assertEqual(len(removed.read_text().splitlines()) if removed.exists() else 0, count)


if __name__ == '__main__':
    unittest.main()
