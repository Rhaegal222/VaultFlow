"""Synthetic Q1 decoder/event tests. Never invoke a workflow or Composer."""
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / 'docs/backend/coord23-q1-platform.review.yml'
START = '          import json, math'
END = "          raise SystemExit('Q1 invalid or oversized JSON') from None"


def blocks():
    lines = DRAFT.read_text(encoding='utf-8').splitlines()
    helpers = []
    for i, line in enumerate(lines):
        if line == START:
            end = next(j for j in range(i + 1, len(lines)) if lines[j].strip() == END.strip())
            helpers.append('\n'.join(x[10:] for x in lines[i:end + 1]) + '\n')
    assert len(helpers) == 6 and len(set(helpers)) == 1
    start = lines.index('          python3 -I - "$GITHUB_EVENT_PATH" <<\'PY\'') + 1
    end = lines.index('          PY', start)
    event = '\n'.join(x[10:] for x in lines[start:end]) + '\n'
    return helpers[0], event


class Q1StrictJsonTest(unittest.TestCase):
    def run_code(self, code, payload, *args, env=None):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / 'synthetic.json'
            path.write_bytes(payload)
            return subprocess.run(['python3', '-I', '-c', code, str(path), *args],
                                  capture_output=True, timeout=5, env=env)

    def test_strict_decoder(self):
        helper, _ = blocks()
        code = helper + '\nimport sys\nstrict_json(sys.argv[1], int(sys.argv[2]))\n'
        size = 65536
        padded = b'{}' + b' ' * (size - 2)
        depth32 = b'{"a":' + b'[' * 31 + b'0' + b']' * 31 + b'}'
        depth33 = b'{"a":' + b'[' * 32 + b'0' + b']' * 32 + b'}'
        cases = (
            ('valid', b'{"a":[1,2.5,true,null],"nested":{"b":0}}', size, 0),
            ('exact_bytes', padded, size, 0), ('oversize', padded+b' ', size, 1),
            ('empty', b'', size, 1), ('array_root', b'[]', size, 1),
            ('scalar_root', b'null', size, 1), ('conflict', b'{"a":1,"a":2}', size, 1),
            ('identical', b'{"a":1,"a":1}', size, 1),
            ('escaped_duplicate', br'{"a":1,"\u0061":2}', size, 1),
            ('nested_duplicate', b'{"a":{"b":1,"b":2}}', size, 1),
            ('array_nested_duplicate', b'{"a":[{"b":1,"b":1}]}', size, 1),
            ('invalid_utf8', b'{"a":"\xff"}', size, 1), ('truncated', b'{"a":', size, 1),
            ('trailing', b'{}{}', size, 1), ('nan', b'{"a":NaN}', size, 1),
            ('infinity', b'{"a":Infinity}', size, 1), ('negative_infinity', b'{"a":-Infinity}', size, 1),
            ('overflow_float', b'{"a":1e999}', size, 1),
            ('depth32', depth32, size, 0), ('depth33', depth33, size, 1),
            ('nodes_exact', b'{"a":['+b'0,'*99997+b'0]}', 2097152, 0),
            ('nodes_excess', b'{"a":['+b'0,'*99998+b'0]}', 2097152, 1),
        )
        for name, payload, limit, expected in cases:
            with self.subTest(case=name):
                run = self.run_code(code, payload, str(limit))
                self.assertEqual(run.returncode, expected, run.stderr)
                self.assertEqual(run.stdout, b'')
                self.assertEqual(run.stderr, b'' if expected == 0 else b'Q1 invalid or oversized JSON\n')

    def test_activation_event(self):
        _, event = blocks()
        parent, head = 'a'*40, 'b'*40
        path = '.github/workflows/coord23-q1-platform.yml'
        record = {'id': head, 'added': [path], 'modified': [], 'removed': []}
        baseline = {'ref': 'refs/heads/features/backend-p6-integration', 'created': False,
                    'deleted': False, 'forced': False, 'before': parent, 'after': head,
                    'commits': [record], 'head_commit': record}
        positive = json.dumps(baseline, separators=(',', ':')).encode()
        self.assertEqual(event.count('REVIEW_REQUIRED_APPROVED_PARENT'), 1)
        approved = event.replace('REVIEW_REQUIRED_APPROVED_PARENT', parent)
        env = {'PATH': os.environ['PATH'], 'GITHUB_EVENT_NAME': 'push',
               'GITHUB_RUN_ATTEMPT': '1', 'GITHUB_SHA': head}
        cases = (
            ('sentinel', event, positive, 1), ('positive', approved, positive, 0),
            ('forced_dup', approved, positive.replace(b'"forced":false', b'"forced":true,"forced":false'), 1),
            ('before_dup', approved, positive.replace(b'"before":', b'"before":"'+b'c'*40+b'","before":'), 1),
            ('nested_added', approved, positive.replace(b'"added":', b'"added":[],"added":', 1), 1),
            ('nested_removed', approved, positive.replace(b'"removed":[]', b'"removed":["other"],"removed":[]', 1), 1),
            ('same_key', approved, positive.replace(b'"forced":false', b'"forced":false,"forced":false'), 1),
            ('wrong_type', approved, positive.replace(b'"forced":false', b'"forced":0'), 1),
            ('wrong_parent', approved, positive.replace(parent.encode(), b'c'*40), 1),
            ('wrong_path', approved, positive.replace(path.encode(), b'other'), 1),
            ('wrong_head_path', approved, positive.rsplit(path.encode(), 1)[0]+b'other'+positive.rsplit(path.encode(),1)[1], 1),
            ('two_commits', approved, json.dumps(dict(baseline, commits=[record, record])).encode(), 1),
            ('invalid_commits', approved, json.dumps(dict(baseline, commits=record)).encode(), 1),
            ('exact_bytes', approved, positive+b' '*(1048576-len(positive)), 0),
            ('over_bytes', approved, positive+b' '*(1048577-len(positive)), 1),
            ('unrelated_nested_duplicate', approved, positive[:-1]+b',"extra":{"x":1,"x":1}}', 1),
        )
        for name, code, payload, expected in cases:
            with self.subTest(case=name):
                run = self.run_code(code, payload, env=env)
                self.assertEqual(run.returncode, expected, run.stderr)
                self.assertEqual(run.stdout, b'')


if __name__ == '__main__':
    unittest.main()
