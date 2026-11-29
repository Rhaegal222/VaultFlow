<?php

declare(strict_types=1);

// Test-only independent connection. Never run on an application database.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')) {
    exit(2);
}
try {
    $owner = \App\Models\User::findOrFail((int) $argv[1]);
    $lock = (int) $argv[4];
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $receipt = $app->make(\App\Services\Reconciliation\StatementImportApplication::class)
            ->import($owner, $argv[2], 1, $argv[3]);
        fwrite(STDOUT, "ID=".$receipt->id."\n");
    } finally {
        \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
} catch (\Throwable) {
    fwrite(STDERR, "Concurrent test worker failed.\n");
    exit(1);
}
