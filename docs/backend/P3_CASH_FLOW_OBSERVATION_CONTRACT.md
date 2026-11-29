# P3 canonical cash-flow observation contract — v1 (candidate)

Related #6, #8, #9; DOC-06 / LMF-07, BR-05/11, CON-09/11/21, G-01/G-02. Producer P3; consumers P5/web/mobile only after review. Internal PHP service, no public API or consumer cutover.

`CashFlowClassificationService::forAccount(User, assetId, DateRange)` returns one owner-authorized account and inclusive booking-date range. Current evidence only; not an as-known historical replay. Each denomination is separate; integer minor amounts are decimal strings, so aggregate values do not overflow PHP or lose JS precision. Credits/debits are nonnegative magnitudes, net signed. Buckets are not additive across posted and unposted evidence as a complete cash-flow total.

- confirmed_internal_transfer: current reconciled P2 posting with matched source evidence; not ordinary income/expense.
- manual_internal_transfer: explicit same-denomination owned-account journal transfer, not documentary confirmation; never ordinary income/expense.
- card_payment_observed / tax_observed: documented cash deltas, not an accepted economic category.
- refund_unallocated: credit requiring expense linkage; never ordinary income by default.
- unclassified_posted: manual or otherwise unclassified ledger delta; no direction-only economic inference.
- review_required_posted: invalid/stale or no longer reconciled posting; remains recorded, not silently removed.
- accounting_correction: immutable reversal, not new external income/expense.
- unposted_evidence: current canonical rows without a matched posting; not booked totals.

Coverage is P2 source/resolved/review interval evidence; posted coverage is null until verified. A complete source interval is not a complete ledger or complete economic classification. Empty groups mean no observations, not zero actual cash flow. complete_external_totals and savings_rate remain null, qualified false until coverage and classification acceptance. Legacy counts delegate to P2 LegacyCashFlowState (including linked, inbound and quarantine); not combined with postings; not evidence of complete coverage. Every confirmed P2 posting group is revalidated across both legs, all current aliases, invalidation state and the current P2 decision; an unresolved owner evidence scope downgrades P2 posted buckets to review. Legacy rows with no account binding are outside this account projection, not evidence of absence. No automatic release/unlink, no legacy posting, no account-wide or multi-currency aggregation.

This first candidate intentionally does not implement versioned human/AI/category decisions, refund links, fund/trade/principal/salary flows, verified coverage, historical knowledge cutoffs, or immutable consumer exports. No approval of a new policy inferred. P0.11 independent review required; no consumer adoption yet. Next: test actual quarantine and inbound-only scenarios, explicit category revisions and verified coverage; coordinate #8/#9 contract migration only after acceptance.

### Explicit economic decision stream (candidate extension)

Manual single-leg deposit/withdrawal postings may receive a versioned economic kind through EconomicClassificationRegistry. `manual` overrides accepted AI; `ai_draft` is a supplied proposal, not accepted evidence; `accepted_ai` must refer to the current draft with no prior manual decision. Explicit manual unclassified is a decision, not a reset of precedence. Revisions are immutable, owner-scoped, reason encrypted, operation-key replay is historical only, and writes require an open uncorrected posting. `accepted_manual_cash_income` and `accepted_manual_cash_expense` denote accepted economic classification of a manual cash posting (including explicitly accepted AI); not independently verified actual totals. Reversed classified postings require review. Category taxonomy, P2 document-backed classification, rules, refund linkage, bulk acceptance, and verified economic totals remain out of scope. Current read model only; no as-known economic snapshot or consumer adoption.

### Transitive lineage compatibility (candidate)

P3 consumes current P2 authenticated overlap DAG projection, including stable roots, complete source sets, unresolved descendants and held same-document revisions. Ledger source SQL guard permits bounded structural chains to the canonical root; the authenticated P2 projection remains necessary before writes and read classification. No replacement promotion or source-set mutation. A missing ancestor or changed alias set downgrades the whole posted group; balances and original historical evidence remain recorded. Source coverage may still be complete while resolved coverage is unobserved and posted coverage unknown.

### Documentary economic decision stream (candidate extension)

Current posted card_payment/tax debits may receive an explicit expense or unclassified revision, including accepted AI under existing manual precedence. Each revision binds the original posting evidence digest; writes and current activity revalidate the exact P2 posting basis through LedgerJournal::prepareStatementMovement, not a second reconciliation engine. A changed or invalidated source set disables current use, without rewriting historical receipts or cash. Historical same-key replay remains a receipt, not renewed acceptance. `accepted_documentary_cash_expense` and `documentary_cash_unclassified` require current exact evidence and accepted revision. No refund income, transfer classification, salary, investment, interest, category taxonomy, complete external totals or stable API. SQL verifies structural scope, digest and hard invalidation; authenticated encrypted lineage remains service-validated.
