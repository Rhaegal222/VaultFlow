# P3 — M1/M2 dashboard and income read projection handoff (HUB-60)

2026-12-05 | Roadmap v2.1, owner correction #40 7436551999 and COORD55 #6 7436539716. P7/P8 must start from the same admitted integrated baseline; no new frontend branch, merge or API admission. This is P3 producer guidance, not a released DTO. M1 local synthetic only after baseline admission; M2 requires independent acceptance, exact endpoint/auth and isolated PostgreSQL 17 qualification.

## Exact producer inventory

| View | Existing internal source (blob at P3 intake 77eb0ed3) | Mapping / limit |
|---|---|---|
| Income calendar | DeclaredIncomeCalendarPreview dc54cca52bd4e863833ce89e3292808c605d36cd; DeclaredIncomeSchedulePreview 0783481ea60dd3aadd3820f7898090326465cbe4 | Explicit source/revision/kind, competence/payment month, expected minor, due date; actual, overdue and verified expected null. |
| Dashboard monthly actuals | FinancialAnalyticsService 34a03db76354f9e6c5940ba0f3af7b15e050b3e0, actualMonth(User, assetIds, month, currency, scale) | Explicit owned account scope; qualified and actual object (income_minor, net_expense_minor, savings_minor, savings_rate_percent); per-account observed_accepted_subtotal, coverage, attestation validity and blockers separately. No owner-wide or net worth claim. |
| Dossier | FinancialDossierReadModel 250c349c39975d2e801a3b4dbc66b22dbb699dd2 | selected_month, savings_measurement, selected_month_observations; current scope, no immutable snapshot. No route or export admission. |
| Salary actual linkage | CurrentSalaryReconciliation 23ec30aafad11c6d2923f562e8598cff24603356 at prior shared inspection | Current allocations, coverage unknown; false overdue does not prove timely; no account completeness. P2 mapping/coverage and P3 ledger qualification required. |
| New declared view | DeclaredIncomeReadProjection b52af43501b142cb505bd0b35926e54ffdf5f6e1; tests bb2cd74e594d8d577e01cec1633b17f4424eb4f1 | Internal pure adapter to C10, not endpoint; selected month, 12 periods, annual, selected occurrence references. No actuals, verified coverage, comparison or ownership. |

## M1 mapping rules
- Money object: minorUnits is exact signed integer string, currency and scale explicit; null is not zero. Declared projection emits nonnegative planned values only, with status declared / partial / unknown / no_declared_occurrences. Known subtotal is null if no known amount, including empty scope; explicit zero stays "0". Partial subtotal never substitutes for total. Annual payment and competence series must not be added together.
- Occurrence rows retain declared source/revision/kind and dates, expected_minor string or null. Use envelope denomination. Due date is declaration only; overdue/reconciliation remain null. No confirmed income or payment-day statistic inferred.
- Actual income/net expense/savings/net worth/comparison null in declared projection; actual_coverage unknown, observed_at null. Do not invent a timestamp or put unknown on a zero-valued chart. Do not mix hypothetical plan with observed scope.
- For actual producer separately, actual must remain null unless qualified; preserve per-account partial observed subtotals and blockers, source scope, attestation and observed_at. Do not infer net worth, collapse currencies, or compare account-scoped observed data with an unmapped declaration. Do not sum partial data into a complete total.
- M1 demo adapter owns fabricated IDs and fixed clock, label every view simulated; loading/empty/error/held/stale are client/fixture states distinct from domain status. No actual requests. API route and auth remain unavailable/not admitted until P5/P8/P6/P011/P006 exact review. No writer.

## Finite acceptance
Synthetic cases: December competence paid January; explicit zero; unknown amount; empty declaration; mixed known/unknown; separate denomination; unqualified monthly actual vs qualified zero; stale attestation; held reconciliation; no implicit comparison. New PHPUnit class covers first six and producer validation for declared projection only; actual scope cases require existing P3/P2 integrated fixture and non-author review. P7/P8 can use these semantics in synthetic model only after common-base admission; do not copy source/fixtures without review. C13 cessation/weekly cash remain open (no document-absence inference). C10 persistence, source-to-obligation mapping, confirmed cash and G01 open. No policy change or release.
