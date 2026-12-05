import unittest
from origin_range_model import observe


SAFE = ('100644', 'blob', 'safe')
MARK = ('100644', 'blob', 'marker')


def run(trees, parents, order, head='merge'):
    return observe(trees, parents, order, 'base', head, frozenset({'marker'}))


class RangeModelTest(unittest.TestCase):
    def test_intermediate_add_remove_is_seen(self):
        result = run({'base': {}, 'step': {'x': MARK}, 'merge': {}},
                     {'base': (), 'step': ('base',), 'merge': ('step',)}, ('step', 'merge'))
        self.assertEqual(result['synthetic_flags'], 1)
        self.assertFalse(result['endpoint_snapshot_flag'])
        self.assertFalse(result['endpoint_delta_flag'])

    def test_same_blob_at_multiple_paths_deduplicates_content(self):
        result = run({'base': {}, 'step': {'x': MARK}, 'merge': {'x': MARK, 'y': MARK}},
                     {'base': (), 'step': ('base',), 'merge': ('step',)}, ('step', 'merge'))
        self.assertEqual(result['changed_entries'], 2)
        self.assertEqual(result['changed_blobs'], 1)
        self.assertEqual(result['synthetic_flags'], 1)
        self.assertTrue(result['endpoint_delta_flag'])

    def test_first_parent_diff_on_merge(self):
        result = run({'base': {}, 'a': {'x': SAFE}, 'b': {'y': MARK}, 'merge': {'x': SAFE, 'y': MARK}},
                     {'base': (), 'a': ('base',), 'b': ('base',), 'merge': ('a', 'b')}, ('b', 'a', 'merge'))
        self.assertEqual(result['introduced_commits'], 3)
        self.assertEqual(result['changed_entries'], 2)
        self.assertEqual(result['synthetic_flags'], 1)

    def test_unchanged_baseline_is_not_negative_snapshot(self):
        result = run({'base': {'x': MARK}, 'merge': {'x': MARK, 'y': SAFE}},
                     {'base': (), 'merge': ('base',)}, ('merge',))
        self.assertEqual(result['synthetic_flags'], 0)
        self.assertFalse(result['endpoint_delta_flag'])
        self.assertTrue(result['endpoint_snapshot_flag'])
        self.assertTrue(result['baseline_snapshot_flag'])

    def test_incomplete_or_wrong_order_refused(self):
        trees = {'base': {}, 'step': {'x': MARK}, 'merge': {}}
        parents = {'base': (), 'step': ('base',), 'merge': ('step',)}
        for order in (('merge',), ('merge', 'step'), ('step', 'step')):
            with self.assertRaisesRegex(ValueError, '^invalid fixture$'):
                run(trees, parents, order)
        with self.assertRaisesRegex(ValueError, '^invalid fixture$'):
            run(trees, {**parents, 'step': ('absent',)}, ('step', 'merge'))


if __name__ == '__main__':
    unittest.main()
