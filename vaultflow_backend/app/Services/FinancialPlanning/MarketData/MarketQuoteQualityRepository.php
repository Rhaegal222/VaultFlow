<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Internal candidate diagnostics only; never records raw response, credentials, or verified evidence. */
final class MarketQuoteQualityRepository
{
    public function invalidate(string $captureId, string $reason, DateTimeImmutable $knownAt): bool
    {
        if (! Str::isUuid($captureId) || ! in_array($reason, ['source_correction','wrong_scope','integrity','withdrawn'], true)) {
            throw new InvalidArgumentException('Invalid quote invalidation.');
        }
        $captureId = strtolower($captureId);
        $payload = ['reason' => $reason, 'known_at' => self::time($knownAt)];

        return DB::transaction(function () use ($captureId, $payload): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-quote-invalidation:'.$captureId]);
            $prior = DB::table('market_quote_invalidations')->where('capture_id', $captureId)->first();
            if ($prior !== null) {
                if ($prior->reason !== $payload['reason'] || self::time(new DateTimeImmutable($prior->known_at)) !== $payload['known_at']) {
                    throw new InvalidArgumentException('Conflicting quote invalidation replay.');
                }

                return false;
            }
            DB::table('market_quote_invalidations')->insert(['capture_id' => $captureId] + $payload);

            return true;
        }, 3);
    }

    public function recordFailure(string $eventId, ProviderTransportManifest $manifest, MarketQuoteRequest $request,
        MarketDataFailure $failure, DateTimeImmutable $attemptedAt, DateTimeImmutable $knownAt): bool
    {
        if (! Str::isUuid($eventId) || ! $manifest->definition->supports($request->capability) || $attemptedAt > $knownAt) {
            throw new InvalidArgumentException('Invalid scoped quote failure.');
        }
        $eventId = strtolower($eventId);
        $payload = [
            'instrument_id' => $request->instrument->instrumentId, 'instrument_version' => $request->instrument->version,
            'provider_id' => $manifest->definition->id, 'provider_version' => $manifest->definition->version,
            'manifest_fingerprint' => $manifest->fingerprint(), 'currency' => $request->instrument->currency,
            'quote_type' => $request->quoteType, 'reason' => $failure->reason,
            'retry_after_seconds' => $failure->retryAfterSeconds,
            'attempted_at' => self::time($attemptedAt), 'known_at' => self::time($knownAt),
        ];

        return DB::transaction(function () use ($eventId, $payload, $request): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-quote-failure:'.$eventId]);
            $prior = DB::table('market_quote_failures')->where('event_id', $eventId)->first();
            if ($prior !== null) {
                $actual = array_intersect_key((array) $prior, $payload);
                $actual['instrument_version'] = (int) $actual['instrument_version'];
                $actual['retry_after_seconds'] = $actual['retry_after_seconds'] === null ? null : (int) $actual['retry_after_seconds'];
                foreach (['attempted_at', 'known_at'] as $key) {
                    $actual[$key] = self::time(new DateTimeImmutable($actual[$key]));
                }
                ksort($actual);
                $expected = $payload;
                ksort($expected);
                if ($actual !== $expected) {
                    throw new InvalidArgumentException('Conflicting quote failure replay.');
                }

                return false;
            }
            $instrument = DB::table('instrument_catalog_versions')->where('instrument_id', $payload['instrument_id'])
                ->where('version', $payload['instrument_version'])->first();
            if ($instrument === null || $instrument->asset_class !== $request->instrument->assetClass
                || $instrument->market !== $request->instrument->market || $instrument->currency !== $payload['currency']) {
                throw new InvalidArgumentException('Quote failure instrument scope mismatch.');
            }
            DB::table('market_quote_failures')->insert(['event_id' => $eventId] + $payload);

            return true;
        }, 3);
    }

    private static function time(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }
}
