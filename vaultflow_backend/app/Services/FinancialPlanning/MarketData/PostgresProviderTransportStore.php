<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DomainException;
use Illuminate\Support\Facades\DB;

/** Durable deployment binding and shared per-provider fixed-minute quota. No user data. */
final class PostgresProviderTransportStore implements ProviderTransportStore
{
    public function bind(ProviderTransportManifest $manifest): void
    {
        DB::transaction(function () use ($manifest): void {
            $id = $manifest->definition->id;
            $version = $manifest->definition->version;
            DB::table('market_provider_manifest_bindings')->insertOrIgnore([
                'provider_id' => $id, 'provider_version' => $version, 'fingerprint' => $manifest->fingerprint(),
            ]);
            $actual = DB::table('market_provider_manifest_bindings')->where('provider_id', $id)
                ->where('provider_version', $version)->value('fingerprint');
            if ($actual !== $manifest->fingerprint()) {
                throw new DomainException('Provider manifest version binding conflicts.');
            }
        }, 3);
    }

    public function acquire(ProviderTransportManifest $manifest): ?MarketDataFailure
    {
        if (DB::transactionLevel() !== 0) {
            return new MarketDataFailure('temporarily_unavailable');
        }

        return DB::transaction(function () use ($manifest): ?MarketDataFailure {
            $id = $manifest->definition->id;
            // Serialize all versions for a provider; a new version cannot reset the minute counter.
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-provider-quota:'.$id]);
            $actual = DB::table('market_provider_manifest_bindings')->where('provider_id', $id)
                ->where('provider_version', $manifest->definition->version)->value('fingerprint');
            if ($actual !== $manifest->fingerprint()) {
                return new MarketDataFailure('unregistered');
            }
            $window = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()) / 60)::bigint AS minute')->minute;
            $previous = DB::table('market_provider_quota')->where('provider_id', $id)->first();
            if ($previous !== null && (int) $previous->minute_window > $window) {
                return new MarketDataFailure('temporarily_unavailable');
            }
            $count = $previous !== null && (int) $previous->minute_window === $window ? (int) $previous->attempts : 0;
            if ($count >= $manifest->definition->requestsPerMinute) {
                return new MarketDataFailure('rate_limited');
            }
            DB::table('market_provider_quota')->upsert([
                ['provider_id' => $id, 'minute_window' => $window, 'attempts' => $count + 1],
            ], ['provider_id'], ['minute_window', 'attempts']);

            return null;
        }, 3);
    }
}
