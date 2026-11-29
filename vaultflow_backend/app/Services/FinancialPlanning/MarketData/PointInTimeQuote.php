<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/** Provider observation candidate, never by itself verified evidence or an executable price. */
final readonly class PointInTimeQuote
{
    public function __construct(
        public string $instrumentId,
        public int $instrumentVersion,
        public string $provider,
        public string $providerVersion,
        public string $currency,
        public ?string $price,
        public ?DateTimeImmutable $effectiveAt,
        public ?DateTimeImmutable $providerAt,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $acquiredAt,
        public DateTimeImmutable $knownAt,
        public string $quoteType,
    ) {
        if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,127}$/D', $instrumentId)
            || $instrumentVersion < 1
            || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $provider)
            || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,63}$/D', $providerVersion)
            || ! preg_match('/^[A-Z]{3}$/D', $currency)
            || ! in_array($quoteType, ['spot', 'bid', 'ask', 'clean', 'dirty'], true)
            || ($price !== null && (! preg_match('/^(0|[1-9][0-9]{0,29})(?:[.][0-9]{1,18})?$/D', $price)
                || trim($price, '0.') === ''))
            || $acquiredAt > $knownAt
            || ($effectiveAt !== null && $effectiveAt > $acquiredAt)
            || ($providerAt !== null && $providerAt > $acquiredAt)
            || ($publishedAt !== null && $publishedAt > $acquiredAt)
            || ($effectiveAt !== null && $publishedAt !== null && $effectiveAt > $publishedAt)) {
            throw new InvalidArgumentException('Invalid market quote candidate.');
        }
    }

    /**
     * Freshness assessment only, not verification or qualification.
     * Threshold must come from the consuming policy; no universal default.
     */
    public function availabilityAt(DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, int $maxAgeSeconds): string
    {
        if ($maxAgeSeconds < 0 || $maxAgeSeconds > 315360000) {
            throw new InvalidArgumentException('A bounded freshness threshold is required.');
        }

        if ($this->knownAt > $knowledgeCutoff
            || ($this->effectiveAt !== null && $this->effectiveAt > $effectiveCutoff)
            || ($this->publishedAt !== null && $this->publishedAt > $knowledgeCutoff)) {
            return 'not_known_at_cutoff';
        }
        if ($this->price === null) {
            return 'missing';
        }
        if ($this->effectiveAt === null) {
            return 'unknown_effective_time';
        }
        // Compare timestamps without truncating fractional seconds at the boundary.
        return $this->effectiveAt->setTimezone(new \DateTimeZone('UTC'))
            ->modify('+'.$maxAgeSeconds.' seconds') < $effectiveCutoff ? 'stale' : 'fresh';
    }
}
