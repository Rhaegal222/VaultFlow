<?php

declare(strict_types=1);

// Synthetic worker: never execute outside the dedicated PostgreSQL test DB.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url') || $argc !== 4) {
    exit(2);
}

try {
    $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
    if ($pdo->query('SELECT current_database()')->fetchColumn() !== 'vaultflow_test') {
        exit(2);
    }
    $admission = new \App\Services\Infrastructure\ProjectionAdmission($pdo);
    $result = $admission->tryRun((int) $argv[1], (int) $argv[2], (int) $argv[3],
        static function (PDO $connection): string {
            fwrite(STDOUT, 'HELD='.((int) $connection->query('SELECT pg_backend_pid()')->fetchColumn())."\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'release') {
                throw new RuntimeException('Synthetic worker interrupted.');
            }
            // Detect loss of the exact admitted connection before any response.
            $connection->query('SELECT 1')->fetchColumn();
            return 'synthetic-result';
        });
    fwrite(STDOUT, $result === null ? "DENIED\n" : "COMPLETED\n");
} catch (Throwable) {
    fwrite(STDOUT, "FAILED_CLOSED\n");
    exit(1);
}
