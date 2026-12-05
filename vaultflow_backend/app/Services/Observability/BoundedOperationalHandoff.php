<?php
declare(strict_types=1);

namespace App\Services\Observability;

use InvalidArgumentException;
use SplQueue;

/** Inert, single-process FIFO. Caller supplies ticks from one monotonic clock domain. */
final class BoundedOperationalHandoff
{
    private const MAX = 2147483647;
    private readonly SplQueue $queue;
    private readonly int $capacity;
    private readonly int $maxAgeMs;
    private readonly int $counterLimit;
    private ?int $lastTick = null;
    private int $dropped = 0;
    private bool $dropCountInexact = false;

    public function __construct(mixed $capacity, mixed $maxAgeMs, mixed $counterLimit = self::MAX)
    {
        if (!is_int($capacity) || $capacity < 1 || $capacity > 1024
            || !is_int($maxAgeMs) || $maxAgeMs < 1 || $maxAgeMs > self::MAX
            || !is_int($counterLimit) || $counterLimit < 1 || $counterLimit > self::MAX) {
            throw new InvalidArgumentException('invalid_handoff_bounds');
        }
        $this->capacity = $capacity;
        $this->maxAgeMs = $maxAgeMs;
        $this->counterLimit = $counterLimit;
        $this->queue = new SplQueue();
    }

    private function __clone() {}

    public function __serialize(): array
    {
        throw new InvalidArgumentException('handoff_not_serializable');
    }

    public function __unserialize(array $data): void
    {
        throw new InvalidArgumentException('handoff_not_serializable');
    }

    private function acceptTick(mixed $tick): bool
    {
        if (!is_int($tick) || $tick < 0 || ($this->lastTick !== null && $tick < $this->lastTick)) {
            return false;
        }
        $this->lastTick = $tick;
        return true;
    }

    private function drop(): void
    {
        if ($this->dropped === $this->counterLimit) {
            $this->dropCountInexact = true;
        } else {
            ++$this->dropped;
        }
    }

    private function expire(int $tick): void
    {
        while (!$this->queue->isEmpty() && $tick - $this->queue->bottom()['tick'] > $this->maxAgeMs) {
            $this->queue->dequeue();
            $this->drop();
        }
    }

    public function offer(OperationalEvent $event, mixed $tick): bool
    {
        if (!$this->acceptTick($tick)) {
            $this->drop();
            return false;
        }
        $this->expire($tick);
        if ($this->queue->count() >= $this->capacity) {
            $this->drop();
            return false;
        }
        $this->queue->enqueue(['event' => $event, 'tick' => $tick]);
        return true;
    }

    /** At-most-once removal, not a delivery acknowledgement. No callback or retry. */
    public function take(mixed $tick): array
    {
        if (!$this->acceptTick($tick)) {
            return ['state' => 'unknown', 'event' => null];
        }
        $this->expire($tick);
        if ($this->queue->isEmpty()) {
            return ['state' => 'empty', 'event' => null];
        }
        return ['state' => 'available', 'event' => $this->queue->dequeue()['event']];
    }

    /** Queue counters only; no payload, tick or health inference. */
    public function status(): array
    {
        return [
            'queued' => $this->queue->count(),
            'dropped' => $this->dropped,
            'drop_count_inexact' => $this->dropCountInexact,
        ];
    }
}
