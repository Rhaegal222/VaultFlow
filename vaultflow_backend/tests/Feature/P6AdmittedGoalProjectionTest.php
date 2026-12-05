<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FinancialGoal;
use App\Responses\ResultResponse;
use App\Services\GoalProjectionService;
use App\Services\Infrastructure\AdmittedGoalProjection;
use App\Services\Infrastructure\ProjectionAdmission;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

final class P6AdmittedGoalProjectionTest extends TestCase
{
    private const GOAL = '11111111-2222-4333-8444-555555555555';
    private const ABSENT = '11111111-2222-4333-8444-555555555556';

    private function fixture(?string $expectedDatabase = null): Connection
    {
        $name = 'projection_orm_fixture';
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $this->beforeApplicationDestroyed(static fn () => DB::purge($name));
        $db = DB::connection($name);
        self::assertSame($expectedDatabase ?? 'vaultflow_test', $db->getPdo()->query('SELECT current_database()')->fetchColumn());

        // Session-local synthetic tables shadow the normal tables only on this
        // dedicated connection. No migration reset or production table writes.
        $db->statement('CREATE TEMP TABLE financial_goals (id uuid PRIMARY KEY, user_id bigint NOT NULL, name text NOT NULL, target_amount numeric(15,2), starting_balance numeric(15,2), target_date date)');
        $db->statement('CREATE TEMP TABLE goal_scenarios (id uuid PRIMARY KEY, financial_goal_id uuid NOT NULL, name text NOT NULL, monthly_income numeric(15,2), monthly_fixed_expenses numeric(15,2), one_time_costs json)');
        $db->table('financial_goals')->insert(['id'=>self::GOAL, 'user_id'=>701, 'name'=>'Synthetic goal', 'target_amount'=>'12.00', 'starting_balance'=>'10.00']);
        $db->table('goal_scenarios')->insert(['id'=>'22222222-3333-4444-8555-666666666666', 'financial_goal_id'=>self::GOAL, 'name'=>'Synthetic scenario', 'monthly_income'=>'2.00', 'monthly_fixed_expenses'=>'0.00', 'one_time_costs'=>'[]']);

        return $db;
    }

    public function test_owner_reread_and_eloquent_relation_use_named_pinned_connection_and_exact_response(): void
    {
        $db = $this->fixture();
        $pdo = $db->getPdo();
        $pid = (int) $pdo->query('SELECT pg_backend_pid()')->fetchColumn();
        $peer = new ProjectionAdmission(DB::connection()->getPdo());
        $adapter = new AdmittedGoalProjection();
        $data = ['label'=>'Synthetic "quoted" label', 'amount'=>'1200'];
        $expected = new ResultResponse($data, 'Goal projection computed successfully');
        $response = $adapter->run($db, 701, self::GOAL, 1, 1,
            static function (FinancialGoal $goal) use ($db, $pdo, $pid, $peer, $data): array {
                self::assertSame($db, $goal->getConnection());
                self::assertSame($pdo, $goal->getConnection()->getReadPdo());
                self::assertSame('Synthetic goal', $goal->name);
                self::assertSame(701, (int) $goal->user_id);
                self::assertFalse($goal->relationLoaded('scenarios'));
                $relation = $goal->scenarios();
                self::assertSame($db, $relation->getRelated()->getConnection());
                self::assertSame('Synthetic scenario', $relation->firstOrFail()->name);
                $state = $db->selectOne("SELECT pg_backend_pid() AS pid, current_setting('transaction_read_only') AS ro, current_setting('transaction_isolation') AS isolation");
                self::assertSame($pid, (int) $state->pid);
                self::assertSame('on', $state->ro);
                self::assertSame('repeatable read', $state->isolation);
                self::assertNull($peer->tryRun(702, 1, 1, static fn () => self::fail('Contended callback executed.')));
                return $data;
            });
        self::assertInstanceOf(ResultResponse::class, $response);
        self::assertSame($expected->getContent(), $response->getContent());
        self::assertSame($expected->getStatusCode(), $response->getStatusCode());
        self::assertSame($expected->headers->get('Content-Type'), $response->headers->get('Content-Type'));
        self::assertSame(0, $db->transactionLevel());
        self::assertSame('recovered', $peer->tryRun(702, 1, 1, static fn () => 'recovered'));
    }

    public function test_foreign_missing_and_contended_requests_never_invoke_projection(): void
    {
        $db = $this->fixture();
        $adapter = new AdmittedGoalProjection();
        $never = static fn () => self::fail('Unauthorized or denied projection executed.');
        foreach ([[702, self::GOAL, AccessDeniedHttpException::class], [701, self::ABSENT, ModelNotFoundException::class], [701, 'invalid', ModelNotFoundException::class]] as [$owner, $id, $type]) {
            try {
                $adapter->run($db, $owner, $id, 1, 1, $never);
                self::fail('Expected owner or identity rejection.');
            } catch (AccessDeniedHttpException|ModelNotFoundException $error) {
                self::assertInstanceOf($type, $error);
            }
            self::assertSame(0, $db->transactionLevel());
            self::assertFalse($db->getPdo()->inTransaction());
        }

        $peer = new ProjectionAdmission(DB::connection()->getPdo());
        $peer->tryRun(702, 1, 1, static function () use ($adapter, $db, $never): string {
            self::assertNull($adapter->run($db, 701, self::GOAL, 1, 1, $never));
            return 'held';
        });
        self::assertSame(0, $db->transactionLevel());
    }

    public function test_project_entrypoint_requires_bounded_engine_and_preserves_envelope_when_available(): void
    {
        $db = $this->fixture();
        $adapter = new AdmittedGoalProjection();

        // This specialist base predates the P4 engine. Its negative path
        // must pass; a later integrated candidate exercises the positive path.
        if (! is_callable([GoalProjectionService::class, 'parseHorizon'])) {
            try {
                $adapter->project($db, 701, self::GOAL, 1, 1, ['months'=>'1']);
                self::fail('Legacy engine was not rejected.');
            } catch (RuntimeException $error) {
                self::assertSame('Bounded projection engine unavailable.', $error->getMessage());
            }
            self::assertSame(0, $db->transactionLevel());
            return;
        }

        $goal = FinancialGoal::on($db->getName())->whereKey(self::GOAL)->firstOrFail();
        $expected = new ResultResponse((new GoalProjectionService())->projectGoal($goal, 1, 'at_least'), 'Goal projection computed successfully');
        $response = $adapter->project($db, 701, self::GOAL, 1, 1, ['months'=>'1', 'target_direction'=>'at_least']);
        self::assertInstanceOf(ResultResponse::class, $response);
        self::assertSame($expected->getContent(), $response->getContent());
        self::assertSame(200, $response->getStatusCode());
        self::assertSame(0, $db->transactionLevel());
    }

    public function test_joint_bounded_engine_has_literal_minor_unit_http_oracle(): void
    {
        $db = $this->fixture();
        $adapter = new AdmittedGoalProjection();
        self::assertTrue(is_callable([GoalProjectionService::class, 'parseHorizon']));
        self::assertTrue(is_callable([GoalProjectionService::class, 'parseDirection']));
        foreach (['at_least', null] as $direction) {
            $query = $direction === null ? ['months'=>'1'] : ['months'=>'1', 'target_direction'=>$direction];
            $response = $adapter->projectHttp($db, 701, self::GOAL, 1, 1, $query);
            self::assertSame(200, $response->getStatusCode());
            self::assertTrue($response->headers->hasCacheControlDirective('private'));
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $body = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
            self::assertTrue($body['success']);
            self::assertSame('nominal_declared_flows', $body['data']['goal']['basis']);
            self::assertCount(1, $body['data']['scenarios']);
            $scenario = $body['data']['scenarios'][0];
            self::assertSame([0, 1], array_column($scenario['months'], 'month'));
            self::assertSame(['1000', '1200'], array_column($scenario['months'], 'balance_minor'));
            self::assertSame($direction === null ? null : 1, $scenario['target_crossing_month']);
            self::assertSame($direction === null ? null : true, $scenario['reaches_target']);
            self::assertSame(0, $db->transactionLevel());
            self::assertFalse($db->getPdo()->inTransaction());
        }
        foreach ([['months'=>'601'], ['months'=>'1', 'target_direction'=>'invalid']] as $query) {
            try {
                $adapter->projectHttp($db, 701, self::GOAL, 1, 1, $query);
                self::fail('Invalid projection admitted.');
            } catch (\Illuminate\Validation\ValidationException) {
                self::assertSame(0, $db->transactionLevel());
                self::assertFalse($db->getPdo()->inTransaction());
            }
            $peer = new ProjectionAdmission(DB::connection()->getPdo());
            self::assertSame('released', $peer->tryRun(702, 1, 1, static fn () => 'released'));
        }
    }

    public function test_http_capacity_denial_uses_generic_503_without_retry_or_cache(): void
    {
        $db = $this->fixture();
        $adapter = new AdmittedGoalProjection();
        $peer = new ProjectionAdmission(DB::connection()->getPdo());
        $held = $peer->tryRun(702, 1, 1, static function () use ($adapter, $db): string {
            // Invalid query would fail if projection were invoked.
            $response = $adapter->projectHttp($db, 701, self::GOAL, 1, 1, ['months'=>'invalid']);
            self::assertSame(503, $response->getStatusCode());
            self::assertSame(['success'=>false, 'message'=>'Projection temporarily unavailable.', 'errors'=>null],
                json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
            self::assertTrue($response->headers->hasCacheControlDirective('private'));
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            self::assertFalse($response->headers->has('Retry-After'));
            self::assertSame(0, $db->transactionLevel());
            return 'held';
        });
        self::assertSame('held', $held);
        self::assertSame('released', $peer->tryRun(702, 1, 1, static fn () => 'released'));
    }

    public function test_generation_aware_adapter_denies_empty_and_stale_configuration(): void
    {
        \Tests\Support\SyntheticPostgresDatabase::run(function (): void {
            $db = $this->fixture(\Tests\Support\SyntheticPostgresDatabase::current());
            $admin = DB::connection()->getPdo();
            $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
            $migration->up();
            $adapter = new AdmittedGoalProjection();
            $query = ['months'=>'1', 'target_direction'=>'at_least'];
            $run = fn (int $generation) => $adapter->projectGenerationHttp($db, 701, self::GOAL, $generation, 1, 1, $query);
            self::assertSame(503, $run(1)->getStatusCode());
            $admin->exec('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 1, 1, 1, true)');
            $response = $run(1);
            self::assertSame(200, $response->getStatusCode());
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $body = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(['1000','1200'], array_column($body['data']['scenarios'][0]['months'], 'balance_minor'));
            self::assertSame(1, $body['data']['scenarios'][0]['target_crossing_month']);
            $admin->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2');
            self::assertSame(503, $run(1)->getStatusCode());
            self::assertSame(200, $run(2)->getStatusCode());
            $admin->exec('UPDATE public.vaultflow_projection_capacity SET generation = 3, enabled = false');
            self::assertSame(503, $run(3)->getStatusCode());
            self::assertSame(0, $db->transactionLevel());
            self::assertFalse($db->getPdo()->inTransaction());
        });
    }

    public function test_http_boundary_does_not_convert_owner_or_infrastructure_failure_to_capacity_denial(): void
    {
        $db = $this->fixture();
        $adapter = new AdmittedGoalProjection();
        try {
            $adapter->projectHttp($db, 702, self::GOAL, 1, 1, []);
            self::fail('Foreign owner was not rejected.');
        } catch (AccessDeniedHttpException $error) {
            self::assertSame(403, $error->getStatusCode());
        }
        try {
            $adapter->projectHttp($db, 701, self::GOAL, 0, 1, []);
            self::fail('Invalid trusted capacity was not rejected.');
        } catch (RuntimeException $error) {
            self::assertSame('Invalid projection admission context.', $error->getMessage());
        }
        self::assertSame(0, $db->transactionLevel());
    }
}
