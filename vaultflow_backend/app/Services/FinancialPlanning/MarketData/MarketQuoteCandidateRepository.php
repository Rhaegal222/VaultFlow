<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use stdClass;

/**
 * Generic public quote candidate history, not a financial ledger.
 * Stores only positive timestamped candidates; failure/withdrawal events and selection policy are separate work.
 */
final class MarketQuoteCandidateRepository
{
    private const TABLE = 'market_quote_candidates';

    public function record(string $captureId, ProviderTransportManifest $manifest, PointInTimeQuote $quote): bool
    {
        if (! Str::isUuid($captureId) || $quote->price === null || $quote->effectiveAt === null
            || $quote->provider !== $manifest->definition->id || $quote->providerVersion !== $manifest->definition->version) {
            throw new InvalidArgumentException('Invalid scoped quote capture.');
        }
        $captureId = strtolower($captureId);
        $payload = $this->payload($manifest->fingerprint(), $quote);

        return DB::transaction(function () use ($captureId, $manifest, $quote, $payload): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-quote-capture:'.$captureId]);
            $prior = DB::table(self::TABLE)->where('capture_id', $captureId)->first();
            if ($prior !== null) {
                $stored = $this->hydrate($prior);
                if ($this->payload($stored->manifestFingerprint, $stored->quote) !== $payload) {
                    throw new InvalidArgumentException('Conflicting quote capture replay.');
                }

                return false;
            }
            $instrument = DB::table('instrument_catalog_versions')->where('instrument_id', $quote->instrumentId)
                ->where('version', $quote->instrumentVersion)->first();
            if ($instrument === null || $instrument->currency !== $quote->currency
                || new DateTimeImmutable($instrument->effective_at) > $quote->effectiveAt
                || new DateTimeImmutable($instrument->known_at) > $quote->knownAt) {
                throw new InvalidArgumentException('Quote instrument scope mismatch.');
            }
            $supported = false;
            foreach ($manifest->definition->capabilities as $capability) {
                if ($capability->kind === 'quote' && $capability->assetClass === $instrument->asset_class
                    && $capability->market === $instrument->market && $capability->currency === $quote->currency
                    && $capability->quoteType === $quote->quoteType) {
                    $supported = true;
                    break;
                }
            }
            if (! $supported) {
                throw new InvalidArgumentException('Manifest does not declare this quote scope.');
            }
            // FK binds the exact manifest; this does not prove a network acquisition or provider authorization.
            DB::table(self::TABLE)->insert(['capture_id' => $captureId] + $payload);

            return true;
        }, 3);
    }

    public function read(string $captureId): ?StoredMarketQuoteCandidate
    {
        if (! Str::isUuid($captureId)) {
            throw new InvalidArgumentException('Invalid quote capture identifier.');
        }
        $row = DB::table(self::TABLE)->where('capture_id', strtolower($captureId))->first();

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Bounded candidate history, not a latest-valid selector. Recorded cutoff is mandatory to
     * avoid silently including late imports in a historical reconstruction. Not commit-visibility proof.
     * @return list<StoredMarketQuoteCandidate>
     */
    public function candidatesAt(
        string $instrumentId, int $instrumentVersion, string $provider, string $providerVersion,
        string $currency, string $quoteType, DateTimeImmutable $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff, int $limit = 100,
    ): array {
        if ($limit < 1 || $limit > 1000 || $instrumentVersion < 1) {
            throw new InvalidArgumentException('Invalid quote history bound.');
        }

        return DB::table(self::TABLE)->where('instrument_id', $instrumentId)->where('instrument_version', $instrumentVersion)
            ->where('provider_id', $provider)->where('provider_version', $providerVersion)
            ->where('currency', $currency)->where('quote_type', $quoteType)
            ->where('effective_at', '<=', $this->time($effectiveCutoff))
            ->where('known_at', '<=', $this->time($knowledgeCutoff))
            ->where('recorded_at', '<=', $this->time($recordedCutoff))
            ->orderByDesc('effective_at')->orderByDesc('known_at')->orderByDesc('recorded_at')->orderBy('capture_id')
            ->limit($limit)->get()->map(fn (stdClass $row) => $this->hydrate($row))->all();
    }

    /**
     * One SQL statement gives a consistent snapshot of candidate and quality events.
     * Same-effective conflicting prices are ambiguous, never resolved by arrival order.
     * Older surviving candidates after invalidation/failure are diagnostic last-good only.
     */
    public function selectAt(
        string $instrumentId, int $instrumentVersion, string $provider, string $providerVersion,
        string $currency, string $quoteType, DateTimeImmutable $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff, int $maxAgeSeconds,
    ): MarketQuoteSelection {
        if ($maxAgeSeconds < 0 || $maxAgeSeconds > 315360000 || $instrumentVersion < 1) {
            throw new InvalidArgumentException('Invalid quote selection policy.');
        }
        $rows = DB::select(<<<'SQL'
WITH scope AS (
    SELECT CAST(? AS varchar) AS instrument_id, CAST(? AS integer) AS instrument_version,
        CAST(? AS varchar) AS provider_id, CAST(? AS varchar) AS provider_version,
        CAST(? AS varchar) AS currency, CAST(? AS varchar) AS quote_type,
        CAST(? AS timestamptz) AS effective_cutoff, CAST(? AS timestamptz) AS knowledge_cutoff,
        CAST(? AS timestamptz) AS recorded_cutoff
), eligible AS (
    SELECT c.*, (i.capture_id IS NOT NULL) AS invalidated
    FROM market_quote_candidates c CROSS JOIN scope s
    LEFT JOIN market_quote_invalidations i ON i.capture_id = c.capture_id
        AND i.known_at <= s.knowledge_cutoff AND i.recorded_at <= s.recorded_cutoff
    WHERE c.instrument_id = s.instrument_id AND c.instrument_version = s.instrument_version
        AND c.provider_id = s.provider_id AND c.provider_version = s.provider_version
        AND c.currency = s.currency AND c.quote_type = s.quote_type
        AND c.effective_at <= s.effective_cutoff AND c.known_at <= s.knowledge_cutoff AND c.recorded_at <= s.recorded_cutoff
), bounds AS (
    SELECT max(effective_at) AS latest_any, max(effective_at) FILTER (WHERE NOT invalidated) AS latest_surviving FROM eligible
), failure AS (
    SELECT f.reason, f.attempted_at
    FROM market_quote_failures f CROSS JOIN scope s
    WHERE f.instrument_id = s.instrument_id AND f.instrument_version = s.instrument_version
        AND f.provider_id = s.provider_id AND f.provider_version = s.provider_version
        AND f.currency = s.currency AND f.quote_type = s.quote_type
        AND f.known_at <= s.knowledge_cutoff AND f.recorded_at <= s.recorded_cutoff
    ORDER BY f.attempted_at DESC, f.known_at DESC, f.recorded_at DESC, f.event_id LIMIT 1
), group_stats AS (
    SELECT count(DISTINCT e.price::numeric) AS distinct_prices
    FROM eligible e CROSS JOIN bounds b WHERE NOT e.invalidated AND e.effective_at = b.latest_surviving
), representative AS (
    SELECT e.* FROM eligible e CROSS JOIN bounds b
    WHERE NOT e.invalidated AND e.effective_at = b.latest_surviving
    ORDER BY e.known_at DESC, e.recorded_at DESC, e.capture_id LIMIT 1
)
SELECT r.*, b.latest_any, b.latest_surviving, g.distinct_prices,
    f.reason AS failure_reason, f.attempted_at AS failure_attempted_at
FROM bounds b CROSS JOIN group_stats g LEFT JOIN representative r ON true LEFT JOIN failure f ON true
SQL, [$instrumentId, $instrumentVersion, $provider, $providerVersion, $currency, $quoteType,
            $this->time($effectiveCutoff), $this->time($knowledgeCutoff), $this->time($recordedCutoff)]);
        $row = $rows[0];
        $newerInvalidated = $row->latest_any !== null && ($row->latest_surviving === null
            || new DateTimeImmutable($row->latest_any) > new DateTimeImmutable($row->latest_surviving));
        if ((int) $row->distinct_prices > 1) {
            return new MarketQuoteSelection('ambiguous', null, null, $row->failure_reason, $newerInvalidated);
        }
        if ($row->capture_id === null) {
            return new MarketQuoteSelection($newerInvalidated ? 'invalidated' : ($row->failure_reason !== null ? 'unavailable' : 'missing'),
                null, null, $row->failure_reason, $newerInvalidated);
        }
        $candidate = $this->hydrate($row);
        $freshness = $candidate->quote->availabilityAt($effectiveCutoff, $knowledgeCutoff, $maxAgeSeconds);
        $recentFailure = $row->failure_attempted_at !== null
            && new DateTimeImmutable($row->failure_attempted_at) >= $candidate->quote->acquiredAt;
        $status = $newerInvalidated || $recentFailure ? 'last_good_only' : $freshness;

        return new MarketQuoteSelection($status, $candidate, $freshness, $row->failure_reason, $newerInvalidated);
    }

    private function payload(string $fingerprint, PointInTimeQuote $quote): array
    {
        return [
            'instrument_id' => $quote->instrumentId, 'instrument_version' => $quote->instrumentVersion,
            'provider_id' => $quote->provider, 'provider_version' => $quote->providerVersion, 'manifest_fingerprint' => $fingerprint,
            'currency' => $quote->currency, 'quote_type' => $quote->quoteType, 'price' => $quote->price,
            'effective_at' => $this->time($quote->effectiveAt), 'provider_at' => $this->time($quote->providerAt),
            'published_at' => $this->time($quote->publishedAt), 'acquired_at' => $this->time($quote->acquiredAt),
            'known_at' => $this->time($quote->knownAt),
        ];
    }

    private function hydrate(stdClass $row): StoredMarketQuoteCandidate
    {
        return new StoredMarketQuoteCandidate($row->capture_id, $row->manifest_fingerprint, new DateTimeImmutable($row->recorded_at),
            new PointInTimeQuote($row->instrument_id, (int) $row->instrument_version, $row->provider_id, $row->provider_version,
                $row->currency, $row->price, new DateTimeImmutable($row->effective_at),
                $row->provider_at === null ? null : new DateTimeImmutable($row->provider_at),
                $row->published_at === null ? null : new DateTimeImmutable($row->published_at),
                new DateTimeImmutable($row->acquired_at), new DateTimeImmutable($row->known_at), $row->quote_type));
    }

    private function time(?DateTimeImmutable $instant): ?string
    {
        return $instant?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }
}
