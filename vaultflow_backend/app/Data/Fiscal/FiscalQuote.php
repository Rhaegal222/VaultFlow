<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use App\Data\Reconciliation\MinorAmount;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class FiscalQuote
{
    public const CONTRACT_VERSION = '1.2.0';

    /** @param array<string, MinorAmount|null> $requiredCosts Explicit scenario cost inputs; null means unknown. */
    public function __construct(
        public string $jurisdiction,
        public int $taxYear,
        public string $operation,
        public string $instrument,
        public string $incomeCategory,
        public string $regime,
        public DateTimeImmutable $effectiveAt,
        public DateTimeImmutable $knownAt,
        public string $currency,
        public int $scale,
        public ?MinorAmount $taxableBasis,
        public array $requiredCosts,
    ) {
        new MinorAmount(0, $currency, $scale);
        if (! preg_match('/^[A-Z]{2}$/D', $jurisdiction)
            || $taxYear < 1900 || $taxYear > 9999
            || (int) $effectiveAt->format('Y') !== $taxYear
            || count($requiredCosts) > 64) {
            throw new InvalidArgumentException('Invalid fiscal scope.');
        }
        foreach ([$operation, $instrument, $incomeCategory, $regime] as $identifier) {
            if (! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $identifier)) {
                throw new InvalidArgumentException('Invalid fiscal identifier.');
            }
        }
        if ($taxableBasis !== null) {
            $this->validateAmount($taxableBasis);
        }
        foreach ($requiredCosts as $key => $cost) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key)
                || ($cost !== null && ! $cost instanceof MinorAmount)) {
                throw new InvalidArgumentException('Invalid cost input.');
            }
            if ($cost !== null) {
                $this->validateAmount($cost);
            }
        }
    }

    /** Offset is retained because the current candidate year uses the supplied civil date. */
    public function fingerprint(): string
    {
        $costs = $this->requiredCosts;
        ksort($costs, SORT_STRING);
        $ordered = [];
        foreach ($costs as $key => $cost) {
            $ordered[] = [$key, FiscalFingerprint::money($cost)];
        }

        return FiscalFingerprint::digest('quote', [
            self::CONTRACT_VERSION, $this->jurisdiction, $this->taxYear, $this->operation,
            $this->instrument, $this->incomeCategory, $this->regime,
            $this->effectiveAt->format('Y-m-d\\TH:i:s.uP'), FiscalFingerprint::instant($this->knownAt),
            $this->currency, $this->scale, FiscalFingerprint::money($this->taxableBasis), $ordered,
        ]);
    }

    private function validateAmount(MinorAmount $amount): void
    {
        if ($amount->minor < 0 || $amount->currency !== $this->currency || $amount->scale !== $this->scale) {
            throw new InvalidArgumentException('Invalid fiscal amount denomination or sign.');
        }
    }
}
