"""Owner-approved private submodule: metadata-only, fail-closed admission.

Do not supply the metadata credential to a candidate-controlled workflow.
Run this policy in an independently trusted verifier using only the public
repository objects and a GitHub App credential limited to repository metadata.
"""
import json
import os
import urllib.error
import urllib.request

APPROVED_REPOSITORY = "Rhaegal222/VaultFlow-Personal"
APPROVED_REPOSITORY_ID = 1406474711
APPROVED_MODULES = (b"100644", b"blob", b"935d5580c2189d06793c66ba27dc0834e50111d6")
# Public VaultFlow commits, not private-repository object IDs. New pointer
# versions require separately reviewed provenance before extending this set.
APPROVED_ORIGINS = (
    "c2cb80720a9dbe841d3a0b6f69c7b10f4d98343e",
    "8f23968587618a89ba40e06b1e9b34e8bae89b8d",
    "2a6d46cc5288c5fe2c39a6bdf6b600e81dcdf89b",
    "aa9460650215495d5c2a2d5a822f251c0b09e3d1",
)
TOKEN_ENV = "VAULTFLOW_PRIVATE_REPO_METADATA_TOKEN"


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        raise urllib.error.HTTPError(req.full_url, code, "Redirect denied", headers, fp)


def repository_is_private():
    """Fetch only repository metadata, never Git objects or repository contents."""
    token = os.environ.get(TOKEN_ENV, "")
    if not token or len(token) > 4096 or any(ord(c) < 33 or ord(c) > 126 for c in token):
        return False
    request = urllib.request.Request(
        "https://api.github.com/repos/" + APPROVED_REPOSITORY,
        headers={
            "Authorization": "Bearer " + token,
            "Accept": "application/vnd.github+json",
            "X-GitHub-Api-Version": "2022-11-28",
            "User-Agent": "VaultFlow-Private-Reference-Verification",
        },
        method="GET",
    )
    try:
        # Fixed HTTPS endpoint, system TLS verification, no environment proxy,
        # no redirect, bounded response. No URL from candidate data is fetched.
        opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect())
        with opener.open(request, timeout=10) as response:
            if response.status != 200 or response.geturl() != request.full_url:
                return False
            data = response.read(65537)
        if len(data) > 65536:
            return False
        obj = json.loads(data)
        return (
            type(obj) is dict
            and type(obj.get("id")) is int
            and obj["id"] == APPROVED_REPOSITORY_ID
            and obj.get("full_name") == APPROVED_REPOSITORY
            and obj.get("private") is True
            and obj.get("visibility") == "private"
        )
    except Exception:
        # Never disclose a token, private repository metadata, exception body,
        # or remote response in the public CI log. Unknown is not private.
        return False


class PrivateSubmodulePolicy:
    def __init__(self, read_tree):
        self.read_tree = read_tree
        self.origins = None

    def matches_approved_context(self, path, entry, modules):
        if path != b"personal" or entry[:2] != (b"160000", b"commit") or modules != APPROVED_MODULES:
            return False
        if self.origins is None:
            try:
                origins = {}
                for origin in APPROVED_ORIGINS:
                    tree = self.read_tree(origin)
                    link = tree.get(b"personal")
                    if tree.get(b".gitmodules") != APPROVED_MODULES or not link or link[:2] != (b"160000", b"commit"):
                        return False
                    origins[origin] = link
                if len(set(origins.values())) != len(APPROVED_ORIGINS):
                    return False
                self.origins = origins
            except Exception:
                return False
        return entry in self.origins.values()

    def approved_origin(self, commit, path, entry, modules):
        # Approval is attached to the exact public occurrence, not a reusable
        # pointer value. A later commit needs its own reviewed origin.
        return (
            self.matches_approved_context(path, entry, modules)
            and self.origins.get(commit) == entry
        )

    def admitted(self, path, entry, modules):
        # The range scanner deduplicates identical binding/pointer contexts.
        # Each distinct authorized context needs a fresh authenticated result.
        return self.matches_approved_context(path, entry, modules) and repository_is_private() is True

    def revalidate(self):
        # Called at completion when at least one context was admitted.
        return repository_is_private() is True
