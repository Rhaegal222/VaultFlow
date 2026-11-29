<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class InstrumentCatalogConcurrencyTest extends TestCase
{
    public function test_independent_writers_serialize_replays_and_conflicts_with_immutable_history(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);

        // Dedicated empty schema, no production guard bypass and no shared fixture teardown.
        $schema = 'p4_catalog_test_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p4_catalog_test' => array_replace(
                config('database.connections.pgsql'), ['search_path' => $schema]
            )]);
            DB::setDefaultConnection('p4_catalog_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $migration = require database_path('migrations/2026_11_29_204000_create_instrument_catalog_versions.php');
            $migration->up();
            // Empty rollback and recreate must work before exercising committed history.
            DB::transaction(fn () => $migration->down());
            $migration->up();
            $extension = require database_path('migrations/2026_11_29_204100_extend_instrument_catalog_metadata.php');
            $extension->up();
            DB::transaction(fn () => $extension->down());
            DB::table('instrument_catalog_versions')->insert([
                'instrument_id' => 'synthetic-upgrade', 'version' => 1, 'asset_class' => 'equity',
                'currency' => 'EUR', 'market' => 'TEST-A', 'ticker' => 'LEGACY',
                'external_identifiers' => '{}', 'status' => 'active',
                'effective_at' => '2020-01-01T00:00:00Z', 'known_at' => '2020-01-02T00:00:00Z',
                'source' => 'synthetic-catalog',
            ]);
            $extension->up();
            $legacyCutoff = new DateTimeImmutable('2020-02-01');
            $legacy = (new InstrumentCatalogRepository())->asOf('synthetic-upgrade', $legacyCutoff, $legacyCutoff);
            self::assertNotNull($legacy);
            self::assertSame('LEGACY', $legacy->ticker);
            self::assertNull($legacy->metadata->quoteConvention);
            self::assertNull($legacy->metadata->sourceRevision);
            self::assertNull($legacy->metadata->quantityScale);

            self::assertSame(['created', 'replayed'], $this->race($schema, 1, ['ONE', 'ONE']));
            self::assertSame(['created', 'rejected'], $this->race($schema, 2, ['TWO-A', 'TWO-B']));
            self::assertSame(2, DB::table('instrument_catalog_versions')->where('instrument_id', 'synthetic-race')->count());
            self::assertSame('ONE', DB::table('instrument_catalog_versions')->where('instrument_id', 'synthetic-race')->where('version', 1)->value('ticker'));
            $cutoff = new DateTimeImmutable('2020-02-01');
            $current = (new InstrumentCatalogRepository())->asOf('synthetic-race', $cutoff, $cutoff);
            self::assertSame(2, $current?->version);
            self::assertContains($current?->ticker, ['TWO-A', 'TWO-B']);

            try {
                DB::transaction(fn () => $extension->down());
                self::fail('Populated catalog metadata rollback was permitted.');
            } catch (RuntimeException $error) {
                self::assertSame('Instrument catalog metadata requires review before rollback.', $error->getMessage());
            }
            self::assertSame(3, DB::table('instrument_catalog_versions')->count());

            try {
                DB::transaction(fn () => $migration->down());
                self::fail('Populated catalog rollback was permitted.');
            } catch (RuntimeException $error) {
                self::assertSame('Instrument catalog history requires review before rollback.', $error->getMessage());
            }
            self::assertSame(2, DB::table('instrument_catalog_versions')->where('instrument_id', 'synthetic-race')->count());
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p4_catalog_test');
            // Only the independently generated test schema on the verified test database.
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    /** @param list<string> $tickers */
    private function race(string $schema, int $version, array $tickers): array
    {
        $lock = random_int(100000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach ($tickers as $ticker) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_instrument_catalog.php'),
                    $schema, (string) $lock, (string) $version, $ticker], base_path(), [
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
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $outcomes = [];
            foreach ($workers as $worker) {
                $worker->wait();
                self::assertTrue($worker->isSuccessful(), 'Independent catalog worker failed.');
                self::assertSame(1, preg_match('/RESULT=(created|replayed|rejected)\b/', $worker->getOutput(), $match));
                $outcomes[] = $match[1];
            }
            sort($outcomes);

            return $outcomes;
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }
    }
}
