<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Data\Fiscal\FiscalQuote;
use DateTimeImmutable;
use InvalidArgumentException;

/** An explicitly dated scenario assumption, never a verified statutory rule. */
final readonly class FiscalRule
{
    /** @param list<array{upper: int|null, rateBps: int}> $brackets */
    public function __construct(
        public string $id,
        public string $version,
        public string $sourceReference,
        public string $jurisdiction,
        public int $taxYear,
        public string $operation,
        public string $instrument,
        public string $incomeCategory,
        public string $regime,
        public string $currency,
        public int $scale,
        public DateTimeImmutable $effectiveFrom,
        public DateTimeImmutable $effectiveUntil,
        public DateTimeImmutable $knownAt,
        public array $brackets,
    ) {
        if ($id === '' || $version === '' || $sourceReference === ''
            || $effectiveFrom >= $effectiveUntil || $brackets === [] || ! array_is_list($brackets)
            || count($brackets) > 64) {
            throw new InvalidArgumentException('Invalid fiscal rule.');
        }
        $lower = 0;
        foreach ($brackets as $i => $bracket) {
            if (! is_array($bracket) || ! array_key_exists('upper', $bracket)
                || ! isset($bracket['rateBps']) || ! is_int($bracket['rateBps'])
                || $bracket['rateBps'] < 0 || $bracket['rateBps'] > 10000) {
                throw new InvalidArgumentException('Invalid fiscal bracket rate.');
            }
            $upper = $bracket['upper'];
            if ($i === count($brackets) - 1) {
                if ($upper !== null) {
                    throw new InvalidArgumentException('Open final bracket required.');
                }
            } elseif (! is_int($upper) || $upper <= $lower) {
                throw new InvalidArgumentException('Invalid fiscal bracket boundary.');
            } else {
                $lower = $upper;
            }
        }
    }

    public function matchesScope(FiscalQuote $quote): bool
    {
        return $this->jurisdiction === $quote->jurisdiction
            && $this->taxYear === $quote->taxYear
            && $this->operation === $quote->operation
            && $this->instrument === $quote->instrument
            && $this->incomeCategory === $quote->incomeCategory
            && $this->regime === $quote->regime
            && $this->currency === $quote->currency
            && $this->scale === $quote->scale;
    }

    public function applies(FiscalQuote $quote): bool
    {
        return $this->matchesScope($quote)
            && $this->effectiveFrom <= $quote->effectiveAt
            && $quote->effectiveAt < $this->effectiveUntil
            && $this->knownAt <= $quote->knownAt;
    }
}
