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
        self.entries = None
        self.private = None

    def admitted(self, path, entry, modules):
        if path != b"personal" or entry[:2] != (b"160000", b"commit") or modules != APPROVED_MODULES:
            return False
        if self.entries is None:
            try:
                entries = set()
                for origin in APPROVED_ORIGINS:
                    tree = self.read_tree(origin)
                    link = tree.get(b"personal")
                    if tree.get(b".gitmodules") != APPROVED_MODULES or not link or link[:2] != (b"160000", b"commit"):
                        return False
                    entries.add(link)
                if len(entries) != len(APPROVED_ORIGINS):
                    return False
                self.entries = entries
            except Exception:
                return False
        if entry not in self.entries:
            return False
        # A fresh authenticated check per scan, shared only across occurrences
        # of this one repository in the same scan. No persistent cache.
        if self.private is None:
            self.private = repository_is_private()
        return self.private is True

    def revalidate(self):
        # Also check at scan completion, so a long scan cannot rely on its
        # initial positive observation if the repository becomes public.
        return self.private is not True or repository_is_private()
