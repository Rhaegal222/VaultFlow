<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use InvalidArgumentException;

/** Declared input completeness only; neither verified costs nor a qualification decision. */
final readonly class FiscalCostAssessment
{
    /** @param list<string>|null $requiredKeys
     * @param list<string> $missingKeys
     * @param list<string> $unknownKeys
     */
    private function __construct(
        public ?array $requiredKeys,
        public array $missingKeys,
        public array $unknownKeys,
        public string $status,
    ) {}

    /** @param list<string>|null $requiredKeys Selected rule scope, not caller-declared categories. */
    public static function assess(FiscalQuote $quote, ?array $requiredKeys): self
    {
        $missing = [];
        $unknown = [];
        if ($requiredKeys !== null) {
            if (! array_is_list($requiredKeys) || count($requiredKeys) > 64) {
                throw new InvalidArgumentException('Invalid mandatory cost scope.');
            }
            $seen = [];
            foreach ($requiredKeys as $key) {
                if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) || isset($seen[$key])) {
                    throw new InvalidArgumentException('Invalid mandatory cost category.');
                }
                $seen[$key] = true;
                if (! array_key_exists($key, $quote->requiredCosts)) {
                    $missing[] = $key;
                }
            }
            sort($requiredKeys, SORT_STRING);
        }
        foreach ($quote->requiredCosts as $key => $cost) {
            if ($cost === null) {
                $unknown[] = $key;
            }
        }
        sort($missing, SORT_STRING);
        sort($unknown, SORT_STRING);

        return new self(
            $requiredKeys,
            $missing,
            $unknown,
            $missing !== [] || $unknown !== [] ? 'INCOMPLETE' : ($requiredKeys === null ? 'SCOPE_UNKNOWN' : 'DECLARED_COMPLETE'),
        );
    }
}
