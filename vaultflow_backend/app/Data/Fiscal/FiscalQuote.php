<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use App\Data\Reconciliation\MinorAmount;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class FiscalQuote
{
    public const CONTRACT_VERSION = '1.3.0';

    public ?string $civilDate;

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
        public ?FiscalCalendar $calendar = null,
    ) {
        $this->civilDate = $calendar?->civilDate($effectiveAt);
        new MinorAmount(0, $currency, $scale);
        if (! preg_match('/^[A-Z]{2}$/D', $jurisdiction)
            || $taxYear < 1900 || $taxYear > 9999
            || (int) substr($this->civilDate ?? $effectiveAt->format('Y-m-d'), 0, 4) !== $taxYear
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

    /** Legacy offset is retained only when no explicit scenario calendar exists. */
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
            $this->calendar === null ? $this->effectiveAt->format('Y-m-d\\TH:i:s.uP') : FiscalFingerprint::instant($this->effectiveAt),
            FiscalFingerprint::instant($this->knownAt), $this->calendar?->fingerprint(), $this->civilDate,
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
