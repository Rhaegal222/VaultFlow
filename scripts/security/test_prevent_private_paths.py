import pathlib
import subprocess
import tempfile
import unittest
from unittest.mock import patch

import prevent_private_paths as gate
import private_submodule_policy as private_policy
import json
from unittest.mock import MagicMock


class PreventionRangeTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = pathlib.Path(self.temp.name)
        self.git("init", "--quiet")
        self.git("config", "user.name", "Synthetic Test")
        self.git("config", "user.email", "test@example.invalid")
        self.write("README.md", b"baseline")
        self.base = self.commit()
        self.patcher = patch.object(gate, "git", side_effect=self.git)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)

    def git(self, *args):
        return subprocess.check_output(["git", *args], cwd=self.root, stderr=subprocess.DEVNULL)

    def write(self, name, data):
        path = self.root / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes(data)

    def commit(self):
        self.git("add", "-A")
        self.git("commit", "--quiet", "-m", "synthetic change")
        return self.git("rev-parse", "HEAD").strip().decode()

    def test_removed_intermediate_risky_path_is_detected(self):
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(2, coverage["introduced_commits_checked"])

    def test_removed_intermediate_content_is_detected(self):
        self.write("sample.txt", b"postgresql" + b"://demo:" + b"fictional@localhost")
        self.commit()
        (self.root / "sample.txt").unlink()
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["content_credential_url"])
        self.assertEqual(1, coverage["changed_blobs_checked"])

    def test_clean_change_passes(self):
        self.write("README.md", b"generic documentation")
        head = self.commit()
        counts, coverage = gate.inspect_range(self.base, head)
        self.assertFalse(counts)
        self.assertEqual(1, coverage["introduced_commits_checked"])
        self.assertEqual(1, coverage["changed_blobs_checked"])

    def test_merge_candidate_excludes_unchanged_target_history(self):
        self.git("checkout", "-b", "target")
        self.write("target.txt", b"target branch content")
        target = self.commit()
        self.git("checkout", "-b", "proposal", self.base)
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        self.write("proposal.txt", b"proposal branch content")
        proposal = self.commit()
        self.git("checkout", "target")
        self.git("merge", "--no-ff", "--quiet", "-m", "synthetic merge", proposal)
        merged = self.git("rev-parse", "HEAD").strip().decode()
        counts, coverage = gate.inspect_range(target, merged)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(3, coverage["introduced_commits_checked"])
        self.assertEqual(2, coverage["changed_blobs_checked"])

    def test_new_branch_range_uses_common_ancestor(self):
        self.git("checkout", "-b", "default")
        self.write("default.txt", b"default branch content")
        default = self.commit()
        self.git("checkout", "-b", "new-feature", self.base)
        self.write(".env", b"fictional setting")
        self.commit()
        (self.root / ".env").unlink()
        head = self.commit()
        baseline = self.git("merge-base", head, default).strip().decode()
        self.assertEqual(self.base, baseline)
        counts, coverage = gate.inspect_range(baseline, head)
        self.assertEqual(1, counts["environment"])
        self.assertEqual(2, coverage["introduced_commits_checked"])

    def test_empty_tree_only_checks_snapshot(self):
        self.write("README.md", b"generic documentation")
        head = self.commit()
        empty = subprocess.check_output(
            ["git", "hash-object", "-t", "tree", "-w", "--stdin"],
            cwd=self.root, input=b"",
        ).strip().decode()
        counts, coverage = gate.inspect_range(empty, head)
        self.assertFalse(counts)
        self.assertEqual(0, coverage["intermediate_history_checked"])
        self.assertEqual(1, coverage["changed_blobs_checked"])


    def gitlink_commit(self, oid, message="synthetic gitlink"):
        self.git("update-index", "--add", "--cacheinfo", "160000," + oid + ",personal")
        self.git("commit", "--quiet", "-m", message)
        return self.git("rev-parse", "HEAD").strip().decode()

    def private_fixture(self):
        # No private repository, real pointer or real credential is used.
        self.write(".gitmodules", b'[submodule "personal"]\n\tpath = personal\n\turl = https://github.com/example/private-fixture.git\n')
        self.git("add", ".gitmodules")
        origin = self.gitlink_commit("1" * 40)
        modules = gate.tree(origin)[b".gitmodules"]
        return origin, modules

    def test_private_link_requires_fresh_positive_metadata_and_recheck(self):
        origin, modules = self.private_fixture()
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True) as verify:
            counts, coverage = gate.inspect_range(self.base, origin)
            self.assertFalse(counts)
            self.assertEqual(1, coverage["admitted_private_gitlink_versions"])
            self.assertEqual(2, verify.call_count)
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", side_effect=[True, False]):
            counts, coverage = gate.inspect_range(self.base, origin)
            self.assertEqual(1, counts["private_gitlink_visibility_unconfirmed"])
            self.assertEqual(0, coverage["admitted_private_gitlink_versions"])

    def test_unavailable_private_metadata_denies_even_removed_intermediate_link(self):
        origin, modules = self.private_fixture()
        self.git("rm", "--cached", "personal")
        (self.root / ".gitmodules").unlink()
        head = self.commit()
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=False):
            counts, coverage = gate.inspect_range(self.base, head)
            self.assertEqual(1, counts["personal_gitlink"])
            self.assertEqual(0, coverage["admitted_private_gitlink_versions"])

    def test_retarget_without_pointer_change_and_unapproved_pointer_are_denied(self):
        origin, modules = self.private_fixture()
        self.write(".gitmodules", b'[submodule "personal"]\n\tpath = personal\n\turl = https://github.com/example/other.git\n')
        self.git("add", ".gitmodules")
        self.git("commit", "--quiet", "-m", "synthetic retarget")
        changed = self.git("rev-parse", "HEAD").strip().decode()
        self.assertEqual(gate.tree(origin)[b"personal"], gate.tree(changed)[b"personal"])
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, _ = gate.inspect_range(origin, changed)
            self.assertEqual(1, counts["personal_gitlink"])
        self.git("checkout", "--detach", origin)
        other = self.gitlink_commit("2" * 40)
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, _ = gate.inspect_range(origin, other)
            self.assertEqual(1, counts["personal_gitlink"])

    def test_private_path_as_ordinary_blob_is_not_an_admitted_submodule(self):
        self.write("personal/synthetic.txt", b"fabricated")
        head = self.commit()
        counts, _ = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["personal_data_path"])

    def test_unchanged_approved_link_is_checked_in_each_new_scan(self):
        origin, modules = self.private_fixture()
        self.write("README.md", b"unrelated change")
        self.git("add", "README.md")
        self.git("commit", "--quiet", "-m", "synthetic unchanged link")
        head = self.git("rev-parse", "HEAD").strip().decode()
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=False) as verify:
            counts, _ = gate.inspect_range(origin, head)
            self.assertEqual(1, counts["personal_gitlink"])
            self.assertEqual(1, verify.call_count)

    def test_unknown_gitlink_path_denied(self):
        self.git("update-index", "--add", "--cacheinfo", "160000," + "3" * 40 + ",unapproved")
        self.git("commit", "--quiet", "-m", "synthetic unapproved link")
        head = self.git("rev-parse", "HEAD").strip().decode()
        counts, _ = gate.inspect_range(self.base, head)
        self.assertEqual(1, counts["unapproved_gitlink"])

    def test_approved_link_does_not_mask_credential_or_sensitive_path(self):
        origin, modules = self.private_fixture()
        self.write(".env", b"synthetic configuration")
        self.write("sample.txt", b"postgresql" + b"://demo:" + b"fictional@localhost")
        head = self.commit()
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, coverage = gate.inspect_range(self.base, head)
            self.assertEqual(1, counts["environment"])
            self.assertEqual(1, counts["content_credential_url"])
            self.assertEqual(1, coverage["admitted_private_gitlink_versions"])


    def synthetic_commit_tree(self, source, parents, message):
        # Construct actual Git DAG edges without fetching any submodule.
        tree = self.git("rev-parse", source + "^{tree}").strip().decode()
        args = ["commit-tree", tree, "-m", message]
        for parent in parents:
            args.extend(["-p", parent])
        return self.git(*args).strip().decode()

    def test_distinct_approved_contexts_each_require_fresh_visibility(self):
        first, modules = self.private_fixture()
        second = self.gitlink_commit("2" * 40, "synthetic second approved origin")
        with patch.object(private_policy, "APPROVED_ORIGINS", (first, second)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True) as verify:
            counts, coverage = gate.inspect_range(self.base, second)
            self.assertFalse(counts)
            self.assertEqual(2, coverage["admitted_private_gitlink_versions"])
            self.assertEqual(3, verify.call_count)
        # Both encounter orders and a final transition to public must fail.
        for outcomes in ([True, False, True], [False, True, True], [True, True, False]):
            with self.subTest(outcomes=outcomes), patch.object(private_policy, "APPROVED_ORIGINS", (first, second)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", side_effect=outcomes) as verify:
                counts, coverage = gate.inspect_range(self.base, second)
                self.assertTrue(counts)
                self.assertEqual(3, verify.call_count)
                if outcomes[-1]:
                    self.assertEqual(1, counts["personal_gitlink"])
                    self.assertEqual(1, coverage["admitted_private_gitlink_versions"])
                else:
                    self.assertEqual(2, counts["private_gitlink_visibility_unconfirmed"])
                    self.assertEqual(0, coverage["admitted_private_gitlink_versions"])

    def test_reintroduced_approved_pointer_denied_even_if_seen_earlier(self):
        origin, modules = self.private_fixture()
        removed = self.synthetic_commit_tree(self.base, [origin], "synthetic removal")
        restored = self.synthetic_commit_tree(origin, [removed], "synthetic unauthorized restoration")
        removed_again = self.synthetic_commit_tree(self.base, [restored], "synthetic second removal")
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            for base, head in ((self.base, removed_again), (removed, restored), (restored, restored)):
                with self.subTest(base=base, head=head):
                    counts, coverage = gate.inspect_range(base, head)
                    self.assertEqual(1, counts["private_gitlink_unapproved_introduction"])
                    self.assertEqual(0, coverage["admitted_private_gitlink_versions"])

    def test_reuse_of_older_approved_pointer_after_update_is_denied(self):
        first, modules = self.private_fixture()
        second = self.gitlink_commit("2" * 40, "synthetic second approved origin")
        restored = self.synthetic_commit_tree(first, [second], "synthetic old version reuse")
        with patch.object(private_policy, "APPROVED_ORIGINS", (first, second)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, _ = gate.inspect_range(second, restored)
            self.assertEqual(1, counts["private_gitlink_unapproved_introduction"])

    def test_merge_second_parent_link_is_an_unapproved_introduction(self):
        origin, modules = self.private_fixture()
        removed = self.synthetic_commit_tree(self.base, [origin], "synthetic removal on target")
        side = self.synthetic_commit_tree(origin, [origin], "synthetic side inherits link")
        merged = self.synthetic_commit_tree(origin, [removed, side], "synthetic merge restores link")
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, coverage = gate.inspect_range(removed, merged)
            self.assertEqual(1, counts["private_gitlink_unapproved_introduction"])
            self.assertEqual(0, coverage["admitted_private_gitlink_versions"])
            self.assertEqual(2, coverage["introduced_commits_checked"])

    def test_merge_preserves_unchanged_first_parent_reference(self):
        origin, modules = self.private_fixture()
        target = self.synthetic_commit_tree(origin, [origin], "synthetic target inherits link")
        side = self.synthetic_commit_tree(self.base, [origin], "synthetic side removes link")
        merged = self.synthetic_commit_tree(origin, [target, side], "synthetic merge keeps target link")
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True) as verify:
            counts, coverage = gate.inspect_range(target, merged)
            self.assertFalse(counts)
            self.assertEqual(1, coverage["admitted_private_gitlink_versions"])
            self.assertEqual(2, verify.call_count)

    def test_merge_created_reference_absent_from_all_parents_is_denied(self):
        origin, modules = self.private_fixture()
        left = self.synthetic_commit_tree(self.base, [origin], "synthetic left removal")
        right = self.synthetic_commit_tree(self.base, [origin], "synthetic right removal")
        merged = self.synthetic_commit_tree(origin, [left, right], "synthetic merge invents restoration")
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, coverage = gate.inspect_range(left, merged)
            self.assertEqual(1, counts["private_gitlink_unapproved_introduction"])
            self.assertEqual(0, coverage["admitted_private_gitlink_versions"])

    def test_snapshot_checks_real_head_edge_not_empty_tree_provenance(self):
        origin, modules = self.private_fixture()
        inherited = self.synthetic_commit_tree(origin, [origin], "synthetic inheritance")
        removed = self.synthetic_commit_tree(self.base, [origin], "synthetic removal")
        restored = self.synthetic_commit_tree(origin, [removed], "synthetic restoration")
        empty = subprocess.check_output(
            ["git", "hash-object", "-t", "tree", "-w", "--stdin"],
            cwd=self.root, input=b"",
        ).strip().decode()
        with patch.object(private_policy, "APPROVED_ORIGINS", (origin,)), patch.object(private_policy, "APPROVED_MODULES", modules), patch.object(private_policy, "repository_is_private", return_value=True):
            counts, coverage = gate.inspect_range(empty, inherited)
            self.assertFalse(counts)
            self.assertEqual(0, coverage["intermediate_history_checked"])
            counts, coverage = gate.inspect_range(empty, restored)
            self.assertEqual(1, counts["private_gitlink_unapproved_introduction"])
            self.assertEqual(0, coverage["admitted_private_gitlink_versions"])


class RepositoryMetadataTest(unittest.TestCase):
    def response(self, obj, status=200, url=None):
        response = MagicMock()
        response.__enter__.return_value = response
        response.status = status
        response.geturl.return_value = url or "https://api.github.com/repos/" + private_policy.APPROVED_REPOSITORY
        response.read.return_value = json.dumps(obj).encode()
        return response

    def test_git_process_does_not_receive_metadata_credential(self):
        with patch.dict("os.environ", {private_policy.TOKEN_ENV: "synthetic-only"}), patch.object(gate.subprocess, "check_output", return_value=b"synthetic") as run:
            self.assertEqual(b"synthetic", gate.git("rev-parse", "HEAD"))
            self.assertNotIn(private_policy.TOKEN_ENV, run.call_args.kwargs["env"])

    def test_exact_private_identity_required(self):
        valid = dict(id=private_policy.APPROVED_REPOSITORY_ID, full_name=private_policy.APPROVED_REPOSITORY, private=True, visibility="private")
        cases = [
            (valid, True),
            (dict(valid, private=False, visibility="public"), False),
            (dict(valid, visibility="internal"), False),
            (dict(valid, id=1), False),
            (dict(valid, full_name="example/other"), False),
            (dict(valid, private="true"), False),
            ({}, False),
        ]
        for obj, expected in cases:
            with self.subTest(expected=expected), patch.dict("os.environ", {private_policy.TOKEN_ENV: "synthetic-only"}), patch.object(private_policy.urllib.request, "build_opener") as build:
                build.return_value.open.return_value = self.response(obj)
                self.assertIs(expected, private_policy.repository_is_private())
                request = build.return_value.open.call_args.args[0]
                self.assertEqual("GET", request.get_method())
                self.assertEqual("https://api.github.com/repos/" + private_policy.APPROVED_REPOSITORY, request.full_url)

    def test_missing_token_and_api_failure_are_not_private(self):
        with patch.dict("os.environ", {private_policy.TOKEN_ENV: ""}), patch.object(private_policy.urllib.request, "build_opener") as build:
            self.assertFalse(private_policy.repository_is_private())
            build.assert_not_called()
        with patch.dict("os.environ", {private_policy.TOKEN_ENV: "synthetic-only"}), patch.object(private_policy.urllib.request, "build_opener") as build:
            build.return_value.open.side_effect = OSError("synthetic API failure")
            self.assertFalse(private_policy.repository_is_private())

    def test_redirect_non200_oversize_malformed_are_denied(self):
        valid = dict(id=private_policy.APPROVED_REPOSITORY_ID, full_name=private_policy.APPROVED_REPOSITORY, private=True, visibility="private")
        responses = [self.response(valid, status=404), self.response(valid, url="https://example.invalid"), self.response(valid), self.response(valid)]
        responses[2].read.return_value = b"x" * 65537
        responses[3].read.return_value = b"invalid json"
        for response in responses:
            with patch.dict("os.environ", {private_policy.TOKEN_ENV: "synthetic-only"}), patch.object(private_policy.urllib.request, "build_opener") as build:
                build.return_value.open.return_value = response
                self.assertFalse(private_policy.repository_is_private())
        with self.assertRaises(private_policy.urllib.error.HTTPError):
            private_policy.NoRedirect().redirect_request(MagicMock(full_url="https://api.github.com/"), None, 302, "", {}, "https://example.invalid")


if __name__ == "__main__":
    unittest.main()
