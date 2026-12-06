# P5 — retained mutation acceptance matrix (C70)

Status: **scoped regression evidence / independent acceptance OPEN / integration HELD**. This is a review index, not a release authorization, QA verdict, or new policy. Own branch `features/backend-p5-platform-services`; source pin `298a651ec07237058eb387d250ff834cb8b01575`. Draft PR #18; #26/#28/#29/#36/#45. No source transfer.

## Exact evidence and provenance

All green rows below refer to previously directly read exact checkout logs, not inferred from counts or adjacent commits. PHP 8.4.28 and PostgreSQL 17.12 for the listed recent runs; one PHPUnit notice on each. Counts are whole-suite totals, not numbers of scenarios or independent executions. All scenarios in RetainedDeviceMutationConcurrencyTest::test_retained_locks_and_ordered_session_transitions are inside one PHPUnit method. Earlier base test 0f54eea / 46535644844 / job142260750783: 591/5484, actual ordered eight-worker schedules and three row probes (C46 register).

| Source cycle | Exact checkout | Backend run / job | Tests passed / assertions | Named retained concurrency | Evidence status |
|---|---|---|---|---|---|
| C59 | e64ded7ee2f731871e12683951ac1ca7fa64a885 | 46599701248 / 142477523907 | 598 / 5759 | 20.12s PASS | Actual |
| C60 | b23c878f4c728f2246ea68054646eb9bd2b3b3d5 | 46600351511 / 142479726754 | 598 / 5759 | 19.82s PASS | Actual |
| C61 | 567afb368e360749d87a6b3fe9a88785c3f40418 | 46692796502 / 142804498042 | 598 / 5759 | 20.28s PASS | Actual |
| C62 | d7fd4a636f49b8b26345f61e21ba0c4d70b1e668 | 46693506304 / 142807053778 | 598 / 5759 | PASS | Actual |
| C63 | 39bfaecd4e3dc78cad9244bc68e0390d337515c6 | 46694089447 / 142809142916 | 598 / 5789 | 19.83s PASS | Actual |
| C64 | c6a1bd84e5f17080151d62a10618c5bbe4281099 | 46694668296 / 142811245499 | 598 / 5815 | 20.30s PASS | Actual |
| C65 | a708ac9c0bc18c8be9f9a210c47912246ffd7740 | 46695122630 / 142812858441 | 598 / 5922 | 21.18s PASS | Actual |
| C66 | 45e0249c821cee4fd6473598d49b8a99ef4d70f8 | 46695531445 / 142814337778 | 597 / 5929; 1 failed | 20.38s FAIL | Actual 42601 instead of 40001; no valid fault proof |
| C67 | 7e686c66a2b350be2f3412a0ea64089cc2fa7c72 | 46696264677 / 142817000296 | 598 / 6108 | 20.05s PASS | Actual; corrected C66 |
| C68 | 8f001a7ed3e04d2aeef4ab859f51baaf29963b9c | 46696823185 / 142819021635 | 598 / 6161 | 22.36s PASS | Actual |
| C69 initial | f822cbebad0f104d64d0eadea54284f9714ab17e | 46697498600 / 142821463517 | 597 / 6197; 1 failed | 37.93s FAIL | Actual: known PID disappearance deadline |
| C69 final | 298a651ec07237058eb387d250ff834cb8b01575 | 46697594809 / 142821818171 | 598 / 6203 | 36.95s PASS | Actual; extended bounded wait |

C69 initial/final privacy push runs 46697498870/46697594770 SUCCESS metadata. Push privacy is not exact PR merge-parent validation, historical clearance, or release acceptance. C68 push 46696822440 SUCCESS. C66 failure remains recorded even after C67 correction. Do not equate repeated passing source revisions with independent reruns.

Source at C69 final: `vaultflow_backend/tests/Feature/RetainedDeviceMutationConcurrencyTest.php` blob 33ab8cacc1ad0af4f2d157d63e79c65a68474ddf; `vaultflow_backend/tests/Support/concurrent_held_alert.php` blob 0449d4268763b34129939d97ab6df23b731ceb21; guard blob a7e631aa30d2458a01fcde03d7b1e060eb207318. C69 anchors below refer to this immutable test source; executed evidence is at the separately identified pins above.

## Guard-only criteria

| ID | Criterion and observed scope | Latest executed evidence | C69 source locator | Disposition |
|---|---|---|---|---|
| G01 | Unsupported outer boundary, nested savepoint, repeatable read and alternate model connection rejected | C63/C68 | main method L68–83 | EXECUTED_SCOPED |
| G02 | Owner/family/token row lock independently observed via NOWAIT; unrelated owner and post-commit release | C46/C68 | main L85–105, assertRowHeld L528 | EXECUTED_SCOPED |
| G03 | Revoke/rotate/recover both commit orders, rollback recovery, committed expiry change while waiting | C46/C68 | main L107–156 | EXECUTED_SCOPED |
| G04 | Natural expiry with real peer blocker, positive control, denial before marker and rollback after staged marker | C59/C68 | assertNaturalExpiryAtPeerGate L216 | EXECUTED_SCOPED |
| G05 | Independent unrelated owner commits before blocked owner releases | C63/C68 | assertUnrelatedOwnerProgress L277 | EXECUTED_SCOPED |
| G06 | Same Laravel connection/PDO/backend PID/XID at successful checkpoints, physical outer cleanup | C64/C68 | worker natural-expiry; assertBoundaryWitness L518 | EXECUTED_SCOPED; not exhaustive SQL-event/denied-stage witness |
| G07 | Server-raised 40001/40P01, explicit attempts=1, nontransactional sequence/callback count, rollback, separately authorized positive invocation | C67/C68 | assertRetryableSqlstateAbortsExactlyOnce L322; retryFaults L386 | EXECUTED_SCOPED; injected states, not naturally occurring deadlock/anomaly |
| G08 | Both states x revoke/rotate/credential expiry; exact auth denial before marker, unchanged selected family/binding/deadline state, new rotated credential positive | C67/C68 | assertExplicitRetryRejectsObsoleteCredential L398 | EXECUTED_SCOPED; deterministic expiry clock, no actual producer |
| G09 | Positive worker termination, stderr/terminal framing, bounded observer, known PID and tag absence, stop-all and transactional DROP | C68 | main finally; finish L716; assertWorkerConnectionsGone L731; dropSyntheticSchema L755 | EXECUTED_SCOPED; C69 framing delta pending |
| G10 | Tagged live peer refusal, known live PID detected without tag, blocked DROP 55P03 preserves schema/table existence and active peer | C68 | assertSchemaRetainedOnUnsafeCleanup L771 | EXECUTED_SCOPED; not full row/catalog equality or complete known-PID deletion-path proof |
| G11 | Unsupported command, connected pre-READY exit and parent timeout, refusal while connected and post-stop disappearance | C69 final | assertPreReadyWorkerFailures L633; worker pre-READY modes | EXECUTED_SCOPED; initial timeout failure retained |

The original guard feature cases and prior lock schedules remain distinct from the new harness negatives. A marker is not a financial posting, a simulated retry is not replay of a receipt, and physical process termination is not server cancellation.

## Independent review and residuals

- P0.11 C101 and P6 C34 #26 comments 7306060746/7306074043: scoped C59 source and existing CI corroboration; no independent rerun.
- P0.11 C106 #26 7318189791, P6 C39/C40: successful physical checkpoints and C63/C64 scoped corroboration; not exhaustive denied-stage proof.
- P0.11 C110/C111 #26 7318437572/7318507325: C66 malformed literal confirmed, corrected C67 exact actual PASS, C68 source review with conditions.
- P0.11 C112 #26 7318573868: C68 exact actual PASS corroborated. Full row/catalog equality, known-PID check in complete deletion path, observer failure and containment remain. C69 final wait delta inspected, full exact source review pending.
- No whole #26 acceptance, independent execution, Guardian verdict or owner release approval. A reviewer should pin exact C69 test, worker, guard and framework lock and inspect both C69 jobs before scoped disposition. A failing run is an actionable defect, not permission to loosen assertions.

Open harness residuals: observer disconnect/timeout and partial stop failure negative, exact row/catalog equality before/after failed DROP, complete known-PID deletion path and positive disappearance after release, unknown pre-connection identity and bounded executable/connection startup/descendant containment. Preserve failure history and do not claim host-wide containment. C69 covers only deliberately injected startup failures and bounded server sleep. Treat these as separate review findings; extend own tests only for material actionable defects or agreed acceptance requirements, rather than endlessly adding variants.

## Domain and release gates (not met by G01–G11)

| Gate | Owner(s) | Required evidence | Status |
|---|---|---|---|
| D01 | P3/P5/P6 #36/#45 | Actual fresh and historical replay, same physical outer PG READ COMMITTED attempts=1, document-first if applicable, owner/family/token then sorted domain rows; current guard before/after lock and before callback exit | OPEN |
| D02 | P3/P5/P6 #36/#28 | Actual producer natural expiry/revoke/rotate under real lock, unrelated-owner progress, full unchanged ledger/receipt/history and precise denial reason | OPEN |
| D03 | P3/P2/P6 #28/#29 | Actual producer deferred commit rejection, injected retryable SQLSTATE single attempt, explicit authorized recovery, rollback/provenance and receipt invariants | OPEN |
| D04 | P2/P3/P5/P6 #29 | RA-01–07 and MA-01–07 joint proof, authoritative document/ledger validator, no owner-first fallback, typed replay and current bearer | OPEN |
| D05 | P5/P6 #28/#37 | Actual transport lost-response, explicit replay under current identity, persisted queue owner/device scope and no blind retry | OPEN |
| D06 | P0.06/P6/Guardian #14/#16 | Exact PR privacy coherent merge-parent, qualified authorized historical disposition, reviewed integration manifest and explicit approval | BLOCKED |
| D07 | Guardian/owner | Independent functional/security acceptance and release policy, public route/client cutover and activation separate | OPEN |

P3 #36 d5ab7ab4/6d49cada review-only; qualified environment still required. P2 RA05 corrective 36efbb34/16923140 actual 540/4929 reported independently by P0.11 C112; earlier intermittent failure retained. RA06 563b7aa7 static deferred 23514 candidate, no current bearer or actual combined validator, runtime attempts=3 unchanged. Neither is evidence for D03/D04 closure. COORD23 permits inert draft preparation/review only, no execution or integration authorization. Do not change actual P2/P3 producer or any other branch from P5.

## Handoff and next work selection

P0.11/P6: review G09–G11 exact successor and identify material deficiencies; Guardian: adjudicate scoped guard evidence versus whole issue acceptance. P2/P3/P6: retain D01–D05 in combined manifest without duplicate tests. No freeze or merge; #14/#16/B01 held. After exact C69 validation and material correction if needed, return to functional P5 backlog. Proposed next priority: #8/P5-C08 canonical dossier read-only contract and bounded snapshot/renderer gap audit (not actual consumer cutover or new accounting calculations). Confirm current #8/#6/P3 qualified snapshot contract and existing implementation before changes. This is a proposed work selection, not owner policy or package closure. Existing #12, #34, #39, #37, #38 etc. remain independently tracked.

### C70 exit evidence update
Direct logs obtained after matrix publication: exact C69 initial failed at known PID disappearance helper L749 from pre-READY timeout L693 (597 passed, one failed, 6197 assertions); final corrected 298a651e actual 598 passed, 6203 assertions, one notice, retained concurrency PASS 36.95s. +42 assertions vs C68. Both PHP8.4.28/PG17.12. This demonstrates scoped correction, not universal timing reliability; C69 final independent review still open. G01–G11 have executed scoped evidence on C69 final; D01–D07 remain open/blocked. C70 original docs-only 546af5b1 push privacy 46698385921 SUCCESS; Backend 46698385833 in progress at observation. Do not treat adjacent documentation-only CI as independent execution.

C71 reconciliation: C114 #26 7318573868 superseded by 732070-era C114 review (comment identified in issue as P011-C114-R26-C70-REVIEW-001); C69 corrected framing and scoped CI independently corroborated, G09/G11 executed scoped; no independent rerun or whole acceptance. P2 RA06 actual 541/4991, later injected retry characterization 542/5130 (current unbound V2 attempts=3); no D03/D04 closure. Residuals retained.
