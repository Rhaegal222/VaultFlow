<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DocumentReviewService
{
    public function evidence(User $owner, string $id, int $revision): DocumentExtraction
    {
        FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id)->firstOrFail();
        return DocumentExtraction::query()->where('financial_document_id', $id)->where('revision', $revision)->firstOrFail();
    }

    public function decide(User $owner, string $id, int $revision, string $decision): FinancialDocument
    {
        if (! in_array($decision, ['confirm', 'reject'], true)) {
            throw ValidationException::withMessages(['decision' => 'Invalid review decision.']);
        }
        return DB::transaction(function () use ($owner, $id, $revision, $decision) {
            $extraction = $this->evidence($owner, $id, $revision);
            // Confirmation is intentionally strict until per-type correction and
            // validation contracts are implemented. OCR is never auto-approved.
            if ($decision === 'confirm' && ($extraction->payload['warnings'] !== ['manual_review_required']
                || $extraction->parser_id === 'unclassified' || $extraction->payload['ocr_used'])) {
                throw ValidationException::withMessages(['decision' => 'Unresolved extraction evidence.']);
            }
            $status = $decision === 'confirm' ? 'validated' : 'rejected';
            $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
            if ((clone $query)->where('revision', $revision)->where('status', 'requires_review')
                ->update(['status' => $status, 'validation_status' => $status, 'updated_at' => now()]) !== 1) {
                throw ValidationException::withMessages(['revision' => 'Stale review revision.']);
            }
            DocumentReview::create(['document_extraction_id' => $extraction->id, 'decision' => $decision, 'created_at' => now()]);
            DB::table('document_state_events')->insert(['financial_document_id' => $id, 'from_status' => 'requires_review',
                'to_status' => $status, 'created_at' => now()]);
            return (clone $query)->firstOrFail();
        });
    }
}
