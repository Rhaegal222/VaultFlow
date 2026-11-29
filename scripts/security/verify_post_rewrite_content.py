#!/usr/bin/env python3
"""Read-only post-remediation heuristic gate; not a final privacy certification."""
import argparse
import os
import pathlib
import re
import subprocess
import sys

from verify_post_rewrite_refs import verify

HARD = (
    "private_key", "provider_token", "credential_url", "iban_candidate",
    "tax_id_candidate", "oversize_blobs", "oversize_metadata",
    "lfs_pointer_review_required",
)
REVIEW = (
    "credential_assignment_candidate", "email_candidate",
    "financial_context", "binary_review_required",
)
REQUIRED = HARD + REVIEW + ("objects_listed", "content_objects_scanned", "blobs_scanned")


def evaluate(output):
    counts = {}
    for line in output.splitlines():
        match = re.fullmatch(r"([a-z_]+)=([0-9]+)", line)
        if not match or match[1] not in REQUIRED:
            continue
        key, value = match.groups()
        if key in counts:
            raise ValueError("duplicate audit metric")
        counts[key] = int(value)
    if set(counts) != set(REQUIRED):
        raise ValueError("missing audit metrics")
    if not 0 < counts["blobs_scanned"] <= counts["content_objects_scanned"] <= counts["objects_listed"]:
        raise ValueError("invalid or empty audit scope")
    if any(counts[k] > counts["objects_listed"] for k in HARD + REVIEW):
        raise ValueError("inconsistent audit metrics")
    for key in REQUIRED:
        print(f"{key}={counts[key]}")
    if any(counts[k] for k in HARD):
        print("heuristic_gate=blocked")
        return 1
    if any(counts[k] for k in REVIEW):
        print("heuristic_gate=manual_review_required")
        return 3
    print("heuristic_gate=pass")
    return 0


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("repository", type=pathlib.Path)
    parser.add_argument("manifest", type=pathlib.Path)
    args = parser.parse_args()
    repo, manifest = args.repository.resolve(), args.manifest.resolve()
    try:
        # Keep the candidate offline and frozen. Use verifier and manifest
        # from a separately trusted source, never from the candidate itself.
        if verify(repo, manifest) != 0:
            print("reference_gate=blocked")
            return 1
        scanner = pathlib.Path(__file__).resolve().with_name("git_content_audit.py")
        env = dict(os.environ, GIT_NO_REPLACE_OBJECTS="1")
        result = subprocess.run(
            [sys.executable, str(scanner), "history"], cwd=repo, env=env,
            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
            text=True, timeout=600, check=False,
        )
        if result.returncode != 0:
            print("scanner_error=1")
            return 2
        status = evaluate(result.stdout)
        # Recheck references after scanning; this is not a substitute for a freeze.
        if verify(repo, manifest) != 0:
            print("reference_gate=blocked")
            return 1
        return status
    except (OSError, ValueError, subprocess.SubprocessError):
        print("content_verification_error=1")
        return 2


if __name__ == "__main__":
    sys.exit(main())
