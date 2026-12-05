<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

/**
 * Persistent implementation of the InstrumentRegistry projection semantics.
 * Internal generic catalog only; no provider verification, tenant holdings or ledger access.
 * known_at is asserted source knowledge; recorded_at is server ingestion time, not verification.
 */
final class InstrumentCatalogRepository
{
    private const TABLE = 'instrument_catalog_versions';

    /** Exact replay is idempotent; conflicting or non-consecutive revisions are rejected. */
    public function record(InstrumentVersion $metadata): bool
    {
        return DB::transaction(function () use ($metadata): bool {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['p4-instrument:'.$metadata->instrumentId]);
            $history = DB::table(self::TABLE)->where('instrument_id', $metadata->instrumentId);
            $existing = (clone $history)->where('version', $metadata->version)->first();
            if ($existing !== null) {
                if ($this->revisionPayload($this->hydrate($existing)) !== $this->revisionPayload($metadata)) {
                    throw new InvalidArgumentException('Conflicting instrument revision replay.');
                }

                return false;
            }
            $previous = (clone $history)->orderByDesc('version')->first();
            if ($metadata->version !== ($previous === null ? 1 : (int) $previous->version + 1)
                || ($previous !== null && $metadata->knownAt < new DateTimeImmutable($previous->known_at))) {
                throw new InvalidArgumentException('Invalid instrument revision sequence.');
            }

            DB::table(self::TABLE)->insert([
                'instrument_id' => $metadata->instrumentId,
                'version' => $metadata->version,
                'asset_class' => $metadata->assetClass,
                'currency' => $metadata->currency,
                'market' => $metadata->market,
                'ticker' => $metadata->ticker,
                'external_identifiers' => json_encode((object) $metadata->externalIdentifiers, JSON_THROW_ON_ERROR),
                'status' => $metadata->status,
                'effective_at' => $this->timestamp($metadata->effectiveAt),
                'known_at' => $this->timestamp($metadata->knownAt),
                'source' => $metadata->source,
            ] + $metadata->metadata->storage());

            return true;
        }, 3);
    }

    public function asOf(string $instrumentId, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, ?DateTimeImmutable $recordedCutoff = null): ?InstrumentVersion
    {
        $row = $this->eligible($effectiveCutoff, $knowledgeCutoff, $recordedCutoff)
            ->where('instrument_id', $instrumentId)->orderByDesc('effective_at')->orderByDesc('version')->first();

        return $row === null ? null : $this->hydrate($row);
    }

    public function resolveTicker(string $market, string $ticker, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, ?DateTimeImmutable $recordedCutoff = null): ?InstrumentVersion
    {
        return $this->resolve(
            static fn (Builder $query): Builder => $query->where('market', $market)->where('ticker', $ticker),
            $effectiveCutoff, $knowledgeCutoff, $recordedCutoff,
        );
    }

    public function resolveExternal(string $scheme, string $identifier, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, ?DateTimeImmutable $recordedCutoff = null): ?InstrumentVersion
    {
        if (! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $scheme)) {
            throw new InvalidArgumentException('Invalid instrument identifier scheme.');
        }

        return $this->resolve(
            static fn (Builder $query): Builder => $query->whereRaw('external_identifiers @> CAST(? AS jsonb)', [json_encode([$scheme => $identifier], JSON_THROW_ON_ERROR)]),
            $effectiveCutoff, $knowledgeCutoff, $recordedCutoff,
        );
    }

    private function resolve(callable $matches, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, ?DateTimeImmutable $recordedCutoff): ?InstrumentVersion
    {
        // Candidate identities may be indexed by ANY matching historical alias.
        // Select the latest eligible revision first; only then test the alias/status.
        // Filtering the history first would resurrect retired tickers or delisted instruments.
        $candidateIds = $matches(DB::table(self::TABLE))->select('instrument_id');
        $latest = $this->eligible($effectiveCutoff, $knowledgeCutoff, $recordedCutoff)
            ->whereIn('instrument_id', $candidateIds)
            ->selectRaw('DISTINCT ON (instrument_id) *')
            ->orderBy('instrument_id')->orderByDesc('effective_at')->orderByDesc('version');
        $rows = $matches(DB::query()->fromSub($latest, 'current_catalog'))
            ->where('status', 'active')->limit(2)->get();
        if ($rows->count() > 1) {
            throw new DomainException('Ambiguous instrument identifier at requested cutoffs.');
        }

        return $rows->isEmpty() ? null : $this->hydrate($rows->first());
    }

    private function eligible(DateTimeImmutable $effective, DateTimeImmutable $known, ?DateTimeImmutable $recorded): Builder
    {
        $query = DB::table(self::TABLE)->where('effective_at', '<=', $this->timestamp($effective))
            ->where('known_at', '<=', $this->timestamp($known));
        if ($recorded !== null) {
            $query->where('recorded_at', '<=', $this->timestamp($recorded));
        }

        return $query;
    }

    private function hydrate(stdClass $row): InstrumentVersion
    {
        return new InstrumentVersion(
            $row->instrument_id, (int) $row->version, $row->asset_class, $row->currency,
            $row->market, $row->ticker, json_decode($row->external_identifiers, true, 512, JSON_THROW_ON_ERROR),
            $row->status, new DateTimeImmutable($row->effective_at), new DateTimeImmutable($row->known_at), $row->source,
            InstrumentMetadata::fromStorage((array) $row),
        );
    }

    /** Canonical strict comparison: numeric-looking aliases must not compare loosely. */
    private function revisionPayload(InstrumentVersion $metadata): array
    {
        $aliases = $metadata->externalIdentifiers;
        ksort($aliases, SORT_STRING);
        $utc = new \DateTimeZone('UTC');

        return [
            $metadata->instrumentId, $metadata->version, $metadata->assetClass, $metadata->currency,
            $metadata->market, $metadata->ticker, $aliases, $metadata->status,
            $this->timestamp($metadata->effectiveAt->setTimezone($utc)),
            $this->timestamp($metadata->knownAt->setTimezone($utc)), $metadata->source,
            $metadata->metadata->storage(),
        ];
    }

    private function timestamp(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s.uP');
    }
}
