<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use App\Models\User;
use App\Services\GoalProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class GoalProjectionBoundaryTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshDatabaseNormally;
    }

    private const ADMITTED_HTTP_TESTS = [
        'test_http_horizon_and_direction_fail_closed_before_computation',
        'test_combined_admission_ceilings_preserve_exact_cardinality',
        'test_escaped_aggregate_projection_in_isolated_process',
        'test_supervised_route_capacity_denial_recovery_and_stale_generation',
        'test_real_bearer_denials_never_resolve_worker_and_authorized_families_succeed',
        'test_projection_role_denies_public_readable_peer_and_worker_identity_drift',
        'test_projection_read_credential_rejects_distinct_read_pdo',
        'test_projection_role_teardown_rejects_collision_drift_and_live_sessions',
    ];

    public function refreshDatabase(): void
    {
        if (! in_array($this->name(), self::ADMITTED_HTTP_TESTS, true)) {
            $this->refreshDatabaseNormally();
        }
    }

    private function withAdmittedProjectionLease(\Closure $scenario): void
    {
        \Tests\Support\SyntheticPostgresDatabase::run(function () use ($scenario): void {
            \Tests\Support\SyntheticPostgresDatabase::requireCleanupConfirmation();
            $lease = \Tests\Support\SyntheticPostgresDatabase::current();
            self::assertSame(0, \Illuminate\Support\Facades\Artisan::call('migrate', ['--force'=>true]));
            self::assertSame($lease, \Tests\Support\SyntheticPostgresDatabase::current());
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
            self::assertSame(0, DB::table('vaultflow_projection_capacity')->count());
            DB::table('vaultflow_projection_capacity')->insert([
                'singleton'=>1, 'generation'=>1, 'owner_slots'=>1, 'global_slots'=>1, 'enabled'=>true,
            ]);

            $db = config('database.connections.pgsql');
            self::assertSame('127.0.0.1', (string) $db['host']);
            $role = $lease;
            $roleGuard = null;
            $directory = sys_get_temp_dir().'/vf-projection-'.bin2hex(random_bytes(12));
            self::assertTrue(mkdir($directory, 0700));
            self::assertSame(0, file_put_contents($directory.'/slot-0', ''));
            self::assertTrue(chmod($directory.'/slot-0', 0600));
            $slots = new \App\Services\Infrastructure\ProjectionSpawnSlots($directory, 1);
            $launcher = '/usr/local/bin/vaultflow-projection-test-launcher';
            $runtime = \App\Services\Infrastructure\ProjectionRouteRuntime::class;
            try {
                $roleGuard = \Tests\Support\ProjectionSyntheticRole::create($lease,$db);
                $roleGuard->assertNoOtherDatabaseConnections();
                $roleGuard->assertRestrictedOperationsDenied();
                $env = [
                    'APP_ENV'=>'testing', 'VAULTFLOW_PROJECTION_GENERATION'=>'1',
                    'VAULTFLOW_PROJECTION_OWNER_SLOTS'=>'1', 'VAULTFLOW_PROJECTION_GLOBAL_SLOTS'=>'1',
                ] + $roleGuard->environment();
                $password = $env['VAULTFLOW_PROJECTION_DB_PASSWORD'];
                $make = static fn (string $php = PHP_BINARY, int $timeout = 20000, int $output = 4194304, array $overrides = [])
                    => new $runtime($php, $timeout, $output, array_replace($env,$overrides), $slots, $launcher);
                $this->app->instance($runtime, $make());

                // Actual role connection limit, privilege denial and read-only state.
                $dsn = 'pgsql:host=127.0.0.1;port='.$db['port'].';dbname='.$lease.';sslmode=disable';
                $probe = new \PDO($dsn, $role, $password, [\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION]);
                try {
                    $probePid = (int)$probe->query('SELECT pg_backend_pid()')->fetchColumn();
                    self::assertSame($env['VAULTFLOW_PROJECTION_DB_ROLE_OID'],$probe->query('SELECT oid::text FROM pg_roles WHERE rolname=current_user')->fetchColumn());
                    self::assertSame('on', $probe->query('SHOW default_transaction_read_only')->fetchColumn());
                    try {
                        new \PDO($dsn, $role, $password, [\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION]);
                        self::fail('Second projection database session admitted.');
                    } catch (\PDOException $error) {
                        // PDO constructor may map the server error to 08006;
                        // independently observe the role's actual session count.
                        self::assertSame(1, (int) DB::table('pg_stat_activity')->where('usename',$role)->count());
                        self::assertTrue(str_contains($error->getMessage(),'too many connections for role'),'Expected explicit role connection-limit denial.');
                        $sessions = DB::table('pg_stat_activity')->where('usesysid',$env['VAULTFLOW_PROJECTION_DB_ROLE_OID'])->pluck('pid')->map(static fn ($pid)=>(int)$pid)->all();
                        self::assertSame([$probePid],$sessions);
                    }
                    try {
                        $probe->query('SELECT id FROM public.users LIMIT 1');
                        self::fail('Projection worker read an unrelated table.');
                    } catch (\PDOException $error) {
                        self::assertSame('42501', (string) $error->getCode());
                    }
                } finally {
                    unset($probe);
                }
                $scenario($env, $slots, $make, $roleGuard);
                self::assertSame($lease, \Tests\Support\SyntheticPostgresDatabase::current());
                self::assertSame(0, DB::transactionLevel());
                self::assertFalse(DB::connection()->getPdo()->inTransaction());
                $this->assertProjectionSessionsReleased($role);
                $released = $slots->tryAcquire();
                self::assertIsResource($released);
                fclose($released);
            } finally {
                $this->app->forgetInstance($runtime);
                $released = $slots->tryAcquire();
                self::assertIsResource($released);
                try {
                    if ($roleGuard !== null) {
                        self::assertSame($lease, \Tests\Support\SyntheticPostgresDatabase::current());
                        $this->assertProjectionSessionsReleased($role);
                        $roleGuard->destroy();
                    }
                    // Only this test owns these inodes and no worker can remain.
                    unlink($directory.'/slot-0');
                    rmdir($directory);
                } finally {
                    fclose($released);
                }
            }
            \Tests\Support\SyntheticPostgresDatabase::confirmCleanup();
        });
    }

    private function assertProjectionSessionsReleased(string $role): void
    {
        $deadline = hrtime(true)+5_000_000_000;
        do {
            DB::selectOne('SELECT pg_stat_clear_snapshot()');
            $active = (int) DB::table('pg_stat_activity')->where('usename',$role)->count();
            if ($active === 0) break;
            usleep(10000);
        } while (hrtime(true)<$deadline);
        self::assertSame(0,$active,'Projection database sessions were not released.');
    }

    private function bearerAs(User $owner): void
    {
        app('auth')->forgetGuards();
        app('auth')->shouldUse('web');
        $this->withToken($owner->createToken('Synthetic projection', ['*'], now()->addMinutes(10))->plainTextToken);
    }

    private function realBearer(string $url, string $token)
    {
        app('auth')->forgetGuards();
        app('auth')->shouldUse('web');
        $response = $this->getJson($url, ['Authorization'=>'Bearer '.$token]);
        self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        return $response;
    }

    private function fixture(array $flows = [], string $starting = '100.00', string $target = '100.00',
        string $income = '10.00', string $expenses = '0.00'): array
    {
        $owner = User::factory()->create();
        $goal = FinancialGoal::create(['user_id' => $owner->id, 'name' => 'Synthetic threshold',
            'starting_balance' => $starting, 'target_amount' => $target]);
        $scenario = GoalScenario::create(['financial_goal_id' => $goal->id, 'name' => 'Synthetic nominal flow',
            'monthly_income' => $income, 'monthly_fixed_expenses' => $expenses, 'one_time_costs' => $flows]);

        return [$owner, $goal, $scenario];
    }

    public function test_target_equality_is_evaluated_after_signed_month_zero_flows(): void
    {
        [, $goal, $scenario] = $this->fixture([['month_offset'=>0,'amount'=>'-10.00'],['month_offset'=>2,'amount'=>'-20.00']]);
        $service = new GoalProjectionService();
        $up = $service->projectScenario($goal,$scenario,3,'at_least');
        self::assertSame(['9000','10000','9000','10000'],array_column($up['months'],'balance_minor'));
        self::assertSame(1,$up['target_crossing_month']);
        self::assertTrue($up['reaches_target']);
        self::assertSame(0,$service->projectScenario($goal,$scenario,3,'at_most')['target_crossing_month']);
        $unknown = $service->projectScenario($goal,$scenario,3);
        self::assertNull($unknown['reaches_target']);
        self::assertNull($unknown['target_crossing_month']);
        self::assertSame('direction_required',$unknown['target_status']);

        [, $other, $credit] = $this->fixture([['month_offset'=>0,'amount'=>'10.00']],income:'0',expenses:'1');
        self::assertSame(0,$service->projectScenario($other,$credit,1,'at_least')['target_crossing_month']);
        $down = $service->projectScenario($other,$credit,1,'at_most');
        self::assertFalse($down['reaches_target']);
        self::assertNull($down['target_crossing_month']);
    }

    public function test_cent_arithmetic_zero_and_unknown_are_distinct(): void
    {
        [, $goal, $scenario] = $this->fixture([['month_offset'=>0,'amount'=>'0.01']], '0.00','0.03','0.02','0.00');
        $service = new GoalProjectionService();
        $result = $service->projectGoal($goal,1,'at_least');
        self::assertSame('0',$result['goal']['starting_balance_minor']);
        self::assertSame(['1','3'],array_column($result['scenarios'][0]['months'],'balance_minor'));
        self::assertSame(1,$result['scenarios'][0]['target_crossing_month']);
        // Exact equality at zero after all flows.
        [, $zero, $zeroScenario] = $this->fixture([], '0.00','0.00','0.00','0.00');
        foreach (['at_least','at_most'] as $direction) {
            self::assertSame(0,$service->projectScenario($zero,$zeroScenario,1,$direction)['target_crossing_month']);
        }
        $goal->starting_balance = null;
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1,'at_least'),'amount');
    }

    public function test_http_horizon_and_direction_fail_closed_before_computation(): void
    {
        $this->withAdmittedProjectionLease(function (): void {
            [$owner,$goal] = $this->fixture();
            $this->bearerAs($owner);
            $url = '/api/v1/goals/'.$goal->id.'/projection';
            foreach (['0','-1','601','9999999999999999999999999','2.5','2e2','abc',''] as $value) {
                $this->getJson($url.'?months='.urlencode($value))->assertUnprocessable();
            }
            $this->getJson($url.'?months[]=12')->assertUnprocessable();
            $this->getJson($url.'?target_direction=sideways')->assertUnprocessable();
            $this->getJson($url.'?target_direction[]=at_least')->assertUnprocessable();
            $this->getJson($url.'?months=600&target_direction=at_least')->assertOk();
            $this->getJson($url)->assertOk();
            $this->bearerAs(User::factory()->create());
            $this->getJson($url.'?months=999999999')->assertForbidden();
        });
    }

    public function test_service_bounds_and_persisted_payload_rejection(): void
    {
        [, $goal, $scenario] = $this->fixture();
        $service = new GoalProjectionService();
        foreach ([0,-1,601,PHP_INT_MAX] as $horizon) {
            $this->reject(fn () => $service->projectGoal($goal,$horizon),'months');
            $this->reject(fn () => $service->projectScenario($goal,$scenario,$horizon),'months');
        }
        self::assertCount(601,$service->projectScenario($goal,$scenario,600,'at_least')['months']);
        $scenario->one_time_costs = array_fill(0,129,['month_offset'=>0,'amount'=>'0.01']);
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        $scenario->one_time_costs = [['month_offset'=>601,'amount'=>'1']];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        $scenario->one_time_costs = [['month_offset'=>0,'amount'=>'0.001']];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'amount');
        $scenario->one_time_costs = [['month_offset'=>0]];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        // Simulate pre-migration legacy storage inside this isolated transaction.
        $migration = require database_path('migrations/2026_11_30_233100_bound_goal_scenario_flow_payloads.php');
        $migration->down();
        DB::table('goal_scenarios')->where('id',$scenario->id)->update([
            'one_time_costs'=>json_encode([['month_offset'=>0,'amount'=>'1','label'=>str_repeat('x',65537)]],JSON_THROW_ON_ERROR),
        ]);
        $this->reject(fn () => $service->projectGoal($goal,1),'one_time_costs');
        $legacy = DB::table('goal_scenarios')->where('id',$scenario->id)->value('one_time_costs');
        try {
            DB::transaction(fn () => $migration->up());
            self::fail('Migration silently accepted incompatible legacy payload.');
        } catch (\Illuminate\Database\QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        self::assertSame($legacy, DB::table('goal_scenarios')->where('id',$scenario->id)->value('one_time_costs'));
        DB::table('goal_scenarios')->where('id',$scenario->id)->update(['one_time_costs'=>'[]']);
        $migration->up();
        for ($i=1;$i<=16;$i++) {
            GoalScenario::create(['financial_goal_id'=>$goal->id,'name'=>'Synthetic scenario '.$i,
                'monthly_income'=>'0','monthly_fixed_expenses'=>'0','one_time_costs'=>[]]);
        }
        $this->reject(fn () => $service->projectGoal($goal,1),'scenarios');
        [, $other] = $this->fixture();
        $this->reject(fn () => $service->projectScenario($other,$scenario,1),'scenarios');
    }

    public function test_combined_admission_ceilings_preserve_exact_cardinality(): void
    {
        $this->withAdmittedProjectionLease(function (): void {
            // One bounded synthetic request, not a load test or an approved resource budget.
            // All count ceilings coexist, with each persisted JSON payload near its byte ceiling.
            [$owner, $goal, $scenario] = $this->fixture([], '0.00', '0.00', '0.00', '0.00');
            $flows = [];
            for ($i = 0; $i < 128; $i++) {
                $flows[] = ['month_offset' => $i === 127 ? 600 : $i,
                    'amount' => '0.01', 'label' => str_repeat('x', 450)];
            }
            $scenario->one_time_costs = $flows;
            $scenario->save();
            for ($i = 1; $i < 16; $i++) {
                GoalScenario::create(['financial_goal_id' => $goal->id, 'name' => 'Synthetic ceiling '.$i,
                    'monthly_income' => '0.00', 'monthly_fixed_expenses' => '0.00', 'one_time_costs' => $flows]);
            }
            $sizes = DB::table('goal_scenarios')->where('financial_goal_id', $goal->id)
                ->selectRaw('octet_length(one_time_costs::text) AS bytes')->pluck('bytes');
            self::assertCount(16, $sizes);
            foreach ($sizes as $size) {
                self::assertGreaterThanOrEqual(60 * 1024, (int) $size);
                self::assertLessThanOrEqual(65536, (int) $size);
            }
            $this->bearerAs($owner);
            $response = $this->getJson('/api/v1/goals/'.$goal->id.'/projection?months=600&target_direction=at_least')
                ->assertOk();
            $scenarios = $response->json('data.scenarios');
            self::assertCount(16, $scenarios);
            $rows = 0;
            $count = 0;
            foreach ($scenarios as $result) {
                self::assertCount(601, $result['months']);
                self::assertSame('128', $result['months'][600]['balance_minor']);
                self::assertSame(0, $result['target_crossing_month']);
                $rows += count($result['months']);
                foreach ($result['months'] as $month) {
                    $count += count($month['one_time_costs']);
                }
            }
            self::assertSame(9616, $rows);
            self::assertSame(2048, $count);
            $bytes = strlen($response->getContent());
            self::assertGreaterThan(0, $bytes);
            // Emit only synthetic response size; no payload, identifiers or raw diagnostics.
            fwrite(STDOUT, sprintf("P4 synthetic aggregate projection bytes=%d rows=%d flows=%d\n", $bytes, $rows, $count));
        });
    }

    public function test_persisted_flow_byte_ceiling_and_list_shape(): void
    {
        [, , $scenario] = $this->fixture();
        // PostgreSQL json preserves input text, including insignificant trailing space.
        $boundary = '[]'.str_repeat(' ', 65534);
        $write = fn (string $json) => DB::table('goal_scenarios')->where('id', $scenario->id)
            ->update(['one_time_costs' => $json]);
        $write($boundary);
        self::assertSame(65536, (int) DB::table('goal_scenarios')->where('id', $scenario->id)
            ->selectRaw('octet_length(one_time_costs::text) AS bytes')->value('bytes'));
        foreach ([$boundary.' ', '{}', 'null', json_encode(array_fill(0, 129, ['month_offset'=>0, 'amount'=>'1']))] as $invalid) {
            try {
                DB::transaction(fn () => $write($invalid));
                self::fail('Invalid direct persisted payload accepted.');
            } catch (\Illuminate\Database\QueryException $error) {
                self::assertSame('23514', (string) $error->getCode());
            }
            self::assertSame($boundary, DB::table('goal_scenarios')->where('id', $scenario->id)->value('one_time_costs'));
        }
    }

    public function test_scenario_write_rejects_unprojectable_flow_payload_without_mutation(): void
    {
        [$owner, $goal, $scenario] = $this->fixture();
        $this->bearerAs($owner);
        $url = '/api/v1/goals/'.$goal->id.'/scenarios';
        $before = DB::table('goal_scenarios')->where('id', $scenario->id)->value('one_time_costs');
        $payload = ['name'=>'Synthetic scenario', 'monthly_income'=>0, 'monthly_fixed_expenses'=>0];
        $oversized = array_fill(0, 128, ['month_offset'=>0, 'amount'=>'1.00', 'label'=>str_repeat('😀', 255)]);
        foreach ([
            [['month_offset'=>0, 'amount'=>'1.00', 'unexpected'=>'synthetic']],
            [2=>['month_offset'=>0, 'amount'=>'1.00']],
            [['month_offset'=>0, 'amount'=>'0.001']],
            $oversized,
        ] as $invalid) {
            $input = $payload + ['one_time_costs'=>$invalid];
            $this->postJson($url, $input)->assertUnprocessable();
            $this->putJson($url.'/'.$scenario->id, $input)->assertUnprocessable();
            self::assertSame($before, DB::table('goal_scenarios')->where('id', $scenario->id)->value('one_time_costs'));
            $this->assertDatabaseCount('goal_scenarios', 1);
        }
        $this->postJson($url, $payload + ['one_time_costs'=>[['month_offset'=>600, 'amount'=>'-1.25', 'label'=>'Synthetic']]])
            ->assertCreated();
        $this->assertDatabaseCount('goal_scenarios', 2);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function test_escaped_aggregate_projection_in_isolated_process(): void
    {
        $this->withAdmittedProjectionLease(function (): void {
            [$owner, $goal, $scenario] = $this->fixture([], '0.00', '0.00', '0.00', '0.00');
            // Within 255 characters per label; deliberately exercise UTF-8, control and HTML-sensitive characters.
            $label = str_repeat("<>&'\"", 32).str_repeat("\u{1F600}", 20).str_repeat("\t\n", 5);
            $flows = [];
            for ($i = 0; $i < 128; $i++) {
                $flows[] = ['month_offset' => $i === 127 ? 600 : $i,
                    'amount' => '0.01', 'label' => $label];
            }
            GoalProjectionService::validateFlowsForPersistence($flows);
            $scenario->one_time_costs = $flows;
            $scenario->save();
            for ($i = 1; $i < 16; $i++) {
                GoalScenario::create(['financial_goal_id'=>$goal->id, 'name'=>'Synthetic escaped '.$i,
                    'monthly_income'=>'0.00', 'monthly_fixed_expenses'=>'0.00', 'one_time_costs'=>$flows]);
            }
            $sizes = DB::table('goal_scenarios')->where('financial_goal_id', $goal->id)
                ->selectRaw('octet_length(one_time_costs::text) AS bytes')->pluck('bytes');
            self::assertCount(16, $sizes);
            foreach ($sizes as $size) {
                self::assertGreaterThanOrEqual(60 * 1024, (int) $size);
                self::assertLessThanOrEqual(65536, (int) $size);
            }
            $this->bearerAs($owner);
            memory_reset_peak_usage();
            $baseline = memory_get_usage(false);
            $response = $this->getJson('/api/v1/goals/'.$goal->id.'/projection?months=600&target_direction=at_least')
                ->assertOk();
            $bytes = strlen($response->getContent());
            $peak = memory_get_peak_usage(false);
            $allocated = memory_get_peak_usage(true);
            // Reviewer planning envelope for this synthetic case, NOT a production admission budget.
            self::assertLessThanOrEqual(9 * 1024 * 1024, $bytes);
            self::assertGreaterThanOrEqual($baseline, $peak);
            $results = $response->json('data.scenarios');
            self::assertCount(16, $results);
            $rows = 0;
            $count = 0;
            foreach ($results as $result) {
                self::assertCount(601, $result['months']);
                self::assertSame('128', $result['months'][600]['balance_minor']);
                self::assertSame(0, $result['target_crossing_month']);
                $rows += count($result['months']);
                foreach ($result['months'] as $month) {
                    foreach ($month['one_time_costs'] as $flow) {
                        self::assertSame($label, $flow['label']);
                        self::assertSame('1', $flow['amount_minor']);
                        $count++;
                    }
                }
            }
            self::assertSame(9616, $rows);
            self::assertSame(2048, $count);
            // Captured PHPUnit output, never raw payload or identifiers.
            echo sprintf("P4 synthetic escaped aggregate bytes=%d rows=%d flows=%d baseline=%d peak=%d allocated_peak=%d\n",
                $bytes, $rows, $count, $baseline, $peak, $allocated);
        });
    }

    public function test_preloaded_scenarios_retain_projection_bounds_and_exact_results(): void
    {
        [, $goal, $scenario] = $this->fixture(
            [['month_offset' => 0, 'amount' => '-1.25'], ['month_offset' => 2, 'amount' => '0.25']],
            '10.00', '12.00', '2.00', '0.00'
        );
        $service = new GoalProjectionService();
        $goal->setRelation('scenarios', new \Illuminate\Database\Eloquent\Collection([$scenario]));
        $result = $service->projectGoal($goal, 2, 'at_least');
        self::assertSame(['875', '1075', '1300'], array_column($result['scenarios'][0]['months'], 'balance_minor'));
        self::assertSame(2, $result['scenarios'][0]['target_crossing_month']);
        self::assertNull($service->projectGoal($goal, 2)['scenarios'][0]['reaches_target']);

        $goal->setRelation('scenarios', new \Illuminate\Database\Eloquent\Collection(array_fill(0, 17, $scenario)));
        $this->reject(fn () => $service->projectGoal($goal, 2), 'scenarios');

        $goal->setRelation('scenarios', new \Illuminate\Database\Eloquent\Collection([$scenario]));
        $scenario->one_time_costs = array_fill(0, 129, ['month_offset' => 0, 'amount' => '0.01']);
        $this->reject(fn () => $service->projectGoal($goal, 2), 'one_time_costs');
        $scenario->one_time_costs = [['month_offset' => 0, 'amount' => '0.001']];
        $this->reject(fn () => $service->projectGoal($goal, 2), 'amount');
        $scenario->one_time_costs = [['month_offset' => 0, 'amount' => '1', 'label' => str_repeat('x', 65537)]];
        $this->reject(fn () => $service->projectGoal($goal, 2), 'one_time_costs');
        [, , $foreignScenario] = $this->fixture();
        $goal->setRelation('scenarios', new \Illuminate\Database\Eloquent\Collection([$foreignScenario]));
        $this->reject(fn () => $service->projectGoal($goal, 2), 'scenarios');
        self::assertSame(2, DB::table('goal_scenarios')->count());
        self::assertSame(2, DB::table('financial_goals')->count());
        self::assertSame(
            ['875', '1075', '1300'],
            array_column($service->projectGoal($goal->fresh(), 2, 'at_least')['scenarios'][0]['months'], 'balance_minor')
        );
    }

    public function test_projection_without_qualified_runtime_has_no_legacy_fallback(): void
    {
        [$owner,$goal] = $this->fixture();
        $url = '/api/v1/goals/'.$goal->id.'/projection';
        $this->getJson($url)->assertUnauthorized();
        $this->bearerAs($owner);
        $response = $this->getJson($url)->assertStatus(503);
        self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        self::assertSame(['success'=>false,'message'=>'Projection temporarily unavailable.','errors'=>null], $response->json());
        // Even a mistaken binding outside the test environment cannot launch.
        $runtime = \App\Services\Infrastructure\ProjectionRouteRuntime::class;
        $calls = 0;
        $this->app->bind($runtime, function () use (&$calls) {
            $calls++;
            throw new \RuntimeException('Runtime must not resolve.');
        });
        $this->app->instance('env','production');
        try {
            $this->getJson($url)->assertStatus(503);
            self::assertSame(0,$calls);
            $response = $this->getJson($url)->assertStatus(503);
            self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
            self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
            self::assertSame(0,$calls);
        } finally {
            $this->app->instance('env','testing');
            $this->app->offsetUnset($runtime);
        }
    }

    public function test_supervised_route_capacity_denial_recovery_and_stale_generation(): void
    {
        $this->withAdmittedProjectionLease(function (array $env, $slots, \Closure $make): void {
            [$owner,$goal] = $this->fixture([], '10.00','12.00','2.00','0.00');
            $this->bearerAs($owner);
            $url = '/api/v1/goals/'.$goal->id.'/projection?months=1&target_direction=at_least';
            $response = $this->getJson($url)->assertOk();
            self::assertSame(['1000','1200'], array_column($response->json('data.scenarios.0.months'),'balance_minor'));
            self::assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
            $this->getJson('/api/v1/goals/11111111-2222-4333-8444-555555555555/projection')->assertNotFound();
            config(['database.connections.p4_projection_peer'=>config('database.connections.pgsql')]);
            $peer = DB::connection('p4_projection_peer');
            try {
                $fence = new \App\Services\Infrastructure\ProjectionCapacityGeneration();
                self::assertSame('held', $fence->runLaravel($peer, $owner->id, 1, 1, 1, function () use ($url): string {
                    $denied = $this->getJson($url)->assertStatus(503);
                    self::assertTrue($denied->baseResponse->headers->hasCacheControlDirective('no-store'));
                    return 'held';
                }));
            } finally {
                DB::purge('p4_projection_peer');
            }
            $this->getJson($url)->assertOk();
            DB::table('vaultflow_projection_capacity')->where('singleton',1)->update(['generation'=>2]);
            $this->getJson($url)->assertStatus(503);
            $runtime = \App\Services\Infrastructure\ProjectionRouteRuntime::class;
            $this->app->instance($runtime, $make('/nonexistent/vaultflow-synthetic-php'));
            $invalid = $this->getJson('/api/v1/goals/'.$goal->id.'/projection?months=601')->assertUnprocessable();
            self::assertTrue($invalid->baseResponse->headers->hasCacheControlDirective('no-store'));
            // Saturation is checked before executable validation or spawn.
            $heldSlot = $slots->tryAcquire();
            self::assertIsResource($heldSlot);
            try {
                $saturated = $this->getJson($url)->assertStatus(503);
                self::assertTrue($saturated->baseResponse->headers->hasCacheControlDirective('no-store'));
            } finally {
                fclose($heldSlot);
            }
            $failed = $this->getJson($url)->assertStatus(500);
            self::assertTrue($failed->baseResponse->headers->hasCacheControlDirective('no-store'));
            self::assertSame(['success'=>false,'message'=>'Internal server error','errors'=>null], $failed->json());
            DB::table('vaultflow_projection_capacity')->where('singleton',1)->update(['generation'=>3, 'enabled'=>false]);
            $this->assertProjectionSessionsReleased($env['VAULTFLOW_PROJECTION_DB_USERNAME']);
        });
    }

    public function test_real_bearer_denials_never_resolve_worker_and_authorized_families_succeed(): void
    {
        $this->withAdmittedProjectionLease(function (array $env, $slots, \Closure $make): void {
            [$owner,$goal] = $this->fixture([], '10.00','12.00','2.00','0.00');
            $foreign = User::factory()->create();
            $legacy = $owner->createToken('Synthetic legacy', ['*'], now()->addMinutes(10));
            $expired = $owner->createToken('Synthetic expired', ['*'], now()->subMinute());
            $deleted = $owner->createToken('Synthetic revoked', ['*'], now()->addMinutes(10));
            $deleted->accessToken->delete();
            $foreignToken = $foreign->createToken('Synthetic foreign', ['*'], now()->addMinutes(10));
            $sessionService = app(\App\Services\Auth\DeviceSessionService::class);
            $family = $sessionService->issue($owner, 'Synthetic associated');
            // Use the canonical issuance path with an earlier test clock.
            // Never mutate the immutable family deadline or disable a trigger.
            $this->travelTo(now()->subYears(2));
            try {
                $expiredFamily = $sessionService->issue($owner, 'Synthetic expired associated');
            } finally {
                $this->travelBack();
            }
            $expiredAccess = \Laravel\Sanctum\PersonalAccessToken::findToken($expiredFamily['access_token']);
            self::assertNotNull($expiredAccess);
            self::assertTrue($expiredAccess->expires_at->isPast());
            $runtime = \App\Services\Infrastructure\ProjectionRouteRuntime::class;
            $this->app->forgetInstance($runtime);
            $resolutions = 0;
            $this->app->bind($runtime, function () use (&$resolutions, $make) {
                $resolutions++;
                return $make();
            });
            $url = '/api/v1/goals/'.$goal->id.'/projection?months=1&target_direction=at_least';
            try {
                $this->realBearer($url,'synthetic-invalid')->assertUnauthorized();
                $this->realBearer($url,$expired->plainTextToken)->assertUnauthorized();
                $this->realBearer($url,$deleted->plainTextToken)->assertUnauthorized();
                $this->realBearer($url,$foreignToken->plainTextToken)->assertForbidden();
                $this->realBearer($url,$family['refresh_token'])->assertForbidden();
                $this->realBearer($url,$expiredFamily['access_token'])->assertUnauthorized();
                $this->realBearer('/api/v1/goals/11111111-2222-4333-8444-555555555555/projection',$legacy->plainTextToken)->assertNotFound();
                self::assertSame(0,$resolutions);
                foreach ([$legacy->plainTextToken,$family['access_token']] as $token) {
                    $response = $this->realBearer($url,$token)->assertOk();
                    self::assertSame(['1000','1200'],array_column($response->json('data.scenarios.0.months'),'balance_minor'));
                    self::assertSame(1,$response->json('data.scenarios.0.target_crossing_month'));
                }
                self::assertSame(2,$resolutions);
                app(\App\Services\Auth\DeviceSessionAuthentication::class)->revoke(
                    $owner->withAccessToken(\Laravel\Sanctum\PersonalAccessToken::findToken($family['access_token'])), $family['access_token']);
                $this->realBearer($url,$family['access_token'])->assertUnauthorized();
                self::assertSame(2,$resolutions);
                $this->app->forgetInstance($runtime);
                $this->app->bind($runtime, fn () => $make(PHP_BINARY, 20000, 64));
                $overflow = $this->realBearer($url,$legacy->plainTextToken)->assertStatus(500);
                self::assertSame(['success'=>false,'message'=>'Internal server error','errors'=>null], $overflow->json());
                $this->app->bind($runtime, fn () => $make(PHP_BINARY, 1, 4194304));
                $timedOut = $this->realBearer($url,$legacy->plainTextToken)->assertStatus(500);
                self::assertSame(['success'=>false,'message'=>'Internal server error','errors'=>null], $timedOut->json());
                $this->app->bind($runtime, fn () => $make());
                $this->realBearer($url,$legacy->plainTextToken)->assertOk();
                $this->assertProjectionSessionsReleased($env['VAULTFLOW_PROJECTION_DB_USERNAME']);
            } finally {
                // Remove the binding as well as an instance; no later test inherits it.
                $this->app->offsetUnset($runtime);
            }
        });
    }

    private function rootTopologyFingerprint(): string
    {
        self::assertSame('vaultflow_test',DB::selectOne('SELECT current_database() AS name')->name);
        $dbs = DB::select("SELECT oid::text AS oid,datname,datdba::text AS owner,datacl::text AS acl
            FROM pg_database WHERE datname IN ('vaultflow_test','postgres','template0','template1') ORDER BY datname");
        $root = DB::selectOne("SELECT oid::text AS oid,rolsuper,rolcreatedb,rolcreaterole FROM pg_roles WHERE rolname=current_user");
        $table = DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::oid::text AS oid")->oid;
        $function = DB::selectOne("SELECT to_regprocedure('public.vaultflow_projection_capacity_guard()')::oid::text AS oid")->oid;
        return hash('sha256',json_encode([$dbs,$root,$table,$function,
            $function === null ? null : DB::selectOne('SELECT pg_get_functiondef(CAST(? AS oid)) AS definition',[$function]),
            $table === null ? [] : DB::select('SELECT oid::text AS oid,tgenabled,pg_get_triggerdef(oid) AS definition FROM pg_trigger WHERE tgrelid=CAST(? AS oid) AND NOT tgisinternal ORDER BY tgname',[$table]),
            $table === null ? null : DB::table('public.vaultflow_projection_capacity')->orderBy('singleton')->get()->all()],JSON_THROW_ON_ERROR));
    }

    private function peerWitness(\Symfony\Component\Process\Process $peer, int &$offset, string $kind): array
    {
        $deadline = hrtime(true)+30_000_000_000;
        do {
            $peer->checkTimeout();
            $output = $peer->getOutput();
            self::assertLessThan(16384,strlen($output));
            $lineEnd = strpos($output,"\n",$offset);
            if ($lineEnd !== false) {
                $line = substr($output,$offset,$lineEnd-$offset);
                $offset = $lineEnd+1;
                $message = json_decode($line,true,8,JSON_THROW_ON_ERROR);
                self::assertSame($kind,$message['kind']);
                return $message['witness'];
            }
            if (!$peer->isRunning() && strlen($peer->getOutput()) === strlen($output)) {
                self::fail('Independent projection peer stopped before expected witness.');
            }
            usleep(10000);
        } while (hrtime(true)<$deadline);
        self::fail('Independent projection peer deadline exceeded.');
    }

    public function test_projection_role_denies_public_readable_peer_and_worker_identity_drift(): void
    {
        $before = $this->rootTopologyFingerprint();
        $cfg = config('database.connections.pgsql');
        $input = new \Symfony\Component\Process\InputStream();
        $peer = new \Symfony\Component\Process\Process([PHP_BINARY,base_path('tests/Support/projection-role-peer.php')],
            base_path(),['APP_ENV'=>'testing','APP_KEY'=>config('app.key'),'DB_CONNECTION'=>'pgsql',
                'DB_DATABASE'=>'vaultflow_test','DB_HOST'=>(string)$cfg['host'],'DB_PORT'=>(string)$cfg['port'],
                'DB_USERNAME'=>(string)$cfg['username'],'DB_PASSWORD'=>(string)$cfg['password'],'DB_URL'=>false,
                'CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','QUEUE_CONNECTION'=>'sync']);
        $peer->setTimeout(120);
        $peer->setInput($input);
        $offset = 0;
        $ready = null;
        $aWitness = null;
        $peer->start();
        try {
            $ready = $this->peerWitness($peer,$offset,'ready');
            $this->withAdmittedProjectionLease(function (array $env, $slots, \Closure $make, \Tests\Support\ProjectionSyntheticRole $role)
                use ($peer,$input,&$offset,$ready,&$aWitness): void {
                $role->installPublicCanary();
                $aWitness = $role->canaryWitness();
                self::assertNotSame($ready['db_oid'],$aWitness['db_oid']);
                self::assertNotSame($ready['role_oid'],$aWitness['role_oid']);
                self::assertNotSame($ready['admin_pid'],$aWitness['admin_pid']);
                self::assertSame($ready['server_pin'],$aWitness['server_pin']);
                $role->assertCanaryPublicTo($ready['role_oid']);
                $role->assertNoOtherDatabaseConnections();
                $input->write(json_encode(['kind'=>'cross','role_oid'=>$aWitness['role_oid']],JSON_THROW_ON_ERROR)."\n");
                self::assertSame($ready,$this->peerWitness($peer,$offset,'cross'));
                [$owner,$goal] = $this->fixture([], '10.00','12.00','2.00','0.00');
                $bearer = $owner->createToken('Synthetic B01 identity', ['*'], now()->addMinutes(10))->plainTextToken;
                $url = '/api/v1/goals/'.$goal->id.'/projection?months=1&target_direction=at_least';
                $runtime = \App\Services\Infrastructure\ProjectionRouteRuntime::class;
                $this->realBearer($url,$bearer)->assertOk();
                foreach ([
                    ['VAULTFLOW_PROJECTION_DB_ROLE_OID'=>(string)((int)$env['VAULTFLOW_PROJECTION_DB_ROLE_OID']+1)],
                    ['VAULTFLOW_PROJECTION_DB_OID'=>(string)((int)$env['VAULTFLOW_PROJECTION_DB_OID']+1)],
                    ['VAULTFLOW_PROJECTION_DB_OWNER_OID'=>(string)((int)$env['VAULTFLOW_PROJECTION_DB_OWNER_OID']+1)],
                    ['VAULTFLOW_PROJECTION_DB_SERVER_PIN'=>str_repeat('0',64)],
                    ['VAULTFLOW_PROJECTION_DB_USERNAME'=>'vaultflow_test'],
                    ['VAULTFLOW_PROJECTION_DB_ROLE_OID'=>''],
                ] as $override) {
                    $this->app->instance($runtime,$make(PHP_BINARY,20000,4194304,$override));
                    $response = $this->realBearer($url,$bearer)->assertStatus(500);
                    self::assertSame(['success'=>false,'message'=>'Internal server error','errors'=>null],$response->json());
                    $role->assertSessionsReleased();
                }
                $this->app->instance($runtime,$make());
                $response = $this->realBearer($url,$bearer)->assertOk();
                self::assertSame(['1000','1200'],array_column($response->json('data.scenarios.0.months'),'balance_minor'));
                $role->assertSessionsReleased();
                self::assertSame($aWitness,$role->canaryWitness());
            });
            // A's real role and DB are gone while B remains live, with identical
            // admin PID, database/role OIDs, ACL and public sentinel.
            self::assertSame(0,(int)DB::table('pg_database')->where('oid',$aWitness['db_oid'])->count());
            self::assertSame(0,(int)DB::table('pg_roles')->where('oid',$aWitness['role_oid'])->count());
            self::assertSame(0,(int)DB::table('pg_stat_activity')->where('usesysid',$aWitness['role_oid'])->count());
            $input->write("{\"kind\":\"witness\"}\n");
            self::assertSame($ready,$this->peerWitness($peer,$offset,'witness'));
            self::assertSame($before,$this->rootTopologyFingerprint());
        } finally {
            if ($peer->isRunning()) {
                $input->write("{\"kind\":\"stop\"}\n");
                $input->close();
                try {
                    self::assertSame($ready,$this->peerWitness($peer,$offset,'done'));
                    self::assertSame(0,$peer->wait(),'Independent peer failed to clean up.');
                } finally {
                    if ($peer->isRunning()) $peer->stop(0,9);
                }
            }
        }
        self::assertNotNull($ready);
        self::assertSame(0,(int)DB::table('pg_database')->where('oid',$ready['db_oid'])->count());
        self::assertSame(0,(int)DB::table('pg_roles')->where('oid',$ready['role_oid'])->count());
        self::assertSame(0,(int)DB::table('pg_stat_activity')->where('usesysid',$ready['role_oid'])->count());
        self::assertSame($before,$this->rootTopologyFingerprint());
    }

    public function test_projection_read_credential_rejects_distinct_read_pdo(): void
    {
        $this->withAdmittedProjectionLease(function (): void {
            [$owner,$goal] = $this->fixture();
            $issued = $owner->createToken('Synthetic primary proof', ['*'], now()->addMinutes(10));
            $owner->withAccessToken($issued->accessToken);
            $credential = app(\App\Services\Infrastructure\ProjectionReadCredential::class);
            $db = DB::connection();
            $pdo = $db->getPdo();
            self::assertSame($pdo,$db->getReadPdo());
            $credential->authorize($owner,$issued->plainTextToken);
            $cfg = config('database.connections.pgsql');
            $peer = new \PDO('pgsql:host=127.0.0.1;port='.$cfg['port'].';dbname='.$cfg['database'].';sslmode=disable',
                $cfg['username'],$cfg['password'],[\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION,\PDO::ATTR_PERSISTENT=>false]);
            self::assertNotSame($pdo,$peer);
            self::assertNotSame($pdo->query('SELECT pg_backend_pid()')->fetchColumn(),$peer->query('SELECT pg_backend_pid()')->fetchColumn());
            try {
                $db->setReadPdo($peer);
                self::assertSame($peer,$db->getReadPdo());
                try {
                    $credential->authorize($owner,$issued->plainTextToken);
                    self::fail('Distinct read PDO admitted.');
                } catch (\Illuminate\Auth\AuthenticationException) {
                    self::assertSame($pdo,$db->getPdo());
                }
            } finally {
                $db->setReadPdo(null);
                unset($peer);
            }
            self::assertSame($pdo,$db->getReadPdo());
            $credential->authorize($owner,$issued->plainTextToken);
            $this->realBearer('/api/v1/goals/'.$goal->id.'/projection',$issued->plainTextToken)->assertOk();
        });
    }

    public function test_projection_role_teardown_rejects_collision_drift_and_live_sessions(): void
    {
        $this->withAdmittedProjectionLease(function (array $env, $slots, \Closure $make, \Tests\Support\ProjectionSyntheticRole $role): void {
            $lease = \Tests\Support\SyntheticPostgresDatabase::current();
            $config = config('database.connections.pgsql');
            $pdo = DB::connection()->getPdo();
            $oid = $env['VAULTFLOW_PROJECTION_DB_ROLE_OID'];
            $statement = $pdo->prepare("SELECT shobj_description(oid,'pg_authid') FROM pg_roles WHERE oid::text=? AND rolname=?");
            $statement->execute([$oid,$lease]);
            $marker = $statement->fetchColumn();
            self::assertIsString($marker);
            self::assertMatchesRegularExpression('/\Avaultflow-b01:[a-f0-9]{64}\z/D',$marker);
            $statement->closeCursor();
            try {
                \Tests\Support\ProjectionSyntheticRole::create($lease,$config);
                self::fail('Existing role adopted.');
            } catch (\RuntimeException $error) {
                self::assertSame('Projection role provisioning failed; no adoption or retry.',$error->getMessage());
            }
            self::assertSame($oid,$role->environment()['VAULTFLOW_PROJECTION_DB_ROLE_OID']);
            // Mutate only the exact role just created by this fixture. A
            // mismatched marker must prohibit destructive teardown.
            $quoted = '"'.$lease.'"';
            self::assertSame($oid,DB::selectOne('SELECT oid::text AS oid FROM pg_roles WHERE rolname=?',[$lease])->oid);
            $pdo->exec("COMMENT ON ROLE $quoted IS 'vaultflow-b01:synthetic-mismatch'");
            try {
                try {
                    $role->destroy();
                    self::fail('Mismatched role marker accepted for teardown.');
                } catch (\RuntimeException $error) {
                    self::assertSame('Projection role identity changed; retain lease.',$error->getMessage());
                }
            } finally {
                self::assertSame($oid,DB::selectOne('SELECT oid::text AS oid FROM pg_roles WHERE rolname=?',[$lease])->oid);
                $pdo->exec("COMMENT ON ROLE $quoted IS '$marker'");
            }

            // Physically distinct administrator, same DB/role name, is not
            // the administrative PDO that owns this lease's role.
            $replacement = new \PDO('pgsql:host=127.0.0.1;port='.$config['port'].';dbname='.$lease.';sslmode=disable',
                $config['username'],$config['password'],[\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION,\PDO::ATTR_PERSISTENT=>false]);
            $db = DB::connection();
            try {
                self::assertNotSame($pdo->query('SELECT pg_backend_pid()')->fetchColumn(),$replacement->query('SELECT pg_backend_pid()')->fetchColumn());
                $db->setPdo($replacement);
                try {
                    $role->destroy();
                    self::fail('Replacement administrator admitted for teardown.');
                } catch (\RuntimeException $error) {
                    self::assertSame('Projection administrative connection changed; retain lease.',$error->getMessage());
                }
            } finally {
                $db->setPdo($pdo);
                $db->setReadPdo(null);
                unset($replacement);
            }

            // Genuine live restricted login must block destructive cleanup.
            $active = new \PDO('pgsql:host=127.0.0.1;port='.$config['port'].';dbname='.$lease.';sslmode=disable',
                $lease,$env['VAULTFLOW_PROJECTION_DB_PASSWORD'],[\PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION,\PDO::ATTR_PERSISTENT=>false]);
            try {
                self::assertSame($oid,$active->query('SELECT oid::text FROM pg_roles WHERE rolname=current_user')->fetchColumn());
                try {
                    $role->destroy();
                    self::fail('Live projection session admitted for teardown.');
                } catch (\PHPUnit\Framework\AssertionFailedError $error) {
                    self::assertStringContainsString('Projection database sessions were not released.',$error->getMessage());
                }
                self::assertSame($oid,$active->query('SELECT oid::text FROM pg_roles WHERE rolname=current_user')->fetchColumn());
            } finally {
                unset($active);
            }
            $role->assertSessionsReleased();
            self::assertSame($oid,$role->environment()['VAULTFLOW_PROJECTION_DB_ROLE_OID']);
            // Owning fixture now performs its ordinary OID-pinned teardown.
        });
    }

    private function reject(callable $operation,string $key): void
    {
        try {
            $operation();
            self::fail('Invalid projection input accepted.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey($key,$error->errors());
        }
    }
}
