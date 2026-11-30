<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Infrastructure\ProjectionAdmission;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Tests\TestCase;

final class P6ProjectionAdmissionTest extends TestCase
{
    private function peer(string $name): PDO
    {
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $this->beforeApplicationDestroyed(static fn () => DB::purge($name));
        return DB::connection($name)->getPdo();
    }

    public function test_owner_and_global_contention_release_on_distinct_postgresql_sessions(): void
    {
        $one = DB::connection()->getPdo();
        $two = $this->peer('projection_peer_two');
        $three = $this->peer('projection_peer_three');
        $pids = array_map(static fn (PDO $pdo) => $pdo->query('SELECT pg_backend_pid()')->fetchColumn(), [$one, $two, $three]);
        self::assertCount(3, array_unique($pids));
        $a = new ProjectionAdmission($one);
        $b = new ProjectionAdmission($two);
        $c = new ProjectionAdmission($three);
        $never = static function (): string {
            self::fail('Contended request executed.');
        };
        $result = $a->tryRun(71, 1, 2, function (PDO $pdo) use ($b, $c, $never): string {
            self::assertSame('on', $pdo->query('SHOW transaction_read_only')->fetchColumn());
            self::assertNull($b->tryRun(71, 1, 2, $never));
            self::assertSame('second', $b->tryRun(72, 1, 2, function () use ($c, $never): string {
                self::assertNull($c->tryRun(73, 1, 2, $never));
                return 'second';
            }));
            // The global rejection released its owner slot immediately.
            self::assertSame('third', $c->tryRun(73, 1, 2, static fn () => 'third'));
            return 'first';
        });
        self::assertSame('first', $result);
        self::assertSame('reused', $b->tryRun(71, 1, 2, static fn () => 'reused'));
        self::assertFalse($one->inTransaction());
        self::assertFalse($two->inTransaction());
        self::assertFalse($three->inTransaction());
    }

    public function test_rollback_releases_capacity_and_nested_context_is_rejected(): void
    {
        $pdo = DB::connection()->getPdo();
        $a = new ProjectionAdmission($pdo);
        $b = new ProjectionAdmission($this->peer('projection_peer_rollback'));
        try {
            $a->tryRun(81, 1, 1, static function (): string {
                throw new RuntimeException('Synthetic work failure.');
            });
            self::fail('Expected failure.');
        } catch (RuntimeException $exception) {
            self::assertSame('Synthetic work failure.', $exception->getMessage());
        }
        self::assertSame('after', $b->tryRun(81, 1, 1, static fn () => 'after'));
        $pdo->beginTransaction();
        try {
            $a->tryRun(81, 1, 1, static fn () => self::fail('Nested callback executed.'));
            self::fail('Nested admission accepted.');
        } catch (RuntimeException $exception) {
            self::assertSame('Invalid projection admission context.', $exception->getMessage());
            self::assertTrue($pdo->inTransaction());
        } finally {
            $pdo->rollBack();
        }
    }

    public function test_invalid_capacity_never_executes_work(): void
    {
        $a = new ProjectionAdmission(DB::connection()->getPdo());
        foreach ([[0, 1, 1], [1, 0, 1], [1, 2, 1], [1, 1, 257]] as $limits) {
            try {
                $a->tryRun(...[...$limits, static fn () => self::fail('Invalid capacity executed.')]);
                self::fail('Invalid capacity accepted.');
            } catch (RuntimeException $exception) {
                self::assertSame('Invalid projection admission context.', $exception->getMessage());
            }
        }
    }
}
