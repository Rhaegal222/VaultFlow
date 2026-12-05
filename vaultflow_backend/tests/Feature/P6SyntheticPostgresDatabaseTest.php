<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Support\SyntheticPostgresDatabase as Lease;
use Tests\TestCase;

final class P6SyntheticPostgresDatabaseTest extends TestCase
{
    private function globalFingerprint(): array
    {
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $table = DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::oid::text AS oid")->oid;
        $function = DB::selectOne("SELECT to_regprocedure('public.vaultflow_projection_capacity_guard()')::oid::text AS oid")->oid;
        return [
            'table' => $table,
            'function' => $function,
            'function_definition' => $function === null ? null : DB::selectOne('SELECT pg_get_functiondef(CAST(? AS oid)) AS definition', [$function])->definition,
            'triggers' => $table === null ? [] : DB::select('SELECT oid::text AS oid, tgenabled, pg_get_triggerdef(oid) AS definition FROM pg_trigger WHERE tgrelid = CAST(? AS oid) AND NOT tgisinternal ORDER BY tgname', [$table]),
            'rows' => $table === null ? null : DB::table('public.vaultflow_projection_capacity')->orderBy('singleton')->get()->all(),
        ];
    }

    public function test_two_complete_migration_cycles_restore_root_and_do_not_mutate_shared_capacity(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $names = [];
        for ($i = 0; $i < 2; ++$i) {
            Lease::run(function () use (&$names): void {
                $name = Lease::current();
                $names[] = $name;
                self::assertNull(DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::text AS name")->name);
                $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
                self::assertSame(0, DB::table('public.vaultflow_projection_capacity')->count());
                config(['database.connections.p6_int01_peer' => config('database.connections.pgsql')]);
                $peer = DB::connection('p6_int01_peer');
                self::assertSame($name, $peer->selectOne('SELECT current_database() AS name')->name);
                self::assertNotSame(DB::connection()->getPdo(), $peer->getPdo());
                self::assertNotSame(DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                self::assertSame(0, $peer->table('public.vaultflow_projection_capacity')->count());
            });
            self::assertSame($original, config('database.connections'));
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertEquals($before, $this->globalFingerprint());
            self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [end($names)])->n);
        }
        self::assertNotSame($names[0], $names[1]);
    }

    public function test_overlapping_database_scenarios_do_not_share_capacity_or_advisory_locks(): void
    {
        $original = config('database.connections.pgsql');
        $before = $this->globalFingerprint();
        $roleBefore = DB::selectOne('SELECT rolsuper, rolcreatedb, rolcreaterole FROM pg_roles WHERE rolname = current_user');
        $childDatabase = null;
        Lease::run(function () use ($original, &$childDatabase): void {
            $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
            $migration->up();
            DB::statement('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 1, 1, 1, true)');
            DB::beginTransaction();
            $worker = null;
            try {
                // Hold exactly the configuration writer's global advisory key.
                DB::select('SELECT pg_advisory_xact_lock(173420601, 256)');
                $worker = new Process([PHP_BINARY, base_path('tests/Support/synthetic_database_isolation_worker.php')],
                    base_path(), [
                        'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                        'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) $original['host'],
                        'DB_PORT' => (string) $original['port'], 'DB_USERNAME' => (string) $original['username'],
                        'DB_PASSWORD' => (string) $original['password'], 'DB_URL' => false,
                        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                    ]);
                $worker->setTimeout(25);
                Lease::trackWorker($worker);
                $worker->run();
                self::assertTrue($worker->isSuccessful(), 'Independent database scenario failed.');
                $result = json_decode($worker->getOutput(), true, 8, JSON_THROW_ON_ERROR);
                self::assertTrue(Lease::isScenarioName($result['database']));
                $childDatabase = $result['database'];
                self::assertNotSame(Lease::current(), $childDatabase);
                self::assertSame(0, $result['empty']);
                self::assertSame(3, $result['generation']);
                self::assertSame(1, (int) DB::table('public.vaultflow_projection_capacity')->value('generation'));
                self::assertSame(1, DB::transactionLevel());
            } finally {
                if ($worker !== null) {
                    $worker->stop(1);
                    self::assertFalse($worker->isRunning());
                }
                DB::rollBack();
            }
        });
        self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [$childDatabase])->n);
        self::assertEquals($before, $this->globalFingerprint());
        self::assertEquals($roleBefore, DB::selectOne('SELECT rolsuper, rolcreatedb, rolcreaterole FROM pg_roles WHERE rolname = current_user'));
    }

    public function test_document_commit_and_rollback_are_isolated_between_database_leases(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $previousId = null;
        $names = [];
        for ($i = 0; $i < 2; ++$i) {
            Lease::run(function () use (&$previousId, &$names): void {
                $name = Lease::current();
                $names[] = $name;
                $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
                $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
                foreach (['financial_documents', 'document_extractions', 'document_reviews', 'document_state_events'] as $table) {
                    $this->assertDatabaseCount($table, 0);
                }
                if ($previousId !== null) {
                    $this->assertDatabaseMissing('financial_documents', ['id' => $previousId]);
                }
                Lease::requireCleanupConfirmation();
                config(['database.connections.p6_int01_document_peer' => config('database.connections.pgsql')]);
                $peer = DB::connection('p6_int01_document_peer');
                self::assertSame($name, $peer->selectOne('SELECT current_database() AS name')->name);
                self::assertNotSame(DB::connection()->getPdo(), $peer->getPdo());
                self::assertNotSame(DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                    $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                $owner = \App\Models\User::factory()->create();
                $service = new \App\Services\Documents\DocumentIngestionService();
                $file = static fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent(
                    'synthetic-int01.txt', "BancoPosta\nEstratto conto\nPeriodo: 01/04/2046 - 15/04/2046\nValuta: EUR\nSaldo iniziale: 6,30\nSaldo finale: 5,00\nTotale entrate: 0,00\nTotale uscite: 1,30\n03/04/2046|03/04/2046|Synthetic isolated document|1,30|");
                $confirm = static function ($document) use ($owner): void {
                    app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document->id);
                    app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
                };
                $writer = DB::connection();
                $writerPdo = $writer->getPdo();
                $peerPdo = $peer->getPdo();
                $identitySql = 'SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid';
                $writerIdentity = $writer->selectOne($identitySql);
                $peerIdentity = $peer->selectOne($identitySql);
                self::assertSame($name, $writerIdentity->db);
                self::assertSame($name, $peerIdentity->db);
                self::assertSame('public', $writerIdentity->schema);
                self::assertSame('public', $peerIdentity->schema);
                $oidSql = 'SELECT oid::text AS oid FROM pg_database WHERE datname = current_database()';
                self::assertSame($writer->selectOne($oidSql)->oid, $peer->selectOne($oidSql)->oid);
                $assertConfirmed = static function ($connection, string $id): void {
                    $document = $connection->table('financial_documents')->where('id', $id)->sole();
                    self::assertSame('validated', $document->status);
                    self::assertSame('validated', $document->validation_status);
                    self::assertSame(1, (int) $document->revision);
                    $extraction = $connection->table('document_extractions')->where('financial_document_id', $id)->sole();
                    self::assertSame(1, (int) $extraction->revision);
                    $review = $connection->table('document_reviews')->where('document_extraction_id', $extraction->id)->sole();
                    self::assertSame('confirm', $review->decision);
                    self::assertSame(1, $connection->table('document_state_events')->where('financial_document_id', $id)
                        ->where('from_status', 'requires_review')->where('to_status', 'validated')->count());
                };
                $assertEmpty = static function ($connection): void {
                    foreach (['financial_documents', 'document_extractions', 'document_reviews', 'document_state_events'] as $table) {
                        self::assertSame(0, $connection->table($table)->count());
                    }
                };
                $writer->beginTransaction();
                try {
                    $rolledBack = $service->ingest($owner, $file());
                    $confirm($rolledBack);
                    $assertConfirmed($writer, $rolledBack->id);
                    self::assertSame(0, $peer->table('financial_documents')->where('id', $rolledBack->id)->count());
                    $assertEmpty($peer);
                } finally {
                    if ($writer->transactionLevel() > 0) {
                        $writer->rollBack(0);
                    }
                }
                $assertEmpty($peer);
                $writer->beginTransaction();
                try {
                    $committed = $service->ingest($owner, $file());
                    $confirm($committed);
                    $assertConfirmed($writer, $committed->id);
                    $assertEmpty($peer);
                    $writer->commit();
                } finally {
                    if ($writer->transactionLevel() > 0) {
                        $writer->rollBack(0);
                    }
                }
                self::assertSame(1, $peer->table('financial_documents')->where('id', $committed->id)->count());
                $assertConfirmed($peer, $committed->id);
                $events = $peer->table('document_state_events')->orderBy('id')->get()->all();
                $replay = $service->ingest($owner, $file());
                self::assertSame($committed->id, $replay->id);
                $assertConfirmed($peer, $committed->id);
                self::assertSame(1, $peer->table('financial_documents')->count());
                self::assertSame(1, $peer->table('document_extractions')->count());
                self::assertSame(1, $peer->table('document_reviews')->count());
                self::assertEquals($events, $peer->table('document_state_events')->orderBy('id')->get()->all());
                self::assertSame(0, $peer->table('payslips')->count());
                self::assertSame(0, $peer->table('salary_receipt_allocations')->count());
                self::assertSame(0, $peer->table('ledger_postings')->count());
                self::assertSame(0, $peer->table('transactions')->count());
                self::assertSame('validated', $peer->table('financial_documents')->where('id', $committed->id)->value('status'));
                self::assertSame($writerPdo, $writer->getPdo());
                self::assertSame($peerPdo, $peer->getPdo());
                self::assertEquals($writerIdentity, $writer->selectOne($identitySql));
                self::assertEquals($peerIdentity, $peer->selectOne($identitySql));
                self::assertSame($writerPdo, $writer->getPdo());
                self::assertSame($peerPdo, $peer->getPdo());
                self::assertSame(0, $writer->transactionLevel());
                self::assertSame(0, $peer->transactionLevel());
                self::assertFalse($writerPdo->inTransaction());
                self::assertFalse($peerPdo->inTransaction());
                $previousId = $committed->id;
                // Explicit observer teardown witness, before confirming lease cleanup.
                $peerPid = (int) $peerIdentity->pid;
                unset($peerPdo);
                DB::purge('p6_int01_document_peer');
                self::assertArrayNotHasKey('p6_int01_document_peer', DB::getConnections());
                self::assertSame(0, (int) $writer->selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE pid = ?', [$peerPid])->n);
                self::assertSame($name, Lease::current());
                Lease::confirmCleanup();
            });
            self::assertSame($original, config('database.connections'));
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertEquals($before, $this->globalFingerprint());
            self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [end($names)])->n);
        }
        self::assertNotSame($names[0], $names[1]);
    }


    public function test_replaced_administrative_session_retains_owned_database_without_retry(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $name = $oid = $marker = $pdo = $root = null;
        try {
            Lease::run(function () use (&$name, &$oid, &$marker, &$pdo, &$root, $original): void {
                $name = Lease::current();
                $admin = DB::connection('p6_int01_database_admin');
                $pdo = $admin->getPdo();
                $root = $pdo->query('SELECT current_database() AS db, pg_backend_pid() AS pid')->fetch(\PDO::FETCH_ASSOC);
                $statement = $pdo->prepare("SELECT oid::text AS oid, pg_catalog.shobj_description(oid, 'pg_database') AS marker FROM pg_database WHERE datname = ?");
                $statement->execute([$name]);
                ['oid' => $oid, 'marker' => $marker] = $statement->fetch(\PDO::FETCH_ASSOC);
                self::assertTrue(str_starts_with($marker, 'vaultflow-int01:'));
                config(['database.connections.p6_int01_replacement' => $original['pgsql']]);
                $replacement = DB::connection('p6_int01_replacement');
                self::assertNotSame($pdo, $replacement->getPdo());
                self::assertNotSame($root['pid'], $replacement->getPdo()->query('SELECT pg_backend_pid()')->fetchColumn());
                $admin->setPdo($replacement->getPdo());
                // Any Laravel retry or statement on this replacement is forbidden.
                $admin->setReconnector(static function (): never {
                    throw new \LogicException('Unexpected administrative reconnect.');
                });
                $admin->beforeExecuting(static function (): never {
                    throw new \LogicException('Unexpected administrative SQL on replacement.');
                });
            });
            self::fail('Expected administrative session rejection.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic administrative session changed; database retained.', $error->getMessage());
            self::assertSame($original, config('database.connections'));
            self::assertEquals($before, $this->globalFingerprint());
            self::assertSame(1, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [$name])->n);
        } finally {
            DB::purge('p6_int01_replacement');
            // Dispose the deliberately retained fixture only through the original verified PDO.
            if ($pdo instanceof \PDO && Lease::isScenarioName($name) && $oid !== null && is_string($marker)) {
                self::assertSame($root, $pdo->query('SELECT current_database() AS db, pg_backend_pid() AS pid')->fetch(\PDO::FETCH_ASSOC));
                $statement = $pdo->prepare("SELECT oid::text AS oid, pg_catalog.shobj_description(oid, 'pg_database') AS marker FROM pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)");
                $statement->execute([$name]);
                self::assertSame(['oid' => $oid, 'marker' => $marker], $statement->fetch(\PDO::FETCH_ASSOC));
                $statement = $pdo->prepare('SELECT count(*) FROM pg_stat_activity WHERE datid = CAST(? AS oid)');
                $statement->execute([$oid]);
                self::assertSame(0, (int) $statement->fetchColumn());
                self::assertNotFalse($pdo->exec('DROP DATABASE "'.$name.'"'));
            }
        }
        self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [$name])->n);
    }

    public function test_exception_restores_configuration_and_only_owned_database_is_removed(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $name = null;
        $worker = null;
        try {
            Lease::run(function () use (&$name, &$worker): void {
                $name = Lease::current();
                $worker = new Process([PHP_BINARY, '-r', 'fwrite(STDOUT, "READY\n"); fflush(STDOUT); sleep(15);']);
                $worker->setTimeout(20);
                Lease::trackWorker($worker);
                $worker->start();
                self::assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY')));
                throw new RuntimeException('Synthetic scenario exception.');
            });
            self::fail('Expected scenario exception.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic scenario exception.', $error->getMessage());
        }
        self::assertNotNull($worker);
        self::assertFalse($worker->isRunning());
        self::assertTrue(Lease::isScenarioName($name));
        self::assertSame($original, config('database.connections'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertEquals($before, $this->globalFingerprint());
        self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [$name])->n);
    }

    public function test_worker_target_requires_exact_configured_database_and_server_identity(): void
    {
        $keys = ['VAULTFLOW_TEST_SCENARIO_DATABASE', 'VAULTFLOW_TEST_SCENARIO_IDENTITY', 'VAULTFLOW_TEST_SCENARIO_PROOF'];
        $previous = [];
        foreach ($keys as $key) {
            $previous[$key] = getenv($key);
        }
        try {
            Lease::run(function (): void {
                $environment = Lease::workerEnvironment();
                foreach ($environment as $key => $value) {
                    if ($key !== 'DB_DATABASE') {
                        putenv($key.'='.$value);
                    }
                }
                self::assertSame(Lease::current(), Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_PROOF='.str_repeat('0', 64));
                self::assertNull(Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_PROOF');
                self::assertNull(Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_PROOF='.$environment['VAULTFLOW_TEST_SCENARIO_PROOF']);
                self::assertSame(Lease::current(), Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_IDENTITY='.str_repeat('0', 64));
                self::assertNull(Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_IDENTITY='.$environment['VAULTFLOW_TEST_SCENARIO_IDENTITY']);
                putenv('VAULTFLOW_TEST_SCENARIO_DATABASE=vaultflow_test_int01_'.str_repeat('0', 24));
                self::assertNull(Lease::workerDatabase());
                putenv('VAULTFLOW_TEST_SCENARIO_DATABASE=vaultflow_test');
                self::assertNull(Lease::workerDatabase());
            });
        } finally {
            foreach ($previous as $key => $value) {
                putenv($value === false ? $key : $key.'='.$value);
            }
        }
    }

    public function test_lease_requires_explicit_root_provisioning_opt_in(): void
    {
        $key = 'VAULTFLOW_TEST_DATABASE_LEASE_ROOT';
        $original = getenv($key);
        $before = $this->globalFingerprint();
        try {
            foreach ([false, '{"host":"unapproved"}'] as $invalid) {
                putenv($invalid === false ? $key : $key.'='.$invalid);
                try {
                    Lease::run(static fn () => self::fail('Unapproved lease executed.'));
                    self::fail('Expected root admission rejection.');
                } catch (RuntimeException $error) {
                    self::assertSame('Synthetic database lease root not explicitly authorized.', $error->getMessage());
                }
            }
        } finally {
            putenv($original === false ? $key : $key.'='.$original);
        }
        self::assertEquals($before, $this->globalFingerprint());
    }

    public function test_unapproved_database_is_rejected_before_connection_switch(): void
    {
        $original = config('database.connections.pgsql');
        config(['database.connections.pgsql.database' => 'unapproved_database']);
        try {
            Lease::run(static fn () => self::fail('Unapproved lease executed.'));
            self::fail('Expected admission rejection.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic database lease requires the isolated root test database.', $error->getMessage());
        } finally {
            config(['database.connections.pgsql' => $original]);
        }
        foreach (['vaultflow_test', 'postgres', 'vaultflow_test_int01_unsafe', '', null] as $name) {
            self::assertFalse(Lease::isScenarioName($name));
        }
    }

    public function test_original_migration_empty_rollback_and_configured_rollback_fail_closed(): void
    {
        Lease::run(function (): void {
            $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
            $migration->up();
            self::assertSame(0, DB::table('public.vaultflow_projection_capacity')->count());
            $migration->down();
            self::assertNull(DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::text AS name")->name);
            $migration->up();
            DB::statement('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 2, 1, 1, true)');
            foreach ([
                fn () => $migration->down(),
                fn () => DB::statement('UPDATE public.vaultflow_projection_capacity SET generation = 1'),
                fn () => DB::statement('DELETE FROM public.vaultflow_projection_capacity'),
                fn () => DB::statement('TRUNCATE public.vaultflow_projection_capacity'),
            ] as $forbidden) {
                try {
                    $forbidden();
                    self::fail('Forbidden capacity operation accepted.');
                } catch (QueryException $error) {
                    self::assertSame('23514', (string) $error->getCode());
                }
            }
            $row = DB::table('public.vaultflow_projection_capacity')->sole();
            self::assertSame(2, (int) $row->generation);
            self::assertTrue((bool) $row->enabled);
        });
    }
}
