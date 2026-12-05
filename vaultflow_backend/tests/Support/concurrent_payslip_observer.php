<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Payslips\PayslipImportObservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$schema = $argv[1] ?? '';
$ownerId = $argv[2] ?? '';
$document = $argv[3] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p5_payroll_race_[a-f0-9]{16}$/D', $schema)
    || ! ctype_digit($ownerId) || ! Str::isUuid($document)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema, pg_backend_pid() AS pid');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    DB::statement("SET statement_timeout = '5s'");
    DB::statement("SET lock_timeout = '3s'");
    DB::statement('SET SESSION CHARACTERISTICS AS TRANSACTION ISOLATION LEVEL READ COMMITTED, READ ONLY');
    $owner = User::findOrFail((int) $ownerId);
    $observer = app(PayslipImportObservation::class);
    $result = ['pid' => (int) $scope->pid,
        'exact' => $observer->observe($owner, $document, 1),
        'different' => $observer->observe($owner, $document, 2)];
    fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent synthetic payroll observer failed.\n");
    exit(1);
}
