<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\PostgresProviderTransportStore;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use Illuminate\Support\Facades\DB;

$schema = $argv[1] ?? '';
$id = $argv[3] ?? '';
$version = $argv[4] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p4_quota_test_[a-f0-9]{16}$/D', $schema)
    || ! preg_match('/^synthetic-race-[1-3]$/D', $id)
    || ! in_array($version, ['v1', 'v2', 'v3'], true)) {
    exit(2);
}

try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    $manifest = new ProviderTransportManifest(new MarketDataProviderDefinition($id, $version,
        [MarketDataCapability::fx('EUR', 'USD', 'historical')], 400, 2),
        ['rate' => new ProviderHttpEndpoint('market.example.test', '/rates')], 128);
    $lock = (int) $argv[2];
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $outcome = (new PostgresProviderTransportStore())->acquire($manifest);
    } finally {
        DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
    fwrite(STDOUT, 'RESULT='.($outcome?->reason ?? 'admitted')."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent quota worker failed.\n");
    exit(1);
}
