<?php

declare(strict_types=1);

// Synthetic subprocess only. Never connect outside the dedicated test DB.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$database = \Tests\Support\SyntheticPostgresDatabase::workerDatabase();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || $database === null
    || config('database.connections.pgsql.url') || $argc !== 5) {
    exit(2);
}

try {
    $db = \Illuminate\Support\Facades\DB::connection();
    $pdo = $db->getPdo();
    if ($pdo->query('SELECT current_database()')->fetchColumn() !== $database) {
        exit(2);
    }
    $initial = $pdo->query('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid')->fetch(\PDO::FETCH_ASSOC);
    $generation = new \App\Services\Infrastructure\ProjectionCapacityGeneration();
    $result = $generation->runLaravel($db, (int) $argv[1], (int) $argv[2], (int) $argv[3], (int) $argv[4],
        static function (\Illuminate\Database\Connection $connection): string {
            fwrite(STDOUT, 'HELD='.((int) $connection->getPdo()->query('SELECT pg_backend_pid()')->fetchColumn())."\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'release') {
                throw new RuntimeException('Synthetic worker interrupted.');
            }
            // No external effects; a lost session cannot return a result.
            $connection->selectOne('SELECT 1 AS value');
            return 'synthetic-result';
        });
    if (\Illuminate\Support\Facades\DB::connection() !== $db || $db->getPdo() !== $pdo
        || $pdo->query('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid')->fetch(\PDO::FETCH_ASSOC) !== $initial
        || $db->transactionLevel() !== 0 || $pdo->inTransaction()
        || \Tests\Support\SyntheticPostgresDatabase::workerDatabase() !== $database) {
        throw new LogicException('Synthetic generation worker connection identity changed.');
    }
    fwrite(STDOUT, $result === null ? "DENIED\n" : "COMPLETED\n");
} catch (Throwable) {
    fwrite(STDOUT, "FAILED_CLOSED\n");
    exit(1);
}
