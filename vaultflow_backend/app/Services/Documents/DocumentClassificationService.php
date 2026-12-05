<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
use App\Enums\FinancialDocumentType;
use App\Models\FinancialDocument;
use App\Models\DocumentExtraction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DocumentClassificationService
{
    public function classify(User $owner, string $id, int $revision, FinancialDocumentType $type): FinancialDocument
    {
        if ($type === FinancialDocumentType::Unknown) {
            throw ValidationException::withMessages(['type' => 'Select a supported document type.']);
        }
        return DB::transaction(function () use ($owner, $id, $revision, $type) {
            $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
            $document = (clone $query)->lockForUpdate()->firstOrFail();
            if ((int) $document->revision !== $revision || $document->status !== 'requires_review') {
                throw ValidationException::withMessages(['revision' => 'Stale classification revision.']);
            }
            $extraction = DocumentExtraction::query()->where('financial_document_id', $id)
                ->where('revision', $revision)->firstOrFail();
            // The original extraction is immutable. A manual classification invalidates
            // the current review state and requires a separate processing attempt.
            DB::table('document_classifications')->insert([
                'financial_document_id' => $id, 'revision' => $revision,
                'automatic_type' => $extraction->payload['automatic_type'] ?? $extraction->payload['type'],
                'selected_type' => $type->value, 'created_at' => now(),
            ]);
            (clone $query)->update(['status' => 'pending', 'type' => $type->value,
                'validation_status' => 'unvalidated', 'parser_version' => null,
                'period_start' => null, 'period_end' => null, 'updated_at' => now()]);
            DocumentLifecycleService::record($id, DocumentStatus::RequiresReview, DocumentStatus::Pending);
            return (clone $query)->firstOrFail();
        });
    }
}
