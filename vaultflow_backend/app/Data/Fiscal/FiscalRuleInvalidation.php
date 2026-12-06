<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use DateTimeImmutable;
use InvalidArgumentException;

/** Append-only candidate knowledge event; no assertion of regulatory authority. */
final readonly class FiscalRuleInvalidation
{
    public function __construct(public string $ruleFingerprint, public DateTimeImmutable $knownAt, public string $reason)
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $ruleFingerprint)
            || ! preg_match('/^[a-z][a-z0-9_]{0,127}$/D', $reason)) {
            throw new InvalidArgumentException('Invalid fiscal invalidation.');
        }
    }

    public function fingerprint(): string
    {
        return FiscalFingerprint::digest('invalidation', [
            $this->ruleFingerprint, FiscalFingerprint::instant($this->knownAt), $this->reason,
        ]);
    }
}
