# Canonical contract consistency review — cycle 28

Pinned backend tree: 0807d2ec709ad34d39fa44f9ff1ca82369bcd1e0. Catalog blob: c5bf0bb19ed89db288c63ede2a2b2901e8a4d0ed. Static review of existing contract drafts; decisions below are proposed unless explicitly user-approved. This is not exhaustive semantic verification or implementation acceptance. No private records or code changes.

| ID | Rules | Conflict / dependency | Proposed resolution | Gate |
|---|---|---|---|---|
| CON-01 | BR-04 ↔ BR-01/02 | P2 import requires posting boundary before full P3 ledger | P2 accepts validated evidence and prepares import receipt; financial posting only after shared atomic posting interface exists; no temporary direct balance mutation. | Interface gate |
| CON-02 | BR-05 ↔ BR-01/LMF-07 | One-cent matching tolerance vs transfer conservation | Tolerance identifies candidate only; exact pair can auto-match if unique; residual requires explicit reviewed classification, never adjust source cents. Imported legs linked, not reposted. | User-approved (2026-11-29); implementation acceptance pending |
| CON-03 | BR-02 ↔ BR-01/LMF-06 | Closed periods immutable vs late correction | Keep original closed snapshot; post authorized adjustment in open period with original effective date reference. Restatement is separate immutable version, not mutation. | User-approved (2026-11-29); implementation acceptance pending |
| CON-04 | BR-07 ↔ BR-17 | Unique fund-period allocation vs partial funding | Unique active allocation aggregate per period, multiple immutable allocation entries within aggregate if partials enabled; unique operation keys per entry. No second active aggregate. | User-approved (2026-11-29); implementation acceptance pending |
| CON-05 | BR-17 ↔ BR-11/LMF-10/15/16 | Virtual reservation and protected reserve double subtraction | Net worth includes owned assets once. Available liquidity deducts nonoverlapping reservations; protected reserve is a tagged reservation, not deducted twice. Real transfer conserves wealth. | Contract gate |
| CON-06 | BR-11 ↔ LMF-08 | Analytics depends on savings measurement and vice versa | Monthly actual analytics primitive supplies income/expense/savings; LMF-08 aggregates complete-month samples; higher-level analytics may display it but primitive cannot call consumer. | Interface gate |
| CON-07 | BR-16 ↔ LMF-04/DOC-09/LMF-09 | Income schedule and reconciliation cyclic | Expected obligation DTO defined first; P2 matcher consumes confirmed payroll plus optional expected obligation; P3 schedule/calendar consumes matcher status. Unknown due date cannot become overdue. | Interface gate |
| CON-08 | LMF-04 ↔ DOC-09 | Duplicate salary matcher and partial versus missing coverage | One matcher; separate match status (matched/partial/mismatch/ambiguous/unmatched) from due/coverage dimensions; overdue flag requires known due date, sufficient coverage and unpaid residual. Unknown coverage never erases observed receipt. | Contract gate |
| CON-09 | LMF-05 ↔ BR-04/DOC-08 | Statement coverage mistaken for posted completeness | Source document interval and successful accepted import coverage are separate. Complete analytics requires required account scope, accepted revisions and import completeness. Statement evidence may exist without posted ledger. | Contract gate |
| CON-10 | LMF-06 ↔ DOC-08/LMF-14 | Freshness, verification and pin precedence | Select reproducibly using effective/known cutoff, versioned policy and stable tie break. Staleness independent of verification; pin cannot override authorization or invalidate historical as-of. Strict qualification consumers may reject selected stale value. | User-approved (2026-11-29); implementation acceptance pending |
| CON-11 | BR-09 ↔ DOC-08/BR-11/LMF-12 | Valuation vs balance/receivable authority | Ledger is posting authority; observation registry evidence authority; valuation consumes both and never writes balances. Receivable principal and realized interest separate; no duplicate asset exposure. | Contract gate |
| CON-12 | BR-03 ↔ BR-06/08/LMF-11 | Monthly normalization vs real dated flows | Rational recurrence planning factors only; dated schedule actual cash flows separate; aggregate before rounding when policy permits; retain signed adjustments separately. | Contract gate |
| CON-13 | BR-12 ↔ BR-18/LMF-16 | Projection cyclic and nominal/effective mismatch | Kernel pure and independent of goal CRUD; scenario application supplies explicit convention/direction/horizon. Nominal vs effective distinct; first crossing not sustained crossing. | Contract gate |
| CON-14 | BR-13 ↔ BR-19/PL-02/LMF-15 | Workflow import and risk cycle | Schema/definition validation independent of evaluation; workflow builds candidate; risk gate consumes candidate without invoking workflow; activation/approval bound to exact version. No live orders. | Interface gate |
| CON-15 | PL-02 ↔ PL-03/BR-15/LMF-12 | P4 needs fiscal rules formally assigned P5 | Define fiscal quote/result interface early; use explicit dated assumptions only when labelled estimate; missing required tax/cost prevents qualified decision. P5 authoritative registry later. | Interface gate |
| CON-16 | LMF-19 ↔ MOB-07/LMF-18 | Read-only assistant vs capture and report privacy | Assistant queries scoped read models, not export files or write tools; capture produces separate draft, confirmation uses ledger command; report detail consent is not assistant external-processing consent. | Contract gate |
| CON-17 | BR-20 ↔ MOB-01/02/05/08/PL-01 | Offline retry versus revoked session/idempotency | Reauthorize every replay before returning sensitive receipt; owner+device+operation scoped key; no stored bearer; sync calls canonical commands and cannot bypass expected revision. | Contract gate |
| CON-18 | BR-14 ↔ LMF-17/MOB-09/10/11 | Alert resolution vs provider failure | Condition state and delivery state independent; UNKNOWN preserves last known condition with uncertainty marker; opt-out checked at delivery, uncertain provider outcome not exactly-once claim. | Contract gate |
| CON-19 | BR-21 ↔ MOB-05/PL-01 | Entitlement versus authorization | Both required where applicable; entitlement never grants foreign-resource access; provider event cannot change ownership; default deny premium. | Contract gate |
| CON-20 | All rules | Historical SQLite acceptance vs PostgreSQL-only decision | PostgreSQL 17 future acceptance only; historical SQLite results retained as evidence, not required future gate. | User-approved |
| CON-21 | LMF-12 ↔ BR-09/15/PL-03 | Rate convention, rounding and day count | Explicit rate convention and day-count, per-currency scale, statutory overrides; half-even proposal not universal. Settlement exact minor units; estimates retain precision and disclosed rounding. | User-approved (2026-11-29); implementation acceptance pending |
| CON-22 | P1 ↔ P2/P3 | New document adapters vs historical parity labels | P1_PROGRESS is dedicated task status authority; new positioned BancoPosta/TradeRepublic classes visible at pinned tree, body/test acceptance not independently established. Do not mark parity complete from paths. | Evidence gate |

## Shared conventions
- Money: signed integer minor units with currency, exact decimals for quantities/rates; explicit scale and rounding policy per domain; never universal float or assumed tax rounding.
- Evidence: effective time and known-at cutoff; immutable revisions, explicit source identity, unknown distinct from observed zero, partial coverage and stale status separate.
- Commands: authenticated owner, expected aggregate version, canonical payload digest and operation key; owner/authorization checked before replay receipt; atomic state and audit; no external provider transaction held open.
- Financial state: one ledger posting authority; imported evidence links do not duplicate postings; forecasts, estimates and suggestions never become actuals without confirmed evidence.

## Proposed dependency cut points
| Stage | Contract boundary | Consumers |
|---|---|---|
| A | Existing P0 authorization, money/date/version DTO, document revision contract | All |
| B | P1 validated document -> P2 source linkage and coverage; minimal BR-01 posting port agreed before posting | BR-04/05, LMF-04/05/06 |
| C | P3 ledger/period aggregate, recurrence and classification primitive; P2 matching uses obligation DTO | BR-01/02/03/07/17, DOC-06, LMF-07 |
| D | P3 actual monthly analytics, debt/receivable, income obligations and reservations; no consumer callback | BR-11/16, LMF-08/09/10/11/12/13 |
| E | P4 market/FX and pure projection kernel, fiscal assumption port, risk evaluation | BR-09/12/18, LMF-14/15/16, PL-02 |
| F | P5 session/API/sync/entitlement, fiscal registry, alert/report/assistant consumers | BR-14/15/20/21, MOB, PL-01/03, LMF-17/18/19 |

## Validation performed
65 distinct catalog headings, one phase-aligned contract each; 150 explicit primary rule-reference occurrences checked for known IDs (shorthand ranges not exhaustively parsed); missing source paths/invalid markers: []. Backend tree untruncated, 282 app/routes/migrations/config/tests files at pinned snapshot. Presence is not body verification. Next: inventory exact backend paths and map methods, models, migrations, endpoints, policies and tests to each rule. All gates remain open pending source and implementation validation.


## Owner approvals — P2 (2026-11-29)

These are binding product decisions approved by the owner; they supersede the corresponding historical proposals above. Approval is not implementation acceptance.

| ID | Approved policy |
|---|---|
| CON-02 | Configurable default three-day window; one minor unit tolerance for candidate identification only. Automatic matching requires exact opposite amounts and reciprocal uniqueness. Residuals and ambiguity require review. Never alter source amounts or post imported legs twice. |
| CON-03 | Closed accounting periods immutable; authorized adjustments in an open period retain original effective date. Restatement is a new immutable version. |
| CON-04 | Partial allocations allowed; one active fund-period aggregate with independently identified, auditable entries. |
| CON-10 | Deterministic selection based on provenance, verification, effective time, known time and freshness. Comparable conflicting sources produce discrepancies. Manual overrides are reasoned, scoped and explicitly time-bounded. |
| CON-21 | Exact signed minor units for monetary settlements, explicit currency and scale; exact decimals for quantities/rates. Half-even default for estimates only; contractual, accounting and statutory conventions override. No floating-point accounting. |
| G-01 | P2 acquires, verifies and reconciles evidence. Only P3 ledger may definitively post or mutate balances. Expected salary obligations, documented net and received payments are distinct. No simulated posting. |

Owner clarifications:
- Statements may cover calendar months, quarters, or arbitrary start/end dates (including Trade Republic). Use the actual inclusive declared interval; never infer coverage from nominal cadence or document issuance date. Missing source, validated extraction, accepted import and posted completeness are separate dimensions.
- Payslips may arrive months after their competence period. Store competence, acquisition/known time, documented amount, actual bank receipt and known due date separately; retain late-arriving revisions without retroactively changing historical knowledge. Missing payroll document is not proof of unpaid salary; unknown due date is not overdue; a known receipt remains evidence even when its payslip is missing.
- CON-20 remains approved: PostgreSQL 17 only.

G-01 and G-02 product policy decisions are approved; gate implementation and test acceptance remain pending. See P2_PROGRESS.md for implementation evidence.
