<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Data\Fiscal\FiscalCalendar;
use App\Data\Fiscal\FiscalQuote;
use App\Data\Fiscal\FiscalFingerprint;
use DateTimeImmutable;
use InvalidArgumentException;

/** An explicitly dated scenario assumption, never a verified statutory rule. */
final readonly class FiscalRule
{
    /**
     * @param list<array{upper: int|null, rateBps: int}> $brackets
     * @param list<string>|null $requiredCostKeys Null means the cost scope is not established; [] explicitly declares no mandatory categories.
     */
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
        public ?array $requiredCostKeys = null,
        public ?string $sourceDigest = null,
        public ?FiscalCalendar $calendar = null,
        public ?string $civilFrom = null,
        public ?string $civilUntil = null,
        public ?DateTimeImmutable $reviewUntil = null,
    ) {
        if (($calendar === null && ($civilFrom !== null || $civilUntil !== null))
            || ($calendar !== null && ($civilFrom === null || $civilUntil === null))
            || ($reviewUntil !== null && $reviewUntil <= $knownAt)) {
            throw new InvalidArgumentException('Invalid fiscal temporal scope.');
        }
        if ($civilFrom !== null && $civilUntil !== null) {
            FiscalCalendar::validateDate($civilFrom);
            FiscalCalendar::validateDate($civilUntil);
            if ($civilFrom >= $civilUntil) {
                throw new InvalidArgumentException('Invalid fiscal civil interval.');
            }
        }
        if ($id === '' || $version === '' || $sourceReference === ''
            || $effectiveFrom >= $effectiveUntil || $brackets === [] || ! array_is_list($brackets)
            || count($brackets) > 64
            || ($sourceDigest !== null && ! preg_match('/^[a-f0-9]{64}$/D', $sourceDigest))) {
            throw new InvalidArgumentException('Invalid fiscal rule.');
        }
        if ($requiredCostKeys !== null) {
            if (! array_is_list($requiredCostKeys) || count($requiredCostKeys) > 64) {
                throw new InvalidArgumentException('Invalid mandatory cost scope.');
            }
            $seen = [];
            foreach ($requiredCostKeys as $key) {
                if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) || isset($seen[$key])) {
                    throw new InvalidArgumentException('Invalid mandatory cost category.');
                }
                $seen[$key] = true;
            }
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

    /** Binds the declared source reference/digest and the exact assumption, not legal authority. */
    public function fingerprint(): string
    {
        $keys = $this->requiredCostKeys;
        if ($keys !== null) {
            sort($keys, SORT_STRING);
        }
        $brackets = array_map(static fn (array $bracket): array => [
            $bracket['upper'] === null ? null : (string) $bracket['upper'], $bracket['rateBps'],
        ], $this->brackets);

        return FiscalFingerprint::digest('rule', [
            $this->id, $this->version, $this->sourceReference, $this->sourceDigest,
            $this->jurisdiction, $this->taxYear, $this->operation, $this->instrument,
            $this->incomeCategory, $this->regime, $this->currency, $this->scale,
            FiscalFingerprint::instant($this->effectiveFrom), FiscalFingerprint::instant($this->effectiveUntil),
            FiscalFingerprint::instant($this->knownAt), $brackets, $keys,
            $this->calendar?->fingerprint(), $this->civilFrom, $this->civilUntil,
            $this->reviewUntil === null ? null : FiscalFingerprint::instant($this->reviewUntil),
        ]);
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
            && $this->scale === $quote->scale
            && $this->calendar?->fingerprint() === $quote->calendar?->fingerprint();
    }

    public function applies(FiscalQuote $quote): bool
    {
        return $this->matchesScope($quote)
            && $this->effectiveFrom <= $quote->effectiveAt
            && $quote->effectiveAt < $this->effectiveUntil
            && $this->knownAt <= $quote->knownAt
            && ($this->calendar === null || ($quote->civilDate !== null
                && $this->civilFrom <= $quote->civilDate && $quote->civilDate < $this->civilUntil));
    }
}
