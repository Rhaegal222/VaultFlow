<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class DeclaredOpportunityReceiptConcurrencyTest extends TestCase
{
    public function test_recreate_after_table_reset_and_independent_commit_rollback_schedules(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p4_opportunity_test_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p4_opportunity_test' => array_replace(
                config('database.connections.pgsql'), ['search_path' => $schema]
            )]);
            DB::setDefaultConnection('p4_opportunity_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement('CREATE TABLE users (id bigint PRIMARY KEY)');
            DB::table('users')->insert(['id' => 1]);
            $migration = require database_path('migrations/2026_12_01_010100_create_declared_opportunity_receipts.php');
            $migration->up();
            // Reproduce migrate:fresh dropping tables but retaining the standalone function.
            DB::statement('DROP TABLE declared_opportunity_receipts');
            $migration->up();
            DB::transaction(fn () => $migration->down());
            $migration->up();

            foreach ([true, false] as $commit) {
                $stream = hash('sha256', $commit ? 'synthetic-commit' : 'synthetic-rollback');
                $this->schedule($schema, $stream, $commit);
                $row = DB::table('declared_opportunity_receipts')->where('stream_digest', $stream)->sole();
                self::assertSame(1, (int) $row->sequence);
                self::assertSame(hash('sha256', $commit ? 'parent-content' : 'peer-content'), $row->event_digest);
            }
            self::assertSame(2, DB::table('declared_opportunity_receipts')->count());
            $triggers = DB::select("SELECT tgname FROM pg_trigger WHERE tgrelid = 'declared_opportunity_receipts'::regclass AND NOT tgisinternal AND tgenabled = 'O' ORDER BY tgname");
            self::assertSame(['p4_opportunity_receipt_guard', 'p4_opportunity_receipt_truncate_guard'],
                array_map(static fn ($row): string => $row->tgname, $triggers));
            foreach ([
                fn () => DB::table('declared_opportunity_receipts')->update(['state' => 'withdrawn']),
                fn () => DB::table('declared_opportunity_receipts')->delete(),
                fn () => DB::statement('TRUNCATE declared_opportunity_receipts'),
            ] as $mutation) {
                try {
                    DB::transaction($mutation);
                    self::fail('Rebuilt opportunity receipt guard permitted mutation.');
                } catch (\Illuminate\Database\QueryException $exception) {
                    self::assertSame('23514', (string) $exception->getCode());
                }
            }
            self::assertSame(2, DB::table('declared_opportunity_receipts')->count());
            try {
                DB::transaction(fn () => $migration->down());
                self::fail('Populated receipt rollback accepted.');
            } catch (RuntimeException $exception) {
                self::assertSame('Opportunity receipt history requires review before rollback.', $exception->getMessage());
            }
            self::assertSame(2, DB::table('declared_opportunity_receipts')->count());
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p4_opportunity_test');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function schedule(string $schema, string $stream, bool $commit): void
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_opportunity_receipt.php'),
            $schema, $stream], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
            'DB_PORT' => (string) config('database.connections.pgsql.port'),
            'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
            'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
        ]);
        $worker->setTimeout(25);
        $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
        DB::beginTransaction();
        try {
            DB::table('declared_opportunity_receipts')->insert([
                'user_id' => 1, 'stream_digest' => $stream, 'event_key_digest' => hash('sha256', 'same-event'),
                'event_digest' => hash('sha256', 'parent-content'), 'revision_digest' => hash('sha256', 'same-revision'),
                'sequence' => 1, 'state' => 'declared', 'effective_at' => '2020-01-01T00:00:00Z',
                'known_at' => '2020-01-02T00:00:00Z', 'available_until' => '2020-01-10T00:00:00Z',
            ]);
            $worker->start();
            self::assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY=')));
            self::assertSame(1, preg_match('/READY=([0-9]+)\b/', $worker->getOutput(), $match));
            $peerPid = (int) $match[1];
            $deadline = microtime(true) + 10;
            $blocked = false;
            do {
                $blocked = (int) DB::selectOne('SELECT CASE WHEN CAST(? AS integer) = ANY(pg_blocking_pids(CAST(? AS integer))) THEN 1 ELSE 0 END AS blocked',
                    [$parentPid, $peerPid])->blocked === 1;
                if (! $blocked) {
                    usleep(20000);
                }
            } while (! $blocked && microtime(true) < $deadline && $worker->isRunning());
            self::assertTrue($blocked, 'Peer did not wait for the retained parent lock.');
            if ($commit) {
                DB::commit();
            } else {
                DB::rollBack();
            }
            $worker->wait();
            self::assertTrue($worker->isSuccessful(), 'Independent opportunity receipt worker failed.');
            self::assertStringContainsString($commit ? 'RESULT=rejected' : 'RESULT=created', $worker->getOutput());
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            $worker->stop(1);
        }
    }
}
