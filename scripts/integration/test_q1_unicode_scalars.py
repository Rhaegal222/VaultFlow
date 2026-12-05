"""Synthetic Q1 Unicode regression; no workflow, Composer or network execution."""
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / 'docs/backend/coord23-q1-platform.review.yml'


def blocks():
    lines = DRAFT.read_text(encoding='utf-8').splitlines()
    helpers = []
    for i, line in enumerate(lines):
        if line == '          import json, math':
            end = next(j for j in range(i + 1, len(lines)) if lines[j].strip() == "raise SystemExit('Q1 invalid or oversized JSON') from None")
            helpers.append('\n'.join(x[10:] for x in lines[i:end + 1]) + '\n')
    assert len(helpers) == 6 and len(set(helpers)) == 1
    start = lines.index('          python3 -I - "$GITHUB_EVENT_PATH" <<\'PY\'') + 1
    end = lines.index('          PY', start)
    return helpers[0], '\n'.join(x[10:] for x in lines[start:end]) + '\n'


def run(code, payload, env=None):
    with tempfile.TemporaryDirectory() as d:
        path = Path(d) / 'synthetic.json'
        path.write_bytes(payload)
        return subprocess.run(['python3', '-I', '-c', code, str(path)],
                              capture_output=True, timeout=5, env=env)


class Q1UnicodeScalarsTest(unittest.TestCase):
    def test_decoded_keys_and_values(self):
        helper, _ = blocks()
        code = helper + '\nimport sys\nraw, value = strict_json(sys.argv[1], 65536)\nassert raw == open(sys.argv[1], "rb").read()\nprint(json.dumps(value, ensure_ascii=False))\n'
        cases = (
            ('ascii', b'{"a":"abc"}', {'a': 'abc'}),
            ('escaped_pair', br'{"a":"\ud83d\ude00"}', {'a': '\U0001f600'}),
            ('pair_key', br'{"\ud83d\ude00":1}', {'\U0001f600': 1}),
            ('raw_scalar', '{"a":"\U0001f600"}'.encode(), {'a': '\U0001f600'}),
            ('pair_nested', br'{"a":[{"\ud800\udc00":"\udbff\udfff"}]}', {'a': [{'\U00010000': '\U0010ffff'}]}),
            ('literal_escape', br'{"a":"\\ud800"}', {'a': r'\ud800'}),
            ('no_normalization', br'{"\u00e9":1,"e\u0301":2}', {'\u00e9': 1, 'e\u0301': 2}),
            ('high_value', br'{"a":"\ud800"}', None),
            ('low_value', br'{"a":"\udfff"}', None),
            ('high_key', br'{"\ud800":1}', None),
            ('low_key', br'{"\udc00":1}', None),
            ('nested_key', br'{"a":[{"\ud800":1}]}', None),
            ('nested_value', br'{"a":{"b":["\udc00"]}}', None),
            ('reversed', br'{"a":"\udc00\ud800"}', None),
            ('double_high', br'{"a":"\ud800\ud800"}', None),
            ('pair_plus_low', br'{"a":"\ud83d\ude00\udc00"}', None),
            ('separated', br'{"a":"\ud800x\udc00"}', None),
            ('raw_surrogate_bytes', b'{"a":"\xed\xa0\x80"}', None),
            ('duplicate_pair_key', br'{"\ud83d\ude00":1,' + '"\U0001f600":2}'.encode(), None),
        )
        for name, payload, expected in cases:
            with self.subTest(case=name):
                result = run(code, payload)
                if expected is None:
                    self.assertEqual((result.returncode, result.stdout, result.stderr),
                                     (1, b'', b'Q1 invalid or oversized JSON\n'))
                else:
                    self.assertEqual((result.returncode, result.stderr), (0, b''))
                    self.assertEqual(json.loads(result.stdout), expected)

    def test_event_including_ignored_fields(self):
        _, event = blocks()
        parent, head = 'a' * 40, 'b' * 40
        record = {'id': head, 'added': ['.github/workflows/coord23-q1-platform.yml'], 'modified': [], 'removed': []}
        baseline = {'ref': 'refs/heads/features/backend-p6-integration', 'created': False,
                    'deleted': False, 'forced': False, 'before': parent, 'after': head,
                    'commits': [record], 'head_commit': record}
        raw = json.dumps(baseline, separators=(',', ':')).encode()
        approved = event.replace('REVIEW_REQUIRED_APPROVED_PARENT', parent)
        self.assertEqual(event.count('REVIEW_REQUIRED_APPROVED_PARENT'), 1)
        env = {'PATH': os.environ['PATH'], 'GITHUB_EVENT_NAME': 'push',
               'GITHUB_RUN_ATTEMPT': '1', 'GITHUB_SHA': head}
        cases = (
            ('sentinel', event, raw, 1), ('valid', approved, raw, 0),
            ('valid_pair', approved, raw[:-1] + br',"extra":"\ud83d\ude00"}', 0),
            ('invalid_key', approved, raw[:-1] + br',"\ud800":0}', 1),
            ('invalid_nested_value', approved, raw[:-1] + br',"extra":[{"note":"\udc00"}]}', 1),
        )
        for name, code, payload, expected in cases:
            with self.subTest(case=name):
                result = run(code, payload, env)
                self.assertEqual((result.returncode, result.stdout), (expected, b''))
                if name.startswith('invalid'):
                    self.assertEqual(result.stderr, b'Q1 invalid or oversized JSON\n')


if __name__ == '__main__':
    unittest.main()
