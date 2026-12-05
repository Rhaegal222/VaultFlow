#!/usr/bin/env python3
"""Verify checkout identity before Backend CI installs or executes dependencies."""
import argparse
import re
import subprocess
import sys


def git(*args):
    return subprocess.check_output(
        ["git", "--no-replace-objects", *args], text=True, stderr=subprocess.DEVNULL
    ).strip()


def verify(event, expected, base="", head=""):
    if event not in {"push", "pull_request", "workflow_dispatch"}:
        return False
    if not re.fullmatch(r"[0-9a-f]{40}", expected):
        return False
    if git("rev-parse", "--verify", "HEAD") != expected:
        return False
    if event == "pull_request":
        if not all(re.fullmatch(r"[0-9a-f]{40}", s) for s in (base, head)):
            return False
        # Read the actual commit header, not a shallow traversal or mutable ref.
        raw = git("cat-file", "commit", expected)
        parents = [line[7:] for line in raw.split("\n\n", 1)[0].splitlines()
                   if line.startswith("parent ")]
        if parents != [base, head]:
            return False
        if any(git("cat-file", "-t", oid) != "commit" for oid in parents):
            return False
    elif base or head:
        return False
    return True


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--event", required=True)
    parser.add_argument("--sha", required=True)
    parser.add_argument("--base", default="")
    parser.add_argument("--head", default="")
    args = parser.parse_args()
    try:
        valid = verify(args.event, args.sha, args.base, args.head)
    except (OSError, subprocess.SubprocessError, UnicodeError):
        valid = False
    print("backend_checkout_identity=" + ("passed" if valid else "failed"))
    return 0 if valid else 2


if __name__ == "__main__":
    sys.exit(main())
