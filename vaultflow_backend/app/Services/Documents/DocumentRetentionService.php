<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\FinancialDocument;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Explicit owner-requested deletion only. Never delete reviewed financial records indirectly. */
final class DocumentRetentionService
{
    public function delete(User $owner, string $id): void
    {
        DB::transaction(function () use ($owner, $id): void {
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())
                ->whereKey($id)->lockForUpdate()->first();
            abort_if($document === null, 404, 'Document not found.');
            abort_unless(in_array($document->status, ['received', 'pending', 'extracted', 'requires_review', 'rejected', 'failed'], true), 409, 'Document cannot be deleted in its current state.');
            // Check historical approvals as well as current status. The document lock
            // serializes deletion with processing, review and explicit payroll import.
            $approved = DB::table('document_reviews')
                ->join('document_extractions', 'document_extractions.id', '=', 'document_reviews.document_extraction_id')
                ->where('document_extractions.financial_document_id', $id)
                ->where('document_reviews.decision', 'confirm')->exists();
            abort_if($approved || Payslip::query()->where('financial_document_id', $id)->exists(),
                409, 'Document is retained because reviewed evidence or a financial record depends on it.');
            $document->delete();
        });
    }
}
