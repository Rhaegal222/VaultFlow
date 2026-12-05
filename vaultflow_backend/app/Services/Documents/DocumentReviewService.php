<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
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

    public function decide(User $owner, string $id, int $revision, string $decision, array $corrections = []): FinancialDocument
    {
        if (! in_array($decision, ['confirm', 'reject'], true)) {
            throw ValidationException::withMessages(['decision' => 'Invalid review decision.']);
        }
        return DB::transaction(function () use ($owner, $id, $revision, $decision, $corrections) {
            $extraction = $this->evidence($owner, $id, $revision);
            $resolved = null;
            if ($corrections !== []) {
                if ($decision !== 'confirm' || $extraction->parser_id === 'unclassified') {
                    throw ValidationException::withMessages(['corrections' => 'Corrections require recognized evidence and confirmation.']);
                }
                $resolved = (new DocumentCorrectionValidator())->validate($extraction->payload, $corrections);
                if ($extraction->payload['ocr_used'] && in_array($extraction->payload['type'], ['medical_certificate', 'payslip'], true)) {
                    $required = $extraction->payload['type'] === 'medical_certificate' ? ['absence_start', 'absence_end'] : ['period', 'employer', 'payment_kind', 'gross_minor', 'net_minor'];
                    if (array_diff($required, array_keys($corrections)) !== []) {
                        throw ValidationException::withMessages(['corrections' => 'OCR requires explicit confirmation of all core fields.']);
                    }
                }
            }
            // Confirmation is intentionally strict until per-type correction and
            // validation contracts are implemented. OCR is never auto-approved.
            if ($decision === 'confirm' && $resolved === null && ($extraction->payload['warnings'] !== ['manual_review_required']
                || $extraction->parser_id === 'unclassified' || $extraction->payload['ocr_used'])) {
                throw ValidationException::withMessages(['decision' => 'Unresolved extraction evidence.']);
            }
            $status = $decision === 'confirm' ? 'validated' : 'rejected';
            $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
            $changes = ['status' => $status, 'validation_status' => $status, 'updated_at' => now()];
            if ($resolved !== null && $extraction->payload['type'] === 'medical_certificate') {
                $changes['period_start'] = $resolved['absence_start'];
                $changes['period_end'] = $resolved['absence_end'];
            } elseif ($resolved !== null && $extraction->payload['type'] === 'payslip') {
                $changes['period_start'] = $resolved['period'].'-01';
                $changes['period_end'] = (new \DateTimeImmutable($changes['period_start']))->format('Y-m-t');
            }
            if ($resolved !== null && in_array($extraction->payload['type'], ['bank_statement', 'broker_statement'], true)) {
                $changes['period_start'] = $resolved['statement']['periodStart'];
                $changes['period_end'] = $resolved['statement']['periodEnd'];
            }
            if ((clone $query)->where('revision', $revision)->where('status', 'requires_review')
                ->update($changes) !== 1) {
                throw ValidationException::withMessages(['revision' => 'Stale review revision.']);
            }
            DocumentReview::create(['document_extraction_id' => $extraction->id, 'decision' => $decision, 'corrections' => $corrections === [] ? null : $corrections, 'created_at' => now()]);
            DocumentLifecycleService::record($id, DocumentStatus::RequiresReview, DocumentStatus::from($status));
            return (clone $query)->firstOrFail();
        });
    }
}
