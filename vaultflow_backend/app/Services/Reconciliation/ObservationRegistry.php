<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Declared asset observations only. Provider/verified ingestion requires a distinct authority. */
final class ObservationRegistry
{
    public function record(User $owner, string $assetId, string $sourceId, string $metric,
        string $provenance, ?string $currency, string $effectiveOn, ?string $value,
        int $expectedVersion, string $reason, bool $withdraw = false): array
    {
        $assetId = $this->uuid($assetId);
        $sourceId = $this->uuid($sourceId);
        DateRange::date($effectiveOn);
        if (! in_array($metric, ['cash_balance', 'quantity', 'quote'], true)
            || ! in_array($provenance, ['manual', 'estimate'], true)
            || ($metric === 'quantity' ? $currency !== null : ! is_string($currency) || ! preg_match('/^[A-Z]{3}$/D', $currency))
            || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || trim($reason) === '' || mb_strlen($reason) > 1000
            || ($withdraw && ($value !== null || $expectedVersion === 0))) {
            $this->fail();
        }
        $unit = $metric === 'quantity' ? 'units' : 'money';
        $value = $value === null ? null : $this->decimal($value);
        if ($metric === 'quote' && $value !== null && str_starts_with($value, '-')) {
            $this->fail();
        }
        $reason = trim($reason);
        $state = $withdraw ? 'withdrawn' : 'recorded';
        $digest = hash('sha256', json_encode([$value, $state, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $assetId, $sourceId, $metric, $provenance, $currency, $effectiveOn, $value, $expectedVersion, $reason, $unit, $state, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->lockForUpdate()->firstOrFail();
            $key = ['user_id' => $owner->getKey(), 'asset_id' => $assetId, 'source_id' => $sourceId,
                'metric' => $metric, 'effective_on' => $effectiveOn];
            $stream = DB::table('observation_streams')->where($key)->first();
            if ($stream === null) {
                if ($expectedVersion !== 0) {
                    $this->fail();
                }
                $id = (string) Str::uuid();
                DB::table('observation_streams')->insert(['id' => $id, 'provenance' => $provenance, 'unit' => $unit, 'currency' => $currency] + $key);
            } else {
                if ($stream->provenance !== $provenance || $stream->currency !== $currency || $stream->unit !== $unit) {
                    $this->fail();
                }
                $id = $stream->id;
            }
            $revisions = DB::table('observation_revisions')->where('stream_id', $id);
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
            DB::table('observation_revisions')->insert([
                'id' => $revision, 'stream_id' => $id, 'version' => $version, 'exact_value' => $value,
                'state' => $state, 'known_at' => now()->format('Y-m-d H:i:s.uP'), 'payload_digest' => $digest,
                'encrypted_reason' => Crypt::encryptString($reason),
            ]);
            return ['stream_id' => $id, 'revision_id' => $revision, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    /** Candidate history, not a financial selection or verification result. */
    public function candidates(User $owner, string $assetId, string $metric, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, bool $includeWithdrawn = false): array
    {
        return $this->queryCandidates($owner, $assetId, $metric, $effectiveCutoff, $knowledgeCutoff, $includeWithdrawn, false, null);
    }

    /** Explicit denomination scope, including null for quantity, applied before the history cap. */
    public function candidatesForCurrency(User $owner, string $assetId, string $metric, ?string $currency, string $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, bool $includeWithdrawn = false): array
    {
        if ($metric === 'quantity' ? $currency !== null : $currency === null || ! preg_match('/^[A-Z]{3}$/D', $currency)) {
            $this->fail();
        }

        return $this->queryCandidates($owner, $assetId, $metric, $effectiveCutoff, $knowledgeCutoff, $includeWithdrawn, true, $currency);
    }

    private function queryCandidates(User $owner, string $assetId, string $metric, string $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, bool $includeWithdrawn, bool $currencyScoped, ?string $currency): array
    {
        $assetId = $this->uuid($assetId);
        DateRange::date($effectiveCutoff);
        if (! in_array($metric, ['cash_balance', 'quantity', 'quote'], true)) {
            $this->fail();
        }
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();
        $ranked = DB::table('observation_streams as s')->join('observation_revisions as r', 'r.stream_id', '=', 's.id')
            ->where('s.user_id', $owner->getKey())->where('s.asset_id', $assetId)->where('s.metric', $metric)
            ->where('s.effective_on', '<=', $effectiveCutoff)->where('r.known_at', '<=', $knowledgeCutoff->format('Y-m-d H:i:s.uP'))
            ->select(['s.id as stream_id', 's.source_id', 's.metric', 's.provenance', 's.unit', 's.currency',
                's.effective_on', 'r.id as revision_id', 'r.version', 'r.exact_value', 'r.state', 'r.known_at'])
            ->selectRaw('row_number() over (partition by s.id order by r.version desc) as revision_rank');
        if ($currencyScoped) {
            $ranked->where('s.currency', $currency);
        }
        $current = DB::query()->fromSub($ranked, 'ranked')->where('revision_rank', 1);
        if (! $includeWithdrawn) {
            $current->where('state', 'recorded');
        }
        $rows = $current->orderByDesc('effective_on')->orderByDesc('known_at')->orderBy('revision_id')->limit(10001)->get();
        if ($rows->count() > 10000) {
            $this->fail();
        }
        return $rows->map(fn ($row) => [
            'stream_id' => $row->stream_id, 'revision_id' => $row->revision_id, 'version' => (int) $row->version,
            'source_id' => $row->source_id, 'metric' => $row->metric, 'provenance' => $row->provenance,
            'unit' => $row->unit, 'currency' => $row->currency, 'effective_on' => $row->effective_on,
            'known_at' => $row->known_at, 'value' => $row->exact_value, 'verified_at' => null, 'state' => $row->state,
        ])->all();
    }

    private function decimal(string $value): string
    {
        if (! preg_match('/^(-?)(0|[1-9][0-9]{0,29})(?:[.]([0-9]{1,18}))?$/D', $value, $m)) {
            $this->fail();
        }
        $fraction = rtrim($m[3] ?? '', '0');
        $magnitude = $m[2].($fraction === '' ? '' : '.'.$fraction);
        return ($magnitude === '0' ? '' : $m[1]).$magnitude;
    }

    private function uuid(string $id): string
    {
        if (! Str::isUuid($id)) {
            $this->fail();
        }
        return strtolower($id);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['observation' => 'A valid owned typed observation and consistent revision are required.']);
    }
}
