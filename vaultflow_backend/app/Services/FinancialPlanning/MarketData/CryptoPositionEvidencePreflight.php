<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationSelection;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Internal read-only diagnostic, not a binding or valuation.
 * The current legacy alias is not historical evidence of instrument ownership.
 */
final class CryptoPositionEvidencePreflight
{
    public function inspect(
        User $owner,
        string $assetId,
        string $quantityPolicyId,
        string $expectedInstrumentId,
        int $expectedInstrumentVersion,
        string $effectiveOn,
        DateTimeImmutable $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $catalogRecordedCutoff,
    ): array {
        if ($expectedInstrumentVersion < 1
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $expectedInstrumentId)
            || $effectiveOn !== $effectiveCutoff->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d')) {
            throw new InvalidArgumentException('Explicit consistent diagnostic scope required.');
        }

        return DB::transaction(function () use ($owner, $assetId, $quantityPolicyId, $expectedInstrumentId,
            $expectedInstrumentVersion, $effectiveOn, $effectiveCutoff, $knowledgeCutoff, $catalogRecordedCutoff): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $asset = Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->lockForUpdate()->firstOrFail();
            if ($asset->type !== 'CRYPTO') {
                throw new InvalidArgumentException('Crypto asset required.');
            }
            $selection = (new ObservationSelection())->select($owner, $asset->id, 'quantity', null,
                $effectiveOn, $knowledgeCutoff, $quantityPolicyId);
            $selected = $selection['selected'];
            $value = $selected['value'] ?? null;
            $quantityStatus = match (true) {
                $selection['discrepancies'] !== [] => 'conflicting',
                ($selected['state'] ?? null) === 'withdrawn' => 'withdrawn',
                $selection['status'] !== 'selected' || $value === null => 'unknown',
                ($selected['freshness'] ?? null) !== 'fresh' => 'stale',
                ! is_string($value) || ! preg_match('/^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $value) => 'unsupported_quantity',
                default => 'declared_candidate',
            };
            $alias = $asset->crypto_config['coin_id'] ?? null;
            $identityStatus = 'missing_or_invalid_current_alias';
            if (is_string($alias) && preg_match('/^[a-z0-9][a-z0-9-]{0,127}$/D', $alias)) {
                try {
                    $instrument = (new InstrumentCatalogRepository())->resolveExternal('coingecko', $alias,
                        $effectiveCutoff, $knowledgeCutoff, $catalogRecordedCutoff);
                    $identityStatus = match (true) {
                        $instrument === null => 'catalog_unavailable',
                        $instrument->assetClass !== 'crypto' || $instrument->market !== 'COINGECKO'
                            || $instrument->instrumentId !== $expectedInstrumentId
                            || $instrument->version !== $expectedInstrumentVersion => 'catalog_scope_mismatch',
                        default => 'current_alias_matches_declared_catalog',
                    };
                } catch (DomainException) {
                    $identityStatus = 'ambiguous_catalog';
                }
            }

            return [
                'schema' => 'crypto_position_evidence_preflight.v1',
                'asset_id' => $asset->id,
                'status' => 'held',
                'identity_status' => $identityStatus,
                'expected_instrument_id' => $expectedInstrumentId,
                'expected_instrument_version' => $expectedInstrumentVersion,
                'quantity_status' => $quantityStatus,
                'declared_quantity' => $quantityStatus === 'declared_candidate' ? $value : null,
                'quantity_revision_id' => $selected['revision_id'] ?? null,
                'quantity_effective_on' => $selected['effective_on'] ?? null,
                'quantity_known_at' => $selected['known_at'] ?? null,
                'quantity_policy_id' => $selection['policy_id'],
                'quantity_policy_version' => $selection['policy_version'],
                'effective_on' => $effectiveOn,
                'effective_cutoff' => self::instant($effectiveCutoff),
                'knowledge_cutoff' => self::instant($knowledgeCutoff),
                'catalog_recorded_cutoff' => self::instant($catalogRecordedCutoff),
                'quantity_recorded_cutoff_supported' => false,
                'historical_identity_bound' => false,
                'coherent_snapshot_proven' => false,
                'estimate_amount' => null,
                'cost_basis_amount' => null,
                'qualified' => false,
                'posting_authority' => false,
            ];
        }, 3);
    }

    private static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
