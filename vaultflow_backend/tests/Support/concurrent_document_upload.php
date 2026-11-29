<?php
declare(strict_types=1);

// Test-only subprocess: never run against an application database.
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
    $lock = (int) $argv[2];
    // Signal that the independent connection is ready, then wait at a shared barrier.
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('concurrent.txt', 'Synthetic concurrent document '.$lock);
        $document = $app->make(\App\Services\Documents\DocumentIngestionService::class)->ingest($owner, $file);
        fwrite(STDOUT, "ID=".$document->id."\n");
    } finally {
        \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
} catch (\Throwable) {
    fwrite(STDERR, "Concurrent test worker failed.\n");
    exit(1);
}
