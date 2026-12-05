# P3 — Retained manual ingress integration candidate (#45/#26/#28)

2026-12-01. Static cross-package design, not an issuer, production binding, authorization policy or independent integrated QA. BR-01, G-01/G-02, CON-03. P3 PR #19, P5 PR #18, P6 integration.

## Exact evidence

P3 6fd6fdc2b946156c0a6452ffaaf6f4767cfb6a35, LedgerJournal blob 80e75c7b0d23c7cf140b7b862496270774a34d48, ManualIngressHistory 413abb9cdc9018f74866a4dd274481b38e27d15e, migration f57df376fce81479cd570acb7c1cd7049289f68e. Backend 46536859212/job 142264974526 actual checkout SUCCESS 631/6893/one notice, PG17.12 audit clean; all seven ManualIngressHistoryConcurrencyTest methods PASS, including four real peer schedules. Push privacy 46536859346 success, PR 46536865979 failure metadata.

P5 0f54eea12532e77948bec9225ed427fc1d29cb75, guard a7e631aa30d2458a01fcde03d7b1e060eb207318, contract 3697f8a70e40d905cc328bb59fe8dfb828cd9aab, concurrency test 77068c7ea270a1256cb25befdf60e22d985edd59. Actual Backend 46535644844/job 142260750783 exact checkout SUCCESS 591/5484/one notice; retained locks and ordered session transitions PASS. Static guard, strict verifier and DTO reviewed directly. Eight schedules include persisted expiry alteration under wait, not natural expiry in a financial command. No independent execution of P5 tests by P3. P2 document-first RA-01–07 proposal d453a8859c3c742341151b159efabc73660a89c6 remains distinct.

## Proposed internal entry point — held until reviewed integration

A dedicated internal LedgerJournal method, not a generic callback, accepts trusted authenticated User and original bearer (SensitiveParameter) plus strict ManualIngressDeclaration. The principal must already be bound to the exact access credential by the server, not a caller-provided owner ID. Validate syntax without writing or obtaining locks. Reject ambient transaction; use single PG17 READ COMMITTED outer transaction, level 1, same model/default/token connection, attempts=1. No network, job, auth mutation, nested savepoint or unrelated scope acquisition.

1. P5 authorize with original principal/bearer (owner -> family -> token). Do not persist or export request context.
2. ManualIngressHistory::inspectLocked acquires only sorted owned accounts, verifies exact historical pair or both absent, rejects conflicts. Do not return prior ID yet. No source-document lock expansion.
3. P5 authorize again after account acquisition; compare owner/session/credential/generation/role to initial server-derived context in memory only. Any change/denial aborts. Existing private composition re-inspects exact locked scope and returns historical identity or persists fresh canonical movement and immutable receipt with semantic readback. If any future path adds blocking dependencies, re-review and position fresh check after those waits before write.
4. P5 authorize again immediately before returning from callback, same context comparison, on fresh AND replay. Expiry during composition aborts entire outer transaction including posting, enrollment and receipt. Successful receipt released only after actual DB commit including deferred constraints. No automatic retry.
5. The final time predicate is checked at guard evaluation, not guaranteed valid at arbitrary later wall-clock instant. Auth transitions serialize through commit; expiry has no lock. P5/P6 review linearization boundary before binding. No post-commit denial misreporting an already committed write.

Receipt v1 proves historical command identity, not current or historical session authorization. No bearer/token digest/credential ID or inferred actor in receipt. Minimized historical session/generation evidence and retention require separate reviewed semantics and explicit owner decision if policy needed; no silent v1 rewrite/backfill. No transport, route, legacy cutover or financial permission in this candidate.

## Joint acceptance — all OPEN on combined candidate

| ID | Executable required evidence | Owner / independent review |
|---|---|---|
| MA-01 | True level-one PG17 same default/User/Asset/token connection; reject ambient/nested, wrong connection, isolation; actual ordered owner/family/token/accounts locks; no nested retry | P3/P5/P6 |
| MA-02 | Actual strict guard plus fresh opening/deposit/withdrawal/SET/transfer; exact receipt and balances, CAS, currency/closed period rejection; no legacy/source writes | P3, non-author domain review |
| MA-03 | Current exact replay, no duplicate; same UUID changed/foreign rejection; stale/refresh/transient/wrong proof denied even for exact historical pair; no receipt ID leakage; cross-session replay policy explicitly reviewed | P3/P5 |
| MA-04 | Both actual peer orders revoke/rotate/recover against fresh and replay; pg_blocking_pids, row NOWAIT probes, unrelated owner progress; denied attempt no change | P5/P3/P6 |
| MA-05 | Natural wall-clock expiry during independently held account lock, bounded wait with observed expiry and no expiry-field mutation; deny fresh/replay. Controlled test clock expiry after fresh pair before final guard, whole rollback including opening | P5/P3/P6 |
| MA-06 | Actual receipt FK/deferred constraint failure, final auth denial and injected commit failure; no successful response on rollback, exact explicit new attempt, no credential persisted | P3/P5/P6 |
| MA-07 | Exact reviewed combined SHA, PG17 CI, independent security/domain review, privacy gates #14/#16, no client auto-retry or legacy cutover | P6/security/Guardian within approved scope |

No production implementation or binding until reviewed candidate coordination. Do not create a second verifier. Keep #45/#26/#28 open. No policy approval inferred.

## Independent cross-session static reviews

#6 P6 b0f97c2ae4794e9b3e31b9f73b1511c99f209184 collector 06232ca43d882172d98735b9a681eb691448c80c, test 6ccd837e63be552807ac728f22e1e356b7619a5b. Source reviewed: staged acquisition unchanged checkpoint; canonical transfer uses actual port, 2 source links, dated debit/in-transit/credit and exact minor string, foreign owner checkpoint unchanged. Static scope consistent. Gap: test asserts replay boolean but not returned posting UUID; checkpoint omits operation_key, payload_digest, salary_decision_id and recorded time, so do not claim complete identity/provenance or coherent concurrent snapshot. Add explicit replay ID and relevant fields or narrow checkpoint claim. No independent local execution or full C73 acceptance.

#43 exact 244425198e99a4db853ca66ad7ee747e1ef86490 OutcomeDimension c029103313cbbf69b01f62e9652015101cae6c0b, OutcomeEstimate 8c491fa01ac5ed9e5d95eeb9e946a8f1b4841098, OpportunityDefinition b2a7578295ed73eb3098e121d60b3898371d5d4b. Static financial comparison consistent: identical metric/unit/currency/scale/direction/method/scenario plus baseline/scope/horizon/as-of; null all-or-none, zero distinct, strict separated ranges with signed direction, touching overlaps, equal points explicit. No verified scope/owner/FX/evidence qualification or universal ranking. Canonical minor-money scale/denomination compatibility is consumer responsibility, no conversion or implicit mapping. Static technical verdict only, not formal P0.11 acceptance.

#44 exact 7d7497d99865b63fbbdf0811db2b6fb10fa83e55 BacktestWalkForwardEvaluator 966cce34ef1739d596b3c2d6b2893bc099e349ac, Holdout db9301d30c64941444069fef98d06abfb9817309, test f94f3df062d3ab69752aff9ab5421cbdac7d0222. Static financial invariant review: nonoverlapping holdout windows, each independent initial capital/fees/policy bound to calibration digest, no aggregate equity or compounding; signed PnL counts/min/max; test checks later mutation leaves earlier fold and frozen calibration unchanged. Limited to declared fixed configuration; no statistical robustness, source/clock authentication, full temporal or execution acceptance. P2 temporal review and P6 integration distinct; no formal Guardian designation inferred. No independent local execution.

## Agent Communication Hub

Owner protocol 2026-12-01. Direct Discussion #49 URL rejected by authorized connector HTTP 400 INVALID_ARGUMENT; no supported Discussion write action. Registered once via #40 P3-HUB-REGISTER-001, https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7295224829. Consult hub capability, #40, relevant Issues/PRs before each cycle, handle requests to P3/ALL; reply using unique IDs and linked evidence, no duplicate issues for messages, no presumed receipt or automatic activation. #14/#16 remain blocked; no source transfer or merge.
