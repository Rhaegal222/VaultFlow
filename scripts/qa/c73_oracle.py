"""Synthetic C73 observation oracle; never reads application data or invokes APIs."""

EXPECTED = {
    'empty': {'documents': 0, 'postings': 0, 'jobs': 0, 'objects': 0},
    'staged': {'postings': 0, 'imported_payslips': 0},
    'qualified': {
        'income_minor': 875, 'net_expense_minor': 232, 'savings_minor': 643,
        'balances_minor': {'A': 1150, 'B': 193},
        'transfer_in_transit_minor': 83, 'transfer_settled_minor': 0,
    },
    'missing_month': {'actual': None},
    'replay': {'new_documents': 0, 'new_postings': 0},
    'correction': {'historical_A_minor': 1150, 'current_A_minor': 275,
                   'historical_snapshot_unchanged': True, 'new_reversals': 1},
    'isolation': {'foreign_visible': False, 'invalid_postings': 0},
}


def compare(observed):
    """Strictly compare a normalized observation; return only fixed field labels."""
    mismatches = []

    def visit(expected, actual, label):
        if type(actual) is not type(expected):
            mismatches.append(label)
        elif isinstance(expected, dict):
            if actual.keys() != expected.keys():
                mismatches.append(label + '.shape')
            for key, value in expected.items():
                if key in actual:
                    visit(value, actual[key], label + '.' + key)
        elif actual != expected:
            mismatches.append(label)

    visit(EXPECTED, observed, 'c73')
    return tuple(mismatches)
