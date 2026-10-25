# Arbitrage capabilities — P0/P1 implementation checkpoint

## Implemented as committed source
- P0 `DiscountedCashFlow`: dated ACT/365 NPV and single-bracket XIRR estimation.
- P0 `CostAndTaxEngine`: explicit withholding, positive capital gain tax estimate and annual custody cost.
- P0 `StressTestEngine`: deterministic shocks against the liquidity floor.
- P1 `BondCashFlowBuilder`: purchase, provider-supplied coupon dates, estimated withholding and redemption.
- P1 `MortgageOfferNormalizer`: checked fields, fixed source URL, effective observation date, scope and indication status.
- P1 `OpportunityMonitor`: provider freshness, binding-offer and eligibility screening.
- P1 `ArbitrageAnalysisPanel`: read-only React UI accepting normalized engine output.
- Unit test source for quantitative and offer modules.

## Not completed / important caveats
- **These are core building blocks, not complete deployed features.** Dashboard is not wired into navigation nor into a live endpoint.
- No live mortgage, bond or insurance APIs are connected, and no bank scraping was added. An adapter to a commercial provider requires an explicit contract, access credentials, license review and test fixtures.
- Bond taxation is **indicative only**: capital-gain taxable basis, disaggio, clean vs dirty price and accrued interest need instrument-specific confirmation. Nominal is supplied but not independently used to derive repayment; input redemption value is authoritative.
- `CostAndTaxEngine` does not automatically insert annual custody costs into dated bond flows; caller must schedule them.
- XIRR uses a single bracket and cannot guarantee uniqueness for cash flows with multiple sign changes; report null/ambiguity through a future multi-root diagnostic before customer-facing yield display.
- Stress tests use predefined shocks, not default probabilities or Monte Carlo.
- APR/TAEG is not recalculated from a signed mortgage quote; mortgage offer normalizer stores provider-supplied rates. Loan proceeds, payment frequency, disbursement staging, insurance premiums and fees must be independently checked.
- Existing initial `FinancingInvestmentArbitrageStrategy` accepts monthly pre-netted flows; for higher fidelity it must be connected to the dated builders and aligned to an explicit tax profile.
- The rule **never spend loan proceeds on investments if loan funds are restricted to the financed project** remains mandatory.
- No personal data in this repository.

## Running tests
From `vaultflow_backend`:
```bash
php artisan test --filter FinancialArbitrageEnginesTest
php artisan test --filter FinancingInvestmentArbitrageStrategyTest
```

This work was committed through the GitHub connector without a build/test execution environment matching PHP >=8.4.27/Laravel 13. **Do not deploy**: `composer.lock` still holds Laravel 12.44.0, inconsistent with the Laravel 13 requirement. Complete Composer upgrade, security audit, CI and integration tests first.

## Subsequent integration work
1. Secure licensed provider adapter and quotations with a real market data feed.
2. Date-accurate mortgage cash-flow builder including stages and all fees, plus independently computed APR.
3. BTP-specific taxation and coupon conventions; Bollo on dated holdings.
4. Strategy service orchestration and authenticated endpoint, rate-limited and privacy-reviewed.
5. Wire the dashboard into Strategy with explicit user consent, refresh status, source citations, and clear warnings.
