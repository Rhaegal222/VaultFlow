<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Declared lifecycle event; supplied owner, evidence and times are not authenticated. */
final readonly class DeclaredOpportunityEvent
{
    public function __construct(
        public int $ownerId,
        public string $domain,
        public string $opportunityId,
        public string $eventId,
        public int $sequence,
        public string $state,
        public DateTimeImmutable $effectiveAt,
        public DateTimeImmutable $knownAt,
        public DateTimeImmutable $recordedAt,
        public string $evidenceDigest,
        public ?OpportunityDefinition $definition,
    ) {
        if ($ownerId < 1 || ! self::identifier($domain) || ! self::identifier($opportunityId)
            || ! self::identifier($eventId) || $sequence < 1 || $sequence > 2147483647
            || $knownAt > $recordedAt || ! preg_match('/^[a-f0-9]{64}$/D', $evidenceDigest)
            || ! in_array($state, ['declared', 'withdrawn'], true)
            || (($state === 'declared') !== ($definition !== null))
            || ($definition !== null && ($definition->domain !== $domain || $definition->id !== $opportunityId
                || $definition->observedAt > $effectiveAt || $definition->observedAt > $knownAt))) {
            throw new InvalidArgumentException('Invalid declared opportunity event.');
        }
    }

    public function fingerprint(): string
    {
        $definition = $this->definition;
        return hash('sha256', json_encode([
            'declared_opportunity_event.v1', (string) $this->ownerId, $this->domain, $this->opportunityId,
            $this->eventId, $this->sequence, $this->state, self::instant($this->effectiveAt),
            self::instant($this->knownAt), self::instant($this->recordedAt), $this->evidenceDigest,
            $definition === null ? null : [
                $definition->domain, $definition->id, $definition->revision, $definition->termsDigest,
                $definition->baselineDigest, $definition->comparisonScopeDigest,
                self::instant($definition->observedAt), self::instant($definition->availableUntil),
                self::instant($definition->horizonStart), self::instant($definition->horizonEnd),
                $definition->evidenceDigests,
            ],
        ], JSON_THROW_ON_ERROR));
    }

    public static function identifier(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $value) === 1;
    }

    private static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
