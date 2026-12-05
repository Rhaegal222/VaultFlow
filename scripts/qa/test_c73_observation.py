import unittest
from c73_observation import InvalidObservation, normalize
from c73_oracle import EXPECTED

COMMIT = 'a' * 40
ACCOUNTS = {'A': 'synthetic-a', 'B': 'synthetic-b'}


def fixture():
    def analytics(month, qualified, value):
        return dict(contract_version=1, basis='current_scoped_month', month=month,
                    currency='EUR', scale=2, qualified=qualified, scope_is_owner_wide=False,
                    posting_authority=False, required_asset_ids=list(ACCOUNTS.values()),
                    blockers=[] if qualified else ['synthetic_missing'], actual=value)
    return dict(commit=COMMIT, run='synthetic-run', accounts=ACCOUNTS.copy(),
                empty=dict(documents=0, postings=0, jobs=0, objects=0),
                staged=dict(postings=0, imported_payslips=0),
                may=analytics('2016-05', True, dict(income_minor='875', net_expense_minor='232',
                    savings_minor='643', savings_rate_percent={'numerator': '64300', 'denominator': '875'})),
                april=analytics('2016-04', False, None), balances={'A': '1150', 'B': '193'},
                transit=dict(during='83', after='0'),
                replay=dict(before=dict(documents=3, postings=6), after=dict(documents=3, postings=6)),
                correction=dict(historical_A='1150', current_A='275', snapshot_before='b'*64,
                    snapshot_after='b'*64, reversals_before=0, reversals_after=1),
                isolation=dict(foreign_visible=False, postings_before=7, postings_after=7))


def adapt(packet):
    return normalize(packet, expected_commit=COMMIT, expected_run='synthetic-run', expected_accounts=ACCOUNTS)


class ObservationTest(unittest.TestCase):
    def test_exact_observation(self):
        self.assertEqual(adapt(fixture()), EXPECTED)

    def test_scope_and_version_mismatch(self):
        for field, value in [('currency', 'USD'), ('scale', True), ('required_asset_ids', ['synthetic-a']*2),
                             ('posting_authority', True), ('contract_version', 2), ('blockers', ['synthetic'])]:
            with self.subTest(field=field):
                packet = fixture()
                packet['may'][field] = value
                with self.assertRaises(InvalidObservation):
                    adapt(packet)
        packet = fixture()
        packet['commit'] = 'b'*40
        with self.assertRaisesRegex(InvalidObservation, '^commit$'):
            adapt(packet)

    def test_missing_and_invalid_minor_units_are_not_zero(self):
        for value in (0, True, None, '00', '-0', '1.0', '9223372036854775808'):
            with self.subTest(value=value):
                packet = fixture()
                packet['may']['actual']['income_minor'] = value
                with self.assertRaises(InvalidObservation):
                    adapt(packet)
        packet = fixture()
        packet['april']['actual'] = 0
        with self.assertRaises(InvalidObservation):
            adapt(packet)
        del packet['april']['actual']
        with self.assertRaises(InvalidObservation):
            adapt(packet)

    def test_observed_changes_not_hardcoded(self):
        packet = fixture()
        packet['replay']['after']['postings'] += 1
        packet['correction']['snapshot_after'] = 'c'*64
        packet['balances']['A'] = '1149'
        packet['isolation']['foreign_visible'] = True
        result = adapt(packet)
        self.assertEqual(result['replay']['new_postings'], 1)
        self.assertFalse(result['correction']['historical_snapshot_unchanged'])
        self.assertEqual(result['qualified']['balances_minor']['A'], 1149)
        self.assertTrue(result['isolation']['foreign_visible'])

    def test_malformed_counts_and_fixed_error(self):
        packet = fixture()
        packet['empty']['objects'] = False
        with self.assertRaisesRegex(InvalidObservation, '^empty$'):
            adapt(packet)
        packet = fixture()
        packet['replay']['after']['documents'] = 0
        with self.assertRaisesRegex(InvalidObservation, '^replay$'):
            adapt(packet)
        packet = fixture()
        packet['synthetic_extra'] = 'synthetic'
        with self.assertRaisesRegex(InvalidObservation, '^packet$'):
            adapt(packet)


if __name__ == '__main__':
    unittest.main()
