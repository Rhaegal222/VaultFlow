<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Data\Fiscal\FiscalQuote;
use InvalidArgumentException;

/** In-memory immutable candidate registry; no production ingestion or legal verification. */
final readonly class FiscalRuleRegistry
{
    /** @param list<FiscalRule> $rules */
    public function __construct(private array $rules = [])
    {
        if (! array_is_list($rules) || count($rules) > 1024) {
            throw new InvalidArgumentException('Invalid fiscal registry size.');
        }
        $seen = [];
        foreach ($rules as $rule) {
            if (! $rule instanceof FiscalRule) {
                throw new InvalidArgumentException('Invalid fiscal registry entry.');
            }
            $key = serialize([$rule->id, $rule->version]);
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate fiscal rule version.');
            }
            $seen[$key] = true;
        }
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
