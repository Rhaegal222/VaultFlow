"""Synthetic regression; no actual Docker daemon or workflow is invoked."""
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / "docs/backend/coord23-q2-runtime.review.yml"


def fragment(start, end, include_end=False):
    lines = [line[10:] for line in DRAFT.read_text().splitlines() if line.startswith("          ")]
    assert lines.count(start) == lines.count(end) == 1
    first, last = lines.index(start), lines.index(end)
    return "\n".join(lines[first + 1:last + int(include_end)]) + "\n"


class Q2ResourceTest(unittest.TestCase):
    def test_scratch(self):
        code = fragment('cat >"$scratch/check-scratch.py" <<\'Q2_RESOURCE_PY\'', "Q2_RESOURCE_PY")
        cases = (("empty", 0), ("exact_file", 0), ("large_file", 1),
                 ("exact_total", 0), ("total_plus", 1), ("32_entries", 0),
                 ("33_entries", 1), ("symlink", 1), ("hardlink", 1),
                 ("fifo", 1), ("depth3", 0), ("depth4", 1),
                 ("missing", 1), ("root_symlink", 1))
        for name, expected in cases:
            with self.subTest(case=name), tempfile.TemporaryDirectory() as d:
                root = Path(d) / "root"
                root.mkdir()

                def make(path, size):
                    with (root / path).open("wb") as handle:
                        handle.truncate(size)

                if name in ("exact_file", "large_file"):
                    make("f", 2097152 + int(name == "large_file"))
                if name in ("exact_total", "total_plus"):
                    for i in range(8):
                        make(str(i), 2097152)
                    if name == "total_plus":
                        make("extra", 1)
                if name.endswith("_entries"):
                    for i in range(int(name[:2])):
                        make(str(i), 0)
                if name == "symlink":
                    (root / "f").symlink_to("/dev/null")
                if name == "hardlink":
                    make("a", 1)
                    os.link(root / "a", root / "b")
                if name == "fifo":
                    os.mkfifo(root / "f")
                if name.startswith("depth"):
                    (root / "/".join(["d"] * int(name[-1]))).mkdir(parents=True)
                if name in ("missing", "root_symlink"):
                    root.rmdir()
                if name == "root_symlink":
                    root.symlink_to(d)
                run = subprocess.run(["python3", "-I", "-c", code, str(root)], capture_output=True, timeout=3)
                self.assertEqual((run.returncode, run.stdout, run.stderr), (expected, b"", b""))

    def test_preloaded_images(self):
        code = fragment("# No image pull, tag, build, remove or prune: provisioning owns images.",
                        'verify_images >"$scratch/image-before"', True)
        stub = r'''#!/bin/bash
set -eu
[ "$#" -eq 5 ] && [ "$1 $2 $3 $4" = 'image inspect --format {{.Id}}' ] || exit 99
case "$MODE" in
absent) exit 1;;
post_absent) [ ! -e "$scratch/image-before-done" ] || exit 1;;
malformed) printf 'bad\n'; exit 0;;
multiple) printf 'sha256:%064d\nsha256:%064d\n' 0 0; exit 0;;
extra_nul) printf 'sha256:%064d\0\n' 0; exit 0;;
missing_newline) printf 'sha256:%064d' 0; exit 0;;
drift) if [ -e "$scratch/image-before-done" ]; then printf 'sha256:%064d\n' 1; exit 0; fi;;
esac
printf 'sha256:%064d\n' 0
'''
        cases = ("ok", "absent", "malformed", "multiple", "extra_nul", "missing_newline", "drift", "post_absent")
        for name in cases:
            with self.subTest(case=name), tempfile.TemporaryDirectory() as d:
                root = Path(d)
                scratch = root / "scratch"
                scratch.mkdir()
                docker = root / "docker"
                docker.write_text(stub)
                docker.chmod(0o700)
                env = dict(PATH=f"{root}:/usr/bin:/bin", MODE=name, scratch=str(scratch), LC_ALL="C",
                           SERVING_IMAGE="synthetic/s", WORKER_IMAGE="synthetic/w",
                           NO_BCMATH_IMAGE="synthetic/n", PHP32_IMAGE="synthetic/p")
                script = ('set -euo pipefail\n' + code + 'touch "$scratch/image-before-done"\n'
                          'verify_images >"$scratch/image-after"\ncmp -s "$scratch/image-before" "$scratch/image-after"\nprintf reached\n')
                run = subprocess.run(["bash", "--noprofile", "--norc", "-c", script], env=env, capture_output=True, timeout=5)
                self.assertEqual((run.returncode, run.stdout), (0, b"reached") if name == "ok" else (1, b""))

    def test_real_file_size_limit(self):
        for size in (2097152, 2097153):
            with self.subTest(size=size), tempfile.TemporaryDirectory() as d:
                path = Path(d) / "out"
                run = subprocess.run(["bash", "-c", 'ulimit -f 2048; head -c "$1" /dev/zero > "$2"',
                                      "test", str(size), str(path)], capture_output=True, timeout=3)
                self.assertEqual(run.returncode == 0, size == 2097152)
                self.assertEqual(path.stat().st_size, 2097152)


if __name__ == "__main__":
    unittest.main()
