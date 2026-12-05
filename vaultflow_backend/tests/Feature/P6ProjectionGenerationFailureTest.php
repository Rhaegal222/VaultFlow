<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Infrastructure\ProjectionCapacityGeneration;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

final class P6ProjectionGenerationFailureTest extends TestCase
{
    private function fixture(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->generationScenario($scenario));
    }

    private function generationScenario(\Closure $scenario): void
    {
        $db = DB::connection();
        $pdo = $db->getPdo();
        self::assertSame(SyntheticPostgresDatabase::current(), $pdo->query('SELECT current_database()')->fetchColumn());
        self::assertFalse($pdo->inTransaction());
        $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
        self::assertFalse((bool) $pdo->query("SELECT to_regclass('public.vaultflow_projection_capacity') IS NOT NULL")->fetchColumn());
        $migration->up();
        // Never overwrite an existing configuration.
        self::assertSame(0, (int) $pdo->query('SELECT count(*) FROM public.vaultflow_projection_capacity')->fetchColumn());
        $workers = [];
        try {
            $pdo->exec('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 1, 1, 1, true)');
            $scenario($db, $workers);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(0, 9);
                }
            }
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // The owned database lease performs cleanup after peer disconnects.
        }
    }

    private function worker(int $generation, array &$workers): array
    {
        $input = new InputStream();
        $worker = new Process([
            PHP_BINARY, base_path('tests/Support/projection_generation_worker.php'),
            '921', (string) $generation, '1', '1',
        ], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'),
            'DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => SyntheticPostgresDatabase::current(),
            'VAULTFLOW_TEST_SCENARIO_DATABASE' => SyntheticPostgresDatabase::current(),
            'DB_HOST' => (string) config('database.connections.pgsql.host'),
            'DB_PORT' => (string) config('database.connections.pgsql.port'),
            'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
            'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
            'DB_URL' => false, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ]);
        $worker->setTimeout(20);
        $worker->setInput($input);
        $workers[] = $worker;
        $worker->start();
        $output = '';
        self::assertTrue($worker->waitUntil(static function ($type, $chunk) use (&$output): bool {
            $output .= $chunk;
            return preg_match('/HELD=\d+\n/', $output) === 1;
        }), 'Synthetic generation worker did not acquire capacity.');
        self::assertSame(1, preg_match('/HELD=(\d+)\n/', $output, $matches));
        return [$worker, $input, (int) $matches[1]];
    }

    private function assertWriterDenied(Connection $db): void
    {
        try {
            $db->getPdo()->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2');
            self::fail('Writer changed an active generation.');
        } catch (PDOException $error) {
            self::assertSame('55P03', (string) $error->getCode());
        }
    }

    public function test_killed_worker_releases_generation_and_capacity_without_result(): void
    {
        $this->fixture(function (Connection $db, array &$workers): void {
            [$worker, , $pid] = $this->worker(1, $workers);
            $pdo = $db->getPdo();
            $fence = new ProjectionCapacityGeneration();
            $never = static fn () => self::fail('Contended work executed.');
            self::assertNull($fence->runLaravel($db, 922, 1, 1, 1, $never));
            $this->assertWriterDenied($db);
            $worker->signal(9);
            $worker->stop(0, 9);
            self::assertFalse($worker->isRunning());
            self::assertStringNotContainsString('COMPLETED', $worker->getOutput());

            // Allow server-side disconnect processing, bounded without relying
            // on a fixed sleep or terminating any unrelated backend.
            $probe = $pdo->prepare("SELECT EXISTS (SELECT 1 FROM pg_stat_activity WHERE pid = CAST(? AS integer) AND datname = current_database())");
            $deadline = hrtime(true) + 5_000_000_000;
            do {
                $probe->execute([$pid]);
                $alive = $probe->fetchColumn();
                $probe->closeCursor();
                if (! $alive) {
                    break;
                }
                usleep(10_000);
            } while (hrtime(true) < $deadline);
            self::assertFalse((bool) $alive, 'Killed test worker still has a PostgreSQL session.');
            self::assertSame(1, $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2'));
            self::assertNull($fence->runLaravel($db, 921, 1, 1, 1, $never));
            self::assertSame('recovered', $fence->runLaravel($db, 921, 2, 1, 1, static fn () => 'recovered'));
        });
    }

    public function test_lost_database_session_denies_result_and_allows_new_generation(): void
    {
        $this->fixture(function (Connection $db, array &$workers): void {
            [$worker, $input, $pid] = $this->worker(1, $workers);
            $pdo = $db->getPdo();
            $this->assertWriterDenied($db);
            // Only the PID supplied by this synthetic child; test DB only.
            $terminate = $pdo->prepare("SELECT pg_terminate_backend(pid, 5000) FROM pg_stat_activity WHERE pid = CAST(? AS integer) AND datname = current_database() AND pid <> pg_backend_pid()");
            $terminate->execute([$pid]);
            self::assertTrue($terminate->fetchColumn());
            $terminate->closeCursor();
            self::assertSame(1, $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2'));
            self::assertSame('recovered', (new ProjectionCapacityGeneration())->runLaravel($db, 921, 2, 1, 1, static fn () => 'recovered'));
            $input->write("release\n");
            $input->close();
            self::assertSame(1, $worker->wait());
            self::assertStringContainsString('FAILED_CLOSED', $worker->getOutput());
            self::assertStringNotContainsString('COMPLETED', $worker->getOutput());
            // Database lock release does not prove that disconnected PHP CPU
            // work has ceased; that requires an independent worker deadline.
        });
    }

    public function test_uncommitted_writer_denies_both_generations_then_commit_or_rollback_is_observed(): void
    {
        $this->fixture(function (Connection $db, array &$workers): void {
            $name = 'projection_generation_writer_peer';
            config(['database.connections.'.$name => config('database.connections.pgsql')]);
            $this->beforeApplicationDestroyed(static fn () => DB::purge($name));
            $peer = DB::connection($name);
            $pdo = $db->getPdo();
            $fence = new ProjectionCapacityGeneration();
            $never = static fn () => self::fail('Denied generation executed.');
            foreach ([false, true] as $commit) {
                $pdo->beginTransaction();
                try {
                    $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2');
                    self::assertNull($fence->runLaravel($peer, 921, 1, 1, 1, $never));
                    self::assertNull($fence->runLaravel($peer, 921, 2, 1, 1, $never));
                    self::assertFalse($peer->getPdo()->inTransaction());
                    $commit ? $pdo->commit() : $pdo->rollBack();
                } finally {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                }
                $current = $commit ? 2 : 1;
                self::assertSame('current', $fence->runLaravel($peer, 921, $current, 1, 1, static fn () => 'current'));
                self::assertNull($fence->runLaravel($peer, 921, 3 - $current, 1, 1, $never));
            }
        });
    }
}
