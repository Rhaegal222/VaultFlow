#!/usr/bin/env python3
"""Compare sanitized PR event and commit metadata; never authorizes a merge."""
import argparse
import json
import re
import sys


SHA = re.compile(r"[0-9a-f]{40}")


def require_sha(value):
    if not isinstance(value, str) or not SHA.fullmatch(value) or value == "0" * 40:
        raise ValueError("Invalid exact commit SHA")
    return value


def diagnose(event_base, event_head, event_merge, observed_merge, parents):
    base, head, merge, actual = map(require_sha, (event_base, event_head, event_merge, observed_merge))
    if not isinstance(parents, list):
        raise ValueError("Expected an ordered parent list")
    parents = [require_sha(parent) for parent in parents]
    if len(parents) != 2 or parents[0] == parents[1]:
        category = "invalid_parent_shape"
    elif actual != merge:
        category = "merge_identity_mismatch"
    elif parents == [base, head]:
        category = "coherent_metadata_only"
    elif parents == [head, base]:
        category = "parent_order_mismatch"
    elif parents[0] != base and parents[1] == head:
        category = "base_mismatch"
    elif parents[0] == base and parents[1] != head:
        category = "head_mismatch"
    else:
        category = "both_parents_mismatch"
    return {"category": category, "event_base": base, "event_head": head,
            "event_merge": merge, "observed_merge": actual, "observed_parents": parents,
            "merge_authorized": False, "privacy_scan_executed": False}


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    for key in ("event-base", "event-head", "event-merge", "observed-merge"):
        parser.add_argument("--" + key, required=True)
    parser.add_argument("--parents", nargs="*", required=True)
    args = parser.parse_args(argv)
    try:
        result = diagnose(args.event_base, args.event_head, args.event_merge,
                          args.observed_merge, args.parents)
    except ValueError:
        print(json.dumps({"category": "invalid_metadata", "merge_authorized": False,
                          "privacy_scan_executed": False}))
        return 2
    print(json.dumps(result, sort_keys=True))
    return 0 if result["category"] == "coherent_metadata_only" else 2


if __name__ == "__main__":
    sys.exit(main())
