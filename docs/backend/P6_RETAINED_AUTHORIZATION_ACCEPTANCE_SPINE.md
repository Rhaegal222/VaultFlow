# P6 — retained authorization shared acceptance spine S1-S6

Status: held design cross-reference, not new authorization or integrated test execution. COORD10 #26 7295358599, P2 7295335534, P5 7295355950. All seven RA and seven MA criteria remain open. No source transfer until #14/#16 disposition and exact reviewed integration window.

## Pinned evidence (not a combined candidate)

- P2 a170935da7405467184fe83e468da5c4e7fdc45f: P2_RETAINED_AUTHORIZATION_INTEGRATION.md a01f99b472930fcf21021a4eec235f80a379209b; producer reported Backend 46538052767/job 142269134200 538/4693, #29 7295364660. Existing private split, ambient transaction/savepoint/retry wrapper remains. Exact joint lock/guard proof absent.
- P3 91c5a857b15d56d457cf604a633e0113261cbaae: P3_RETAINED_MANUAL_INGRESS_INTEGRATION.md 8b667c0b9c99f4363cc5f0fd6ebaee11759e7d47; private caller-owned persistence, no real guard binding. Design pin not latest implementation. MA-01–07 distinct from RA.
- P5 5b73be8e8352fd6f3632d7c925225b54a60bdcb7: P5_RANGE_AND_RETAINED_INGRESS_REVIEW.md ffc24196cd656a05a0335e7d46ff2507a75b9b9d; P5_RETAINED_MUTATION_AUTHORIZATION.md 23f5e1bd288bec4dc1985f974542270b823b5209 tree observed. Prior unbound guard 0f54eea reported 591/5484, actual domain natural expiry not established. P5 design linearization accepted as held compatibility only.
- P6 208bc7553f8c68f667f622dd7c8949d023dbdc45: C73 transfer internal existing port separate, no retained guard. Prior CI 529/4364. #6 scoped transfer not RA/MA proof.

## Shared spine

| Spine | RA | MA | Missing integrated assertions / acceptance |
|---|---|---|---|
| S1 physical connection and single outer transaction | RA-01,06 | MA-01,06 | Same PG17 backend PID and default/model/token connection, READ COMMITTED, level one, attempts=1; reject ambient/nested, wrong connection/isolation. No hidden savepoint or whole-command retry. Deferred failure aborts all. |
| S2 ordered domain locks | RA-01,02 | MA-01,02 | P2 sorted full bank/payroll document union then owner then guard family/token then accounts; re-read exact union while owner held, deny expansion before persistence. P3 manual owner/family/token then sorted accounts, no document expansion. Peer graph import/payroll/reprocess both orders (RA); actual account peer and CAS (MA). Assert pg_blocking_pids, lock probes, unrelated owner progress. |
| S3 current credential and domain checks | RA-03,04,05,06 | MA-02,03,05,06 | Trusted request-bound original access bearer only, role/abilities, initial guard and after blocking locks just before mutation or replay, final same-context guard before callback return. No persisted grant. RA exact V2 real validator, correction pair and affirmative nonposting evidence. MA opening/deposit/withdrawal/SET/transfer, currency and closed period rejection. |
| S4 expiry and rollback | RA-03,05,06 | MA-05,06 | Natural short-lived synthetic access credential provisioned before race; actual peer lock blocker plus persisted expiry passes by real clock, no expiry edit, release, deny fresh/replay. Controlled clock after private persistence before final guard, full rollback. Assert no receipt ID leakage, no persisted auth context. |
| S5 serialized auth transitions | RA-03,05 | MA-04,03 | Revoke/rotate/recover actual peer orders for fresh and replay; retained owner/family/token locks and unrelated owner progress, no changes when denied. Distinct domain row probes, not reused unbound guard tests. |
| S6 commit and replay | RA-04,05,06,07 | MA-02,03,06,07 | Same receipt identity exact replay; changed digest/version/foreign denial, no duplicate; RA historical replay after source invalidation only with current auth and correct command. MA exact UUID and cross-session policy review. Actual FK/deferred and injected commit failures, no success before commit, no post-commit denial misreporting committed operation; explicit current-authorized replay after lost response only. |

RA-07/MA-07 are cross-cutting release proofs: exact combined SHA, real PG17 peers, privacy push and coherent PR CI, competent independent reviews and #14/#16 disposition. No client auto-retry, public issuer, legacy cutover or binding. All S1-S6 are design aligned, integrated execution OPEN. Shared fixtures may be reused only when same exact integrated scope is proved. Domain cases remain independently asserted.

Temporal boundary: final successful guard evaluation is time linearization, not guaranteed validity at arbitrary later wall-clock time; auth transitions serialized through commit. P2/P3/P5 agree design; P6 records compatibility with existing proposal, not owner policy or formal security approval.

Next P2/P3 provide exact peer fixtures and strict outer entry proof, P5 retained guard and expiry review; P6 re-pin and coordinate single candidate only after gates. No production code change, tests executed, or new issue for this matrix.
