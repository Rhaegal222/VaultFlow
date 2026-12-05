<?php

declare(strict_types=1);

namespace App\Data\Payslips;

use App\Enums\DocumentStatus;
use App\Enums\FinancialDocumentType;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Str;
use LogicException;

/** Metadata from intake only; never an import receipt or a financial grant. */
final readonly class PayslipSubmissionReceipt
{
    private function __construct(
        private string $id,
        private FinancialDocumentType $type,
        private DocumentStatus $status,
        private int $revision,
        private string $validationStatus,
    ) {}

    public static function fromDocument(User $owner, FinancialDocument $document): self
    {
        $id = $document->getKey();
        $revision = $document->revision;
        $type = is_string($document->type) ? FinancialDocumentType::tryFrom($document->type) : null;
        $status = is_string($document->status) ? DocumentStatus::tryFrom($document->status) : null;
        $validation = $document->validation_status;
        if (! $owner->exists || ! $document->exists
            || (string) $document->user_id !== (string) $owner->getKey()
            || ! is_string($id) || ! Str::isUuid($id)
            || $type === null || $status === null
            || ! in_array($validation, ['unvalidated', 'validated', 'rejected'], true)
            || (! is_int($revision) && (! is_string($revision) || ! preg_match('/^(0|[1-9][0-9]{0,9})$/D', $revision)))
            || (int) $revision < 0 || (int) $revision > 2147483647) {
            throw new LogicException('Invalid payslip submission receipt.');
        }

        return new self($id, $type, $status, (int) $revision, $validation);
    }

    /** @return array{contract:string,id:string,type:string,status:string,revision:int,validation_status:string,submission_status:string,import_status:string,posting_authority:bool} */
    public function toArray(): array
    {
        return [
            'contract' => 'payslip_submission_receipt_v1',
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'revision' => $this->revision,
            'validation_status' => $this->validationStatus,
            'submission_status' => 'accepted',
            'import_status' => 'not_reported',
            'posting_authority' => false,
        ];
    }
}
