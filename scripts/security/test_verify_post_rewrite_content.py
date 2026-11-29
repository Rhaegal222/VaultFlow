import contextlib
import io
import unittest

from verify_post_rewrite_content import HARD, REQUIRED, REVIEW, evaluate


class ContentGateTest(unittest.TestCase):
    def metrics(self):
        counts = dict.fromkeys(REQUIRED, 0)
        counts.update(objects_listed=10, content_objects_scanned=8, blobs_scanned=6)
        return counts

    def check(self, counts):
        with contextlib.redirect_stdout(io.StringIO()):
            return evaluate("\n".join(f"{key}={value}" for key, value in counts.items()))

    def test_clean(self):
        self.assertEqual(self.check(self.metrics()), 0)

    def test_blocking_categories(self):
        for key in HARD:
            with self.subTest(key=key):
                counts = self.metrics()
                counts[key] = 1
                self.assertEqual(self.check(counts), 1)

    def test_review_categories(self):
        for key in REVIEW:
            with self.subTest(key=key):
                counts = self.metrics()
                counts[key] = 1
                self.assertEqual(self.check(counts), 3)

    def test_missing_metric(self):
        counts = self.metrics()
        del counts["provider_token"]
        with self.assertRaises(ValueError):
            self.check(counts)

    def test_empty_scope(self):
        counts = self.metrics()
        counts["blobs_scanned"] = 0
        with self.assertRaises(ValueError):
            self.check(counts)

    def test_duplicate_metric(self):
        report = "\n".join(f"{k}={v}" for k, v in self.metrics().items())
        with self.assertRaises(ValueError):
            evaluate(report + "\nprivate_key=0")

    def test_inconsistent_scope(self):
        counts = self.metrics()
        counts["content_objects_scanned"] = 11
        with self.assertRaises(ValueError):
            self.check(counts)

    def test_inconsistent_candidate_count(self):
        counts = self.metrics()
        counts["email_candidate"] = 11
        with self.assertRaises(ValueError):
            self.check(counts)


if __name__ == "__main__":
    unittest.main()
