import contextlib
import io
import json
import unittest

from pr_parent_diagnostic import diagnose, main


A, B, M, X, Y = (c * 40 for c in "abcde")


class ParentDiagnosticTest(unittest.TestCase):
    def test_ordered_identity_is_not_merge_authorization(self):
        result = diagnose(A, B, M, M, [A, B])
        self.assertEqual("coherent_metadata_only", result["category"])
        self.assertFalse(result["merge_authorized"])
        self.assertFalse(result["privacy_scan_executed"])

    def test_single_and_double_mismatch(self):
        for parents, expected in (([X, B], "base_mismatch"), ([A, Y], "head_mismatch"),
                                  ([X, Y], "both_parents_mismatch"), ([B, A], "parent_order_mismatch")):
            with self.subTest(expected=expected):
                self.assertEqual(expected, diagnose(A, B, M, M, parents)["category"])

    def test_wrong_merge_and_parent_shape(self):
        self.assertEqual("merge_identity_mismatch", diagnose(A, B, M, X, [A, B])["category"])
        for parents in ([], [A], [A, B, X], [A, A]):
            self.assertEqual("invalid_parent_shape", diagnose(A, B, M, M, parents)["category"])

    def test_invalid_sha_fails_without_echoing_input(self):
        for value in (None, "0" * 40, "bad", "A" * 40):
            with self.assertRaises(ValueError):
                diagnose(value, B, M, M, [A, B])
        out = io.StringIO()
        with contextlib.redirect_stdout(out):
            code = main(["--event-base", "invalid", "--event-head", B, "--event-merge", M,
                         "--observed-merge", M, "--parents", A, B])
        self.assertEqual(2, code)
        self.assertEqual("invalid_metadata", json.loads(out.getvalue())["category"])
        self.assertNotIn('"invalid"', out.getvalue())

    def test_cli_mismatch_returns_nonzero(self):
        out = io.StringIO()
        with contextlib.redirect_stdout(out):
            code = main(["--event-base", A, "--event-head", B, "--event-merge", M,
                         "--observed-merge", M, "--parents", X, B])
        self.assertEqual(2, code)
        self.assertEqual("base_mismatch", json.loads(out.getvalue())["category"])


if __name__ == "__main__":
    unittest.main()
