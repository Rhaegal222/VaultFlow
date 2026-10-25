# Wealth projection: recurring savings and cost avoidance

The `WealthProjectionService` models savings contributed at the **end** of every month, plus separately documented recurring expense reductions. Earnings are credited monthly at a **fixed nominal annual rate**; withholding is calculated each month, and an explicit annual fee is charged at each completed year.

All monetary inputs/outputs are integer EUR cents; rate inputs use basis points. A savings goal returns the first month in which the balance reaches the target. Minimum reserve is tested at opening and after every month.

Reference scenario, from zero: €1,200 saved/month, 2% nominal gross/year, no tax, no annual charges, 120 months yields approximately €159,263.60 and first reaches €100,000 in month 79. At 26% withholding charged monthly, the same model yields approximately €155,098.86 (before stamp tax). Adding €100 monthly verified cost reductions adds €12,000 in nominal deposits over ten years plus any interest.

Independent sources for method and taxation:
- Bank of Italy compound-interest guide: https://economiapertutti.bancaditalia.it/strumenti/calcolatori/interest-calculator/
- SEC compound interest calculator: https://www.investor.gov/financial-tools-calculators/calculators/compound-interest-calculator
- Bank of Italy savings/deposit accounts (26% taxation on deposit interest): https://economiapertutti.bancaditalia.it/aree-tematiche/conto-corrente/il-conto-di-deposito/

## Limitations
This is deterministic scenario mathematics, not a bank statement, actual market rate, or forecast guarantee. Rates, monthly savings, costs, tax rules and actual financial products can change. Stamp tax, time-varying rates, inflation, tax timing for specific accounts, and withdrawals require explicit future extensions; annual fee is an optional fixed proxy, not an automatic tax calculation. Avoid counting the same expense reduction twice when monthly savings already includes it.

## Verification
Standalone PHP CLI check: 7 assertions passed under a local PHP 8.4 interpreter; `php -l` clean. PHPUnit source added in `tests/Unit/WealthProjectionServiceTest.php` but **full Laravel suite not executed**. The local PHP interpreter was 8.4.24 and is **not** the patched PHP 8.4.27 production target. Do not use it for deployment.

Existing deployment blocker remains: `composer.lock` holds Laravel 12 despite `composer.json` requiring 13.
