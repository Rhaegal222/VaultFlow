import collections
import io
import unittest

from PIL import Image
from retained_asset_review import non_png_trial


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


if __name__ == "__main__":
    unittest.main()
