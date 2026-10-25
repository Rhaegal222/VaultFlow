# VaultFlow product direction — Opportunity Discovery & Execution

## Primary purpose
VaultFlow is a generic, reusable product to **identify, qualify, alert on, and facilitate authorized exploitation of current financial and economic opportunities**.

Savings goals and long-term planning are optional supporting context, never mandatory entry points, optimization targets or prerequisites for discovery.

## Lifecycle
DISCOVER -> EVALUATE -> QUALIFY -> ALERT -> EXPLOIT -> MEASURE.

A candidate must be sourced and time-stamped. Qualification verifies relevance, freshness, net benefit, eligibility, deployable capital, instrument permissions and independent risk constraints. A qualification result is **not** a trade instruction, guaranteed profit or personalized investment recommendation.

## Implemented increment
`OpportunityQualificationService` normalizes high-level candidate evaluations into `actionable_for_review` versus `blocked`. A candidate needs an HTTPS source, as-of and expiry dates, source validation, explicit execution capability and estimated net benefit. Policies filter risk level, deployable capital and allowed asset classes. Explicit authorization is *always* required before execution.

This does not query live providers, infer actual risk level, place orders, or produce investment suitability assessments. The existing `OpportunityMonitor` for mortgages, `BondOpportunityScreenService`, financial planning and trading engines remain available and unchanged.

## Future milestones
- Licensed market-data adapters and immutable point-in-time snapshots.
- Asset-specific net opportunity scoring (bond cashflows, dividends, lending, fees, trading signals).
- Alerts deduplication and expiration; notification preferences.
- Authenticated paper execution, ledger/reconciliation, controlled live authorization.
- Independent risk profile and regulatory eligibility checks.

## Privacy and validation
Only fabricated test fixtures are committed to VaultFlow. Real owner financial profiles belong exclusively in VaultFlow-Personal.
Tests: `php artisan test --filter OpportunityQualificationServiceTest`.
Deployment remains blocked by `composer.lock` incompatible with Laravel 13.
