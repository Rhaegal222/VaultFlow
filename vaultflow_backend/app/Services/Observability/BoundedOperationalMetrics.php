<?php
declare(strict_types=1);

namespace App\Services\Observability;

use InvalidArgumentException;

/** Process-local candidate only. No queue, clock, sink, persistence or export. */
final class BoundedOperationalMetrics
{
    private const MAX = 2147483647;
    // Non-cumulative illustrative buckets, not an operational SLA.
    private const BUCKETS = [10, 100, 1000, 10000];

    private array $series = [];
    private int $dropped = 0;
    private bool $dropCounterSaturated = false;

    private readonly int $capacity;
    private readonly int $counterLimit;

    public function __construct(mixed $capacity = 180, mixed $counterLimit = self::MAX)
    {
        if (!is_int($capacity) || $capacity < 1 || $capacity > 180
            || !is_int($counterLimit) || $counterLimit < 1 || $counterLimit > self::MAX) {
            throw new InvalidArgumentException('invalid_metrics_bounds');
        }
        $this->capacity = $capacity;
        $this->counterLimit = $counterLimit;
    }

    /** False means the entire observation was dropped; existing series are unchanged. */
    public function record(OperationalEvent $event): bool
    {
        $labels = OperationalEventSerializer::metricLabels($event);
        $key = implode(':', $labels);
        if (!isset($this->series[$key])) {
            if (count($this->series) >= $this->capacity) {
                return $this->drop();
            }
            $this->series[$key] = [
                'labels' => $labels,
                'observations' => 0,
                'duration_buckets' => [0, 0, 0, 0, 0],
                'last_count' => null,
            ];
        }
        if ($this->series[$key]['observations'] >= $this->counterLimit) {
            return $this->drop();
        }
        ++$this->series[$key]['observations'];
        if ($event->durationMs !== null) {
            $bucket = count(self::BUCKETS);
            foreach (self::BUCKETS as $index => $upper) {
                if ($event->durationMs <= $upper) {
                    $bucket = $index;
                    break;
                }
            }
            ++$this->series[$key]['duration_buckets'][$bucket];
        }
        // Count is an observed value, not necessarily an additive delta.
        // Never reinterpret queue depth or resource measurements as totals.
        $this->series[$key]['last_count'] = $event->count;
        return true;
    }

    private function drop(): bool
    {
        if ($this->dropped === $this->counterLimit) {
            $this->dropCounterSaturated = true;
        } else {
            ++$this->dropped;
        }
        return false;
    }

    /** Empty series means no observations, not a healthy zero reading. */
    public function snapshot(): array
    {
        $series = $this->series;
        ksort($series, SORT_STRING);
        return [
            'duration_upper_bounds_ms' => self::BUCKETS,
            'series' => array_values($series),
            'dropped_observations' => $this->dropped,
            'drop_count_inexact' => $this->dropCounterSaturated,
        ];
    }
}
