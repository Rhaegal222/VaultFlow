import contextlib
import io
import sys
import time
import unittest
from synthetic_process_probe import probe


@unittest.skipUnless(sys.platform == 'linux', 'Linux only')
class SyntheticProcessProbeTest(unittest.TestCase):
    def test_exact_protocol_and_invalid_mode(self):
        self.assertEqual(probe('ok'), 'synthetic_pass')
        for mode in ('bad', 'unknown', None, []):
            self.assertEqual(probe(mode), 'hold')

    def test_output_and_exception_are_not_returned(self):
        out, err = io.StringIO(), io.StringIO()
        with contextlib.redirect_stdout(out), contextlib.redirect_stderr(err):
            for mode in ('stderr', 'overflow', 'crash', 'malformed'):
                self.assertEqual(probe(mode), 'hold')
        self.assertEqual(out.getvalue() + err.getvalue(), '')

    def test_deadline_and_same_group_pipe_holder(self):
        for mode in ('busy', 'descendant'):
            start = time.monotonic()
            self.assertEqual(probe(mode), 'hold')
            self.assertLess(time.monotonic() - start, 5)

    def test_resource_limits_in_synthetic_worker(self):
        for mode in ('file_limit', 'memory_limit'):
            self.assertEqual(probe(mode), 'synthetic_pass')


if __name__ == '__main__':
    unittest.main()
