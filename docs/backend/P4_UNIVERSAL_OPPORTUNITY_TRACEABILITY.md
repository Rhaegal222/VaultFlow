# P4 — Universal Opportunity Model traceability (GUARD-07 / PL-02)

Static owner-session disposition, 2026-11-30. Source P4 d40f3fe5e0a73e2f7d66c8f31ae97f74c7f55ad0, shared 77db5ee7372aae887275e6e80067350633e39afa. Canonical Universal Opportunity Model blob 23c057c4f7f8d1635fdde50b6d8f0d4d12792eb8; Guardian #40 comment 7293470384 and design register 8ce1bcf14b19fae31a3e172e7d1cc038bef50197. P4-C05 / PL-02 remains PARTIAL; P4_PROGRESS records .01–.24 NOT_STARTED as an aggregate. Exact individual .01–.24 definitions were not located in the inspected branch documents; do not invent subtask mappings. The following trace IDs are proposed local evidence labels, NOT new canonical tasks or approved exclusions. No new issue, source behavior, financial policy or independent QA asserted.

## Lifecycle coverage

| Trace | Lifecycle stage | Current scoped implementation/evidence | Missing obligation and existing owner |
|---|---|---|---|
| UO-01 | DISCOVER | OpportunityMonitor domain-specific screening, market candidate ingestion P4-C01 | Generic plugin discovery, identity/dedup, non-investment domain and availability, P4-C05 |
| UO-02 | NORMALIZE | Existing bond/loan and strategy helpers; no general normalized opportunity contract established | Versioned definition, baseline, typed cash/noncash streams, currency/scale, time and conditions, P4-C03/C05 |
| UO-03 | VERIFY | FX-R01 independent scoped acceptance; FX-R02 diagnostic byte replay only; qualifier caller booleans | Trusted point-in-time evidence, verified rights and issuer, independent freshness policy, #25/#30/P4-C01/C05 |
| UO-04 | EVALUATE | FinancingInvestmentArbitrageStrategy and DatedArbitrageComparator historical scoped tests per acceptance matrix | Complete dated obligations, terminal assets/liabilities, tax/cost eligibility, unique IRR or ambiguity, chronological stress, G-03/P4-G02–06 |
| UO-05 | COMPARE | Existing qualifier orders status and raw estimated_net_benefit_cents | Comparable currency, scale, horizon, baseline, typed measure and uncertainty; no scalar cross-domain ranking without explicit weights, P4-C05 |
| UO-06 | QUALIFY | OpportunityQualificationService goal-independent declared-input review, requires explicit authorization | Authenticated independent risk/evidence, eligibility, scope/version, expiry and changed terms, P4-C05 |
| UO-07 | ALERT | P5-C07 AlertRuleEvaluator/Registry dependency | Unknown-aware evidence expiry, dedup and resolution, P5-C07/#39; no delivery acceptance implied |
| UO-08 | PREPARE | StrategyRegistry supports distinct strategy implementations; no generic action proposal established | Typed inert proposal, exact terms, evidence/eligibility and action capability, P4-C03/C05 |
| UO-09 | APPROVE | DecisionDisciplineGate explicit approval requirement; no order submission | Version-bound scoped approval, revocation, stale terms refusal and replay protection, P4-C05/P6 |
| UO-10 | EXECUTE | RiskGate / TradingFoundationTest historic LIVE rejection and reserve checks | Reviewed paper-only execution path, no implicit external commitments, no live orders; P4-C05/P6 |
| UO-11 | RECONCILE | P2 evidence and P3 ledger boundaries established as policy | Link action receipt and actual outcomes without duplicate postings, P2/P3/P4-C05 under G-01 |
| UO-12 | LEARN | No durable feedback lifecycle established in inspected scope | Outcome lineage, variance vs baseline, versioned estimator changes without rewriting history, P4-C05/P6 |

## Plugin capability coverage

| Capability from canonical model | Disposition |
|---|---|
| Provenance, observation, availability and verification | Partial candidate acquisition and date/expiry review; trusted attestation pending #25/#30 |
| Candidate description and counterfactual baseline | Partial domain-specific calculators; generic typed baseline absent from inspected qualification interface |
| Typed benefit/cost streams, nonmonetary tradeoffs | Partial monetary examples; explicit nonmonetary and uncertainty dimensions required |
| Capital/time/eligibility, liquidity/reversibility | Partial caller-declared capital/risk and reserve checks; independent scoped eligibility and reversibility not established |
| Domain risk, disclosures, permissions | Partial RiskGate and DecisionDisciplineGate; domain-specific disclosure and authority pending G-03 and reviewed policy |
| Supported preparation/execution | Partial strategy registry and execution-disabled tests; versioned action capability contract and approval/reconciliation missing |

Core identity, lifecycle, dedup, audit, expiry, authorization, reconciliation and alerts remain separately evidenced; no blanket completeness claim. No exclusions approved. Existing scoped tests cited in ACCEPTANCE_TEST_MATRIX: OpportunityQualificationServiceTest 23f02c4c3a0c824dc2d6f69fe56b4d7a796111a3; FinancingInvestmentArbitrageStrategyTest afbbd33af0f80e8a4b3fa65c1545d51e56d0939a; DatedArbitrageComparatorTest c7701a272a5fd16478f9b4ea8487e7dda6ed6a11; TradingFoundationTest 804db5d5daf6cb22acdb791da7aa2bed18da2c1e. Historical scoped evidence only. Guardian findings confirmed by static read of OpportunityQualificationService 1d1ec8366c9d76efeb864d2f657ffb824662d1c8: caller flags and scalar order are review-only, not universal comparator. No actual impact or live action demonstrated.

## Next implementation acceptance

Propose a separate internal versioned OpportunityDefinition/DomainPlugin and typed OutcomeEstimate contract, no changes to legacy helper output until consumer audit and contract review. Synthetic non-investment domain (generic energy-efficiency proposal versus unchanged process) proves no fixed asset list or goal dependency. Cases: unlike currency/horizon/baseline/outcome dimension incomparable (no fallback ranking); unknown vs zero; explicit nonmonetary tradeoffs; incomplete dated repayments/terminal positions; conflicting/expired/withdrawn evidence; scenario range; authenticated rather than caller flags; no external action from qualification; changed version invalidates approval; replay and rollback; independent risk checks and paper-only path. No new thresholds, weights, defaults or authority adopted. P2/P3/P5/P6 review respective dependencies, P0.11 independent semantic acceptance. Guardian asked to supply exact C05 subtask definition locator if available; map UO labels to canonical subtasks only after verified. #40 existing parent; retain #12/#25/#30 and #14/#16.

## Cycle 45 overlay — #43 typed informational slice

Internal v1 candidate under FinancialPlanning/Opportunities: OpportunityDefinition (arbitrary domain, revision and declared digests, availability/horizon), DomainPlugin (typed declared estimate contract), OutcomeDimension (metric/unit/currency/scale/direction/method/scenario), OutcomeEstimate (signed exact scaled integer range or unknown; compare one dimension only, explicit incomparable/unknown/overlap/point equality/disjoint declared range). Comparison requires equal baseline and scope digests, horizon and as-of; no universal score, FX conversion, user weighting, approval or execution. Digests are declarations, not authenticated provenance; scenario ranges do not imply probabilities. No plugin dispatch, public API, persistence or legacy helper replacement; no security sandbox. The eventual producer must supply independently verified baseline, scope, outcome method, evidence and eligibility; different declared identities may not be treated as trusted merely because strings match. No cross-domain aggregate ranking. Existing UO-02/04/05 now have an isolated typed candidate, not full stage completion. #44 separately scheduled for evidence-bound backtest, no modification yet. Individual .01–.24 definitions still unlocated. Tests use synthetic process-efficiency domain and unlike outcomes, chronology, unknown/zero, overlap and disjoint direction; exact CI and independent QA pending.

## Cycle 46 overlay — #44 declared temporal backtest

Existing simulator explicitly diagnostic, no constant positive evidence flags; RiskGate::assess ordinary order path unchanged, diagnostic method reports simulation_allowed only and risk_gate_authorized=false. New DeclaredBacktestSnapshot verifies declared source/instrument/revision, chronological bar timestamps, separate recorded cutoff, chained prefix digest, signal cutoff and declared expiry; rejects inconsistent/missing evidence before simulation. This is not a trusted acquisition, actual point-in-time proof or verified signal-generation path. Exact prefix digest is not a signature, declared historical knowledge may be recorded later, retrospective opening fill not executable quote. No new freshness policy or authorization, no legacy fill behavior change. UO-03/04 and #44 partial; authenticated data and causality, numeric bounds, point-in-time instrument eligibility, independent QA and P6 integration pending.

## Cycle 47 overlay — #44 exact arithmetic

RiskGate uses quotient/remainder basis-point floor and compares remaining capacity rather than overflowing sum. DailyBarBacktester uses checked integer cents, safe budget subtraction and rejects negative cash or unrepresentable gross/equity; no float/saturation/partial result. Trend strategy compares exact rational means with bounded remainder products (windows <=1000 unchanged), no future bar access. Five authored regression methods; prior temporal diagnostic tests executed and passed; new arithmetic CI pending. UO-04 remains partial, no verified market data, actual signal causality or execution authority.

## Cycle 48 overlay — #44 prefix-only generation

Incremental moving-average generator consumes ordered closes, yields a decision before requesting the next price, retains bounded window and exact mean arithmetic. GeneratedTrendBacktest validates complete explicit cutoff/expiry schedule and declared prefix, computes its own signals, excludes final bar from signal generation, binds versioned run input digest. No external signal acceptance in this path, no authenticated provenance, no actual historical trusted clock, no order authority. Three authored regression methods (stream consumption and prefix invariance, replay/future mutation, invalid schedule). UO-04 remains partial pending exact CI, independent review and trusted data/integration.

## Cycle 49 overlay — #44 versioned strategy contract

Closed exact-version strategy registry and shared diagnostic runner, canonical typed parameters, explicit warmup index, consumed-close count and complete yield sequence checks. Moving-average algorithm and inert cash baseline share schedule, snapshot, RiskGate and next-open simulation; v2 digest binds engine version and canonical parameters, v1 wrapper preserves existing receipt format. Three authored tests; exact CI and independent QA pending. No arbitrary unreviewed plugins, dynamic execution, source authentication, financial qualification or action authority; UO-04 remains partial.

## Cycle 50 overlay — #44 diagnostic performance

Separate evaluator consumes internally generated run, replays exact fills/equity and calculates net P&L, realized and unrealized split, paid commissions, close-only drawdown and exposure, return and nominal unremunerated cash benchmark. Ratios exact numerator/denominator strings, undefined denominator null, input and metrics digest; existing run receipt v1/v2 unchanged. No annualization, intraday risk, tax/corporate actions or future exit fee, no financial authority. Four authored tests, exact CI and independent QA pending. UO-04 remains partial.

## Cycle 51 overlay — #44 bounded sensitivity

Internal versioned scenario batch, explicit fee/parameters/persistent price shock and full temporal schedule, synthetic lineage on transformed copies, exact integer floor and fail-closed invalid/overflow. Baseline and scenario evaluation digests, canonical ordering, no probability/ranking/automatic selection or authority. Three authored tests, exact CI pending. UO-04 remains partial; out-of-sample, trusted provenance, execution realism and integration/independent review remain.

## Cycle 52 overlay — #44 chronological holdout

Calibration-only fixed configuration receipt and recomputed digest before evaluating a separate later period. Exact version/parameters/capital/fees/policy pinned, declared freeze precedes holdout, source/instrument and ordered bar checks, full schedules, independent cold starts and warmup. No optimizer, authenticated freeze, proof of unseen human data or statistical robustness, no direct ranking across periods. Three authored test methods, exact CI pending. UO-04 remains partial, walk-forward and trusted source/integration/review remain.

Full warmup schedule digest pinned and declared prefix recorded time required by each decision cutoff; no clock authentication.

## Cycle 53 overlay — #44 rolling fixed-configuration holdouts

Bounded rolling window evaluator reuses fixed calibration receipts, explicit ordered declared freezes/evaluation cutoffs, complete nonoverlapping holdouts and full schedule digest including unused boundary slots. Independent flat phase starts, positive/negative/flat counts and min/max P&L only; no aggregate equity, optimization or statistical independence claim. Three authored tests, exact CI pending. UO-04 remains partial. #47 legacy valuation intake documented separately; no authority or activation.

## Cycle 59 overlay — #43 explicit internal dispatcher

New DeclaredOpportunityDispatcher accepts explicitly constructed trusted DomainPlugin instances with exact domain/version registration (max 64, duplicate or mismatch rejects). No class-name loading, remote call, fallback version, or invocation outside declared availability. Requires the returned definition/dimension be the same immutable input objects and the same as-of instant; mismatch/failure/unknown becomes fixed held reason and null range. Valid estimates serialize signed scaled integers as strings; canonical input includes all definition/dimension fields, declared evidence digests in supplied order (plugins see that order), exact plugin version and UTC instant, result digest binds output and false authority flags. Plugin version is a composition label, not a code signature. The dispatcher is not a sandbox, cannot guarantee deterministic/side-effect-free plugin execution or process containment, does not authenticate evidence, verify eligibility or grant qualification. No public API, dynamic plugin registry, persistence, alert or action. Four authored synthetic unit methods, exact CI pending. UO-01/02/04 partial, still no full discovery/normalization/lifecycle. Existing domain v1 objects unchanged. #47 P2 test confirms no canonical historical binding, persistence remains blocked R47-1..4.

## Cycle 60 overlay — #43 declared lifecycle and revision-pinned evaluation

Pure internal DeclaredOpportunityEvent/DeclaredOpportunityHistory: supplied single owner/domain/opportunity stream, explicit event sequence and unique revision identity, exact event replay deduplication (including nonconsecutive repeats), conflict/gap/mixed scope rejection, ordered effective/known/recorded instants and three cutoffs. Latest eligible event only; expired or withdrawn latest cannot fall back to older terms. Explicit re-declaration with new revision is a proposed technical representation, not approved availability/eligibility policy. Dispatch only against exact selected event fingerprint and available definition; current mismatch, missing, expired or withdrawn never invokes plugin. All results held, no source/clock/completeness/authentication or action authority. Bounds 256 supplied events including replays, event digest binds full definition/evidence order; no economic equivalence deduplication, persistence or concurrent write guarantees, no alert/execution. Four synthetic unit methods authored, exact CI pending. UO-01/02/03/04 partial, independent review and P5/P6 integration remain.

## Cycle 61 — internal durable receipt metadata candidate

PostgreSQL declared_opportunity_receipts stores only owner FK, opaque stream/event/revision digests, sequence, state, temporal metadata and event fingerprint (asserted, not authenticated). No definitions, financial values, free text, raw provider data or evidence payload. SQL guards owner lock, sequential <=256 insert, unique event/revision keys, finite dates and chronology, database-assigned receipt clock, append-only updates/deletes/truncate, existing owner cascade pattern and nonempty rollback refusal. Metadata reader uses a single scoped query and separate effective/knowledge/database-recorded cutoffs, no fallback after expiry/withdrawal; held only. This is not a full immutable event store, source identity proof, commit visibility proof, idempotent command replay or authorization. No application write service, route, notification, provider, approval or action. Direct SQL fixture tests only; three authored feature methods, exact CI pending. P5/P6 review required before encrypted event storage and trusted producer/writer, lock order, owner erasure, concurrency, receipt digest verification and exact replay; do not activate. Existing pure dispatcher/history unchanged.

## Cycle 62 — migration regression and independent receipt races

Exact a3f4775 Backend 46537686958/job 142267872875 actual checkout FAILURE 20 failed/616 passed/4806 assertions/one notice; all three DeclaredOpportunityReceiptTest methods PASS. Twenty other tests fail on migration replay SQLSTATE 42723: migrate:fresh table reset leaves standalone p4_guard_opportunity_receipt function. Align creation with existing CREATE OR REPLACE FUNCTION pattern, unchanged guard body; lock table before populated down check to prevent concurrent insert/rollback race. New isolated synthetic schema test explicitly drops only empty receipt table, recreates with retained function, empty down/up, two independent PostgreSQL process schedules with pg_blocking_pids proof of parent blocking, commit conflict rejection vs rollback fresh peer, populated down refusal. Authored not executed, exact CI pending. Same-key conflicting direct SQL insert is not idempotent application replay; no writer, credentials, evidence payload or authorization. P3 independent static financial review #43 7295280925 consistent exact 2444251, formal QA open; #44 7295281578 static consistent exact 7d7497d, P2 temporal/semantic review pending.

## Cycle 64 — targeted post-rebuild guard proof

Orchestrator review 7295426876 identified missing explicit trigger inventory and denied mutations in the SAME rebuilt isolated schema. Extend DeclaredOpportunityReceiptConcurrencyTest existing method after reset/down/up and actual peer schedules: assert two enabled non-internal triggers, reject UPDATE/DELETE/TRUNCATE by exact SQLSTATE 23514, preserve both rows, then test populated rollback. Authored, exact CI pending. No new runtime or guard changes, no authorization, erasure or whole #43 acceptance.
