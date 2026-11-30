<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Encryption\DecryptException;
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
                $this->authenticate($prior, $key);
                return ['stream_id' => $id, 'revision_id' => $prior->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $revisions)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $revision = (string) Str::uuid();
            $record = ['id' => $revision, 'stream_id' => $id, 'version' => $version,
                'rate' => $rate, 'state' => $state, 'known_at' => now()->format('Y-m-d H:i:s.uP'),
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason)];
            $record['encrypted_binding'] = Crypt::encryptString($this->binding((object) $record, $key));
            DB::table('fx_evidence_revisions')->insert($record);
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
                'r.stream_id', 'r.payload_digest', 'r.encrypted_reason', 'r.encrypted_binding',
            ]);
        if ($row === null || $row->id !== strtolower($revisionId)) {
            return null;
        }
        $integrity = $this->authenticate($row, ['user_id' => $owner->getKey(), 'source_id' => $row->source_id,
            'base_currency' => $base, 'quote_currency' => $quote, 'effective_on' => $row->effective_on]);
        $age = DateRange::date($row->effective_on)->diff($asOf)->days;
        return ['revision_id' => $row->id, 'source_id' => $row->source_id, 'version' => (int) $row->version,
            'base_currency' => $base, 'quote_currency' => $quote, 'rate' => $row->rate, 'state' => $row->state,
            'effective_on' => $row->effective_on, 'known_at' => $row->known_at, 'verified_at' => null,
            'age_days' => $age, 'max_age_days' => $maxAgeDays, 'freshness' => $age <= $maxAgeDays ? 'fresh' : 'stale',
            'provenance' => 'declared', 'qualified' => false, 'evidence_integrity' => $integrity];
    }

    /** Authenticate the original command and, for new evidence, its exact scope. */
    private function authenticate(object $row, array $scope): string
    {
        try {
            $reason = Crypt::decryptString($row->encrypted_reason);
            $digest = hash('sha256', json_encode([$row->rate, $row->state, $reason], JSON_THROW_ON_ERROR));
            if (! hash_equals($row->payload_digest, $digest)) {
                $this->fail();
            }
            if ($row->encrypted_binding === null) {
                // Older receipts did not cryptographically bind scope. Do not invent it.
                return 'legacy_command_digest';
            }
            if (! hash_equals($this->binding($row, $scope), Crypt::decryptString($row->encrypted_binding))) {
                $this->fail();
            }
            return 'authenticated_revision_binding';
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
    }

    private function binding(object $row, array $scope): string
    {
        $scope['user_id'] = (int) $scope['user_id'];
        ksort($scope, SORT_STRING);
        return json_encode([
            'format_version' => 1, 'scope' => $scope,
            'revision_id' => $row->id, 'stream_id' => $row->stream_id, 'version' => (int) $row->version,
            'known_at' => (new DateTimeImmutable($row->known_at))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP'),
            'rate' => $row->rate, 'state' => $row->state, 'payload_digest' => $row->payload_digest,
        ], JSON_THROW_ON_ERROR);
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
