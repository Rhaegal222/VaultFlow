# Source review increment — Next.js
Pinned source b8450b7395399d600e5b696bb321bdf8ed6b7f59. Paths under vaultflow_next/src. Bodies inspected; backend parity is not certified.

| Rule | Source | Requirements and corrections | Destination candidate |
|---|---|---|---|
| BR-16 | features/income/application/useIncome.ts | Separate competence and payment month; configurable lag and employment validity; actual zero differs from unknown; extra salary schedule only in forecast; monthly receipt state not global. Annual total from 12 explicit periods. | Income service and salary reconciliation (LMF-04,09) |
| BR-17 | features/funds/application/useFunds.ts | Allocation uses explicitly owned source and destination; no implicit first account fallback; fund ledger and asset movement atomic; unique fund-period; deletion preserves accounting history. | Fund allocation service (BR-07) |
| BR-18 | features/funds/application/useGoals.ts | Suggested starting balance from canonical net worth, explicit scope and as-of date; owner-scoped scenario CRUD and horizon validation. | FinancialGoalService, GoalScenarioService, GoalProjectionService; verify existing parity |
| BR-19 | features/strategy/domain/strategyImport.ts | Versioned strategy import/export, validate supported version, bounded JSON, step types and amount sources, fresh IDs, order, no completed state imported; remap owned account/fund identifiers; no automatic execution. | Strategy registry/import service |
| BR-20 | features/sync/application/syncService.ts | Authenticated push/pull, durable idempotency, version preconditions, explicit conflicts and retry; truncated base64 is not integrity hash; use canonical SHA-256 if needed. | Sync application service |
| BR-21 | features/subscription/application/subscriptionService.ts | Server-side entitlement checks by owner, active state and expiry; revoke stale cache on logout/error; subscription/cancel via verified provider events; default deny premium. | Entitlement service |

Remaining coverage: full FinanceContext, bank parser internals and provenance selector, alert producers, report model, other hooks, Flutter contracts, React variants and historical privacy review. No client changes or personal data imported.
