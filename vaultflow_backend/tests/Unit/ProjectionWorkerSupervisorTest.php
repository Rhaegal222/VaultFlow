<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Infrastructure\ProjectionWorkerSupervisor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ProjectionWorkerSupervisorTest extends TestCase
{
    private function supervisor(): ProjectionWorkerSupervisor
    {
        return new ProjectionWorkerSupervisor(PHP_BINARY, __DIR__.'/../Support/projection_deadline_fixture.php');
    }

    public function test_returns_exact_completed_bytes_and_transmits_bounded_input(): void
    {
        $supervisor = $this->supervisor();
        self::assertSame('{"synthetic":true}', $supervisor->run('normal', 5000, 64));
        $input = str_repeat('synthetic', 7000);
        self::assertSame(hash('sha256', $input), $supervisor->run($input, 5000, 64));
    }

    public function test_cpu_bound_child_is_terminated_and_partial_result_is_refused(): void
    {
        $start = hrtime(true);
        $this->reject('busy', 250, 64, 'Projection worker deadline exceeded.');
        self::assertLessThan(5_000_000_000, hrtime(true) - $start);
        self::assertSame('{"synthetic":true}', $this->supervisor()->run('normal', 5000, 64));
    }

    public function test_rejects_output_overflow_diagnostics_failure_and_empty_result(): void
    {
        $this->reject('oversized', 5000, 32, 'Projection worker output exceeded limit.');
        $this->reject('stderr', 5000, 64, 'Projection worker output failed.');
        $this->reject('failed', 5000, 64, 'Projection worker failed.');
        $this->reject('empty', 5000, 64, 'Projection worker failed.');
    }

    public function test_invalid_bounds_fail_before_launch(): void
    {
        foreach ([['normal', 0, 64], ['normal', 60001, 64], ['normal', 5000, 0],
            ['normal', 5000, 4194305], [str_repeat('x', 65537), 5000, 64]] as [$input, $timeout, $limit]) {
            $this->reject($input, $timeout, $limit, 'Invalid projection worker context.');
        }
    }

    private function reject(string $input, int $timeout, int $limit, string $message): void
    {
        try {
            $this->supervisor()->run($input, $timeout, $limit);
            self::fail('Invalid worker result accepted.');
        } catch (RuntimeException $error) {
            self::assertSame($message, $error->getMessage());
        }
    }
}
