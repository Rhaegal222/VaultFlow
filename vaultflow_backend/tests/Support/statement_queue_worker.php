<?php

declare(strict_types=1);

// Test-only worker, never consume an application queue.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || config('queue.default') !== 'database'
    || config('queue.connections.database.connection') !== 'pgsql'
    || config('queue.connections.database.queue') !== 'p2-reconciliation-test'
    || config('queue.connections.database.table') !== 'jobs'
    || (int) config('queue.connections.database.retry_after') !== 90) {
    exit(2);
}
try {
    exit($kernel->call('queue:work', ['connection' => 'database', '--queue' => 'p2-reconciliation-test',
        '--once' => true, '--timeout' => 60, '--tries' => 5, '--sleep' => 0]));
} catch (\Throwable) {
    fwrite(STDERR, "Independent queue worker failed.\n");
    exit(1);
}
