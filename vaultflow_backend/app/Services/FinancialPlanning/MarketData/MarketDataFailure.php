<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Sanitized diagnostic only; no raw provider response, URL, credentials or exception message. */
final readonly class MarketDataFailure
{
    public function __construct(public string $reason, public ?int $retryAfterSeconds = null)
    {
        if (! in_array($reason, ['unregistered', 'inactive', 'revoked', 'unsupported', 'missing', 'rate_limited', 'timeout',
            'temporarily_unavailable', 'authentication', 'invalid_response', 'outside_cutoff',
            'unknown_effective_time'], true)
            || ($retryAfterSeconds !== null && (! in_array($reason, ['rate_limited', 'temporarily_unavailable'], true)
                || $retryAfterSeconds < 0 || $retryAfterSeconds > 86400))) {
            throw new InvalidArgumentException('Invalid market data failure.');
        }
    }

    public function transient(): bool
    {
        return in_array($this->reason, ['rate_limited', 'timeout', 'temporarily_unavailable'], true);
    }
}
