<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Internal historical consumption diagnostic, never a graph completeness or activation receipt. */
final class HeldRevisionConsumption
{
    private const LIMIT = 10000;

    public function inspect(User $owner, string $assetId, string $importId, string $expectedExtractionId, ?array $sourceRowIds): array
    {
        $this->assertUuid($importId);
        $this->assertUuid($expectedExtractionId);
        $sourceRowIds = $this->normalizeIds($sourceRowIds);

        return app(FinancialAnalyticsService::class)->withScope($owner, [$assetId], fn (): array =>
            $this->inspectLocked($owner, $assetId, $importId, $expectedExtractionId, $sourceRowIds));
    }

    /**
     * Internal read-only P2/P3 boundary. Enter before acquiring any owner,
     * document or account locks. Only the producer derives graph membership.
     * The older specialist base must fail closed until the P2 callback is integrated.
     */
    public function inspectVerified(User $owner, string $importId, string $expectedExtractionId, string $expectedFingerprint,
        ?string $expectedAccountingStateDigest = null): array
    {
        $this->assertUuid($importId);
        $this->assertUuid($expectedExtractionId);
        if (! preg_match('/^[0-9a-f]{64}$/D', $expectedFingerprint)
            || ($expectedAccountingStateDigest !== null && ! preg_match('/^[0-9a-f]{64}$/D', $expectedAccountingStateDigest))) {
            $this->fail();
        }
        $producer = app(StatementRevisionReview::class);
        if (! method_exists($producer, 'withVerifiedConsumptionScope')) {
            throw ValidationException::withMessages(['revision' => 'Verified P2 consumption scope is not available on this candidate.']);
        }

        return $producer->withVerifiedConsumptionScope($owner, $importId, $expectedExtractionId, $expectedFingerprint,
            function (array $scope) use ($owner, $importId, $expectedExtractionId, $expectedFingerprint, $expectedAccountingStateDigest): array {
                if (($scope['contract'] ?? null) !== 'held_revision_consumption_scope_v1'
                    || ($scope['current_import_id'] ?? null) !== $importId
                    || ($scope['current_extraction_id'] ?? null) !== $expectedExtractionId
                    || ($scope['graph_fingerprint'] ?? null) !== $expectedFingerprint
                    || ($scope['graph_basis'] ?? null) !== 'bounded_authenticated_historical_dependencies'
                    || ($scope['activation_authority'] ?? null) !== false
                    || ! array_key_exists('posting_consumption', $scope) || $scope['posting_consumption'] !== null
                    || ! is_int($scope['current_revision'] ?? null) || $scope['current_revision'] < 1
                    || ! is_string($scope['scope_digest'] ?? null) || ! preg_match('/^[0-9a-f]{64}$/D', $scope['scope_digest'])
                    || ! is_array($scope['source_row_ids'] ?? null) || ! is_array($scope['affected_import_ids'] ?? null)
                    || DB::transactionLevel() < 1) {
                    $this->fail();
                }
                $this->assertUuid($scope['asset_id'] ?? null);
                $this->assertUuid($scope['review_id'] ?? null);
                $rowIds = $this->normalizeIds($scope['source_row_ids']);
                $importIds = $this->normalizeIds($scope['affected_import_ids']);
                if (! in_array($importId, $importIds, true)) {
                    $this->fail();
                }
                // P2 already holds the sorted document union and owner lock.
                // Acquire only the requested owned account, never another scope.
                Asset::query()->where('user_id', $owner->getKey())->whereKey($scope['asset_id'])
                    ->lockForUpdate()->firstOrFail();
                $result = $this->inspectLocked($owner, $scope['asset_id'], $importId, $expectedExtractionId, $rowIds, $importIds);
                if ($result['review_id'] !== $scope['review_id']
                    || ! hash_equals($scope['scope_digest'], $result['scope_digest'])) {
                    $this->fail();
                }

                // A distinct state pin detects newly consumed sources, corrections
                // and attestations even when the historical P2 graph is unchanged.
                // All values were recomputed under the retained locks; this is
                // not proof of complete economic coverage or an activation grant.
                $accountingDigest = hash('sha256', json_encode([
                    1, 'held_revision_accounting_state', (int) $owner->getKey(),
                    $scope['asset_id'], $importId, $expectedExtractionId, $scope['current_revision'],
                    $result['review_id'], $expectedFingerprint, $result['scope_digest'], $importIds,
                    $result['consumed_sources'], $result['historical_attestations'],
                ], JSON_THROW_ON_ERROR));
                if ($expectedAccountingStateDigest !== null && ! hash_equals($accountingDigest, $expectedAccountingStateDigest)) {
                    $this->fail();
                }

                return $result + [
                    'accounting_state_digest' => $accountingDigest,
                    'scope_authentication' => 'p2_verified_historical_scope',
                    'graph_fingerprint' => $expectedFingerprint,
                    'graph_basis' => $scope['graph_basis'],
                    'affected_import_ids' => $importIds,
                    'current_revision' => $scope['current_revision'],
                    'activation_authority' => false,
                ];
            });
    }

    /**
     * Internal building block for the future V2 validator. Only call inside
     * P2's retained verified document/owner transaction. This is diagnostic:
     * the arrays are not a grant, and no completeness or disposition is inferred.
     */
    public function inspectActivationEvidenceLocked(User $owner, array $scope, string $expectedStateDigest): array
    {
        if (DB::transactionLevel() < 1
            || ($scope['contract'] ?? null) !== 'held_revision_consumption_scope_v1'
            || ($scope['graph_basis'] ?? null) !== 'bounded_authenticated_historical_dependencies'
            || ($scope['activation_authority'] ?? null) !== false
            || ! array_key_exists('posting_consumption', $scope) || $scope['posting_consumption'] !== null
            || ! is_int($scope['current_revision'] ?? null) || $scope['current_revision'] < 1
            || ! is_array($scope['source_row_ids'] ?? null) || ! is_array($scope['affected_import_ids'] ?? null)
            || ! preg_match('/^[0-9a-f]{64}$/D', $expectedStateDigest)) {
            $this->fail();
        }
        foreach (['asset_id', 'current_import_id', 'current_extraction_id', 'review_id'] as $field) {
            $this->assertUuid($scope[$field] ?? null);
        }
        foreach (['scope_digest', 'graph_fingerprint'] as $field) {
            if (! is_string($scope[$field] ?? null) || ! preg_match('/^[0-9a-f]{64}$/D', $scope[$field])) {
                $this->fail();
            }
        }
        $rowIds = $this->normalizeIds($scope['source_row_ids']);
        $importIds = $this->normalizeIds($scope['affected_import_ids']);
        if (! in_array($scope['current_import_id'], $importIds, true)) {
            $this->fail();
        }
        $ownerId = (int) $owner->getKey();

        // Derive the account union from persisted import membership and both
        // legs of every touched posting/correction. No caller asset list.
        // P2 already holds the owner; never reacquire document locks here.
        $assets = $this->activationAccountUnion($ownerId, $scope['asset_id'], $importIds, $rowIds);
        $locked = Asset::query()->where('user_id', $ownerId)->whereIn('id', $assets)
            ->orderBy('id')->lockForUpdate()->pluck('id')->all();
        if ($locked !== $assets
            || $assets !== $this->activationAccountUnion($ownerId, $scope['asset_id'], $importIds, $rowIds)) {
            $this->fail();
        }
        $result = $this->inspectLocked($owner, $scope['asset_id'], $scope['current_import_id'],
            $scope['current_extraction_id'], $rowIds, $importIds);
        if ($result['review_id'] !== $scope['review_id']
            || ! hash_equals($scope['scope_digest'], $result['scope_digest'])) {
            $this->fail();
        }
        // Exact immutable V1 preimage. Never silently upgrade the earlier pin.
        $state = hash('sha256', json_encode([1, 'held_revision_accounting_state', $ownerId,
            $scope['asset_id'], $scope['current_import_id'], $scope['current_extraction_id'],
            $scope['current_revision'], $result['review_id'], $scope['graph_fingerprint'],
            $result['scope_digest'], $importIds, $result['consumed_sources'], $result['historical_attestations'],
        ], JSON_THROW_ON_ERROR));
        if (! hash_equals($expectedStateDigest, $state)) {
            $this->fail();
        }

        return $result + ['affected_asset_ids' => $assets, 'accounting_state_digest' => $state,
            'activation_authority' => false, 'disposition_authority' => false];
    }

    private function activationAccountUnion(int $ownerId, string $target, array $imports, array $rows): array
    {
        $assets = [$target => true];
        foreach (array_chunk($imports, 500) as $ids) {
            $batches = DB::table('statement_imports')->whereIn('id', $ids)->get(['id', 'user_id', 'asset_id']);
            if ($batches->count() !== count($ids)) {
                $this->fail();
            }
            foreach ($batches as $batch) {
                if ((int) $batch->user_id !== $ownerId) {
                    $this->fail();
                }
                $this->assertUuid($batch->asset_id);
                $assets[$batch->asset_id] = true;
            }
        }
        $postings = [];
        foreach (array_chunk($rows, 500) as $ids) {
            // Include reservations whose canonical alias is in scope even
            // when the direct source row is not. Such incomplete membership
            // is not evidence that the retired row is unconsumed.
            $reservations = DB::table('ledger_posting_sources')->where(function ($query) use ($ids) {
                $query->whereIn('source_row_id', $ids)->orWhereIn('canonical_row_id', $ids);
            })->limit(self::LIMIT + 1)->get(['user_id', 'posting_id']);
            if ($reservations->count() > self::LIMIT) {
                $this->fail();
            }
            foreach ($reservations as $reservation) {
                if ((int) $reservation->user_id !== $ownerId) {
                    $this->fail();
                }
                $this->assertUuid($reservation->posting_id);
                $postings[$reservation->posting_id] = true;
                if (count($postings) > self::LIMIT) {
                    $this->fail();
                }
            }
        }
        $total = 0;
        foreach (array_chunk(array_keys($postings), 500) as $ids) {
            $records = DB::table('ledger_postings')->where(function ($query) use ($ids) {
                $query->whereIn('id', $ids)->orWhereIn('reversal_of', $ids);
            })->limit(self::LIMIT + 1)->get(['id', 'user_id', 'asset_id', 'counter_asset_id']);
            if (($total += $records->count()) > self::LIMIT
                || array_diff($ids, $records->pluck('id')->all()) !== []) {
                $this->fail();
            }
            foreach ($records as $record) {
                if ((int) $record->user_id !== $ownerId) {
                    $this->fail();
                }
                foreach ([$record->asset_id, $record->counter_asset_id] as $id) {
                    if ($id !== null) {
                        $this->assertUuid($id);
                        $assets[$id] = true;
                    }
                }
            }
        }
        $ids = array_keys($assets);
        if (count($ids) > self::LIMIT) {
            $this->fail();
        }
        sort($ids, SORT_STRING);
        return $ids;
    }

    private function normalizeIds(?array $ids): ?array
    {
        if ($ids === null) {
            return null;
        }
        if (! array_is_list($ids) || count($ids) > self::LIMIT) {
            $this->fail();
        }
        foreach ($ids as $id) {
            $this->assertUuid($id);
        }
        if (count(array_unique($ids, SORT_STRING)) !== count($ids)) {
            $this->fail();
        }
        sort($ids, SORT_STRING);

        return $ids;
    }

    /** Caller retains document/owner and target asset locks. Never expands scope. */
    private function inspectLocked(User $owner, string $assetId, string $importId, string $expectedExtractionId,
        ?array $sourceRowIds, ?array $affectedImportIds = null): array
    {
        // All document, owner and requested account locks are already held.
        // Do not call HeldStatementRevisionStatus::inspect here: that would
        // acquire the document scope again after the owner/account locks.
        // Only the current held identity and historical review are needed;
        // previous-batch posting enumeration is not part of this diagnostic.
        $projection = (new CanonicalStatementMovements())->forOwner($owner, $assetId);
        $import = $projection['imports'][$importId] ?? null;
        if ($import === null || $import['asset_id'] !== $assetId
            || $import['document_extraction_id'] !== $expectedExtractionId
            || ! $import['requires_revision_review']
            || ! in_array($importId, $projection['unresolved_import_ids'], true)) {
            $this->fail();
        }
        $review = (new StatementRevisionReview())->status($owner, $importId);
        $reviewId = $review['id'] ?? null;
        $ownerId = (int) $owner->getKey();

        $result = [
            'contract_version' => 1, 'current_import_id' => $importId,
            'current_extraction_id' => $expectedExtractionId, 'review_id' => $reviewId,
            'graph_completeness' => 'unknown', 'scope_digest' => null,
            'scope_status' => 'unknown', 'consumed_sources' => null,
            'historical_attestations' => null, 'correction_evidence' => null,
            'posting_authority' => false, 'replacement_authority' => false,
            'identity_promoted' => false,
        ];
        if ($sourceRowIds === null) {
            return $result;
        }

        // A supplied diagnostic set is not authenticated. The verified path
        // obtains membership only from P2 and compares the recomputed digest.
        $basis = $consumed = [];
        foreach (array_chunk($sourceRowIds, 500) as $ids) {
            $rows = DB::table('statement_import_rows as r')
                ->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
                ->where('i.user_id', $ownerId)->whereIn('r.id', $ids)
                ->get(['r.id', 'i.id as import_id', 'i.document_extraction_id']);
            if ($rows->count() !== count($ids)) {
                $this->fail();
            }
            foreach ($rows as $row) {
                $basis[$row->id] = [$row->import_id, $row->document_extraction_id];
            }
            $sources = DB::table('ledger_posting_sources as s')
                ->join('ledger_postings as p', function ($join): void {
                    $join->on('p.id', '=', 's.posting_id')->on('p.user_id', '=', 's.user_id');
                })
                ->leftJoin('ledger_postings as c', function ($join): void {
                    $join->on('c.reversal_of', '=', 'p.id')->on('c.user_id', '=', 'p.user_id')
                        ->where('c.provenance', '=', 'p2_correction');
                })
                ->where('s.user_id', $ownerId)->whereIn('s.source_row_id', $ids)
                ->get(['s.source_row_id', 's.canonical_row_id', 's.extraction_id', 's.posting_id', 'c.id as correction_id']);
            foreach ($sources as $source) {
                if ($source->extraction_id !== $basis[$source->source_row_id][1] || isset($consumed[$source->source_row_id])) {
                    $this->fail();
                }
                $consumed[$source->source_row_id] = [
                    'source_row_id' => $source->source_row_id, 'canonical_row_id' => $source->canonical_row_id,
                    'original_posting_id' => $source->posting_id, 'correction_id' => $source->correction_id,
                ];
            }
        }
        ksort($basis, SORT_STRING);
        ksort($consumed, SORT_STRING);

        $result['scope_digest'] = hash('sha256', json_encode([1, $ownerId, $assetId, $importId,
            $expectedExtractionId, $reviewId, $basis], JSON_THROW_ON_ERROR));
        $result['scope_status'] = $consumed === [] ? 'no_matches_in_supplied_scope' : 'matches_in_supplied_scope';
        $result['consumed_sources'] = array_values($consumed);
        $result['correction_evidence'] = $this->correctionEvidence($ownerId, $result['consumed_sources']);
        $importIds = array_fill_keys(array_column($basis, 0), true);
        if ($affectedImportIds !== null) {
            // Include even empty affected imports: their closed-period
            // attestations may have no movement postings in the manifest.
            $affected = array_fill_keys($affectedImportIds, true);
            if (array_diff_key($importIds, $affected) !== []) {
                $this->fail();
            }
            foreach (array_chunk($affectedImportIds, 500) as $ids) {
                if (DB::table('statement_imports')->where('user_id', $ownerId)->whereIn('id', $ids)->count() !== count($ids)) {
                    $this->fail();
                }
            }
            $importIds = $affected;
        }
        $postingIds = array_fill_keys(array_column($consumed, 'original_posting_id'), true);
        $result['historical_attestations'] = $this->attestations($ownerId, $importIds, $postingIds);

        return $result;
    }

    /**
     * Historical correction facts, not eligibility for corrected_consumed.
     * A partial supplied set can identify a correction without covering all
     * source reservations of that posting. Never interpret that as complete.
     * The owner lock serializes canonical journal writers; no new locks here.
     */
    private function correctionEvidence(int $ownerId, array $consumed): array
    {
        $groups = [];
        foreach ($consumed as $source) {
            if ($source['correction_id'] === null) {
                continue;
            }
            $original = $source['original_posting_id'];
            $correction = $source['correction_id'];
            if (isset($groups[$original]) && $groups[$original]['correction'] !== $correction) {
                $this->fail();
            }
            $groups[$original]['correction'] = $correction;
            $groups[$original]['covered'][$source['source_row_id']] = true;
        }
        ksort($groups, SORT_STRING);
        $evidence = [];
        $totalSources = 0;
        foreach (array_chunk(array_keys($groups), 500) as $ids) {
            $correctionIds = array_map(fn (string $id): string => $groups[$id]['correction'], $ids);
            $postings = DB::table('ledger_postings')->where('user_id', $ownerId)
                ->whereIn('id', array_merge($ids, $correctionIds))->get()->keyBy('id');
            $sources = DB::table('ledger_posting_sources as s')
                ->leftJoin('statement_import_rows as r', 'r.id', '=', 's.source_row_id')
                ->leftJoin('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
                ->leftJoin('document_extractions as e', 'e.id', '=', 's.extraction_id')
                ->leftJoin('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
                ->where('s.user_id', $ownerId)
                ->whereIn('s.posting_id', $ids)->limit(self::LIMIT + 1)
                ->get(['s.posting_id', 's.source_row_id', 's.extraction_id',
                    'i.user_id as import_owner', 'd.user_id as document_owner',
                    'i.document_extraction_id as import_extraction_id',
                    'e.revision as extraction_revision', 'd.revision as current_revision'])
                ->groupBy('posting_id');
            $reversals = DB::table('staged_transfer_reversals as r')
                ->join('staged_transfer_reconciliations as t', 't.id', '=', 'r.reconciliation_id')
                ->where('t.user_id', $ownerId)->whereIn('r.id', $postings->pluck('correction_reversal_id')->filter()->all())
                ->get(['r.id', 'r.reconciliation_id'])->keyBy('id');

            foreach ($ids as $id) {
                $original = $postings->get($id);
                $corrected = $postings->get($groups[$id]['correction']);
                if ($original === null || $corrected === null
                    || ! in_array($original->provenance, ['p2_reconciled', 'p2_standalone'], true)
                    || in_array($original->kind, ['opening', 'reversal'], true)
                    || $corrected->kind !== 'reversal' || $corrected->provenance !== 'p2_correction'
                    || $corrected->reversal_of !== $id
                    || $corrected->asset_id !== $original->asset_id || $corrected->counter_asset_id !== $original->counter_asset_id
                    || $corrected->currency !== $original->currency || (int) $corrected->currency_scale !== (int) $original->currency_scale
                    || bcadd((string) $original->delta_minor, (string) $corrected->delta_minor, 0) !== '0'
                    || ($original->counter_delta_minor === null) !== ($corrected->counter_delta_minor === null)
                    || ($original->counter_delta_minor !== null
                        && bcadd((string) $original->counter_delta_minor, (string) $corrected->counter_delta_minor, 0) !== '0')
                    || $corrected->effective_on !== $original->effective_on
                    || $corrected->counter_effective_on !== $original->counter_booked_on
                    || $corrected->booked_on < ($original->counter_booked_on ?? $original->booked_on)) {
                    $this->fail();
                }
                $all = $sources->get($id);
                if ($all === null || ($totalSources += $all->count()) > self::LIMIT) {
                    $this->fail();
                }
                // A failed join must not hide a reservation from the count.
                foreach ($all as $source) {
                    if ($source->import_owner === null || (int) $source->import_owner !== $ownerId
                        || $source->document_owner === null || (int) $source->document_owner !== $ownerId
                        || $source->extraction_id !== $source->import_extraction_id
                        || $source->extraction_revision === null || $source->current_revision === null) {
                        $this->fail();
                    }
                }
                $sourceIds = $all->keyBy('source_row_id');
                $covered = $groups[$id]['covered'];
                if (array_diff_key($covered, $sourceIds->all()) !== []) {
                    $this->fail();
                }
                if ($corrected->correction_basis === 'source_invalidated') {
                    $source = $sourceIds->get($corrected->correction_source_id);
                    // The immutable insertion guard checked actual invalidation
                    // at correction time. Do not reconstruct historical status
                    // from the current invalidated-sources view.
                    if ($source === null || $corrected->correction_document_revision === null
                        || (int) $corrected->correction_document_revision < (int) $source->extraction_revision
                        || (int) $corrected->correction_document_revision > (int) $source->current_revision
                        || $corrected->correction_reversal_id !== null) {
                        $this->fail();
                    }
                } elseif ($corrected->correction_basis === 'transfer_reversed') {
                    $reversal = $reversals->get($corrected->correction_reversal_id);
                    if ($reversal === null || $original->reconciliation_id === null
                        || $reversal->reconciliation_id !== $original->reconciliation_id
                        || $corrected->correction_source_id !== null || $corrected->correction_document_revision !== null) {
                        $this->fail();
                    }
                } else {
                    $this->fail();
                }
                $evidence[] = [
                    'original_posting_id' => $id,
                    'correction_id' => $corrected->id,
                    'basis' => $corrected->correction_basis,
                    'inverse_verified' => true,
                    'source_membership' => count($covered) === $all->count()
                        ? 'all_posting_sources_in_scope' : 'incomplete_posting_source_scope',
                    'source_count' => $all->count(),
                    'covered_source_count' => count($covered),
                    'disposition_authority' => false,
                ];
            }
        }

        return $evidence;
    }

    /**
     * Historical v1 receipt references only. A shared posting can implicate
     * an attestation of an account not present in the supplied source set.
     * This is neither a revalidation nor proof of full graph coverage.
     */
    private function attestations(int $ownerId, array $importIds, array $postingIds): array
    {
        if ($importIds === [] && $postingIds === []) {
            return [];
        }
        $matches = [];
        $receipts = $movements = $bytes = 0;
        $query = DB::table('ledger_period_verifications')->where('user_id', $ownerId)
            ->select(['id', 'closure_id', 'import_id', 'extraction_id', 'review_id', 'observation_id', 'evidence_digest', 'evidence_manifest']);
        foreach ($query->lazyById(100, 'id') as $receipt) {
            $bytes += strlen($receipt->evidence_manifest);
            if (++$receipts > self::LIMIT || $bytes > 16 * 1024 * 1024) {
                $this->fail();
            }
            try {
                $manifest = json_decode($receipt->evidence_manifest, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $this->fail();
            }
            if (! is_array($manifest) || ($manifest['version'] ?? null) !== 1
                || ($manifest['basis'] ?? null) !== 'single_reviewed_monthly_statement'
                || ! is_array($manifest['movement_postings'] ?? null)) {
                $this->fail();
            }
            foreach (['closure_id', 'import_id', 'extraction_id', 'review_id', 'observation_id'] as $field) {
                if (($manifest[$field] ?? null) !== $receipt->{$field}) {
                    $this->fail();
                }
            }

            $matchedImport = isset($importIds[$receipt->import_id]);
            $matchedPostings = [];
            foreach ($manifest['movement_postings'] as $source => $posting) {
                if (++$movements > self::LIMIT) {
                    $this->fail();
                }
                $this->assertUuid($source);
                $this->assertUuid($posting);
                if (isset($postingIds[$posting])) {
                    $matchedPostings[$posting] = true;
                }
            }
            // PostgreSQL jsonb normalizes object order and whitespace. The v1
            // writer hashes its ordered compact JSON, not the database rendering.
            // Reconstruct that exact preimage without changing the historical receipt.
            $ordered = [];
            foreach (['version', 'basis', 'closure_id', 'import_id', 'extraction_id', 'review_id',
                'observation_id', 'import_digest', 'opening_minor', 'closing_minor', 'currency',
                'scale', 'movement_postings'] as $field) {
                if (! array_key_exists($field, $manifest)) {
                    $this->fail();
                }
                $ordered[$field] = $manifest[$field];
            }
            if (count($ordered) !== count($manifest)) {
                $this->fail();
            }
            ksort($ordered['movement_postings'], SORT_STRING);
            if (! hash_equals($receipt->evidence_digest, hash('sha256', json_encode($ordered, JSON_THROW_ON_ERROR)))) {
                $this->fail();
            }

            if ($matchedImport || $matchedPostings !== []) {
                $ids = array_keys($matchedPostings);
                sort($ids, SORT_STRING);
                $matches[] = [
                    'verification_id' => $receipt->id, 'closure_id' => $receipt->closure_id,
                    'import_id' => $receipt->import_id, 'evidence_digest' => $receipt->evidence_digest,
                    'matched_by_import' => $matchedImport, 'matched_posting_ids' => $ids,
                ];
            }
        }

        return $matches;
    }

    private function assertUuid(mixed $id): void
    {
        if (! is_string($id) || ! Str::isUuid($id) || strtolower($id) !== $id) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'Valid owned held revision and bounded source scope required.']);
    }
}
