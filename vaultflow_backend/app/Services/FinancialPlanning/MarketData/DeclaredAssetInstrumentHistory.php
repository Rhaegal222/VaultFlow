<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pure projection of a supplied complete single-scope declared revision history.
 * No storage, source verification, authorization or current legacy alias fallback.
 */
final class DeclaredAssetInstrumentHistory
{
    private const MAX_REVISIONS = 1024;

    /** @param list<DeclaredAssetInstrumentRevision> $revisions */
    public function inspect(
        int $ownerId,
        string $assetId,
        string $custodyScopeId,
        array $revisions,
        string $effectiveOn,
        DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff,
    ): array {
        if ($ownerId < 1 || ! DeclaredAssetInstrumentRevision::validScopeId($assetId)
            || ! DeclaredAssetInstrumentRevision::validScopeId($custodyScopeId)
            || ! DeclaredAssetInstrumentRevision::validDate($effectiveOn)
            || ! array_is_list($revisions) || count($revisions) > self::MAX_REVISIONS) {
            throw new InvalidArgumentException('Invalid declared association scope.');
        }
        $prior = $selected = null;
        foreach ($revisions as $revision) {
            if (! $revision instanceof DeclaredAssetInstrumentRevision
                || $revision->ownerId !== $ownerId || $revision->assetId !== $assetId
                || $revision->custodyScopeId !== $custodyScopeId
                || $revision->version !== ($prior === null ? 1 : $prior->version + 1)
                || ($prior === null && $revision->state === 'withdrawn')
                || ($prior !== null && ($revision->knownAt < $prior->knownAt
                    || $revision->recordedAt < $prior->recordedAt))) {
                throw new InvalidArgumentException('Inconsistent declared association history.');
            }
            $prior = $revision;
            if ($revision->effectiveOn > $effectiveOn || $revision->knownAt > $knowledgeCutoff
                || $revision->recordedAt > $recordedCutoff) {
                continue;
            }
            // Later civil effective day wins; for corrections to the same day,
            // later eligible revision wins. A selected withdrawal never falls back.
            if ($selected === null || $revision->effectiveOn >= $selected->effectiveOn) {
                $selected = $revision;
            }
        }

        return [
            'schema' => 'declared_asset_instrument_history.v1',
            'status' => 'held',
            'identity_status' => $selected === null ? 'missing'
                : ($selected->state === 'withdrawn' ? 'withdrawn' : 'declared_candidate'),
            'revision_version' => $selected?->version,
            'revision_fingerprint' => $selected?->fingerprint(),
            'instrument_id' => $selected?->instrumentId,
            'instrument_version' => $selected?->instrumentVersion,
            'effective_on' => $selected?->effectiveOn,
            'history_completeness_proven' => false,
            'historical_identity_bound' => false,
            'qualified' => false,
            'posting_authority' => false,
        ];
    }
}
