<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit reviewed row lineage; does not yet publish canonical movements or ledger entries. */
final class StatementOverlapReview
{
    /**
     * @param array<string, string|null> $mapping Source row UUID => existing resolved source row UUID, or null for distinct.
     * @return array{id:string,replayed:bool,row_count:int}
     */
    public function review(User $owner, string $importId, array $mapping, string $reason): array
    {
        if (! Str::isUuid($importId) || count($mapping) > 10000
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $targets = [];
        foreach ($mapping as $source => $target) {
            if (! is_string($source) || ! Str::isUuid($source)
                || ($target !== null && (! is_string($target) || ! Str::isUuid($target) || isset($targets[$target])))) {
                $this->fail();
            }
            if ($target !== null) {
                $targets[$target] = true;
            }
        }
        ksort($mapping, SORT_STRING);
        $payload = json_encode(['mapping' => $mapping, 'reason' => trim($reason)], JSON_THROW_ON_ERROR);
        $digest = hash('sha256', $payload);

        return DB::transaction(function () use ($owner, $importId, $mapping, $targets, $payload, $digest): array {
            $batch = DB::table('statement_imports')->where('user_id', $owner->getKey())->where('id', $importId)->first();
            if ($batch === null || $batch->status !== 'requires_review') {
                $this->fail();
            }
            $targetRows = $this->targets($owner, array_keys($targets));
            if ($targetRows->count() !== count($targets)) {
                $this->fail();
            }
            // A reviewed target can depend on other documents. Lock the complete
            // bounded account import document scope before the owner lock.
            $documentIds = $this->documentScope($owner, $batch->asset_id);
            $documents = FinancialDocument::query()->where('user_id', $owner->getKey())
                ->whereIn('id', $documentIds)->orderBy('id')->lockForUpdate()->get();
            if ($documents->count() !== $documentIds->count()) {
                $this->fail();
            }
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();

            $batch = DB::table('statement_imports')->where('user_id', $owner->getKey())->where('id', $importId)->first();
            if ($batch === null || $batch->status !== 'requires_review' || ! $this->isCurrent($batch)) {
                $this->fail();
            }
            if ($this->documentScope($owner, $batch->asset_id)->all() !== $documentIds->all()) {
                $this->fail();
            }
            $projection = (new CanonicalStatementMovements())->forOwner($owner, $batch->asset_id);
            if ($projection['imports'][$importId]['requires_revision_review'] ?? true) {
                // A revision replacement is not an ordinary cross-document overlap.
                $this->fail();
            }
            $roots = [];
            foreach ($projection['movements'] as $root => $movement) {
                foreach ($movement['source_ids'] as $sourceId) {
                    $roots[$sourceId] = $root;
                }
            }
            $sourceRows = DB::table('statement_import_rows')->where('statement_import_id', $importId)
                ->limit(10001)->get()->keyBy('id');
            if ($sourceRows->count() !== (int) $batch->row_count || $sourceRows->count() !== count($mapping)) {
                $this->fail();
            }
            $targetRows = $this->targets($owner, array_keys($targets))->keyBy('id');
            $checked = [];
            $seenRoots = [];
            foreach ($mapping as $sourceId => $targetId) {
                $source = $sourceRows->get($sourceId);
                if ($source === null) {
                    $this->fail();
                }
                if ($targetId === null) {
                    continue;
                }
                $target = $targetRows->get($targetId);
                $root = $roots[$targetId] ?? null;
                if ($target === null || $target->statement_import_id === $importId
                    || $root === null || isset($seenRoots[$root]) || $target->asset_id !== $batch->asset_id
                    || $target->currency !== $batch->currency || (int) $target->currency_scale !== (int) $batch->currency_scale
                    || $target->booking_date !== $source->booking_date
                    || (int) $target->amount_minor !== (int) $source->amount_minor) {
                    $this->fail();
                }
                $seenRoots[$root] = true;
                if (! isset($checked[$target->statement_import_id])) {
                    if (! $this->isCurrent($target)) {
                        $this->fail();
                    }
                    $checked[$target->statement_import_id] = true;
                }
            }

            $previous = DB::table('statement_overlap_reviews')->where('statement_import_id', $importId)->first();
            if ($previous !== null) {
                if (! hash_equals($previous->payload_digest, $digest)
                    || ! (new StatementLineageIntegrity())->matches($previous->encrypted_decisions, $previous->payload_digest, $mapping)) {
                    $this->fail();
                }
                if ($previous->lineage_recorded_at === null) {
                    $this->recordLineage($previous->id, $importId, $mapping);
                } else {
                    $index = DB::table('statement_overlap_lineage')->where('review_id', $previous->id)
                        ->limit(10001)->pluck('target_row_id', 'source_row_id')->all();
                    if (! (new StatementLineageIntegrity())->matches($previous->encrypted_decisions, $previous->payload_digest, $index)) {
                        $this->fail();
                    }
                }
                return ['id' => $previous->id, 'replayed' => true, 'row_count' => count($mapping)];
            }
            $id = (string) Str::uuid();
            DB::table('statement_overlap_reviews')->insert([
                'id' => $id,
                'statement_import_id' => $importId,
                'payload_digest' => $digest,
                'encrypted_decisions' => Crypt::encryptString($payload),
                'reviewed_at' => now(),
            ]);

            $this->recordLineage($id, $importId, $mapping);

            return ['id' => $id, 'replayed' => false, 'row_count' => count($mapping)];
        }, 3);
    }

    /** Relational index of the immutable reviewed payload; original evidence is unchanged. */
    private function recordLineage(string $reviewId, string $importId, array $mapping): void
    {
        foreach (array_chunk($mapping, 200, true) as $chunk) {
            $rows = [];
            foreach ($chunk as $source => $target) {
                $rows[] = [
                    'review_id' => $reviewId, 'statement_import_id' => $importId,
                    'source_row_id' => $source, 'target_row_id' => $target,
                ];
            }
            DB::table('statement_overlap_lineage')->insert($rows);
        }
        DB::table('statement_overlap_reviews')->where('id', $reviewId)->update(['lineage_recorded_at' => now()]);
    }

    private function documentScope(User $owner, string $assetId): \Illuminate\Support\Collection
    {
        $ids = DB::table('statement_imports')->where('user_id', $owner->getKey())
            ->where('asset_id', $assetId)->distinct()->orderBy('financial_document_id')
            ->limit(CanonicalStatementMovements::MAX_RECORDS + 1)->pluck('financial_document_id');
        if ($ids->count() > CanonicalStatementMovements::MAX_RECORDS) {
            $this->fail();
        }
        return $ids;
    }

    private function targets(User $owner, array $ids)
    {
        return DB::table('statement_import_rows as r')
            ->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('i.user_id', $owner->getKey())->whereIn('r.id', $ids)
            ->get(['r.id', 'r.statement_import_id', 'r.booking_date', 'r.amount_minor',
                'i.asset_id', 'i.currency', 'i.currency_scale', 'i.status',
                'i.financial_document_id', 'i.document_extraction_id']);
    }

    private function isCurrent(object $batch): bool
    {
        return DB::table('financial_documents as d')
            ->join('document_extractions as e', 'e.financial_document_id', '=', 'd.id')
            ->join('document_reviews as r', 'r.document_extraction_id', '=', 'e.id')
            ->where('d.id', $batch->financial_document_id)->where('e.id', $batch->document_extraction_id)
            ->whereColumn('d.revision', 'e.revision')->where('d.status', 'validated')
            ->where('d.validation_status', 'validated')->where('r.decision', 'confirm')->exists();
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['overlap' => 'A complete consistent review of current owned statement rows is required.']);
    }
}
