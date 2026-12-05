<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use InvalidArgumentException;

/** Bounded pure projection of one supplied lifecycle history, not a persistent registry or authorization. */
final class DeclaredOpportunityHistory
{
    private const MAX_EVENTS = 256;

    /**
     * @param list<DeclaredOpportunityEvent> $events First appearances must be in sequence order.
     * Exact repeated events are deduplicated; conflicting identities or revision reuse are refused.
     */
    public function inspect(int $ownerId, string $domain, string $opportunityId, array $events,
        DateTimeImmutable $asOf, DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff): array
    {
        $selected = $this->select($ownerId, $domain, $opportunityId, $events, $asOf, $knowledgeCutoff, $recordedCutoff);

        return $this->projection($selected, $asOf);
    }

    /** The caller must pin the selected event fingerprint; no fallback or reevaluation of obsolete terms. */
    public function evaluate(int $ownerId, string $domain, string $opportunityId, array $events,
        DateTimeImmutable $asOf, DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff,
        string $expectedEventDigest, OutcomeDimension $dimension, string $pluginVersion,
        DeclaredOpportunityDispatcher $dispatcher): array
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $expectedEventDigest)
            || ! DeclaredOpportunityEvent::identifier($pluginVersion)) {
            throw new InvalidArgumentException('Invalid pinned opportunity evaluation scope.');
        }
        $selected = $this->select($ownerId, $domain, $opportunityId, $events, $asOf, $knowledgeCutoff, $recordedCutoff);
        $projection = $this->projection($selected, $asOf);
        $matches = $selected !== null && hash_equals($selected->fingerprint(), $expectedEventDigest);
        $result = null;
        if ($matches && $projection['lifecycle_status'] === 'available' && $selected->definition !== null) {
            $result = $dispatcher->evaluate($selected->definition, $dimension, $pluginVersion, $asOf);
        }
        return $projection + [
            'evaluation_status' => ! $matches ? 'revision_mismatch' : ($result === null ? 'not_available' : 'held_evaluation'),
            'evaluation' => $result,
        ];
    }

    private function select(int $ownerId, string $domain, string $opportunityId, array $events,
        DateTimeImmutable $asOf, DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff): ?DeclaredOpportunityEvent
    {
        if ($ownerId < 1 || ! DeclaredOpportunityEvent::identifier($domain)
            || ! DeclaredOpportunityEvent::identifier($opportunityId)
            || ! array_is_list($events) || count($events) > self::MAX_EVENTS) {
            throw new InvalidArgumentException('Invalid declared opportunity history scope.');
        }
        $prior = $selected = null;
        $eventDigests = $revisions = [];
        foreach ($events as $event) {
            if (! $event instanceof DeclaredOpportunityEvent || $event->ownerId !== $ownerId
                || $event->domain !== $domain || $event->opportunityId !== $opportunityId) {
                throw new InvalidArgumentException('Inconsistent declared opportunity history.');
            }
            $digest = $event->fingerprint();
            $key = 'event:'.$event->eventId;
            if (isset($eventDigests[$key])) {
                if (! hash_equals($eventDigests[$key], $digest)) {
                    throw new InvalidArgumentException('Conflicting declared opportunity event replay.');
                }
                continue;
            }
            if ($event->sequence !== ($prior === null ? 1 : $prior->sequence + 1)
                || ($prior === null && $event->state === 'withdrawn')
                || ($prior !== null && ($event->effectiveAt < $prior->effectiveAt
                    || $event->knownAt < $prior->knownAt || $event->recordedAt < $prior->recordedAt))) {
                throw new InvalidArgumentException('Inconsistent declared opportunity chronology.');
            }
            if ($event->definition !== null) {
                $revisionKey = 'revision:'.$event->definition->revision;
                if (isset($revisions[$revisionKey])) {
                    throw new InvalidArgumentException('Declared opportunity revision reused.');
                }
                $revisions[$revisionKey] = true;
            }
            $eventDigests[$key] = $digest;
            $prior = $event;
            if ($event->effectiveAt <= $asOf && $event->knownAt <= $knowledgeCutoff
                && $event->recordedAt <= $recordedCutoff) {
                $selected = $event;
            }
        }

        return $selected;
    }

    private function projection(?DeclaredOpportunityEvent $event, DateTimeImmutable $asOf): array
    {
        $status = match (true) {
            $event === null => 'missing',
            $event->state === 'withdrawn' => 'withdrawn',
            $event->definition === null || ! $event->definition->availableAt($asOf) => 'expired',
            default => 'available',
        };

        return [
            'schema' => 'declared_opportunity_history.v1',
            'status' => 'held',
            'lifecycle_status' => $status,
            'event_sequence' => $event?->sequence,
            'event_digest' => $event?->fingerprint(),
            'revision' => $event?->definition?->revision,
            'history_completeness_proven' => false,
            'provenance_verified' => false,
            'qualified' => false,
            'action_authority' => false,
        ];
    }
}
