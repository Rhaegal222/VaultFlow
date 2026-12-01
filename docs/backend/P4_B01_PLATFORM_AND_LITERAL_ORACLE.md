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