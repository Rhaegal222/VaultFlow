<?php

declare(strict_types=1);

use App\Data\Accounting\ManualIngressDeclaration;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\ManualIngressHistory;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$schema = $argv[1] ?? '';
$database = \Tests\Support\SyntheticPostgresDatabase::workerDatabase();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || $database === null
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p3_manual_race_[0-9a-f]{24}$/D', $schema)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $identity = DB::selectOne('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid');
    if ($identity->db !== $database || $identity->schema !== $schema) {
        exit(2);
    }
    $connection = DB::connection();
    $pdo = $connection->getPdo();
    $input = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    $owner = User::findOrFail((int) $input['owner_id']);
    $d = ManualIngressDeclaration::fromFields($input['fields']);
    fwrite(STDOUT, 'READY PID='.$identity->pid."\n");
    fflush(STDOUT);
    if ($input['action'] === 'compose') {
        // Test-only invocation of the unbound private accounting component.
        // No real bearer, public route or production authorization alternative.
        try {
            $result = DB::transaction(function () use ($owner, $d): array {
                $journal = app(\App\Services\Accounting\LedgerJournal::class);
                $core = new ReflectionMethod($journal, 'composeManualIngressWithinTransaction');
                $receipt = $core->invoke($journal, $owner, $d);
                return ['outcome' => 'composed', 'posting_id' => $receipt->postingId,
                    'replayed' => $receipt->replayed];
            }, 1);
        } catch (\Illuminate\Validation\ValidationException $error) {
            if ($error->errors() !== ['ledger' => ['Manual ingress history conflicts or account scope is invalid.']]) {
                throw $error;
            }
            $result = ['outcome' => 'conflict'];
        }
        if (DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
            throw new LogicException('Synthetic worker transaction was not released.');
        }
        $end = DB::selectOne('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid');
        if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
            || $end->db !== $database || $end->schema !== $schema || (int) $end->pid !== (int) $identity->pid
            || DB::transactionLevel() !== 0 || $pdo->inTransaction()
            || \Tests\Support\SyntheticPostgresDatabase::workerDatabase() !== $database) {
            throw new LogicException('Synthetic worker connection identity changed.');
        }
        fwrite(STDOUT, 'RESULT='.json_encode($result, JSON_THROW_ON_ERROR)."\n");
        exit(0);
    }
    $result = DB::transaction(function () use ($owner, $d, $input): array {
        if ($input['action'] === 'inspect') {
            return ['outcome' => 'inspected', 'posting_id' => app(ManualIngressHistory::class)->inspectLocked($owner, $d)];
        }
        if ($input['action'] === 'owner') {
            User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
        } elseif (in_array($input['action'], ['source', 'target'], true)) {
            $id = $input['action'] === 'source' ? $d->assetId : $d->counterAssetId;
            Asset::query()->where('user_id', $owner->id)->whereKey($id)->lockForUpdate()->firstOrFail();
        } else {
            throw new LogicException('Unsupported synthetic action.');
        }
        return ['outcome' => 'locked'];
    });
    $end = DB::selectOne('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid');
    if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
        || $end->db !== $database || $end->schema !== $schema || (int) $end->pid !== (int) $identity->pid
        || DB::transactionLevel() !== 0 || $pdo->inTransaction()
        || \Tests\Support\SyntheticPostgresDatabase::workerDatabase() !== $database) {
        throw new LogicException('Synthetic worker connection identity changed.');
    }
    fwrite(STDOUT, 'RESULT='.json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent synthetic manual history worker failed.\n");
    exit(1);
}
