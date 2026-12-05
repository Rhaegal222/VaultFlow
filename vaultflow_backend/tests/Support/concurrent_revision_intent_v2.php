<?php

declare(strict_types=1);

// Test-only worker for immutable held intents. No credential or production binding.
use App\Models\User;
use App\Services\Reconciliation\StatementRevisionActivationIntentV2;
use App\Services\Reconciliation\StatementRevisionActivationValidatorV2;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$schema = $argv[1] ?? '';
$database = \Tests\Support\SyntheticPostgresDatabase::workerDatabase();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || $database === null
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p2_intent_race_[0-9a-f]{24}$/D', $schema)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $identity = DB::selectOne("SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid, current_setting('application_name') AS tag");
    if ($identity->db !== $database || $identity->schema !== $schema || $identity->tag !== $schema
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
        exit(2);
    }
    // Require the startup PGAPPNAME before doing any work; never repair a wrong tag.
    $connection = DB::connection();
    $pdo = $connection->getPdo();
    DB::statement("SET lock_timeout = '15s'");
    DB::statement("SET statement_timeout = '20s'");
    $input = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
    $owner = User::findOrFail((int) $input['owner_id']);
    $validator = new class($input['scope']) implements StatementRevisionActivationValidatorV2 {
        public int $calls = 0;
        public function __construct(private array $scope) {}
        public function validateLocked(User $owner, array $verifiedScope, array $request): array
        {
            ++$this->calls;
            if (DB::transactionLevel() !== 1 || $verifiedScope !== $this->scope
                || $request['version'] !== 2 || $request['accounting_state_digest_v1'] !== str_repeat('c', 64)) {
                throw new LogicException('Synthetic validator scope mismatch.');
            }
            return [];
        }
    };
    if (app()->bound(StatementRevisionActivationValidatorV2::class)) {
        throw new LogicException('Unexpected production validator binding.');
    }
    app()->instance(StatementRevisionActivationValidatorV2::class, $validator);
    $locks = [];
    $priorExists = DB::table('statement_revision_activation_intents')->where('user_id', $owner->id)
        ->where('command_id', $input['args'][0])->exists();
    DB::listen(static function (\Illuminate\Database\Events\QueryExecuted $event) use (&$locks, $connection, $pdo): void {
        if (str_contains(strtolower($event->sql), 'for update')
            && preg_match('/\bfrom\s+"(financial_documents|users)"/i', $event->sql, $match)) {
            if ($event->connection !== $connection || $event->connection->getPdo() !== $pdo
                || $event->connection->transactionLevel() !== 1 || ! $pdo->inTransaction()) {
                throw new LogicException('Synthetic lock trace changed physical transaction boundary.');
            }
            $locks[] = $match[1];
        }
    });
    fwrite(STDOUT, "READY PID=".$identity->pid."\n");
    fflush(STDOUT);
    try {
        $receipt = app(StatementRevisionActivationIntentV2::class)->record($owner, ...$input['args']);
        $result = ['outcome' => 'ok', 'receipt' => $receipt];
    } catch (ValidationException $error) {
        // Only the expected producer rejection; infrastructure/test-double failures are not denial.
        if (! isset($error->errors()['revision']) && ! isset($error->errors()['revision_intent'])) {
            throw $error;
        }
        $result = ['outcome' => 'denied', 'fields' => array_keys($error->errors())];
    }
    if (DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
        throw new LogicException('Worker left an open transaction.');
    }
    $end = DB::selectOne("SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid, current_setting('application_name') AS tag");
    if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
        || (int) $end->pid !== (int) $identity->pid || $end->tag !== $schema
        || $end->db !== $database || $end->schema !== $schema
        || \Tests\Support\SyntheticPostgresDatabase::workerDatabase() !== $database) {
        throw new LogicException('Synthetic worker connection identity changed.');
    }
    $result['prior_exists'] = $priorExists;
    $result['validator_calls'] = $validator->calls;
    $result['locks'] = $locks;
    DB::disconnect('pgsql');
    fwrite(STDOUT, 'RESULT='.json_encode($result, JSON_THROW_ON_ERROR)."\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDERR, "Synthetic intent worker failed.\n");
    exit(1);
}
