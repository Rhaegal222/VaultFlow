# Decision Discipline — anti-FOMO foundation

VaultFlow protects users against avoidable financial decision errors without trying to time market tops.

`DecisionDisciplineGate` is a pure **pre-approval review** of investment/trading proposals. It emits blockers and warnings. It neither submits an order nor authorizes one. A high price or historical high **never blocks by itself**: trend-following and momentum systems may deliberately transact near highs.

## Signals
- Proposed amount greater than previously planned: unplanned trade warning; optional server-side cooling-off period.
- Social-media-driven urgency: warning (must be explicitly supplied from reliable contextual evidence, not inferred from price alone).
- Missing documented investment thesis or risk research: review blocked.
- Position concentration above configurable percentage: review blocked.
- Near recent high: warning, never an automatic rejection.

`proposed_on` and `asOf` are YYYY-MM-DD; elapsed cooling-off is calculated rather than accepting an untrusted client-provided approval flag. Real authorization later requires audited server-side state, order limits, market freshness and account reconciliation.

## Architecture
The service supplements (does not replace) Trading `RiskGate` and the universal Opportunity evaluator. It can be composed in a future `ActionProposal` validation workflow. No API routing or live execution was added.

## Privacy and tests
Only invented synthetic fixtures reside in VaultFlow; user financial records stay in VaultFlow-Personal.

Run: `cd vaultflow_backend && php artisan test --filter DecisionDisciplineGateTest`.

This release includes PHPUnit test source; full application tests require resolving Laravel 13 composer.lock/PHP runtime incompatibility. Behavioral checks are not an investment-return guarantee.
