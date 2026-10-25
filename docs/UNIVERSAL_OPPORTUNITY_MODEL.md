# VaultFlow — Universal Opportunity Evaluation

## Product invariant
VaultFlow evaluates **any economically meaningful opportunity**, regardless of industry, asset class or source. The product must not be hardcoded to investments, bonds, objectives, financial products or any predefined fixed list of domains.

An opportunity is a proposal for a measurable change against a defined baseline. Evaluating it requires evidence, net incremental benefit, costs, requirements, timing, reversibility, risks and uncertainty.

## General lifecycle
DISCOVER -> NORMALIZE -> VERIFY -> EVALUATE -> COMPARE -> QUALIFY -> ALERT -> PREPARE -> APPROVE -> EXECUTE -> RECONCILE -> LEARN.

## Extensible plugin contract
Domain adapters provide:
- source provenance, observation time, availability window, and confidence/verification status
- candidate description and baseline counterfactual
- typed benefit and cost streams, including nonmonetary tradeoffs
- capital/time/eligibility prerequisites, liquidity and reversibility constraints
- domain-specific risk dimensions, legally required disclosures, and permissions
- supported action preparation and execution capabilities

Core services provide identity, deduplication, ranking/filtering, lifecycle, audit, expiry checks, authorization, reconciliation and alerts. Domain-specific estimators compute opportunity outcomes. **No universal scalar score** without explicit user-weighting and uncertainty disclosure. Avoid ranking unlike impacts as if they were interchangeable.

## Safety
An opportunity may be informational, preparable, or executable. Missing evidence or changed terms makes it non-executable. External commitment of funds or contracts requires specific authorization and suitability/eligibility gates as relevant. Automated actions are never inferred from an opportunity's existence.

## Data separation
Generic product code, docs and entirely synthetic test cases only in VaultFlow. Private balances, records, profiles, analyses and documents only in VaultFlow-Personal. Do not embed the owner's reported numbers in examples.

## Existing modules to reuse
- FinancialPlanning: scenario projection, debt and bonds
- MarketData: monitored offers, candidate qualification
- Trading: risk checks, technical signals and historical simulation

## Next implementation slices
1. Versioned OpportunityDefinition and domain-plugin interface.
2. Normalized OutcomeEstimate with scenario ranges and comparable dimensions.
3. Evidence snapshots and expiry-driven alerting.
4. ActionProposal and approval gate, then reconciliation.
5. Market/contract provider integrations and source-supported assessments.

This file is an architectural contract, not proof that these capabilities are already implemented.
