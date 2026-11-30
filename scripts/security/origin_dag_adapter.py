"""Synthetic DAG qualification only; no repository, scanner, network or output I/O."""
from origin_classification import classify


def unknown():
    return dict(origin='unknown', source='unknown', classification='unknown', disposition='hold')


def evaluate(graph, scans, *, candidate, base, sources, expected_parents,
             scanner_matches, original_finding):
    """Model complete per-node evidence and opaque correlation in memory only.

    Node labels and finding labels are fabricated test tokens. This does not
    implement or reproduce the real scanner's object/diff semantics.
    """
    if scanner_matches is not True or type(graph) is not dict or type(scans) is not dict:
        return unknown()
    if not 1 <= len(graph) <= 1024 or graph.keys() != scans.keys():
        return unknown()
    if type(sources) is not dict or sources.keys() != {'P3', 'P4', 'P0.06'}:
        return unknown()
    if any(type(x) is not str or not x or len(x) > 128 for x in
           [candidate, base, original_finding, *sources.values(), *graph]):
        return unknown()
    ordered = (base, sources['P3'], sources['P4'], sources['P0.06'])
    if len(set(ordered + (candidate,))) != 5 or type(expected_parents) is not tuple:
        return unknown()
    if expected_parents != ordered or graph.get(candidate) != ordered:
        return unknown()
    for node, parents in graph.items():
        if type(parents) is not tuple or len(parents) > 16:
            return unknown()
        if any(type(p) is not str or p not in graph for p in parents) or len(set(parents)) != len(parents):
            return unknown()
        findings = scans[node]
        if type(findings) is not tuple or len(findings) > 1:
            return unknown()
        if findings and (type(findings[0]) is not str or findings[0] != original_finding):
            return unknown()
    # Kahn-style traversal: refuse missing nodes, cycles, and unrelated evidence.
    ancestors = {}
    pending = set(graph)
    while pending:
        ready = [n for n in pending if all(p in ancestors for p in graph[n])]
        if not ready:
            return unknown()
        for n in ready:
            ancestors[n] = {n}.union(*(ancestors[p] for p in graph[n]))
        pending.difference_update(ready)
    if ancestors[candidate] != set(graph):
        return unknown()
    baseline = ancestors[base]
    introduced = ancestors[candidate] - baseline
    if scans[base] or any(scans[n] for n in baseline):
        return unknown()
    matched = {n for n in introduced if scans[n]}
    if not matched:
        return unknown()
    membership = {key: bool(matched & (ancestors[node] - baseline))
                  for key, node in sources.items()}
    return classify(pins_verified=True, complete=True, same_finding=True,
                    baseline_clear=True, endpoint=candidate in matched,
                    introduced=True, membership=membership)
