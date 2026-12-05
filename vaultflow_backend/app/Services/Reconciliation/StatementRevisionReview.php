<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Preserve explicit proposed identity correspondence, never promote stale source rows. */
final class StatementRevisionReview
{
    /** Complete current-row mapping to a prior row or null, plus all unmatched prior rows. */
    public function record(User $owner, string $currentId, string $previousId, array $mapping, array $retired, string $reason): array
    {
        [$mapping, $retired, $payload, $digest] = $this->prepareCorrespondence(
            $currentId, $previousId, $mapping, $retired, $reason);

        return DB::transaction(function () use ($owner, $currentId, $previousId, $mapping, $retired, $payload, $digest): array {
            $current = $this->batch($owner, $currentId);
            if ($current === null) {
                $this->fail();
            }
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())
                ->whereKey($current->financial_document_id)->lockForUpdate()->firstOrFail();
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $this->validateCorrespondenceLocked($owner, $document, $currentId, $previousId, $mapping, $retired);
            $existing = DB::table('statement_revision_reviews')->where('current_import_id', $currentId)->first();
            if ($existing !== null) {
                if ($existing->previous_import_id !== $previousId || ! hash_equals($existing->payload_digest, $digest)
                    || ! $this->matches($existing, $payload)) {
                    $this->fail();
                }
                return $this->receipt($existing->id, true);
            }
            $id = (string) Str::uuid();
            DB::table('statement_revision_reviews')->insert(['id' => $id,
                'user_id' => $owner->getKey(), 'current_import_id' => $currentId, 'previous_import_id' => $previousId,
                'payload_digest' => $digest, 'encrypted_evidence' => Crypt::encryptString($payload),
                'created_at' => now()]);
            return $this->receipt($id, false);
        }, 3);
    }

    /** Minimal historical receipt, not the current identity or posting state. */
    public function status(User $owner, string $currentId): array
    {
        $current = $this->batch($owner, $currentId);
        abort_if($current === null, 404);
        $review = DB::table('statement_revision_reviews')->where('user_id', $owner->getKey())
            ->where('current_import_id', $currentId)->first();
        if ($review === null) {
            return ['status' => 'not_recorded', 'identity_promoted' => false, 'posting_authority' => false];
        }
        try {
            $plain = Crypt::decryptString($review->encrypted_evidence);
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        if (! hash_equals($review->payload_digest, hash('sha256', $plain))
            || ($payload['current_import_id'] ?? null) !== $currentId
            || ($payload['previous_import_id'] ?? null) !== $review->previous_import_id
            || $this->batch($owner, $review->previous_import_id) === null) {
            $this->fail();
        }
        return ['id' => $review->id, 'status' => 'revision_review_recorded', 'basis' => 'historical_review_receipt',
            'current_import_id' => $currentId, 'previous_import_id' => $review->previous_import_id,
            'created_at' => $review->created_at, 'identity_promoted' => false, 'posting_authority' => false];
    }

    /**
     * Internal, read-only prerequisite report. Never an activation command.
     * Historical correspondence is revalidated against exact immutable rows.
     */
    public function activationPrerequisites(User $owner, string $currentId, bool $includeScope = false): array
    {
        return DB::transaction(function () use ($owner, $currentId, $includeScope): array {
            $current = $this->batch($owner, $currentId);
            abort_if($current === null, 404);
            $documents = $this->lockDocumentScope($owner, $includeScope);

            return $this->activationPrerequisitesLocked($owner, $currentId, $includeScope, $documents);
        }, 3);
    }

    /** Acquire the complete owned scope before the owner lock; no nested transaction. */
    private function lockDocumentScope(User $owner, bool $includeScope): \Illuminate\Support\Collection
    {
        // The joint P3 inspection may read payroll evidence. Acquire the
        // complete union before the owner, never new payroll locks after it.
        $dependencies = new StatementRevisionDependencies();
        $readScope = fn () => $includeScope
            ? $dependencies->jointDocumentScope($owner)
            : $dependencies->documentScope($owner);
        $scope = $readScope();
        $documents = FinancialDocument::query()->where('user_id', $owner->getKey())
            ->whereIn('id', $scope)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
        if ($documents->count() !== count($scope)
            || $scope !== $readScope()) {
            $this->fail();
        }
        return $documents;
    }

    /** Evaluate only the scope acquired above, within the same transaction. */
    private function activationPrerequisitesLocked(User $owner, string $currentId, bool $includeScope,
        \Illuminate\Support\Collection $documents): array
    {
        $current = $this->batch($owner, $currentId);
        abort_if($current === null, 404);
        $document = $documents->get($current->financial_document_id);
        if ($document === null) {
            $this->fail();
        }
        $historical = $this->status($owner, $currentId);
        $result = [
            'contract' => 'statement_revision_prerequisites_v1',
            'status' => 'held',
            'current_import_id' => $currentId,
            'review_id' => $historical['id'] ?? null,
            'previous_import_id' => $historical['previous_import_id'] ?? null,
            'correspondence' => null,
            'direct_overlap_dependencies' => null,
            'historical_dependencies' => null,
            'identity_promoted' => false,
            'posting_authority' => false,
            'activation_allowed' => false,
            'blockers' => ['owner_policy_required', 'p3_correction_contract_required',
                'transitive_overlap_and_transfer_review_required', 'independent_acceptance_required'],
        ];
        if ($document->status !== 'validated' || $document->validation_status !== 'validated'
            || (int) $document->revision !== (int) $current->revision) {
            $result['blockers'][] = 'stale_or_unconfirmed_revision';
            return $result;
        }
        if ($historical['status'] !== 'revision_review_recorded') {
            $result['blockers'][] = 'correspondence_not_recorded';
            return $result;
        }
        $previous = $this->batch($owner, $historical['previous_import_id']);
        $review = DB::table('statement_revision_reviews')->where('id', $historical['id'])
            ->where('user_id', $owner->getKey())->first();
        if ($previous === null || $review === null) {
            $this->fail();
        }
        try {
            $plain = Crypt::decryptString($review->encrypted_evidence);
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        if (! hash_equals($review->payload_digest, hash('sha256', $plain))
            || ($payload['current_import_id'] ?? null) !== $currentId
            || ($payload['previous_import_id'] ?? null) !== $previous->id
            || ! is_array($payload['mapping'] ?? null) || ! is_array($payload['retired'] ?? null)
            || ! is_string($payload['reason'] ?? null)) {
            $this->fail();
        }
        // Validate the existing immutable receipt in the already locked
        // scope. This read path cannot enter the writer or create a review.
        [$mapping, $retired, $canonical, $digest] = $this->prepareCorrespondence(
            $currentId, $previous->id, $payload['mapping'], $payload['retired'], $payload['reason']);
        $this->validateCorrespondenceLocked($owner, $document, $currentId, $previous->id, $mapping, $retired);
        if ($review->current_import_id !== $currentId || $review->previous_import_id !== $previous->id
            || ! hash_equals($review->payload_digest, $digest) || ! $this->matches($review, $canonical)) {
            $this->fail();
        }
        $retained = count(array_filter($payload['mapping'], static fn ($target) => $target !== null));
        $result['correspondence'] = [
            'retained_exact' => $retained,
            'new_unmatched' => count($payload['mapping']) - $retained,
            'retired_unmatched' => count($payload['retired']),
            'previous_revision' => (int) $previous->revision,
            'current_revision' => (int) $current->revision,
        ];
        // Historical edges touching either revision, not an assertion of
        // current economic identity. Include inbound and outbound aliases.
        $ids = [$currentId, $previous->id];
        $edges = DB::table('statement_overlap_lineage as l')
            ->join('statement_import_rows as s', 's.id', '=', 'l.source_row_id')
            ->join('statement_imports as si', 'si.id', '=', 's.statement_import_id')
            ->leftJoin('statement_import_rows as t', 't.id', '=', 'l.target_row_id')
            ->leftJoin('statement_imports as ti', 'ti.id', '=', 't.statement_import_id')
            ->where('si.user_id', $owner->getKey())
            ->where(function ($query) use ($owner) {
                $query->whereNull('l.target_row_id')->orWhere('ti.user_id', $owner->getKey());
            })
            ->where(function ($query) use ($ids) {
                $query->whereIn('si.id', $ids)->orWhereIn('ti.id', $ids);
            })->whereNotNull('l.target_row_id')
            ->orderBy('l.source_row_id')->limit(10001)->get(['l.source_row_id']);
        if ($edges->count() > 10000) {
            $result['blockers'][] = 'overlap_dependency_scope_exceeded';
            return $result;
        }
        $result['direct_overlap_dependencies'] = $edges->count();
        $result['historical_dependencies'] = (new StatementRevisionDependencies())->inspect($owner, $document->id, $includeScope);
        if ($result['historical_dependencies']['status'] !== 'inspected') {
            $result['blockers'][] = 'historical_dependency_scope_unresolved';
        }
        if (($result['historical_dependencies']['unreviewed_prior_revisions'] ?? 0) > 0) {
            $result['blockers'][] = 'prior_revision_correspondence_required';
        }
        if ($edges->isNotEmpty()) {
            $result['blockers'][] = 'direct_overlap_dependencies_present';
        }
        if ($result['correspondence']['new_unmatched'] > 0 || $result['correspondence']['retired_unmatched'] > 0) {
            $result['blockers'][] = 'unmatched_rows_require_explicit_disposition';
        }
        if ((int) $previous->revision + 1 !== (int) $current->revision) {
            $result['blockers'][] = 'revision_gap_requires_review';
        }
        return $result;
    }

    /** Internal server-derived scope for P3; never a client-supplied membership set. */
    public function consumptionScope(User $owner, string $currentId): ?array
    {
        return DB::transaction(fn () => $this->consumptionScopeWithinTransaction($owner, $currentId), 3);
    }

    /** Derive the complete joint scope at the caller-owned transaction boundary.
     * No additional savepoint, retry, or caller-supplied membership. */
    private function consumptionScopeWithinTransaction(User $owner, string $currentId): ?array
    {
        if (DB::transactionLevel() < 1) {
            $this->fail();
        }
        abort_if($this->batch($owner, $currentId) === null, 404);
        $documents = $this->lockDocumentScope($owner, true);
        $report = $this->activationPrerequisitesLocked($owner, $currentId, true, $documents);
        $scope = $report['historical_dependencies']['consumption_scope'] ?? null;
        if ($scope === null) {
            return null;
        }
        // Derive the immutable identity while the prerequisite locks are
        // still retained, including when called without an ambient transaction.
        $batch = $this->batch($owner, $currentId);
        if ($batch === null) {
            $this->fail();
        }
        $basis = $scope['source_basis'];
        $digest = hash('sha256', json_encode([1, (int) $owner->getKey(), $batch->asset_id,
            $currentId, $batch->document_extraction_id, $report['review_id'], $basis], JSON_THROW_ON_ERROR));
        return [
            'contract' => 'held_revision_consumption_scope_v1',
            'asset_id' => $batch->asset_id, 'current_import_id' => $currentId,
            'current_extraction_id' => $batch->document_extraction_id,
            'current_revision' => (int) $batch->revision, 'review_id' => $report['review_id'],
            'affected_import_ids' => $scope['affected_import_ids'], 'source_row_ids' => array_keys($basis),
            'scope_digest' => $digest,
            'graph_fingerprint' => hash('sha256', json_encode([1, $digest, $scope['historical_graph_digest']], JSON_THROW_ON_ERROR)),
            'graph_basis' => 'bounded_authenticated_historical_dependencies',
            'posting_consumption' => null, 'activation_authority' => false,
        ];
    }

    /** Internal read-only consumer callback under the same sorted document/owner
     * locks (including the P3 payroll union); the caller must enter before
     * acquiring any owner/asset lock. Consumer must not expand the lock scope.
     * Strict root mode is an opt-in transaction boundary, not authorization.
     * It does not expose a route, authenticate a bearer or permit posting. */
    public function withVerifiedConsumptionScope(User $owner, string $currentId, string $expectedExtractionId,
        string $expectedFingerprint, \Closure $inspect, bool $requireRoot = false): mixed
    {
        if ($requireRoot) {
            $this->assertScopeConnection($owner, 0);
        }

        return DB::transaction(function () use ($owner, $currentId, $expectedExtractionId, $expectedFingerprint,
            $inspect, $requireRoot) {
            if ($requireRoot) {
                $this->assertScopeConnection($owner, 1);
            }
            $scope = $this->consumptionScopeWithinTransaction($owner, $currentId);
            if ($scope === null || $scope['current_extraction_id'] !== $expectedExtractionId
                || ! hash_equals($scope['graph_fingerprint'], $expectedFingerprint)) {
                $this->fail();
            }
            // The complete scope and callback share this transaction boundary.
            // P3 must inspect only; this is not activation.
            $result = $inspect($scope);
            if ($requireRoot) {
                $this->assertScopeConnection($owner, 1);
            }

            return $result;
        }, $requireRoot ? 1 : 3);
    }

    /** Structural precondition only. The P5 credential guard remains separate. */
    private function assertScopeConnection(User $owner, int $level): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql'
            || $owner->getConnection() !== $connection
            || (new FinancialDocument())->getConnection() !== $connection
            || $connection->transactionLevel() !== $level
            || $connection->getPdo()->inTransaction() !== ($level === 1)) {
            $this->fail();
        }
        if ($level === 1) {
            $settings = $connection->selectOne(
                "SELECT current_setting('server_version_num') AS version, current_setting('transaction_isolation') AS isolation",
                [], false);
            if ((int) $settings->version < 170000 || (int) $settings->version >= 180000
                || $settings->isolation !== 'read committed') {
                $this->fail();
            }
        }
    }

    /** Canonical syntax and digest shared by recording and read-only verification. */
    private function prepareCorrespondence(string $currentId, string $previousId, array $mapping,
        array $retired, string $reason): array
    {
        if (! Str::isUuid($currentId) || ! Str::isUuid($previousId) || $currentId === $previousId
            || count($mapping) > 10000 || count($retired) > 10000 || ! array_is_list($retired)
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        foreach ($mapping as $source => $target) {
            if (! is_string($source) || ! Str::isUuid($source)
                || ($target !== null && (! is_string($target) || ! Str::isUuid($target)))) {
                $this->fail();
            }
        }
        foreach ($retired as $id) {
            if (! is_string($id) || ! Str::isUuid($id)) {
                $this->fail();
            }
        }
        ksort($mapping, SORT_STRING);
        sort($retired, SORT_STRING);
        $payload = json_encode(['current_import_id' => $currentId, 'previous_import_id' => $previousId,
            'mapping' => $mapping, 'retired' => $retired, 'reason' => trim($reason)], JSON_THROW_ON_ERROR);
        return [$mapping, $retired, $payload, hash('sha256', $payload)];
    }

    /** Caller holds the owned document and owner locks. No transaction or write here. */
    private function validateCorrespondenceLocked(User $owner, FinancialDocument $document, string $currentId,
        string $previousId, array $mapping, array $retired): void
    {
        $current = $this->batch($owner, $currentId);
        $previous = $this->batch($owner, $previousId);
        if ($current === null || $previous === null || $current->financial_document_id !== $document->id
            || $previous->financial_document_id !== $document->id || $current->asset_id !== $previous->asset_id
            || $current->currency !== $previous->currency || (int) $current->currency_scale !== (int) $previous->currency_scale
            || $document->status !== 'validated' || $document->validation_status !== 'validated'
            || (int) $document->revision !== (int) $current->revision
            || (int) $previous->revision >= (int) $current->revision
            || ! DB::table('document_reviews')->where('document_extraction_id', $current->document_extraction_id)->where('decision', 'confirm')->exists()
            || ! DB::table('document_reviews')->where('document_extraction_id', $previous->document_extraction_id)->where('decision', 'confirm')->exists()) {
            $this->fail();
        }
        $latest = DB::table('statement_imports as i')->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->where('i.user_id', $owner->getKey())->where('i.financial_document_id', $document->id)
            ->where('e.revision', '<', $current->revision)->orderByDesc('e.revision')->value('i.id');
        if ($latest !== $previousId) {
            $this->fail();
        }
        $newRows = $this->rows($currentId);
        $oldRows = $this->rows($previousId);
        if ($newRows->count() !== (int) $current->row_count || $oldRows->count() !== (int) $previous->row_count
            || count($mapping) !== $newRows->count()) {
            $this->fail();
        }
        $consumed = [];
        foreach ($mapping as $id => $target) {
            $row = $newRows->get($id);
            if ($row === null) {
                $this->fail();
            }
            if ($target === null) {
                continue;
            }
            $old = $oldRows->get($target);
            if ($old === null || isset($consumed[$target]) || $row->booking_date !== $old->booking_date
                || $row->value_date !== $old->value_date || (int) $row->amount_minor !== (int) $old->amount_minor) {
                $this->fail();
            }
            $consumed[$target] = true;
        }
        foreach ($retired as $id) {
            if (! $oldRows->has($id) || isset($consumed[$id])) {
                $this->fail();
            }
            $consumed[$id] = true;
        }
        if (count($consumed) !== $oldRows->count()) {
            $this->fail();
        }
    }

    private function matches(object $review, string $payload): bool
    {
        try {
            return hash_equals($payload, Crypt::decryptString($review->encrypted_evidence));
        } catch (DecryptException) {
            return false;
        }
    }

    private function batch(User $owner, string $id): ?object
    {
        return DB::table('statement_imports as i')->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->where('i.user_id', $owner->getKey())->where('i.id', $id)->first(['i.*', 'e.revision']);
    }

    private function rows(string $id): \Illuminate\Support\Collection
    {
        return DB::table('statement_import_rows')->where('statement_import_id', $id)
            ->limit(10001)->get()->keyBy('id');
    }

    private function receipt(string $id, bool $replayed): array
    {
        return ['id' => $id, 'replayed' => $replayed, 'status' => 'revision_review_recorded',
            'identity_promoted' => false, 'posting_authority' => false];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'A complete consistent review of current and previous owned statement revisions is required.']);
    }
}
