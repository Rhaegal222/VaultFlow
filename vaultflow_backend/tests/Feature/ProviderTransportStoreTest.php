<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\PostgresProviderTransportStore;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProviderTransportStoreTest extends TestCase
{
    private function manifest(string $version = 'v1', int $bytes = 128, int $limit = 2): ProviderTransportManifest
    {
        return new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', $version,
            [MarketDataCapability::fx('EUR', 'USD', 'historical')], 400, $limit),
            ['rate' => new ProviderHttpEndpoint('market.example.test', '/v1/rates')], $bytes);
    }

    public function test_durable_binding_immutability_and_quota_across_versions(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p4_transport_test_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p4_transport_test' => array_replace(config('database.connections.pgsql'), ['search_path' => $schema])]);
            DB::setDefaultConnection('p4_transport_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $migration = require database_path('migrations/2026_11_29_204200_create_market_provider_transport_bindings.php');
            $migration->up();
            DB::transaction(fn () => $migration->down());
            $migration->up();
            $lifecycle = require database_path('migrations/2026_11_29_204300_create_market_provider_lifecycle.php');
            $lifecycle->up();
            DB::transaction(fn () => $lifecycle->down());
            $lifecycle->up();

            $store = new PostgresProviderTransportStore();
            $first = $this->manifest();
            $second = $this->manifest('v2');
            self::assertSame('unregistered', $store->acquire($first)?->reason);
            $store->bind($first);
            (new PostgresProviderTransportStore())->bind($first);
            $store->bind($second);
            self::assertSame('inactive', $store->acquire($first)?->reason);
            $store->activate($first);
            $store->activate($first);
            $store->activate($second);
            try {
                $store->bind($this->manifest(bytes: 129));
                self::fail('Conflicting same-version manifest accepted.');
            } catch (DomainException) {
                self::assertSame(2, DB::table('market_provider_manifest_bindings')->count());
            }
            self::assertSame('unregistered', $store->acquire($this->manifest(bytes: 129))?->reason);
            self::assertSame('temporarily_unavailable', DB::transaction(fn () => $store->acquire($first))?->reason);

            // Freeze the counter to the currently observed minute just before each assertion;
            // this test is not a real-time sleep or vendor rate measurement.
            self::assertNull($store->acquire($first));
            DB::statement('UPDATE market_provider_quota SET minute_window = floor(extract(epoch from clock_timestamp()) / 60)::bigint, attempts = 1');
            self::assertNull($store->acquire($second));
            DB::statement('UPDATE market_provider_quota SET minute_window = floor(extract(epoch from clock_timestamp()) / 60)::bigint, attempts = 2');
            self::assertSame('rate_limited', $store->acquire($first)?->reason);
            self::assertSame(1, DB::table('market_provider_quota')->count());
            DB::statement('UPDATE market_provider_quota SET minute_window = floor(extract(epoch from clock_timestamp()) / 60)::bigint - 1');
            self::assertNull($store->acquire($first));
            self::assertSame(1, (int) DB::table('market_provider_quota')->value('attempts'));

            $strict = $this->manifest('v3', limit: 1);
            $store->bind($strict);
            $store->activate($strict);
            DB::statement('UPDATE market_provider_quota SET minute_window = floor(extract(epoch from clock_timestamp()) / 60)::bigint, attempts = 1');
            self::assertSame('rate_limited', $store->acquire($second)?->reason);
            $store->revoke($strict, 'retired');
            $store->revoke($strict, 'retired');
            self::assertSame('revoked', $store->acquire($strict)?->reason);
            try {
                $store->activate($strict);
                self::fail('Revoked manifest reactivated.');
            } catch (DomainException) {
                self::assertSame(1, DB::table('market_provider_revocations')->count());
            }
            try {
                $store->revoke($strict, 'security');
                self::fail('Revocation rewritten.');
            } catch (DomainException) {
                self::assertSame('retired', DB::table('market_provider_revocations')->value('reason'));
            }
            $neverActive = $this->manifest('v4');
            $store->bind($neverActive);
            $store->revoke($neverActive, 'security');
            self::assertSame('revoked', $store->acquire($neverActive)?->reason);
            try {
                DB::transaction(fn () => $lifecycle->down());
                self::fail('Populated lifecycle rollback accepted.');
            } catch (\RuntimeException $error) {
                self::assertSame('Provider lifecycle history requires review before rollback.', $error->getMessage());
            }

            foreach ([
                fn () => DB::table('market_provider_activations')->update(['requests_per_minute' => 999]),
                fn () => DB::table('market_provider_revocations')->delete(),
                fn () => DB::statement('TRUNCATE market_provider_revocations'),
                fn () => DB::table('market_provider_manifest_bindings')->update(['fingerprint' => str_repeat('a', 64)]),
                fn () => DB::table('market_provider_manifest_bindings')->delete(),
                fn () => DB::statement('TRUNCATE market_provider_manifest_bindings CASCADE'),
            ] as $operation) {
                try {
                    DB::transaction($operation);
                    self::fail('Immutable binding mutated.');
                } catch (QueryException $error) {
                    self::assertSame('23514', $error->errorInfo[0]);
                }
            }
            try {
                DB::transaction(fn () => DB::statement('TRUNCATE market_provider_manifest_bindings'));
                self::fail('Referenced binding truncated.');
            } catch (QueryException $error) {
                self::assertSame('0A000', $error->errorInfo[0]);
            }
            self::assertSame(4, DB::table('market_provider_manifest_bindings')->count());
            self::assertSame(3, DB::table('market_provider_activations')->count());
            self::assertSame(2, DB::table('market_provider_revocations')->count());
            try {
                DB::transaction(fn () => $migration->down());
                self::fail('Populated binding rollback accepted.');
            } catch (\RuntimeException $error) {
                self::assertSame('Provider binding history requires review before rollback.', $error->getMessage());
            }
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p4_transport_test');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }
}
