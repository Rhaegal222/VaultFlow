<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionActivationIntentV2;
use App\Services\Reconciliation\StatementRevisionActivationProofV2;
use App\Services\Reconciliation\StatementRevisionActivationValidatorV2;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

/** Internal producer only: synthetic validator, no P5 authorization or P3 ledger authority. */
final class StatementRevisionIntentConcurrencyTest extends TestCase
{
    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic intent account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/05/2047 - 31/05/2047\nValuta: EUR\nSaldo iniziale: 7,83\nSaldo finale: 6,12\nTotale entrate: 0,00\nTotale uscite: 1,71\n09/05/2047|09/05/2047|Synthetic debit|1,71|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('synthetic-intent.txt', $text));
        $imports = app(StatementImportApplication::class);
        $processing = app(DocumentProcessingService::class);
        $reviewer = app(DocumentReviewService::class);
        $processing->process($owner, $doc->id);
        $reviewer->decide($owner, $doc->id, 1, 'confirm');
        $old = $imports->import($owner, $doc->id, 1, $asset->id);
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        $processing->process($owner, $doc->id);
        $reviewer->decide($owner, $doc->id, 2, 'confirm');
        $new = $imports->import($owner, $doc->id, 2, $asset->id);
        $oldRow = DB::table('statement_import_rows')->where('statement_import_id', $old->id)->value('id');
        $newRow = DB::table('statement_import_rows')->where('statement_import_id', $new->id)->value('id');
        $review = app(StatementRevisionReview::class);
        $review->record($owner, $new->id, $old->id, [$newRow => null], [$oldRow], 'Synthetic unresolved difference');
        $scope = $review->consumptionScope($owner, $new->id);
        self::assertNotNull($scope);
        $state = str_repeat('c', 64);
        $proof = StatementRevisionActivationProofV2::digest((int) $owner->id, $asset->id, $new->id,
            $scope['current_extraction_id'], 2, $scope['review_id'], $scope['graph_fingerprint'], $scope['scope_digest'], $state, []);
        $args = [(string) Str::uuid(), $new->id, $scope['current_extraction_id'], $scope['review_id'], 2,
            $scope['graph_fingerprint'], $state, $proof, [
                ['row_id' => $newRow, 'code' => 'new_event', 'reason' => 'Synthetic event', 'proof' => null],
                ['row_id' => $oldRow, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic retirement', 'proof' => null],
            ]];
        return [$owner, $doc->id, $scope, $args];
    }

    private function start(string $schema, User $owner, array $scope, array $args, array &$workers): array
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_revision_intent_v2.php'), $schema],
            base_path(), [
                'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                ...SyntheticPostgresDatabase::workerEnvironment(), 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                'DB_PORT' => (string) config('database.connections.pgsql.port'),
                'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                'PGAPPNAME' => $schema, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
        $worker->setInput(json_encode(['owner_id' => $owner->id, 'scope' => $scope, 'args' => $args], JSON_THROW_ON_ERROR));
        $worker->setTimeout(25);
        $workers[] = $worker;
        SyntheticPostgresDatabase::trackWorker($worker);
        $worker->start();
        $deadline = hrtime(true) + 5_000_000_000;
        do {
            // isRunning() updates process state and drains output on exit.
            // A fast historical replay may already have completed: inspect the
            // accumulated output AFTER that update, including the terminal read.
            $running = $worker->isRunning();
            if (preg_match('/^READY PID=(\d+)\r?\n/m', $worker->getOutput(), $match) === 1) {
                $pid = (int) $match[1];
                self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
                return [$worker, $pid];
            }
            if (! $running || hrtime(true) >= $deadline) {
                break;
            }
            $worker->checkTimeout();
            usleep(20000);
        } while (true);
        self::fail('Synthetic intent worker readiness not established; exit code: '
            .($worker->getExitCode() ?? 'running').'.');
    }

    private function assertDocumentWait(int $pid): void
    {
        $parent = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
        $deadline = hrtime(true) + 5_000_000_000;
        do {
            DB::select('SELECT pg_stat_clear_snapshot()');
            $row = DB::selectOne('SELECT query, CAST(? AS integer) = ANY(pg_blocking_pids(pid)) AS blocked FROM pg_stat_activity WHERE pid = ?', [$parent, $pid]);
            if ($row !== null && in_array($row->blocked, [true, 't', 1], true)) {
                self::assertStringContainsString('from "financial_documents"', strtolower($row->query));
                self::assertStringContainsString('for update', strtolower($row->query));
                return;
            }
            usleep(20000);
        } while (hrtime(true) < $deadline);
        self::fail('No actual document-row blocking after the negative command probe.');
    }

    private function finish(Process $worker): array
    {
        $worker->wait();
        self::assertTrue($worker->isSuccessful(), 'Synthetic intent worker failed.');
        self::assertSame('', $worker->getErrorOutput());
        self::assertSame(1, preg_match('/\AREADY PID=\d+\r?\nRESULT=(\{[^\r\n]+\})\r?\n\z/', $worker->getOutput(), $match));
        return json_decode($match[1], true, 32, JSON_THROW_ON_ERROR);
    }

    private function assertHeld(array $receipt): void
    {
        self::assertSame('intent_recorded', $receipt['status']);
        foreach (['identity_promoted', 'activation_authority', 'posting_authority'] as $flag) {
            self::assertFalse($receipt[$flag]);
        }
    }

    private function snapshot(User $owner, ?string $connection = null): array
    {
        return DB::connection($connection)->table('statement_revision_activation_intents')->where('user_id', $owner->id)
            ->orderBy('id')->get()->map(static fn ($row) => (array) $row)->all();
    }

    private function inSyntheticSchema(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->inSyntheticDatabaseSchema($scenario));
    }

    private function inSyntheticDatabaseSchema(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame(SyntheticPostgresDatabase::current(), config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame('public', config('database.connections.pgsql.search_path'));
        self::assertSame(0, DB::transactionLevel());
        $schema = 'p2_intent_race_'.bin2hex(random_bytes(12));
        $workers = [];
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        SyntheticPostgresDatabase::requireCleanupConfirmation();
        try {
            config(['database.connections.pgsql.search_path' => $schema]);
            DB::purge('pgsql');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement("SET lock_timeout = '15s'");
            DB::statement("SET statement_timeout = '20s'");
            config(['database.connections.p2_intent_observer' => config('database.connections.pgsql')]);
            $observer = DB::connection('p2_intent_observer');
            $observer->statement("SET lock_timeout = '5s'");
            $observer->statement("SET statement_timeout = '10s'");
            $observerPdo = $observer->getPdo();
            $identitySql = 'SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid';
            $observerIdentity = $observer->selectOne($identitySql);
            self::assertSame(SyntheticPostgresDatabase::current(), $observerIdentity->db);
            self::assertSame($schema, $observerIdentity->schema);
            self::assertNotSame(DB::connection()->getPdo(), $observerPdo);
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                (int) $observer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            self::assertSame(0, $observer->transactionLevel());
            self::assertFalse($observer->getPdo()->inTransaction());

            $scenario($schema, $workers);
            self::assertSame($observer, DB::connection('p2_intent_observer'));
            self::assertSame($observerPdo, $observer->getPdo());
            self::assertEquals($observerIdentity, $observer->selectOne($identitySql));
            self::assertSame($observerPdo, $observer->getPdo());
            self::assertSame(0, $observer->transactionLevel());
            self::assertFalse($observerPdo->inTransaction());
        } finally {
            // Fail closed on uncertain worker or backend teardown; retain the synthetic schema.
            try {
                $pids = [];
                $stopFailures = 0;
                // Always attempt every stop, even if an earlier worker fails.
                foreach ($workers as $worker) {
                    try {
                        $worker->stop(1);
                    } catch (\Throwable) {
                        ++$stopFailures;
                    }
                }
                self::assertSame(0, $stopFailures, 'Worker stop failed; synthetic schema retained.');
                foreach ($workers as $worker) {
                    self::assertFalse($worker->isRunning());
                    self::assertTrue($worker->isSuccessful(), 'Uncertain worker exit; synthetic schema retained.');
                    self::assertSame(1, preg_match('/^READY PID=(\d+)\r?\n/m', $worker->getOutput(), $match));
                    $pids[] = (int) $match[1];
                }
                $deadline = hrtime(true) + 5_000_000_000;
                do {
                    $active = (int) DB::selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE application_name = ?', [$schema])->n;
                    foreach ($pids as $pid) {
                        $active += (int) DB::selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE pid = ?', [$pid])->n;
                    }
                    if ($active === 0) {
                        break;
                    }
                    usleep(20000);
                } while (hrtime(true) < $deadline);
                self::assertSame(0, $active, 'Synthetic worker backend still present; schema retained.');
            } finally {
                // Restore the test runner even when cleanup cannot be certified.
                unset($observerPdo);
                DB::purge('p2_intent_observer');
                config(['database.connections.p2_intent_observer' => null]);
                DB::purge('pgsql');
                config(['database.connections.pgsql.search_path' => 'public']);
            }
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement("SET lock_timeout = '5s'");
            DB::statement("SET statement_timeout = '10s'");
            try {
                DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
            } finally {
                DB::statement('RESET lock_timeout');
                DB::statement('RESET statement_timeout');
            }
            SyntheticPostgresDatabase::confirmCleanup();
        }
    }

    public function test_negative_probe_concurrent_intent_commit_rollback_and_stale_scope(): void
    {
        $this->inSyntheticSchema(function (string $schema, array &$workers): void {
            foreach (['commit', 'rollback', 'conflict', 'stale'] as $scenario) {
                [$owner, $doc, $scope, $args] = $this->fixture();
                self::assertFalse(app()->bound(StatementRevisionActivationValidatorV2::class));
                $validator = new class($scope) implements StatementRevisionActivationValidatorV2 {
                    public int $calls = 0;
                    public function __construct(private array $scope) {}
                    public function validateLocked(User $owner, array $verifiedScope, array $request): array
                    {
                        ++$this->calls;
                        if (DB::transactionLevel() < 1 || $verifiedScope !== $this->scope
                            || $request['accounting_state_digest_v1'] !== str_repeat('c', 64)) {
                            throw new \LogicException('Synthetic validator scope mismatch.');
                        }
                        return [];
                    }
                };
                app()->instance(StatementRevisionActivationValidatorV2::class, $validator);
                try {
                    DB::beginTransaction();
                    FinancialDocument::query()->whereKey($doc)->lockForUpdate()->firstOrFail();
                    self::assertSame([], $this->snapshot($owner));
                    self::assertSame([], $this->snapshot($owner, 'p2_intent_observer'));
                    [$worker, $pid] = $this->start($schema, $owner, $scope, $args, $workers);
                    $this->assertDocumentWait($pid);
                    // The worker has taken the negative probe, then blocked on documents.
                    $parentArgs = $args;
                    if ($scenario === 'conflict') {
                        $parentArgs[8][0]['reason'] = 'Different synthetic command';
                    }
                    $first = app(StatementRevisionActivationIntentV2::class)->record($owner, ...$parentArgs);
                    $this->assertHeld($first);
                    self::assertFalse($first['replayed']);
                    $stored = $this->snapshot($owner);
                    self::assertCount(1, $stored);
                    self::assertSame([], $this->snapshot($owner, 'p2_intent_observer'));
                    if ($scenario === 'stale') {
                        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
                        $processed = app(DocumentProcessingService::class)->process($owner, $doc);
                        self::assertSame(3, (int) $processed->revision);
                        app(DocumentReviewService::class)->decide($owner, $doc, 3, 'confirm');
                    }
                    if ($scenario === 'rollback') {
                        DB::rollBack();
                    } else {
                        DB::commit();
                    }
                    $result = $this->finish($worker);
                    self::assertFalse($result['prior_exists']);
                    self::assertSame(['financial_documents', 'users'], $result['locks']);
                    $after = $this->snapshot($owner);
                    self::assertCount(1, $after);
                    self::assertSame($after, $this->snapshot($owner, 'p2_intent_observer'));
                    self::assertSame(1, $validator->calls);
                    if ($scenario === 'rollback') {
                        self::assertSame('ok', $result['outcome']);
                        self::assertSame(1, $result['validator_calls']);
                        self::assertFalse($result['receipt']['replayed']);
                        self::assertNotSame($first['id'], $result['receipt']['id']);
                        self::assertSame($result['receipt']['id'], $after[0]['id']);
                        $this->assertHeld($result['receipt']);
                    } else {
                        self::assertSame(0, $result['validator_calls']);
                        self::assertSame($stored, $after);
                        if ($scenario === 'commit') {
                            self::assertSame('ok', $result['outcome']);
                            self::assertSame(array_replace($first, ['replayed' => true]), $result['receipt']);
                        } else {
                            self::assertSame('denied', $result['outcome']);
                            self::assertSame([$scenario === 'stale' ? 'revision' : 'revision_intent'], $result['fields']);
                            self::assertArrayNotHasKey('receipt', $result);
                        }
                    }
                    if ($scenario === 'stale') {
                        // Explicit later historical retry must not need the now-stale document.
                        self::assertNull(app(StatementRevisionReview::class)->consumptionScope($owner, $args[1]));
                        DB::beginTransaction();
                        FinancialDocument::query()->whereKey($doc)->lockForUpdate()->firstOrFail();
                        [$replayWorker] = $this->start($schema, $owner, $scope, $args, $workers);
                        $replay = $this->finish($replayWorker);
                        self::assertSame('ok', $replay['outcome']);
                        self::assertTrue($replay['prior_exists']);
                        self::assertSame(['users'], $replay['locks']);
                        self::assertSame(0, $replay['validator_calls']);
                        self::assertSame(array_replace($first, ['replayed' => true]), $replay['receipt']);
                        DB::rollBack();
                        self::assertSame($stored, $this->snapshot($owner));
                        self::assertSame($stored, $this->snapshot($owner, 'p2_intent_observer'));
                    }
                    self::assertSame(0, DB::transactionLevel());
                    self::assertFalse(DB::connection()->getPdo()->inTransaction());
                    $this->assertDatabaseCount('ledger_postings', 0);
                    $this->assertDatabaseCount('ledger_posting_sources', 0);
                    $this->assertDatabaseCount('transactions', 0);
                } finally {
                    if (DB::transactionLevel() > 0) {
                        DB::rollBack();
                    }
                    app()->forgetInstance(StatementRevisionActivationValidatorV2::class);
                }
            }
        });
    }

    public function test_deferred_intent_commit_failure_preserves_history_and_allows_explicit_retry(): void
    {
        $this->assertDeferredIntentFailure('23514', 'Synthetic intent deferred commit failure', 1);
    }

    public function test_current_internal_intent_retryable_commit_errors_are_bounded_and_atomic(): void
    {
        // Characterize the existing unbound diagnostic producer, NOT the future
        // retained-authorized entry point, which must use a single attempt.
        $this->assertDeferredIntentFailure('40001', 'Synthetic intent serialization failure', 3);
        $this->assertDeferredIntentFailure('40P01', 'deadlock detected: synthetic intent commit failure', 3);
    }

    private function assertDeferredIntentFailure(string $sqlstate, string $message, int $attempts): void
    {
        self::assertContains([$sqlstate, $message, $attempts], [
            ['23514', 'Synthetic intent deferred commit failure', 1],
            ['40001', 'Synthetic intent serialization failure', 3],
            ['40P01', 'deadlock detected: synthetic intent commit failure', 3],
        ]);
        $this->inSyntheticSchema(function (string $schema, array &$workers) use ($sqlstate, $message, $attempts): void {
            [$owner, , $scope, $args] = $this->fixture();
            self::assertFalse(app()->bound(StatementRevisionActivationValidatorV2::class));
            $connection = DB::connection();
            $pdo = $connection->getPdo();
            $pid = (int) $connection->selectOne('SELECT pg_backend_pid() AS pid')->pid;
            $validator = new class($scope, $connection, $pdo, $pid) implements StatementRevisionActivationValidatorV2 {
                public int $calls = 0;
                public function __construct(private array $scope, private \Illuminate\Database\Connection $connection,
                    private \PDO $pdo, private int $pid) {}
                public function validateLocked(User $owner, array $verifiedScope, array $request): array
                {
                    ++$this->calls;
                    if (DB::connection() !== $this->connection || DB::connection()->getPdo() !== $this->pdo
                        || DB::transactionLevel() !== 1 || ! $this->pdo->inTransaction()
                        || (int) $this->connection->selectOne('SELECT pg_backend_pid() AS pid')->pid !== $this->pid
                        || $verifiedScope !== $this->scope || $request['version'] !== 2
                        || $request['accounting_state_digest_v1'] !== str_repeat('c', 64)) {
                        throw new \LogicException('Synthetic commit-test validator scope mismatch.');
                    }
                    return [];
                }
            };
            app()->instance(StatementRevisionActivationValidatorV2::class, $validator);
            $service = app(StatementRevisionActivationIntentV2::class);
            try {
                // Commit an unrelated historical command on the same reviewed scope first.
                $first = $service->record($owner, ...$args);
                $this->assertHeld($first);
                self::assertFalse($first['replayed']);
                $before = $this->snapshot($owner);
                self::assertCount(1, $before);
                self::assertSame($before, $this->snapshot($owner, 'p2_intent_observer'));
                $args[0] = (string) Str::uuid();
                self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
                self::assertSame(0, DB::transactionLevel());

                // Synthetic-only deferred commit fault; the sequence is nontransactional,
                // so its invocation count remains observable after a failed commit.
                $faultSql = <<<'SQL'
                    CREATE SEQUENCE p2_ra06_commit_attempts START 1;
                    CREATE FUNCTION p2_ra06_reject_commit() RETURNS trigger LANGUAGE plpgsql AS $$
                    BEGIN
                        PERFORM nextval('p2_ra06_commit_attempts');
                        RAISE EXCEPTION USING ERRCODE = '__STATE__', MESSAGE = '__MESSAGE__',
                            CONSTRAINT = 'p2_ra06_reject_commit';
                    END;
                    $$;
                    CREATE CONSTRAINT TRIGGER p2_ra06_reject_commit
                        AFTER INSERT ON statement_revision_activation_intents
                        DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
                        EXECUTE FUNCTION p2_ra06_reject_commit();
                    SQL;
                // Only the three fixed synthetic vectors above may reach this literal SQL.
                DB::unprepared(strtr($faultSql, ['__STATE__' => $sqlstate, '__MESSAGE__' => $message]));
                $receipt = null;
                try {
                    // Call the actual internal producer from level zero, not an ambient
                    // transaction; never force SET CONSTRAINTS or fake a commit failure.
                    $receipt = $service->record($owner, ...$args);
                    self::fail('Deferred commit rejection returned an intent receipt.');
                } catch (\PDOException $error) {
                    self::assertSame($sqlstate, (string) $error->getCode());
                    self::assertSame($sqlstate, $error->errorInfo[0] ?? null);
                    self::assertStringContainsString($message, $error->getMessage());
                }
                self::assertNull($receipt);
                self::assertSame(0, DB::transactionLevel());
                self::assertFalse(DB::connection()->getPdo()->inTransaction());
                self::assertSame($connection, DB::connection());
                self::assertSame($pdo, DB::connection()->getPdo());
                self::assertSame($pid, (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid);
                self::assertSame(1 + $attempts, $validator->calls);
                $counter = DB::connection('p2_intent_observer')->selectOne(
                    'SELECT last_value, is_called FROM p2_ra06_commit_attempts');
                self::assertTrue((bool) $counter->is_called);
                self::assertSame($attempts, (int) $counter->last_value);
                self::assertSame($before, $this->snapshot($owner));
                self::assertSame($before, $this->snapshot($owner, 'p2_intent_observer'));
                $this->assertDatabaseCount('ledger_postings', 0);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
                $this->assertDatabaseCount('transactions', 0);

                // Remove only the test-owned fault after verified rollback, never an
                // application guard. A later explicit fresh attempt is not auto-retry.
                DB::unprepared('DROP TRIGGER p2_ra06_reject_commit ON statement_revision_activation_intents; DROP FUNCTION p2_ra06_reject_commit(); DROP SEQUENCE p2_ra06_commit_attempts;');
                $retry = $service->record($owner, ...$args);
                self::assertFalse($retry['replayed']);
                self::assertNotSame($first['id'], $retry['id']);
                $this->assertHeld($retry);
                self::assertSame(2 + $attempts, $validator->calls);
                $after = $this->snapshot($owner);
                self::assertCount(2, $after);
                self::assertSame($after, $this->snapshot($owner, 'p2_intent_observer'));
                self::assertSame($before, array_values(array_filter($after, static fn (array $row) => $row['id'] === $first['id'])));
                self::assertSame(array_replace($retry, ['replayed' => true]), $service->record($owner, ...$args));
                self::assertSame(2 + $attempts, $validator->calls);
                self::assertSame($after, $this->snapshot($owner));
                self::assertSame($after, $this->snapshot($owner, 'p2_intent_observer'));
                self::assertSame(0, DB::transactionLevel());
                self::assertFalse(DB::connection()->getPdo()->inTransaction());
                $this->assertDatabaseCount('ledger_postings', 0);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
                $this->assertDatabaseCount('transactions', 0);
            } finally {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
                app()->forgetInstance(StatementRevisionActivationValidatorV2::class);
            }
        });
    }

    public function test_strict_scope_retryable_commit_errors_do_not_restart_the_callback(): void
    {
        // Structural root boundary only. The test marker is not an intent,
        // financial posting, credential, or permission to write in production.
        foreach ([
            ['40001', 'Synthetic strict scope serialization failure'],
            ['40P01', 'deadlock detected: synthetic strict scope commit failure'],
        ] as [$state, $message]) {
            $this->inSyntheticSchema(function (string $schema, array &$workers) use ($state, $message): void {
                [$owner, , $scope, $args] = $this->fixture();
                self::assertFalse(app()->bound(StatementRevisionActivationValidatorV2::class));
                $connection = DB::connection();
                $pdo = $connection->getPdo();
                $pid = (int) $connection->selectOne('SELECT pg_backend_pid() AS pid')->pid;
                $observer = DB::connection('p2_intent_observer');
                $before = $this->snapshot($owner, 'p2_intent_observer');
                self::assertSame([], $before);
                $connection->unprepared(<<<'SQL'
                    CREATE TABLE p2_ra06_scope_marker (id integer PRIMARY KEY);
                    INSERT INTO p2_ra06_scope_marker VALUES (1);
                    CREATE SEQUENCE p2_ra06_scope_attempts START 1;
                    SQL);
                $fault = <<<'SQL'
                    CREATE FUNCTION p2_ra06_scope_fault() RETURNS trigger LANGUAGE plpgsql AS $$
                    BEGIN
                        PERFORM nextval('p2_ra06_scope_attempts');
                        RAISE EXCEPTION USING ERRCODE = '__STATE__', MESSAGE = '__MESSAGE__',
                            CONSTRAINT = 'p2_ra06_scope_fault';
                    END;
                    $$;
                    CREATE CONSTRAINT TRIGGER p2_ra06_scope_fault
                        AFTER INSERT ON p2_ra06_scope_marker
                        DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
                        EXECUTE FUNCTION p2_ra06_scope_fault();
                    SQL;
                // The two fixed synthetic literals above are the only inputs.
                $connection->unprepared(strtr($fault, ['__STATE__' => $state, '__MESSAGE__' => $message]));
                $readMarkers = static fn () => $observer->table('p2_ra06_scope_marker')->orderBy('id')->pluck('id')->all();
                self::assertSame([1], $readMarkers());
                $calls = 0;
                $callback = function (array $verified) use ($scope, $connection, $pdo, $pid, $schema, $readMarkers, &$calls): array {
                    ++$calls;
                    self::assertSame($scope, $verified);
                    self::assertFalse($verified['activation_authority']);
                    self::assertNull($verified['posting_consumption']);
                    self::assertSame($connection, DB::connection());
                    self::assertSame($pdo, $connection->getPdo());
                    self::assertSame(1, $connection->transactionLevel());
                    self::assertTrue($pdo->inTransaction());
                    $identity = $connection->selectOne("SELECT pg_backend_pid() AS pid, current_schema() AS name, current_setting('transaction_isolation') AS isolation");
                    self::assertSame($pid, (int) $identity->pid);
                    self::assertSame($schema, $identity->name);
                    self::assertSame('read committed', $identity->isolation);
                    $connection->table('p2_ra06_scope_marker')->insert(['id' => 2]);
                    self::assertSame([1, 2], $connection->table('p2_ra06_scope_marker')->orderBy('id')->pluck('id')->all());
                    self::assertSame([1], $readMarkers(), 'Uncommitted marker escaped the root transaction.');
                    return $verified;
                };
                $review = app(StatementRevisionReview::class);
                $invoke = fn () => $review->withVerifiedConsumptionScope(
                    $owner, $args[1], $args[2], $args[5], $callback, requireRoot: true);
                $result = null;
                try {
                    self::assertSame(0, $connection->transactionLevel());
                    self::assertFalse($pdo->inTransaction());
                    try {
                        $result = $invoke();
                        self::fail('Strict root returned a result despite a deferred failure.');
                    } catch (\PDOException $error) {
                        self::assertSame($state, (string) $error->getCode());
                        self::assertSame($state, $error->errorInfo[0] ?? null);
                        self::assertStringContainsString($message, $error->getMessage());
                    }
                    self::assertNull($result);
                    self::assertSame(1, $calls);
                    self::assertSame(0, $connection->transactionLevel());
                    self::assertFalse($pdo->inTransaction());
                    self::assertSame($pdo, $connection->getPdo());
                    self::assertSame($pid, (int) $connection->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                    $counter = $observer->selectOne('SELECT last_value, is_called FROM p2_ra06_scope_attempts');
                    self::assertTrue((bool) $counter->is_called);
                    self::assertSame(1, (int) $counter->last_value);
                    self::assertSame([1], $readMarkers());
                    self::assertSame($before, $this->snapshot($owner, 'p2_intent_observer'));

                    // A distinct explicit invocation is allowed after removing the
                    // synthetic fault; no hidden retry or financial mutation.
                    $connection->unprepared('DROP TRIGGER p2_ra06_scope_fault ON p2_ra06_scope_marker; DROP FUNCTION p2_ra06_scope_fault();');
                    self::assertSame($scope, $invoke());
                    self::assertSame(2, $calls);
                    self::assertSame([1, 2], $readMarkers());
                    self::assertSame(1, (int) $observer->selectOne('SELECT last_value FROM p2_ra06_scope_attempts')->last_value);
                    self::assertSame(0, $connection->transactionLevel());
                    self::assertFalse($pdo->inTransaction());
                    self::assertSame($before, $this->snapshot($owner));
                    self::assertSame($before, $this->snapshot($owner, 'p2_intent_observer'));
                    $this->assertDatabaseCount('statement_revision_activation_intents', 0);
                    $this->assertDatabaseCount('ledger_postings', 0);
                    $this->assertDatabaseCount('ledger_posting_sources', 0);
                    $this->assertDatabaseCount('transactions', 0);
                } finally {
                    if ($connection->transactionLevel() > 0) {
                        $connection->rollBack();
                    }
                }
            });
        }
    }

}
