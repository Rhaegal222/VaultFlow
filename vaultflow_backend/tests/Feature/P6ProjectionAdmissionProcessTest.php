<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Infrastructure\ProjectionAdmission;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class P6ProjectionAdmissionProcessTest extends TestCase
{
    /** @return array{Process, InputStream, int} */
    private function hold(int $owner, int $ownerSlots, int $globalSlots, array &$workers): array
    {
        $input = new InputStream();
        $worker = new Process([
            PHP_BINARY, base_path('tests/Support/projection_admission_worker.php'),
            (string) $owner, (string) $ownerSlots, (string) $globalSlots,
        ], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'),
            'DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => 'vaultflow_test',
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
        }), 'Synthetic admission worker did not acquire capacity.');
        self::assertSame(1, preg_match('/HELD=(\d+)\n/', $output, $matches));
        return [$worker, $input, (int) $matches[1]];
    }

    private function release(Process $worker, InputStream $input): void
    {
        $input->write("release\n");
        $input->close();
        self::assertSame(0, $worker->wait());
        self::assertStringContainsString('COMPLETED', $worker->getOutput());
    }

    private function admission(): ProjectionAdmission
    {
        $pdo = DB::connection()->getPdo();
        self::assertSame('vaultflow_test', $pdo->query('SELECT current_database()')->fetchColumn());
        return new ProjectionAdmission($pdo);
    }

    public function test_multiple_owner_slots_and_global_cap_across_independent_processes(): void
    {
        $workers = [];
        $admission = $this->admission();
        $never = static fn () => self::fail('Contended work was executed.');
        try {
            [$first, $firstInput, $firstPid] = $this->hold(301, 2, 3, $workers);
            [$second, $secondInput, $secondPid] = $this->hold(301, 2, 3, $workers);
            [$third, $thirdInput, $thirdPid] = $this->hold(302, 2, 3, $workers);
            self::assertCount(3, array_unique([$firstPid, $secondPid, $thirdPid]));
            self::assertNull($admission->tryRun(301, 2, 3, $never));
            self::assertNull($admission->tryRun(303, 2, 3, $never));
            $this->release($second, $secondInput);
            self::assertSame('released', $admission->tryRun(301, 2, 3, static fn () => 'released'));
            $this->release($first, $firstInput);
            $this->release($third, $thirdInput);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(0);
            }
        }
        self::assertSame('all released', $admission->tryRun(301, 2, 3, static fn () => 'all released'));
    }

    public function test_lost_admitted_database_session_cannot_return_success_and_releases_locks(): void
    {
        $workers = [];
        $admission = $this->admission();
        try {
            [$worker, $input, $pid] = $this->hold(311, 1, 1, $workers);
            $pdo = DB::connection()->getPdo();
            // The PID comes only from this test's child, never a runtime request.
            $terminate = $pdo->prepare("SELECT pg_terminate_backend(pid, 5000) FROM pg_stat_activity WHERE pid = CAST(? AS integer) AND datname = 'vaultflow_test' AND pid <> pg_backend_pid()");
            $terminate->execute([$pid]);
            self::assertTrue($terminate->fetchColumn());
            $terminate->closeCursor();
            self::assertSame('recovered', $admission->tryRun(311, 1, 1, static fn () => 'recovered'));
            $input->write("release\n");
            $input->close();
            self::assertSame(1, $worker->wait());
            self::assertStringContainsString('FAILED_CLOSED', $worker->getOutput());
            self::assertStringNotContainsString('COMPLETED', $worker->getOutput());
            // This does not claim that a disconnected worker stops CPU work.
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(0);
            }
        }
    }
}
