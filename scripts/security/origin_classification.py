"""Pure classification of sanitized evidence; no Git, scanner, I/O or authority."""

SOURCES = frozenset(("P3", "P4", "P0.06"))


def classify(*, pins_verified, complete, same_finding, baseline_clear,
             endpoint, introduced, membership):
    """Only a complete, correlated, exact-pin observation can establish origin."""
    unknown = {"origin": "unknown", "source": "unknown",
               "classification": "unknown", "disposition": "hold"}
    if not all(value is True for value in (
            pins_verified, complete, same_finding, baseline_clear, introduced)):
        return unknown
    if endpoint is not True and endpoint is not False:
        return unknown
    source = "unknown"
    # Membership is for the same finding in each introduced source ancestry.
    # Missing, ambiguous or merge-only attribution is never guessed.
    if type(membership) is dict and membership.keys() == SOURCES:
        if all(type(value) is bool for value in membership.values()):
            present = [key for key, value in membership.items() if value]
            if len(present) == 1:
                source = present[0]
    return {"origin": "endpoint" if endpoint else "introduced-history",
            "source": source, "classification": "heuristic",
            "disposition": "hold"}
