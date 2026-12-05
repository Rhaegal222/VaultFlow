"""Synthetic Q1 metadata stage tests; never execute the workflow or Composer."""
import copy
import hashlib
import json
from pathlib import Path
import re
import subprocess
import tempfile
import unittest

DRAFT = Path(__file__).resolve().parents[2] / 'docs/backend/coord23-q1-platform.review.yml'


def scripts():
    text = DRAFT.read_text(encoding='utf-8')
    matches = re.findall(r'^        run: \|\n((?:^          .*\n)+)', text, re.M)
    return ['\n'.join(line[10:] for line in script.splitlines()) + '\n' for script in matches]


def stages():
    result = []
    for script in scripts():
        result.extend(re.findall(r"<<'PY'\n(.*?)^PY$", script, re.M | re.S))
    assert len(result) == 6
    return result


def write(path, value):
    text = json.dumps(value, indent=4) + '\n'
    for marker, number in [('DECIMAL', '0.123456789012345678901234567890'),
                           ('TINY', '1e-400'), ('SCALE', '1.00'), ('SIGNED', '-0.0')]:
        text = text.replace('"' + marker + '"', number)
    path.write_text(text, encoding='utf-8')


def fixture(directory):
    base, candidate = directory / 'base', directory / 'candidate'
    base.mkdir()
    candidate.mkdir()
    root = {'name': 'synthetic/root', 'require': {'php': '>=8.4.27 <8.5', 'synthetic/example': '*'},
            'extra': {'integer': 1, 'boolean': True, 'decimal': 'DECIMAL', 'tiny': 'TINY',
                      'scale': 'SCALE', 'signed': 'SIGNED', 'array': [1, False, None], 'nested': {'key': 'value'}}}
    def package(i):
        ref = f'{i + 1:040x}'
        return {'name': f'synthetic/package{i}', 'source': {'type': 'git', 'url': 'https://github.com/synthetic/example.git', 'reference': ref},
                'dist': {'type': 'zip', 'url': 'https://api.github.com/repos/synthetic/example/zipball/' + ref, 'reference': ref},
                'extra': {'number': 1, 'decimal': 'DECIMAL'}}
    lock = {'content-hash': 'a' * 32, 'packages': [package(i) for i in range(105)],
            'packages-dev': [package(i) for i in range(105, 141)], 'platform': {'php': '>=8.4.27 <8.5'}, 'extra': {'boolean': False}}
    write(base / 'composer.json', root)
    write(base / 'composer.lock', lock)
    new_root, new_lock = copy.deepcopy(root), copy.deepcopy(lock)
    new_root['require'].update({'ext-bcmath': '*', 'php-64bit': '*'})
    new_lock['platform'].update({'ext-bcmath': '*', 'php-64bit': '*'})
    new_lock['content-hash'] = 'b' * 32
    write(candidate / 'composer.json', new_root)
    write(candidate / 'composer.lock', new_lock)
    return base, candidate, new_root, new_lock


def run(code, cwd, *args):
    return subprocess.run(['python3', '-I', '-c', code, *map(str, args)], cwd=cwd,
                          capture_output=True, timeout=5)


class Q1MetadataEquivalenceTest(unittest.TestCase):
    def test_all_shell_and_python_syntax(self):
        self.assertEqual(len(scripts()), 2)
        for script in scripts():
            subprocess.run(['bash', '-n'], input=script, text=True, check=True, capture_output=True)
        for index, code in enumerate(stages()):
            compile(code, f'<stage {index + 1}>', 'exec')

    def test_full_metadata_stages(self):
        _, origins, edit, compare, diff, summary = stages()
        with tempfile.TemporaryDirectory() as d:
            base, candidate, _, _ = fixture(Path(d))
            result = run(origins, candidate, base / 'composer.lock')
            self.assertEqual(result.returncode, 0, result.stderr)
            (candidate / 'composer.json').write_bytes((base / 'composer.json').read_bytes())
            for code in (edit, compare, diff, summary):
                result = run(code, candidate)
                self.assertEqual(result.returncode, 0, result.stderr)
            report = json.loads(result.stdout)
            self.assertEqual(report['root_sha256'], hashlib.sha256((candidate / 'composer.json').read_bytes()).hexdigest())
            self.assertEqual(report['lock_sha256'], hashlib.sha256((candidate / 'composer.lock').read_bytes()).hexdigest())
            self.assertFalse(report['runtime_acceptance'])
            self.assertFalse(report['release_authorized'])

    def test_exact_metadata_mutations(self):
        compare = stages()[3]
        # Text substitutions preserve all other bytes; the semantic stage is
        # exercised directly, so the textual-diff stage cannot mask a defect.
        cases = (
            ('baseline', None, None, None, 0),
            ('int_bool', 'composer.json', '"integer": 1', '"integer": true', 1),
            ('int_decimal', 'composer.json', '"integer": 1', '"integer": 1.0', 1),
            ('bool_int', 'composer.json', '"boolean": true', '"boolean": 1', 1),
            ('decimal_precision', 'composer.json', '0.123456789012345678901234567890', '0.123456789012345678901234567891', 1),
            ('tiny_zero', 'composer.json', '1e-400', '0.0', 1),
            ('tiny_distinct', 'composer.json', '1e-400', '2e-400', 1),
            ('decimal_scale', 'composer.json', '1.00', '1.0', 1),
            ('signed_decimal_zero', 'composer.json', '-0.0', '0.0', 1),
            ('array_type', 'composer.json', 'false,', '0,', 1),
            ('nested_value', 'composer.json', '"key": "value"', '"key": "other"', 1),
            ('extra_root', 'composer.json', '"extra": {', '"added": null,\n    "extra": {', 1),
            ('duplicate_root', 'composer.json', '"integer": 1', '"integer": 0, "integer": 1', 1),
            ('wrong_requirement', 'composer.json', '"ext-bcmath": "*"', '"ext-bcmath": "1"', 1),
            ('missing_requirement', 'composer.json', '"php-64bit": "*"', '"other": "*"', 1),
            ('package_number', 'composer.lock', '"number": 1', '"number": true', 1),
            ('package_precision', 'composer.lock', '0.123456789012345678901234567890', '0.123456789012345678901234567891', 1),
            ('lock_bool_int', 'composer.lock', '"boolean": false', '"boolean": 0', 1),
            ('wrong_platform', 'composer.lock', '"php-64bit": "*"', '"php-64bit": false', 1),
            ('unchanged_hash', 'composer.lock', 'b'*32, 'a'*32, 1),
            ('bad_hash', 'composer.lock', 'b'*32, 'z'*32, 1),
            ('wrong_package', 'composer.lock', '"name": "synthetic/package0"', '"name": "synthetic/other"', 1),
            ('package_reorder', None, None, None, 1),
            ('dev_package_reorder', None, None, None, 1),
            ('object_order', None, None, None, 0),
            ('huge_decimal_token', 'composer.json', '1.00', '1.' + '0'*1024, 1),
        )
        for name, file, old, new, expected in cases:
            with self.subTest(case=name), tempfile.TemporaryDirectory() as d:
                _, candidate, root, lock = fixture(Path(d))
                if file:
                    p = candidate / file
                    text = p.read_text()
                    self.assertIn(old, text)
                    p.write_text(text.replace(old, new, 1), encoding='utf-8')
                elif name in ('package_reorder', 'dev_package_reorder'):
                    items = lock['packages' if name == 'package_reorder' else 'packages-dev']
                    items[0], items[1] = items[1], items[0]
                    write(candidate / 'composer.lock', lock)
                elif name == 'object_order':
                    write(candidate / 'composer.json', dict(reversed(list(root.items()))))
                result = run(compare, candidate)
                self.assertEqual(result.returncode, expected, result.stderr)
                self.assertEqual(result.stdout, b'')


if __name__ == '__main__':
    unittest.main()
