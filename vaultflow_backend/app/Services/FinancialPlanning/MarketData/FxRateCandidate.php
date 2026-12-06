<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/** Declared provider rate in quote currency units per base unit, never verified by construction. */
final readonly class FxRateCandidate
{
    public function __construct(
        public string $provider,
        public string $providerVersion,
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $rate,
        public ?DateTimeImmutable $effectiveAt,
        public ?DateTimeImmutable $providerAt,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $acquiredAt,
        public DateTimeImmutable $knownAt,
        public ?string $referenceOn = null,
        public ?string $responseDigest = null,
    ) {
        if ($referenceOn !== null) {
            FxReferenceDate::validate($referenceOn);
            if ($effectiveAt !== null || $referenceOn > $acquiredAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d')) {
                throw new InvalidArgumentException('Invalid civil FX reference chronology.');
            }
        }
        if (($responseDigest !== null && ! preg_match('/^[a-f0-9]{64}$/D', $responseDigest))
            || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $provider)
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $providerVersion)
            || ! preg_match('/^[A-Z]{3}$/D', $baseCurrency)
            || ! preg_match('/^[A-Z]{3}$/D', $quoteCurrency) || $baseCurrency === $quoteCurrency
            || ! preg_match('/^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $rate)
            || trim($rate, '0.') === ''
            || $acquiredAt > $knownAt
            || ($effectiveAt !== null && $effectiveAt > $acquiredAt)
            || ($providerAt !== null && $providerAt > $acquiredAt)
            || ($publishedAt !== null && $publishedAt > $acquiredAt)
            || ($effectiveAt !== null && $publishedAt !== null && $effectiveAt > $publishedAt)) {
            throw new InvalidArgumentException('Invalid directional FX candidate.');
        }
    }
}
