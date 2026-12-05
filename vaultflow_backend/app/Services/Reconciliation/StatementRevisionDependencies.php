<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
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

    /** Same owner-wide statement/payroll document union as P3 analytics.
     * Lock scope only: payroll links are not statement graph membership. */
    public function jointDocumentScope(User $owner): array
    {
        $bank = DB::table('statement_imports')->where('user_id', $owner->getKey())->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $owner->getKey())->select('financial_document_id');
        $ids = DB::query()->fromSub($bank->union($payroll), 'sources')
            ->orderBy('financial_document_id')->limit(self::LIMIT + 1)->pluck('financial_document_id')->all();
        if (count($ids) > self::LIMIT) {
            throw ValidationException::withMessages(['revision' => 'Joint historical document scope exceeds the supported limit.']);
        }
        return $ids;
    }

    /** Caller holds all imported document locks and the owner lock. */
    public function inspect(User $owner, string $documentId, bool $includeScope = false): array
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
            ->get(['r.id', 'r.statement_import_id', 'r.booking_date', 'r.value_date', 'r.amount_minor', 'r.encrypted_evidence'])->keyBy('id');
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
        // Add both endpoints of historical decisions, even reversed or rejected.
        // This is a conservative impact graph, not current transfer eligibility.
        $decisions = [];
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            $pairs = DB::table($table)->where('user_id', $ownerId)->limit(self::LIMIT + 1)
                ->get(['id', 'outflow_row_id', 'inflow_row_id', 'evidence_snapshot_digest']);
            if ($pairs->count() > self::LIMIT) {
                return $this->unresolved('transfer_scope_exceeded');
            }
            foreach ($pairs as $pair) {
                $out = $rows->get($pair->outflow_row_id);
                $in = $rows->get($pair->inflow_row_id);
                if ($out === null || $in === null || $out->statement_import_id === $in->statement_import_id) {
                    return $this->unresolved('invalid_transfer_endpoint');
                }
                $adjacency[$out->statement_import_id][$in->statement_import_id] = true;
                $adjacency[$in->statement_import_id][$out->statement_import_id] = true;
                $decisions[$table][] = $pair;
            }
        }
        // Any affected import implicates the full historical chain of that
        // document, including revisions with no separate overlap/transfer edge.
        $chains = $batches->groupBy('financial_document_id');
        foreach ($chains as $chain) {
            $root = $chain->first()->id;
            foreach ($chain as $member) {
                if ($member->id !== $root) {
                    $adjacency[$root][$member->id] = true;
                    $adjacency[$member->id][$root] = true;
                }
            }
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
        // Verify each connected document's complete imported revision chain.
        $reviewed = DB::table('statement_revision_reviews')->where('user_id', $ownerId)
            ->whereIn('current_import_id', array_keys($visited))->limit(self::LIMIT + 1)
            ->get()->keyBy('current_import_id');
        if ($reviewed->count() > self::LIMIT) {
            return $this->unresolved('revision_review_scope_exceeded');
        }
        $unreviewed = $authenticated = $connectedDocuments = 0;
        foreach ($chains as $chain) {
            if (! isset($visited[$chain->first()->id])) {
                continue;
            }
            $connectedDocuments++;
            $chain = $chain->sortBy('revision')->values();
            if ($reviewed->has($chain[0]->id)) {
                return $this->unresolved('invalid_revision_receipt');
            }
            for ($i = 1; $i < $chain->count(); $i++) {
                $current = $chain[$i];
                $previous = $chain[$i - 1];
                $receipt = $reviewed->get($current->id);
                if ($receipt === null) {
                    $unreviewed++;
                    continue;
                }
                if ($receipt->previous_import_id !== $previous->id
                    || ! $this->authenticatesRevision($receipt, $current, $previous,
                        $byBatch->get($current->id, collect())->keyBy('id'),
                        $byBatch->get($previous->id, collect())->keyBy('id'))) {
                    return $this->unresolved('invalid_revision_receipt');
                }
                $authenticated++;
                if ((int) $current->revision !== (int) $previous->revision + 1) {
                    $unreviewed++;
                }
            }
        }
        // Authenticate the original captured decision (not today's policy).
        // Legacy decisions lacking snapshots remain explicitly unresolved.
        $counts = [];
        $captured = $uncaptured = 0;
        $decisionPins = [];
        $sourceIntegrity = new TransferSnapshotSourceIntegrity($rows, $batches);
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            $counts[$table] = 0;
            foreach ($decisions[$table] ?? [] as $pair) {
                if (! isset($affectedRows[$pair->outflow_row_id]) && ! isset($affectedRows[$pair->inflow_row_id])) {
                    continue;
                }
                $counts[$table]++;
                try {
                    $evidence = (new TransferDecisionEvidence())->verifyHistoricalSources($owner, $pair->id, $sourceIntegrity);
                } catch (ValidationException) {
                    return $this->unresolved('invalid_transfer_snapshot');
                }
                if ($evidence['status'] !== 'captured') {
                    $uncaptured++;
                    continue;
                }
                $captured++;
                $decisionPins[$table.':'.$pair->id] = [$pair->outflow_row_id, $pair->inflow_row_id, $pair->evidence_snapshot_digest];
            }
        }
        $result = [
            'status' => $uncaptured === 0 ? 'inspected' : 'unresolved',
            'reason' => $uncaptured === 0 ? null : 'uncaptured_transfer_snapshot',
            'basis' => 'historical_batch_dependency_inventory',
            'revision_imports' => $seeds->count(),
            'connected_documents' => $connectedDocuments,
            'unreviewed_prior_revisions' => $unreviewed,
            'authenticated_revision_receipts' => $authenticated,
            'authenticated_transfer_snapshots' => $captured,
            'uncaptured_transfer_snapshots' => $uncaptured,
            'affected_imports' => count($visited),
            'affected_rows' => count($affectedRows),
            'stale_imports' => $stale,
            'historical_transfer_pairs' => $counts['staged_transfer_reconciliations'],
            'historical_transfer_rejections' => $counts['staged_transfer_rejections'],
            'posting_consumption' => null,
            'activation_authority' => false,
        ];
        // Only a fully inspected bounded historical graph can supply membership.
        // This is not a proof of current economic identity or ledger completeness.
        if ($includeScope) {
            $result['consumption_scope'] = null;
            // A connected document may have a pending or newer unimported
            // revision. Historical membership is still diagnostic, but it
            // cannot be supplied as a consistent current inspection scope.
            $currentScopeAvailable = true;
            foreach ($chains as $chain) {
                if (! isset($visited[$chain->first()->id])) {
                    continue;
                }
                $latest = $chain->sortByDesc('revision')->first();
                if ((int) $latest->revision !== (int) $latest->current_revision
                    || $latest->document_status !== 'validated' || $latest->validation_status !== 'validated') {
                    $currentScopeAvailable = false;
                    break;
                }
            }
            if ($uncaptured === 0 && $unreviewed === 0 && $currentScopeAvailable) {
                $basis = $rowPins = $batchPins = $overlapPins = $revisionPins = [];
                foreach (array_keys($visited) as $id) {
                    $batch = $batches->get($id);
                    $batchPins[$id] = [$batch->financial_document_id, $batch->asset_id,
                        $batch->document_extraction_id, $batch->payload_digest, (int) $batch->revision,
                        (int) $batch->current_revision, $batch->document_status, $batch->validation_status,
                        $batch->currency, (int) $batch->currency_scale, (int) $batch->row_count];
                    foreach ($byBatch->get($id, collect()) as $row) {
                        $basis[$row->id] = [$id, $batch->document_extraction_id];
                        $rowPins[$row->id] = [$row->booking_date, $row->value_date, (string) $row->amount_minor,
                            hash('sha256', $row->encrypted_evidence)];
                    }
                    if ($review = $reviews->get($id)) {
                        $index = $indices[$id] ?? [];
                        ksort($index, SORT_STRING);
                        $overlapPins[$id] = [$review->id, $review->payload_digest, $index];
                    }
                    if ($receipt = $reviewed->get($id)) {
                        $revisionPins[$id] = [$receipt->id, $receipt->previous_import_id, $receipt->payload_digest];
                    }
                }
                ksort($basis, SORT_STRING);
                ksort($rowPins, SORT_STRING);
                ksort($batchPins, SORT_STRING);
                ksort($overlapPins, SORT_STRING);
                ksort($revisionPins, SORT_STRING);
                ksort($decisionPins, SORT_STRING);
                $result['consumption_scope'] = [
                    'source_basis' => $basis,
                    'affected_import_ids' => array_keys($batchPins),
                    'historical_graph_digest' => hash('sha256', json_encode([1, $basis, $batchPins, $rowPins,
                        $overlapPins, $revisionPins, $decisionPins], JSON_THROW_ON_ERROR)),
                ];
            }
        }
        return $result;
    }

    /** Validate a historical receipt without replaying a current command. */
    private function authenticatesRevision(object $receipt, object $current, object $previous,
        \Illuminate\Support\Collection $newRows, \Illuminate\Support\Collection $oldRows): bool
    {
        try {
            $plain = Crypt::decryptString($receipt->encrypted_evidence);
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return false;
        }
        if (! hash_equals($receipt->payload_digest, hash('sha256', $plain))
            || ($payload['current_import_id'] ?? null) !== $current->id
            || ($payload['previous_import_id'] ?? null) !== $previous->id
            || ! is_array($payload['mapping'] ?? null) || ! is_array($payload['retired'] ?? null)
            || ! array_is_list($payload['retired']) || ! is_string($payload['reason'] ?? null)
            || trim($payload['reason']) === '' || mb_strlen($payload['reason']) > 1000
            || $current->financial_document_id !== $previous->financial_document_id
            || $current->asset_id !== $previous->asset_id || $current->currency !== $previous->currency
            || (int) $current->currency_scale !== (int) $previous->currency_scale
            || $newRows->count() !== (int) $current->row_count || $oldRows->count() !== (int) $previous->row_count
            || count($payload['mapping']) !== $newRows->count()) {
            return false;
        }
        $used = [];
        foreach ($payload['mapping'] as $id => $target) {
            $row = $newRows->get($id);
            if ($row === null) {
                return false;
            }
            if ($target === null) {
                continue;
            }
            if (! is_string($target)) {
                return false;
            }
            $old = $oldRows->get($target);
            if ($old === null || isset($used[$target]) || $row->booking_date !== $old->booking_date
                || $row->value_date !== $old->value_date || (int) $row->amount_minor !== (int) $old->amount_minor) {
                return false;
            }
            $used[$target] = true;
        }
        foreach ($payload['retired'] as $id) {
            if (! is_string($id) || ! $oldRows->has($id) || isset($used[$id])) {
                return false;
            }
            $used[$id] = true;
        }
        return count($used) === $oldRows->count();
    }

    private function unresolved(string $reason): array
    {
        return ['status' => 'unresolved', 'reason' => $reason, 'activation_authority' => false];
    }
}
