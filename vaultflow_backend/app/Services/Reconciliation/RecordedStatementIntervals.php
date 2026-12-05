<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Internal inventory of retained import intervals at a recorded-time cutoff.
 * Not historical source qualification, commit visibility, or ledger coverage.
 */
final class RecordedStatementIntervals
{
    private const MAX_IMPORTS = 10000;

    public function __construct(private StatementCoverageService $kernel = new StatementCoverageService()) {}

    public function forAccount(User $owner, string $assetId, DateRange $range, string $asOf): array
    {
        if (! Str::isUuid($assetId)) {
            throw ValidationException::withMessages(['asset_id' => 'Invalid account identifier.']);
        }
        $assetId = strtolower($assetId);
        $cutoff = $this->cutoff($asOf);
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();

        // Do not consult today's mutable document status, or infer validity
        // from the latest extraction or review. Only retained import metadata.
        $imports = DB::table('statement_imports as i')
            ->join('assets as a', function ($join) {
                $join->on('a.id', '=', 'i.asset_id')->on('a.user_id', '=', 'i.user_id');
            })
            ->where('i.user_id', $owner->getKey())->where('i.asset_id', $assetId)
            ->where('i.known_at', '<=', $cutoff->format('Y-m-d H:i:sP'))
            ->where('i.period_start', '<=', $range->end)->where('i.period_end', '>=', $range->start)
            ->orderBy('i.id')->limit(self::MAX_IMPORTS + 1)
            ->get(['i.id', 'i.period_start', 'i.period_end']);
        if ($imports->count() > self::MAX_IMPORTS) {
            throw ValidationException::withMessages(['statements' => 'Recorded import scope exceeds the supported limit.']);
        }
        $intervals = $imports->map(static fn ($row) => new DateRange($row->period_start, $row->period_end))->all();

        return [
            'basis' => 'retained_import_recorded_time_inventory',
            'as_of' => $cutoff->format('Y-m-d\TH:i:sP'),
            'requested' => $range,
            'recorded_import_ids' => $imports->pluck('id')->all(),
            // These are intervals of recorded receipts, not proof of qualified
            // coverage or proof that no other imports existed at that instant.
            'recorded_interval_union' => $this->kernel->calculate($range, $intervals),
            'source_validity_as_of' => null,
            'source_coverage_as_of' => null,
            'resolved_coverage_as_of' => null,
            'posted_coverage_as_of' => null,
        ];
    }

    private function cutoff(string $value): CarbonImmutable
    {
        // Explicit calendar time and UTC offset, second precision matching
        // the stored import timestamp. No inferred local timezone.
        if (! preg_match('/^[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))$/D', $value)) {
            $this->fail();
        }
        $normalized = str_ends_with($value, 'Z') ? substr($value, 0, -1).'+00:00' : $value;
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $normalized);
        if ($parsed === false || $parsed->format('Y-m-d\TH:i:sP') !== $normalized) {
            $this->fail();
        }
        $cutoff = CarbonImmutable::instance($parsed)->utc();
        if ($cutoff->greaterThan(now()) || ! preg_match('/^[1-9]\d{3}$/D', $cutoff->format('Y'))) {
            $this->fail();
        }

        return $cutoff;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['as_of' => 'A valid past or current offset-aware timestamp is required.']);
    }
}
