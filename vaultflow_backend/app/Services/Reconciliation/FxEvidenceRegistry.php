<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Declared directional rates only: quote units per one base unit. */
final class FxEvidenceRegistry
{
    public function record(User $owner, string $sourceId, string $base, string $quote, string $effectiveOn,
        ?string $rate, int $expectedVersion, string $reason, bool $withdraw = false): array
    {
        $this->pair($base, $quote);
        DateRange::date($effectiveOn);
        if (! Str::isUuid($sourceId) || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || trim($reason) === '' || mb_strlen($reason) > 1000
            || ($withdraw && ($rate !== null || $expectedVersion === 0))) {
            $this->fail();
        }
        if ($rate !== null) {
            if (! preg_match('/^(0|[1-9][0-9]{0,29})(?:[.]([0-9]{1,18}))?$/D', $rate, $m)) {
                $this->fail();
            }
            $fraction = rtrim($m[2] ?? '', '0');
            $rate = $m[1].($fraction === '' ? '' : '.'.$fraction);
            if ($rate === '0') {
                $this->fail();
            }
        }
        $reason = trim($reason);
        $state = $withdraw ? 'withdrawn' : 'recorded';
        $digest = hash('sha256', json_encode([$rate, $state, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $sourceId, $base, $quote, $effectiveOn, $rate, $expectedVersion, $reason, $state, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $key = ['user_id' => $owner->getKey(), 'source_id' => strtolower($sourceId), 'base_currency' => $base,
                'quote_currency' => $quote, 'effective_on' => $effectiveOn];
            $stream = DB::table('fx_evidence_streams')->where($key)->first();
            if ($stream === null) {
                if ($expectedVersion !== 0) {
                    $this->fail();
                }
                $id = (string) Str::uuid();
                DB::table('fx_evidence_streams')->insert(['id' => $id] + $key);
            } else {
                $id = $stream->id;
            }
            $revisions = DB::table('fx_evidence_revisions')->where('stream_id', $id);
            $version = $expectedVersion + 1;
            $prior = (clone $revisions)->where('version', $version)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                return ['stream_id' => $id, 'revision_id' => $prior->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $revisions)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $revision = (string) Str::uuid();
            DB::table('fx_evidence_revisions')->insert(['id' => $revision, 'stream_id' => $id, 'version' => $version,
                'rate' => $rate, 'state' => $state, 'known_at' => now()->format('Y-m-d H:i:s.uP'),
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason)]);
            return ['stream_id' => $id, 'revision_id' => $revision, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    public function resolve(User $owner, string $base, string $quote, string $revisionId, string $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, int $maxAgeDays): ?array
    {
        $this->pair($base, $quote);
        $asOf = DateRange::date($effectiveCutoff);
        if (! Str::isUuid($revisionId) || $maxAgeDays < 0 || $maxAgeDays > 36500) {
            $this->fail();
        }
        // Single statement: select the latest known effective revision for the requested
        // source, then require exactly the explicitly supplied revision ID.
        $scope = DB::table('fx_evidence_streams as s')->join('fx_evidence_revisions as r', 'r.stream_id', '=', 's.id')
            ->where('s.user_id', $owner->getKey())->where('s.base_currency', $base)->where('s.quote_currency', $quote);
        $source = (clone $scope)->where('r.id', $revisionId)->select('s.source_id');
        $row = (clone $scope)->whereIn('s.source_id', $source)->where('s.effective_on', '<=', $effectiveCutoff)
            ->where('r.known_at', '<=', $knowledgeCutoff->format('Y-m-d H:i:s.uP'))
            ->orderByDesc('s.effective_on')->orderByDesc('r.version')->first([
                's.source_id', 's.effective_on', 'r.id', 'r.rate', 'r.known_at', 'r.state', 'r.version',
            ]);
        if ($row === null || $row->id !== strtolower($revisionId)) {
            return null;
        }
        $age = DateRange::date($row->effective_on)->diff($asOf)->days;
        return ['revision_id' => $row->id, 'source_id' => $row->source_id, 'version' => (int) $row->version,
            'base_currency' => $base, 'quote_currency' => $quote, 'rate' => $row->rate, 'state' => $row->state,
            'effective_on' => $row->effective_on, 'known_at' => $row->known_at, 'verified_at' => null,
            'age_days' => $age, 'max_age_days' => $maxAgeDays, 'freshness' => $age <= $maxAgeDays ? 'fresh' : 'stale',
            'provenance' => 'declared', 'qualified' => false];
    }

    private function pair(string $base, string $quote): void
    {
        if ($base === $quote || ! preg_match('/^[A-Z]{3}$/D', $base) || ! preg_match('/^[A-Z]{3}$/D', $quote)) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['fx' => 'A valid owned directional FX evidence revision is required.']);
    }
}
