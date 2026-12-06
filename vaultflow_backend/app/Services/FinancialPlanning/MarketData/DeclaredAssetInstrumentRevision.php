<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Proposed declared identity revision, not an authenticated or authorized binding. */
final readonly class DeclaredAssetInstrumentRevision
{
    public function __construct(
        public int $ownerId,
        public string $assetId,
        public string $custodyScopeId,
        public int $version,
        public string $effectiveOn,
        public DateTimeImmutable $knownAt,
        public DateTimeImmutable $recordedAt,
        public string $state,
        public ?string $instrumentId,
        public ?int $instrumentVersion,
        public string $evidenceRevisionId,
        public string $evidenceDigest,
    ) {
        if ($ownerId < 1 || ! self::validScopeId($assetId) || ! self::validScopeId($custodyScopeId)
            || $version < 1 || $version > 2147483647 || ! self::validDate($effectiveOn)
            || $knownAt > $recordedAt || ! self::validScopeId($evidenceRevisionId)
            || ! preg_match('/^[a-f0-9]{64}$/D', $evidenceDigest)
            || ! in_array($state, ['declared', 'withdrawn'], true)
            || ($state === 'declared' && ($instrumentId === null
                || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $instrumentId)
                || $instrumentVersion === null || $instrumentVersion < 1 || $instrumentVersion > 2147483647))
            || ($state === 'withdrawn' && ($instrumentId !== null || $instrumentVersion !== null))) {
            throw new InvalidArgumentException('Invalid declared association revision.');
        }
    }

    public static function validScopeId(string $id): bool
    {
        return preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D', $id) === 1;
    }

    public static function validDate(string $day): bool
    {
        return preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $day) === 1
            && checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4));
    }

    /** Integrity fingerprint only, not a signature, evidence verification or authorization. */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([
            'declared_asset_instrument_revision.v1', (string) $this->ownerId, $this->assetId,
            $this->custodyScopeId, $this->version, $this->effectiveOn,
            self::instant($this->knownAt), self::instant($this->recordedAt), $this->state,
            $this->instrumentId, $this->instrumentVersion, $this->evidenceRevisionId, $this->evidenceDigest,
        ], JSON_THROW_ON_ERROR));
    }

    private static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
