# Financing–investment arbitrage strategy (MVP)

## Scope
Plugin-style `FinancialStrategy` contract and `StrategyRegistry` permit independent strategies without changing a shared evaluator. First implementation: `FinancingInvestmentArbitrageStrategy`.

Compare **the same project** paid in cash against the same project partly or wholly financed while preserving owned funds in an investment. Loan disbursement is restricted to project costs; never a free source of investable funds.

Inputs are normalized integer cents, month-indexed loan payments and *net* investment proceeds, discount rate in basis points and verification markers. Financial taxes, bond purchase price, annual stamp duties, coupons, balloon repayments, lender fees, bond settlement values and other costs must be explicitly included by the upstream cashflow builder. Nothing is assumed or fetched automatically.

## Evaluation
1. Both alternatives start from the same initial liquidity, acquire the same real asset.
2. Financed scenario spends the unfinanced project share plus investment purchase amount and loan up-front fees.
3. Evaluate every month's loan amortization cash outflow and actual investment receipts; do not count unredeemed investment positions as cash.
4. Calculate incremental net present value and month-by-month reserve compliance in **both** alternatives.
5. Emit review flags for reserve breaches, nonpositive NPV, unverified offer, unverified investment cash flows and unconfirmed financing eligibility.
6. A positive NPV is **not** a risk-free arbitrage: issuer default, reinvestment of coupons, timing mismatches, taxation, inflation, fees and funding eligibility still matter.

### Important limitation
Current input cashflows are monthly and assumed already net of all taxes and costs. For precise BTP/YTM comparisons, a future cashflow builder must handle dated coupons, dirty price and accrued interest, capital gains tax, coupon taxation, custody stamp duty, loan APR/XIRR and disbursement tranches. Current status `passes_model_checks` is **not** a recommendation or suitability determination.

### Test
`cd vaultflow_backend && php artisan test --filter FinancingInvestmentArbitrageStrategyTest`

### Migration blocker
Composer lockfile must still be regenerated against Laravel 13 and PHP >= 8.4.27 and tested before deploying this branch.
