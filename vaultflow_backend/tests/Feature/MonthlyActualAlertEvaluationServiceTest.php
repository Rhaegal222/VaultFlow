<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Alerts\MonthlyActualEvidenceSource;
use App\Models\Asset;
use App\Models\User;
use App\Services\Alerts\MonthlyActualAlertEvaluationService;
use App\Services\Alerts\MonthlyActualAlertEvaluator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

final class MonthlyActualAlertEvaluationServiceTest extends TestCase
{
    /** Committed synthetic fixtures, no migration or cleanup in the public schema. */
    private function isolated(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        $original = config('database.connections.pgsql.search_path');
        self::assertSame('public', $original);
        $schema = 'p5_alert_scope_'.bin2hex(random_bytes(12));
        self::assertMatchesRegularExpression('/^p5_alert_scope_[0-9a-f]{24}$/D', $schema);
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.pgsql.search_path' => $schema]);
            DB::purge('pgsql');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $scenario();
        } finally {
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $original]);
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic alert account', 'type' => 'LIQUIDITY']);
        $rule = ['owner_id' => $owner->id, 'metric' => 'income_minor', 'month' => '2024-02',
            'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
            'currency' => 'EUR', 'scale' => 2, 'required_asset_ids' => [$asset->id],
            'threshold_minor' => '0', 'operator' => 'eq'];
        return [$owner, $asset, $rule];
    }

    private function source(): MonthlyActualEvidenceSource
    {
        return new class implements MonthlyActualEvidenceSource {
            public array $calls = [];
            public string $state = 'known';

            public function monthlyActual(User $owner, array $assetIds, string $month, string $currency, int $scale, string $metric): array
            {
                $this->calls[] = [$owner->id, $assetIds, $month, $currency, $scale, $metric];
                if ($this->state === 'error') {
                    throw new RuntimeException('Synthetic producer failure.');
                }
                return ['contract' => 'scoped_monthly_actual_alert_evidence_v1', 'status' => $this->state,
                    'metric' => $metric, 'month' => $month, 'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
                    'currency' => $currency, 'scale' => $scale, 'required_asset_ids' => $assetIds,
                    'scope_is_owner_wide' => false, 'posting_authority' => false, 'notification_authority' => false,
                    'value_minor' => $this->state === 'known' ? '0' : null,
                    'blockers' => $this->state === 'known' ? [] : ['synthetic-unqualified'],
                    'attestations' => array_map(static fn ($id) => ['asset_id' => $id,
                        'current_validity' => 'current', 'attestation_id' => 'synthetic-attestation',
                        'attestation_digest' => str_repeat('a', 64)], $assetIds)];
            }
        };
    }

    public function test_fresh_trusted_source_is_queried_for_each_owner_scoped_evaluation(): void
    {
        $this->isolated(function (): void {
            [$owner, $asset, $rule] = $this->fixture();
            $source = $this->source();
            $service = new MonthlyActualAlertEvaluationService($source, new MonthlyActualAlertEvaluator());
            self::assertTrue($service->evaluate($owner, $rule)['matches']);
            foreach (['stale', 'unknown', 'error'] as $state) {
                $source->state = $state;
                $result = $service->evaluate($owner, $rule);
                self::assertSame($state, $result['evidence_status']);
                self::assertNull($result['matches']);
                self::assertFalse($result['notification_authority']);
                self::assertFalse($result['resolution_authority']);
            }
            self::assertSame(array_fill(0, 4, [$owner->id, [$asset->id], '2024-02', 'EUR', 2, 'income_minor']), $source->calls);
        });
    }

    public function test_foreign_missing_and_invalid_scope_never_reach_producer(): void
    {
        $this->isolated(function (): void {
            [$owner, $asset, $rule] = $this->fixture();
            $other = User::factory()->create();
            $foreign = Asset::create(['user_id' => $other->id, 'name' => 'Synthetic foreign account', 'type' => 'LIQUIDITY']);
            $source = $this->source();
            $service = new MonthlyActualAlertEvaluationService($source, new MonthlyActualAlertEvaluator());
            foreach ([$foreign->id, '00000000-0000-4000-8000-000000000001'] as $id) {
                $result = $service->evaluate($owner, array_replace($rule, ['required_asset_ids' => [$id]]));
                self::assertSame('error', $result['evidence_status']);
                self::assertNull($result['matches']);
            }
            foreach ([[$other, $rule], [$owner, array_replace($rule, ['operator' => null])]] as [$actor, $invalid]) {
                try {
                    $service->evaluate($actor, $invalid);
                    self::fail('Invalid owner or rule admitted.');
                } catch (InvalidArgumentException) {
                    self::assertSame([], $source->calls);
                }
            }
            try {
                DB::transaction(fn () => $service->evaluate($owner, $rule));
                self::fail('Existing transaction admitted.');
            } catch (LogicException) {
                self::assertSame([], $source->calls);
            }
            self::assertSame([], $source->calls);
        });
    }
}
