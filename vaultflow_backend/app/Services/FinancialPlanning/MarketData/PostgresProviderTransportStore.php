<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DomainException;
use InvalidArgumentException;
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

    /** Deployment control only. Binding does not activate; revocation is terminal for a version. */
    public function activate(ProviderTransportManifest $manifest): void
    {
        DB::transaction(function () use ($manifest): void {
            $scope = $this->scope($manifest);
            $this->lock($scope['provider_id']);
            $this->assertBound($scope);
            if (DB::table('market_provider_revocations')->where($scope)->exists()) {
                throw new DomainException('Revoked provider version cannot activate.');
            }
            DB::table('market_provider_activations')->insertOrIgnore($scope + [
                'requests_per_minute' => $manifest->definition->requestsPerMinute,
            ]);
            $limit = DB::table('market_provider_activations')->where($scope)->value('requests_per_minute');
            if ($limit === null || (int) $limit !== $manifest->definition->requestsPerMinute) {
                throw new DomainException('Provider activation conflicts.');
            }
        }, 3);
    }

    /** Idempotent exact replay; a different reason cannot rewrite an existing revocation. */
    public function revoke(ProviderTransportManifest $manifest, string $reason): void
    {
        if (! in_array($reason, ['security', 'configuration', 'retired', 'entitlement'], true)) {
            throw new InvalidArgumentException('Invalid provider revocation reason.');
        }
        DB::transaction(function () use ($manifest, $reason): void {
            $scope = $this->scope($manifest);
            $this->lock($scope['provider_id']);
            $this->assertBound($scope);
            DB::table('market_provider_revocations')->insertOrIgnore($scope + ['reason' => $reason]);
            if (DB::table('market_provider_revocations')->where($scope)->value('reason') !== $reason) {
                throw new DomainException('Provider revocation conflicts.');
            }
        }, 3);
    }

    private function scope(ProviderTransportManifest $manifest): array
    {
        return ['provider_id' => $manifest->definition->id, 'provider_version' => $manifest->definition->version,
            'fingerprint' => $manifest->fingerprint()];
    }

    private function lock(string $id): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-provider-quota:'.$id]);
    }

    private function assertBound(array $scope): void
    {
        if (! DB::table('market_provider_manifest_bindings')->where($scope)->exists()) {
            throw new DomainException('Provider manifest is not bound.');
        }
    }

    public function acquire(ProviderTransportManifest $manifest): ?MarketDataFailure
    {
        if (DB::transactionLevel() !== 0) {
            return new MarketDataFailure('temporarily_unavailable');
        }

        return DB::transaction(function () use ($manifest): ?MarketDataFailure {
            $id = $manifest->definition->id;
            // Serialize all versions for a provider; a new version cannot reset the minute counter.
            $this->lock($id);
            $actual = DB::table('market_provider_manifest_bindings')->where('provider_id', $id)
                ->where('provider_version', $manifest->definition->version)->value('fingerprint');
            if ($actual !== $manifest->fingerprint()) {
                return new MarketDataFailure('unregistered');
            }
            $scope = $this->scope($manifest);
            if (DB::table('market_provider_revocations')->where($scope)->exists()) {
                return new MarketDataFailure('revoked');
            }
            $activation = DB::table('market_provider_activations')->where($scope)->first();
            if ($activation === null || (int) $activation->requests_per_minute !== $manifest->definition->requestsPerMinute) {
                return new MarketDataFailure('inactive');
            }
            // Conservative technical rule: all concurrently active versions share the lowest declared cap.
            $limit = DB::table('market_provider_activations as a')
                ->where('a.provider_id', $id)
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')->from('market_provider_revocations as r')
                        ->whereColumn('r.provider_id', 'a.provider_id')
                        ->whereColumn('r.provider_version', 'a.provider_version');
                })->min('a.requests_per_minute');
            if ($limit === null) {
                return new MarketDataFailure('inactive');
            }
            $window = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()) / 60)::bigint AS minute')->minute;
            $previous = DB::table('market_provider_quota')->where('provider_id', $id)->first();
            if ($previous !== null && (int) $previous->minute_window > $window) {
                return new MarketDataFailure('temporarily_unavailable');
            }
            $count = $previous !== null && (int) $previous->minute_window === $window ? (int) $previous->attempts : 0;
            if ($count >= (int) $limit) {
                return new MarketDataFailure('rate_limited');
            }
            DB::table('market_provider_quota')->upsert([
                ['provider_id' => $id, 'minute_window' => $window, 'attempts' => $count + 1],
            ], ['provider_id'], ['minute_window', 'attempts']);

            return null;
        }, 3);
    }
}
