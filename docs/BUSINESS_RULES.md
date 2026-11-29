# Next.js business rule registry — initial extraction

Source: feature/vaultflow-next @ b8450b7395399d600e5b696bb321bdf8ed6b7f59. Paths relative to vaultflow_next/src. Status: extracted, not verified against every Laravel service; no implementation claim. All acceptance tests use synthetic data.

| ID | Source | Rule and acceptance |
|---|---|---|
| BR-01 | services/finance/balanceEngine.ts | Deposit/withdraw/set/transfer deltas; propagate corrections to later open months; global balance from latest period; fixed precision; reject same-account transfer; conserve funds. |
| BR-02 | context/FinanceContext.tsx; services/financeService.ts | Carry prior December into January; initialize periods; finalized periods immutable; interest idempotent; version legacy migration. |
| BR-03 | shared/utils/index.ts | Normalize weekly 52/12, biweekly 26/12, monthly, quarterly /3, semiannual /6, annual /12, biennial /24; reject unknown frequencies. |
| BR-04 | features/transactions/application/importService.ts | Bank profiles, date/value date, decimal separators, signed or debit/credit amounts, categories, duplicates; use proper CSV parser; reject invalid dates and ambiguous amounts; idempotency scoped to account. |
| BR-05 | features/transactions/application/transferMatching.ts | Opposite directions, distinct owned accounts, default three-day window and one-cent tolerance; unique match; atomically reconcile both legs; exclude from cash flow without double posting. Existing TransactionTransferMatchingService to compare. |
| BR-06 | features/budget/domain/logic.ts | Monthly recurring variable categories and subscriptions; reconcile planned versus actual costs. |
| BR-07 | features/funds/domain/logic.ts | Sum allocations; next eligible month; enforce unique fund-period allocation under concurrency. |
| BR-08 | features/garage/domain/logic.ts | Annual/monthly vehicle tax, insurance, inspection, maintenance; generate fund items with frequency and essential flag; avoid duplicate cost accounting. |
| BR-09 | features/assets/domain/logic.ts | Simple monthly yield and yearly projection; crypto quantity times price, gain/loss, null percentage for zero basis, unknown price not zero. |
| BR-10 | features/debt/application/useDebt.ts | Initialize remaining debt, record payment and installment count, aggregate active commitments; validate amounts and amortization, idempotent payments. |
| BR-11 | features/analytics/application/useAnalytics.ts | Actual income/expense, category spending, savings rate, net worth, historical snapshots; exclude internal transfers and virtual fund double count; preserve undefined ratios. |
| BR-12 | features/analytics/application/useProjections.ts; features/funds/domain/goalProjection.ts | Historical trends, scenario month-zero signed costs, monthly cash flow, first target crossing, fund completion and debt payoff. Compare GoalProjectionService; avoid claiming statistical confidence without validated assumptions. |
| BR-13 | features/strategy/domain/logic.ts | Standard income, funds, lifestyle, surplus, custom amounts; ordered tasks; monthly and annual progress keyed by actual strategy steps and period. |
| BR-14 | features/strategy/domain/alertLogic.ts | Strict above/below thresholds, monthly allocation status, target reached, severity ordering; explicit evaluation year/month. |
| BR-15 | features/tax/application/useTax.ts | Progressive brackets, effective rate, tax deadlines, payment and deductible records; replace blanket credit assumptions with dated jurisdiction rules. |

Remaining extraction: complete FinanceContext, feature hooks, strategy import, sync/conflicts, subscription, authentication, smart capture, payslip, insights, currencies, reference data, validation and presentation-embedded business rules. Compare all with current backend before assigning implementation status.
