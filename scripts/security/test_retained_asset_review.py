import collections
import io
import unittest

from PIL import Image, PngImagePlugin
from retained_asset_review import (
    acceptance_failures, non_png_trial, png_metadata_trial, residual_review,
)


class JpegMetadataTest(unittest.TestCase):
    def jpeg(self, progressive=False):
        image = Image.new("RGB", (16, 16))
        image.putdata([(x * 13 % 256, x * 7 % 256, x * 3 % 256) for x in range(256)])
        stream = io.BytesIO()
        image.save(stream, format="JPEG", progressive=progressive)
        return stream.getvalue()

    def test_metadata_after_final_scan(self):
        for progressive in (False, True):
            with self.subTest(progressive=progressive):
                original = self.jpeg(progressive)
                comment = b"synthetic test comment"
                segment = b"\xff\xfe" + (len(comment) + 2).to_bytes(2, "big") + comment
                decorated = original[:-2] + segment + original[-2:]
                counts = collections.Counter()
                clean = non_png_trial(decorated, counts)
                self.assertEqual(original, clean)
                self.assertEqual(1, counts["trial_jpeg_segments_removed"])
                self.assertGreaterEqual(counts["trial_jpeg_scans_checked"], 2 if progressive else 1)
                self.assertEqual(clean, non_png_trial(clean, collections.Counter()))

    def test_trailing_data_is_rejected(self):
        with self.assertRaises(ValueError):
            non_png_trial(self.jpeg() + b"synthetic trailing data", collections.Counter())

    def test_missing_eoi_is_rejected(self):
        with self.assertRaises(ValueError):
            non_png_trial(self.jpeg()[:-2], collections.Counter())


class AssetAcceptanceTest(unittest.TestCase):
    def valid_counts(self):
        return collections.Counter(assets_examined=64, image_decoded=54,
                                   font_decoded=10, images_trial_validated=54)

    def test_complete_scope_passes(self):
        self.assertEqual([], acceptance_failures(self.valid_counts()))

    def test_scope_and_decode_failures_block(self):
        for key in ("assets_examined", "image_decoded", "font_decoded", "images_trial_validated"):
            with self.subTest(key=key):
                counts = self.valid_counts()
                counts[key] -= 1
                self.assertTrue(acceptance_failures(counts))
        for key in ("decode_failures", "oversize_review"):
            with self.subTest(key=key):
                counts = self.valid_counts()
                counts[key] = 1
                self.assertTrue(acceptance_failures(counts))

    def test_unresolved_metadata_and_trials_block(self):
        for key in ("assets_unresolved", "font_metadata_review_required",
                    "trial_non_png_review", "trial_orientation_review",
                    "trial_multiframe_review", "trial_residual_review"):
            with self.subTest(key=key):
                counts = self.valid_counts()
                counts[key] = 1
                self.assertIn("residual_review", acceptance_failures(counts))

    def test_png_candidate_is_reviewed_after_transformation(self):
        image = Image.new("RGB", (4, 4), "blue")
        metadata = PngImagePlugin.PngInfo()
        metadata.add_text("Author", "Synthetic Author")
        stream = io.BytesIO()
        image.save(stream, format="PNG", pnginfo=metadata)
        with Image.open(io.BytesIO(stream.getvalue())) as original:
            self.assertTrue(residual_review(original))
        clean = png_metadata_trial(stream.getvalue(), collections.Counter())
        self.assertIsNotNone(clean)
        with Image.open(io.BytesIO(clean)) as candidate:
            self.assertFalse(residual_review(candidate))
            self.assertEqual(image.tobytes(), candidate.tobytes())


if __name__ == "__main__":
    unittest.main()
