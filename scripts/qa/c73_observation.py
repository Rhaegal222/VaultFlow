"""Test-only C73 packet normalization; never collects data or grants acceptance."""
import re


class InvalidObservation(ValueError):
    pass


def require(condition, label):
    if not condition:
        raise InvalidObservation(label)


def fields(value, names, label):
    require(type(value) is dict and value.keys() == set(names.split()), label)
    return value


def integer(value, label):
    require(type(value) is str and re.fullmatch(r'0|-?[1-9][0-9]{0,18}', value) is not None, label)
    number = int(value)
    require(-(2**63) <= number <= 2**63 - 1, label)
    return number


def count(value, label):
    require(type(value) is int and 0 <= value <= 2**63 - 1, label)
    return value


def delta(before, after, label):
    return count(count(after, label) - count(before, label), label)


def actual(response, month, ids, qualified):
    label = 'analytics.' + month
    require(type(response) is dict, label)
    for key, expected in [('contract_version', 1), ('basis', 'current_scoped_month'),
                          ('month', month), ('currency', 'EUR'), ('scale', 2),
                          ('qualified', qualified), ('scope_is_owner_wide', False),
                          ('posting_authority', False)]:
        value = response.get(key)
        require(type(value) is type(expected) and value == expected, label)
    scope = response.get('required_asset_ids')
    require(type(scope) is list and all(type(v) is str for v in scope)
            and len(scope) == 2 and set(scope) == set(ids), label)
    blockers = response.get('blockers')
    require(type(blockers) is list and all(type(v) is str and v for v in blockers)
            and bool(blockers) is not qualified, label)
    require('actual' in response, label)
    value = response['actual']
    if not qualified:
        require(value is None, label)
        return {'actual': None}
    fields(value, 'income_minor net_expense_minor savings_minor savings_rate_percent', label)
    return {key: integer(value[key], label) for key in
            ('income_minor', 'net_expense_minor', 'savings_minor')}


def normalize(packet, *, expected_commit, expected_run, expected_accounts):
    """Trusted synthetic collector supplies exact scope, raw counts and read results.

    This checks packet consistency, not provenance or database isolation itself.
    No defaults, no application access, no acceptance status is emitted.
    """
    fields(packet, 'commit run accounts empty staged may april balances transit replay correction isolation', 'packet')
    require(type(expected_commit) is str and re.fullmatch(r'[0-9a-f]{40}', expected_commit) is not None
            and packet['commit'] == expected_commit, 'commit')
    require(type(expected_run) is str and bool(expected_run) and packet['run'] == expected_run, 'run')
    ids = fields(expected_accounts, 'A B', 'accounts')
    require(all(type(v) is str and bool(v) for v in ids.values()) and ids['A'] != ids['B']
            and packet['accounts'] == ids, 'accounts')
    empty = fields(packet['empty'], 'documents postings jobs objects', 'empty')
    staged = fields(packet['staged'], 'postings imported_payslips', 'staged')
    qualified = actual(packet['may'], '2016-05', ids.values(), True)
    missing = actual(packet['april'], '2016-04', ids.values(), False)
    balances = fields(packet['balances'], 'A B', 'balances')
    transit = fields(packet['transit'], 'during after', 'transit')
    qualified.update(balances_minor={k: integer(v, 'balances') for k, v in balances.items()},
                     transfer_in_transit_minor=integer(transit['during'], 'transit'),
                     transfer_settled_minor=integer(transit['after'], 'transit'))
    replay = fields(packet['replay'], 'before after', 'replay')
    before = fields(replay['before'], 'documents postings', 'replay')
    after = fields(replay['after'], 'documents postings', 'replay')
    correction = fields(packet['correction'], 'historical_A current_A snapshot_before snapshot_after reversals_before reversals_after', 'correction')
    for key in ('snapshot_before', 'snapshot_after'):
        value = correction[key]
        require(type(value) is str and re.fullmatch(r'[0-9a-f]{64}', value) is not None, 'snapshot')
    isolation = fields(packet['isolation'], 'foreign_visible postings_before postings_after', 'isolation')
    require(type(isolation['foreign_visible']) is bool, 'isolation')
    return {
        'empty': {k: count(v, 'empty') for k, v in empty.items()},
        'staged': {k: count(v, 'staged') for k, v in staged.items()},
        'qualified': qualified,
        'missing_month': missing,
        'replay': {'new_documents': delta(before['documents'], after['documents'], 'replay'),
                   'new_postings': delta(before['postings'], after['postings'], 'replay')},
        'correction': {'historical_A_minor': integer(correction['historical_A'], 'correction'),
                       'current_A_minor': integer(correction['current_A'], 'correction'),
                       'historical_snapshot_unchanged': correction['snapshot_before'] == correction['snapshot_after'],
                       'new_reversals': delta(correction['reversals_before'], correction['reversals_after'], 'correction')},
        'isolation': {'foreign_visible': isolation['foreign_visible'],
                      'invalid_postings': delta(isolation['postings_before'], isolation['postings_after'], 'isolation')},
    }
