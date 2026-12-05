# P3-C09 / P5-C07 — scoped monthly actual alert evidence v1 (candidate)

Issue #39, BR-14/BR-11, LMF-17, #6/#8. Internal P3 producer FinancialAlertEvidence::monthlyActual delegates FinancialAnalyticsService::actualMonth without duplicate calculation or legacy fallback. Explicit owner, unique account scope, civil YYYY-MM, currency and scale, allowlisted metric income_minor, net_expense_minor or savings_minor. No balance, category, forecast, threshold or net-worth authority.

- known: all canonical actual qualification gates pass. Exact signed minor-unit integer string (including "0"), never float.
- unknown: scope not qualified and no currently review-required historical attestation. value_minor null, explicit blockers.
- stale: unqualified with at least one historical attestation whose current validity is review_required; value_minor null. This does not impose an observation-age policy.
- error: a failed request/exception, not a successful evidence envelope. Invalid inputs and foreign scopes remain rejected; producer failures must not be interpreted by P5 as zero, false or resolution. Do not expose raw errors or private evidence to notifications.

Output contains explicit civil bounds, sorted required account IDs, denomination, historical attestation IDs/digests and current validity, blockers, observed_at from canonical actuals, and false posting/notification authority. Not an owner-wide completeness certificate, durable snapshot, or guarantee of future validity. Known zero differs from null; no fallback to previous known value, partial observed sums or forecasts. No threshold direction/equality defaults, notification delivery, outbox, deduplication, trigger/resolution policy or public API. P5 owns alert rule evaluation, explicit threshold/equality/period contract, owner/device authorization, minimal notification payload, stable dedup/resolution, failure handling and integration. P4 owns opportunity evidence. Independent P0.11/P0.06/P6 gates remain; no new business policy approval.

Synthetic FinancialActualsTest regression authored; execution and independent QA pending.
