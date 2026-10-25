# Multi-strategy implementation — foundation

Branch: `develop`. First executable building blocks, not a deployed trading system.

## Added
- `RiskGate`: deny-by-default budget/exposure guard that supports only BACKTEST/PAPER. LIVE rejected.
- `MovingAverageTrendStrategy`: deterministic long-only trend signals from completed close bars.
- `DailyBarBacktester`: next-bar-open fills, simple commissions, cash/position/equity accounting, immutable reported output.
- PHPUnit unit scenarios for permissions, reserve limits and absence of same-bar execution.

## Explicit limitations
- Input bar prices must be adjusted/validated externally; no corporate actions, funding, spreads, borrow fees or realistic partial fills.
- One instrument; no shorting, leverage, options, crypto perps or HFT execution.
- Simplified risk model and sizing. No independent suitability assessment or live order routing.
- These components do **not** replace the existing `FinancialPlanning` arbitrage, goals, assets or `StrategyPage`.
- No broker credentials or personal information are committed.

## Follow-up milestones
1. PHP 8.4.27 / Laravel 13 dependency lock consistency, PHPUnit, security audit and CI (deploy blocker).
2. Versioned `Instrument` registry and historical OHLCV provider adapters, timezone/calendars/adjustments.
3. Risk profile model separated into capacity, willingness, knowledge and objective horizon.
4. Portfolio-level risk and event-driven data/strategy/backtesting contracts.
5. Paper order ledger, broker connector capability discovery and replay audits.
6. UI integration and later dedicated low-latency execution research.

Run: `cd vaultflow_backend && php artisan test --filter TradingFoundationTest`

No tests were executed inside the GitHub connector.
