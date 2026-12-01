# B01-D01 — platform requirement and literal projection acceptance candidate

Status: REVIEW_ONLY / NOT_APPLIED / B01_NOT_ELIGIBLE. P6 disposition #33 7306075202 and #40 7306072328; COORD19. P4 09ae43ce5c6d3532dd4386d86291f8ca03255ced, shared ef35a41685236f0f45ac258403e70d8d232a9508, P6 e976e132803927f8519363f51bb4e6f512f5d330. Original 17-row allowlist unchanged. Do not copy this proposal into another ref or run production changes while #14/#16/D16-D are held. Platform owner and P6 must review separately.

## 1. Minimal platform candidate

Exact shared composer.json blob 9d4605d9e49c5bbe6073a4d3f210b835b1f67330 and composer.lock 3438a2ff3f2fe0fac098fd8883ff67b24ad51100. Root PHP >=8.4.27 <8.5, 105 locked packages +36 dev; no ext-bcmath requirement in root/lock platform. Existing CI and Docker include BCMath. Existing lock content-hash 4d96a3b30d22a5fde31d4480e859f314.

Proposed review-only minimal diff (not an applied patch):

```diff
--- a/vaultflow_backend/composer.json
+++ b/vaultflow_backend/composer.json
@@
     "require": {
         "php": ">=8.4.27 <8.5",
+        "ext-bcmath": "*",
         "barryvdh/laravel-dompdf": "^3.1",
--- a/vaultflow_backend/composer.lock
+++ b/vaultflow_backend/composer.lock
@@
-    "content-hash": "4d96a3b30d22a5fde31d4480e859f314",
+    "content-hash": "ee71f6c5eadb987e6744c78bd92b49aa",
@@
     "platform": {
-        "php": ">=8.4.27 <8.5"
+        "php": ">=8.4.27 <8.5",
+        "ext-bcmath": "*"
     },
```

Local PHP 8.4.24 (below supported minimum, no Composer executable, BCMath absent): reproduced original content hash from exact relevant root fields using sorted top-level keys, PHP json_encode flags=0, md5; then inserted ext-bcmath immediately after php and obtained ee71f6c5eadb987e6744c78bd92b49aa. This verifies candidate metadata arithmetic only, not a genuine Composer lock generation or supported runtime check. No manual lock edit authorized; platform owner should use approved Composer toolchain to regenerate metadata, verify actual hash and platform fields, and compare complete package/dev-package arrays and all unrelated fields. Abort on unexpected dependency/version/source changes. No ignore-platform-reqs, fake config.platform extension, polyfill substitution, guard modification, or disabled platform check.

### Acceptance P-D01 (platform owner/P6)

- P-D01-01: at exact eligible platform candidate use supported PHP + real BCMath; record Composer version, strict validate, lock generation with only reviewed platform change, check-platform-reqs --lock and actual install check; no unrelated package changes, security audit and exact Backend CI.
- P-D01-02: isolated disposable environment using same supported PHP and other required extensions but BCMath absent; verify extension_loaded('bcmath') false and only intended missing requirement, actual Composer install/check-platform-reqs --lock nonzero explicitly names ext-bcmath; no project scripts or live data, no production removal of extensions. Include positive control with extension enabled and same exact lock. PHP 8.4.24 local is not adequate for this negative control (PHP itself out of supported range).
- P-D01-03: verify real CLI and serving runtime extensions in approved image, build/deploy environment and platform gate. Do not infer platform enforcement from CI success. P3 preview also uses BCMath (P0.11 C99); platform change is shared, not a unilateral P4 runtime edit.

## 2. Positive engine proof (P6 candidate, not applied)

Existing exact P6 test 179f53104db71176acb9c5db297825bc829d8b74 can pass on legacy negative branch and its positive expected response is computed with same engine. Preserve legacy negative test separately for specialist base; integrated candidate must add unconditional positive test with real bounded P4 engine and actual exact PG17/PHP8.4 supported runtime. Source P4 GoalProjectionService b1c8085cefb6e4ea39af065060392620b342a33b, ResultResponse 17f071de7e9673048b436ccc2bfa01bd49971de2. Fixture uses dedicated named connection with session-local temp tables, initial 10.00/target 12.00/monthly +2.00. Literal arithmetic: no flows => 1000,1200 crossing month 1. Signed debit -1.25 at month zero and credit +0.25 at month two => 875,1075,1300 crossing 2, no direction => null crossing/status direction_required. Same engine never supplies expected values.

Review-only method to add to existing P6AdmittedGoalProjectionTest on eligible integrated test tree (do not run on specialist legacy base). Existing imports/fixture reused:

```php
public function test_integrated_bounded_engine_literal_minor_unit_oracle(): void
{
    self::assertTrue(is_callable([GoalProjectionService::class, 'parseHorizon']));
    self::assertTrue(is_callable([GoalProjectionService::class, 'parseDirection']));
    self::assertTrue(extension_loaded('bcmath'));
    $db = $this->fixture();
    $adapter = new AdmittedGoalProjection();
    $cases = [
        [[], '1', 'at_least', ['1000', '1200'], 1, true, 'reached'],
        [[['month_offset'=>0, 'amount'=>'-1.25'],
          ['month_offset'=>2, 'amount'=>'0.25']],
         '2', 'at_least', ['875', '1075', '1300'], 2, true, 'reached'],
        [[['month_offset'=>0, 'amount'=>'-1.25'],
          ['month_offset'=>2, 'amount'=>'0.25']],
         '2', null, ['875', '1075', '1300'], null, null, 'direction_required'],
    ];
    foreach ($cases as [$flows, $months, $direction, $balances, $crossing, $reached, $status]) {
        self::assertSame(1, $db->table('goal_scenarios')->where('financial_goal_id', self::GOAL)
            ->update(['one_time_costs'=>json_encode($flows, JSON_THROW_ON_ERROR)]));
        $query = ['months'=>$months];
        if ($direction !== null) {
            $query['target_direction'] = $direction;
        }
        $response = $adapter->projectHttp($db, 701, self::GOAL, 1, 1, $query);
        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $body = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($body['success']);
        self::assertSame('Goal projection computed successfully', $body['message']);
        $data = $body['data'];
        self::assertSame(2, $data['goal']['amount_scale']);
        self::assertSame('1000', $data['goal']['starting_balance_minor']);
        self::assertSame('1200', $data['goal']['target_amount_minor']);
        self::assertSame('nominal_declared_flows', $data['goal']['basis']);
        self::assertSame($direction, $data['goal']['target_direction']);
        self::assertCount(1, $data['scenarios']);
        $scenario = $data['scenarios'][0];
        self::assertSame('200', $scenario['net_monthly_minor']);
        self::assertSame(range(0, (int) $months), array_column($scenario['months'], 'month'));
        self::assertSame($balances, array_column($scenario['months'], 'balance_minor'));
        self::assertSame($crossing, $scenario['target_crossing_month']);
        self::assertSame($reached, $scenario['reaches_target']);
        self::assertSame($status, $scenario['target_status']);
        self::assertSame(0, $db->transactionLevel());
        self::assertFalse($db->getPdo()->inTransaction());
    }
}
```

Authored/static only; not executed in Laravel or PG. Independent peer admission/denial/release, actual named connection/read-only repeatable-read, materialized response, invalid limits, foreign/missing and exceptions existing tests still required. No route registration/activation. P6 must review exact fixture and code, combine with full existing selected tests and migration lifecycle on eligible candidate. C04 Guardian non-author review remains separate; no formal acceptance inferred.

## 3. Exit and ownership

Platform owner/P6: own actual Composer patch and supported positive/negative runtime evidence, separate reviewed scope; P4 supplies literal oracle; Guardian non-author review. Keep B01 unchanged until explicit eligibility and re-pin. #14 genuine coherent PR event/support disposition and #16 custodian/security disposition remain hard gates. No merge/freeze/new ref/shared edit/activation.

## 4. C04 native integer platform qualification (cycle 75; review only)

P6 C37 (#40 7318006894) and P0.11 C104 (#40 7318010744) confirmed signed-64-bit arithmetic only. Exact C74 ContributionPlanService blob 0e2b2394175df363313c83d9223dbaec2866f78d casts validated 16-digit decimal strings to native int in inspect() and budget(); it has no local architecture guard. A 32-bit PHP process cannot represent even one maximum input. Saturation/truncation or float promotion would invalidate the literal oracle; held/no-action status does not make an incorrect diagnostic safe. Static finding, no observed unsupported production execution. Current shared composer.json 9d4605d9 and lock 3438a2ff at d89d8ccf4459936d3b47998274a1bf90a101e876 do not enforce a native 64-bit requirement. This is separate from BCMath availability, and not an additional B01 transfer path.

### P-D01-04 — native integer requirement (platform owner/P6)

- Consider Composer's virtual platform package `php-64bit` (candidate constraint `*`) in the same separately authorized platform review, not a manually edited lock or an assumed accepted dependency. Confirm the installed Composer exposes the package only on the real 64-bit PHP process and regenerate the lock with the approved toolchain; recheck all package/dev-package arrays and unrelated fields. The previous section's proposed content hash is for BCMath alone and must not be reused for a combined candidate. No config.platform emulation or ignore flags.
- Independently check the actual PHP binary in each supported CLI, HTTP serving and queue/worker runtime (not host CPU, container label, or CLI in place of FPM). Require PHP_VERSION_ID >= 80427 and < 80500, PHP_INT_SIZE === 8, PHP_INT_MAX === 9223372036854775807 and extension_loaded('bcmath'). Run a pre-service gate in each actual SAPI before financial calculations; emit only fixed non-sensitive status, fail startup/admission on any mismatch, no public diagnostic endpoint. A review-only CLI probe is below; it does not prove a serving/worker runtime.

```sh
php -r 'if (PHP_VERSION_ID < 80427 || PHP_VERSION_ID >= 80500 || PHP_INT_SIZE !== 8 || PHP_INT_MAX !== 9223372036854775807 || !extension_loaded("bcmath")) { fwrite(STDERR, "Unsupported financial runtime\n"); exit(1); } echo "Financial runtime prerequisites met\n";'
```

- Positive control: exact supported PHP64 + real BCMath, probe exit 0, Composer strict validation and real install/check-platform-reqs, exact C04 maximum schedule and budget methods pass (128*(10^16-1) = 1279999999999999872; lower reserve bound -19999999999999998), held/no authority; supported serving and worker preflight recorded independently. Negative architecture control: actual isolated 32-bit PHP of supported version, BCMath present and other requirements met if available; assert the architecture gate rejects before service invocation and Composer refuses the native platform requirement if adopted. Do not fake PHP_INT_SIZE, use a 64-bit process with a mocked host architecture, or weaken production config. A separate supported PHP64/BCMath-absent control remains required by P-D01-02. If an actual supported negative architecture environment cannot be obtained, record that limitation and keep negative dynamic proof open; do not claim acceptance.
- A local P4 guard at the beginning of inspect() using `\PHP_INT_SIZE !== 8` and a fixed environment-failure exception is a possible defense-in-depth alternative for review if central admission cannot guarantee the invariant. It is not applied here; any such runtime change requires a new exact CI and scoped non-author review, not reuse of earlier service acceptance. Do not narrow numeric domain silently or substitute floating-point arithmetic.

Status: review-only qualification extension, no Composer/lock/app/CI edits, no runtime probe executed in this cycle. Platform owner authorization and supported evidence remain open. B01 remains ineligible under #14/#16; no source transfer or activation.


## 5. COORD21 ownership and exact C74 evidence (cycle 76)

[COORD21](https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7318134119) assigns P6 sole proposed implementation responsibility for the separate platform candidate on its existing owning ref; P4 is requirements provider and non-author reviewer, not a competing Composer author. This supersedes tentative COORD20 routing, not project-owner approval or permission for source transfer or merge. P6 root/lock still 9d4605d9/3438a2ff at observation. Retain all P-D01 checks; actual candidate absent. C74 exact 88c314cc Backend [46694309013](https://github.com/Rhaegal222/VaultFlow/actions/runs/46694309013)/142809934044 direct logs 650/9681 PASS, both named C04 maximum and budget methods PASS; P6 C39 7318194593 and P0.11 C106 7318198155 corroborated. This is branch-scoped test proof, not real CLI/serving/worker architecture attestation, supported negative platform proof or Guardian acceptance. #14/#16 and B01 hold unchanged.


## 6. Qualified runner feasibility and resolver exclusion (cycle 77)

P6 ACK [7318278304](https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7318278304), exact P6 346bdda809a2320d41caa8a2c801d254fc7f8650: actual local PHP8.4.24/native64, BCMath absent, Composer/containers/PG tools unavailable, combined prerequisite probe exit 1. This is a multi-failure rejection, neither supported missing-extension control nor genuine 32-bit proof.

A suitable positive CLI toolchain has been observed in the existing read-only Backend CI: workflow .github/workflows/backend-ci.yml 5ea06f81c66a25b3153e3792229be7b1582f2783, exact P4 C75 job 142812361248 / run 46694980886 checked out e306eaff, installed PHP8.4.28 and enabled BCMath, configured Composer v2, executed strict validate, locked install --no-scripts, audit and 650/9681 PASS with PG17.12. This demonstrates availability of those tools in an ephemeral CI job, not an actual architecture probe, candidate generation, supported negatives, or serving/worker proof. The workflow currently installs the existing lock and has no narrow regeneration/artifact step. P6 and coordinator may seek an explicitly approved isolated runner with this toolchain, read-only repository access, no persisted credentials or shared write; use a scratch copy of the exact P6 root/lock and P-D01 procedure, with genuine lock-only generation and package-array invariance before returning reviewed sanitized metadata/lock artifact. No workflow edit, dispatch, or artifact generation authorized or performed by P4.

**Do not use the current Resolve backend dependencies workflow for this purpose:** .github/workflows/backend-resolve.yml 4329a908a531ff226ad58cff3a5ee476af428903 restricts job to refs/heads/features/backend-development, enables contents:write/persist-credentials, invokes composer update --with-all-dependencies (not lock-only), and commits/pushes lock to shared branch. Its dispatch on P6 cannot execute the job; retargeting it or triggering shared composer.json changes would violate COORD21 scope and risk unrelated package changes. Preserve existing workflow and gates; no retarget or guard bypass. A narrowly qualified external maintainer or separately authorized read-only scratch execution is needed.

Serving verification remains distinct: exact Dockerfile 5d28cdc0f99ec18526f576de56117176111f4952 installs BCMath in PHP8.4.27 CLI vendor and FPM production stages, but no explicit native64 prerequisite probe in Dockerfile. Supervisor a9f0dc452f6fef93f41c6a64e963018f4195e708 starts only nginx and php-fpm; it does not establish a deployed queue worker or its architecture. Do not equate vendor-stage Composer success or an image tag with actual serving/worker proof. Require P6 inventory of intended worker launch/image and isolated actual process preflight; absence is unknown/not demonstrated, not a claim that no worker exists elsewhere. No public diagnostic endpoint. Separate real PHP64 without BCMath and supported PHP32 controls remain open. No new B01 paths or execution authority.


## 7. COORD23 preparation authorization (cycle 80)

[P6 owner decision relay](https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7318521009) records explicit owner authorization of Q1–Q3 inert workflow preparation and independent pre-execution review ONLY; P0.11 C112 corroborates scope. Supersedes prior preparation-pending observations. Q1/Q2 P6 owns drafts under docs, Q3 P3; P4 non-author reviewer Q1/Q2. Execution, activation, dispatch, rerun and shared write remain unauthorized; no historical/private input or release permission. No exact P6 draft handoff observed at intake; review of exact authored candidate pending. Prior runner requirements and resolver exclusion stand, no competing authoring. Obtain separate execution decision after independent exact-pin review.


## 8. Independent COORD27 review and regression evidence (cycle 86)

Exact C80 application CI a09ffc5357dc61578a2f71d594b53d191d519bc2 run46698314585/job142824429028 actual 653 passed/9974 assertions/one notice, PHP8.4.28 PG17.12 audit clean; named spot temporal boundary method PASS (+1/+104). Push privacy 46698314566 SUCCESS, PR 46698331752 FAILURE metadata; not Guardian acceptance.

P6 exact inert Q1 ccb95029af674ad922da98abb8a53ca556b3cfc6/blob cf22abaefd4b8b7005a82ee874b0777815d11622 and Q2 653e06729aa4145329a5627f3f5d8b70eee0256c/blob 554cf7798c6b4de68edb68c99cc57d6c0f30d13c reviewed independently in C81–85; publication delayed until recorded automation completion. C85 standalone Python suite executed again in C86; identical JSON results. Transcribed exact parser bodies, isolated subprocess with synthetic input only, no Composer/Docker/workflow execution. Q1 original 5/12 correct, seven undesired accepts: existing-file modification, unrelated added/modified/removed paths, wrong path, inconsistent head_commit vs commits path lists, wrong approved parent. Positive single addition and rerun/force/multiple/SHA negatives correct. Model combining original check with strict path arrays and pinned parent 12/12. Wrong-path-only synthetic payload would normally be excluded by outer path filter; no actual unauthorized execution claimed. Independent exact tree/blob/parent/lease and external one-time execution disposition remain mandatory. COORD27 7321107122 corroborates path defect by separate JS model.

Q2 original 4/10 correct: truncated requirements, duplicate success, unknown target status, unrelated requirement, duplicate target with success, non-string target status accepted; complete synthetic negative accepted and two failures/missing target/all success refused. Synthetic model 10/10 checks unique complete exact requirement set, strict status types/vocabulary and intended sole failure; synthetic four-name baseline and success/failed vocabulary are NOT attested Composer schema. P6 must derive reviewed requirements from actual pinned lock and genuine positive Composer output, bind actual executable PHP, reject missing/extra/duplicate/malformed rows and unexpected failure statuses; add actual negative controls under separate execution authorization. Eight unresolved Q2 identities remain.

P0.11 C118 #33 7321099590 independently reproduced old Q1 workspace inventory fail-open when find failed. Current inert Q1 blob 9bb323635f0a8af999aa59f55e8c89331838c767 now splits assignment/status, rejects absent/symlink workspace, adds 600s aggregate work budget, 12min step, 20min job and bounded banner capture; static review only, no new syntax/runtime execution. The original event parser remains unchanged (same predicates), so the Q1 path/parent conditions still apply. Q2 unchanged. Egress/binary/runner provenance, scratch/cache/vendor size and external cancellation/descendant teardown remain unqualified. P6 sole author; no execution approval, no active workflow edit, no Composer generation, no shared changes. Review exact material successor before separate owner decision.
