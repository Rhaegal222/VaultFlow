<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalEvent as E;
use App\Services\Observability\OperationalEventKind as K;
use App\Services\Observability\OperationalEventSerializer as S;
use App\Services\Observability\OperationalOutcome as O;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OperationalEventTest extends TestCase
{
    public function test_all_event_kinds_have_closed_serialization(): void
    {
        $cases = [
            [K::HttpCompleted, C::Http, O::Ok, 0, null],
            [K::JobCompleted, C::Worker, O::Cancelled, 2147483647, null],
            [K::DependencyCheck, C::Database, O::Unknown, 1, null],
            [K::QueuePressure, C::Queue, O::Ok, null, 0],
            [K::ResourceLimit, C::Storage, O::Rejected, null, 2147483647],
            [K::TelemetryLoss, C::Telemetry, O::Failed, null, 1],
        ];
        foreach ($cases as [$kind, $component, $outcome, $duration, $count]) {
            $event = E::create($kind, $component, $outcome, $duration, $count);
            self::assertSame([
                'version' => 1,
                'event' => $kind->value,
                'component' => $component->value,
                'outcome' => $outcome->value,
                'duration_ms' => $duration,
                'count' => $count,
            ], json_decode(S::encode($event), true, 512, JSON_THROW_ON_ERROR));
            self::assertSame([
                'event' => $kind->value,
                'component' => $component->value,
                'outcome' => $outcome->value,
            ], S::metricLabels($event));
        }
    }

    public function test_invalid_values_and_combinations_are_rejected_without_echo(): void
    {
        $cases = [
            [K::HttpCompleted, C::Http, O::Ok, -1, null],
            [K::HttpCompleted, C::Http, O::Ok, 2147483648, null],
            [K::HttpCompleted, C::Http, O::Ok, '1', null],
            [K::HttpCompleted, C::Http, O::Ok, true, null],
            [K::HttpCompleted, C::Http, O::Ok, 1.0, null],
            [K::HttpCompleted, C::Http, O::Ok, ['synthetic_marker'], null],
            [K::HttpCompleted, C::Http, O::Ok, null, null],
            [K::HttpCompleted, C::Worker, O::Ok, 1, null],
            [K::JobCompleted, C::Worker, O::Ok, 1, 1],
            [K::DependencyCheck, C::Http, O::Unknown, 1, null],
            [K::QueuePressure, C::Queue, O::Ok, 1, 1],
            [K::QueuePressure, C::Queue, O::Ok, null, 'synthetic_marker'],
            [K::ResourceLimit, C::Storage, O::Ok, null, 1],
            [K::TelemetryLoss, C::Telemetry, O::Failed, null, 0],
            [K::TelemetryLoss, C::Telemetry, O::Ok, null, 1],
        ];
        foreach ($cases as $case) {
            try {
                E::create(...$case);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_operational_event', $exception->getMessage());
            }
        }
    }

    public function test_numeric_measurements_never_become_metric_labels(): void
    {
        $expected = S::metricLabels(E::create(K::HttpCompleted, C::Http, O::Ok, 0));
        for ($i = 1; $i <= 2000; $i++) {
            self::assertSame($expected, S::metricLabels(E::create(K::HttpCompleted, C::Http, O::Ok, $i)));
        }
    }
}
