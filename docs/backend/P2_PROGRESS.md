# P2 — Financial Reconciliation & Data Reliability

Baseline: 924f89c8f5d2e038ed8ce43143b62afa46e80edc. Canonical scope: six packages; BR-04, BR-05, LMF-04, LMF-05, LMF-06, DOC-08, DOC-09. PostgreSQL 17 only per CON-20 and DATABASE_STANDARD.md. P1 acceptance remains scoped to supported layouts; no production approval.

Owner approvals G-01, CON-02/03/04/08/10/21 and statement/payroll timing clarifications recorded in CONTRACT_CONSISTENCY_REVIEW.md on 2026-11-29. Policy decisions closed; technical gate verification remains open. No personal data, no ledger mutation, no client changes.

| ID | Task | Package | Status | Implementation | Test | Commit / evidence | Block |
|---|---|---|---|---|---|---|---|
| P2.01 | Domain foundation | P2-C01 | IN_PROGRESS | Typed date, exact amount, state, evidence, salary obligation and posting boundary | ReconciliationFoundationTest passed (4 tests) | 0c7b6c4; Backend CI 46303866109 passed (partial scope) | remaining contracts and persistence |
| P2.02 | Statement import | P2-C01 | IN_PROGRESS | Reviewed P1 cash statements staged atomically, encrypted row evidence, owner and lineage constraints | StatementImportApplicationTest passed on fb1021b and f79b1a2 | 46306985375 / 46307300022 | API, concurrency, non-P1 sources and coverage integration pending |
| P2.03 | Movement identity | P2-C01 | IN_PROGRESS | Relational overlap lineage, current canonical movement projection, stable source row IDs and provenance | StatementOverlapReviewTest extended | This increment; CI pending | correction/supersession, external stable IDs, multi-overlap chains and concurrency pending |
| P2.04 | Transfer matching | P2-C02 | IN_PROGRESS | Shared policy for pure, canonical staged and legacy exact EUR matching; ambiguous legacy legs no longer auto-paired | TransferMatchingPolicyTest and staged tests passed; legacy regression tests passed | 46309167071 | authoritative configuration, legacy historical pair remediation and API/manual review pending |
| P2.05 | Atomic decision/reversal | P2-C02 | IN_PROGRESS | Persist exact reciprocal transfer decisions, unique active row membership, append-only reversal, owner scope and current evidence recheck | StagedTransferReconciliationTest passed | 46308132962 | review candidates/residuals, current read projection, concurrency and legacy migration pending |
| P2.06 | Statement coverage | P2-C03 | IN_PROGRESS | Current owner/account coverage distinguishes source, original staging, resolved canonical evidence and unresolved review; posted remains unknown | StatementCoverageServiceTest and StatementImportApiTest previously passed; overlap coverage test authored | This increment; CI pending | historical as-of, explicit account requirements and complete posted coverage pending |
| P2.07 | Completeness | P2-C03 | IN_PROGRESS | Explicit required-account scope, per-account gaps and aggregate source/resolved evidence completeness; posted remains unknown | StatementCompletenessServiceTest passed | 46309003816 | historical cutoff, account requirement persistence and P3 ledger completeness pending |
| P2.08 | Salary obligations | P2-C04 | IN_PROGRESS | Stable owner-scoped employment declaration and immutable versioned expected obligations, independent of payroll/receipt | SalaryObligationRegistryTest passed | 46309499881 | reviewed contract binding, payroll link lifecycle and concurrency pending |
| P2.09 | Salary reconciliation | P2-C04 | IN_PROGRESS | Pure CON-08 policy and atomic explicit reviewed full-credit allocations against current payroll, replay and reversal | SalaryReconciliationServiceTest passed; SalaryReceiptAllocationTest authored | This increment; CI pending | authoritative automatic qualification, missing payroll and split-across-obligations manual allocation pending |
| P2.10 | Salary discrepancies | P2-C04 | IN_PROGRESS | Independent current expectation, payroll and allocated receipt projection, stale evidence detection and residual/variance | SalaryReconciliationServiceTest passed; SalaryReceiptAllocationTest extended | This increment; CI pending | qualified coverage/due integration, historical as-of and anomaly acceptance pending |
| P2.11 | Observation registry | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.12 | Observation revisions | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.13 | Source reliability | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.14 | Freshness | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.15 | Discrepancy/override | P2-C05 | NOT_STARTED | — | — | — | — |
| P2.16 | Evidence valuation | P2-C06 | NOT_STARTED | — | — | — | — |
| P2.17 | Orchestration | Cross-cutting | NOT_STARTED | — | — | — | — |
| P2.18 | API/authorization | Cross-cutting | IN_PROGRESS | Authenticated bounded document import and coverage routes, inherited full-token/no-store safeguards | StatementImportApiTest passed on b00d28b3 | 46307166987 | remaining reconciliation APIs and isolation tests |
| P2.19 | Integration/concurrency | Cross-cutting | IN_PROGRESS | PostgreSQL independent worker import race and injected write failure tests | StatementImportConcurrencyTest and StatementImportApplicationTest passed | 46307300022 | remaining concurrency, failure and integration matrix |
| P2.20 | Final acceptance | Cross-cutting | NOT_STARTED | — | — | — | — |

All six packages OPEN; no task accepted yet. Coverage kernel consumes already scoped accepted intervals, does not certify ingestion or posting. Posting port intentionally has no production implementation/binding before P3. Next: current reviewed P1 extraction staging and exact movement identity; explicit overlap review.


## Cross-session reconciliation — 2026-11-29

Reviewed shared HEAD 13c071dba246ef0434a6d8ade864d9788e78afd3; independent P0.11 cycle 51 evidence at 13c071dba246ef0434a6d8ade864d9788e78afd3. P2 retains implementation ownership. P0.10 is COMPLETED_WITH_RESIDUALS (administrative baseline only); applicable residual intake in P0_10_RESIDUAL_REGISTER.md and P0_11_RESIDUAL_INTAKE.md is mandatory before affected design acceptance, implementation/reuse or release. P0.11 continuous QA is independent. P0.06 historical remediation remains outside P2 and a release gate. P1 supported-scope 15/15 remains accepted. P3 owns ledger posting, period accounting and calendar generation; P2 supplies staged evidence and typed interfaces.

Verified foundation CI: 46303866109 / job 141474689573 at 0c7b6c41dfc9eec157f40a208f076a5363223d4b: PostgreSQL 17 backend, 217 passed, 838 assertions, one notice, locked dependency audit no advisories. Independent later CI 46305759905 at ff08fa94ffc23980a4ce9046f845b64fcab5e0ef also reported 217 passed/838 assertions/one notice per C51. No task or package promoted on partial tests.

| Independent QA finding | P2 consuming tasks | Required implementation / acceptance |
|---|---|---|
| C51-01 legacy import atomicity/replay | P2.02/.03/.19 | No legacy float/direct transaction import reuse; current approved P1 revision, owner/account authorization, bounded transaction, immutable row identity, replay uniqueness and rollback. |
| C51-02 orphaned/changed transfer legs | P2.04/.05/.19 | Reciprocal exact unique match, residual review, immutable decision history, atomic reversal and active membership uniqueness. |
| C51-03 owner defense in depth | P2.02/.05/.18/.19 | Owner-scoped requery under lock plus database constraints or equivalent verified invariants; direct caller and concurrent tests. |
| C51-04 precision/provenance | P2-C01/C02/C05 | Explicit currency/scale, no float, server-derived review/receipt states, bounded commands. Legacy reconciliation flag is not verified evidence. |
| C51-05 source lineage/retention | P2-C01/C03/C04/C05 | Exact document/extraction/review lineage, retention guard, revocation and replay; superseded evidence cannot qualify as current. |
| C51-06 cache/error boundary | P2.18/.19 | Full-token and resource ownership, no-store on sensitive success/error/replay; sanitized errors. Coordinate shared follow-up with P0.06. |

CON-08 APPROVED by owner on 2026-11-29. Exact unique evidenced split combinations only; partial auto-allocation requires explicit verified linkage; no automatic tolerance; multi-obligation receipt requires reviewed allocation; no universal temporal exclusion of late receipts; separate due, coverage and payroll availability. See CONTRACT_CONSISTENCY_REVIEW.md. No remaining CON-08 owner-input gate.

Next: triage applicable residual source candidates for P2-C01 and implement reviewed-statement staging and exact row identity. No personal repository access, client changes, ledger posting, security-history rewrite or production deployment.


## Reviewed cash statement staging increment

Scoped residual intake: P0_10_RESIDUAL_REGISTER.md DOC/LED/REC and P0_11_RESIDUAL_INTAKE.md C49–51 reviewed against BR-04, DOC-05 and C51-01/03/04/05. Use only current P1 reviewed normalization and correction validators, not the legacy CSV/import/float/reconciliation flags or historical mixed-data sources. P1 cash parser contract explicitly EUR with scale 2 (other currencies remain unsupported at this entry point, not coerced). Historical VAR and other unreviewed sources remain gated before reuse or package acceptance. This additive increment implements source-row staging only; it is not acceptance of all P2-C01 semantics.

One current confirmed extraction revision may be staged to one explicitly selected owned asset. Row identity is extraction revision + page + row; equal legitimate rows remain separate. Existing import replay must match its original account and digest; overlapping/superseding source intervals require review (no content-only collapse). The original encrypted P1 extraction and encrypted staged row evidence are preserved; source revision and owner/account lineage have composite PostgreSQL constraints. No legacy transaction creation, balance update, external call or ledger posting. Current P1 account identity is not independently established by the parser, so the caller's explicit owned-account selection is a binding, not verified account-holder evidence. No automatic transfer or posting from these rows.

Remaining: active-source revocation checks in readers, overlap resolution, external stable identity, concurrency/rollback tests, explicit API authorization/no-store, P2-C03 and downstream integration. All packages remain OPEN; task acceptance pending CI and residual gates.


## Owner-scoped current coverage and API increment

Current cash evidence coverage queries use explicit owned asset binding, current validated document revision and confirmed review. Separate inclusive unions for all current linked sources, non-overlap staged batches, overlap-review batches; posted coverage is explicitly unknown until the P3 ledger contract is implemented. An unbound document does not establish coverage for a particular account. A reprocessed/rejected source is excluded from current coverage; historical reconstruction and final accepted movement coverage remain separate tasks. Bounded query (10,000 interval rows; exceedance requires narrowed range). No assumption about monthly cadence.

Endpoints under the existing private document route group:
- POST /api/v1/documents/{id}/import-statement (revision, asset_id); returns staging receipt only.
- GET /api/v1/documents/statement-coverage/{assetId}?start=YYYY-MM-DD&end=YYYY-MM-DD; returns current linked source, staged and review-required interval coverage; posted is null.

Reuses current full-token middleware and document no-store response/error policy, no client changes. Test cases authored for replay, foreign account, limited token, nonmonthly range and invalidated source. No package acceptance claimed. P2.07 still pending complete missing-data classification.


## PostgreSQL staging concurrency and rollback increment

Foundation and staging evidence: Backend CI 46306985375 / job 141484475833 on fb1021b6c83cdd5e87676903acd27673586010ab: 221 tests passed, 879 assertions, one notice; locked dependency audit no advisories. Partial P2.02/.03 evidence, not package acceptance.

Added PostgreSQL independent-process simultaneous import test: duplicate revision and overlapping different document race, same account; exactly two batches, one staged and one review-required, no transaction or balance mutation; authenticated owner deletion verifies cascade/lineage cleanup. Workers only run in the isolated named test database. Added injected database failure on the second row: verify entire import and row write rolled back, remove synthetic trigger, then successful retry. Await CI evidence for this increment. No generic CSV ingestion, overlap resolution, posting, or remaining package acceptance claimed.


## Canonical transfer policy increment (BR-05 / CON-02)

Backend CI 46307166987 / job 141485049799 at b00d28b3ff1f89abe4e9337ed2f92ce4e317db1f: 223 passed, 915 assertions, one notice; API/current coverage cases passed. CI 46307300022 / job 141485473826 at f79b1a245b7dbd5016ad7b5a1669b9536e252313: 225 passed, 945 assertions, one notice; independent PostgreSQL race and injected rollback tests explicitly passed. No dependency advisories. P2.02/.03/.06/.18/.19 remain IN_PROGRESS because additional required cases are not implemented.

Applicable independent C48–51 review: existing pure statement calculator reciprocal exact matching, persisted transaction matcher greedy closest-date, old client tolerance and one-leg rewrite conflict with CON-02. Do not copy legacy greediness or assume missing legacy transaction currency. Introduce shared pure indexed policy with explicit owner/account/id, signed bounded amount, currency and scale, configurable window default 3 days; one minor unit candidate tolerance only. Reciprocal unique exact pair confirms; ambiguous/residual candidates require review; ineligible rows do not participate. Candidate lists return at most two representative IDs (two means at least two), not an exhaustive listing. Technical resource limits: 10,000 legs and window 0–366 days. These are execution bounds, not a financial rule or silent cutoff. Reuse policy in existing pure StatementReconciliationService; its caller-supplied owned-account list is a pre-scoped simulation, not persisted authorization. Legacy amount_cents summary preserves single-currency behavior; mixed currencies report per-currency totals and null combined monetary totals. Ambiguous/residual entries are excluded from confirmed external totals and separately counted. No definitive posting, no client changes. Legacy persisted greedy TransactionTransferMatchingService is not yet unified and cannot qualify as P2 evidence until explicit currency/ownership and atomic active membership/reversal are addressed.

Remaining: P2-C01 overlap identity and staging review resolution; P2-C02 persisted scoped candidate and reconciliation/reversal integration, legacy matcher migration and tests. No package accepted.


## Explicit overlap review increment

CI 46307685735 / job 141486696813 on 986e4f8c50980dcb5c8bbd51f9b8c9ad6fa15aec: 230 passed, 968 assertions, one notice; TransferMatchingPolicyTest passed, dependency audit no advisories.

P2-C01 / BR-04 / DOC-05: implement conservative, explicit complete overlap review. Each row of one quarantined batch is reviewed as distinct (null target) or another source for an existing non-overlap staged row (UUID target); one target per source batch; exact owner, account, currency, scale, booking date and signed amount required, with nonempty encrypted rationale. No auto-collapse by amount or text. All involved current approved document revisions locked in stable order before owner lock, consistent with statement staging; replay verifies same payload digest and current lineage. Review records and mappings are append-only through this service, encrypted; no status/balance/transaction changes. Current lineage must remain valid to replay a reviewed mapping; no separate read API yet. Reversal, corrected-source replacements, further canonical identity projection and API exposure are deliberately not implemented yet; staged coverage and downstream matching remain conservative and must not treat a review receipt alone as accepted/postable movements. Technical design choice: initially allow duplicate targets only in original non-overlap staged batches, not chains of overlap reviews; unresolved cases remain quarantined. No new product policy approval implied.

New synthetic feature tests cover complete mapping, legitimate distinct rows, replay, changed mapping, reuse, foreign target, and stale source. CI pending. No package acceptance.


## Persistent exact transfer reconciliation increment

P2-C02 / BR-05 / CON-02 / C51-02/03: automatic confirmation accepts explicit staged row IDs but re-evaluates the complete current owner scope under stable document locks then owner lock. It refuses to certify a pair from an incomplete search: any current quarantined overlap or more than 10,000 rows blocks automatic confirmation (technical conservative restriction, not a financial policy); stale document revisions are excluded. Explicit non-transfer kinds do not qualify. Only exact reciprocal unique candidates qualify; candidate tolerance never changes source cents. P2 persists immutable pair evidence and unique active membership per staged row in one transaction. Replays reauthorize and recheck current evidence. Reversal appends a separately encrypted reason and removes both active memberships atomically; automatically reusing a previously reversed leg is disabled until manual review is implemented. No financial posting or legacy transaction flags changed. Scope remains EUR P1 staged evidence; no API exposure, residual/manual matching, historical replay projection or complete concurrency acceptance. Unresolved overlap review does not itself unblock this path.

Tests authored for exact/replay, reversal/changed reason, ambiguity, foreign owner, unresolved overlap and stale source. CI pending. No package accepted.


## Canonical movement projection and relational lineage

Observed CI 46307999151 / job 141487676899: 232 passed/982 assertions; CI 46308132962 / job 141488109226: 234 passed/1000 assertions, one notice, no dependency advisories. C55 independently reviewed these increments; current findings carried forward. This additive increment implements relational source/target links alongside encrypted review payload and a bounded current-evidence projection. Each original staged row is its own canonical ID; an explicitly reviewed distinct row retains its own ID; a reviewed duplicate maps to the original staged ID and contributes provenance, not another movement. Current confirmed revisions only. An incomplete mapping, stale target, incompatible amount/date/account/currency or missing index invalidates the entire reviewed batch in this projection. No destructive changes to raw evidence, no posting. Existing encrypted-only reviews remain quarantined until identical reviewed replay reauthorizes/revalidates and creates the relational index; no unreviewed migration backfill. Technical scope: direct links to original staged rows, no chains; canonical projection is current not historical or ledger authority. The bounded owner read rejects over 10,000 row/batch records rather than silently truncate. Reviewed overlapping batches are still marked requires_review in the immutable ingestion receipt; resolved/unresolved is a derived current state. Downstream matching/coverage integration and reversal/versioning pending. C55 scope is not fully accepted.


## Canonical movement consumer — staged transfer

Current exact matching now evaluates the canonical projection under its existing owner/document locks, instead of raw source rows. An explicitly reviewed duplicate adds provenance and no extra candidate; alias UUID cannot be confirmed as a separate transfer leg. An unresolved batch continues to block automatic confirmation. For each canonical row every linked source kind must be eligible; explicit non-transfer evidence from any alias prevents automatic confirmation. No source amount, ledger or legacy transaction flag is modified. Existing active/reversal history retains original canonical IDs. Current confirmed transfer read projection, residual/manual decisions, authoritative window configuration, composite database owner constraints and concurrent independent writers remain open (C55). Added synthetic overlap/match test. CI pending.


## Coverage consumes current canonical identity

CurrentStatementCoverage now consumes the same account-scoped canonical projection. Source coverage includes all current confirmed linked intervals, staged coverage only original valid staged intervals, resolved_evidence covers original plus fully reviewed valid overlap batches, review_required covers unresolved batches. Revoked target invalidates the dependent reviewed batch in resolved coverage; source still exists and remains review-required. Posted remains null, independent of evidence completeness. This is interval coverage, not proof of every transaction or every required account; P2.07 and historical as-of remain open. Technical resource restriction: the projection bounds the entire current account scope to 10,000 row/batch records (not just requested dates), fails explicitly rather than falsely reporting complete. No ledger change. Added regression test; CI pending.


## Multi-account completeness (LMF-05 / CON-09)

Explicit required account scope is mandatory for a complete result. Unknown or empty required set returns unknown, never complete; supplied IDs must be unique valid owned UUIDs. One current canonical owner projection is used for all required accounts, with inclusive requested interval and per-account gaps, source revision IDs, source/staged/resolved/review dimensions. Overall source and resolved status are complete only when each required account is fully covered; unresolved overlaps intersecting the requested interval prevent resolved completeness even if another document covers those dates. A missing account contributes unknown evidence, not zero activity. Posted completeness stays null and absence of payment cannot be certified from this service. Scope bounds: 100 required accounts, existing projection limit 10,000 rows/batches; reject oversize rather than truncate. No historical snapshot, persisted required-account policy or public API for aggregate scope yet. Tests authored for unknown/empty scope, distinct gaps across accounts, missing evidence, all-covered and owner isolation. CI pending.


## Legacy transfer matcher convergence (BR-05 / CON-02)

CI 46308711183 at ae7cb0c8b4441f20686f08a43f3b42e71d588f59 / job 141489932716: 237 passed, 1027 assertions. CI 46308770280 at 8824c90b04e99c4d666205631156109dc4ad02eb / job 141490109093: 238 passed, 1038 assertions. Both with one notice, no dependency advisories. Staged canonical and coverage integrations verified. No complete package promotion.

Legacy TransactionTransferMatchingService no longer picks the closest candidate or trusts a caller-supplied partial collection. Requery complete owner transaction scope under owner and row locks, restrict explicit one-leg INCOME/EXPENSE, check both assets belong to owner, delegate to shared reciprocal policy, require exact amount and recheck both unmatched flags. All compatible known legacy rows, including already paired legs, participate in uniqueness; do not silently reuse active legs. Legacy transaction schema is two-decimal only: nullable declared currency added without backfill/default; only explicit EUR participates in this compatibility adapter. Missing/non-EUR eligible leg blocks automatic legacy matching if it could compete by amount/date; otherwise no cross-currency inference. Declared legacy currency is not verified P1/P2 evidence. Legacy float input, historical matches and mutable flags remain nonauthoritative; no automatic historical reclassification, no posting or balances changed. API DTO and input accept optional EUR for compatibility, old requests remain valid but unknown currency cannot auto-match. Configuration is constructor-controlled here, not user-supplied per API command. The existing opposing closest-wins test is deliberately revised, not removed; tests cover ambiguity, missing currency and one-minor residual. Full legacy writer concurrency and stale pair reversal remain open. No product-policy change.


## Salary obligation registry (P2.08 / LMF-04 / DOC-09)

Previous CI: 46309003816, 241 passed/1057 assertions; 46309167071, 243 passed/1065 assertions, one notice, no dependency advisories. Reviewed P0.11 REC intake and current P1 payroll importer/correction validator; employer display text is not stable employment identity, payroll net is not a bank receipt.

Introduced explicit owner-scoped declared employment identity (caller-provided stable UUID, stable employer UUID), immutable obligation key (employment, competence, payment kind), append-only expectation revisions with optimistic expected version, server-known time, explicit effective date and encrypted rationale. Declaration is not a verified employment contract; no verified_at fabricated. Expected net and due date nullable independently, EUR cents only for current supported payroll scope, no invented due dates or automatic monthly obligation generation. A late declaration may have an earlier effective date. Same version retry with identical digest returns prior revision, conflicting payload rejected; updates never overwrite older revision. This is an internal application service, not a public API, and does not imply confirmed payroll or receipt. P3 retains calendar/posting authority. Payroll source linking, correction/revocation, historical selection and persisted receipt allocation remain open. No package acceptance.


## Shared salary reconciliation policy (P2.09/.10, CON-08)

Pure bounded matching kernel over prequalified evidence, not an API or persistence authority. Explicit verified obligation linkage may support partial receipts; exact unique combinations of qualified credits may reconcile in full. An eligible credit competing across obligations prevents automatic assignment unless explicit verified linkage disambiguates it. No tolerance, no implicit multi-obligation split, no artificial universal payment-date cutoff. Candidate qualification must be provided by a future authoritative adapter; a bank description or user-supplied flag alone is insufficient. Separate declared expected net, confirmed payroll net, observed allocated receipts, residual, payroll availability, due and coverage. Overdue requires known due date, unpaid residual and complete verified coverage from the consuming adapter; unknown coverage cannot erase a matched or partial receipt. Contractual expected net is not substituted for missing payroll net when claiming full payroll reconciliation. Bounds: at most 16 qualified candidates for exhaustive subset uniqueness per obligation, at most 100 obligations and 1000 receipt records per call; larger/ambiguous scopes require review instead of truncated confirmation. Explicit linked partial credits are only allocated when their sum does not exceed confirmed payroll net; without payroll target, report linked receipt evidence without calling it full settlement. No database allocation, bank mutation, posting, or API exposure. Tests are synthetic. Technical limits and fail-closed choices are not new product-policy approvals. 


## Explicit reviewed payroll evidence linkage

CI 46309499881/job 141492446756 at 3c35f280e4c2872eac599c08cf5fbeb2353ab4d9: 257 passed/1095 assertions/one notice, no dependency advisories. Concurrent branch changes preserved. P2.08 now supports explicit owner-reviewed association of a current confirmed P1 payroll extraction to a stable obligation. Revalidate corrected extraction, competence and payment kind, require explicit EUR declaration (P1 parser does not expose a currency field), and preserve encrypted reason and employer label. Employer identity association is explicitly declared by the owner, not inferred from employer text or independently verified contract. No automatic association. Immutable versioned links; same extraction cannot serve two obligations, same document cannot be rebound to a different obligation. A corrected extraction can replace an earlier link with version precondition and rationale. Current read returns null when latest linked source is stale, never falls back to superseded evidence. No historical read, independent employer/currency verification, allocation persistence or posting. Tests cover late document linkage, invalidated source, owner isolation, wrong competence and replay. No package acceptance.


## Explicit salary receipt allocations — P2.09

Backend CI 46309845531 at 02701682f3763d7c35f8dab254953ae2ed1af1df: 266 passed/1143 assertions/one notice; no dependency advisories. Privacy check 46309845477 success. Previous policy CI 46309613837: 264 passed/1124 assertions. No package acceptance.

Implement explicitly reviewed allocation of one or more full positive canonical credits to one owned obligation, against its current payroll link and latest expectation revision. Owner/document locks, stable source scope, unique active receipt membership, integer sums, no over-allocation, immutable decision plus append-only reversal, operation UUID replay/digest, encrypted reasons. Supports successive partial receipts and late dates, never assumes missing payroll means unpaid. This initial command requires a current payroll link; missing payroll remains in the pure policy only. No automatic qualification from description or declared employer. Cross-role guard both ways: active salary credit cannot be confirmed as staged transfer, active transfer cannot be salary allocated. No generic fractional sharing across obligations yet; entire movement exclusively assigned; manual reviewed multi-obligation allocations remain open. Stale source or changed payroll/expectation blocks new allocation against active prior revision until explicit reversal/review; no silent reassignment. No ledger writes, no API exposed. Tests authored for partial, replay, over-allocation, reversal, foreign owner and cross-role conflict. CI pending. Technical bounds 100 credits per command, existing 10000 canonical projection, complete owner document lock scope bounded 10000. No new product policy.


## Current salary reconciliation projection — P2.10

Read-only current state assembled under the same ordered document and owner locks as the allocation writer. Expose the latest expectation revision, current payroll link, active reviewed allocation decision IDs and per-credit amounts, reconciled residual, payroll-vs-expectation difference, separate due state. If any active allocation points to an invalidated bank source, changed obligation or stale payroll revision, or the canonical scope has unresolved overlaps, report requires_review with unknown allocated/residual amounts; historical decisions are not deleted. No fallback to old payroll evidence. Coverage remains explicitly unknown here until authoritative required-account and receipt-period policy is integrated; no overdue assertion from incomplete evidence. No active allocations means zero *reviewed allocated* amount, not zero actual receipt. This is current-only, no historical reconstruction, API or ledger mutation. Test extension exercises partial/full, reversal and source invalidation. CI pending. No package acceptance.
