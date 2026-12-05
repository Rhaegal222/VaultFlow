import unittest
from origin_classification import classify


class OriginClassificationTest(unittest.TestCase):
    def evidence(self, **overrides):
        data = dict(pins_verified=True, complete=True, same_finding=True,
                    baseline_clear=True, endpoint=False, introduced=True,
                    membership={"P3": False, "P4": False, "P0.06": True})
        data.update(overrides)
        return classify(**data)

    def test_endpoint_and_history_are_distinct(self):
        self.assertEqual(self.evidence(endpoint=True)["origin"], "endpoint")
        self.assertEqual(self.evidence()["origin"], "introduced-history")
        self.assertEqual(self.evidence()["source"], "P0.06")

    def test_incomplete_or_uncorrelated_evidence_is_unknown(self):
        for key in ("pins_verified", "complete", "same_finding",
                    "baseline_clear", "introduced"):
            with self.subTest(key=key):
                self.assertEqual(self.evidence(**{key: False})["origin"], "unknown")
        for value in (None, 0, "false"):
            self.assertEqual(self.evidence(endpoint=value)["origin"], "unknown")

    def test_source_attribution_requires_unique_complete_membership(self):
        for membership in (None, {"P3": True},
                           {"P3": True, "P4": True, "P0.06": False},
                           {"P3": False, "P4": False, "P0.06": False},
                           {"P3": 1, "P4": False, "P0.06": False}):
            with self.subTest(membership=membership):
                self.assertEqual(self.evidence(membership=membership)["source"], "unknown")

    def test_output_is_fixed_and_never_grants_clearance(self):
        for result in (self.evidence(), self.evidence(endpoint=True),
                       self.evidence(complete=False),
                       self.evidence(membership={"unexpected": "synthetic"})):
            self.assertEqual(set(result), {"origin", "source", "classification", "disposition"})
            self.assertIn(result["classification"], ("heuristic", "unknown"))
            self.assertEqual(result["disposition"], "hold")


if __name__ == "__main__":
    unittest.main()
