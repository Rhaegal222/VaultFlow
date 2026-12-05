<?php
declare(strict_types=1);

namespace App\Services\Observability;

use InvalidArgumentException;
use Throwable;

/** Inert single-attempt consumer; no default sink, retries or fallback logging. */
final class OperationalDelivery
{
    private int $lost = 0;
    private bool $lossInexact = false;
    private bool $busy = false;
    private readonly int $limit;

    public function __construct(private readonly OperationalSink $sink, mixed $limit = 2147483647)
    {
        if (!is_int($limit) || $limit < 1 || $limit > 2147483647) {
            throw new InvalidArgumentException('invalid_delivery_limit');
        }
        $this->limit = $limit;
    }

    private function __clone() {}

    public function deliver(OperationalEvent $event): bool
    {
        if ($this->busy) {
            return $this->loss();
        }
        $this->busy = true;
        try {
            return $this->sink->accept($event) === true ? true : $this->loss();
        } catch (Throwable) {
            return $this->loss();
        } finally {
            $this->busy = false;
        }
    }

    private function loss(): bool
    {
        if ($this->lost === $this->limit) {
            $this->lossInexact = true;
        } else {
            ++$this->lost;
        }
        return false;
    }

    public function status(): array
    {
        return ['unconfirmed' => $this->lost, 'count_inexact' => $this->lossInexact];
    }
}
