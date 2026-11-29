<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Current reviewed document snapshots, not a historical replay or posted balance. */
final class ReviewedStatementBalances
{
    public function currentCandidates(User $owner, string $assetId, string $effectiveCutoff): array
    {
        DateRange::date($effectiveCutoff);
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();
        $rows = DB::table('statement_balance_observations as b')
            ->join('statement_imports as i', 'i.id', '=', 'b.statement_import_id')
            ->join('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
            ->join('document_extractions as e', 'e.id', '=', 'b.document_extraction_id')
            ->join('document_reviews as r', 'r.id', '=', 'b.document_review_id')
            ->where('i.user_id', $owner->getKey())->where('d.user_id', $owner->getKey())
            ->where('i.asset_id', $assetId)->where('i.period_end', '<=', $effectiveCutoff)
            ->whereColumn('b.document_extraction_id', 'i.document_extraction_id')
            ->whereColumn('e.financial_document_id', 'd.id')->whereColumn('e.revision', 'd.revision')
            ->whereColumn('r.document_extraction_id', 'e.id')
            ->where('d.status', 'validated')->where('d.validation_status', 'validated')->where('r.decision', 'confirm')
            ->orderByDesc('i.period_end')->orderByDesc('b.known_at')->orderBy('b.id')->limit(10001)
            ->get(['b.id', 'b.statement_import_id', 'b.document_extraction_id', 'b.document_review_id',
                'b.closing_minor', 'b.known_at', 'i.period_end', 'i.currency', 'i.currency_scale', 'i.status',
                'r.created_at as reviewed_at']);
        if ($rows->count() > 10000) {
            throw ValidationException::withMessages(['observations' => 'Current statement balance scope exceeds the supported limit.']);
        }

        return $rows->map(fn ($row) => [
            'id' => $row->id, 'statement_import_id' => $row->statement_import_id,
            'document_extraction_id' => $row->document_extraction_id, 'document_review_id' => $row->document_review_id,
            'amount_minor' => (int) $row->closing_minor, 'currency' => $row->currency,
            'currency_scale' => (int) $row->currency_scale, 'effective_on' => $row->period_end,
            'known_at' => $row->known_at, 'document_reviewed_at' => $row->reviewed_at,
            'ingestion_status' => $row->status, 'account_binding' => 'owner_declared',
            'provenance' => 'reviewed_statement', 'qualified' => false,
            'basis' => 'current_document_snapshot',
        ])->all();
    }
}
