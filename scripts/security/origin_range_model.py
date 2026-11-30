"""Synthetic range oracle. No Git, scanner, real evidence or external I/O."""


def observe(trees, parents, order, base, head, marked):
    """Model endpoint-first changed entries and range-wide blob deduplication.

    Inputs are fabricated labels; order is the fixture's introduced topo order.
    Return synthetic observations only, never use as a custodian scanner.
    """
    if type(trees) is not dict or type(parents) is not dict or trees.keys() != parents.keys():
        raise ValueError('invalid fixture')
    if type(order) is not tuple or type(marked) is not frozenset or base not in trees or head not in trees:
        raise ValueError('invalid fixture')
    if len(trees) > 128 or any(type(t) is not dict or len(t) > 128 for t in trees.values()):
        raise ValueError('invalid fixture')
    ancestors = {}
    pending = set(trees)
    while pending:
        if any(type(parents[n]) is not tuple or any(p not in trees for p in parents[n]) for n in pending):
            raise ValueError('invalid fixture')
        ready = {n for n in pending if all(p in ancestors for p in parents[n])}
        if not ready:
            raise ValueError('invalid fixture')
        for n in ready:
            ancestors[n] = {n}.union(*(ancestors[p] for p in parents[n]))
        pending -= ready
    introduced = ancestors[head] - ancestors[base]
    if len(order) != len(introduced) or set(order) != introduced:
        raise ValueError('invalid fixture')
    visited = set(ancestors[base])
    for node in order:
        if not set(parents[node]) <= visited:
            raise ValueError('invalid fixture')
        visited.add(node)
    def changes(old, new):
        return {(path, entry) for path, entry in new.items() if old.get(path) != entry}
    endpoint = changes(trees[base], trees[head])
    entries = set(endpoint)
    for node in order:
        first = parents[node][0] if parents[node] else None
        entries.update(changes(trees[first] if first is not None else {}, trees[node]))
    def blobs(items):
        return {entry[2] for _, entry in items if entry[1] == 'blob'}
    checked = blobs(entries)
    return {
        'introduced_commits': len(order),
        'changed_entries': len(entries),
        'changed_blobs': len(checked),
        'synthetic_flags': len(checked & marked),
        'endpoint_delta_flag': bool(blobs(endpoint) & marked),
        'endpoint_snapshot_flag': bool(blobs(trees[head].items()) & marked),
        'baseline_snapshot_flag': bool(blobs(trees[base].items()) & marked),
    }
