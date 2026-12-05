<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use InvalidArgumentException;

/** Internal v1 candidate; identity and digests are declared, not authenticated. No action authority. */
final readonly class OpportunityDefinition
{
    public const SCHEMA_VERSION = 1;

    /** @param list<string> $evidenceDigests Declared immutable evidence references, not verification. */
    public function __construct(
        public string $domain,
        public string $id,
        public string $revision,
        public string $termsDigest,
        public string $baselineDigest,
        public string $comparisonScopeDigest,
        public DateTimeImmutable $observedAt,
        public DateTimeImmutable $availableUntil,
        public DateTimeImmutable $horizonStart,
        public DateTimeImmutable $horizonEnd,
        public array $evidenceDigests = [],
    ) {
        foreach ([$domain, $id, $revision] as $identifier) {
            if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $identifier)) {
                throw new InvalidArgumentException('Invalid opportunity identity.');
            }
        }
        foreach ([$termsDigest, $baselineDigest, $comparisonScopeDigest] as $digest) {
            self::assertDigest($digest);
        }
        if ($observedAt > $availableUntil || $horizonStart >= $horizonEnd
            || ! array_is_list($evidenceDigests) || count($evidenceDigests) > 1024) {
            throw new InvalidArgumentException('Invalid opportunity chronology or evidence list.');
        }
        $seen = [];
        foreach ($evidenceDigests as $digest) {
            if (! is_string($digest)) {
                throw new InvalidArgumentException('Invalid evidence digest.');
            }
            self::assertDigest($digest);
            if (isset($seen[$digest])) {
                throw new InvalidArgumentException('Duplicate evidence reference.');
            }
            $seen[$digest] = true;
        }
    }

    private static function assertDigest(string $digest): void
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $digest)) {
            throw new InvalidArgumentException('Invalid declared digest.');
        }
    }

    public function availableAt(DateTimeImmutable $cutoff): bool
    {
        return $this->observedAt <= $cutoff && $cutoff <= $this->availableUntil;
    }
}
