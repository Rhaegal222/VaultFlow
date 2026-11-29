<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/** Immutable catalog metadata, not a quote, eligibility decision or owned position. */
final readonly class InstrumentVersion
{
    /** @param array<string, string> $externalIdentifiers provider/scheme namespace => exact identifier */
    public function __construct(
        public string $instrumentId,
        public int $version,
        public string $assetClass,
        public string $currency,
        public string $market,
        public ?string $ticker,
        public array $externalIdentifiers,
        public string $status,
        public DateTimeImmutable $effectiveAt,
        public DateTimeImmutable $knownAt,
        public string $source,
        public InstrumentMetadata $metadata = new InstrumentMetadata(),
    ) {
        if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,127}$/D', $instrumentId)
            || $version < 1 || $version > 2147483647
            || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $assetClass)
            || ! preg_match('/^[A-Z]{3}$/D', $currency)
            || ! preg_match('/^[A-Z0-9][A-Z0-9._:-]{0,63}$/D', $market)
            || ($ticker !== null && ! self::validIdentifier($ticker))
            || count($externalIdentifiers) > 32
            || ! in_array($status, ['active', 'delisted'], true)
            || ! self::validIdentifier($source)) {
            throw new InvalidArgumentException('Invalid instrument metadata.');
        }

        foreach ($externalIdentifiers as $scheme => $identifier) {
            if (! is_string($scheme) || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $scheme)
                || ! is_string($identifier) || ! self::validIdentifier($identifier)) {
                throw new InvalidArgumentException('Invalid scoped instrument identifier.');
            }
        }
        if (isset($externalIdentifiers['isin']) && ! InstrumentMetadata::validIsin($externalIdentifiers['isin'])) {
            throw new InvalidArgumentException('Invalid ISIN checksum or syntax.');
        }
        if ($metadata->publishedAt !== null && $metadata->publishedAt > $knownAt) {
            throw new InvalidArgumentException('Metadata publication cannot be later than asserted knowledge.');
        }
        // Effective metadata may be announced before becoming effective.
        // Do not infer a provider verification date from knowledge time.
    }

    private static function validIdentifier(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._:\/-]{0,127}$/D', $value) === 1;
    }
}
