# GUARD-11 — Projection integration batch B01 (candidate manifest)

Status: PROPOSED / BLOCKED / NOT ACTIVE, cycle 13, 2026-11-30. This is a read-only exact-path selection, not a merged candidate or approval to bypass historical checks. No source tree or reference was transferred across branches.

## Pins and eligibility

- Destination shared: cc554840dad1d525ff9ef643cd50f0eaa1de068c; changed five unrelated P2 contract/proof paths since prior tested shared 7fbcf44eb32df1332d254ac5a56a6135bc1b5342 (514/4095 actual Backend 46525888681/job 142226684816). New exact Backend 46526443439 pending. Re-pin before action.
- P4 producer: 7c467013f230d62895da75e2a62df51751d8ecd8; exact Backend 46526396836 pending at observation; actual PR privacy 46526406368/job 142228479558 checked out merge c84156ed then rejected parent mismatch=1, exit 2. All ten selected blobs equal historical bd2ea168559b093bbd1cd688f11b7ccd709b9737 (573/8875; scoped storage/aggregate QA only, #33 7292596971/7292715458), not whole acceptance.
- P6 producer: 13175ff56a59c6a0d33fbb91c1501aec0b27bc8a; exact Backend 46526168401/job 142227656748 PASS 517/4200, one notice; source HTTP 6efe0e82530f906e52ea2b4e5a79ccb876860fc7 actual Backend 46525901746/job 142226733439 PASS 517/4200, privacy 46525901808/job 142226733394 zero flags. Seven selected files. Independent review of new ORM/HTTP adapter pending; prior primitive scoped acceptances retained.
- Complete nontruncated tree maps, no selected path collisions and no changed target among the selected paths from 7fbcf44 to cc55484. 17 paths: 12 additions, 5 replacements. All mode 100644. No workflow, route registration, deployment, legacy history, unrelated market/fiscal/trading code or progress files selected. The P4 controller is included as a dependency for existing boundary tests; it does not yet invoke P6 admission. This manifest alone must never be treated as a route-ready release.

## Exact path allowlist

Paths relative to repository root. ABSENT means expected no prior tree entry. Every source blob and destination expected blob must be checked again against exact selected commits before any candidate construction.

| Path | Source | Expected destination blob | Proposed source blob |
|---|---|---|---|
| `vaultflow_backend/app/Http/Controllers/Api/V1/FinancialGoalController.php` | P4 | `522e465f0c9f1b62c021c2bfb5d276e5ec256c21` | `baa9a8679e92872130620654f41adfc893e8ea4a` |
| `vaultflow_backend/app/Http/Requests/Goals/StoreGoalScenarioRequest.php` | P4 | `a31d54808f59e6807423406d906677eb9d1d6c3a` | `a1d9e6a289f80f5e8c94e26ab4a3ab020cb9f4f4` |
| `vaultflow_backend/app/Http/Requests/Goals/UpdateGoalScenarioRequest.php` | P4 | `8708e5e46258b099df0c3a2636bff02f282ca3c0` | `602015937295c56e28e26e54980f22d8111f181a` |
| `vaultflow_backend/app/Services/GoalProjectionService.php` | P4 | `ead9da48a9e31422d2969e796f5e928064109c42` | `b1c8085cefb6e4ea39af065060392620b342a33b` |
| `vaultflow_backend/app/Services/GoalScenarioService.php` | P4 | `bfa6a5a5c3581551d0b8986df66427ce067632d1` | `c89232232a921c8f83a08560e9f7bce80211b46d` |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/ExactJsonNumber.php` | P4 | `ABSENT` | `7388d4c6aebc3979a8caa171464629170f261951` |
| `vaultflow_backend/app/Services/FinancialPlanning/MarketData/ExactProviderJsonDecoder.php` | P4 | `ABSENT` | `0e33ece25f92c8352163143c70678798217c48f2` |
| `vaultflow_backend/database/migrations/2026_11_30_233100_bound_goal_scenario_flow_payloads.php` | P4 | `ABSENT` | `10d2325faac429665138ccb736986c1e30d0b782` |
| `vaultflow_backend/tests/Feature/GoalProjectionBoundaryTest.php` | P4 | `ABSENT` | `7e240c791249d23c1b1f213588c3a3f533564bc8` |
| `vaultflow_backend/tests/Unit/ExactProviderJsonDecoderTest.php` | P4 | `ABSENT` | `0641f695026a04310b4c492c92f8cbdda77b2e96` |
| `vaultflow_backend/app/Services/Infrastructure/AdmittedGoalProjection.php` | P6 | `ABSENT` | `d98edaaf2ec3453bcc01c5394ab084ca87101b4c` |
| `vaultflow_backend/app/Services/Infrastructure/ProjectionAdmission.php` | P6 | `ABSENT` | `de282911656c4a7f39cc6e2a2c4b3dfcae06b5f2` |
| `vaultflow_backend/tests/Feature/P6AdmittedGoalProjectionTest.php` | P6 | `ABSENT` | `179f53104db71176acb9c5db297825bc829d8b74` |
| `vaultflow_backend/tests/Feature/P6LaravelProjectionAdmissionTest.php` | P6 | `ABSENT` | `ac2a021d8f376ebd2be9be75acb82a155c406257` |
| `vaultflow_backend/tests/Feature/P6ProjectionAdmissionProcessTest.php` | P6 | `ABSENT` | `33d10090f7dd6effd8102dbb6e911602bb863da7` |
| `vaultflow_backend/tests/Feature/P6ProjectionAdmissionTest.php` | P6 | `ABSENT` | `7fc4acf32b6086a468a635f42e599e92b4d6ca8c` |
| `vaultflow_backend/tests/Support/projection_admission_worker.php` | P6 | `ABSENT` | `2dbd7288c6a17f4b359508ebb1a8a5d41d3ff38a` |

## Acceptance and sequence

1. P4 ACK selected ten files and exact source dependency closure, including migration lifecycle and JSON decoder. P5 independently review P6 ORM/HTTP 39ced1d and 6efe0e8, status/header semantics and exact tests. P6 coordinates integration; no self-QA. Orchestrator confirms exact target and bounded window; P2/P3/P5 acknowledge no conflicting target writes during an agreed window only.
2. Before any cross-ref candidate, resolve #14 coherent real PR ordered parents and #16 security disposition under D16-D. Source scans and absence of gitlinks are not historical clearance. No wider-history refs, new diagnostic refs, guard edits or cross-ref copy as a way to evade history review.
3. Only after explicit eligibility and coordination, construct reviewed narrow candidate on authorized existing workflow. Compare entire resulting tree to destination plus allowlist and any separately reviewed integration-only changes. No unexpected additions/deletions/modes, no implicit inclusion of unrelated commits; preserve provenance and intended commit history. Requalify if target, source or policy moves.
4. Exact PG17/PHP8.4 CI: existing GoalProjectionBoundaryTest, ExactProviderJsonDecoderTest, P6ProjectionAdmissionTest, P6ProjectionAdmissionProcessTest, P6LaravelProjectionAdmissionTest, P6AdmittedGoalProjectionTest; require positive bounded P4 engine path (not legacy conditional branch), exact minor-unit/unknown direction, bytes and denial tests. Fresh database migrate and reversible synthetic incompatible legacy payload rejection, no real data modification. Existing P4 controller still lacks admission: separately reviewed route binding must authenticate, reread owner under same named session, enforce trusted generation and limits, ensure no fallback; HTTP 200/403/404/422/503/500 and no-store/no raw diagnostics, plus client compatibility review. No production capacity invented. Verify ingress URI/body, namespaces, mixed-generation admission, timeout/worker termination, real resource budget and CRUD residuals before release.
5. Require actual push and coherent PR Backend and privacy checks, exact introduced-history and endpoint evidence and independent acceptance before promotion. On failure stop, preserve destination, fix on owner ref, re-pin. Do not force/reset/rewrite, weaken checks, deploy, or promote merely because this allowlist is clean. No approval of a financial policy.

Related #14/#16/#33/#40; #29 and #26/#36/#45 are separately sequenced. B01 is a proposed limited batch, not a frozen window or existing merge commit.
