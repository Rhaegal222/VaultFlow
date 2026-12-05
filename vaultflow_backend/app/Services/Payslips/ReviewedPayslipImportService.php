<?php
declare(strict_types=1);

namespace App\Services\Payslips;

use App\Models\FinancialDocument;
use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\Payslip;
use App\Models\User;
use App\Services\Documents\DocumentCorrectionValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewedPayslipImportService
{
    /** Explicit import only; approval alone does not create financial records. */
    public function import(User $owner, string $id, int $revision): Payslip
    {
        return DB::transaction(function () use ($owner, $id, $revision) {
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($document->type !== 'payslip' || $document->status !== 'validated'
                || $document->validation_status !== 'validated' || (int) $document->revision !== $revision) {
                $this->fail();
            }
            $extraction = DocumentExtraction::query()->where('financial_document_id', $id)->where('revision', $revision)->firstOrFail();
            $review = DocumentReview::query()->where('document_extraction_id', $extraction->id)->where('decision', 'confirm')->first();
            if ($review === null || $extraction->parser_id !== 'payslip_it_labelled' || $extraction->payload['type'] !== 'payslip') {
                $this->fail();
            }
            $fields = (new DocumentCorrectionValidator())->validate($extraction->payload, $review->corrections ?? []);
            $existing = Payslip::query()->where('financial_document_id', $id)->first();
            if ($existing !== null) {
                if ((string) $existing->document_extraction_id !== (string) $extraction->id || (string) $existing->user_id !== (string) $owner->getKey()) {
                    $this->fail();
                }
                return $existing;
            }
            $month = $fields['period'].'-01';
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            if (Payslip::query()->where('user_id', $owner->getKey())->whereDate('month', $month)
                ->whereRaw('lower(employer) = lower(?)', [$fields['employer']])
                ->where(fn ($query) => $query->where('payment_kind', $fields['payment_kind'])->orWhereNull('payment_kind'))->exists()) {
                throw ValidationException::withMessages(['document' => 'Potential duplicate payslip requires manual resolution.']);
            }
            return Payslip::create([
                'user_id' => $owner->getKey(), 'financial_document_id' => $id,
                'document_extraction_id' => $extraction->id, 'payment_kind' => $fields['payment_kind'],
                'month' => $month, 'employer' => $fields['employer'],
                'gross_amount' => $this->decimal($fields['gross_minor']),
                'net_amount' => $this->decimal($fields['net_minor']),
                'worked_hours' => null,
                'inps_contribution' => null,
                'irpef_withholding' => null,
            ]);
        });
    }

    private function decimal(int $minor): string
    {
        return ($minor < 0 ? '-' : '').intdiv(abs($minor), 100).'.'.str_pad((string) (abs($minor) % 100), 2, '0', STR_PAD_LEFT);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['document' => 'A current confirmed payroll review is required.']);
    }
}
