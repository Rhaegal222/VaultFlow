<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\PostgresProviderTransportStore;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ProviderQuotaConcurrencyTest extends TestCase
{
    public function test_independent_versions_share_atomic_attempt_limit(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p4_quota_test_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p4_quota_test' => array_replace(config('database.connections.pgsql'), ['search_path' => $schema])]);
            DB::setDefaultConnection('p4_quota_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $migration = require database_path('migrations/2026_11_29_204200_create_market_provider_transport_bindings.php');
            $migration->up();
            (require database_path('migrations/2026_11_29_204300_create_market_provider_lifecycle.php'))->up();
            // The quota is a fixed minute window. Retry an isolated provider ID if the
            // independent workers happen to cross a real database clock minute boundary.
            for ($round = 1; $round <= 3; $round++) {
                $id = 'synthetic-race-'.$round;
                foreach (['v1', 'v2', 'v3'] as $version) {
                    $manifest = new ProviderTransportManifest(
                        new MarketDataProviderDefinition($id, $version, [MarketDataCapability::fx('EUR', 'USD', 'historical')], 400, 2),
                        ['rate' => new ProviderHttpEndpoint('market.example.test', '/rates')], 128);
                    $store = new PostgresProviderTransportStore();
                    $store->bind($manifest);
                    $store->activate($manifest);
                }
                [$before, $after, $results] = $this->runWorkers($schema, $id);
                if ($before !== $after) {
                    continue;
                }
                self::assertSame(['admitted', 'admitted', 'rate_limited'], $results);
                self::assertSame(2, (int) DB::table('market_provider_quota')->where('provider_id', $id)->value('attempts'));
                self::assertSame(1, DB::table('market_provider_quota')->where('provider_id', $id)->count());
                return;
            }
            self::fail('Unable to observe all independent workers in one quota minute.');
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p4_quota_test');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function runWorkers(string $schema, string $id): array
    {
        $lock = random_int(100000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach (['v1', 'v2', 'v3'] as $version) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_provider_quota.php'),
                    $schema, (string) $lock, $id, $version], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                ]);
                $worker->setTimeout(25);
                $workers[] = $worker;
                $worker->start();
                self::assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY')));
            }
            $before = $this->minute();
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                self::assertTrue($worker->isSuccessful(), 'Independent quota worker failed.');
                self::assertSame(1, preg_match('/RESULT=(admitted|rate_limited)\b/', $worker->getOutput(), $match));
                $results[] = $match[1];
            }
            $after = $this->minute();
            sort($results);

            return [$before, $after, $results];
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }
    }

    private function minute(): int
    {
        return (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()) / 60)::bigint AS minute')->minute;
    }
}
