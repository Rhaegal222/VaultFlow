<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Data\Fiscal\FiscalQuote;
use App\Data\Fiscal\FiscalRuleInvalidation;
use DateTimeImmutable;
use InvalidArgumentException;

/** In-memory immutable candidate registry; no production ingestion or legal verification. */
final readonly class FiscalRuleRegistry
{
    /** @param list<FiscalRule> $rules
     * @param list<FiscalRuleInvalidation> $invalidations
     */
    public function __construct(private array $rules = [], private array $invalidations = [])
    {
        if (! array_is_list($rules) || count($rules) > 1024) {
            throw new InvalidArgumentException('Invalid fiscal registry size.');
        }
        if (! array_is_list($invalidations) || count($invalidations) > 1024) {
            throw new InvalidArgumentException('Invalid fiscal invalidation set.');
        }
        $seen = [];
        $byDigest = [];
        foreach ($rules as $rule) {
            if (! $rule instanceof FiscalRule) {
                throw new InvalidArgumentException('Invalid fiscal registry entry.');
            }
            $key = serialize([$rule->id, $rule->version]);
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate fiscal rule version.');
            }
            $seen[$key] = true;
            $byDigest[$rule->fingerprint()] = $rule;
        }
        $invalidated = [];
        foreach ($invalidations as $event) {
            if (! $event instanceof FiscalRuleInvalidation
                || ! isset($byDigest[$event->ruleFingerprint])
                || $event->knownAt < $byDigest[$event->ruleFingerprint]->knownAt
                || isset($invalidated[$event->ruleFingerprint])) {
                throw new InvalidArgumentException('Invalid or duplicate fiscal invalidation.');
            }
            $invalidated[$event->ruleFingerprint] = true;
        }
    }

    public function invalidationAt(FiscalRule $rule, DateTimeImmutable $cutoff): ?FiscalRuleInvalidation
    {
        foreach ($this->invalidations as $event) {
            if ($event->ruleFingerprint === $rule->fingerprint() && $event->knownAt <= $cutoff) {
                return $event;
            }
        }

        return null;
    }

    /** @return list<FiscalRule> */
    public function applicable(FiscalQuote $quote): array
    {
        return array_values(array_filter($this->rules, static fn (FiscalRule $rule): bool => $rule->applies($quote)));
    }

    public function supportsJurisdiction(string $jurisdiction): bool
    {
        foreach ($this->rules as $rule) {
            if ($rule->jurisdiction === $jurisdiction) {
                return true;
            }
        }

        return false;
    }
}
