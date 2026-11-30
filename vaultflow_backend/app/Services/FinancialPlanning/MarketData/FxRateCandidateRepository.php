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
