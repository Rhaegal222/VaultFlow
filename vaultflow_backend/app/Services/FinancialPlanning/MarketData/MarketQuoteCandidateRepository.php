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
