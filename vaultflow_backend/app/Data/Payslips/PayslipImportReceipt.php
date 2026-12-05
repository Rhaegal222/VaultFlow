<?php

declare(strict_types=1);

namespace App\Data\Payslips;

use App\Models\Payslip;
use App\Models\User;
use Illuminate\Support\Str;
use LogicException;

/** Projection of an explicit producer result, not a ledger grant or a retry token. */
final readonly class PayslipImportReceipt
{
    private function __construct(private array $data) {}

    public static function fromImported(User $owner, string $documentId, int $revision, Payslip $payslip): self
    {
        $id = $payslip->getKey();
        $extractionId = $payslip->document_extraction_id;
        if (! $owner->exists || ! $payslip->exists
            || (string) $payslip->user_id !== (string) $owner->getKey()
            || ! Str::isUuid($documentId) || $payslip->financial_document_id !== $documentId
            || ! is_string($id) || ! Str::isUuid($id)
            || ! is_string($extractionId) || ! Str::isUuid($extractionId)
            || $revision < 1 || $revision > 2147483647) {
            throw new LogicException('Invalid payslip import receipt.');
        }

        // Preserve the established payroll record fields, not arbitrary model attributes.
        $record = $payslip->only(['payment_kind', 'month', 'employer', 'gross_amount',
            'net_amount', 'worked_hours', 'inps_contribution', 'irpef_withholding',
            'created_at', 'updated_at']);

        return new self([
            'contract' => 'payslip_import_receipt_v1',
            'id' => $id,
            'financial_document_id' => $documentId,
            'document_extraction_id' => $extractionId,
            'revision' => $revision,
            'import_status' => 'imported',
            'posting_authority' => false,
        ] + $record);
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
