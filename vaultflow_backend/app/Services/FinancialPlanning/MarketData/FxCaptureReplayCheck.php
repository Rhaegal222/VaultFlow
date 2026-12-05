<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/**
 * Diagnostic byte-to-candidate consistency for the date-only ECB adapter.
 * Neither supplied bytes nor matching digests authenticate the source.
 * No I/O, retention, entitlement, binding, or qualification authority.
 */
final class FxCaptureReplayCheck
{
    /** Null bytes mean unavailable, not a successful or failed integrity check. */
    public function inspect(StoredFxRateCandidate $stored, ProviderTransportManifest $manifest, ?string $bytes): array
    {
        $result = ['status' => 'unavailable', 'reason' => null, 'capture_id' => $stored->captureId,
            'provenance_verified' => false, 'entitlement_verified' => false, 'qualified' => false,
            'binding_authority' => false, 'posting_authority' => false,
            'statutory_authority' => false, 'execution_authority' => false];
        $reject = static fn (string $reason): array => array_replace($result, ['status' => 'mismatch', 'reason' => $reason]);
        $rate = $stored->rate;
        $endpoint = $manifest->endpoints['daily_rates'] ?? null;
        if ($manifest->definition->id !== 'frankfurter-ecb' || $manifest->authentication !== null
            || count($manifest->endpoints) !== 1 || $endpoint === null
            || $endpoint->host !== 'api.frankfurter.dev' || $endpoint->path !== '/v2/providers/ecb/rates'
            || $rate->provider !== $manifest->definition->id || $rate->providerVersion !== $manifest->definition->version
            || $stored->delivery !== 'historical' || $rate->baseCurrency !== 'EUR'
            || $rate->referenceOn === null || $rate->effectiveAt !== null || $rate->providerAt !== null
            || $rate->publishedAt !== null
            || ! $manifest->definition->supports(MarketDataCapability::fx($rate->baseCurrency, $rate->quoteCurrency, 'historical'))
            || ! hash_equals($manifest->fingerprint(), $stored->manifestFingerprint)) {
            return $reject('capture_scope_mismatch');
        }
        if ($bytes === null || $rate->responseDigest === null) {
            return array_replace($result, ['reason' => 'missing_replay_material']);
        }
        if (strlen($bytes) > $manifest->maxResponseBytes || ! hash_equals($rate->responseDigest, hash('sha256', $bytes))) {
            return $reject('response_bytes_mismatch');
        }
        try {
            // The decoder represents objects and lists as arrays; require a JSON list at the root.
            if (! str_starts_with(ltrim($bytes, " \t\r\n"), '[')) {
                return $reject('response_schema_mismatch');
            }
            $rows = ExactProviderJsonDecoder::decode($bytes);
            $row = $rows[0] ?? null;
            if (! array_is_list($rows) || count($rows) !== 1 || ! is_array($row)
                || ($row['base'] ?? null) !== $rate->baseCurrency || ($row['quote'] ?? null) !== $rate->quoteCurrency
                || ($row['date'] ?? null) !== $rate->referenceOn
                || ! ($row['rate'] ?? null) instanceof ExactJsonNumber
                || $row['rate']->positiveDecimal() !== $rate->rate) {
                return $reject('response_candidate_mismatch');
            }
        } catch (InvalidArgumentException) {
            return $reject('response_schema_mismatch');
        }

        return array_replace($result, ['status' => 'consistent_bytes']);
    }
}
