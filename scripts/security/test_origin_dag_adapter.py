import contextlib
import io
import unittest
from origin_dag_adapter import evaluate, unknown


def fixture(*marked):
    graph = {'root': (), 'base': ('root',), 'shared': ('root',),
             'a': ('shared',), 'b': ('shared',), 'c': ('root',),
             'merge': ('base', 'a', 'b', 'c')}
    scans = {n: ('synthetic-match',) if n in marked else () for n in graph}
    return dict(graph=graph, scans=scans, candidate='merge', base='base',
                sources={'P3': 'a', 'P4': 'b', 'P0.06': 'c'},
                expected_parents=('base', 'a', 'b', 'c'),
                scanner_matches=True, original_finding='synthetic-match')


class OriginDagTest(unittest.TestCase):
    def test_endpoint_and_unique_history(self):
        self.assertEqual(evaluate(**fixture('a'))['source'], 'P3')
        self.assertEqual(evaluate(**fixture('a'))['origin'], 'introduced-history')
        self.assertEqual(evaluate(**fixture('a', 'merge'))['origin'], 'endpoint')

    def test_shared_and_merge_only_are_ambiguous(self):
        for marked in [('shared',), ('merge',), ('a', 'b')]:
            self.assertEqual(evaluate(**fixture(*marked))['source'], 'unknown')

    def test_missing_objects_cycles_and_pins(self):
        packet = fixture('a')
        del packet['graph']['shared']
        del packet['scans']['shared']
        self.assertEqual(evaluate(**packet), unknown())
        packet = fixture('a')
        packet['graph']['root'] = ('a',)
        self.assertEqual(evaluate(**packet), unknown())
        packet = fixture('a')
        packet['expected_parents'] = ('base', 'b', 'a', 'c')
        self.assertEqual(evaluate(**packet), unknown())
        packet = fixture('a')
        packet['scanner_matches'] = False
        self.assertEqual(evaluate(**packet), unknown())

    def test_duplicate_uncorrelated_or_baseline_findings(self):
        for marks in [('synthetic-match', 'synthetic-match'), ('different',), None]:
            packet = fixture('a')
            packet['scans']['a'] = marks
            self.assertEqual(evaluate(**packet), unknown())
        self.assertEqual(evaluate(**fixture('base', 'a')), unknown())
        self.assertEqual(evaluate(**fixture()), unknown())

    def test_no_arbitrary_output(self):
        output, errors = io.StringIO(), io.StringIO()
        with contextlib.redirect_stdout(output), contextlib.redirect_stderr(errors):
            result = evaluate(**fixture('c'))
            bad = fixture('a')
            bad['scans']['a'] = ('arbitrary-synthetic-label',)
            rejected = evaluate(**bad)
        self.assertEqual(output.getvalue() + errors.getvalue(), '')
        self.assertEqual(result, dict(origin='introduced-history', source='P0.06',
                                     classification='heuristic', disposition='hold'))
        self.assertEqual(rejected, unknown())


if __name__ == '__main__':
    unittest.main()
