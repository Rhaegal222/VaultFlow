<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        return $this->project($owner, $assetId === null ? null : [$assetId]);
    }

    /** Explicit nonempty required-account scope, never an implicit owner-wide fallback. */
    public function forAccounts(User $owner, array $assetIds): array
    {
        if (! array_is_list($assetIds) || $assetIds === [] || count($assetIds) > 100) {
            $this->invalidAccounts();
        }
        foreach ($assetIds as $id) {
            if (! is_string($id) || ! Str::isUuid($id)) {
                $this->invalidAccounts();
            }
        }
        $ids = array_map('strtolower', $assetIds);
        if (count(array_unique($ids)) !== count($ids)) {
            $this->invalidAccounts();
        }
        sort($ids, SORT_STRING);
        $owned = Asset::query()->where('user_id', $owner->getKey())->whereIn('id', $ids)->pluck('id')->all();
        sort($owned, SORT_STRING);
        if ($owned !== $ids) {
            $this->invalidAccounts();
        }

        return $this->project($owner, $ids);
    }

    private function invalidAccounts(): never
    {
        throw ValidationException::withMessages(['accounts' => 'A bounded unique set of owned account identifiers is required.']);
    }

    /** @param list<string>|null $assetIds */
    private function project(User $owner, ?array $assetIds): array
    {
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
        if ($assetIds !== null) {
            // Scope before the global projection bound. Keep all dates for
            // selected accounts: lineage may depend on earlier intervals.
            $query->whereIn('i.asset_id', $assetIds);
        }
        $records = $query->orderBy('i.id')->orderBy('r.id')->limit(self::MAX_RECORDS + 1)->get([
            'i.id as import_id', 'i.document_extraction_id', 'i.asset_id', 'i.currency', 'i.currency_scale', 'i.period_start', 'i.period_end',
            'i.status', 'i.row_count', 'r.id as row_id', 'r.booking_date', 'r.amount_minor', 'r.encrypted_evidence',
            DB::raw("EXISTS (SELECT 1 FROM statement_imports p JOIN document_extractions pe ON pe.id = p.document_extraction_id
                WHERE p.user_id = i.user_id AND p.financial_document_id = i.financial_document_id
                AND pe.revision < e.revision) AS requires_revision_review"),
            'o.lineage_recorded_at', 'o.encrypted_decisions', 'o.payload_digest', 'l.source_row_id as linked_source_id', 'l.target_row_id',
        ]);
        if ($records->count() > self::MAX_RECORDS) {
            throw ValidationException::withMessages(['statements' => 'Current evidence scope exceeds the supported projection limit.']);
        }

        $imports = $allRows = $movements = $unresolved = $roots = $resolved = $pending = [];
        $groups = $records->groupBy('import_id');
        foreach ($groups as $id => $group) {
            $batch = $group->first();
            $rows = $group->filter(fn ($row) => $row->row_id !== null)->values();
            $imports[$id] = ['asset_id' => $batch->asset_id, 'period_start' => $batch->period_start,
                'period_end' => $batch->period_end, 'status' => $batch->status, 'document_extraction_id' => $batch->document_extraction_id,
                'requires_revision_review' => (bool) $batch->requires_revision_review];
            foreach ($rows as $row) {
                $allRows[$row->row_id] = $row;
            }
            if ($batch->requires_revision_review || $rows->count() !== (int) $batch->row_count) {
                $unresolved[$id] = true;
                continue;
            }
            if ($batch->status === 'staged') {
                foreach ($rows as $row) {
                    $roots[$row->row_id] = $row->row_id;
                    $movements[$row->row_id] = $this->movement($row);
                }
                $resolved[$id] = true;
            } elseif ($batch->status === 'requires_review' && $batch->lineage_recorded_at !== null) {
                $pending[$id] = ['batch' => $batch, 'rows' => $rows];
            } else {
                $unresolved[$id] = true;
            }
        }

        // Validate every exact edge first, then resolve whole batches in dependency
        // order. No date/amount-based inference and no partial publication.
        $dependents = $remaining = [];
        foreach ($pending as $id => $entry) {
            $index = $dependencies = [];
            $valid = true;
            foreach ($entry['rows'] as $row) {
                if ($row->linked_source_id !== $row->row_id) {
                    $valid = false;
                    break;
                }
                $index[$row->row_id] = $row->target_row_id;
                if ($row->target_row_id === null) {
                    continue;
                }
                $target = $allRows[$row->target_row_id] ?? null;
                if ($target === null || $target->import_id === $id
                    || $target->asset_id !== $row->asset_id || $target->currency !== $row->currency
                    || (int) $target->currency_scale !== (int) $row->currency_scale
                    || $target->booking_date !== $row->booking_date || (int) $target->amount_minor !== (int) $row->amount_minor) {
                    $valid = false;
                    break;
                }
                if (! isset($resolved[$target->import_id])) {
                    $dependencies[$target->import_id] = true;
                }
            }
            $batch = $entry['batch'];
            if (! $valid || ! (new StatementLineageIntegrity())->matches(
                (string) $batch->encrypted_decisions, (string) $batch->payload_digest, $index
            )) {
                $unresolved[$id] = true;
                continue;
            }
            $remaining[$id] = count($dependencies);
            foreach ($dependencies as $dependency => $_) {
                $dependents[$dependency][] = $id;
            }
        }
        $ready = new \SplQueue();
        foreach ($remaining as $id => $count) {
            if ($count === 0) {
                $ready->enqueue($id);
            }
        }
        while (! $ready->isEmpty()) {
            $id = $ready->dequeue();
            $rows = $pending[$id]['rows'];
            $seen = [];
            $valid = true;
            foreach ($rows as $row) {
                $root = $row->target_row_id === null ? $row->row_id : ($roots[$row->target_row_id] ?? null);
                if ($root === null || isset($seen[$root])) {
                    $valid = false;
                    break;
                }
                $seen[$root] = true;
            }
            if (! $valid) {
                $unresolved[$id] = true;
                continue;
            }
            foreach ($rows as $row) {
                $root = $row->target_row_id === null ? $row->row_id : $roots[$row->target_row_id];
                $roots[$row->row_id] = $root;
                if ($row->target_row_id === null) {
                    $movements[$root] = $this->movement($row);
                } else {
                    $movements[$root]['source_ids'][] = $row->row_id;
                    $movements[$root]['source_evidence'][$row->row_id] = $row->encrypted_evidence;
                }
            }
            $resolved[$id] = true;
            foreach ($dependents[$id] ?? [] as $dependent) {
                if (--$remaining[$dependent] === 0) {
                    $ready->enqueue($dependent);
                }
            }
        }
        // Cycles, missing/invalid ancestors and their descendants never become ready.
        foreach ($pending as $id => $_) {
            if (! isset($resolved[$id])) {
                $unresolved[$id] = true;
            }
        }
        $unresolved = array_keys($unresolved);
        ksort($movements, SORT_STRING);
        sort($unresolved, SORT_STRING);
        foreach ($movements as &$movement) {
            sort($movement['source_ids'], SORT_STRING);
            ksort($movement['source_evidence'], SORT_STRING);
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
