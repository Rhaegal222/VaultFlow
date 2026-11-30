<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Historical impact inventory, not canonical identity or transfer validity. */
final class StatementRevisionDependencies
{
    private const LIMIT = 10000;

    /** @return list<string> */
    public function documentScope(User $owner): array
    {
        $ids = DB::table('statement_imports')->where('user_id', $owner->getKey())
            ->distinct()->orderBy('financial_document_id')->limit(self::LIMIT + 1)->pluck('financial_document_id')->all();
        if (count($ids) > self::LIMIT) {
            throw ValidationException::withMessages(['revision' => 'Historical document scope exceeds the supported limit.']);
        }
        return $ids;
    }

    /** Caller holds all imported document locks and the owner lock. */
    public function inspect(User $owner, string $documentId): array
    {
        $ownerId = $owner->getKey();
        $batches = DB::table('statement_imports as i')->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->join('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
            ->where('i.user_id', $ownerId)->where('d.user_id', $ownerId)
            ->orderBy('i.id')->limit(self::LIMIT + 1)->get(['i.*', 'e.revision', 'd.revision as current_revision',
                'd.status as document_status', 'd.validation_status'])->keyBy('id');
        if ($batches->count() > self::LIMIT) {
            return $this->unresolved('batch_scope_exceeded');
        }
        $rows = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('i.user_id', $ownerId)->orderBy('r.id')->limit(self::LIMIT + 1)
            ->get(['r.id', 'r.statement_import_id', 'r.booking_date', 'r.amount_minor'])->keyBy('id');
        if ($rows->count() > self::LIMIT) {
            return $this->unresolved('row_scope_exceeded');
        }
        $byBatch = $rows->groupBy('statement_import_id');
        $reviews = DB::table('statement_overlap_reviews as o')->join('statement_imports as i', 'i.id', '=', 'o.statement_import_id')
            ->where('i.user_id', $ownerId)->limit(self::LIMIT + 1)->get(['o.*'])->keyBy('statement_import_id');
        $edges = DB::table('statement_overlap_lineage as l')->join('statement_imports as i', 'i.id', '=', 'l.statement_import_id')
            ->where('i.user_id', $ownerId)->limit(self::LIMIT + 1)->get(['l.*']);
        if ($reviews->count() > self::LIMIT || $edges->count() > self::LIMIT) {
            return $this->unresolved('overlap_scope_exceeded');
        }

        // Traverse conservatively at whole-import granularity: a review is an
        // atomic mapping of a complete batch, not independent mutable aliases.
        $adjacency = $indices = $invalid = [];
        foreach ($edges as $edge) {
            $source = $rows->get($edge->source_row_id);
            $batch = $batches->get($edge->statement_import_id);
            $review = $reviews->get($edge->statement_import_id);
            if ($source === null || $batch === null || $review === null
                || $source->statement_import_id !== $batch->id || $review->id !== $edge->review_id
                || array_key_exists($edge->source_row_id, $indices[$batch->id] ?? [])) {
                return $this->unresolved('invalid_overlap_index');
            }
            $indices[$batch->id][$source->id] = $edge->target_row_id;
            if ($edge->target_row_id === null) {
                continue;
            }
            $target = $rows->get($edge->target_row_id);
            $targetBatch = $target === null ? null : $batches->get($target->statement_import_id);
            if ($targetBatch === null || $targetBatch->id === $batch->id
                || $targetBatch->asset_id !== $batch->asset_id || $targetBatch->currency !== $batch->currency
                || (int) $targetBatch->currency_scale !== (int) $batch->currency_scale
                || $target->booking_date !== $source->booking_date || (int) $target->amount_minor !== (int) $source->amount_minor) {
                return $this->unresolved('invalid_overlap_endpoint');
            }
            $adjacency[$batch->id][$targetBatch->id] = true;
            $adjacency[$targetBatch->id][$batch->id] = true;
        }
        foreach ($reviews as $id => $review) {
            $batch = $batches->get($id);
            $index = $indices[$id] ?? [];
            if ($batch === null || $review->lineage_recorded_at === null
                || count($index) !== (int) $batch->row_count
                || ! (new StatementLineageIntegrity())->matches($review->encrypted_decisions, $review->payload_digest, $index)) {
                $invalid[$id] = true;
            }
        }
        // Unindexed or invalid review anywhere in this bounded owner scope may
        // conceal an inbound dependency. Do not claim a complete graph.
        if ($invalid !== []) {
            return $this->unresolved('unverified_overlap_review');
        }
        $seeds = $batches->filter(fn ($batch) => $batch->financial_document_id === $documentId);
        if ($seeds->isEmpty()) {
            return $this->unresolved('missing_revision_chain');
        }
        $visited = array_fill_keys($seeds->keys()->all(), true);
        $queue = new \SplQueue();
        foreach (array_keys($visited) as $id) {
            $queue->enqueue($id);
        }
        while (! $queue->isEmpty()) {
            $id = $queue->dequeue();
            foreach ($adjacency[$id] ?? [] as $neighbor => $_) {
                if (! isset($visited[$neighbor])) {
                    $visited[$neighbor] = true;
                    $queue->enqueue($neighbor);
                }
            }
        }
        $affectedRows = [];
        $stale = 0;
        foreach (array_keys($visited) as $id) {
            $batch = $batches->get($id);
            $members = $byBatch->get($id, collect());
            if ($members->count() !== (int) $batch->row_count) {
                return $this->unresolved('incomplete_import_rows');
            }
            foreach ($members as $row) {
                $affectedRows[$row->id] = true;
            }
            if ((int) $batch->revision !== (int) $batch->current_revision
                || $batch->document_status !== 'validated' || $batch->validation_status !== 'validated') {
                $stale++;
            }
        }
        $chain = $seeds->sortBy('revision')->values();
        $reviewed = DB::table('statement_revision_reviews')->where('user_id', $ownerId)
            ->whereIn('current_import_id', $seeds->keys()->all())->pluck('previous_import_id', 'current_import_id');
        $unreviewed = 0;
        for ($i = 1; $i < $chain->count(); $i++) {
            if ($reviewed->get($chain[$i]->id) !== $chain[$i - 1]->id
                || (int) $chain[$i]->revision !== (int) $chain[$i - 1]->revision + 1) {
                $unreviewed++;
            }
        }
        // Historical decisions are references only: no revalidation of the
        // original decision snapshot, release of active legs or P3 postings.
        $counts = [];
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            $pairs = DB::table($table)->where('user_id', $ownerId)->limit(self::LIMIT + 1)
                ->get(['id', 'outflow_row_id', 'inflow_row_id']);
            if ($pairs->count() > self::LIMIT) {
                return $this->unresolved('transfer_scope_exceeded');
            }
            $counts[$table] = $pairs->filter(fn ($pair) => isset($affectedRows[$pair->outflow_row_id])
                || isset($affectedRows[$pair->inflow_row_id]))->count();
        }
        return [
            'status' => 'inspected',
            'basis' => 'historical_batch_dependency_inventory',
            'revision_imports' => $seeds->count(),
            'unreviewed_prior_revisions' => $unreviewed,
            'affected_imports' => count($visited),
            'affected_rows' => count($affectedRows),
            'stale_imports' => $stale,
            'historical_transfer_pairs' => $counts['staged_transfer_reconciliations'],
            'historical_transfer_rejections' => $counts['staged_transfer_rejections'],
            'posting_consumption' => null,
            'activation_authority' => false,
        ];
    }

    private function unresolved(string $reason): array
    {
        return ['status' => 'unresolved', 'reason' => $reason, 'activation_authority' => false];
    }
}
