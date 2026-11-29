<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Bounded current evidence projection. Not a ledger, historical snapshot or API response. */
final class CanonicalStatementMovements
{
    public const MAX_RECORDS = 10000;

    public function forOwner(User $owner, ?string $assetId = null): array
    {
        if ($assetId !== null) {
            Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();
        }
        // Single SELECT gives coherent source revision, review and row index visibility.
        $query = DB::table('statement_imports as i')
            ->join('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
            ->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->join('document_reviews as v', 'v.document_extraction_id', '=', 'e.id')
            ->leftJoin('statement_import_rows as r', 'r.statement_import_id', '=', 'i.id')
            ->leftJoin('statement_overlap_reviews as o', 'o.statement_import_id', '=', 'i.id')
            ->leftJoin('statement_overlap_lineage as l', function ($join) {
                $join->on('l.source_row_id', '=', 'r.id')->on('l.review_id', '=', 'o.id');
            })
            ->where('i.user_id', $owner->getKey())->where('d.user_id', $owner->getKey())
            ->whereColumn('e.financial_document_id', 'd.id')->whereColumn('e.revision', 'd.revision')
            ->where('d.status', 'validated')->where('d.validation_status', 'validated')->where('v.decision', 'confirm');
        if ($assetId !== null) {
            $query->where('i.asset_id', $assetId);
        }
        $records = $query->orderBy('i.id')->orderBy('r.id')->limit(self::MAX_RECORDS + 1)->get([
            'i.id as import_id', 'i.document_extraction_id', 'i.asset_id', 'i.currency', 'i.currency_scale', 'i.period_start', 'i.period_end',
            'i.status', 'i.row_count', 'r.id as row_id', 'r.booking_date', 'r.amount_minor', 'r.encrypted_evidence',
            'o.lineage_recorded_at', 'o.encrypted_decisions', 'o.payload_digest', 'l.source_row_id as linked_source_id', 'l.target_row_id',
        ]);
        if ($records->count() > self::MAX_RECORDS) {
            throw ValidationException::withMessages(['statements' => 'Current evidence scope exceeds the supported projection limit.']);
        }

        $imports = $originals = $movements = $unresolved = [];
        foreach ($records->groupBy('import_id') as $id => $group) {
            $batch = $group->first();
            $rows = $group->filter(fn ($row) => $row->row_id !== null)->values();
            $imports[$id] = ['asset_id' => $batch->asset_id, 'period_start' => $batch->period_start,
                'period_end' => $batch->period_end, 'status' => $batch->status, 'document_extraction_id' => $batch->document_extraction_id];
            if ($rows->count() !== (int) $batch->row_count) {
                $unresolved[] = $id;
                continue;
            }
            if ($batch->status === 'staged') {
                foreach ($rows as $row) {
                    $originals[$row->row_id] = $row;
                    $movements[$row->row_id] = $this->movement($row);
                }
            }
        }

        foreach ($records->groupBy('import_id') as $id => $group) {
            $batch = $group->first();
            if ($batch->status === 'staged' || in_array($id, $unresolved, true)) {
                continue;
            }
            $rows = $group->filter(fn ($row) => $row->row_id !== null)->values();
            if ($batch->status !== 'requires_review' || $batch->lineage_recorded_at === null) {
                $unresolved[] = $id;
                continue;
            }

            // Validate every row before publishing any movement from the reviewed batch.
            $valid = true;
            $usedTargets = [];
            $index = [];
            foreach ($rows as $row) {
                if ($row->linked_source_id !== $row->row_id) {
                    $valid = false;
                    break;
                }
                $index[$row->row_id] = $row->target_row_id;
                if ($row->target_row_id === null) {
                    continue;
                }
                $target = $originals[$row->target_row_id] ?? null;
                if ($target === null || isset($usedTargets[$target->row_id])
                    || $target->asset_id !== $row->asset_id || $target->currency !== $row->currency
                    || (int) $target->currency_scale !== (int) $row->currency_scale
                    || $target->booking_date !== $row->booking_date || (int) $target->amount_minor !== (int) $row->amount_minor) {
                    $valid = false;
                    break;
                }
                $usedTargets[$target->row_id] = true;
            }
            if (! $valid || ! (new StatementLineageIntegrity())->matches(
                (string) $batch->encrypted_decisions, (string) $batch->payload_digest, $index
            )) {
                $unresolved[] = $id;
                continue;
            }
            foreach ($rows as $row) {
                if ($row->target_row_id === null) {
                    $movements[$row->row_id] = $this->movement($row);
                } else {
                    $movements[$row->target_row_id]['source_ids'][] = $row->row_id;
                    $movements[$row->target_row_id]['source_evidence'][$row->row_id] = $row->encrypted_evidence;
                }
            }
        }

        ksort($movements, SORT_STRING);
        sort($unresolved, SORT_STRING);
        foreach ($movements as &$movement) {
            sort($movement['source_ids'], SORT_STRING);
        }
        unset($movement);

        return ['imports' => $imports, 'movements' => $movements, 'unresolved_import_ids' => $unresolved];
    }

    private function movement(object $row): array
    {
        return [
            'id' => $row->row_id, 'asset_id' => $row->asset_id, 'booking_date' => $row->booking_date,
            'amount_minor' => (int) $row->amount_minor, 'currency' => $row->currency,
            'currency_scale' => (int) $row->currency_scale, 'encrypted_evidence' => $row->encrypted_evidence,
            'source_ids' => [$row->row_id],
            'source_evidence' => [$row->row_id => $row->encrypted_evidence],
        ];
    }
}
