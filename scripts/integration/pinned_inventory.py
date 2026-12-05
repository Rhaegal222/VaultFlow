#!/usr/bin/env python3
"""Read-only, pinned integration inventory; never authorizes or performs a merge."""
import argparse
import json
import re
import subprocess
import sys


def git(*args):
    return subprocess.check_output(["git", *args])


def pin(value):
    if not re.fullmatch(r"[0-9a-f]{40}", value):
        raise ValueError("Expected a full lowercase commit SHA")
    if git("rev-parse", "--verify", value + "^{commit}").decode().strip() != value:
        raise ValueError("Expected an exact commit object")
    return value


def paths(base, head):
    raw = git("diff", "--no-renames", "--name-only", "-z", base, head, "--")
    return set(filter(None, raw.split(b"\0")))


def inventory(base, head):
    base, head = pin(base), pin(head)
    common = git("merge-base", "--all", base, head).decode().splitlines()
    if len(common) != 1:
        raise ValueError("Expected exactly one merge base; manual review required")
    root = common[0]
    behind, ahead = map(int, git("rev-list", "--left-right", "--count",
                                 base + "..." + head).split())
    left, right = paths(root, base), paths(root, head)
    return {
        "base": base, "head": head, "merge_base": root,
        "ahead": ahead, "behind": behind,
        "base_changed_paths": len(left), "head_changed_paths": len(right),
        "overlap": [p.decode("utf-8", "backslashreplace") for p in sorted(left & right)],
        "merge_authorized": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base", required=True)
    parser.add_argument("--head", required=True)
    args = parser.parse_args()
    try:
        print(json.dumps(inventory(args.base, args.head), indent=2))
    except (ValueError, subprocess.CalledProcessError) as exc:
        print("Integration inventory failed: " + type(exc).__name__, file=sys.stderr)
        return 2
    return 0


if __name__ == "__main__":
    sys.exit(main())
