# Statement reconciliation — initial implementation

The pure PHP service `StatementReconciliationService` normalizes and classifies *already-parsed* statement transactions. It does **not** accept raw PDFs, extract bank credentials, call banks or infer creditworthiness.

### Input contract
Transactions require a stable per-account transaction ID, an account ID, ISO booking date, signed integer cents, ISO currency, and optional explicit kind. The caller supplies an allowlist of the user's own account IDs; ownership must never be inferred from a counterparty name.

### Rules
- Match reciprocal transfers only when amounts/currency agree, accounts differ, booking dates are within three days, and both sides have exactly one candidate.
- Never silently match ambiguous transfers.
- Matched internal transfers are excluded from income/expense analysis.
- Explicit movements tagged as third-party loan, repayment, investment trade, or cash withdrawal are excluded from consumption/income aggregates and surfaced separately.
- Transactions from unknown accounts or with repeated IDs within the same account fail validation.
- Unclassified positive/negative entries are **provisional** income/expense classifications, not verified recurring income.

### Limitations
- No bank-specific CSV/PDF parser yet.
- Cross-account transfer matches require review before persistence; potential same-amount external transfers may otherwise be accidentally associated.
- Separate recognition of cash accounts and investment positions is required to avoid overstating wealth.
- No income/expense categorization, recurring pattern detection or posting-date reconciliation yet.

### Test
`cd vaultflow_backend && php artisan test --filter StatementReconciliationServiceTest`

Tests cover transfer exclusion, ambiguity, third-party loans, unknown accounts and duplicate IDs.

### Security/migration dependency
Laravel 13 migration is **not deployment-ready** until `composer.lock` is regenerated and tested with PHP 8.4.27+; see `SECURITY_MIGRATION_2026-10.md`.
