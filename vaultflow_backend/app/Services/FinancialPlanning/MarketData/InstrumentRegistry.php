<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * Bounded, deterministic catalog projection for an explicitly supplied history.
 * No database, user positions, provider trust, or market-data ownership.
 * Persistent catalog ingestion must enforce the same version invariants.
 */
final class InstrumentRegistry
{
    private const MAX_VERSIONS = 10000;

    /** @var array<string, list<InstrumentVersion>> */
    private array $history = [];

    private int $count = 0;

    public function append(InstrumentVersion $metadata): void
    {
        $key = 'instrument:'.$metadata->instrumentId;
        $versions = $this->history[$key] ?? [];
        $prior = $versions === [] ? null : $versions[array_key_last($versions)];

        if ($metadata->version !== ($prior === null ? 1 : $prior->version + 1)
            || ($prior !== null && $metadata->knownAt < $prior->knownAt)) {
            throw new InvalidArgumentException('Instrument history must have consecutive versions and nondecreasing knowledge time.');
        }
        if ($this->count >= self::MAX_VERSIONS) {
            throw new DomainException('Instrument catalog projection capacity exceeded.');
        }
        $this->history[$key][] = $metadata;
        $this->count++;
    }

    /** A later-known correction to the same effective instant supersedes it only after its knowledge cutoff. */
    public function asOf(string $instrumentId, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): ?InstrumentVersion
    {
        $selected = null;
        foreach ($this->history['instrument:'.$instrumentId] ?? [] as $metadata) {
            if ($metadata->effectiveAt > $effectiveCutoff || $metadata->knownAt > $knowledgeCutoff) {
                continue;
            }
            if ($selected === null || $metadata->effectiveAt > $selected->effectiveAt
                || ($metadata->effectiveAt == $selected->effectiveAt && $metadata->version > $selected->version)) {
                $selected = $metadata;
            }
        }

        return $selected;
    }

    /** Tickers are exact, market-scoped aliases, never globally unique identifiers. */
    public function resolveTicker(string $market, string $ticker, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): ?InstrumentVersion
    {
        return $this->resolve(
            static fn (InstrumentVersion $metadata): bool => $metadata->market === $market && $metadata->ticker === $ticker,
            $effectiveCutoff, $knowledgeCutoff,
        );
    }

    /** Provider identifiers are exact within their explicit namespace, not across providers. */
    public function resolveExternal(string $scheme, string $identifier, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): ?InstrumentVersion
    {
        return $this->resolve(
            static fn (InstrumentVersion $metadata): bool => ($metadata->externalIdentifiers[$scheme] ?? null) === $identifier,
            $effectiveCutoff, $knowledgeCutoff,
        );
    }

    private function resolve(callable $matches, DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): ?InstrumentVersion
    {
        $selected = null;
        foreach ($this->history as $versions) {
            $candidate = $this->asOf($versions[0]->instrumentId, $effectiveCutoff, $knowledgeCutoff);
            if ($candidate === null || $candidate->status !== 'active' || ! $matches($candidate)) {
                continue;
            }
            if ($selected !== null) {
                throw new DomainException('Ambiguous instrument identifier at requested cutoffs.');
            }
            $selected = $candidate;
        }

        return $selected;
    }
}
