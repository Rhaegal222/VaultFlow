<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use App\Services\Reconciliation\StatementRevisionDependencies;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Internal read-only V2 candidate. Caller is the retained P2 producer
 * transaction, not an HTTP/client command. Intentionally not bound yet.
 */
final class HeldRevisionDispositionValidation
{
    private const LIMIT = 10000;

    public function inspectLocked(User $owner, array $scope, array $request): array
    {
        $level = DB::transactionLevel();
        if ($level < 1 || ($request['version'] ?? null) !== 2
            || ! is_array($request['dispositions'] ?? null)
            || ! is_string($request['accounting_state_digest_v1'] ?? null)) {
            $this->fail();
        }
        foreach (['current_import_id' => 'current_import_id', 'extraction_id' => 'current_extraction_id',
            'review_id' => 'review_id', 'revision' => 'current_revision', 'graph_fingerprint' => 'graph_fingerprint'] as $key => $field) {
            if (! isset($request[$key], $scope[$field]) || $request[$key] !== $scope[$field]) {
                $this->fail();
            }
        }
        $ownerId = (int) $owner->getKey();
        $batch = DB::table('statement_imports')->where('user_id', $ownerId)
            ->where('id', $scope['current_import_id'])->first(['financial_document_id', 'asset_id']);
        if ($batch === null || $batch->asset_id !== ($scope['asset_id'] ?? null)) {
            $this->fail();
        }

        // Re-read the authenticated graph without reacquiring any document
        // or owner lock. P2 already retained the complete union. No expansion.
        $this->assertGraph($owner, $batch->financial_document_id, $scope);
        $evidence = app(HeldRevisionConsumption::class)->inspectActivationEvidenceLocked(
            $owner, $scope, $request['accounting_state_digest_v1']);
        $this->assertGraph($owner, $batch->financial_document_id, $scope);

        $rowIds = $scope['source_row_ids'];
        $importIds = $scope['affected_import_ids'];
        $rowSet = array_fill_keys($rowIds, true);
        $importSet = array_fill_keys($importIds, true);
        $rows = $signatures = [];
        $records = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->whereIn('r.id', $rowIds)->limit(self::LIMIT + 1)
            ->get(['r.id', 'i.id as import_id', 'i.user_id', 'i.asset_id', 'i.currency', 'i.currency_scale',
                'r.booking_date', 'r.value_date', 'r.amount_minor']);
        if ($records->count() !== count($rowIds)) {
            $this->fail();
        }
        foreach ($records as $row) {
            if ((int) $row->user_id !== $ownerId || ! isset($importSet[$row->import_id])) {
                $this->fail();
            }
            $signature = json_encode([$row->asset_id, $row->currency, (int) $row->currency_scale,
                $row->booking_date, $row->value_date, (string) $row->amount_minor], JSON_THROW_ON_ERROR);
            $rows[$row->id] = ['import_id' => $row->import_id, 'amount_minor' => (string) $row->amount_minor,
                'signature' => $signature];
        }
        // A disconnected owned batch can still contain an economically
        // ambiguous duplicate. The P2 producer already retains the owner-wide
        // document union and owner lock. Never acquire additional locks here.
        $census = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('i.user_id', $ownerId)->limit(self::LIMIT + 1)
            ->get(['i.asset_id', 'i.currency', 'i.currency_scale', 'r.booking_date', 'r.value_date', 'r.amount_minor']);
        if ($census->count() > self::LIMIT) {
            $this->fail();
        }
        foreach ($census as $row) {
            $signature = json_encode([$row->asset_id, $row->currency, (int) $row->currency_scale,
                $row->booking_date, $row->value_date, (string) $row->amount_minor], JSON_THROW_ON_ERROR);
            $signatures[$signature] = ($signatures[$signature] ?? 0) + 1;
        }
        foreach ($rows as &$row) {
            $row['signature_count'] = $signatures[$row['signature']];
        }
        unset($row);

        $adjacency = $expected = [];
        $edges = DB::table('statement_overlap_lineage')->whereNotNull('target_row_id')
            ->where(function ($query) use ($rowIds) {
                $query->whereIn('source_row_id', $rowIds)->orWhereIn('target_row_id', $rowIds);
            })->limit(self::LIMIT + 1)->get(['source_row_id', 'target_row_id']);
        if ($edges->count() > self::LIMIT) {
            $this->fail();
        }
        foreach ($edges as $edge) {
            $this->edge($adjacency, $rowSet, $edge->source_row_id, $edge->target_row_id);
        }
        $reviews = DB::table('statement_revision_reviews')->whereIn('current_import_id', $importIds)
            ->limit(self::LIMIT + 1)->get();
        if ($reviews->count() > self::LIMIT) {
            $this->fail();
        }
        $found = false;
        foreach ($reviews as $review) {
            if ((int) $review->user_id !== $ownerId || ! isset($importSet[$review->previous_import_id])) {
                $this->fail();
            }
            try {
                $plain = Crypt::decryptString($review->encrypted_evidence);
                $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                $this->fail();
            }
            if (! hash_equals($review->payload_digest, hash('sha256', $plain))
                || ($payload['current_import_id'] ?? null) !== $review->current_import_id
                || ($payload['previous_import_id'] ?? null) !== $review->previous_import_id
                || ! is_array($payload['mapping'] ?? null) || ! is_array($payload['retired'] ?? null)) {
                $this->fail();
            }
            foreach ($payload['mapping'] as $new => $old) {
                if (($rows[$new]['import_id'] ?? null) !== $review->current_import_id) {
                    $this->fail();
                }
                if ($old !== null) {
                    if (! is_string($old) || ($rows[$old]['import_id'] ?? null) !== $review->previous_import_id) {
                        $this->fail();
                    }
                    $this->edge($adjacency, $rowSet, $new, $old);
                }
            }
            if ($review->id === $scope['review_id']) {
                if ($found || $review->current_import_id !== $scope['current_import_id']) {
                    $this->fail();
                }
                $found = true;
                foreach ($payload['mapping'] as $new => $old) {
                    if ($old === null) {
                        $expected[$new] = ['new_event', 'non_posting_evidence'];
                    }
                }
                foreach ($payload['retired'] as $old) {
                    if (! is_string($old) || ($rows[$old]['import_id'] ?? null) !== $review->previous_import_id
                        || isset($expected[$old])) {
                        $this->fail();
                    }
                    $expected[$old] = ['retired_unconsumed', 'corrected_consumed'];
                }
            }
        }
        if (! $found) {
            $this->fail();
        }

        // Store a component ID per row, not a quadratic copy of all aliases.
        $components = $members = [];
        foreach ($rowIds as $id) {
            if (isset($components[$id])) {
                continue;
            }
            $components[$id] = $id;
            $queue = new \SplQueue();
            $queue->enqueue($id);
            while (! $queue->isEmpty()) {
                $row = $queue->dequeue();
                $members[$id][] = $row;
                foreach ($adjacency[$row] ?? [] as $other => $_) {
                    if (! isset($components[$other])) {
                        $components[$other] = $id;
                        $queue->enqueue($other);
                    }
                }
            }
        }

        $reservations = array_column($evidence['consumed_sources'], null, 'source_row_id');
        $touched = DB::table('ledger_posting_sources')->where(function ($query) use ($rowIds) {
            $query->whereIn('source_row_id', $rowIds)->orWhereIn('canonical_row_id', $rowIds);
        })->limit(self::LIMIT + 1)->get(['user_id', 'posting_id', 'source_row_id', 'canonical_row_id']);
        if ($touched->count() > self::LIMIT || $touched->count() !== count($reservations)) {
            $this->fail();
        }
        $postingIds = [];
        foreach ($touched as $reservation) {
            $direct = $reservations[$reservation->source_row_id] ?? null;
            if ((int) $reservation->user_id !== $ownerId || $direct === null
                || ! isset($rowSet[$reservation->source_row_id], $rowSet[$reservation->canonical_row_id])
                || $components[$reservation->source_row_id] !== $components[$reservation->canonical_row_id]
                || $direct['original_posting_id'] !== $reservation->posting_id
                || $direct['canonical_row_id'] !== $reservation->canonical_row_id) {
                $this->fail();
            }
            $postingIds[$reservation->posting_id] = true;
        }
        // Every source of every implicated posting must belong to this exact
        // bounded graph, even if it did not appear via a direct row lookup.
        $all = DB::table('ledger_posting_sources')->whereIn('posting_id', array_keys($postingIds))
            ->limit(self::LIMIT + 1)->get(['user_id', 'posting_id', 'source_row_id', 'canonical_row_id']);
        if ($all->count() !== $touched->count()) {
            $this->fail();
        }
        foreach ($all as $reservation) {
            if ((int) $reservation->user_id !== $ownerId || ! isset($reservations[$reservation->source_row_id])
                || ! isset($rowSet[$reservation->canonical_row_id])
                || $reservations[$reservation->source_row_id]['original_posting_id'] !== $reservation->posting_id
                || $reservations[$reservation->source_row_id]['canonical_row_id'] !== $reservation->canonical_row_id) {
                $this->fail();
            }
        }
        foreach ($evidence['correction_evidence'] as $fact) {
            if ($fact['source_membership'] !== 'all_posting_sources_in_scope'
                || $fact['source_count'] !== $fact['covered_source_count'] || $fact['inverse_verified'] !== true) {
                $this->fail();
            }
        }
        $transferRows = [];
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            $pairs = DB::table($table)->where(function ($query) use ($rowIds) {
                $query->whereIn('outflow_row_id', $rowIds)->orWhereIn('inflow_row_id', $rowIds);
            })->limit(self::LIMIT + 1)->get(['user_id', 'outflow_row_id', 'inflow_row_id']);
            if ($pairs->count() > self::LIMIT) {
                $this->fail();
            }
            foreach ($pairs as $pair) {
                if ((int) $pair->user_id !== $ownerId || ! isset($rowSet[$pair->outflow_row_id], $rowSet[$pair->inflow_row_id])) {
                    $this->fail();
                }
                $transferRows[$pair->outflow_row_id] = $transferRows[$pair->inflow_row_id] = true;
            }
        }
        $attestedImports = array_fill_keys(array_column($evidence['historical_attestations'], 'import_id'), true);
        $aliases = [];
        foreach (array_keys($expected) as $id) {
            $aliases[$id] = $members[$components[$id]];
        }
        app(HeldRevisionDispositionRules::class)->check($expected, $request['dispositions'], $rows, $aliases,
            $reservations, $transferRows, $attestedImports, $evidence);
        if (DB::transactionLevel() !== $level) {
            $this->fail();
        }
        // Not a grant. The P2 port is intentionally still unbound, pending
        // affirmative nonposting contract and independently reviewed joint CI.
        return $evidence['correction_evidence'];
    }

    private function assertGraph(User $owner, string $documentId, array $scope): void
    {
        $graph = app(StatementRevisionDependencies::class)->inspect($owner, $documentId, true)['consumption_scope'] ?? null;
        if ($graph === null || array_keys($graph['source_basis']) !== ($scope['source_row_ids'] ?? null)
            || $graph['affected_import_ids'] !== ($scope['affected_import_ids'] ?? null)) {
            $this->fail();
        }
        $digest = hash('sha256', json_encode([1, (int) $owner->getKey(), $scope['asset_id'],
            $scope['current_import_id'], $scope['current_extraction_id'], $scope['review_id'], $graph['source_basis']], JSON_THROW_ON_ERROR));
        $fingerprint = hash('sha256', json_encode([1, $digest, $graph['historical_graph_digest']], JSON_THROW_ON_ERROR));
        if ($digest !== ($scope['scope_digest'] ?? null) || $fingerprint !== ($scope['graph_fingerprint'] ?? null)) {
            $this->fail();
        }
    }

    private function edge(array &$adjacency, array $rowSet, string $left, string $right): void
    {
        if ($left === $right || ! isset($rowSet[$left], $rowSet[$right])) {
            $this->fail();
        }
        $adjacency[$left][$right] = true;
        $adjacency[$right][$left] = true;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'Incomplete or conflicting locked revision evidence.']);
    }
}
