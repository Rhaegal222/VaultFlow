<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Infrastructure\ProjectionAdmission;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use Throwable;

final class P6LaravelProjectionAdmissionTest extends TestCase
{
    private function peer(string $name): Connection
    {
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $this->beforeApplicationDestroyed(static fn () => DB::purge($name));
        return DB::connection($name);
    }

    public function test_framework_queries_use_pinned_read_only_repeatable_read_transaction(): void
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $other = $this->peer('projection_laravel_peer');
        $admission = new ProjectionAdmission($pdo);
        $competitor = new ProjectionAdmission($other->getPdo());
        $pid = (int) $pdo->query('SELECT pg_backend_pid()')->fetchColumn();
        $body = $admission->tryRunLaravel($connection, 401, 1, 1, function (Connection $db) use ($pdo, $pid, $competitor): string {
            self::assertSame(1, $db->transactionLevel());
            self::assertSame($pdo, $db->getReadPdo());
            $state = $db->selectOne("SELECT pg_backend_pid() AS pid, current_setting('transaction_read_only') AS ro, current_setting('transaction_isolation') AS isolation");
            self::assertSame($pid, (int) $state->pid);
            self::assertSame('on', $state->ro);
            self::assertSame('repeatable read', $state->isolation);
            self::assertNull($competitor->tryRun(402, 1, 1, static fn () => self::fail('Contended work executed.')));
            return json_encode(['synthetic' => 'exact'], JSON_THROW_ON_ERROR);
        });
        self::assertSame('{"synthetic":"exact"}', $body);
        self::assertSame(0, $connection->transactionLevel());
        self::assertFalse($pdo->inTransaction());
        self::assertSame('reused', $competitor->tryRun(402, 1, 1, static fn () => 'reused'));
    }

    public function test_framework_denial_and_callback_failure_release_capacity(): void
    {
        $connection = DB::connection();
        $other = $this->peer('projection_laravel_failure');
        $admission = new ProjectionAdmission($connection->getPdo());
        $competitor = new ProjectionAdmission($other->getPdo());
        $competitor->tryRun(411, 1, 1, function () use ($admission, $connection): string {
            self::assertNull($admission->tryRunLaravel($connection, 411, 1, 1, static fn () => self::fail('Denied callback executed.')));
            self::assertSame(0, $connection->transactionLevel());
            return 'held';
        });
        try {
            $admission->tryRunLaravel($connection, 411, 1, 1, static function (): string {
                throw new RuntimeException('Synthetic callback failure.');
            });
            self::fail('Expected failure.');
        } catch (RuntimeException $exception) {
            self::assertSame('Synthetic callback failure.', $exception->getMessage());
        }
        self::assertSame(0, $connection->transactionLevel());
        self::assertSame('recovered', $competitor->tryRun(411, 1, 1, static fn () => 'recovered'));
    }

    public function test_framework_connection_loss_does_not_retry_query_on_new_session(): void
    {
        $connection = $this->peer('projection_laravel_lost');
        $other = DB::connection();
        self::assertSame('vaultflow_test', $other->getPdo()->query('SELECT current_database()')->fetchColumn());
        self::assertSame('vaultflow_test', $connection->getPdo()->query('SELECT current_database()')->fetchColumn());
        $pdo = $connection->getPdo();
        $admission = new ProjectionAdmission($pdo);
        $reconnects = 0;
        $calls = 0;
        $afterQuery = false;
        $connection->setReconnector(static function () use (&$reconnects): void {
            ++$reconnects;
            throw new RuntimeException('Unexpected reconnect.');
        });
        $failed = false;
        try {
            $admission->tryRunLaravel($connection, 421, 1, 1, function (Connection $db) use ($other, &$calls, &$afterQuery): string {
                ++$calls;
                $pid = (int) $db->selectOne('SELECT pg_backend_pid() AS pid')->pid;
                $terminate = $other->selectOne("SELECT pg_terminate_backend(pid, 5000) AS terminated FROM pg_stat_activity WHERE pid = CAST(? AS integer) AND datname = 'vaultflow_test' AND pid <> pg_backend_pid()", [$pid]);
                self::assertTrue($terminate->terminated);
                $db->selectOne('SELECT 1 AS value');
                $afterQuery = true;
                return 'must not escape';
            });
        } catch (Throwable $exception) {
            // Do not swallow failed test assertions as infrastructure failures.
            if ($exception instanceof \PHPUnit\Framework\AssertionFailedError) {
                throw $exception;
            }
            $failed = true;
        }
        self::assertTrue($failed);
        self::assertSame(1, $calls);
        self::assertFalse($afterQuery);
        self::assertSame(0, $reconnects);
        self::assertSame('recovered', (new ProjectionAdmission($other->getPdo()))->tryRun(421, 1, 1, static fn () => 'recovered'));
    }

    public function test_framework_rejects_replaced_transaction_on_same_pdo(): void
    {
        $this->assertMarkerViolation('projection_replaced_transaction', static function (Connection $db): void {
            $pdo = $db->getPdo();
            $pdo->commit();
            $pdo->beginTransaction();
            $pdo->exec('SET TRANSACTION READ ONLY');
            self::assertSame(1, $db->transactionLevel());
            self::assertTrue($pdo->inTransaction());
        });
    }

    public function test_framework_rejects_early_release_of_admission_marker(): void
    {
        $this->assertMarkerViolation('projection_released_marker', static function (Connection $db): void {
            $db->getPdo()->exec('RELEASE SAVEPOINT vaultflow_projection_admission_pin');
        });
    }

    private function assertMarkerViolation(string $name, \Closure $violate): void
    {
        $connection = $this->peer($name);
        $pdo = $connection->getPdo();
        $other = DB::connection();
        $admission = new ProjectionAdmission($pdo);
        $calls = 0;
        $returnedFromCallback = false;
        try {
            $admission->tryRunLaravel($connection, 431, 1, 1, static function (Connection $db) use ($violate, &$calls, &$returnedFromCallback): string {
                ++$calls;
                $violate($db);
                $returnedFromCallback = true;
                return 'must not escape';
            });
            self::fail('Expected missing savepoint to reject the result.');
        } catch (\PDOException $exception) {
            self::assertSame('3B001', (string) $exception->getCode());
        }
        self::assertSame(1, $calls);
        self::assertTrue($returnedFromCallback);
        self::assertSame(0, $connection->transactionLevel());
        self::assertFalse($pdo->inTransaction());
        self::assertSame('recovered', (new ProjectionAdmission($other->getPdo()))->tryRun(431, 1, 1, static fn () => 'recovered'));
        self::assertSame('same connection reused', $admission->tryRunLaravel($connection, 431, 1, 1, static fn () => 'same connection reused'));
    }

    public function test_framework_rejects_mismatched_named_connection_before_callback(): void
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $other = $this->peer('projection_mismatched_connection');
        $otherPdo = $other->getPdo();
        self::assertNotSame($pdo, $otherPdo);
        $admission = new ProjectionAdmission($pdo);
        try {
            $admission->tryRunLaravel($other, 441, 1, 1, static fn () => self::fail('Mismatched callback executed.'));
            self::fail('Expected connection mismatch to reject admission.');
        } catch (RuntimeException $exception) {
            self::assertSame('Invalid projection admission context.', $exception->getMessage());
        }
        self::assertSame(0, $connection->transactionLevel());
        self::assertSame(0, $other->transactionLevel());
        self::assertFalse($pdo->inTransaction());
        self::assertFalse($otherPdo->inTransaction());
        self::assertSame('available', (new ProjectionAdmission($otherPdo))->tryRun(441, 1, 1, static fn () => 'available'));
    }
}
