from copy import deepcopy
import unittest
from c73_oracle import EXPECTED, compare


class C73OracleTest(unittest.TestCase):
    def test_exact_observation_and_order_independence(self):
        self.assertEqual(compare(deepcopy(EXPECTED)), ())
        self.assertEqual(compare(dict(reversed(list(EXPECTED.items())))), ())

    def test_missing_is_not_zero_and_bool_is_not_integer(self):
        observed = deepcopy(EXPECTED)
        observed['missing_month']['actual'] = 0
        observed['empty']['documents'] = False
        self.assertEqual(compare(observed), ('c73.empty.documents', 'c73.missing_month.actual'))

    def test_duplicate_and_wrong_correction_are_detected(self):
        observed = deepcopy(EXPECTED)
        observed['replay']['new_postings'] = 1
        observed['correction']['historical_A_minor'] = 275
        self.assertEqual(compare(observed), ('c73.replay.new_postings', 'c73.correction.historical_A_minor'))

    def test_shape_and_output_containment(self):
        observed = deepcopy(EXPECTED)
        observed['qualified']['unexpected_synthetic_field'] = 'synthetic input'
        del observed['isolation']
        self.assertEqual(compare(observed), ('c73.shape', 'c73.qualified.shape'))
        self.assertEqual(compare(None), ('c73',))


if __name__ == '__main__':
    unittest.main()
