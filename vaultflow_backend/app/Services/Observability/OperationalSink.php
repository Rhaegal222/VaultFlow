<?php
declare(strict_types=1);

namespace App\Services\Observability;

/** Trusted local adapter contract; true means accepted, not durable audit. */
interface OperationalSink
{
    public function accept(OperationalEvent $event): bool;
}
