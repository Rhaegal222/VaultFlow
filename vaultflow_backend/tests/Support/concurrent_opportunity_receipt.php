<?php

declare(strict_types=1);

// Test-only worker restricted to an independently created synthetic schema.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

$schema = $argv[1] ?? '';
$stream = $argv[2] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p4_opportunity_test_[a-f0-9]{16}$/D', $schema)
    || ! preg_match('/^[a-f0-9]{64}$/D', $stream)) {
    exit(2);
}

try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema, pg_backend_pid() AS pid');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    fwrite(STDOUT, 'READY='.$scope->pid."\n");
    fflush(STDOUT);
    try {
        DB::table('declared_opportunity_receipts')->insert([
            'user_id' => 1, 'stream_digest' => $stream, 'event_key_digest' => hash('sha256', 'same-event'),
            'event_digest' => hash('sha256', 'peer-content'), 'revision_digest' => hash('sha256', 'same-revision'),
            'sequence' => 1, 'state' => 'declared', 'effective_at' => '2020-01-01T00:00:00Z',
            'known_at' => '2020-01-02T00:00:00Z', 'available_until' => '2020-01-10T00:00:00Z',
        ]);
        $result = 'created';
    } catch (QueryException $exception) {
        if (! in_array((string) $exception->getCode(), ['23514', '23505'], true)) {
            throw $exception;
        }
        $result = 'rejected';
    }
    fwrite(STDOUT, 'RESULT='.$result."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent opportunity receipt worker failed.\n");
    exit(1);
}
