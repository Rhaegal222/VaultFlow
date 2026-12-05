<?php

declare(strict_types=1);

// Isolated PostgreSQL test worker, not a production command.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || DB::selectOne('SELECT current_database() AS name')->name !== 'vaultflow_test') {
    exit(2);
}
try {
    $owner = User::findOrFail((int) $argv[1]);
    $pid = DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    fwrite(STDOUT, "PID=".$pid."\n");
    fflush(STDOUT);
    $called = false;
    try {
        app(StatementRevisionReview::class)->withVerifiedConsumptionScope(
            $owner, $argv[2], $argv[3], $argv[4],
            function (array $scope) use (&$called): void {
                if (DB::transactionLevel() !== 1 || $scope['activation_authority'] !== false
                    || $scope['posting_consumption'] !== null) {
                    throw new \LogicException('Unexpected scope.');
                }
                $called = true;
            }, requireRoot: true);
        fwrite(STDOUT, $called ? "ACCEPTED\n" : "INVALID\n");
    } catch (ValidationException) {
        fwrite(STDOUT, $called ? "INVALID\n" : "DENIED\n");
    }
    if (DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
        exit(3);
    }
} catch (\Throwable) {
    fwrite(STDERR, "Scope test worker failed.\n");
    exit(1);
}
