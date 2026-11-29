<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Current linked evidence only; not a historical snapshot or ledger completeness. */
final class CurrentStatementCoverage
{
    public function __construct(private StatementCoverageService $kernel = new StatementCoverageService()) {}

    public function forAccount(User $owner, string $assetId, DateRange $range): array
    {
        if (! Str::isUuid($assetId)) {
            throw ValidationException::withMessages(['asset_id' => 'Invalid account identifier.']);
        }
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();

        // One statement provides a coherent current revision snapshot.
        $rows = DB::table('statement_imports as i')
            ->join('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
            ->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->join('document_reviews as r', 'r.document_extraction_id', '=', 'e.id')
            ->where('i.user_id', $owner->getKey())->where('i.asset_id', $assetId)
            ->where('d.user_id', $owner->getKey())->whereColumn('e.financial_document_id', 'd.id')
            ->whereColumn('e.revision', 'd.revision')->where('d.status', 'validated')
            ->where('d.validation_status', 'validated')->where('r.decision', 'confirm')
            ->where('i.period_start', '<=', $range->end)->where('i.period_end', '>=', $range->start)
            ->orderBy('i.period_start')->orderBy('i.id')
            ->limit(10001)->get(['i.period_start', 'i.period_end', 'i.status']);
        if ($rows->count() > 10000) {
            throw ValidationException::withMessages(['period' => 'Narrow the requested coverage interval.']);
        }

        $sources = $staged = $review = [];
        foreach ($rows as $row) {
            $interval = new DateRange($row->period_start, $row->period_end);
            $sources[] = $interval;
            if ($row->status === 'staged') {
                $staged[] = $interval;
            } else {
                $review[] = $interval;
            }
        }

        return [
            'basis' => 'current_linked_evidence',
            'requested' => $range,
            'source' => $this->kernel->calculate($range, $sources),
            'staged' => $this->kernel->calculate($range, $staged),
            'review_required' => $this->kernel->calculate($range, $review),
            'posted' => null,
        ];
    }
}
