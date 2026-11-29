<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Internal bounded response, never log or expose the raw body to callers. */
final readonly class ProviderHttpResponse
{
    public function __construct(public int $status, public string $body, public ?int $retryAfterSeconds = null) {}
}
