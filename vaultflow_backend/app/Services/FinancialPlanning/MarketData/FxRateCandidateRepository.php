<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use stdClass;

/** Append-only public reference history; no P2 evidence conversion, fallback, or qualification. */
final class FxRateCandidateRepository
{
    private const TABLE = 'market_fx_candidates';

    public function record(string $captureId, ProviderTransportManifest $manifest, FxRateRequest $request, FxRateCandidate $rate): bool
    {
        if (! Str::isUuid($captureId) || ! $manifest->definition->supports($request->capability)
            || $rate->provider !== $manifest->definition->id || $rate->providerVersion !== $manifest->definition->version
            || $rate->baseCurrency !== $request->baseCurrency || $rate->quoteCurrency !== $request->quoteCurrency
            || $rate->referenceOn !== $request->referenceOn || $rate->knownAt > $request->knowledgeCutoff
            || ($rate->referenceOn === null && ($rate->effectiveAt === null || $rate->effectiveAt > $request->effectiveCutoff))) {
            throw new InvalidArgumentException('Invalid scoped FX capture.');
        }
        $captureId = strtolower($captureId);
        $payload = $this->payload($manifest->fingerprint(), $request->delivery, $request->effectiveCutoff, $request->knowledgeCutoff, $rate);

        return DB::transaction(function () use ($captureId, $payload): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-fx-capture:'.$captureId]);
            $prior = DB::table(self::TABLE)->where('capture_id', $captureId)->first();
            if ($prior !== null) {
                $stored = $this->hydrate($prior);
                if ($this->payload($stored->manifestFingerprint, $stored->delivery, $stored->requestedEffectiveCutoff,
                    $stored->requestedKnowledgeCutoff, $stored->rate) !== $payload) {
                    throw new InvalidArgumentException('Conflicting FX capture replay.');
                }

                return false;
            }
            DB::table(self::TABLE)->insert(['capture_id' => $captureId] + $payload);

            return true;
        }, 3);
    }

    public function read(string $captureId): ?StoredFxRateCandidate
    {
        if (! Str::isUuid($captureId)) {
            throw new InvalidArgumentException('Invalid FX capture identifier.');
        }
        $row = DB::table(self::TABLE)->where('capture_id', strtolower($captureId))->first();

        return $row === null ? null : $this->hydrate($row);
    }

    /** Exact requested civil date or bounded instant history, never mixing granularities. */
    public function candidatesAt(string $provider, string $version, FxRateRequest $request, DateTimeImmutable $recordedCutoff,
        int $limit = 100): array
    {
        if ($limit < 1 || $limit > 1000) {
            throw new InvalidArgumentException('Invalid FX history bound.');
        }
        $query = DB::table(self::TABLE)->where('provider_id', $provider)->where('provider_version', $version)
            ->where('base_currency', $request->baseCurrency)->where('quote_currency', $request->quoteCurrency)
            ->where('delivery', $request->delivery)->where('known_at', '<=', $this->time($request->knowledgeCutoff))
            ->where('recorded_at', '<=', $this->time($recordedCutoff));
        if ($request->referenceOn !== null) {
            $query->where('reference_on', $request->referenceOn)->whereNull('effective_at');
        } else {
            $query->whereNull('reference_on')->where('effective_at', '<=', $this->time($request->effectiveCutoff))
                ->orderByDesc('effective_at');
        }

        return $query->orderByDesc('known_at')->orderByDesc('recorded_at')->orderBy('capture_id')
            ->limit($limit)->get()->map(fn (stdClass $row) => $this->hydrate($row))->all();
    }

    /** Terminal capture-specific withdrawal; exact replay only. */
    public function invalidate(string $captureId, string $reason, DateTimeImmutable $knownAt): bool
    {
        if (! Str::isUuid($captureId) || ! in_array($reason, ['source_correction','wrong_scope','integrity','withdrawn'], true)) {
            throw new InvalidArgumentException('Invalid FX invalidation.');
        }
        $captureId = strtolower($captureId);

        return DB::transaction(function () use ($captureId, $reason, $knownAt): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-fx-invalidation:'.$captureId]);
            $prior = DB::table('market_fx_invalidations')->where('capture_id', $captureId)->first();
            if ($prior !== null) {
                if ($prior->reason !== $reason || $this->time(new DateTimeImmutable($prior->known_at)) !== $this->time($knownAt)) {
                    throw new InvalidArgumentException('Conflicting FX invalidation replay.');
                }

                return false;
            }
            DB::table('market_fx_invalidations')->insert(['capture_id' => $captureId,
                'reason' => $reason, 'known_at' => $this->time($knownAt)]);

            return true;
        }, 3);
    }

    /**
     * Single snapshot, exact date or latest eligible instant. No older-rate fallback
     * when the latest group is withdrawn; conflicting surviving rates stay ambiguous.
     * Civil freshness is in UTC calendar days, not a publication timestamp.
     */
    public function selectAt(string $provider, string $version, FxRateRequest $request,
        DateTimeImmutable $recordedCutoff, int $maxAge): FxRateSelection
    {
        $civil = $request->referenceOn !== null;
        $unit = $civil ? 'days' : 'seconds';
        if ($maxAge < 0 || $maxAge > ($civil ? 36500 : 315360000)) {
            throw new InvalidArgumentException('Invalid FX freshness threshold.');
        }
        $rows = DB::select(<<<'SQL'
WITH scope AS (
    SELECT CAST(? AS varchar) AS provider_id, CAST(? AS varchar) AS provider_version,
        CAST(? AS varchar) AS base_currency, CAST(? AS varchar) AS quote_currency,
        CAST(? AS varchar) AS delivery, CAST(? AS date) AS reference_on,
        CAST(? AS timestamptz) AS effective_cutoff, CAST(? AS timestamptz) AS knowledge_cutoff,
        CAST(? AS timestamptz) AS recorded_cutoff
), eligible AS (
    SELECT c.*, (i.capture_id IS NOT NULL) AS invalidated
    FROM market_fx_candidates c CROSS JOIN scope s
    LEFT JOIN market_fx_invalidations i ON i.capture_id = c.capture_id
        AND i.known_at <= s.knowledge_cutoff AND i.recorded_at <= s.recorded_cutoff
    WHERE c.provider_id = s.provider_id AND c.provider_version = s.provider_version
        AND c.base_currency = s.base_currency AND c.quote_currency = s.quote_currency AND c.delivery = s.delivery
        AND c.known_at <= s.knowledge_cutoff AND c.recorded_at <= s.recorded_cutoff
        AND ((s.reference_on IS NOT NULL AND c.reference_on = s.reference_on)
          OR (s.reference_on IS NULL AND c.reference_on IS NULL AND c.effective_at <= s.effective_cutoff))
), latest AS (
    SELECT max(effective_at) AS instant, count(*) AS total FROM eligible
), current_group AS (
    SELECT e.* FROM eligible e CROSS JOIN latest l
    WHERE e.effective_at IS NOT DISTINCT FROM l.instant
), stats AS (
    SELECT count(DISTINCT rate::numeric) FILTER (WHERE NOT invalidated) AS distinct_rates FROM current_group
), representative AS (
    SELECT * FROM current_group WHERE NOT invalidated
    ORDER BY known_at DESC, recorded_at DESC, capture_id LIMIT 1
)
SELECT r.*, l.total, s.distinct_rates FROM latest l CROSS JOIN stats s LEFT JOIN representative r ON true
SQL, [$provider, $version, $request->baseCurrency, $request->quoteCurrency, $request->delivery,
            $request->referenceOn, $this->time($request->effectiveCutoff), $this->time($request->knowledgeCutoff),
            $this->time($recordedCutoff)]);
        $row = $rows[0];
        if ((int) $row->total === 0) {
            return new FxRateSelection('missing', null, null, $unit);
        }
        if ((int) $row->distinct_rates > 1) {
            return new FxRateSelection('ambiguous', null, null, $unit);
        }
        if ($row->capture_id === null) {
            return new FxRateSelection('invalidated', null, null, $unit);
        }
        $candidate = $this->hydrate($row);
        if ($civil) {
            $day = new DateTimeImmutable($request->referenceOn, new DateTimeZone('UTC'));
            $cutoffDay = $request->effectiveCutoff->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);
            $age = (int) $day->diff($cutoffDay)->days;
            $stale = $age > $maxAge;
        } else {
            $instant = $candidate->rate->effectiveAt;
            $age = $request->effectiveCutoff->getTimestamp() - $instant->getTimestamp();
            $stale = $instant->setTimezone(new DateTimeZone('UTC'))->modify('+'.$maxAge.' seconds') < $request->effectiveCutoff;
        }

        return new FxRateSelection($stale ? 'stale' : 'fresh', $candidate, $age, $unit);
    }

    private function payload(string $fingerprint, string $delivery, DateTimeImmutable $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, FxRateCandidate $rate): array
    {
        return [
            'provider_id' => $rate->provider, 'provider_version' => $rate->providerVersion,
            'manifest_fingerprint' => $fingerprint, 'base_currency' => $rate->baseCurrency, 'quote_currency' => $rate->quoteCurrency,
            'delivery' => $delivery, 'rate' => $rate->rate, 'reference_on' => $rate->referenceOn,
            'effective_at' => $this->time($rate->effectiveAt), 'provider_at' => $this->time($rate->providerAt),
            'published_at' => $this->time($rate->publishedAt), 'acquired_at' => $this->time($rate->acquiredAt),
            'known_at' => $this->time($rate->knownAt), 'response_digest' => $rate->responseDigest,
            'requested_effective_cutoff' => $this->time($effectiveCutoff), 'requested_knowledge_cutoff' => $this->time($knowledgeCutoff),
        ];
    }

    private function hydrate(stdClass $row): StoredFxRateCandidate
    {
        return new StoredFxRateCandidate($row->capture_id, $row->manifest_fingerprint, $row->delivery,
            new DateTimeImmutable($row->recorded_at), new DateTimeImmutable($row->requested_effective_cutoff),
            new DateTimeImmutable($row->requested_knowledge_cutoff), new FxRateCandidate(
                $row->provider_id, $row->provider_version, $row->base_currency, $row->quote_currency, $row->rate,
                $row->effective_at === null ? null : new DateTimeImmutable($row->effective_at),
                $row->provider_at === null ? null : new DateTimeImmutable($row->provider_at),
                $row->published_at === null ? null : new DateTimeImmutable($row->published_at),
                new DateTimeImmutable($row->acquired_at), new DateTimeImmutable($row->known_at), $row->reference_on, $row->response_digest));
    }

    private function time(?DateTimeImmutable $instant): ?string
    {
        return $instant?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }
}
