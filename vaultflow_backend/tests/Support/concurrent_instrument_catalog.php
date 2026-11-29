<?php

declare(strict_types=1);

// Test-only worker, limited to a separately created synthetic schema.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use Illuminate\Support\Facades\DB;

$schema = $argv[1] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p4_catalog_test_[a-f0-9]{16}$/D', $schema)) {
    exit(2);
}

try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    $lock = (int) $argv[2];
    $metadata = new InstrumentVersion('synthetic-race', (int) $argv[3], 'equity', 'EUR', 'TEST-A',
        $argv[4], ['test-provider' => 'external-race'], 'active',
        new DateTimeImmutable('2020-01-01T00:00:00Z'), new DateTimeImmutable('2020-01-02T00:00:00Z'), 'synthetic-catalog');
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $outcome = (new InstrumentCatalogRepository())->record($metadata) ? 'created' : 'replayed';
    } catch (InvalidArgumentException) {
        $outcome = 'rejected';
    } finally {
        DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
    fwrite(STDOUT, 'RESULT='.$outcome."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent instrument catalog worker failed.\n");
    exit(1);
}
